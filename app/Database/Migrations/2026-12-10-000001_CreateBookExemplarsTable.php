<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookExemplarsTable extends Migration
{
    public function up()
    {
        if (in_array('book_exemplars', $this->db->listTables(), true)) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true
            ],
            'book_id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
            ],
            'code' => [
                'type'           => 'VARCHAR',
                'constraint'     => 64,
            ],
            'status' => [
                'type'           => 'VARCHAR',
                'constraint'     => 16,
                'default'        => 'available',
            ],
            'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NULL',
            'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NULL',
            'deleted_at TIMESTAMP NULL',
        ]);

        $this->forge->addPrimaryKey('id');

        $this->forge->addUniqueKey('code');

        $this->forge->addKey('book_id');

        $this->forge->addForeignKey('book_id', 'books', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('book_exemplars', TRUE);
    }

    public function down()
    {
        $this->forge->dropTable('book_exemplars', TRUE);
    }
}
