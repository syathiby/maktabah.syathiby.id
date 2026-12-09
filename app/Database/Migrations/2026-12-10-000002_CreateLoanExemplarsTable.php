<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoanExemplarsTable extends Migration
{
    public function up()
    {
        if (in_array('loan_exemplars', $this->db->listTables(), true)) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true
            ],
            'loan_id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
            ],
            'exemplar_id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
            ],
            'returned_at TIMESTAMP NULL',
            'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NULL',
            'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NULL',
        ]);

        $this->forge->addPrimaryKey('id');

        $this->forge->addKey('loan_id');

        $this->forge->addKey('exemplar_id');

        $this->forge->addForeignKey('loan_id', 'loans', 'id', 'CASCADE', 'CASCADE');

        $this->forge->addForeignKey('exemplar_id', 'book_exemplars', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('loan_exemplars', TRUE);
    }

    public function down()
    {
        $this->forge->dropTable('loan_exemplars', TRUE);
    }
}
