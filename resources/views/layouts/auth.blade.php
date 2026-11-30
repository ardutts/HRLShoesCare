<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') &middot; HRLShoesCare</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/hrls.css') }}">
</head>
<body class="auth-body">
    <main class="auth-wrap">
        <div class="auth-card">
            <a href="{{ url('/') }}" class="auth-brand">
                <span class="brand__mark" aria-hidden="true">HR</span>
                <span class="brand__name">HRLShoesCare</span>
            </a>

            @yield('content')
        </div>
    </main>

    <script src="{{ asset('js/hrls.js') }}"></script>
</body>
</html>
