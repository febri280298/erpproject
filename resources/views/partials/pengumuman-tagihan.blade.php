{{--
    Popup pembayaran sewa hosting & domain — config/tagihan.php, App\Support\TagihanHosting.

    Surat dari pengelola aplikasi (Loka Studio) kepada perusahaan pemilik
    aplikasi, bukan kepada pengguna perorangan: aplikasinya milik perusahaan,
    server penyimpanan dan domainnya yang disewa.

    Muncul sekali per hari per sesi login. Dirender terbuka oleh server, tanpa
    menunggu JavaScript; Alpine hanya menutupnya. Dibungkus satu elemen x-show
    karena .modal Bootstrap memakai display:none bawaan, sehingga x-show yang
    dipasang langsung pada .modal tidak bisa menampilkannya kembali.
--}}
@php($tagihan = app(\App\Support\TagihanHosting::class))
@if (request()->hasSession() && $tagihan->tampilkanPopupSekali(request()->session()))
    @php($sisa = $tagihan->sisaHari())
    @php($perusahaan = $company['name'] ?? config('app.name'))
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

                        <p class="mb-2">Yth. Bapak/Ibu di <strong>{{ $perusahaan }}</strong>,</p>
                        <p class="mb-2">
                            Salam hangat dari kami, {{ $tagihan->pengelola() }}, selaku pengelola aplikasi ERP ini.
                            Terima kasih atas kepercayaan Bapak/Ibu selama ini.
                        </p>
                        <p class="mb-3">
                            Aplikasi ERP ini sepenuhnya milik {{ $perusahaan }}. Namun server penyimpanan tempat
                            aplikasi dan datanya berjalan, beserta domainnya, masih berstatus sewa dan perlu
                            diperpanjang. Untuk itu kami mohon Bapak/Ibu segera melakukan pembayaran perpanjangan
                            sewa hosting dan domain.
                        </p>

                        <table class="table table-sm table-borderless mb-3">
                            @if ($tagihan->hargaLamaBerlaku())
                                <tr>
                                    <td class="text-secondary ps-0">Harga lama, berlaku sampai {{ $tagihan->hargaLamaSampai()->translatedFormat('j F Y') }}</td>
                                    <td class="text-end pe-0 fw-bold">{{ rupiah($tagihan->hargaLama(), 0) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary ps-0">Harga sewa setelah tanggal itu</td>
                                    <td class="text-end pe-0">{{ rupiah($tagihan->hargaBaru(), 0) }}</td>
                                </tr>
                            @else
                                <tr>
                                    <td class="text-secondary ps-0">Harga lama, sampai {{ $tagihan->hargaLamaSampai()->translatedFormat('j F Y') }}</td>
                                    <td class="text-end pe-0 text-secondary"><s>{{ rupiah($tagihan->hargaLama(), 0) }}</s> berakhir</td>
                                </tr>
                                <tr>
                                    <td class="text-secondary ps-0">Biaya perpanjangan sewa sekarang</td>
                                    <td class="text-end pe-0 fw-bold">{{ rupiah($tagihan->hargaBaru(), 0) }}</td>
                                </tr>
                            @endif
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

                        <p class="text-secondary small mb-3">
                            Untuk informasi dan konfirmasi pembayaran, hubungi {{ $tagihan->pengelola() }}@if ($tagihan->kontak()): <strong>{{ $tagihan->kontak() }}</strong>@endif.
                        </p>

                        <div class="small">
                            Hormat kami,<br>
                            <strong>{{ $tagihan->pengelola() }}</strong><br>
                            <span class="text-secondary">Pengelola aplikasi</span>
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
