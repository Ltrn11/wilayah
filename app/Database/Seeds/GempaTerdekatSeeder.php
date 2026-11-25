<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class GempaTerdekatSeeder extends Seeder
{
    public function run()
    {
        $kotaRows = $this->db->table('kota')->select('id, kode')->get()->getResultArray();
        $kotaMap  = array_column($kotaRows, 'id', 'kode');

        $records = [
            [
                'gempa_id'   => 1,
                'waktu'      => '2026-10-16 08:30:00',
                'wilayah'    => 'Pusat gempa 20 km Barat Daya Nias Selatan',
                'magnitudo'  => 5.1,
                'latitude'   => 0.9,
                'longitude'  => 97.5,
                'kota_kode'  => '1225',
                'jarak_km'   => 22.9,
                'status'     => 'dalam_cakupan',
                'created_at' => '2026-10-16 02:50:40',
            ],
            [
                'gempa_id'   => 2,
                'waktu'      => '2026-10-16 07:10:00',
                'wilayah'    => 'Pusat gempa di laut selatan Lombok',
                'magnitudo'  => 4.8,
                'latitude'   => -9.2,
                'longitude'  => 116.3,
                'kota_kode'  => null,
                'jarak_km'   => 1861.2,
                'status'     => 'di_luar_cakupan',
                'created_at' => '2026-10-16 02:58:06',
            ],
        ];

        $existingIds = array_map(
            'intval',
            array_column(
                $this->db->table('gempa_terdekat')->select('gempa_id')->get()->getResultArray(),
                'gempa_id'
            )
        );
        $existingSet = array_flip($existingIds);

        $toInsert = [];
        foreach ($records as $row) {
            if (isset($existingSet[$row['gempa_id']])) {
                continue;
            }

            $kotaId = ($row['kota_kode'] !== null && isset($kotaMap[$row['kota_kode']]))
                ? (int) $kotaMap[$row['kota_kode']]
                : null;

            $toInsert[] = [
                'gempa_id'   => $row['gempa_id'],
                'waktu'      => $row['waktu'],
                'wilayah'    => $row['wilayah'],
                'magnitudo'  => $row['magnitudo'],
                'latitude'   => $row['latitude'],
                'longitude'  => $row['longitude'],
                'kota_id'    => $kotaId,
                'jarak_km'   => $row['jarak_km'],
                'status'     => $row['status'],
                'created_at' => $row['created_at'],
            ];
        }

        if ($toInsert !== []) {
            $this->db->table('gempa_terdekat')->insertBatch($toInsert);
        }
    }
}
