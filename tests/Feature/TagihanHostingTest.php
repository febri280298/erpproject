<?php

namespace Tests\Feature;

use App\Http\Middleware\CekTagihanHosting;
use App\Support\TagihanHosting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Popup tagihan hosting & domain dan penguncian sesudah jatuh tempo.
 * Tidak memakai basis data — migrasi aplikasi ini khusus MySQL.
 */
class TagihanHostingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'tagihan.aktif' => true,
            'tagihan.zona_waktu' => 'Asia/Jakarta',
            'tagihan.harga_lama' => 2550000,
            'tagihan.harga_lama_sampai' => '2026-12-29',
            'tagihan.harga_baru' => 3400000,
            'tagihan.batas_bayar' => '2027-01-02',
            'tagihan.kontak' => null,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function pada(string $waktu, string $zona = 'Asia/Jakarta'): TagihanHosting
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($waktu, $zona));

        return new TagihanHosting;
    }

    public function test_belum_terkunci_sampai_detik_terakhir_2_januari_wib(): void
    {
        $tagihan = $this->pada('2027-01-02 23:59:59');

        $this->assertFalse($tagihan->terkunci());
        $this->assertTrue($tagihan->perluDiumumkan());
        $this->assertSame(0, $tagihan->sisaHari());
    }

    public function test_terkunci_tepat_tengah_malam_wib_bukan_utc(): void
    {
        $this->assertTrue($this->pada('2027-01-03 00:00:00')->terkunci());
        $this->assertFalse($this->pada('2027-01-03 00:00:00')->perluDiumumkan());

        // Saat yang sama dalam UTC: 3 Januari 00.00 WIB = 2 Januari 17.00 UTC.
        $this->assertTrue($this->pada('2027-01-02 17:00:00', 'UTC')->terkunci());
        $this->assertFalse($this->pada('2027-01-02 16:59:59', 'UTC')->terkunci());
    }

    public function test_harga_lama_berakhir_setelah_29_desember_wib(): void
    {
        $tagihan = $this->pada('2026-12-29 23:59:59');
        $this->assertTrue($tagihan->hargaLamaBerlaku());
        $this->assertSame(2550000, $tagihan->hargaBerlaku());

        $tagihan = $this->pada('2026-12-30 00:00:00');
        $this->assertFalse($tagihan->hargaLamaBerlaku());
        $this->assertSame(3400000, $tagihan->hargaBerlaku());
        $this->assertSame(3, $tagihan->sisaHari());
    }

    public function test_tanggal_ditulis_dalam_bahasa_indonesia(): void
    {
        $tagihan = $this->pada('2026-12-30 08:00:00');

        $this->assertSame('Sabtu, 2 Januari 2027', $tagihan->batasBayar()->translatedFormat('l, j F Y'));
        $this->assertSame('Minggu, 3 Januari 2027', $tagihan->mulaiTerkunci()->translatedFormat('l, j F Y'));
    }

    public function test_salam_mengikuti_jam_wib(): void
    {
        $this->assertSame('Selamat pagi', $this->pada('2026-12-30 04:00:00')->salamWaktu());
        $this->assertSame('Selamat siang', $this->pada('2026-12-30 11:00:00')->salamWaktu());
        $this->assertSame('Selamat sore', $this->pada('2026-12-30 15:00:00')->salamWaktu());
        $this->assertSame('Selamat malam', $this->pada('2026-12-30 18:00:00')->salamWaktu());
        $this->assertSame('Selamat malam', $this->pada('2026-12-30 03:59:59')->salamWaktu());

        // 02.00 UTC adalah 09.00 WIB: pagi, bukan malam.
        $this->assertSame('Selamat pagi', $this->pada('2026-12-30 02:00:00', 'UTC')->salamWaktu());
    }

    public function test_dimatikan_tidak_mengumumkan_dan_tidak_mengunci(): void
    {
        config(['tagihan.aktif' => false]);
        $tagihan = $this->pada('2027-02-01 08:00:00');

        $this->assertFalse($tagihan->terkunci());
        $this->assertFalse($tagihan->perluDiumumkan());
    }

    public function test_popup_sekali_sehari_per_sesi(): void
    {
        $sesi = new Store('uji', new ArraySessionHandler(120));

        $this->assertTrue($this->pada('2026-12-30 08:00:00')->tampilkanPopupSekali($sesi));
        $this->assertFalse($this->pada('2026-12-30 15:00:00')->tampilkanPopupSekali($sesi));
        $this->assertTrue($this->pada('2026-12-31 07:00:00')->tampilkanPopupSekali($sesi));

        // Sesi baru (login ulang) melihatnya lagi pada hari yang sama.
        $this->assertTrue($this->pada('2026-12-31 09:00:00')->tampilkanPopupSekali(new Store('uji', new ArraySessionHandler(120))));

        // Setelah terkunci yang tampil halaman kunci, bukan popup.
        $this->assertFalse($this->pada('2027-01-03 08:00:00')->tampilkanPopupSekali($sesi));
    }

    public function test_middleware_meneruskan_sebelum_jatuh_tempo(): void
    {
        $middleware = new CekTagihanHosting($this->pada('2027-01-02 12:00:00'));

        $respons = $middleware->handle(Request::create('/dashboard'), fn () => response('lanjut'));

        $this->assertSame('lanjut', $respons->getContent());
    }

    public function test_middleware_menolak_permintaan_json_setelah_terkunci(): void
    {
        $middleware = new CekTagihanHosting($this->pada('2027-01-03 08:00:00'));
        $permintaan = Request::create('/search');
        $permintaan->headers->set('Accept', 'application/json');

        $respons = $middleware->handle($permintaan, fn () => response('lanjut'));

        $this->assertSame(423, $respons->getStatusCode());
        $this->assertStringContainsString('Sistem terkunci', $respons->getContent());
    }

    public function test_halaman_aplikasi_dikunci_login_dan_logout_tidak(): void
    {
        $middleware = fn (string $nama) => Route::getRoutes()->getByName($nama)->gatherMiddleware();

        $this->assertContains('tagihan', $middleware('dashboard'));
        $this->assertContains('tagihan', $middleware('sales-invoices.index'));
        $this->assertContains('tagihan', $middleware('settings.edit'));
        $this->assertNotContains('tagihan', $middleware('login'));
        $this->assertNotContains('tagihan', $middleware('logout'));
    }
}
