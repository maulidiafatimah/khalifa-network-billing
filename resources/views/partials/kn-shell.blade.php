<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network' }}</title>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @stack('head')
    @include('partials.ux-head')
</head>
<body class="kn-staff">
    @include('partials.admin-sidebar')
    <main class="kn-main">
        @include('partials.kn-topbar',['pageTitle'=>trim($__env->yieldContent('title'))])
        <div class="kn-content">
            @yield('content')
        </div>
    </main>
    @include('partials.loading-overlay')
    @stack('scripts')
</body>
</html>
