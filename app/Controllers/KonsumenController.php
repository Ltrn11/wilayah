<?php

namespace App\Controllers;

use App\Models\KotaFavoritModel;
use App\Models\KotaModel;
use CodeIgniter\HTTP\ResponseInterface;

class KonsumenController extends BaseController
{
    public function index(): string
    {
        $user     = AuthController::penggunaAktif();
        $snapshot = (new Home())->ambilSnapshotPublik();
        $favorit  = $this->ambilDaftarFavorit((int) $user['id'], $snapshot);

        return view('konsumen/dashboard', [
            'user'     => $user,
            'snapshot' => $snapshot,
            'favorit'  => $favorit,
        ]);
    }

    public function tambahFavorit(): ResponseInterface
    {
        $user  = AuthController::penggunaAktif();
        $input = $this->request->getJSON(true);
        if (! is_array($input)) {
            $input = $this->request->getPost();
        }

        $kotaId  = (int) ($input['kota_id'] ?? 0);
        $catatan = trim((string) ($input['catatan'] ?? ''));

        if ($kotaId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Pilih kabupaten atau kota yang ingin dipantau.',
            ]);
        }

        if (mb_strlen($catatan) > 160) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Catatan maksimal 160 karakter.',
            ]);
        }

        $kota = (new KotaModel())->find($kotaId);
        if ($kota === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data wilayah tidak ditemukan.',
            ]);
        }

        $favModel = new KotaFavoritModel();
        $existing = $favModel->where([
            'user_id' => (int) $user['id'],
            'kota_id' => $kotaId,
        ])->first();

        if ($existing) {
            $favModel->update($existing['id'], [
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);
            $msg = "Catatan pantauan untuk {$kota['nama']} diperbarui.";
        } else {
            $favModel->insert([
                'user_id' => (int) $user['id'],
                'kota_id' => $kotaId,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);
            $msg = "{$kota['nama']} ditambahkan ke daftar pantauan Anda.";
        }

        $snapshot = (new Home())->ambilSnapshotPublik();

        return $this->response->setStatusCode(200)->setJSON([
            'status'  => 'ok',
            'message' => $msg,
            'favorit' => $this->ambilDaftarFavorit((int) $user['id'], $snapshot),
        ]);
    }

    public function hapusFavorit(int $kotaId): ResponseInterface
    {
        $user     = AuthController::penggunaAktif();
        $favModel = new KotaFavoritModel();
        $existing = $favModel->where([
            'user_id' => (int) $user['id'],
            'kota_id' => $kotaId,
        ])->first();

        if (! $existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Wilayah tidak ada di daftar pantauan Anda.',
            ]);
        }

        $favModel->delete($existing['id']);
        $snapshot = (new Home())->ambilSnapshotPublik();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'Wilayah dihapus dari daftar pantauan Anda.',
            'favorit' => $this->ambilDaftarFavorit((int) $user['id'], $snapshot),
        ]);
    }

    private function ambilDaftarFavorit(int $userId, array $snapshot): array
    {
        $rows = (new KotaFavoritModel())
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll();

        $kotaById = [];
        foreach ($snapshot['kota'] ?? [] as $k) {
            $kotaById[(int) $k['id']] = $k;
        }

        $quakes = $snapshot['ringkasan'] ?? [];
        $result = [];

        foreach ($rows as $row) {
            $kid = (int) $row['kota_id'];
            if (! isset($kotaById[$kid])) {
                continue;
            }
            $kota = $kotaById[$kid];

            $nearestQuake = null;
            if ($kota['latitude'] !== null && $kota['longitude'] !== null && $quakes !== []) {
                $minKm = PHP_FLOAT_MAX;
                foreach ($quakes as $q) {
                    $d = $this->jarakKm((float) $kota['latitude'], (float) $kota['longitude'], (float) $q['latitude'], (float) $q['longitude']);
                    if ($d < $minKm) {
                        $minKm        = $d;
                        $nearestQuake = [
                            'wilayah'   => $q['wilayah'],
                            'magnitudo' => $q['magnitudo'],
                            'waktu'     => $q['waktu'],
                            'jarak_km'  => round($minKm, 1),
                            'status'    => $minKm <= (float) ($snapshot['batas_km'] ?? 500) ? 'dalam_cakupan' : 'di_luar_cakupan',
                        ];
                    }
                }
            }

            $result[] = [
                'favorit_id'    => (int) $row['id'],
                'kota_id'       => $kid,
                'kode'          => $kota['kode'],
                'nama'          => $kota['nama'],
                'provinsi'      => $kota['provinsi'],
                'latitude'      => $kota['latitude'],
                'longitude'     => $kota['longitude'],
                'catatan'       => $row['catatan'],
                'cuaca'         => $kota['cuaca'],
                'gempa_terdekat'=> $nearestQuake,
                'created_at'    => $row['created_at'],
            ];
        }

        return $result;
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
