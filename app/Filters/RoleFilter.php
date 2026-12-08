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
        $requiredRole = is_array($arguments) && isset($arguments[0]) ? strtolower((string) $arguments[0]) : 'admin';
        $wantsJson    = $this->expectsJson($request);

        if ($user === null) {
            if ($wantsJson) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'   => 'error',
                        'message'  => 'Akses ditolak. Masuk sebagai pengelola terlebih dahulu.',
                        'redirect' => base_url('login'),
                    ]);
            }

            return redirect()
                ->to(base_url('login'))
                ->with('auth_info', 'Masuk terlebih dahulu untuk mengakses panel pengelola.');
        }

        if ($requiredRole !== 'auth' && $user['role'] !== $requiredRole) {
            if ($wantsJson) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akses ditolak (403 Forbidden).',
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
        return str_starts_with($path, 'panel/');
    }
}
