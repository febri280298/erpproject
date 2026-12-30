<?php

namespace App\Http\Middleware;

use App\Support\TagihanHosting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengganti setiap halaman aplikasi dengan halaman "Sistem Terkunci" bila
 * tagihan hosting dan domain lewat dari batas bayarnya.
 *
 * Dipasang pada grup rute yang wajib login. Login dan logout berada di luar
 * grup itu, jadi pengguna tetap bisa masuk untuk membaca pesannya dan keluar
 * lagi. Tidak ada data yang diubah; begitu ERP_TAGIHAN_AKTIF dimatikan,
 * semuanya kembali seperti semula.
 */
class CekTagihanHosting
{
    public function __construct(private readonly TagihanHosting $tagihan) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tagihan->terkunci()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sistem terkunci: pembayaran hosting dan domain belum diterima.',
            ], 423);
        }

        return response()->view('tagihan.terkunci', ['tagihan' => $this->tagihan], 423);
    }
}
