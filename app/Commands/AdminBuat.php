<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminBuat extends BaseCommand
{
    protected $group       = 'Admin';
    protected $name        = 'admin:buat';
    protected $description = 'Mendaftarkan atau memperbarui akun admin (role=admin) langsung ke tabel users.';
    protected $usage       = 'admin:buat <username> <password> [nama] [email]';
    protected $arguments   = [
        'username' => 'Username admin (huruf kecil, tanpa spasi)',
        'password' => 'Kata sandi baru (minimal 8 karakter)',
        'nama'     => 'Nama tampilan admin (opsional)',
        'email'    => 'Email admin (opsional)',
    ];

    public function run(array $params)
    {
        $username = strtolower(trim((string) ($params[0] ?? '')));
        $password = (string) ($params[1] ?? '');
        $nama     = trim((string) ($params[2] ?? 'Pengurus Wilayah Sumatera'));
        $email    = strtolower(trim((string) ($params[3] ?? ($username . '@wilayahsumatera.local'))));

        if ($username === '' || ! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            CLI::error('Username wajib 3-50 karakter (huruf kecil, angka, titik, strip, atau underscore).');
            return;
        }

        if (strlen($password) < 8) {
            CLI::error('Kata sandi minimal 8 karakter.');
            return;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Format email tidak valid.');
            return;
        }

        $model = new UserModel();
        $hash  = password_hash($password, PASSWORD_DEFAULT);
        $ada   = $model->where('username', $username)->first();

        if ($ada) {
            $model->update($ada['id'], [
                'email'         => $email,
                'nama'          => $nama,
                'password_hash' => $hash,
                'role'          => 'admin',
                'aktif'         => true,
            ]);
            CLI::write("Akun admin '{$username}' berhasil diperbarui pada tabel users.", 'green');
            return;
        }

        $model->insert([
            'username'      => $username,
            'email'         => $email,
            'nama'          => $nama,
            'password_hash' => $hash,
            'role'          => 'admin',
            'aktif'         => true,
        ]);
        CLI::write("Akun admin '{$username}' ({$email}) berhasil didaftarkan sebagai admin.", 'green');
    }
}
