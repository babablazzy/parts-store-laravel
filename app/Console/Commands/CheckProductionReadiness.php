<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

#[Signature('app:check-production')]
#[Description('Check the server configuration before (and after) going live')]
class CheckProductionReadiness extends Command
{
    public function handle(): int
    {
        $checks = [
            ['APP_ENV is production', app()->isProduction(), 'Set APP_ENV=production.'],
            ['APP_DEBUG is off', ! config('app.debug'), 'Set APP_DEBUG=false. Debug pages expose secrets.'],
            ['APP_KEY is set', filled(config('app.key')), 'Run php artisan key:generate once and keep the key safe.'],
            ['APP_URL uses HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'Set APP_URL to the https:// address.'],
            ['Secure session cookies', (bool) config('session.secure'), 'Set SESSION_SECURE_COOKIE=true.'],
            ['Queue is not "sync"', config('queue.default') !== 'sync', 'Use QUEUE_CONNECTION=database (or redis) and run a queue worker.'],
            ['Mail is delivered (not "log")', ! in_array(config('mail.default'), ['log', 'array'], true), 'Set MAIL_MAILER=resend after verifying your domain in Resend.'],
            ['Flutterwave live keys', str_starts_with((string) config('services.flutterwave.secret_key'), 'FLWSECK-'), 'Use live FLWSECK-… keys (test keys contain _TEST).'],
            ['Flutterwave webhook hash', filled(config('services.flutterwave.secret_hash')), 'Set FLUTTERWAVE_SECRET_HASH and the same value in the Flutterwave dashboard.'],
            ['Resend webhook secret', config('mail.default') !== 'resend' || filled(config('services.resend.webhook_secret')), 'Set RESEND_WEBHOOK_SECRET to track bounces.'],
            ['Cloudinary configured', filled(config('services.cloudinary.cloud_name')) && filled(config('services.cloudinary.api_key')), 'Without Cloudinary, uploads stay on this server (back them up).'],
            ['Turnstile keys set', filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key')), 'Sign-in pages need Cloudflare Turnstile keys in production.'],
            ['Off-site backup disk', filled(config('backup.disk')), 'Set BACKUP_DISK to an off-site disk (e.g. s3) so backups survive a server loss.'],
            ['mysqldump available', $this->binaryWorks((string) config('backup.mysqldump')), 'Install the MySQL client tools or set BACKUP_MYSQLDUMP_PATH.'],
            ['Public storage linked', File::exists(public_path('storage')), 'Run php artisan storage:link.'],
            ['Config cached', app()->configurationIsCached(), 'Run php artisan config:cache during deployment.'],
            ['Routes cached', app()->routesAreCached(), 'Run php artisan route:cache during deployment.'],
        ];

        $failed = 0;

        foreach ($checks as [$label, $passed, $advice]) {
            if ($passed) {
                $this->components->twoColumnDetail($label, '<fg=green>OK</>');
            } else {
                $failed++;
                $this->components->twoColumnDetail($label, '<fg=yellow>'.$advice.'</>');
            }
        }

        $this->newLine();
        $failed === 0
            ? $this->components->info('Everything checked looks ready.')
            : $this->components->warn("{$failed} item(s) need attention.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function binaryWorks(string $binary): bool
    {
        $process = new Process([$binary, '--version']);
        $process->run();

        return $process->isSuccessful();
    }
}
