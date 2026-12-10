{{-- Notifikasi sukses dan gagal mengikuti frame "Komponen & State UI" pada Figma. --}}

@php
    $titles = [
        'success' => 'Berhasil',
        'error' => 'Gagal',
        'info' => 'Informasi',
        'warning' => 'Perhatian',
    ];
@endphp

@foreach ([
    'success' => 'toast-success',
    'error' => 'toast-error',
    'info' => 'toast-info',
    'warning' => 'toast-warn',
] as $key => $class)
    @if (session($key))
        <div class="toast {{ $class }}">
            <i></i>
            <div>
                <b>{{ $titles[$key] }}</b>
                <span>{{ session($key) }}</span>
            </div>
        </div>
    @endif
@endforeach

@if ($errors->any() && ! $errors->hasAny(['login']) && ! request()->routeIs('register*'))
    <div class="toast toast-error">
        <i></i>
        <div>
            <b>Gagal</b>
            <span>Periksa kembali isian Anda. Ada {{ $errors->count() }} kesalahan.</span>
        </div>
    </div>
@endif