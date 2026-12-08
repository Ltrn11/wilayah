<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('KotaSeeder');
        $this->call('CuacaKotaSeeder');
        $this->call('GempaTerdekatSeeder');
        $this->call('AdminSeeder');
    }
}
