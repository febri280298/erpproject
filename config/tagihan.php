<?php

/*
|--------------------------------------------------------------------------
| Tagihan perpanjangan hosting & domain
|--------------------------------------------------------------------------
|
| Selama aktif, setiap pengguna melihat popup pengumuman pembayaran sekali
| sehari. Lewat dari batas_bayar sistem terkunci: semua halaman aplikasi
| diganti halaman "Sistem Terkunci" sampai tagihan ini dimatikan. Data tidak
| disentuh sama sekali.
|
| Bawaannya mati. Sewa 2026/2027 sudah dibayar pada 1 Januari 2027. Untuk
| tagihan berikutnya, perbarui harga dan tanggal di bawah, lalu nyalakan di
| .env server dan bersihkan cache config:
|
|     ERP_TAGIHAN_AKTIF=true
|     php8.3 artisan config:clear
|
| Setelah pembayaran diterima, ganti lagi menjadi false — popup dan kuncinya
| hilang bersamaan.
|
| Dikendalikan dari .env, bukan dari halaman Pengaturan, karena penguncian
| ini milik pengelola server: pengguna aplikasi — termasuk Super Admin —
| tidak dapat membukanya sendiri.
|
*/

return [

    // Mati bila tidak disebut di .env, supaya paket pembaruan atau instalasi
    // baru tidak menyalakan tagihan yang sudah lunas.
    'aktif' => (bool) env('ERP_TAGIHAN_AKTIF', false),

    // config/app.php memakai UTC. Tanpa zona ini "terkunci mulai 3 Januari"
    // baru berlaku pukul 07.00 WIB.
    'zona_waktu' => 'Asia/Jakarta',

    'harga_lama' => 2550000,
    'harga_lama_sampai' => '2026-12-29',
    'harga_baru' => 3400000,

    // Hari terakhir pembayaran; sistem terkunci mulai pukul 00.00 WIB esoknya.
    'batas_bayar' => env('ERP_TAGIHAN_BATAS', '2026-12-31'),

    // Pengirim pengumuman: pengelola aplikasi yang menyewakan server dan
    // domainnya. Aplikasinya sendiri milik perusahaan pengguna.
    'pengelola' => env('ERP_TAGIHAN_PENGELOLA', 'Loka Studio'),

    // Nomor WhatsApp atau rekening untuk konfirmasi pembayaran. Kosong berarti
    // pengguna diminta menghubungi pengelola di atas.
    'kontak' => env('ERP_TAGIHAN_KONTAK'),

];
