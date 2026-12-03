<?php
// Salin file ini menjadi config.php lalu isi sesuai server lu.
return [
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,          // XAMPP biasanya 3306 (lu pakai 3307 di Laragon)
    'db_name'  => 'register_po',
    'db_user'  => 'root',
    'db_pass'  => '',
    'timezone' => 'Asia/Jakarta',
    'debug'    => true,          // set false kalau sudah dipakai sungguhan

    // Bukti tanda tangan. Disimpan di luar public supaya tidak bisa diakses langsung.
    'attachment_dir'    => dirname(__DIR__) . '/storage/attachments',
    'max_upload_bytes'  => 10 * 1024 * 1024,   // 10 MB per berkas
    'max_attachments'   => 10,                 // maksimal 10 berkas per dokumen
    'allowed_extensions' => ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'zip'],
    'allowed_mime' => [
        'pdf'  => ['application/pdf'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'doc'  => ['application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/vnd.ms-office'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'],
        'xls'  => ['application/vnd.ms-excel', 'application/CDFV2', 'application/x-ole-storage', 'application/vnd.ms-office'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed'],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip'],
    ],
];
