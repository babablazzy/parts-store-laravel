{{--
    Self-contained error page (no database, no compiled assets) for server
    errors and maintenance, so it still renders when the app itself is failing.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ config('store.name', 'Store') }}</title>
    <style>
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f6f7fb; color: #141a33; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        main { max-width: 480px; text-align: center; }
        .code { font-size: 13px; font-weight: 700; letter-spacing: .15em; color: #3b49df; text-transform: uppercase; }
        h1 { font-size: 28px; margin: 12px 0 8px; }
        p { color: #52525b; line-height: 1.5; }
        a { display: inline-block; margin-top: 16px; background: #3b49df; color: #fff; padding: 12px 20px; border-radius: 12px; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Back to the store</a>
    </main>
</body>
</html>
