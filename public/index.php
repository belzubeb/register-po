<?php
require __DIR__ . '/../app/bootstrap.php';

// route:METODE => [fungsi, publik?]
$routes = [
    'login:GET'            => ['auth_form', true],
    'login:POST'           => ['auth_login', true],
    'logout:POST'          => ['auth_logout', false],
    'dashboard:GET'        => ['dashboard_index', false],
    'documents:GET'        => ['documents_index', false],
    'documents/create:GET' => ['documents_create', false],
    'documents/store:POST' => ['documents_store', false],
    'documents/show:GET'   => ['documents_show', false],
    'documents/edit:GET'   => ['documents_edit', false],
    'documents/update:POST'     => ['documents_update', false],
    'documents/delete:POST'     => ['documents_delete', false],
    'documents/terbitkan:POST'  => ['documents_terbitkan', false],
    'documents/batalkan:POST'   => ['documents_batalkan', false],
    'documents/tutup:POST'      => ['documents_tutup', false],
    'documents/revise:POST'     => ['documents_revise', false],
    'documents/bukakembali:POST'=> ['documents_bukakembali', false],
    'documents/preview:GET'     => ['documents_preview', false],
    'documents/download:GET'    => ['documents_download', false],
    'documents/bukti/upload:POST'   => ['documents_bukti_upload', false],
    'documents/lampiran/upload:POST' => ['documents_lampiran_upload', false],
    'documents/xlsx-preview:POST'   => ['documents_xlsx_preview', false],
    'documents/ref-body:GET'        => ['documents_ref_body', false],
    'documents/bukti/download:GET'  => ['documents_bukti_download', false],
    'documents/bukti/preview:GET'   => ['documents_bukti_preview', false],
    'documents/bukti/delete:POST'   => ['documents_bukti_delete', false],
    'panduan:GET'          => ['panduan_index', false],
    'activity:GET'         => ['activity_index', false],
    'users:GET'            => ['users_index', false],
    'users/store:POST'     => ['users_store', false],
    'users/update:POST'    => ['users_update', false],
    'users/password:POST'  => ['users_password', false],
    'akun:GET'             => ['akun_index', false],
    'akun/password:POST'   => ['akun_password', false],
];

$route = isset($_GET['r']) ? (string) $_GET['r'] : 'dashboard';
$method = $_SERVER['REQUEST_METHOD'];
$key = $route . ':' . $method;

if (!isset($routes[$key])) { abort(404, 'Halaman tidak ditemukan.'); }
list($handler, $public) = $routes[$key];

if (!$public && !Auth::check()) { redirect('login'); }
if ($method === 'POST') {
    $limit = ini_bytes(ini_get('post_max_size'));
    $len = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
    if (empty($_POST) && empty($_FILES) && $limit > 0 && $len > $limit) {
        flash_set('errors', 'Ukuran total data atau berkas melebihi batas server (' . ini_get('post_max_size') . ').');
        back('dashboard');
    }
    verify_csrf();
}

$handler();
