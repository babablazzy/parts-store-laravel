<?php

namespace App\Http\Controllers;

use App\Services\Setup\StoreSetup;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The /setup.php page: wipe or migrate the database, load data, set the admin
 * account and clear caches from a browser (for hosts without SSH access).
 *
 * Security:
 *  - 404 unless SETUP_TOKEN is set to a secret of at least 32 characters.
 *  - Every run must include that token; wrong tokens are rate-limited per IP.
 *  - After one successful run the page locks itself (404) until the token changes.
 *  - Runs without sessions or the database cache, so it works before migrations exist.
 */
class SetupController extends Controller
{
    private const int MAX_ATTEMPTS = 5;

    private const int LOCKOUT_SECONDS = 900;

    public function __construct(private StoreSetup $setup) {}

    public function show(): Response
    {
        $this->abortUnlessOpen();

        return $this->page();
    }

    public function run(Request $request): Response
    {
        $this->abortUnlessOpen();

        $limiter = new RateLimiter(Cache::store('file'));
        $throttleKey = 'web-setup:'.$request->ip();

        if ($limiter->tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return $this->page(problems: ['Too many attempts. Try again in '.ceil($limiter->availableIn($throttleKey) / 60).' minutes.'], status: 429);
        }

        if (! hash_equals((string) config('store.setup.token'), (string) $request->input('token'))) {
            $limiter->hit($throttleKey, self::LOCKOUT_SECONDS);

            return $this->page(problems: ['The setup token is wrong.'], old: $request->except(['token', 'admin_password', 'admin_password_confirmation']), status: 403);
        }

        $limiter->clear($throttleKey);
        $old = $request->except(['token', 'admin_password', 'admin_password_confirmation']);

        try {
            $input = $this->validated($request);
        } catch (ValidationException $exception) {
            return $this->page(problems: $exception->validator->errors()->all(), old: $old, status: 422);
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $results = $this->runSteps($input);
        $succeeded = collect($results)->every(fn (array $result): bool => $result['ok']);

        if ($succeeded) {
            $this->lock();
        }

        return $this->page(results: $results, succeeded: $succeeded, old: $old);
    }

    /**
     * @return array{fresh: bool, backup: bool, seeders: array<int, class-string>, admin: array{0: string, 1: string, 2: string}|null}
     *
     * @throws ValidationException
     */
    private function validated(Request $request): array
    {
        $database = $this->setup->databaseName();
        $data = Validator::make($request->all(), [
            'fresh' => ['boolean'],
            'confirm_database' => ['exclude_unless:fresh,1', 'required', 'in:'.$database],
            'backup' => ['boolean'],
            'seed' => ['required', 'in:'.implode(',', StoreSetup::SEED_CHOICES)],
            'skip_admin' => ['boolean'],
            'admin_email' => ['exclude_if:skip_admin,1', 'required', 'email', 'max:255'],
            'admin_name' => ['exclude_if:skip_admin,1', 'required', 'string', 'max:255'],
            'admin_password' => ['exclude_if:skip_admin,1', 'nullable', 'string', 'confirmed'],
        ], [
            'confirm_database.required' => 'Type the database name to confirm the wipe.',
            'confirm_database.in' => 'The database name you typed does not match. Nothing was changed.',
            'admin_password.confirmed' => 'The two passwords do not match.',
        ])->validate();

        $fresh = (bool) ($data['fresh'] ?? false);
        $seeders = $this->setup->seedersFor($data['seed']);
        $admin = null;

        if (! ($data['skip_admin'] ?? false)) {
            $email = mb_strtolower(trim($data['admin_email']));
            $password = (string) ($data['admin_password'] ?? '');
            // Check the admin details before anything changes, so a weak password never leaves a wiped database without an admin.
            $this->setup->validateAdmin($email, $data['admin_name'], $password, ! $fresh && $this->setup->userExists($email));
            $admin = [$email, trim($data['admin_name']), $password];
        }

        return [
            'fresh' => $fresh,
            'backup' => app()->isProduction() || (bool) ($data['backup'] ?? false),
            'seeders' => $seeders,
            'admin' => $admin,
        ];
    }

    /**
     * @param  array{fresh: bool, backup: bool, seeders: array<int, class-string>, admin: array{0: string, 1: string, 2: string}|null}  $input
     * @return array<int, array{label: string, ok: bool, output: string}>
     */
    private function runSteps(array $input): array
    {
        $steps = [];

        if ($input['fresh'] && $input['backup'] && config('database.default') === 'mysql') {
            $steps[] = ['Backing up the database', 'backup:database', ['--no-prune' => true]];
        }

        $steps[] = $input['fresh']
            ? ['Wiping the database and running migrations', 'migrate:fresh', ['--force' => true]]
            : ['Running migrations', 'migrate', ['--force' => true]];

        foreach ($input['seeders'] as $seeder) {
            $steps[] = ['Loading '.class_basename($seeder), 'db:seed', ['--class' => $seeder, '--force' => true]];
        }

        $results = [];

        foreach ($steps as [$label, $command, $arguments]) {
            $results[] = ['label' => $label, ...$this->setup->runArtisan($command, $arguments)];

            if (! end($results)['ok']) {
                return $results;
            }
        }

        if ($input['admin'] !== null) {
            try {
                $user = $this->setup->saveAdmin(...$input['admin']);
                $results[] = ['label' => 'Saving the admin account', 'ok' => true, 'output' => "{$user->email} is the admin".($input['admin'][2] !== '' ? ' (password set).' : '.')];
            } catch (ValidationException $exception) {
                return [...$results, ['label' => 'Saving the admin account', 'ok' => false, 'output' => implode(' ', $exception->validator->errors()->all())]];
            }
        }

        foreach ($this->setup->cacheSteps() as [$label, $command, $arguments]) {
            $results[] = ['label' => $label, ...$this->setup->runArtisan($command, $arguments)];

            if (! end($results)['ok']) {
                break;
            }
        }

        return $results;
    }

    /**
     * @param  array<int, string>  $problems
     * @param  array<int, array{label: string, ok: bool, output: string}>  $results
     * @param  array<string, mixed>  $old
     */
    private function page(array $problems = [], array $results = [], bool $succeeded = false, array $old = [], int $status = 200): Response
    {
        return response()->view('setup', [
            'environment' => app()->environment(),
            'connection' => config('database.default'),
            'database' => $this->setup->databaseName(),
            'currentAdmin' => $this->setup->currentAdmin()?->email,
            'problems' => $problems,
            'results' => $results,
            'succeeded' => $succeeded,
            'old' => $old,
        ], $status)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function abortUnlessOpen(): void
    {
        $token = (string) config('store.setup.token');

        // A bare 404: the store's error page needs a session, and this page should not reveal that it exists.
        if (mb_strlen($token) < 32 || $this->isLockedFor($token)) {
            abort(response('Not Found', 404)->header('Content-Type', 'text/plain'));
        }
    }

    private function isLockedFor(string $token): bool
    {
        $lock = @file_get_contents($this->lockPath());

        return $lock !== false && hash_equals(trim($lock), hash('sha256', $token));
    }

    private function lock(): void
    {
        @mkdir(dirname($this->lockPath()), 0755, true);
        file_put_contents($this->lockPath(), hash('sha256', (string) config('store.setup.token')));
    }

    private function lockPath(): string
    {
        return storage_path('app/private/setup.lock');
    }
}
