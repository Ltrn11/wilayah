<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// Keep legacy filter alias delegating to unified RoleFilter('admin').
class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return (new RoleFilter())->before($request, ['admin']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
