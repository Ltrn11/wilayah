<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class KotaSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['kode' => '1101', 'nama' => 'KABUPATEN SIMEULUE', 'provinsi' => 'ACEH', 'latitude' => 2.4833, 'longitude' => 96.3833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1102', 'nama' => 'KABUPATEN ACEH SINGKIL', 'provinsi' => 'ACEH', 'latitude' => 2.2833, 'longitude' => 97.9167, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1103', 'nama' => 'KABUPATEN ACEH SELATAN', 'provinsi' => 'ACEH', 'latitude' => 3.2667, 'longitude' => 97.1833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1104', 'nama' => 'KABUPATEN ACEH TENGGARA', 'provinsi' => 'ACEH', 'latitude' => 3.5, 'longitude' => 97.8, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1105', 'nama' => 'KABUPATEN ACEH TIMUR', 'provinsi' => 'ACEH', 'latitude' => 4.9167, 'longitude' => 97.7667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1106', 'nama' => 'KABUPATEN ACEH TENGAH', 'provinsi' => 'ACEH', 'latitude' => 4.6333, 'longitude' => 96.85, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1107', 'nama' => 'KABUPATEN ACEH BARAT', 'provinsi' => 'ACEH', 'latitude' => 4.1333, 'longitude' => 96.1333, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1108', 'nama' => 'KABUPATEN ACEH BESAR', 'provinsi' => 'ACEH', 'latitude' => 5.2833, 'longitude' => 95.5667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1109', 'nama' => 'KABUPATEN PIDIE', 'provinsi' => 'ACEH', 'latitude' => 5.3833, 'longitude' => 95.9667, 'created_at' => '2026-10-16 02:35:01'],
            ['kode' => '1110', 'nama' => 'KABUPATEN BIREUEN', 'provinsi' => 'ACEH', 'latitude' => 5.2, 'longitude' => 96.7, 'created_at' => '2026-10-16 02:35:03'],
            ['kode' => '1111', 'nama' => 'KABUPATEN ACEH UTARA', 'provinsi' => 'ACEH', 'latitude' => 5.05, 'longitude' => 97.3, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1112', 'nama' => 'KABUPATEN ACEH BARAT DAYA', 'provinsi' => 'ACEH', 'latitude' => 3.7333, 'longitude' => 96.8, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1113', 'nama' => 'KABUPATEN GAYO LUES', 'provinsi' => 'ACEH', 'latitude' => 3.9667, 'longitude' => 97.35, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1114', 'nama' => 'KABUPATEN ACEH TAMIANG', 'provinsi' => 'ACEH', 'latitude' => 4.2333, 'longitude' => 98.05, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1115', 'nama' => 'KABUPATEN NAGAN RAYA', 'provinsi' => 'ACEH', 'latitude' => 4.16, 'longitude' => 96.5, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1116', 'nama' => 'KABUPATEN ACEH JAYA', 'provinsi' => 'ACEH', 'latitude' => 4.6333, 'longitude' => 95.5833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1117', 'nama' => 'KABUPATEN BENER MERIAH', 'provinsi' => 'ACEH', 'latitude' => 4.72, 'longitude' => 96.85, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1118', 'nama' => 'KABUPATEN PIDIE JAYA', 'provinsi' => 'ACEH', 'latitude' => 5.2667, 'longitude' => 96.25, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1171', 'nama' => 'KOTA BANDA ACEH', 'provinsi' => 'ACEH', 'latitude' => 5.55, 'longitude' => 95.3167, 'created_at' => '2026-10-16 02:35:50'],
            ['kode' => '1172', 'nama' => 'KOTA SABANG', 'provinsi' => 'ACEH', 'latitude' => 5.8947, 'longitude' => 95.3197, 'created_at' => '2026-10-16 02:35:53'],
            ['kode' => '1173', 'nama' => 'KOTA LANGSA', 'provinsi' => 'ACEH', 'latitude' => 4.4683, 'longitude' => 97.9683, 'created_at' => '2026-10-16 02:35:56'],
            ['kode' => '1174', 'nama' => 'KOTA LHOKSEUMAWE', 'provinsi' => 'ACEH', 'latitude' => 5.1801, 'longitude' => 97.1507, 'created_at' => '2026-10-16 02:35:57'],
            ['kode' => '1175', 'nama' => 'KOTA SUBULUSSALAM', 'provinsi' => 'ACEH', 'latitude' => 2.65, 'longitude' => 97.95, 'created_at' => '2026-10-16 02:35:59'],
            ['kode' => '1201', 'nama' => 'KABUPATEN NIAS', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.12, 'longitude' => 97.72, 'created_at' => '2026-10-16 02:36:00'],
            ['kode' => '1202', 'nama' => 'KABUPATEN MANDAILING NATAL', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 0.8667, 'longitude' => 99.5667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1203', 'nama' => 'KABUPATEN TAPANULI SELATAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.5667, 'longitude' => 99.2667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1204', 'nama' => 'KABUPATEN TAPANULI TENGAH', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.6833, 'longitude' => 98.8667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1205', 'nama' => 'KABUPATEN TAPANULI UTARA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.0167, 'longitude' => 98.9667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1206', 'nama' => 'KABUPATEN TOBA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.3333, 'longitude' => 99.05, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1207', 'nama' => 'KABUPATEN LABUHAN BATU', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.1, 'longitude' => 99.8333, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1208', 'nama' => 'KABUPATEN ASAHAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.9833, 'longitude' => 99.6167, 'created_at' => '2026-10-16 02:36:44'],
            ['kode' => '1209', 'nama' => 'KABUPATEN SIMALUNGUN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.95, 'longitude' => 99.0, 'created_at' => '2026-10-16 02:36:45'],
            ['kode' => '1210', 'nama' => 'KABUPATEN DAIRI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.75, 'longitude' => 98.3167, 'created_at' => '2026-10-16 02:36:46'],
            ['kode' => '1211', 'nama' => 'KABUPATEN KARO', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.1, 'longitude' => 98.5, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1212', 'nama' => 'KABUPATEN DELI SERDANG', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.55, 'longitude' => 98.8667, 'created_at' => '2026-10-16 02:37:05'],
            ['kode' => '1213', 'nama' => 'KABUPATEN LANGKAT', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.75, 'longitude' => 98.45, 'created_at' => '2026-10-16 02:40:54'],
            ['kode' => '1214', 'nama' => 'KABUPATEN NIAS SELATAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 0.5667, 'longitude' => 97.8167, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1215', 'nama' => 'KABUPATEN HUMBANG HASUNDUTAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.2667, 'longitude' => 98.7667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1216', 'nama' => 'KABUPATEN PAKPAK BHARAT', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.6167, 'longitude' => 98.2833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1217', 'nama' => 'KABUPATEN SAMOSIR', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.6167, 'longitude' => 98.6833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1218', 'nama' => 'KABUPATEN SERDANG BEDAGAI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.4167, 'longitude' => 99.0167, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1219', 'nama' => 'KABUPATEN BATU BARA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.1833, 'longitude' => 99.5, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1220', 'nama' => 'KABUPATEN PADANG LAWAS UTARA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.55, 'longitude' => 99.87, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1221', 'nama' => 'KABUPATEN PADANG LAWAS', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.3333, 'longitude' => 99.7667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1222', 'nama' => 'KABUPATEN LABUHAN BATU SELATAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.8333, 'longitude' => 100.0667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1223', 'nama' => 'KABUPATEN LABUHAN BATU UTARA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.4, 'longitude' => 99.68, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1224', 'nama' => 'KABUPATEN NIAS UTARA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.55, 'longitude' => 97.65, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1225', 'nama' => 'KABUPATEN NIAS BARAT', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.1, 'longitude' => 97.45, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1271', 'nama' => 'KOTA SIBOLGA', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.7403, 'longitude' => 98.7828, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1272', 'nama' => 'KOTA TANJUNG BALAI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.9667, 'longitude' => 99.8, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1273', 'nama' => 'KOTA PEMATANG SIANTAR', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 2.9595, 'longitude' => 99.0687, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1274', 'nama' => 'KOTA TEBING TINGGI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.3283, 'longitude' => 99.1625, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1275', 'nama' => 'KOTA MEDAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.5952, 'longitude' => 98.6722, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1276', 'nama' => 'KOTA BINJAI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 3.6001, 'longitude' => 98.4854, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1277', 'nama' => 'KOTA PADANGSIDIMPUAN', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.3795, 'longitude' => 99.2715, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1278', 'nama' => 'KOTA GUNUNGSITOLI', 'provinsi' => 'SUMATERA UTARA', 'latitude' => 1.2888, 'longitude' => 97.6143, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1301', 'nama' => 'KABUPATEN KEPULAUAN MENTAWAI', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -2.03, 'longitude' => 99.12, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1302', 'nama' => 'KABUPATEN PESISIR SELATAN', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -1.35, 'longitude' => 100.5667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1303', 'nama' => 'KABUPATEN SOLOK', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.8, 'longitude' => 100.65, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1304', 'nama' => 'KABUPATEN SIJUNJUNG', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.6833, 'longitude' => 100.95, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1305', 'nama' => 'KABUPATEN TANAH DATAR', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.45, 'longitude' => 100.6, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1306', 'nama' => 'KABUPATEN PADANG PARIAMAN', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.62, 'longitude' => 100.28, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1307', 'nama' => 'KABUPATEN AGAM', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.3333, 'longitude' => 100.05, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1308', 'nama' => 'KABUPATEN LIMA PULUH KOTA', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.15, 'longitude' => 100.6, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1309', 'nama' => 'KABUPATEN PASAMAN', 'provinsi' => 'SUMATERA BARAT', 'latitude' => 0.15, 'longitude' => 100.1667, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1310', 'nama' => 'KABUPATEN SOLOK SELATAN', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -1.4, 'longitude' => 101.27, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1311', 'nama' => 'KABUPATEN DHARMASRAYA', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -1.1, 'longitude' => 101.58, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1312', 'nama' => 'KABUPATEN PASAMAN BARAT', 'provinsi' => 'SUMATERA BARAT', 'latitude' => 0.08, 'longitude' => 99.9, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1371', 'nama' => 'KOTA PADANG', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.9471, 'longitude' => 100.4172, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1372', 'nama' => 'KOTA SOLOK', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.79, 'longitude' => 100.65, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1373', 'nama' => 'KOTA SAWAH LUNTO', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.6833, 'longitude' => 100.7833, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1374', 'nama' => 'KOTA PADANG PANJANG', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.4667, 'longitude' => 100.4, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1375', 'nama' => 'KOTA BUKITTINGGI', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.305, 'longitude' => 100.3692, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1376', 'nama' => 'KOTA PAYAKUMBUH', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.22, 'longitude' => 100.63, 'created_at' => '2026-10-16 09:42:05'],
            ['kode' => '1377', 'nama' => 'KOTA PARIAMAN', 'provinsi' => 'SUMATERA BARAT', 'latitude' => -0.6267, 'longitude' => 100.12, 'created_at' => '2026-10-16 09:42:05'],
        ];

        $existingKode = array_column(
            $this->db->table('kota')->select('kode')->get()->getResultArray(),
            'kode'
        );
        $existingSet = array_flip($existingKode);

        $toInsert = array_values(array_filter(
            $data,
            static fn(array $row): bool => ! isset($existingSet[$row['kode']])
        ));

        if ($toInsert !== []) {
            $this->db->table('kota')->insertBatch($toInsert);
        }
    }
}
