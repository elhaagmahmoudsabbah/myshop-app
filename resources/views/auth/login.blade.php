<!doctype html>
<html lang="ar" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#1f7a5a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    <title>تسجيل الدخول | فنجانك</title>
    <script>
        try {
            document.documentElement.dataset.theme = localStorage.getItem('cafe-theme') || (matchMedia(
                '(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
        } catch {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap"
        rel="stylesheet">@vite(['resources/css/cafe.css', 'resources/js/app.js'])
</head>

<body class="auth-page">
    <main class="auth-card"><a class="brand" href="{{ route('login') }}"><span class="brand-mark">ف.</span><span
                class="brand-name">فنجانك<span>.</span><small>إدارة الكافيه</small></span></a>
        <h1>مرحبًا بعودتك</h1>
        <p class="welcome-subtitle">سجّل الدخول لمتابعة إدارة الكافيه.</p>
        <div class="auth-tabs" aria-label="خيارات الحساب">
            <a class="auth-tab active" href="{{ route('login') }}">دخول</a>
            <a class="auth-tab" href="{{ route('register') }}">حساب جديد</a>
        </div>
        @if ($errors->any())
            <div class="notice error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login.store') }}">@csrf<label class="field-label" for="email">البريد
                الإلكتروني</label><input class="form-control" id="email" name="email" type="email"
                value="{{ old('email') }}" autocomplete="username" required autofocus><label class="field-label"
                for="password">كلمة المرور</label><input class="form-control" id="password" name="password"
                type="password" autocomplete="current-password" required><label class="remember-row"><input
                    type="checkbox" name="remember"> تذكرني</label><button class="primary-button" type="submit">تسجيل
                الدخول</button></form>
    </main>
</body>

</html>
