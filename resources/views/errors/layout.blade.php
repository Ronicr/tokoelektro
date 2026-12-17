<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') &mdash; @yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <div class="error-page">
        <div class="text-center" style="max-width:480px">
            <div class="error-code">@yield('code')</div>
            <h1 class="h3 fw-bold mt-2">@yield('title')</h1>
            <p class="text-muted">@yield('message')</p>
            <div class="d-flex gap-2 justify-content-center mt-4">
                <a href="javascript:history.back()" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                <a href="{{ url('/dashboard') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>Ke Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
