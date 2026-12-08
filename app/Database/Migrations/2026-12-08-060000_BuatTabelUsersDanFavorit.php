<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelUsersDanFavorit extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'nama'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'konsumen'],
            'aktif'         => ['type' => 'BOOLEAN', 'default' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role');
        $this->forge->createTable('users', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'kota_id'    => ['type' => 'INT', 'unsigned' => true],
            'catatan'    => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'kota_id']);
        $this->forge->createTable('kota_favorit', true);

        // Migrate existing rows from legacy admins table if present.
        if ($this->db->tableExists('admins')) {
            $legacyAdmins = $this->db->table('admins')->get()->getResultArray();
            foreach ($legacyAdmins as $row) {
                $uname = strtolower(trim((string) ($row['username'] ?? '')));
                if ($uname === '') {
                    continue;
                }
                $exists = $this->db->table('users')->where('username', $uname)->get()->getRowArray();
                if (! $exists) {
                    $this->db->table('users')->insert([
                        'username'      => $uname,
                        'email'         => $uname . '@wilayahsumatera.local',
                        'nama'          => $row['nama'] ?? 'Pengurus Wilayah Sumatera',
                        'password_hash' => $row['password_hash'],
                        'role'          => 'admin',
                        'aktif'         => ($row['aktif'] === true || $row['aktif'] === 't' || $row['aktif'] === 1 || $row['aktif'] === '1'),
                        'last_login_at' => $row['last_login_at'] ?? null,
                        'created_at'    => $row['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('kota_favorit', true);
        $this->forge->dropTable('users', true);
    }
}
