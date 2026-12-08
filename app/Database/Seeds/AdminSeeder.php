<?php

namespace App\Database\Seeds;

use App\Models\AdminModel;
use CodeIgniter\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $username = strtolower(trim((string) env('ADMIN_USERNAME', 'admin')));
        $password = (string) env('ADMIN_PASSWORD', 'AdminWilayah#2026');
        $nama     = trim((string) env('ADMIN_NAMA', 'Pengurus Wilayah Sumatera'));

        $model = new AdminModel();
        if ($model->where('username', $username)->first()) {
            return;
        }

        $model->insert([
            'username'      => $username,
            'nama'          => $nama,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'aktif'         => true,
        ]);
    }
}
