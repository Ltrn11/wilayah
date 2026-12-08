<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    public static function penggunaAktif(): ?array
    {
        $session = session();
        $userId  = (int) $session->get('user_id');

        if ($session->get('logged_in') !== true || $userId <= 0) {
            return null;
        }

        try {
            $row = (new UserModel())->find($userId);
            if ($row !== null && UserModel::isAktif($row)) {
                $role = strtolower(trim((string) $row['role']));
                if (! in_array($role, ['admin', 'konsumen'], true)) {
                    $role = 'konsumen';
                }

                // Always keep session metadata synchronized with database truth.
                $session->set([
                    'user_username' => (string) $row['username'],
                    'user_nama'     => (string) $row['nama'],
                    'user_role'     => $role,
                ]);

                return [
                    'id'            => (int) $row['id'],
                    'username'      => (string) $row['username'],
                    'email'         => (string) $row['email'],
                    'nama'          => (string) $row['nama'],
                    'role'          => $role,
                    'dashboard_url' => $role === 'admin' ? base_url('admin') : base_url('dashboard'),
                ];
            }
        } catch (\Throwable $e) {
            // Fall through and clear invalid session below.
        }

        $session->remove(['logged_in', 'user_id', 'user_username', 'user_nama', 'user_role']);
        return null;
    }

    public static function ringkasanPengguna(): array
    {
        $user = self::penggunaAktif();
        if ($user === null) {
            return [
                'logged_in'     => false,
                'nama'          => null,
                'username'      => null,
                'role'          => null,
                'dashboard_url' => null,
            ];
        }

        return [
            'logged_in'     => true,
            'nama'          => $user['nama'],
            'username'      => $user['username'],
            'role'          => $user['role'],
            'dashboard_url' => $user['dashboard_url'],
        ];
    }

    public function formLogin(): string|RedirectResponse
    {
        $user = self::penggunaAktif();
        if ($user !== null) {
            return redirect()->to($user['dashboard_url']);
        }

        return view('auth/login', [
            'errors'   => session()->getFlashdata('auth_errors') ?? [],
            'errorMsg' => session()->getFlashdata('auth_error'),
            'infoMsg'  => session()->getFlashdata('auth_info'),
            'okMsg'    => session()->getFlashdata('auth_ok'),
            'old'      => session()->getFlashdata('auth_old') ?? [],
        ]);
    }

    public function prosesLogin(): RedirectResponse
    {
        $identitas = strtolower(trim((string) $this->request->getPost('identitas')));
        $password  = (string) $this->request->getPost('password');

        $errors = [];
        if ($identitas === '') {
            $errors['identitas'] = 'Username atau email wajib diisi.';
        }
        if ($password === '') {
            $errors['password'] = 'Kata sandi wajib diisi.';
        }

        if ($errors !== []) {
            return redirect()->to(base_url('login'))
                ->with('auth_errors', $errors)
                ->with('auth_old', ['identitas' => $identitas]);
        }

        try {
            $model = new UserModel();
            $user  = $model->groupStart()
                ->where('username', $identitas)
                ->orWhere('email', $identitas)
                ->groupEnd()
                ->first();
        } catch (\Throwable $e) {
            return redirect()->to(base_url('login'))
                ->with('auth_error', 'Layanan autentikasi sedang tidak tersedia. Coba kembali beberapa saat.')
                ->with('auth_old', ['identitas' => $identitas]);
        }

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            return redirect()->to(base_url('login'))
                ->with('auth_error', 'Username/email atau kata sandi tidak sesuai.')
                ->with('auth_old', ['identitas' => $identitas]);
        }

        if (! UserModel::isAktif($user)) {
            return redirect()->to(base_url('login'))
                ->with('auth_error', 'Akun ini sedang dinonaktifkan. Hubungi pengurus untuk bantuan.')
                ->with('auth_old', ['identitas' => $identitas]);
        }

        $role = strtolower(trim((string) $user['role']));
        if (! in_array($role, ['admin', 'konsumen'], true)) {
            $role = 'konsumen';
        }

        $model->update($user['id'], [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        $session = session();
        $session->regenerate(true);
        $session->set([
            'logged_in'     => true,
            'user_id'       => (int) $user['id'],
            'user_username' => (string) $user['username'],
            'user_nama'     => (string) $user['nama'],
            'user_role'     => $role,
        ]);

        // Redirect automatically based solely on the database role.
        $target = $role === 'admin' ? base_url('admin') : base_url('dashboard');
        return redirect()->to($target);
    }

    public function formRegister(): string|RedirectResponse
    {
        $user = self::penggunaAktif();
        if ($user !== null) {
            return redirect()->to($user['dashboard_url']);
        }

        return view('auth/register', [
            'errors'   => session()->getFlashdata('reg_errors') ?? [],
            'errorMsg' => session()->getFlashdata('reg_error'),
            'old'      => session()->getFlashdata('reg_old') ?? [],
        ]);
    }

    public function prosesRegister(): RedirectResponse
    {
        $nama            = trim((string) $this->request->getPost('nama'));
        $username        = strtolower(trim((string) $this->request->getPost('username')));
        $email           = strtolower(trim((string) $this->request->getPost('email')));
        $password        = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');

        $old = [
            'nama'     => $nama,
            'username' => $username,
            'email'    => $email,
        ];

        $errors = [];
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama lengkap wajib 3 sampai 100 karakter.';
        }
        if ($username === '' || ! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $errors['username'] = 'Username wajib 3 sampai 50 karakter (huruf kecil, angka, titik, strip, atau garis bawah).';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        }
        if ($passwordConfirm !== $password) {
            $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
        }

        $model = new UserModel();
        if ($errors === []) {
            if ($model->where('username', $username)->first()) {
                $errors['username'] = 'Username sudah digunakan. Pilih username lain.';
            }
            if ($model->where('email', $email)->first()) {
                $errors['email'] = 'Email sudah terdaftar. Gunakan email lain atau masuk ke akun Anda.';
            }
        }

        if ($errors !== []) {
            return redirect()->to(base_url('register'))
                ->with('reg_errors', $errors)
                ->with('reg_old', $old);
        }

        // Public registration always assigns 'konsumen'; any client-supplied role is ignored.
        $model->insert([
            'username'      => $username,
            'email'         => $email,
            'nama'          => $nama,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'konsumen',
            'aktif'         => true,
        ]);

        return redirect()->to(base_url('login'))
            ->with('auth_ok', 'Pendaftaran berhasil. Silakan masuk menggunakan username atau email Anda.');
    }

    public function logout(): RedirectResponse|ResponseInterface
    {
        $session = session();
        $session->remove(['logged_in', 'user_id', 'user_username', 'user_nama', 'user_role']);
        $session->destroy();

        $accept = strtolower($this->request->getHeaderLine('Accept'));
        if (str_contains($accept, 'application/json')) {
            return $this->response->setJSON([
                'status'   => 'ok',
                'message'  => 'Anda telah keluar dari akun.',
                'redirect' => base_url('login'),
            ]);
        }

        return redirect()->to(base_url('login'))
            ->with('auth_ok', 'Anda telah keluar dari akun.');
    }
}
