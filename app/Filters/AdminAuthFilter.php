<?php

namespace App\Filters;

use App\Models\AdminModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $adminId = (int) $session->get('admin_id');

        if ($session->get('admin_logged_in') === true && $adminId > 0) {
            try {
                $row = (new AdminModel())->find($adminId);
                // PostgreSQL boolean columns return 't'/'f' strings under pg_fetch.
                $aktif = $row !== null && ($row['aktif'] === true || $row['aktif'] === 't' || $row['aktif'] === 1 || $row['aktif'] === '1');
                if ($aktif) {
                    return;
                }
            } catch (\Throwable $e) {
                // Fall through to unauthorized response if database verification fails.
            }
            $session->remove(['admin_logged_in', 'admin_id', 'admin_username', 'admin_nama']);
        }

        return service('response')
            ->setStatusCode(401)
            ->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak. Masuk sebagai admin terlebih dahulu.',
            ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
