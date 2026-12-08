<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    protected $table         = 'admins';
    protected $allowedFields = ['username', 'nama', 'password_hash', 'aktif', 'last_login_at'];
    protected $useTimestamps = true;
    protected $updatedField  = '';
}
