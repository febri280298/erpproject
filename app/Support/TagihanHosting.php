<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;

/**
 * Tagihan perpanjangan hosting dan domain: popup pengumuman sebelum jatuh
 * tempo, sistem terkunci sesudahnya. Angka dan tanggalnya di config/tagihan.php.
 *
 * Semua tanggal dihitung dalam WIB secara eksplisit. Aplikasi berjalan dalam
 * UTC, sehingga tengah malam WIB jatuh pukul 17.00 UTC hari sebelumnya.
 */
class TagihanHosting
{
    private const KUNCI_SESI = 'tagihan_hosting_diumumkan';

    public function aktif(): bool
    {
        return (bool) config('tagihan.aktif');
    }

    public function sekarang(): CarbonImmutable
    {
        return CarbonImmutable::now($this->zona())->locale('id');
    }

    /** Detik terakhir hari pembayaran. */
    public function batasBayar(): CarbonImmutable
    {
        return $this->tanggal((string) config('tagihan.batas_bayar'))->endOfDay();
    }

    /** 00.00 WIB sehari setelah batas bayar. */
    public function mulaiTerkunci(): CarbonImmutable
    {
        return $this->tanggal((string) config('tagihan.batas_bayar'))->addDay()->startOfDay();
    }

    public function terkunci(): bool
    {
        return $this->aktif() && $this->sekarang()->greaterThanOrEqualTo($this->mulaiTerkunci());
    }

    public function perluDiumumkan(): bool
    {
        return $this->aktif() && ! $this->terkunci();
    }

    public function hargaLamaSampai(): CarbonImmutable
    {
        return $this->tanggal((string) config('tagihan.harga_lama_sampai'))->endOfDay();
    }

    public function hargaLamaBerlaku(): bool
    {
        return $this->sekarang()->lessThanOrEqualTo($this->hargaLamaSampai());
    }

    public function hargaLama(): int
    {
        return (int) config('tagihan.harga_lama');
    }

    public function hargaBaru(): int
    {
        return (int) config('tagihan.harga_baru');
    }

    public function hargaBerlaku(): int
    {
        return $this->hargaLamaBerlaku() ? $this->hargaLama() : $this->hargaBaru();
    }

    /** Hari kalender tersisa sampai batas bayar; 0 berarti hari ini hari terakhir. */
    public function sisaHari(): int
    {
        return (int) $this->sekarang()->startOfDay()
            ->diffInDays($this->batasBayar()->startOfDay(), false);
    }

    /** "Selamat pagi/siang/sore/malam" menurut jam WIB, bukan jam server (UTC). */
    public function salamWaktu(): string
    {
        $jam = $this->sekarang()->hour;

        return match (true) {
            $jam >= 4 && $jam < 11 => 'Selamat pagi',
            $jam >= 11 && $jam < 15 => 'Selamat siang',
            $jam >= 15 && $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    public function kontak(): ?string
    {
        $kontak = trim((string) config('tagihan.kontak'));

        return $kontak === '' ? null : $kontak;
    }

    /**
     * Apakah popup ditampilkan pada halaman ini — sekali per hari per sesi.
     *
     * Dicatat saat popup benar-benar dirender ke layout, bukan di middleware:
     * permintaan AJAX, unduhan PDF, atau redirect sesudah simpan tidak ikut
     * "memakai" jatah tampilnya sebelum pengguna sempat melihatnya.
     */
    public function tampilkanPopupSekali(Session $session): bool
    {
        if (! $this->perluDiumumkan()) {
            return false;
        }

        $hariIni = $this->sekarang()->toDateString();

        if ($session->get(self::KUNCI_SESI) === $hariIni) {
            return false;
        }

        $session->put(self::KUNCI_SESI, $hariIni);

        return true;
    }

    private function zona(): string
    {
        return (string) config('tagihan.zona_waktu', 'Asia/Jakarta');
    }

    private function tanggal(string $ymd): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $ymd, $this->zona())->locale('id');
    }
}
