<?php

namespace App\Controllers;

use App\Models\UserModel;

class AdminController extends BaseController
{
    public function index(): string
    {
        $user     = AuthController::penggunaAktif();
        $snapshot = (new Home())->ambilSnapshotPublik();

        $akunList = (new UserModel())
            ->select('id, username, email, nama, role, aktif, last_login_at, created_at')
            ->where('role', 'admin')
            ->orderBy('id', 'ASC')
            ->findAll();

        foreach ($akunList as &$a) {
            $a['id']    = (int) $a['id'];
            $a['aktif'] = UserModel::isAktif($a);
        }
        unset($a);

        return view('admin/dashboard', [
            'user'     => $user,
            'snapshot' => $snapshot,
            'akunList' => $akunList,
        ]);
    }
}
