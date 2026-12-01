{{-- Self-contained setup page: no Vite build, sessions or database queries are needed to render it. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Store setup</title>
    <style>
        :root { --ink: #20252d; --muted: #687385; --line: #e3e6eb; --surface: #f5f6f8; --brand: #1769aa; --red: #b42318; --green: #1f7a45; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--surface); color: var(--ink); font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 640px; margin: 0 auto; padding: 32px 16px 64px; }
        h1 { margin: 0; font-size: 24px; font-weight: 600; }
        h2 { margin: 0 0 12px; font-size: 16px; font-weight: 600; }
        p { margin: 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .card { margin-top: 16px; padding: 20px; background: #fff; border: 1px solid var(--line); border-radius: 8px; }
        .facts { display: grid; grid-template-columns: max-content 1fr; gap: 4px 16px; margin-top: 12px; font-size: 14px; }
        .facts dt { color: var(--muted); } .facts dd { margin: 0; font-weight: 500; word-break: break-all; }
        label.field { display: block; margin-top: 12px; font-size: 14px; font-weight: 500; }
        input[type=text], input[type=email], input[type=password] { display: block; width: 100%; height: 40px; margin-top: 4px; padding: 0 12px; font: inherit; color: var(--ink); background: #fff; border: 1px solid rgb(58 66 80 / .25); border-radius: 6px; box-shadow: inset 0 1px 2px rgb(16 24 40 / .06); }
        input:focus { outline: 2px solid rgb(23 105 170 / .35); border-color: var(--brand); }
        .check { display: flex; gap: 10px; align-items: flex-start; margin-top: 10px; font-size: 14px; }
        .check input { margin-top: 3px; accent-color: var(--brand); }
        .danger { border-color: #f3c6c2; } .danger h2 { color: var(--red); }
        button { margin-top: 20px; width: 100%; height: 44px; font: inherit; font-weight: 600; color: #fff; background: var(--brand); border: 0; border-radius: 6px; cursor: pointer; }
        button:hover { background: #125a93; }
        .alert { margin-top: 16px; padding: 12px 14px; border-radius: 6px; font-size: 14px; border: 1px solid; }
        .alert.error { background: #fef3f2; border-color: #f3c6c2; color: var(--red); }
        .alert.ok { background: #ecfdf3; border-color: #b7e4c7; color: var(--green); }
        .alert ul { margin: 0; padding-left: 18px; }
        .steps { list-style: none; margin: 0; padding: 0; } .steps li { padding: 10px 0; border-top: 1px solid var(--line); } .steps li:first-child { border-top: 0; }
        .steps strong { display: block; } .steps .ok { color: var(--green); } .steps .fail { color: var(--red); }
        pre { margin: 6px 0 0; padding: 8px; max-height: 160px; overflow: auto; font-size: 12px; background: var(--surface); border-radius: 4px; white-space: pre-wrap; }
    </style>
</head>
<body>
<main>
    <h1>Store setup</h1>
    <p class="muted" style="margin-top:4px">Run migrations, load data, set the admin account and clear caches.</p>

    <div class="card">
        <h2>This server</h2>
        <dl class="facts">
            <dt>Environment</dt><dd>{{ $environment }}</dd>
            <dt>Database</dt><dd>{{ $connection }} / {{ $database }}</dd>
            <dt>Current admin</dt><dd>{{ $currentAdmin ?? 'none yet' }}</dd>
        </dl>
    </div>

    @if ($problems)
        <div class="alert error" role="alert"><ul>@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul></div>
    @endif

    @if ($results)
        <div class="card">
            <h2>{{ $succeeded ? 'Setup complete' : 'Setup stopped' }}</h2>
            <ul class="steps">
                @foreach ($results as $result)
                    <li>
                        <strong class="{{ $result['ok'] ? 'ok' : 'fail' }}">{{ $result['ok'] ? '✓' : '✕' }} {{ $result['label'] }}</strong>
                        @if (! $result['ok'] && $result['output'] !== '')<pre>{{ \Illuminate\Support\Str::limit($result['output'], 2000) }}</pre>@endif
                        @if ($result['ok'] && $result['label'] === 'Saving the admin account')<span class="muted">{{ $result['output'] }}</span>@endif
                    </li>
                @endforeach
            </ul>
        </div>
        @if ($succeeded)
            <div class="alert ok" role="status">
                This page is now locked and returns “Not Found”. Remove <code>SETUP_TOKEN</code> from <code>.env</code> (or set a new one to run setup again), then sign in at <a href="{{ url('/login') }}">{{ url('/login') }}</a>.
            </div>
        @endif
    @endif

    @unless ($succeeded)
        <form method="POST" action="{{ url('/setup.php') }}" autocomplete="off">
            <div class="card">
                <h2>Setup token</h2>
                <p class="muted">The <code>SETUP_TOKEN</code> value from your <code>.env</code> file.</p>
                <label class="field">Token <input type="password" name="token" required autocomplete="off"></label>
            </div>

            <div class="card">
                <h2>Database</h2>
                <p class="muted">Pending migrations always run.</p>
                <p class="muted" style="margin-top:12px;font-weight:500;color:var(--ink)">Data to load</p>
                @foreach (['none' => 'Nothing', 'essentials' => 'Essentials: product types and shipping zones', 'demo' => 'Demo catalogue (local testing only)'] as $value => $label)
                    <label class="check"><input type="radio" name="seed" value="{{ $value }}" @checked(($old['seed'] ?? 'essentials') === $value)> {{ $label }}</label>
                @endforeach
            </div>

            <div class="card danger">
                <h2>Wipe the database</h2>
                <p class="muted">Deletes every table and row (orders, customers, products, settings) before migrating. Cannot be undone.</p>
                <label class="check"><input type="checkbox" name="fresh" value="1" @checked($old['fresh'] ?? false)> Wipe everything and start fresh</label>
                <label class="check"><input type="checkbox" name="backup" value="1" @checked($old['backup'] ?? true)> Back up first (MySQL; always on in production)</label>
                <label class="field">To confirm a wipe, type the database name: <strong>{{ $database }}</strong>
                    <input type="text" name="confirm_database" value="" autocomplete="off" spellcheck="false">
                </label>
            </div>

            <div class="card">
                <h2>Admin account</h2>
                <p class="muted">The store has one admin. A different email hands the admin role to that account.</p>
                <label class="field">Email <input type="email" name="admin_email" value="{{ $old['admin_email'] ?? $currentAdmin }}" autocomplete="off"></label>
                <label class="field">Name <input type="text" name="admin_name" value="{{ $old['admin_name'] ?? '' }}" autocomplete="off"></label>
                <label class="field">Password <span class="muted">(at least 12 characters with upper and lower case and a number; leave empty to keep an existing admin's password)</span>
                    <input type="password" name="admin_password" autocomplete="new-password">
                </label>
                <label class="field">Confirm password <input type="password" name="admin_password_confirmation" autocomplete="new-password"></label>
                <label class="check"><input type="checkbox" name="skip_admin" value="1" @checked($old['skip_admin'] ?? false)> Leave the admin account unchanged</label>
            </div>

            <button type="submit">Run setup</button>
            <p class="muted" style="margin-top:8px">Caches are cleared afterwards{{ $environment === 'production' ? ' and rebuilt' : '' }}. After a successful run this page locks itself.</p>
        </form>
    @endunless
</main>
</body>
</html>
