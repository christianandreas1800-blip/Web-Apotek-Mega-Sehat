<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Apotek Mega Sehat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app-apotek.css') }}">
</head>
<body>
<div class="guest">
    <div class="guest-wrap @yield('wrap')">
        <div class="guest-card">
            <div class="logo">
                <img src="{{ asset('img/logo.png') }}" alt="Logo"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
                <div class="logo-mark">+</div>

                {{-- Halaman registrasi memakai judul sendiri di bawah logo. --}}
                @hasSection('heading')
                    <h1>@yield('heading')</h1>
                @else
                    <div>
                        <h1>Apotek Mega Sehat</h1>
                        <div class="tag">Sistem Manajemen Apotek</div>
                    </div>
                @endif
            </div>

            @include('partials.flash')
            @yield('content')

            @unless (View::hasSection('heading'))
                <div class="guest-foot center">
                    &copy; {{ date('Y') }}
                    <strong>Apotek Mega Sehat</strong>. Seluruh hak cipta dilindungi.
                </div>
            @endunless
        </div>

        <div class="guest-below">@yield('below')</div>
    </div>
</div>
</body>
</html>