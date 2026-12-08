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
                if ($role === 'admin') {
                    $session->set([
                        'user_username' => (string) $row['username'],
                        'user_nama'     => (string) $row['nama'],
                        'user_role'     => 'admin',
                    ]);

                    return [
                        'id'            => (int) $row['id'],
                        'username'      => (string) $row['username'],
                        'email'         => (string) $row['email'],
                        'nama'          => (string) $row['nama'],
                        'role'          => 'admin',
                        'dashboard_url' => base_url('admin'),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fall through and clear invalid session below.
        }

        $session->remove(['logged_in', 'user_id', 'user_username', 'user_nama', 'user_role']);
        return null;
    }

    public function formLogin(): string|RedirectResponse
    {
        $user = self::penggunaAktif();
        if ($user !== null) {
            return redirect()->to(base_url('admin'));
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

        $isAdmin = $user !== null
            && strtolower(trim((string) $user['role'])) === 'admin'
            && UserModel::isAktif($user);

        if (! $isAdmin || ! password_verify($password, (string) $user['password_hash'])) {
            return redirect()->to(base_url('login'))
                ->with('auth_error', 'Username/email atau kata sandi tidak sesuai.')
                ->with('auth_old', ['identitas' => $identitas]);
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
            'user_role'     => 'admin',
        ]);

        return redirect()->to(base_url('admin'));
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
                'message'  => 'Sesi pengelola telah diakhiri.',
                'redirect' => base_url('login'),
            ]);
        }

        return redirect()->to(base_url('login'))
            ->with('auth_ok', 'Sesi pengelola telah diakhiri.');
    }
}
