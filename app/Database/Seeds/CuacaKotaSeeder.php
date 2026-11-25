<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CuacaKotaSeeder extends Seeder
{
    public function run()
    {
        // Petakan kode wilayah ke id agar relasi tetap cocok di database baru.
        $kotaRows = $this->db->table('kota')->select('id, kode')->get()->getResultArray();
        $kotaMap  = array_column($kotaRows, 'id', 'kode');

        $records = [
            [
                'kota_kode'  => '1109',
                'suhu'       => 28.5,
                'hujan'      => 0.2,
                'waktu'      => '2026-10-16T09:00',
                'created_at' => '2026-10-16 02:49:03',
            ],
            [
                'kota_kode'  => '1225',
                'suhu'       => 27.8,
                'hujan'      => 1.4,
                'waktu'      => '2026-10-16T09:00',
                'created_at' => '2026-10-16 02:54:26',
            ],
            [
                'kota_kode'  => '1225',
                'suhu'       => 27.8,
                'hujan'      => 1.4,
                'waktu'      => '2026-10-16T09:00',
                'created_at' => '2026-10-16 02:58:03',
            ],
        ];

        $table = $this->db->table('cuaca_kota');

        foreach ($records as $row) {
            if (! isset($kotaMap[$row['kota_kode']])) {
                continue;
            }

            $kotaId = (int) $kotaMap[$row['kota_kode']];
            $exists = $table->where([
                'kota_id'    => $kotaId,
                'waktu'      => $row['waktu'],
                'created_at' => $row['created_at'],
            ])->countAllResults();

            if ($exists === 0) {
                $table->insert([
                    'kota_id'    => $kotaId,
                    'suhu'       => $row['suhu'],
                    'hujan'      => $row['hujan'],
                    'waktu'      => $row['waktu'],
                    'created_at' => $row['created_at'],
                ]);
            }
        }
    }
}
