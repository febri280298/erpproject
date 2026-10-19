/**
 * Menguji pengubahan surat jalan yang masih draft.
 *
 * Draft belum menyentuh stok maupun jurnal, jadi isinya boleh dibetulkan —
 * tetapi tidak lebih dari itu. Yang diperiksa:
 *
 *  1. Draft dari pesanan: jumlah yang terisi adalah isi draft, bukan sisa
 *     pesanan; nomor dokumen tidak berubah; batas sisa pesanan tetap
 *     ditegakkan server walau batas di peramban dilewati.
 *  2. Draft lepas: produk, jumlah, dan keterangan baris termuat kembali, baris
 *     bisa ditambah, dan customer terkunci karena inisialnya sudah menjadi
 *     bagian nomor surat jalan.
 *  3. Surat jalan yang sudah diposting: tidak ada tombol Ubah, dan alamat
 *     ubahnya ditolak.
 *
 * Setiap draft yang dibuat uji ini dihapus lagi di akhir. Bila tidak ada
 * pesanan yang menunggu kiriman, uji membuat satu pesanan sendiri lalu
 * membatalkannya di akhir — pesanan batal itu tetap tercatat, karena pesanan
 * yang pernah dikonfirmasi memang tidak bisa dihapus.
 *
 * Jalankan: node tests/e2e/ubah-surat-jalan.mjs   (HEADED=1 untuk melihatnya)
 */
import { chromium } from 'playwright';

const PANGKAL = 'http://127.0.0.1:7001';

const browser = await chromium.launch({ channel: 'chrome', headless: !process.env.HEADED });
const ctx = await browser.newContext({ viewport: { width: 1700, height: 1000 } });
const page = await ctx.newPage();

const galat = [];
page.on('pageerror', (e) => galat.push(e.message));

let gagal = 0;
const lapor = (nama, hasil, ket = '') => {
    hasil || gagal++;
    console.log(`  ${nama.padEnd(52)} ${hasil ? 'LOLOS' : 'GAGAL'}  ${ket}`);
};

await page.goto(`${PANGKAL}/login`);
await page.fill('input[name="email"]', 'admin@bonecomtricom.com');
await page.fill('input[name="password"]', 'password');
await page.click('form button[type="submit"]');
await page.waitForURL('**/dashboard');

/** Id draft yang dibuat uji ini, untuk dihapus di akhir. */
const dibuat = [];

/** Memilih lewat kotak cari, seperti pengguna: klik, ketik, Enter. */
const pilih = async (nama, ketik) => {
    const kotak = page.locator(`select[name="${nama}"] + .ts-wrapper .ts-control`);

    await kotak.first().click();
    await page.waitForTimeout(250);
    await page.keyboard.type(ketik);
    await page.waitForTimeout(420);
    await page.keyboard.press('Enter');
    await page.waitForTimeout(300);
};

/** Kirim POST bertoken seperti tombol aksi di halaman (konfirmasi, batal, hapus). */
const kirim = (jalur, metode = null) => page.evaluate(async ([jalur, metode]) => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const isi = `_token=${encodeURIComponent(token)}` + (metode ? `&_method=${metode}` : '');

    await fetch(jalur, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: isi,
    });
}, [jalur, metode]);

/** Data Alpine milik form dengan komponen tertentu. */
const dataAlpine = (komponen) => page.evaluate((komponen) => {
    const el = document.querySelector(`[x-data*="${komponen}"]`);
    const data = window.Alpine?.$data(el) ?? el._x_dataStack?.[0];

    return { products: data.products.slice(0, 2).map((p) => ({ id: String(p.id), sku: p.sku })) };
}, komponen);

const isianJumlah = () => page.evaluate(() =>
    [...document.querySelectorAll('input[name$="[quantity]"]')].map((i) => Number(i.value)));

const pesan = async () => (await page.locator('.alert').allInnerTexts()).join(' | ').replace(/\s+/g, ' ');

const simpan = async (label) => {
    await page.click(`button[type="submit"]:has-text("${label}")`);
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(400);
};

const bukaUbah = async (id) => {
    await page.goto(`${PANGKAL}/delivery-orders/${id}/edit`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(600);
};

/* ------------------------------------------- 1. Draft dari pesanan penjualan */

console.log('\n  Draft dari pesanan penjualan');

await page.goto(`${PANGKAL}/delivery-orders/create`, { waitUntil: 'networkidle' });

let soId = await page.evaluate(() =>
    document.querySelector('select[name="sales_order_id"] option[value]:not([value=""])')?.value ?? null);
let soDibuat = null;

if (! soId) {
    // Tidak ada pesanan terbuka: buat satu lewat form, lalu konfirmasi.
    await page.goto(`${PANGKAL}/sales-orders/create?mode=manual`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(600);

    const pelangganSo = await page.evaluate(() =>
        [...document.querySelectorAll('select[name="partner_id"] option')].find((o) => o.value)?.textContent.trim());
    const { products } = await dataAlpine('docItems');

    await pilih('partner_id', pelangganSo);
    await pilih('items[0][product_id]', products[0].sku);
    await page.fill('input[name="items[0][quantity]"]', '5');

    if (! Number(await page.inputValue('input[name="items[0][unit_price]"]'))) {
        await page.fill('input[name="items[0][unit_price]"]', '10000');
    }

    await page.locator('.page-body form button[type="submit"].btn-primary').last().click();
    await page.waitForURL(/\/sales-orders\/\d+$/);

    soDibuat = Number(new URL(page.url()).pathname.split('/').pop());
    await kirim(`/sales-orders/${soDibuat}/approve`);
    soId = String(soDibuat);
    console.log(`  (pesanan uji #${soDibuat} dibuat dan dikonfirmasi)`);
}

if (! soId) {
    console.log('  Tidak ada pesanan siap kirim — bagian ini dilewati.');
} else {
    await page.goto(`${PANGKAL}/delivery-orders/create?sales_order_id=${soId}`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(500);

    const sisa = await isianJumlah();

    // Satu baris dibuat lebih kecil dari sisanya, supaya terlihat apakah form
    // ubah membaca isi draft atau sekadar mengisi ulang sisa pesanan.
    const k = Math.max(0, sisa.findIndex((n) => n >= 2));
    const isiAwal = sisa[k] >= 2 ? 1 : sisa[k];
    await page.locator('input[name$="[quantity]"]').nth(k).fill(String(isiAwal));
    await simpan('Simpan sebagai Draft');

    const id = Number(new URL(page.url()).pathname.split('/').pop());
    dibuat.push(id);
    const nomor = (await page.locator('.page-title').innerText()).trim();

    lapor('Tombol Ubah tampil pada draft', await page.locator('a[href$="/edit"]').count() > 0);

    await page.locator('.page-header a[href$="/edit"]').first().click();
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(500);

    lapor('Judul halaman ubah', (await page.locator('.page-title').innerText()).includes('Ubah Surat Jalan'));
    lapor('Nomor draft tampil di subjudul', (await page.locator('.page-pretitle').innerText()).includes(nomor), nomor);

    const terisi = await isianJumlah();
    lapor('Jumlah terisi dari draft, bukan sisa pesanan', terisi[k] === isiAwal,
        `baris ${k + 1}: ${terisi[k]} (draft ${isiAwal}, sisa ${sisa[k]})`);

    // Ubah kepala dan satu jumlah.
    const isiBaru = sisa[k] >= 2 ? 2 : sisa[k];
    await page.fill('input[name="driver_name"]', 'Pengemudi Uji Ubah');
    await page.fill('input[name="vehicle_no"]', 'B 1234 UJI');
    await page.locator('input[name$="[quantity]"]').nth(k).fill(String(isiBaru));
    await simpan('Simpan Perubahan');

    lapor('Tersimpan dengan pesan berhasil', /berhasil diperbarui/.test(await pesan()), await pesan());
    lapor('Nomor tidak berubah', (await page.locator('.page-title').innerText()).trim() === nomor);

    const halaman = await page.locator('.page-body').innerText();
    lapor('Pengemudi & kendaraan tersimpan',
        halaman.includes('Pengemudi Uji Ubah') && halaman.includes('B 1234 UJI'));

    await bukaUbah(id);
    lapor('Jumlah baru tersimpan', (await isianJumlah())[k] === isiBaru, `baris ${k + 1}: ${(await isianJumlah())[k]}`);

    // Batas di peramban dilepas dengan sengaja: server harus tetap menolak.
    const lebih = sisa[k] + 5;
    await page.locator('input[name$="[quantity]"]').nth(k).evaluate((el) => el.removeAttribute('max'));
    await page.locator('input[name$="[quantity]"]').nth(k).fill(String(lebih));
    await simpan('Simpan Perubahan');

    lapor('Melebihi sisa pesanan ditolak server', /melebihi sisa pesanan/i.test(await pesan()), await pesan());

    await bukaUbah(id);
    lapor('Isi draft tidak berubah setelah ditolak', (await isianJumlah())[k] === isiBaru);
}

/* ------------------------------------------------------- 2. Draft lepas */

console.log('\n  Draft lepas (tanpa pesanan)');

await page.goto(`${PANGKAL}/delivery-orders/create?mode=manual`, { waitUntil: 'networkidle' });
await page.waitForTimeout(600);

const pelanggan = await page.evaluate(() =>
    [...document.querySelectorAll('select[name="partner_id"] option')].find((o) => o.value)?.textContent.trim());

const produk = (await dataAlpine('deliveryItems')).products;

await pilih('partner_id', pelanggan);
await pilih('items[0][product_id]', produk[0].sku);
await page.fill('input[name="items[0][quantity]"]', '2');
await page.fill('input[name="items[0][notes]"]', 'Catatan baris uji');
await simpan('Simpan sebagai Draft');

const idLepas = Number(new URL(page.url()).pathname.split('/').pop());
dibuat.push(idLepas);

await bukaUbah(idLepas);

lapor('Customer tampil terkunci',
    await page.locator('select[name="partner_id"]').count() === 0
    && (await page.locator('input[disabled]').first().inputValue()) === pelanggan, pelanggan);

const kotakProduk = (await page.locator('select[name="items[0][product_id]"] + .ts-wrapper .ts-control').innerText()).trim();
lapor('Produk baris termuat di kotak cari', kotakProduk.includes(produk[0].sku), kotakProduk);
lapor('Produk baris termuat di select asli',
    await page.locator('select[name="items[0][product_id]"]').inputValue() === produk[0].id);
lapor('Jumlah baris termuat', (await isianJumlah())[0] === 2);
lapor('Keterangan baris termuat', await page.inputValue('input[name="items[0][notes]"]') === 'Catatan baris uji');

await page.fill('input[name="items[0][quantity]"]', '3');
await page.click('button:has-text("Tambah Baris")');
await page.waitForTimeout(400);
await pilih('items[1][product_id]', produk[1].sku);
await page.fill('input[name="items[1][quantity]"]', '1');
await simpan('Simpan Perubahan');

lapor('Tersimpan dengan pesan berhasil', /berhasil diperbarui/.test(await pesan()), await pesan());

await bukaUbah(idLepas);
const akhir = await page.evaluate(() => [...document.querySelectorAll('select[name$="[product_id]"]')].map((s) => s.value));
lapor('Dua baris dengan produk yang benar', JSON.stringify(akhir) === JSON.stringify([produk[0].id, produk[1].id]), akhir.join(', '));
lapor('Jumlah kedua baris tersimpan', JSON.stringify(await isianJumlah()) === '[3,1]', (await isianJumlah()).join(', '));
lapor('Keterangan baris pertama bertahan', await page.inputValue('input[name="items[0][notes]"]') === 'Catatan baris uji');

/* ------------------------------------------- 3. Surat jalan yang diposting */

console.log('\n  Surat jalan yang sudah diposting');

await page.goto(`${PANGKAL}/delivery-orders?status=posted`, { waitUntil: 'networkidle' });

const terposting = await page.evaluate(() =>
    document.querySelector('.page-body table tbody a[href*="/delivery-orders/"]')?.getAttribute('href') ?? null);

if (! terposting) {
    console.log('  Belum ada surat jalan terposting — bagian ini dilewati.');
} else {
    await page.goto(new URL(terposting, PANGKAL).href, { waitUntil: 'networkidle' });
    lapor('Tidak ada tombol Ubah', await page.locator('.page-header a[href$="/edit"]').count() === 0);

    const res = await page.goto(`${new URL(terposting, PANGKAL).href}/edit`);
    lapor('Alamat ubah ditolak', res.status() === 403, `status ${res.status()}`);
}

/* ------------------------------------------------------------ Bersih-bersih */

await page.goto(`${PANGKAL}/delivery-orders`, { waitUntil: 'networkidle' });

for (const id of dibuat) {
    await kirim(`/delivery-orders/${id}`, 'DELETE');
    const status = await page.evaluate(async (id) => (await fetch(`/delivery-orders/${id}`)).status, id);

    lapor(`Draft uji #${id} dihapus`, status === 404, `status ${status}`);
}

if (soDibuat) {
    await kirim(`/sales-orders/${soDibuat}/cancel`);
    console.log(`  (pesanan uji #${soDibuat} dibatalkan)`);
}

console.log(galat.length ? `\n  GALAT JS: ${galat.join(' | ')}` : '\n  Tidak ada galat JavaScript.');
gagal += galat.length ? 1 : 0;

await browser.close();
console.log(gagal === 0 ? '  Semua pemeriksaan lolos.' : `  ${gagal} pemeriksaan gagal.`);
process.exit(gagal === 0 ? 0 : 1);
