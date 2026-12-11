<?php

namespace App\Controllers\Api;

use App\Libraries\ApiClient;
use App\Models\{KotaModel, CuacaKotaModel, GempaTerdekatModel};
use CodeIgniter\RESTful\ResourceController;

class Wilayah extends ResourceController
{
    protected $format = 'json';

    // 11 = Aceh, 12 = Sumatera Utara, 13 = Sumatera Barat (cek di provinces.json)
    private array $provinsiId = ['11', '12', '13'];
    private float $batasKm    = 500;

        // Kotak koordinat per provinsi: [lat_min, lat_maks, lon_min, lon_maks]
    private array $kotakProvinsi = [
        '11' => [1.8, 6.3, 94.9, 98.6],
        '12' => [0.3, 4.4, 97.0, 100.6],
        '13' => [-3.4, 0.95, 98.5, 102.5],
    ];

    // POST /api/wilayah/sinkron : ambil kota dari emsifa + koordinat dari geocoding
    public function sinkronKota()
    {
        // Proses ini memanggil geocoding puluhan kali, jadi jangan dibatasi waktu 30 detik
        set_time_limit(0);

        $model    = new KotaModel();
        $provinsi = ApiClient::publik('http://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
        if (! $provinsi) {
            return $this->failServerError('API wilayah tidak bisa diakses: ' . ApiClient::$lastError);
        }

        $namaProv = array_column($provinsi, 'name', 'id');
        $baru     = 0;
        $gagal    = [];

        foreach ($this->provinsiId as $pid) {
            $daftar = ApiClient::publik("http://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$pid}.json") ?? [];

            foreach ($daftar as $k) {
                if ($model->where('kode', $k['id'])->first()) {
                    continue;
                }

                // "KOTA MEDAN" / "KABUPATEN DELI SERDANG" menjadi "Medan" / "Deli Serdang"
                $bersih = ucwords(strtolower(trim(preg_replace('/^(KABUPATEN|KOTA)\s+/i', '', $k['name']))));

                                $geo = ApiClient::publik('https://geocoding-api.open-meteo.com/v1/search', [
                    'name' => $bersih, 'count' => 10, 'countryCode' => 'ID',
                ]);

                // Pilih hasil pertama yang koordinatnya ada di dalam provinsi yang benar
                $hasil = null;
                $kotak = $this->kotakProvinsi[$pid];
                foreach ($geo['results'] ?? [] as $r) {
                    if ($r['latitude'] >= $kotak[0] && $r['latitude'] <= $kotak[1]
                        && $r['longitude'] >= $kotak[2] && $r['longitude'] <= $kotak[3]) {
                        $hasil = $r;
                        break;
                    }
                }
                if (! $hasil) {
                    $gagal[] = $k['name'];
                    continue;
                }

                $model->insert([
                    'kode'      => $k['id'],
                    'nama'      => $k['name'],
                    'provinsi'  => $namaProv[$pid] ?? $pid,
                    'latitude'  => $hasil['latitude'],
                    'longitude' => $hasil['longitude'],
                ]);
                $baru++;
            }
        }

        return $this->respondCreated(['ditambah' => $baru, 'gagal_geocoding' => $gagal]);
    }

    // POST /api/wilayah/kirim-ke-cuaca : (C -> B) kirim daftar kota
    public function kirimKeCuaca()
    {
        $kota    = (new KotaModel())->where('latitude IS NOT NULL')->findAll();
        $payload = array_map(fn($k) => [
            'kota_id'   => (int) $k['id'],
            'nama'      => $k['nama'],
            'latitude'  => $k['latitude'],
            'longitude' => $k['longitude'],
        ], $kota);

        $res = ApiClient::post(env('URL_APP_B') . '/api/lokasi', ['lokasi' => $payload]);

        return $this->respond(['dikirim' => count($payload), 'respon_app_b' => $res['body']], $res['code']);
    }

    // POST /api/cuaca-masuk : (B -> C) terima cuaca
    public function terimaCuaca()
    {
        $input = $this->request->getJSON(true);
        $model = new CuacaKotaModel();
        $n     = 0;

        foreach ($input['cuaca'] ?? [] as $c) {
            if (! is_array($c) || empty($c['kota_id'])) {
                continue;
            }

            $kotaId = (int) $c['kota_id'];
            $suhu   = isset($c['suhu']) ? (float) $c['suhu'] : null;
            $hujan  = isset($c['hujan']) ? (float) $c['hujan'] : null;
            $waktu  = isset($c['waktu']) ? trim((string) $c['waktu']) : null;

            // Cegah duplikasi baris pengamatan untuk kota dan waktu yang sama.
            $ada = ($waktu !== null && $waktu !== '')
                ? $model->where('kota_id', $kotaId)->where('waktu', $waktu)->orderBy('id', 'DESC')->first()
                : null;

            if ($ada) {
                $model->update($ada['id'], [
                    'suhu'  => $suhu,
                    'hujan' => $hujan,
                ]);
            } else {
                $model->insert([
                    'kota_id' => $kotaId,
                    'suhu'    => $suhu,
                    'hujan'   => $hujan,
                    'waktu'   => $waktu,
                ]);
            }
            $n++;
        }

        return $this->respondCreated(['diterima' => $n]);
    }

    // POST /api/gempa-masuk : (A -> C) terima gempa, cari kota terdekat, kirim balik ke A
    public function terimaGempa()
    {
        $g = $this->request->getJSON(true);

        foreach (['gempa_id', 'waktu', 'wilayah', 'magnitudo', 'latitude', 'longitude'] as $f) {
            if (! isset($g[$f])) {
                return $this->failValidationErrors("Field {$f} wajib diisi");
            }
        }

        $terdekat = null;
        $min      = PHP_FLOAT_MAX;

        foreach ((new KotaModel())->where('latitude IS NOT NULL')->findAll() as $k) {
            $d = $this->jarakKm($g['latitude'], $g['longitude'], $k['latitude'], $k['longitude']);
            if ($d < $min) {
                $min      = $d;
                $terdekat = $k;
            }
        }

        $dalam = $terdekat && $min <= $this->batasKm;

        $model = new GempaTerdekatModel();
        $data  = [
            'gempa_id'  => $g['gempa_id'],
            'waktu'     => $g['waktu'],
            'wilayah'   => $g['wilayah'],
            'magnitudo' => $g['magnitudo'],
            'latitude'  => $g['latitude'],
            'longitude' => $g['longitude'],
            'kota_id'   => $dalam ? $terdekat['id'] : null,
            'jarak_km'  => $terdekat ? round($min, 1) : null,
            'status'    => $dalam ? 'dalam_cakupan' : 'di_luar_cakupan',
        ];

        $ada = $model->where('gempa_id', $g['gempa_id'])->first();
        $ada ? $model->update($ada['id'], $data) : $model->insert($data);

        // Cuaca terbaru kota tersebut
        $cuaca = $dalam
            ? (new CuacaKotaModel())->where('kota_id', $terdekat['id'])->orderBy('id', 'DESC')->first()
            : null;

        // C -> A: kirim balik hasil
        $balik = ApiClient::post(env('URL_APP_A') . '/api/gempa/' . $g['gempa_id'] . '/wilayah', [
            'status'   => $data['status'],
            'kota'     => $dalam ? $terdekat['nama'] : null,
            'provinsi' => $dalam ? $terdekat['provinsi'] : null,
            'jarak_km' => $data['jarak_km'],
            'suhu'     => $cuaca['suhu'] ?? null,
            'hujan'    => $cuaca['hujan'] ?? null,
        ]);

        return $this->respondCreated(['hasil' => $data, 'respon_app_a' => $balik['body']]);
    }

    // GET /api/wilayah/ringkasan : gabungan semua data di App C
    public function ringkasan()
    {
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT g.gempa_id, g.waktu, g.wilayah, g.magnitudo, g.status, g.jarak_km,
                   k.nama AS kota, k.provinsi,
                   (SELECT c.suhu  FROM cuaca_kota c WHERE c.kota_id = k.id ORDER BY c.waktu DESC, c.id DESC LIMIT 1) AS suhu,
                   (SELECT c.hujan FROM cuaca_kota c WHERE c.kota_id = k.id ORDER BY c.waktu DESC, c.id DESC LIMIT 1) AS hujan
            FROM gempa_terdekat g
            LEFT JOIN kota k ON k.id = g.kota_id
            ORDER BY g.waktu DESC, g.id DESC
        ")->getResultArray();

        return $this->respond($rows);
    }

    // GET /api/kota
    public function daftarKota()
    {
        return $this->respond((new KotaModel())->findAll());
    }

    // Rumus Haversine (hasil dalam km)
    private function jarakKm($lat1, $lon1, $lat2, $lon2): float
    {
        $r    = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a    = sin($dLat / 2) ** 2
              + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}