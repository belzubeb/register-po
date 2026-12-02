<?php
// Teks panduan per peran. **tebal** jadi huruf tebal; `kode` jadi monospace.
$g = function ($s) { return preg_replace(['/\*\*(.+?)\*\*/', '/`(.+?)`/'], ['<b>$1</b>', '<code>$1</code>'], e($s)); };
$chip = function ($s) { return '<span class="t t-' . e($s) . '">' . e(Document::statusLabel($s)) . '</span>'; };

$guide = [
    'admin' => [
        'label' => 'Admin dept',
        'title' => 'Panduan Admin Departemen',
        'summary' => 'Lu yang membuat pengajuan (PO/Proposal), menerbitkan nomor, mengunggah bukti tanda tangan, dan menutup arsipnya.',
        'can' => [
            'Membuat PO dan Proposal untuk departemen lu',
            'Mengubah dokumen selama masih **Draft**',
            'Menerbitkan nomor dokumen secara otomatis',
            'Mengunduh dan mencetak PDF setelah dokumen terbit',
            'Mengunggah bukti tanda tangan (boleh lebih dari satu berkas)',
            'Menutup dokumen setelah bukti tanda tangan diunggah',
            'Memulai revisi dan membuka kembali dokumen',
            'Membatalkan dokumen bernomor dengan alasan wajib',
            'Menghapus draft yang belum bernomor',
            'Mengganti password sendiri lewat menu **Akun saya**',
        ],
        'cannot' => [
            'Melihat atau mengubah dokumen departemen lain',
            'Membuka menu Aktivitas atau Pengguna (khusus Developer)',
            'Menghapus dokumen yang sudah punya nomor',
        ],
        'steps' => [
            ['Buat dokumen', 'Klik **Dokumen baru** di menu kiri, pilih jenis **PO** atau **Proposal**, lalu isi prioritas dan dept terkait kalau ada.', 'Dokumen baru selalu mulai sebagai draft dan belum bernomor.'],
            ['Isi PO', 'Isi **Vendor** dan **Alamat vendor**, tipe bayar, lalu tabel barang: nama, qty, satuan, harga. Total dihitung otomatis setelah diskon. Rujukan proposal boleh dikosongkan untuk pembelian langsung.', 'Alamat vendor maksimal 500 karakter.'],
            ['Isi Proposal', 'Isi **Subjek**, lalu bagian **Barang proposal** di editor WYSIWYG: teks, tabel, daftar, dan gambar. Lengkapi juga isian 5W1H.', 'Gambar otomatis dikecilkan supaya dokumen tidak berat.'],
            ['Simpan draft', 'Klik **Simpan draft**. Dokumen masih bebas diubah dan belum punya nomor.', ''],
            ['Terbitkan', 'Buka detail dokumen, klik **Terbitkan**. Sistem membuat nomor otomatis dengan format `urut/tgl/bln/DEPT[-DEPT_TERKAIT]/tahun`. Status jadi **Terbit** dan PDF langsung bisa diunduh.', 'Nomor dibuat per departemen, per jenis, dan reset tiap tahun.'],
            ['Download PDF dan tanda tangan', 'Klik **Download PDF**. PDF berkop surat, A4 portrait. Kolom nama dan tanda tangan sengaja kosong: cetak lalu isi tangan.', 'Kalau Dompdf belum terpasang, aplikasi membuka halaman siap cetak; pilih Simpan sebagai PDF.'],
            ['Unggah bukti tanda tangan', 'Setelah ditandatangani, unggah hasil scan/foto lewat panel **Bukti tanda tangan**. Boleh lebih dari satu berkas.', 'Maksimal 10 MB per berkas dan 10 berkas per dokumen.'],
            ['Tutup dokumen', 'Kalau bukti sudah lengkap, klik **Tutup dokumen**. Status jadi **Closed** dan arsip dianggap selesai.', 'Tutup hanya bisa kalau minimal satu bukti sudah diunggah.'],
            ['Revisi atau buka kembali', 'Ada yang salah? Pakai **Mulai revisi** (dari Terbit) atau **Buka kembali** (dari Closed) dengan alasan wajib. Nomor tetap, Rev. naik satu, lalu terbitkan ulang.', 'Isi dan bukti lama tetap tersimpan di riwayat.'],
            ['Batalkan kalau perlu', 'Kalau dokumen memang tidak dipakai, klik **Batalkan** dan isi alasan. Nomor tetap tercatat dan tidak dipakai lagi, tapi PDF tidak bisa diunduh.', 'Hanya draft tanpa nomor yang boleh dihapus.'],
        ],
        'faq' => [
            ['Kenapa tombol Download PDF belum aktif?', 'PDF hanya aktif saat status Terbit atau Closed. Draft masih belum bernomor.'],
            ['Nomor dokumen dibuat manual?', 'Tidak. Nomor otomatis dibuat saat klik Terbitkan, dengan urutan per departemen, per jenis, dan reset tiap tahun.'],
            ['Bisa hapus nomor yang sudah terbit?', 'Tidak. Nomor yang sudah terbit hanya bisa dibatalkan dengan alasan, dan nomornya tetap tercatat.'],
            ['Bukti tanda tangan boleh berapa berkas?', 'Maksimal 10 berkas per dokumen, masing-masing maksimal 10 MB. Jenis yang diterima: PDF, gambar, DOC/DOCX, XLS/XLSX, dan ZIP.'],
            ['Nomor berubah setelah revisi?', 'Tidak. Nomor tetap; hanya nomor revisi (Rev.) yang naik.'],
            ['Lupa atau mau ganti password?', 'Buka menu **Akun saya** di sidebar, masukkan password lama dan password baru.'],
        ],
    ],
    'dev' => [
        'label' => 'Developer',
        'title' => 'Panduan Developer',
        'summary' => 'Lu memantau seluruh dokumen lintas departemen dan mengelola akun. Lu tidak ikut membuat atau mengubah dokumen.',
        'can' => [
            'Melihat semua dokumen dari semua departemen, lengkap dengan harga',
            'Mengunduh dan mencetak PDF dokumen berstatus Terbit atau Closed',
            'Membuka halaman **Aktivitas** (log seluruh tindakan)',
            'Menambah, mengubah, dan mereset password akun',
            'Mengganti password sendiri lewat menu **Akun saya**',
        ],
        'cannot' => [
            'Membuat, mengubah, menerbitkan, atau menghapus dokumen',
            'Mengunggah bukti tanda tangan atau menutup dokumen',
            'Membatalkan atau merevisi dokumen',
        ],
        'steps' => [
            ['Pantau Dashboard', 'Dashboard Developer menampilkan jumlah dokumen per status dari semua departemen, dokumen terbaru, dan aktivitas terakhir.', ''],
            ['Telusuri dokumen', 'Menu **Dokumen** bisa difilter per jenis, status, tahun, departemen, dan dokumen terbit yang belum ada buktinya.', ''],
            ['Audit lewat Aktivitas', 'Menu **Aktivitas** mencatat siapa melakukan apa dan kapan: dibuat, diterbitkan, bukti diunggah, ditutup, dibatalkan, direvisi, PDF diunduh.', ''],
            ['Kelola akun', 'Menu **Pengguna**: tambah akun, ubah nama/email/peran/departemen, atau reset password. Admin wajib punya departemen; Developer tidak.', ''],
            ['Pemeliharaan', 'Matikan `debug` di `app/config.php` saat produksi, pakai HTTPS, dan backup database serta folder `storage/attachments` berkala.', 'Setelah update versi, jalankan file migrasi SQL yang disertakan sekali saja.'],
        ],
        'faq' => [
            ['Akun contoh dari seed passwordnya apa?', 'Password semua akun seed adalah `ganti-ini-2026`. Ganti sebelum dipakai sungguhan lewat menu Pengguna atau Akun saya.'],
            ['PDF jadi halaman cetak, bukan file?', 'Dompdf belum terpasang. Jalankan `composer install` di folder proyek. Tanpa itu, aplikasi memakai cadangan cetak browser.'],
            ['Install aplikasi ke HP (PWA) nggak muncul?', 'Butuh HTTPS atau localhost. Buka lewat Chrome lalu pilih Install atau Tambahkan ke layar utama.'],
            ['Di mana file bukti tanda tangan disimpan?', 'Di folder `storage/attachments/` (di luar `public`), dengan nama acak. Akses hanya lewat aplikasi setelah login.'],
        ],
    ],
];

if (!isset($guide[$role])) { $role = 'admin'; }
$G = $guide[$role];
?>
<div class="page-h">
    <div>
        <h1>Panduan</h1>
        <p class="sub">Pilih peran untuk melihat langkah kerjanya.</p>
    </div>
    <div class="acts noprint"><button type="button" class="btn sm" onclick="window.print()"><?= icon('down') ?> Cetak / simpan PDF</button></div>
</div>

<nav class="tabs" aria-label="Pilih peran">
    <?php foreach ($guide as $k => $x): ?>
        <a href="<?= e(url('panduan', ['role' => $k])) ?>"<?= $k === $role ? ' class="on" aria-current="page"' : '' ?>><?= e($x['label']) ?><?php if ($k === $mine): ?><span class="me">(peran lu)</span><?php endif; ?></a>
    <?php endforeach; ?>
</nav>

<div class="hero">
    <h2><?= e($G['title']) ?></h2>
    <p><?= e($G['summary']) ?></p>
</div>

<div class="two">
    <section class="card yes">
        <div class="card-h"><h2>Yang bisa lu lakukan</h2></div>
        <div class="card-b"><ul><?php foreach ($G['can'] as $t): ?><li><?= $g($t) ?></li><?php endforeach; ?></ul></div>
    </section>
    <section class="card no">
        <div class="card-h"><h2>Yang nggak bisa</h2></div>
        <div class="card-b"><ul><?php foreach ($G['cannot'] as $t): ?><li><?= $g($t) ?></li><?php endforeach; ?></ul></div>
    </section>
</div>

<section class="card">
    <div class="card-h"><h2>Langkah kerja</h2></div>
    <div class="card-b">
        <ol class="gsteps">
            <?php foreach ($G['steps'] as $s): ?>
                <li>
                    <div>
                        <b class="t1"><?= e($s[0]) ?></b>
                        <div><?= $g($s[1]) ?></div>
                        <?php if (!empty($s[2])): ?><div class="tip"><?= $g($s[2]) ?></div><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="card">
    <div class="card-h"><h2>Alur dokumen</h2></div>
    <div class="card-b stack">
        <div class="flow">
            <?= $chip('draft') ?><span class="arr">&rarr; Terbitkan &rarr;</span>
            <?= $chip('terbit') ?><span class="arr">&rarr; Unggah bukti + Tutup &rarr;</span>
            <?= $chip('closed') ?>
        </div>
        <div class="flow">
            <?= $chip('draft') ?><span class="arr">atau</span><?= $chip('terbit') ?>
            <span class="arr">&rarr; Batalkan + alasan &rarr;</span><?= $chip('batal') ?>
        </div>
        <div class="callout">Revisi: <b>nomor tetap</b>, Rev. naik satu, isi lama disimpan. <b>Closed</b> bisa dibuka kembali lewat revisi dengan alasan wajib.</div>
        <div class="tw"><table>
            <thead><tr><th>Status</th><th>Artinya</th><th>PDF</th><th>Bisa diubah</th></tr></thead>
            <tbody>
                <tr><td><?= $chip('draft') ?></td><td>Masih disusun; draft baru belum bernomor</td><td>Belum</td><td>Ya</td></tr>
                <tr><td><?= $chip('terbit') ?></td><td>Nomor sudah terbit, menunggu bukti tanda tangan</td><td>Bisa</td><td>Tidak (lewat revisi)</td></tr>
                <tr><td><?= $chip('closed') ?></td><td>Bukti tanda tangan sudah diunggah, arsip selesai</td><td>Bisa</td><td>Tidak (lewat buka kembali)</td></tr>
                <tr><td><?= $chip('batal') ?></td><td>Dibatalkan dengan alasan; nomor tetap tercatat</td><td>Tidak</td><td>Tidak</td></tr>
            </tbody>
        </table></div>
    </div>
</section>

<section class="card">
    <div class="card-h"><h2>Tanya jawab</h2></div>
    <div class="card-b faq">
        <?php foreach ($G['faq'] as $f): ?>
            <details><summary><?= e($f[0]) ?></summary><p><?= $g($f[1]) ?></p></details>
        <?php endforeach; ?>
    </div>
</section>
