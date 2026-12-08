<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Satu halaman login untuk semua role dan pendaftaran khusus konsumen.
$routes->get('login', 'AuthController::formLogin');
$routes->post('login', 'AuthController::prosesLogin');
$routes->get('register', 'AuthController::formRegister');
$routes->post('register', 'AuthController::prosesRegister');
$routes->post('logout', 'AuthController::logout');

// Dashboard dan manajemen khusus Admin (dilindungi middleware role:admin).
$routes->group('admin', ['filter' => 'role:admin'], function ($routes) {
    $routes->get('/', 'AdminController::index');
    $routes->post('users/(:num)/toggle-aktif', 'AdminController::toggleAktifUser/$1');
});

// Dashboard dan pantauan pribadi khusus Konsumen (dilindungi middleware role:konsumen).
$routes->group('dashboard', ['filter' => 'role:konsumen'], function ($routes) {
    $routes->get('/', 'KonsumenController::index');
    $routes->post('favorit', 'KonsumenController::tambahFavorit');
    $routes->delete('favorit/(:num)', 'KonsumenController::hapusFavorit/$1');
});

// Endpoint data publik dan aksi pengelolaan wilayah khusus Admin.
$routes->group('panel', function ($routes) {
    $routes->get('data', 'Home::dataLengkap');
    $routes->post('perbarui', 'Home::perbaruiDariLayanan');

    $routes->post('sinkron', 'Home::aksiSinkron', ['filter' => 'role:admin']);
    $routes->post('kirim-cuaca', 'Home::aksiKirimCuaca', ['filter' => 'role:admin']);
    $routes->post('kota', 'Home::tambahKota', ['filter' => 'role:admin']);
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
