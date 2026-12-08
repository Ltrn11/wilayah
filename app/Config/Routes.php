<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Autentikasi pengelola (hanya akun admin terdaftar di database, tanpa pendaftaran publik).
$routes->get('login', 'AuthController::formLogin');
$routes->post('login', 'AuthController::prosesLogin');
$routes->post('logout', 'AuthController::logout');

// Halaman pengelolaan khusus admin (tersembunyi dari navbar publik, dilindungi role:admin).
$routes->group('admin', ['filter' => 'role:admin'], function ($routes) {
    $routes->get('/', 'AdminController::index');
});

// Endpoint data publik dan aksi tulis khusus admin.
$routes->group('panel', function ($routes) {
    $routes->get('data', 'Home::dataLengkap');
    $routes->post('perbarui', 'Home::perbaruiDariLayanan');

    $routes->post('sinkron', 'Home::aksiSinkron', ['filter' => 'role:admin']);
    $routes->post('kirim-cuaca', 'Home::aksiKirimCuaca', ['filter' => 'role:admin']);
    $routes->post('kota', 'Home::tambahKota', ['filter' => 'role:admin']);
    $routes->put('kota/(:num)', 'Home::ubahKota/$1', ['filter' => 'role:admin']);
    $routes->post('kota/(:num)', 'Home::ubahKota/$1', ['filter' => 'role:admin']);
    $routes->delete('kota/(:num)', 'Home::hapusKota/$1', ['filter' => 'role:admin']);
});

// Endpoint integrasi antar-server kelompok (menggunakan filter API key).
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('wilayah/sinkron', 'Wilayah::sinkronKota');
    $routes->post('wilayah/kirim-ke-cuaca', 'Wilayah::kirimKeCuaca');
    $routes->get('wilayah/ringkasan', 'Wilayah::ringkasan');
    $routes->get('kota', 'Wilayah::daftarKota');
    $routes->post('cuaca-masuk', 'Wilayah::terimaCuaca');
    $routes->post('gempa-masuk', 'Wilayah::terimaGempa');
});
