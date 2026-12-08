<?php

namespace App\Filters;

use App\Controllers\AuthController;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user         = AuthController::penggunaAktif();
        $requiredRole = is_array($arguments) && isset($arguments[0]) ? strtolower((string) $arguments[0]) : 'auth';
        $wantsJson    = $this->expectsJson($request);

        if ($user === null) {
            if ($wantsJson) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'   => 'error',
                        'message'  => 'Sesi tidak ditemukan. Silakan masuk terlebih dahulu.',
                        'redirect' => base_url('login'),
                    ]);
            }

            return redirect()
                ->to(base_url('login'))
                ->with('auth_info', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        }

        // Enforce role checked directly from the database record, never from client input.
        if ($requiredRole !== 'auth' && $user['role'] !== $requiredRole) {
            if ($wantsJson) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akses ditolak (403 Forbidden). Anda tidak memiliki hak akses untuk fitur ini.',
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden_role', [
                    'user'         => $user,
                    'requiredRole' => $requiredRole,
                ]));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}

    private function expectsJson(RequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));
        if (str_contains($accept, 'application/json')) {
            return true;
        }
        $xrw = strtolower($request->getHeaderLine('X-Requested-With'));
        if ($xrw === 'xmlhttprequest') {
            return true;
        }
        $path = ltrim($request->getUri()->getPath(), '/');
        return str_starts_with($path, 'panel/')
            || str_starts_with($path, 'admin/users/')
            || str_starts_with($path, 'dashboard/favorit');
    }
}
