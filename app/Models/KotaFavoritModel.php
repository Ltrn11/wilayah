<?php

namespace App\Models;

use CodeIgniter\Model;

class KotaFavoritModel extends Model
{
    protected $table         = 'kota_favorit';
    protected $allowedFields = ['user_id', 'kota_id', 'catatan'];
    protected $useTimestamps = true;
    protected $updatedField  = '';
}
