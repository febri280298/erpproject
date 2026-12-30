{{--
    Popup pembayaran hosting & domain — config/tagihan.php, App\Support\TagihanHosting.

    Muncul sekali per hari per sesi login. Dirender terbuka oleh server, tanpa
    menunggu JavaScript; Alpine hanya menutupnya. Dibungkus satu elemen x-show
    karena .modal Bootstrap memakai display:none bawaan, sehingga x-show yang
    dipasang langsung pada .modal tidak bisa menampilkannya kembali.
--}}
@php($tagihan = app(\App\Support\TagihanHosting::class))
@if (request()->hasSession() && $tagihan->tampilkanPopupSekali(request()->session()))
    @php($sisa = $tagihan->sisaHari())
    <div x-data="{ buka: true }" x-show="buka" @keydown.escape.window="buka = false" class="d-print-none">
        <div class="modal modal-blur d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="judul-tagihan">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-status bg-danger"></div>
                    <div class="modal-body pt-4">
                        <div class="text-center mb-3">
                            <i class="ti ti-alert-triangle text-danger" style="font-size: 3rem" aria-hidden="true"></i>
                            <h3 id="judul-tagihan" class="mt-2 mb-0">Pembayaran Hosting &amp; Domain</h3>
                        </div>

                        <p class="mb-2">{{ $tagihan->salamWaktu() }}, Bapak/Ibu{{ auth()->user()?->name ? ' '.auth()->user()->name : '' }}.</p>
                        <p class="mb-3">
                            Terima kasih atas kepercayaan Bapak/Ibu menggunakan sistem ERP
                            {{ $company['name'] ?? config('app.name') }} selama ini. Melalui pesan ini kami mohon
                            Bapak/Ibu segera melakukan pembayaran perpanjangan hosting dan domain sistem ini.
                        </p>

                        @if ($tagihan->hargaLamaBerlaku())
                            <p class="mb-3">
                                Harga lama <strong>{{ rupiah($tagihan->hargaLama(), 0) }}</strong> masih berlaku sampai
                                <strong>{{ $tagihan->hargaLamaSampai()->translatedFormat('j F Y') }}</strong>.
                                Setelah tanggal itu biaya perpanjangan menjadi <strong>{{ rupiah($tagihan->hargaBaru(), 0) }}</strong>.
                            </p>
                        @else
                            <p class="mb-3">
                                Harga lama {{ rupiah($tagihan->hargaLama(), 0) }} hanya berlaku sampai
                                {{ $tagihan->hargaLamaSampai()->translatedFormat('j F Y') }} dan kini sudah berakhir.
                                Biaya perpanjangan sekarang <strong>{{ rupiah($tagihan->hargaBaru(), 0) }}</strong>.
                            </p>
                        @endif

                        <table class="table table-sm table-borderless mb-3">
                            <tr>
                                <td class="text-secondary ps-0">Biaya perpanjangan</td>
                                <td class="text-end pe-0 fw-bold">{{ rupiah($tagihan->hargaBerlaku(), 0) }}</td>
                            </tr>
                            <tr>
                                <td class="text-secondary ps-0">Batas pembayaran</td>
                                <td class="text-end pe-0 fw-bold">{{ $tagihan->batasBayar()->translatedFormat('l, j F Y') }}</td>
                            </tr>
                            <tr>
                                <td class="text-secondary ps-0">Sisa waktu</td>
                                <td class="text-end pe-0 fw-bold text-danger">
                                    {{ $sisa > 0 ? $sisa.' hari lagi' : 'Hari ini hari terakhir' }}
                                </td>
                            </tr>
                        </table>

                        {{-- .alert Tabler berupa flex: teksnya harus satu elemen, bila tidak
                             setiap <strong> menjadi kolom tersendiri. --}}
                        <div class="alert alert-danger mb-3" role="alert">
                            <div class="alert-icon"><i class="ti ti-lock" aria-hidden="true"></i></div>
                            <div>
                                Bila pembayaran belum diterima sampai
                                <strong>{{ $tagihan->batasBayar()->translatedFormat('j F Y') }}</strong>,
                                sistem akan <strong>terkunci otomatis</strong> mulai
                                {{ $tagihan->mulaiTerkunci()->translatedFormat('l, j F Y') }} dan tidak dapat dipakai
                                sampai pembayaran diterima.
                            </div>
                        </div>

                        <div class="text-secondary small">
                            @if ($tagihan->kontak())
                                Informasi dan konfirmasi pembayaran: <strong>{{ $tagihan->kontak() }}</strong>
                            @else
                                Untuk informasi dan konfirmasi pembayaran, hubungi pengelola sistem.
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger w-100" x-ref="tutup" x-init="$nextTick(() => $refs.tutup.focus())" @click="buka = false">
                            Saya Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    </div>
@endif
