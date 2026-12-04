<?php
// Panduan penggunaan untuk pengguna (Admin Departemen). **tebal** menjadi huruf tebal; `kode` menjadi monospace.
$g = function ($s) { return preg_replace(['/\*\*(.+?)\*\*/', '/`(.+?)`/'], ['<b>$1</b>', '<code>$1</code>'], e($s)); };
$chip = function ($s) { return '<span class="t t-' . e($s) . '">' . e(Document::statusLabel($s)) . '</span>'; };

$G = [
    'title' => 'Panduan Pengguna',
    'summary' => 'Panduan ini menjelaskan cara membuat pengajuan (Proposal dan PO), menerbitkan nomor, mengunggah bukti tanda tangan, serta menutup arsip dokumen departemen Anda.',
    'can' => [
        'Membuat Proposal dan PO untuk departemen Anda',
        'Mengubah dokumen selama berstatus **Draft**',
        'Menerbitkan nomor dokumen secara otomatis',
        'Mengunduh dan mencetak PDF setelah dokumen terbit',
        'Mengunggah bukti tanda tangan (lebih dari satu berkas diperbolehkan)',
        'Menutup dokumen setelah bukti tanda tangan diunggah',
        'Memulai revisi dan membuka kembali dokumen yang telah ditutup',
        'Membatalkan dokumen bernomor dengan menyertakan alasan',
        'Menghapus draft yang belum bernomor',
        'Mengganti kata sandi melalui menu **Akun saya**',
    ],
    'cannot' => [
        'Melihat atau mengubah dokumen milik departemen lain',
        'Menghapus dokumen yang telah memiliki nomor',
        'Mengubah dokumen yang berstatus Terbit atau Selesai tanpa melalui revisi',
    ],
    'steps' => [
        ['Membuat dokumen', 'Pilih **Dokumen baru** pada menu di sebelah kiri, kemudian pilih jenis **PO** atau **Proposal**. Lengkapi prioritas dan departemen terkait apabila diperlukan.', 'Dokumen baru selalu berstatus draft dan belum memiliki nomor.'],
        ['Mengisi PO', 'Isi **Vendor**, **Alamat vendor**, dan tipe pembayaran, lalu lengkapi tabel barang yang memuat nama, jumlah, satuan, dan harga. Total dihitung otomatis setelah diskon. Rujukan proposal dapat dikosongkan untuk pembelian langsung.', 'Alamat vendor maksimal 500 karakter.'],
        ['Mengisi Proposal', 'Isi **Subjek**, kemudian tulis rincian barang pada kolom **Barang proposal**. Editor mendukung teks, tabel, daftar, dan gambar. Lengkapi pula isian 5W1H.', 'Ukuran gambar disesuaikan secara otomatis agar dokumen tidak terlalu besar.'],
        ['Menyimpan draft', 'Pilih **Simpan draft**. Dokumen masih dapat diubah dan belum memiliki nomor.', ''],
        ['Menerbitkan dokumen', 'Buka halaman detail dokumen, lalu pilih **Terbitkan**. Sistem membuat nomor secara otomatis dengan format `urut/tgl/bln/DEPT[-DEPT_TERKAIT]/tahun`. Status berubah menjadi **Terbit** dan PDF dapat diunduh.', 'Penomoran dilakukan per departemen, per jenis dokumen, dan diulang setiap tahun.'],
        ['Mengunduh PDF dan menandatangani', 'Pilih **Download PDF**. Dokumen berkop surat dengan ukuran A4 potret. Kolom nama dan tanda tangan sengaja dikosongkan untuk diisi setelah dokumen dicetak.', 'Apabila berkas PDF tidak terunduh, sistem menampilkan halaman siap cetak. Pilih Simpan sebagai PDF pada pengaturan pencetakan.'],
        ['Mengunggah bukti tanda tangan', 'Setelah dokumen ditandatangani, unggah hasil pindai atau foto melalui panel **Bukti tanda tangan**. Lebih dari satu berkas diperbolehkan.', 'Ukuran maksimal 10 MB per berkas dan maksimal 10 berkas per dokumen.'],
        ['Menutup dokumen', 'Apabila bukti telah lengkap, pilih **Tutup dokumen**. Status berubah menjadi **Selesai** dan arsip dinyatakan selesai.', 'Dokumen hanya dapat ditutup apabila minimal satu bukti telah diunggah.'],
        ['Merevisi atau membuka kembali', 'Apabila terdapat kekeliruan, gunakan **Mulai revisi** (dari status Terbit) atau **Buka kembali** (dari status Selesai) dengan menyertakan alasan. Nomor tetap, nomor revisi (Rev.) bertambah satu, kemudian dokumen diterbitkan ulang.', 'Isi dan bukti sebelumnya tetap tersimpan pada riwayat revisi.'],
        ['Membatalkan dokumen', 'Apabila dokumen tidak digunakan, pilih **Batalkan** dan isi alasan pembatalan. Nomor tetap tercatat dan tidak dapat digunakan kembali, serta PDF tidak dapat diunduh.', 'Hanya draft yang belum bernomor yang dapat dihapus.'],
    ],
    'faq' => [
        ['Mengapa tombol Download PDF belum aktif?', 'PDF hanya dapat diunduh pada status Terbit atau Selesai. Dokumen draft belum memiliki nomor.'],
        ['Apakah nomor dokumen dibuat secara manual?', 'Tidak. Nomor dibuat otomatis ketika dokumen diterbitkan, dengan urutan per departemen, per jenis dokumen, dan diulang setiap tahun.'],
        ['Apakah nomor yang telah terbit dapat dihapus?', 'Tidak dapat. Nomor yang telah terbit hanya dapat dibatalkan dengan menyertakan alasan, dan nomornya tetap tercatat.'],
        ['Berapa banyak bukti tanda tangan yang dapat diunggah?', 'Maksimal 10 berkas per dokumen, masing-masing maksimal 10 MB. Jenis berkas yang diterima: PDF, gambar, DOC/DOCX, XLS/XLSX, dan ZIP.'],
        ['Apakah nomor berubah setelah revisi?', 'Tidak. Nomor dokumen tetap; hanya nomor revisi (Rev.) yang bertambah.'],
        ['Bagaimana cara mengganti kata sandi?', 'Buka menu **Akun saya** pada sidebar, kemudian masukkan kata sandi lama dan kata sandi baru.'],
    ],
];
?>
<div class="page-h">
    <div>
        <h1>Panduan</h1>
        <p class="sub">Petunjuk penggunaan aplikasi Pengajuan dan Arsip.</p>
    </div>
    <div class="acts noprint"><button type="button" class="btn sm" onclick="window.print()"><?= icon('down') ?> Cetak / simpan PDF</button></div>
</div>

<div class="hero">
    <h2><?= e($G['title']) ?></h2>
    <p><?= e($G['summary']) ?></p>
</div>

<div class="two">
    <section class="card yes">
        <div class="card-h"><h2>Hal yang dapat Anda lakukan</h2></div>
        <div class="card-b"><ul><?php foreach ($G['can'] as $t): ?><li><?= $g($t) ?></li><?php endforeach; ?></ul></div>
    </section>
    <section class="card no">
        <div class="card-h"><h2>Hal yang tidak dapat dilakukan</h2></div>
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
            <?= $chip('draft') ?><span class="arr"><?= icon('next') ?> Terbitkan <?= icon('next') ?></span>
            <?= $chip('terbit') ?><span class="arr"><?= icon('next') ?> Unggah bukti + Tutup <?= icon('next') ?></span>
            <?= $chip('closed') ?>
        </div>
        <div class="flow">
            <?= $chip('draft') ?><span class="arr">atau</span><?= $chip('terbit') ?>
            <span class="arr"><?= icon('next') ?> Batalkan + alasan <?= icon('next') ?></span><?= $chip('batal') ?>
        </div>
        <div class="callout">Pada revisi, <b>nomor tetap</b>, nomor revisi (Rev.) bertambah satu, dan isi sebelumnya disimpan. Dokumen <b>Selesai</b> dapat dibuka kembali dengan menyertakan alasan.</div>
        <div class="tw"><table>
            <thead><tr><th>Status</th><th>Artinya</th><th>PDF</th><th>Dapat diubah</th></tr></thead>
            <tbody>
                <tr><td><?= $chip('draft') ?></td><td>Masih disusun; draft baru belum bernomor</td><td>Belum dapat diunduh</td><td>Ya</td></tr>
                <tr><td><?= $chip('terbit') ?></td><td>Nomor telah terbit, menunggu bukti tanda tangan</td><td>Dapat diunduh</td><td>Tidak (melalui revisi)</td></tr>
                <tr><td><?= $chip('closed') ?></td><td>Bukti tanda tangan telah diunggah, arsip selesai</td><td>Dapat diunduh</td><td>Tidak (melalui buka kembali)</td></tr>
                <tr><td><?= $chip('batal') ?></td><td>Dibatalkan dengan alasan; nomor tetap tercatat</td><td>Tidak dapat diunduh</td><td>Tidak</td></tr>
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