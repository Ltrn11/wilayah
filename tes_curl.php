<?php
// Skrip diagnosa: cek apakah PHP bisa memanggil API publik lewat cURL.
// Jalankan dari folder app-wilayah:  php tes_curl.php

echo "PHP versi      : " . PHP_VERSION . "\n";
echo "php.ini dipakai: " . (php_ini_loaded_file() ?: '(tidak ada)') . "\n";
echo "ekstensi curl  : " . (extension_loaded('curl') ? 'AKTIF' : 'TIDAK AKTIF') . "\n";
echo "ekstensi openssl: " . (extension_loaded('openssl') ? 'AKTIF' : 'TIDAK AKTIF') . "\n";
echo "curl.cainfo    : " . (ini_get('curl.cainfo') ?: '(kosong)') . "\n";
echo "openssl.cafile : " . (ini_get('openssl.cafile') ?: '(kosong)') . "\n\n";

if (! extension_loaded('curl')) {
    exit("Ekstensi curl belum aktif. Aktifkan 'extension=curl' di php.ini lalu restart terminal.\n");
}

$urls = [
    'emsifa provinsi' => 'https://emsifa.github.io/api-wilayah-indonesia/api/provinces.json',
    'emsifa kota 12'  => 'https://emsifa.github.io/api-wilayah-indonesia/api/regencies/12.json',
    'geocoding Medan' => 'https://geocoding-api.open-meteo.com/v1/search?name=Medan&count=1&countryCode=ID',
];

foreach ($urls as $nama => $url) {
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $body = curl_exec($c);
    $kode = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $err  = curl_errno($c) . ' ' . curl_error($c);
    curl_close($c);

    $ok = ($kode === 200 && $body !== false);
    echo ($ok ? '[OK]    ' : '[GAGAL] ') . str_pad($nama, 16) . " HTTP {$kode}";
    echo $ok ? '  (' . strlen($body) . " byte)\n" : "  error: {$err}\n";
}
