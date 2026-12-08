<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminController extends BaseController
{
    public function index(): string
    {
        $user     = AuthController::penggunaAktif();
        $snapshot = (new Home())->ambilSnapshotPublik();

        $userModel = new UserModel();
        $akunList  = $userModel
            ->select('id, username, email, nama, role, aktif, last_login_at, created_at')
            ->orderBy('role', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $totalAdmin    = 0;
        $totalKonsumen = 0;
        foreach ($akunList as &$a) {
            $a['id']    = (int) $a['id'];
            $a['aktif'] = UserModel::isAktif($a);
            if ($a['role'] === 'admin') {
                $totalAdmin++;
            } else {
                $totalKonsumen++;
            }
        }
        unset($a);

        return view('admin/dashboard', [
            'user'          => $user,
            'snapshot'      => $snapshot,
            'akunList'      => $akunList,
            'totalAdmin'    => $totalAdmin,
            'totalKonsumen' => $totalKonsumen,
        ]);
    }

    public function toggleAktifUser(int $id): ResponseInterface
    {
        $admin = AuthController::penggunaAktif();
        $model = new UserModel();
        $target = $model->find($id);

        if ($target === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Akun tidak ditemukan.',
            ]);
        }

        if ((int) $target['id'] === (int) ($admin['id'] ?? 0) || $target['role'] === 'admin') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Status akun admin tidak dapat dinonaktifkan dari panel ini.',
            ]);
        }

        $nextAktif = ! UserModel::isAktif($target);
        $model->update($id, ['aktif' => $nextAktif]);

        return $this->response->setJSON([
            'status'  => 'ok',
            'aktif'   => $nextAktif,
            'message' => $nextAktif
                ? "Akun {$target['username']} telah diaktifkan kembali."
                : "Akun {$target['username']} telah dinonaktifkan.",
        ]);
    }
}
