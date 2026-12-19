<!doctype html>
<html lang="ar" dir="rtl" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f7a5a">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icon.svg') }}">
    <title>{{ $title }} | فنجانك</title>
    <script>
        try {
            document.documentElement.dataset.theme = localStorage.getItem('cafe-theme') || (matchMedia(
                '(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        } catch {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap"
        rel="stylesheet">
    @php
        $workspaceConfig = [
            'page' => request()->route()->getName(),
            'dataUrl' => route('workspace.data'),
            'urls' => [
                'sale' => route('sales.store'),
                'product' => route('products.store'),
                'service' => route('sales.service.store'),
                'customer' => route('customers.store'),
                'expense' => route('expenses.store'),
                'payment' => route('debt-payments.store', ['customer' => '__id__']),
                'toggle' => route('products.toggle', ['product' => '__id__']),
                'settings' => route('settings.update'),
                'userCreate' => route('settings.users.store'),
                'userUpdate' => route('settings.users.update', ['user' => '__id__']),
                'userDelete' => route('settings.users.destroy', ['user' => '__id__']),
                'logout' => route('logout'),
            ],
        ];
    @endphp
    <script>
        window.__CAFE_CONFIG__ = {{ Illuminate\Support\Js::from($workspaceConfig) }};
    </script>
    @viteReactRefresh
    @vite('resources/js/react/main.jsx')
</head>

<body>

    <div id="root">
        <p class="preview-note">جارٍ تحميل الواجهة...</p>
    </div>
    <noscript>
        <p>يرجى تفعيل JavaScript لعرض الواجهة.</p>{{ $slot }}
    </noscript>
</body>

</html>
