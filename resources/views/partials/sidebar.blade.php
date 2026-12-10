@php
    // [label, nama route, modul hak akses atau null, ikon].
    // Urutan bagian atas mengikuti desain Figma.
    $main = [
        ['Dashboard', 'dashboard', null, 'grid'],
        ['Data Obat', 'medicines.index', 'medicines', 'pill'],
        ['Data Supplier', 'suppliers.index', 'suppliers', 'truck'],
        ['Pengadaan', 'purchase-orders.index', 'purchase_orders', 'box'],
        ['Penerimaan Barang', 'receipts.index', 'receipts', 'box'],
        ['Stok Obat', 'stock.index', 'stock', 'layers'],
        ['Kedaluwarsa', 'expiry.index', 'expiry', 'calendar'],
        ['Penjualan', 'sales.create', 'sales', 'cart'],
        ['Promosi', 'promotions.index', 'promotions', 'percent'],
        ['Laporan', 'reports.index', 'reports', 'file'],
        ['Pengguna', 'users.index', 'users', 'users'],
    ];

    // Menu tambahan di luar desain Figma.
    $extra = [
        ['Riwayat Penjualan', 'sales.index', 'sales', 'clock'],
        ['Analisis Penjualan', 'sales.analytics', 'reports', 'chart'],
        ['Serah Terima Shift', 'shift.handover', 'shifts', 'repeat'],
        ['Riwayat Shift', 'shifts.index', 'shifts', 'clock'],
        ['Buku Defecta', 'defecta.index', 'shifts', 'clipboard'],
        ['Catatan Defecta', 'defecta-notes.index', 'shifts', 'edit'],
        ['Notifikasi', 'notifications.index', null, 'bell'],
    ];

    $visible = fn ($item) => Route::has($item[1]) && (
        ! $item[2] || auth()->user()->canAccess($item[2])
    );

    $extraVisible = collect($extra)->filter($visible);
@endphp

<nav>
    @foreach (collect($main)->filter($visible) as [$label, $route, $module, $icon])
        {{-- Menu tetap aktif di halaman turunannya. --}}
        @php $group = \Illuminate\Support\Str::before($route, '.'); @endphp

        <a href="{{ route($route) }}"
           class="{{ request()->routeIs($group === 'dashboard' ? 'dashboard' : $group.'.*') ? 'active' : '' }}">
            @include('partials.icon', ['name' => $icon]){{ $label }}
        </a>
    @endforeach

    @if ($extraVisible->isNotEmpty())
        <div class="sec">Operasional</div>

        @foreach ($extraVisible as [$label, $route, $module, $icon])
            <a href="{{ route($route) }}"
               class="{{ request()->routeIs($route) ? 'active' : '' }}">
                @include('partials.icon', ['name' => $icon]){{ $label }}
            </a>
        @endforeach
    @endif
</nav>

<div class="bottom">
    <a href="{{ route('profile.show') }}"
       class="{{ request()->routeIs('profile.show') ? 'active' : '' }}">
        @include('partials.icon', ['name' => 'user'])Profil
    </a>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">
            @include('partials.icon', ['name' => 'logout'])Keluar
        </button>
    </form>
</div>