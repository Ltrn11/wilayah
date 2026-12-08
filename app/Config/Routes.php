<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('panel', function ($routes) {
    $routes->get('data', 'Home::dataLengkap');
    $routes->post('perbarui', 'Home::perbaruiDariLayanan');
    $routes->post('admin/login', 'Home::loginAdmin');
    $routes->post('admin/logout', 'Home::logoutAdmin');

    $routes->post('sinkron', 'Home::aksiSinkron', ['filter' => 'adminauth']);
    $routes->post('kirim-cuaca', 'Home::aksiKirimCuaca', ['filter' => 'adminauth']);
    $routes->post('kota', 'Home::tambahKota', ['filter' => 'adminauth']);
    $routes->delete('kota/(:num)', 'Home::hapusKota/$1', ['filter' => 'adminauth']);
});

$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('wilayah/sinkron', 'Wilayah::sinkronKota');
    $routes->post('wilayah/kirim-ke-cuaca', 'Wilayah::kirimKeCuaca');
    $routes->get('wilayah/ringkasan', 'Wilayah::ringkasan');
    $routes->get('kota', 'Wilayah::daftarKota');
    $routes->post('cuaca-masuk', 'Wilayah::terimaCuaca');
    $routes->post('gempa-masuk', 'Wilayah::terimaGempa');
});