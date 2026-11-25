<?php

namespace App\Models;

use CodeIgniter\Model;

class KotaModel extends Model
{
    protected $table         = 'kota';
    protected $allowedFields = ['kode', 'nama', 'provinsi', 'latitude', 'longitude'];
    protected $useTimestamps = true;
    protected $updatedField  = '';
}
