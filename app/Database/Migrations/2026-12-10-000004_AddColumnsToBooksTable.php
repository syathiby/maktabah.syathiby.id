<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnsToBooksTable extends Migration
{
    public function up()
    {
        if (! in_array('books', $this->db->listTables(), true)) {
            return;
        }

        $columns = [];

        if (! in_array('ebook_file', $this->db->getFieldNames('books'), true)) {
            $columns['ebook_file'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if (! in_array('ebook_original_name', $this->db->getFieldNames('books'), true)) {
            $columns['ebook_original_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('books', $columns);
        }
    }

    public function down()
    {
        $columns = [];

        foreach (['ebook_file', 'ebook_original_name'] as $column) {
            if (in_array($column, $this->db->getFieldNames('books'), true)) {
                $columns[] = $column;
            }
        }

        if ($columns !== []) {
            $this->forge->dropColumn('books', $columns);
        }
    }
}
