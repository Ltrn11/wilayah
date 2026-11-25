<?php

namespace App\Models;

use CodeIgniter\Model;

class GempaTerdekatModel extends Model
{
    protected $table         = 'gempa_terdekat';
    protected $allowedFields = [
        'gempa_id', 'waktu', 'wilayah', 'magnitudo', 'latitude', 'longitude',
        'kota_id', 'jarak_km', 'status',
    ];
    protected $useTimestamps = true;
    protected $updatedField  = '';
}
