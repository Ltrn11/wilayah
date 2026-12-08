<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RapikanTabelAuth extends Migration
{
    public function up()
    {
        // Drop unused tables after consolidating admin accounts into users.
        $this->forge->dropTable('kota_favorit', true);
        $this->forge->dropTable('admins', true);

        if ($this->db->tableExists('users')) {
            $this->db->table('users')->where('role !=', 'admin')->delete();
        }
    }

    public function down()
    {
        // No-op: legacy tables were retired intentionally.
    }
}
