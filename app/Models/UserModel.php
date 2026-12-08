<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $allowedFields = ['username', 'email', 'nama', 'password_hash', 'role', 'aktif', 'last_login_at'];
    protected $useTimestamps = true;
    protected $updatedField  = '';

    // PostgreSQL boolean columns return 't'/'f' strings under PHP pgsql driver.
    public static function isAktif(?array $row): bool
    {
        if ($row === null || ! array_key_exists('aktif', $row)) {
            return false;
        }
        $val = $row['aktif'];
        return $val === true || $val === 't' || $val === 1 || $val === '1';
    }
}
