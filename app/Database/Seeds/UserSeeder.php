<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $username = strtolower(trim((string) env('ADMIN_USERNAME', 'admin')));
        $email    = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@wilayahsumatera.local')));
        $password = (string) env('ADMIN_PASSWORD', 'AdminWilayah#2026');
        $nama     = trim((string) env('ADMIN_NAMA', 'Pengurus Wilayah Sumatera'));

        $model = new UserModel();
        if ($model->where('username', $username)->first()) {
            return;
        }

        $model->insert([
            'username'      => $username,
            'email'         => $email,
            'nama'          => $nama,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'admin',
            'aktif'         => true,
        ]);
    }
}
