<?php

namespace App\Controllers;

use App\Libraries\ApiClient;
use App\Models\CuacaKotaModel;
use App\Models\GempaTerdekatModel;
use App\Models\KotaModel;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    private array $provinsiId = ['11', '12', '13'];
    private float $batasKm    = 500.0;

    // Kotak koordinat [lat_min, lat_maks, lon_min, lon_maks] untuk menyaring hasil geocoding.
    private array $kotakProvinsi = [
        '11' => [1.8, 6.3, 94.9, 98.6],
        '12' => [0.3, 4.4, 97.0, 100.6],
        '13' => [-3.4, 0.95, 98.5, 102.5],
    ];

    public function index(): string
    {
        return view('portal_wilayah', [
            'snapshot' => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function dataLengkap(): ResponseInterface
    {
        return $this->response->setJSON($this->kumpulkanDataDashboard());
    }

    public function ambilSnapshotPublik(): array
    {
        return $this->kumpulkanDataDashboard();
    }

    public function perbaruiDariLayanan(): ResponseInterface
    {
        $cuacaBaru = 0;
        $gempaBaru = 0;
        $cuacaOk   = false;
        $gempaOk   = false;

        $kotaList   = (new KotaModel())->findAll();
        $kotaById   = [];
        $kotaByNama = [];
        foreach ($kotaList as $k) {
            $kotaById[(int) $k['id']] = $k;
            $kotaByNama[strtoupper(trim((string) $k['nama']))] = (int) $k['id'];
        }

        // Tarik data cuaca terbaru dari layanan cuaca mitra (timeout cepat agar UI responsif).
        $urlCuaca = rtrim((string) env('URL_APP_B', 'http://localhost:8081'), '/') . '/api/cuaca';
        $resCuaca = $this->tarikCepat($urlCuaca);
        if ($resCuaca['ok']) {
            $cuacaOk = true;
            $daftar  = $this->ekstrakList($resCuaca['body'], ['cuaca', 'data']);
            $cuacaModel = new CuacaKotaModel();

            foreach ($daftar as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $kotaId = null;
                if (! empty($item['nama'])) {
                    $key    = strtoupper(trim((string) $item['nama']));
                    $kotaId = $kotaByNama[$key] ?? null;
                } elseif (isset($item['kota_id']) && isset($kotaById[(int) $item['kota_id']])) {
                    $kotaId = (int) $item['kota_id'];
                }

                if ($kotaId === null) {
                    continue;
                }

                $suhu  = isset($item['suhu']) ? (float) $item['suhu'] : null;
                $hujan = isset($item['hujan']) ? (float) $item['hujan'] : null;
                $waktu = isset($item['waktu']) ? trim((string) $item['waktu']) : null;

                $sudahAda = ($waktu !== null && $waktu !== '')
                    ? $cuacaModel->where('kota_id', $kotaId)->where('waktu', $waktu)->orderBy('id', 'DESC')->first()
                    : null;

                if ($sudahAda) {
                    $suhuLama  = $sudahAda['suhu'] !== null ? (float) $sudahAda['suhu'] : null;
                    $hujanLama = $sudahAda['hujan'] !== null ? (float) $sudahAda['hujan'] : null;
                    if ($suhuLama !== $suhu || $hujanLama !== $hujan) {
                        $cuacaModel->update($sudahAda['id'], [
                            'suhu'  => $suhu,
                            'hujan' => $hujan,
                        ]);
                        $cuacaBaru++;
                    }
                } else {
                    $cuacaModel->insert([
                        'kota_id' => $kotaId,
                        'suhu'    => $suhu,
                        'hujan'   => $hujan,
                        'waktu'   => $waktu,
                    ]);
                    $cuacaBaru++;
                }
            }
        }

        // Tarik data gempa terbaru dari layanan gempa mitra lalu cocokkan dengan kota terdekat.
        $urlGempa = rtrim((string) env('URL_APP_A', 'http://localhost:8080'), '/') . '/api/gempa';
        $resGempa = $this->tarikCepat($urlGempa);
        if ($resGempa['ok']) {
            $gempaOk    = true;
            $daftar     = $this->ekstrakList($resGempa['body'], ['gempa', 'data']);
            $gempaModel = new GempaTerdekatModel();
            $kotaBerkoor = array_filter(
                $kotaList,
                static fn(array $k): bool => $k['latitude'] !== null && $k['longitude'] !== null
            );

            foreach ($daftar as $g) {
                if (! is_array($g)) {
                    continue;
                }
                $gempaId = $g['gempa_id'] ?? $g['id'] ?? null;
                if ($gempaId === null || ! isset($g['latitude'], $g['longitude'], $g['magnitudo'], $g['wilayah'], $g['waktu'])) {
                    continue;
                }

                $terdekat = null;
                $minKm    = PHP_FLOAT_MAX;
                foreach ($kotaBerkoor as $k) {
                    $d = $this->jarakKm((float) $g['latitude'], (float) $g['longitude'], (float) $k['latitude'], (float) $k['longitude']);
                    if ($d < $minKm) {
                        $minKm    = $d;
                        $terdekat = $k;
                    }
                }

                $dalam = $terdekat !== null && $minKm <= $this->batasKm;
                $data  = [
                    'gempa_id'  => (int) $gempaId,
                    'waktu'     => (string) $g['waktu'],
                    'wilayah'   => (string) $g['wilayah'],
                    'magnitudo' => (float) $g['magnitudo'],
                    'latitude'  => (float) $g['latitude'],
                    'longitude' => (float) $g['longitude'],
                    'kota_id'   => $dalam ? (int) $terdekat['id'] : null,
                    'jarak_km'  => $terdekat !== null ? round($minKm, 1) : null,
                    'status'    => $dalam ? 'dalam_cakupan' : 'di_luar_cakupan',
                ];

                $ada = $gempaModel->where('gempa_id', $data['gempa_id'])->first();
                if ($ada) {
                    $gempaModel->update($ada['id'], $data);
                } else {
                    $gempaModel->insert($data);
                    $gempaBaru++;
                }
            }
        }

        if ($cuacaOk || $gempaOk) {
            $bagian = [];
            if ($cuacaOk) {
                $bagian[] = $cuacaBaru > 0 ? "{$cuacaBaru} data cuaca baru" : 'cuaca sudah mutakhir';
            }
            if ($gempaOk) {
                $bagian[] = $gempaBaru > 0 ? "{$gempaBaru} catatan gempa baru" : 'catatan gempa sudah mutakhir';
            }
            $pesan = 'Pembaruan selesai: ' . implode(', ', $bagian) . '.';
            if (! $cuacaOk) {
                $pesan .= ' Layanan cuaca sedang belum aktif.';
            } elseif (! $gempaOk) {
                $pesan .= ' Layanan gempa sedang belum aktif.';
            }
            $status = 'ok';
        } else {
            $pesan  = 'Layanan cuaca dan gempa sedang belum terjangkau. Menampilkan data terakhir yang tersimpan.';
            $status = 'warning';
        }

        return $this->response->setJSON([
            'status'     => $status,
            'message'    => $pesan,
            'cuaca_baru' => $cuacaBaru,
            'gempa_baru' => $gempaBaru,
            'snapshot'   => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function aksiSinkron(): ResponseInterface
    {
        set_time_limit(0);

        $model    = new KotaModel();
        $provinsi = ApiClient::publik('http://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
        if (! $provinsi) {
            return $this->response->setStatusCode(502)->setJSON([
                'status'  => 'error',
                'message' => 'Layanan referensi wilayah sedang tidak dapat diakses.',
            ]);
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

                $bersih = ucwords(strtolower(trim((string) preg_replace('/^(KABUPATEN|KOTA)\s+/i', '', $k['name']))));
                $geo    = ApiClient::publik('https://geocoding-api.open-meteo.com/v1/search', [
                    'name'        => $bersih,
                    'count'       => 10,
                    'countryCode' => 'ID',
                ]);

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

        return $this->response->setJSON([
            'status'          => 'ok',
            'ditambah'        => $baru,
            'gagal_geocoding' => $gagal,
            'snapshot'        => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function aksiKirimCuaca(): ResponseInterface
    {
        $kota    = (new KotaModel())->where('latitude IS NOT NULL')->findAll();
        $payload = array_map(static fn(array $k): array => [
            'kota_id'   => (int) $k['id'],
            'nama'      => $k['nama'],
            'latitude'  => (float) $k['latitude'],
            'longitude' => (float) $k['longitude'],
        ], $kota);

        $target = rtrim((string) env('URL_APP_B', 'http://localhost:8081'), '/') . '/api/lokasi';
        $res    = ApiClient::post($target, ['lokasi' => $payload]);

        $ok = $res['code'] >= 200 && $res['code'] < 300;

        return $this->response->setStatusCode($res['code'] >= 200 && $res['code'] < 600 ? $res['code'] : 503)->setJSON([
            'status'   => $ok ? 'ok' : 'error',
            'dikirim'  => count($payload),
            'message'  => $ok
                ? count($payload) . ' daftar wilayah berhasil disinkronkan ke layanan cuaca.'
                : 'Layanan cuaca sedang tidak dapat dijangkau. Coba lagi saat layanan aktif.',
            'snapshot' => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function tambahKota(): ResponseInterface
    {
        $input = $this->request->getJSON(true);
        if (! is_array($input)) {
            $input = $this->request->getPost();
        }

        $kode      = trim((string) ($input['kode'] ?? ''));
        $nama      = strtoupper(trim((string) ($input['nama'] ?? '')));
        $provinsi  = strtoupper(trim((string) ($input['provinsi'] ?? '')));
        $latitude  = isset($input['latitude']) && $input['latitude'] !== '' ? (float) $input['latitude'] : null;
        $longitude = isset($input['longitude']) && $input['longitude'] !== '' ? (float) $input['longitude'] : null;

        $errors = [];
        if ($kode === '' || strlen($kode) > 10) {
            $errors['kode'] = 'Kode wilayah wajib diisi (maksimal 10 karakter).';
        }
        if ($nama === '' || strlen($nama) > 100) {
            $errors['nama'] = 'Nama kabupaten atau kota wajib diisi (maksimal 100 karakter).';
        }
        if ($provinsi === '' || strlen($provinsi) > 100) {
            $errors['provinsi'] = 'Provinsi wajib dipilih.';
        }
        if ($latitude === null || $latitude < -11.0 || $latitude > 7.0) {
            $errors['latitude'] = 'Garis lintang harus pada rentang wilayah Indonesia (-11 sampai 7).';
        }
        if ($longitude === null || $longitude < 94.0 || $longitude > 142.0) {
            $errors['longitude'] = 'Garis bujur harus pada rentang wilayah Indonesia (94 sampai 142).';
        }

        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Periksa kembali isian formulir yang ditandai.',
                'errors'  => $errors,
            ]);
        }

        $model = new KotaModel();
        if ($model->where('kode', $kode)->first()) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Kode wilayah {$kode} sudah terdaftar.",
                'errors'  => ['kode' => "Kode {$kode} sudah dipakai wilayah lain."],
            ]);
        }

        $id = $model->insert([
            'kode'      => $kode,
            'nama'      => $nama,
            'provinsi'  => $provinsi,
            'latitude'  => $latitude,
            'longitude' => $longitude,
        ]);

        return $this->response->setStatusCode(201)->setJSON([
            'status'   => 'ok',
            'message'  => "Wilayah {$nama} ({$kode}) berhasil ditambahkan.",
            'kota'     => $model->find($id),
            'snapshot' => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function ubahKota(int $id): ResponseInterface
    {
        $model = new KotaModel();
        $row   = $model->find($id);
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data wilayah tidak ditemukan.',
            ]);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input)) {
            $input = $this->request->getPost();
        }

        $kode      = trim((string) ($input['kode'] ?? ''));
        $nama      = strtoupper(trim((string) ($input['nama'] ?? '')));
        $provinsi  = strtoupper(trim((string) ($input['provinsi'] ?? '')));
        $latitude  = isset($input['latitude']) && $input['latitude'] !== '' ? (float) $input['latitude'] : null;
        $longitude = isset($input['longitude']) && $input['longitude'] !== '' ? (float) $input['longitude'] : null;

        $errors = [];
        if ($kode === '' || strlen($kode) > 10) {
            $errors['kode'] = 'Kode wilayah wajib diisi (maksimal 10 karakter).';
        }
        if ($nama === '' || strlen($nama) > 100) {
            $errors['nama'] = 'Nama kabupaten atau kota wajib diisi (maksimal 100 karakter).';
        }
        if ($provinsi === '' || strlen($provinsi) > 100) {
            $errors['provinsi'] = 'Provinsi wajib dipilih.';
        }
        if ($latitude === null || $latitude < -11.0 || $latitude > 7.0) {
            $errors['latitude'] = 'Garis lintang harus pada rentang wilayah Indonesia (-11 sampai 7).';
        }
        if ($longitude === null || $longitude < 94.0 || $longitude > 142.0) {
            $errors['longitude'] = 'Garis bujur harus pada rentang wilayah Indonesia (94 sampai 142).';
        }

        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Periksa kembali isian formulir yang ditandai.',
                'errors'  => $errors,
            ]);
        }

        $duplikat = $model->where('kode', $kode)->where('id !=', $id)->first();
        if ($duplikat) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Kode wilayah {$kode} sudah dipakai wilayah lain.",
                'errors'  => ['kode' => "Kode {$kode} sudah dipakai wilayah lain."],
            ]);
        }

        $model->update($id, [
            'kode'      => $kode,
            'nama'      => $nama,
            'provinsi'  => $provinsi,
            'latitude'  => $latitude,
            'longitude' => $longitude,
        ]);

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'ok',
            'message'  => "Data wilayah {$nama} ({$kode}) berhasil diperbarui.",
            'kota'     => $model->find($id),
            'snapshot' => $this->kumpulkanDataDashboard(),
        ]);
    }

    public function hapusKota(int $id): ResponseInterface
    {
        $model = new KotaModel();
        $row   = $model->find($id);
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data wilayah tidak ditemukan.',
            ]);
        }

        $model->delete($id);

        return $this->response->setStatusCode(200)->setJSON([
            'status'   => 'ok',
            'message'  => "Wilayah {$row['nama']} ({$row['kode']}) telah dihapus.",
            'snapshot' => $this->kumpulkanDataDashboard(),
        ]);
    }

    private function tarikCepat(string $url): array
    {
        try {
            $res = \Config\Services::curlrequest()->get($url, [
                'timeout'         => 5,
                'connect_timeout' => 3,
                'http_errors'     => false,
                'headers'         => [
                    'X-API-KEY' => (string) env('API_SECRET'),
                    'Accept'    => 'application/json',
                ],
            ]);
            $code = $res->getStatusCode();
            $body = json_decode($res->getBody(), true);
            return ['ok' => $code >= 200 && $code < 300 && is_array($body), 'body' => $body];
        } catch (\Throwable $e) {
            return ['ok' => false, 'body' => null];
        }
    }

    private function ekstrakList(mixed $body, array $keys): array
    {
        if (! is_array($body)) {
            return [];
        }
        if (array_is_list($body)) {
            return $body;
        }
        foreach ($keys as $k) {
            if (isset($body[$k]) && is_array($body[$k])) {
                return $body[$k];
            }
        }
        return [];
    }

    private function kumpulkanDataDashboard(): array
    {
        $layananSiap = true;
        $pesanStatus = 'Menampilkan data wilayah Sumatera terkini.';

        $kotaList   = [];
        $cuacaList  = [];
        $gempaList  = [];
        $ringkasan  = [];
        $perProv    = [];

        try {
            $db = \Config\Database::connect();
            $db->initialize();

            if (! $db->tableExists('kota')) {
                $layananSiap = false;
                $pesanStatus = 'Data wilayah belum tersedia.';
            } else {
                $kotaList = $db->table('kota')
                    ->orderBy('kode', 'ASC')
                    ->get()
                    ->getResultArray();

                $cuacaList = $db->table('cuaca_kota')
                    ->orderBy('waktu', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();

                $gempaList = $db->table('gempa_terdekat')
                    ->orderBy('waktu', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();

                $ringkasan = $db->query("
                    SELECT g.id, g.gempa_id, g.waktu, g.wilayah, g.magnitudo,
                           g.latitude, g.longitude, g.kota_id, g.jarak_km, g.status, g.created_at,
                           k.kode AS kota_kode, k.nama AS kota, k.provinsi,
                           k.latitude AS kota_lat, k.longitude AS kota_lon,
                           (SELECT c.suhu  FROM cuaca_kota c WHERE c.kota_id = k.id ORDER BY c.waktu DESC, c.id DESC LIMIT 1) AS suhu,
                           (SELECT c.hujan FROM cuaca_kota c WHERE c.kota_id = k.id ORDER BY c.waktu DESC, c.id DESC LIMIT 1) AS hujan,
                           (SELECT c.waktu FROM cuaca_kota c WHERE c.kota_id = k.id ORDER BY c.waktu DESC, c.id DESC LIMIT 1) AS cuaca_waktu
                    FROM gempa_terdekat g
                    LEFT JOIN kota k ON k.id = g.kota_id
                    ORDER BY g.waktu DESC, g.id DESC
                ")->getResultArray();

                $cuacaTerbaruPerKota = [];
                $riwayatCuacaPerKota = [];
                $waktuCuacaTerlihat  = [];
                foreach ($cuacaList as $c) {
                    $kid  = (int) $c['kota_id'];
                    $item = [
                        'id'         => (int) $c['id'],
                        'kota_id'    => $kid,
                        'suhu'       => $c['suhu'] !== null ? (float) $c['suhu'] : null,
                        'hujan'      => $c['hujan'] !== null ? (float) $c['hujan'] : null,
                        'waktu'      => $c['waktu'],
                        'created_at' => $c['created_at'],
                    ];
                    if (! isset($cuacaTerbaruPerKota[$kid])) {
                        $cuacaTerbaruPerKota[$kid] = $item;
                    }
                    $kunciWaktu = trim((string) ($c['waktu'] ?? ''));
                    if ($kunciWaktu !== '') {
                        if (isset($waktuCuacaTerlihat[$kid][$kunciWaktu])) {
                            continue;
                        }
                        $waktuCuacaTerlihat[$kid][$kunciWaktu] = true;
                    }
                    $riwayatCuacaPerKota[$kid][] = $item;
                }

                $gempaPerKota = [];
                foreach ($gempaList as $g) {
                    if ($g['kota_id'] !== null) {
                        $kid = (int) $g['kota_id'];
                        $gempaPerKota[$kid][] = [
                            'id'         => (int) $g['id'],
                            'gempa_id'   => (int) $g['gempa_id'],
                            'waktu'      => $g['waktu'],
                            'wilayah'    => $g['wilayah'],
                            'magnitudo'  => (float) $g['magnitudo'],
                            'latitude'   => (float) $g['latitude'],
                            'longitude'  => (float) $g['longitude'],
                            'jarak_km'   => $g['jarak_km'] !== null ? (float) $g['jarak_km'] : null,
                            'status'     => $g['status'],
                            'created_at' => $g['created_at'],
                        ];
                    }
                }

                foreach ($kotaList as &$k) {
                    $kid                = (int) $k['id'];
                    $k['id']            = $kid;
                    $k['latitude']      = $k['latitude'] !== null ? (float) $k['latitude'] : null;
                    $k['longitude']     = $k['longitude'] !== null ? (float) $k['longitude'] : null;
                    $k['cuaca']         = $cuacaTerbaruPerKota[$kid] ?? null;
                    $k['riwayat_cuaca'] = $riwayatCuacaPerKota[$kid] ?? [];
                    $k['gempa']         = $gempaPerKota[$kid] ?? [];

                    $terakhirDiperbarui = $k['created_at'] ?? null;
                    if (! empty($k['cuaca']['waktu'])) {
                        $terakhirDiperbarui = str_replace('T', ' ', (string) $k['cuaca']['waktu']);
                    } elseif (! empty($k['cuaca']['created_at'])) {
                        $terakhirDiperbarui = (string) $k['cuaca']['created_at'];
                    } elseif (! empty($k['gempa'][0]['created_at'])) {
                        $terakhirDiperbarui = (string) $k['gempa'][0]['created_at'];
                    }
                    $k['terakhir_diperbarui'] = $terakhirDiperbarui;

                    $prov = $k['provinsi'];
                    $perProv[$prov] = ($perProv[$prov] ?? 0) + 1;
                }
                unset($k);
            }
        } catch (\Throwable $e) {
            $layananSiap = false;
            $pesanStatus = 'Data wilayah sementara tidak dapat dimuat.';
        }

        $dalamCakupan = 0;
        $luarCakupan  = 0;
        foreach ($ringkasan as &$r) {
            $r['id']        = (int) $r['id'];
            $r['gempa_id']  = (int) $r['gempa_id'];
            $r['magnitudo'] = (float) $r['magnitudo'];
            $r['latitude']  = (float) $r['latitude'];
            $r['longitude'] = (float) $r['longitude'];
            $r['kota_id']   = $r['kota_id'] !== null ? (int) $r['kota_id'] : null;
            $r['jarak_km']  = $r['jarak_km'] !== null ? (float) $r['jarak_km'] : null;
            $r['kota_lat']  = $r['kota_lat'] !== null ? (float) $r['kota_lat'] : null;
            $r['kota_lon']  = $r['kota_lon'] !== null ? (float) $r['kota_lon'] : null;
            $r['suhu']      = $r['suhu'] !== null ? (float) $r['suhu'] : null;
            $r['hujan']     = $r['hujan'] !== null ? (float) $r['hujan'] : null;

            if ($r['status'] === 'dalam_cakupan') {
                $dalamCakupan++;
            } else {
                $luarCakupan++;
            }
        }
        unset($r);

        $kotaDenganCuaca = count(array_filter($kotaList, static fn(array $k): bool => $k['cuaca'] !== null));

        return [
            'status_layanan' => [
                'siap'  => $layananSiap,
                'pesan' => $pesanStatus,
            ],
            'batas_km'  => $this->batasKm,
            'statistik' => [
                'total_kota'          => count($kotaList),
                'total_provinsi'      => count($perProv),
                'per_provinsi'        => $perProv,
                'total_rekam_cuaca'   => count($cuacaList),
                'kota_dengan_cuaca'   => $kotaDenganCuaca,
                'total_gempa'         => count($ringkasan),
                'gempa_dalam_cakupan' => $dalamCakupan,
                'gempa_luar_cakupan'  => $luarCakupan,
            ],
            'kota'      => $kotaList,
            'ringkasan' => $ringkasan,
        ];
    }

    private function jarakKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r    = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a    = sin($dLat / 2) ** 2
              + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
