<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Apotek Mega Sehat</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app-apotek.css') }}">
    @stack('styles')
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="logo">
            {{-- Logo sementara menggunakan tanda plus jika gambar belum tersedia. --}}
            <img src="{{ asset('img/logo.png') }}" alt="Logo"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
            <div class="logo-mark">+</div>
            <div>Apotek<br>Mega Sehat</div>
        </div>

        @include('partials.sidebar')
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <div class="crumb">@yield('crumb')</div>
                <h1>@yield('title')</h1>
                <div class="muted">@yield('subtitle')</div>
            </div>

            <div class="topbar-right">
                @yield('actions')

                @if (Route::has('notifications.index'))
                    <a class="bell" href="{{ route('notifications.index') }}" title="Notifikasi">
                        @include('partials.icon', ['name' => 'bell'])
                        @if ($unreadCount)
                            <b>{{ $unreadCount }}</b>
                        @endif
                    </a>
                @endif

                <div class="avatar">
                    <b>{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</b>
                    <div>
                        <span>{{ auth()->user()->name }}</span>
                        <small>{{ auth()->user()->roleLabel() }}</small>
                    </div>
                </div>
            </div>
        </header>

        @include('partials.flash')
        @yield('content')
    </main>
</div>

{{-- Dialog konfirmasi bersama. --}}
<div class="modal" id="confirmModal">
    <div class="modal-box" style="max-width:420px">
        <h2 style="font-size:17px" id="confirmTitle">Konfirmasi</h2>
        <p class="muted" id="confirmText" style="margin:0 0 16px"></p>
        <div class="actions-end">
            <button type="button" class="btn btn-outline"
                    onclick="closeModal('confirmModal')">Batal</button>
            <button type="button" class="btn" id="confirmYes">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id)?.classList.add('open');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('open');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
    }
});

(() => {
    const pick = attr => (attr || '').match(/confirm\((['"])(.*?)\1\)/);

    const ask = (message, onYes) => {
        const danger = /hapus|batalkan|nonaktif|tolak/i.test(message);

        document.getElementById('confirmTitle').textContent =
            danger ? message.replace(/\?$/, '') + '?' : 'Konfirmasi';

        document.getElementById('confirmText').textContent = danger
            ? 'Tindakan ini tidak dapat dibatalkan. Riwayat tetap tersimpan.'
            : message;

        const yes = document.getElementById('confirmYes');
        yes.className = 'btn' + (danger ? ' btn-danger' : '');
        yes.textContent = danger
            ? 'Ya, ' + (message.match(/^(\w+)/)?.[1] ?? 'Lanjutkan')
            : 'Ya, Lanjutkan';

        yes.onclick = () => {
            closeModal('confirmModal');
            onYes();
        };

        openModal('confirmModal');
    };

    document.querySelectorAll('form[onsubmit*="confirm("]').forEach(form => {
        const m = pick(form.getAttribute('onsubmit'));
        form.removeAttribute('onsubmit');

        form.addEventListener('submit', e => {
            if (form.dataset.ok) return;

            e.preventDefault();
            ask(m[2], () => {
                form.dataset.ok = 1;
                form.requestSubmit();
            });
        });
    });

    document.querySelectorAll('button[onclick*="confirm("]').forEach(btn => {
        const m = pick(btn.getAttribute('onclick'));
        btn.removeAttribute('onclick');

        btn.addEventListener('click', e => {
            if (btn.dataset.ok) return;

            e.preventDefault();
            ask(m[2], () => {
                btn.dataset.ok = 1;
                btn.click();
            });
        });
    });
})();
</script>

@stack('scripts')
</body>
</html>