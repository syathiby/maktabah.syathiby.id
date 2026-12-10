<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnsToMembersTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('members')) {
            return;
        }

        $columns = [];

        if (! in_array('nis_nim', $this->db->getFieldNames('members'), true)) {
            $columns['nis_nim'] = [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ];
        }

        if (! in_array('class_prodi', $this->db->getFieldNames('members'), true)) {
            $columns['class_prodi'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ];
        }

        if (! in_array('status', $this->db->getFieldNames('members'), true)) {
            $columns['status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'default'    => 'active',
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('members', $columns);
        }

        try {
            $this->forge->addKey('nis_nim');
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
            // index dengan nama sama sudah ada, migration diulang
        }
    }

    public function down()
    {
        $columns = [];

        foreach (['nis_nim', 'class_prodi', 'status'] as $column) {
            if (in_array($column, $this->db->getFieldNames('members'), true)) {
                $columns[] = $column;
            }
        }

        if ($columns !== []) {
            $this->forge->dropColumn('members', $columns);
        }
    }
}
