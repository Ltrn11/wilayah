<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelWilayah extends Migration
{
    public function up()
    {
        // Tabel kota: data emsifa + koordinat dari geocoding
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'provinsi'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'latitude'   => ['type' => 'FLOAT', 'null' => true],
            'longitude'  => ['type' => 'FLOAT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->createTable('kota', true);

        // Tabel cuaca_kota: kiriman dari App B
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kota_id'    => ['type' => 'INT', 'unsigned' => true],
            'suhu'       => ['type' => 'FLOAT', 'null' => true],
            'hujan'      => ['type' => 'FLOAT', 'null' => true],
            'waktu'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('cuaca_kota', true);

        // Tabel gempa_terdekat: kiriman dari App A + hasil pencocokan kota terdekat
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'gempa_id'   => ['type' => 'INT', 'unsigned' => true],
            'waktu'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'wilayah'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'magnitudo'  => ['type' => 'FLOAT'],
            'latitude'   => ['type' => 'FLOAT'],
            'longitude'  => ['type' => 'FLOAT'],
            'kota_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'jarak_km'   => ['type' => 'FLOAT', 'null' => true],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('gempa_id');
        $this->forge->createTable('gempa_terdekat', true);
    }

    public function down()
    {
        $this->forge->dropTable('gempa_terdekat', true);
        $this->forge->dropTable('cuaca_kota', true);
        $this->forge->dropTable('kota', true);
    }
}