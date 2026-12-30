{{-- Pengganti setiap halaman aplikasi selama sewa hosting lewat jatuh tempo (App\Http\Middleware\CekTagihanHosting). --}}
@extends('layouts.auth')

@section('title', 'Sistem Terkunci')

@php($perusahaan = $company['name'] ?? config('app.name'))

@section('content')
    <div class="card card-md">
        <div class="card-status-top bg-danger"></div>
        <div class="card-body text-center py-4">
            <i class="ti ti-lock text-danger" style="font-size: 3rem" aria-hidden="true"></i>
            <h2 class="mt-2 mb-3">Sistem Terkunci</h2>
            <p class="mb-2">Mohon maaf, Bapak/Ibu di <strong>{{ $perusahaan }}</strong>.</p>
            <p class="text-secondary">
                Aplikasi ERP dan seluruh datanya tetap milik {{ $perusahaan }} dan tersimpan utuh. Namun sewa
                server penyimpanan dan domain tempat aplikasi ini berjalan belum diperpanjang sampai batas
                <strong>{{ $tagihan->batasBayar()->translatedFormat('j F Y') }}</strong>, sehingga sistem
                terkunci otomatis sejak {{ $tagihan->mulaiTerkunci()->translatedFormat('l, j F Y') }}.
            </p>
            <p class="text-secondary">
                Akses dibuka kembali setelah pembayaran perpanjangan sewa sebesar
                <strong>{{ rupiah($tagihan->hargaBerlaku(), 0) }}</strong> diterima.
            </p>
            <p class="text-secondary small mb-3">
                Untuk informasi dan konfirmasi pembayaran, hubungi {{ $tagihan->pengelola() }}@if ($tagihan->kontak()): <strong>{{ $tagihan->kontak() }}</strong>@endif.
            </p>
            <div class="small">
                Hormat kami,<br>
                <strong>{{ $tagihan->pengelola() }}</strong><br>
                <span class="text-secondary">Pengelola aplikasi</span>
            </div>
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
