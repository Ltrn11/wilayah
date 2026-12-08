<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminBuat extends BaseCommand
{
    protected $group       = 'Admin';
    protected $name        = 'admin:buat';
    protected $description = 'Mendaftarkan atau memperbarui akun admin langsung ke database.';
    protected $usage       = 'admin:buat <username> <password> [nama]';
    protected $arguments   = [
        'username' => 'Username admin (huruf kecil, tanpa spasi)',
        'password' => 'Kata sandi baru (minimal 8 karakter)',
        'nama'     => 'Nama tampilan pengurus (opsional)',
    ];

    public function run(array $params)
    {
        $username = strtolower(trim((string) ($params[0] ?? '')));
        $password = (string) ($params[1] ?? '');
        $nama     = trim((string) ($params[2] ?? 'Pengurus Wilayah Sumatera'));

        if ($username === '' || ! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            CLI::error('Username wajib 3-50 karakter (huruf kecil, angka, titik, strip, atau underscore).');
            return;
        }

        if (strlen($password) < 8) {
            CLI::error('Kata sandi minimal 8 karakter.');
            return;
        }

        $model = new AdminModel();
        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $ada   = $model->where('username', $username)->first();

        if ($ada) {
            $model->update($ada['id'], [
                'nama'          => $nama,
                'password_hash' => $hash,
                'aktif'         => true,
            ]);
            CLI::write("Akun admin '{$username}' berhasil diperbarui.", 'green');
            return;
        }

        $model->insert([
            'username'      => $username,
            'nama'          => $nama,
            'password_hash' => $hash,
            'aktif'         => true,
        ]);
        CLI::write("Akun admin '{$username}' berhasil didaftarkan ke database.", 'green');
    }
}
