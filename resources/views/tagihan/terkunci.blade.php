{{-- Pengganti setiap halaman aplikasi selama tagihan hosting lewat jatuh tempo (App\Http\Middleware\CekTagihanHosting). --}}
@extends('layouts.auth')

@section('title', 'Sistem Terkunci')

@section('content')
    <div class="card card-md">
        <div class="card-status-top bg-danger"></div>
        <div class="card-body text-center py-4">
            <i class="ti ti-lock text-danger" style="font-size: 3rem" aria-hidden="true"></i>
            <h2 class="mt-2 mb-3">Sistem Terkunci</h2>
            <p class="mb-2">Mohon maaf, Bapak/Ibu{{ auth()->user()?->name ? ' '.auth()->user()->name : '' }}.</p>
            <p class="text-secondary">
                Pembayaran perpanjangan hosting dan domain belum diterima sampai batas
                <strong>{{ $tagihan->batasBayar()->translatedFormat('j F Y') }}</strong>, sehingga sistem
                terkunci otomatis sejak {{ $tagihan->mulaiTerkunci()->translatedFormat('l, j F Y') }}.
            </p>
            <p class="text-secondary">
                Data Anda tetap tersimpan utuh. Akses dibuka kembali setelah pembayaran sebesar
                <strong>{{ rupiah($tagihan->hargaBerlaku(), 0) }}</strong> diterima.
            </p>
            <p class="text-secondary small mb-0">
                @if ($tagihan->kontak())
                    Informasi dan konfirmasi pembayaran: <strong>{{ $tagihan->kontak() }}</strong>
                @else
                    Untuk informasi dan konfirmasi pembayaran, hubungi pengelola sistem.
                @endif
            </p>
        </div>
        <div class="card-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn w-100">
                    <i class="ti ti-logout me-1" aria-hidden="true"></i> Keluar
                </button>
            </form>
        </div>
    </div>
@endsection
