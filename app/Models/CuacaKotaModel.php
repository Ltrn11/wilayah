<?php

namespace App\Models;

use CodeIgniter\Model;

class CuacaKotaModel extends Model
{
    protected $table         = 'cuaca_kota';
    protected $allowedFields = ['kota_id', 'suhu', 'hujan', 'waktu'];
    protected $useTimestamps = true;
    protected $updatedField  = '';
}
