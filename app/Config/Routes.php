<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('wilayah/sinkron', 'Wilayah::sinkronKota');
    $routes->post('wilayah/kirim-ke-cuaca', 'Wilayah::kirimKeCuaca');
    $routes->get('wilayah/ringkasan', 'Wilayah::ringkasan');
    $routes->get('kota', 'Wilayah::daftarKota');
    $routes->post('cuaca-masuk', 'Wilayah::terimaCuaca');
    $routes->post('gempa-masuk', 'Wilayah::terimaGempa');
});