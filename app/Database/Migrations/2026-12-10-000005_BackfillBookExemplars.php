<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BackfillBookExemplars extends Migration
{
    public function up()
    {
        $db = $this->db;

        if (! in_array('book_exemplars', $db->listTables(), true)) {
            return;
        }

        $sequence = (int) $db->table('book_exemplars')->countAllResults() + 1;

        $books = $db->table('books')
            ->select('books.id, book_stock.quantity')
            ->join('book_stock', 'book_stock.book_id = books.id', 'left')
            ->where('books.deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($books as $book) {
            $bookId = (int) $book['id'];
            $target = (int) ($book['quantity'] ?? 0);
            $existing = (int) $db->table('book_exemplars')->where('book_id', $bookId)->countAllResults();

            for ($i = $existing; $i < $target; $i++) {
                do {
                    $code = 'MBK-' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
                    $sequence++;
                } while ($db->table('book_exemplars')->where('code', $code)->countAllResults() > 0);

                $db->table('book_exemplars')->insert([
                    'book_id'    => $bookId,
                    'code'       => $code,
                    'status'     => 'available',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        foreach ($books as $book) {
            $this->linkRunningLoans((int) $book['id']);
        }
    }

    protected function linkRunningLoans(int $bookId): void
    {
        $db = $this->db;

        $exemplarRows = $db->table('book_exemplars')
            ->select('id')
            ->where('book_id', $bookId)
            ->get()
            ->getResultArray();

        $exemplarIds = array_map(fn($row) => (int) $row['id'], $exemplarRows);

        $borrowedRows = $db->table('loan_exemplars')
            ->select('loan_exemplars.exemplar_id, loan_exemplars.loan_id')
            ->join('loans', 'loans.id = loan_exemplars.loan_id', 'inner')
            ->where('loan_exemplars.returned_at', null)
            ->where('loans.return_date', null)
            ->where('loans.deleted_at', null)
            ->where('loans.book_id', $bookId)
            ->get()
            ->getResultArray();

        $borrowedIds = [];
        $linkedCount = [];

        foreach ($borrowedRows as $row) {
            $borrowedIds[] = (int) $row['exemplar_id'];
            $loanId = (int) $row['loan_id'];
            $linkedCount[$loanId] = ($linkedCount[$loanId] ?? 0) + 1;
        }

        $free = array_values(array_diff($exemplarIds, $borrowedIds));

        if ($free === []) {
            return;
        }

        $loans = $db->table('loans')
            ->select('id, quantity')
            ->where('book_id', $bookId)
            ->where('return_date', null)
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($loans as $loan) {
            $loanId = (int) $loan['id'];
            $needed = (int) $loan['quantity'] - ($linkedCount[$loanId] ?? 0);

            for ($i = 0; $i < $needed && $free !== []; $i++) {
                $exemplarId = array_shift($free);

                $db->table('loan_exemplars')->insert([
                    'loan_id'     => $loanId,
                    'exemplar_id' => $exemplarId,
                    'created_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);

                $db->table('book_exemplars')
                    ->where('id', $exemplarId)
                    ->update(['status' => 'borrowed']);
            }
        }
    }

    public function down()
    {
    }
}
