<?php

namespace Tests\Unit;

use App\Services\LineItemCalculator;
use App\Services\SettingService;
use PHPUnit\Framework\TestCase;

/**
 * Total DPP, DPP Nilai Lain, dan PPN dokumen dibulatkan ke rupiah penuh
 * (PER-11/PJ/2025 Pasal 129: di bawah 0,50 turun, 0,50 ke atas naik);
 * baris-barisnya tetap menyimpan sen.
 */
class PembulatanRupiahTest extends TestCase
{
    private function calculator(bool $dppNilaiLain = true): LineItemCalculator
    {
        $settings = new class($dppNilaiLain) extends SettingService
        {
            public function __construct(private readonly bool $nilaiLain) {}

            public function all(): array
            {
                return [
                    'use_dpp_nilai_lain' => $this->nilaiLain,
                    'dpp_ratio_numerator' => 11,
                    'dpp_ratio_denominator' => 12,
                ];
            }
        };

        return new LineItemCalculator($settings);
    }

    public function test_contoh_produksi_dpp_nilai_lain_menjadi_total_bulat(): void
    {
        $calc = $this->calculator();
        $rows = $calc->calculate([
            ['quantity' => 1, 'unit_price' => 1234567, 'discount_percent' => 0, 'tax_rate' => 12],
        ]);

        // Baris tetap bersen.
        $this->assertSame(1131686.42, $rows[0]['dpp_other']);
        $this->assertSame(135802.37, $rows[0]['tax_amount']);

        $totals = $calc->totals($rows);

        $this->assertSame(1234567.0, $totals['subtotal']);
        $this->assertSame(1131686.0, $totals['dpp_other_amount']);
        $this->assertSame(135802.0, $totals['tax_amount']);
        $this->assertSame(1370369.0, $totals['total']);
    }

    public function test_setengah_rupiah_dibulatkan_ke_atas_di_bawahnya_ke_bawah(): void
    {
        $this->assertSame(1001.0, LineItemCalculator::rupiahPenuh(1000.50));
        $this->assertSame(1000.0, LineItemCalculator::rupiahPenuh(1000.49));
        $this->assertSame(1000.0, LineItemCalculator::rupiahPenuh(1000.0));
        $this->assertSame(1000.0, LineItemCalculator::rupiahPenuh(999.995)); // 1000,00 lebih dulu
        $this->assertSame(1.0, LineItemCalculator::rupiahPenuh(0.15 + 0.35));
        $this->assertSame(0.0, LineItemCalculator::rupiahPenuh(0.0));
    }

    public function test_ppn_dibulatkan_dari_jumlah_baris_bukan_tiap_baris(): void
    {
        $calc = $this->calculator(false);
        // Tiap baris PPN 11%: 0,33 × 3 baris. Dibulatkan per baris jadi 0;
        // dijumlah dulu jadi 0,99 lalu dibulatkan menjadi 1.
        $rows = $calc->calculate(array_fill(0, 3, [
            'quantity' => 1, 'unit_price' => 3, 'discount_percent' => 0, 'tax_rate' => 11,
        ]));

        $this->assertSame(0.33, $rows[0]['tax_amount']);
        $this->assertSame(1.0, $calc->totals($rows)['tax_amount']);
    }

    public function test_dpp_bersen_dari_kuantitas_desimal_dan_diskon_ikut_bulat(): void
    {
        $calc = $this->calculator(false);
        $rows = $calc->calculate([
            ['quantity' => 2.5, 'unit_price' => 12345, 'discount_percent' => 0, 'tax_rate' => 11],   // 30.862,50
            ['quantity' => 3, 'unit_price' => 9999, 'discount_percent' => 7.5, 'tax_rate' => 0],     // 27.747,23
        ]);

        $totals = $calc->totals($rows, 1000, 15000);

        $this->assertSame(58610.0, $totals['subtotal']);           // 58.609,73
        $this->assertSame(3395.0, $totals['tax_amount']);          // 3.394,88
        $this->assertSame(30863.0, $totals['dpp_other_amount']);   // hanya baris berpajak: 30.862,50
        $this->assertSame(76005.0, $totals['total']);              // 58.610 − 1.000 + 15.000 + 3.395
    }

    public function test_diskon_dan_ongkos_kirim_yang_diketik_tidak_diubah(): void
    {
        $calc = $this->calculator(false);
        $rows = $calc->calculate([
            ['quantity' => 1, 'unit_price' => 100000, 'discount_percent' => 0, 'tax_rate' => 0],
        ]);

        $totals = $calc->totals($rows, 250.25, 0.75);

        $this->assertSame(250.25, $totals['discount_amount']);
        $this->assertSame(0.75, $totals['shipping_cost']);
        $this->assertSame(99750.5, $totals['total']);
    }
}
