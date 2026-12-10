<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LoanLimitTest extends CIUnitTestCase
{
    use \CodeIgniter\Test\DatabaseTestTrait;

    protected $namespace = null;

    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();

        helper('exemplar');
        helper('loan');
    }

    private function seedMember(): int
    {
        $db = \Config\Database::connect();

        $db->table('members')->insert([
            'uid'        => sha1('anggota-uji'),
            'first_name' => 'Anggota',
            'last_name'  => 'Uji',
            'email'      => 'anggota-uji@maktabah.syathiby.id',
            'phone'      => '081200000000',
            'gender'     => 'Male',
            'status'     => 'active',
        ]);

        return (int) $db->insertID();
    }

    private function seedBook(int $stock): int
    {
        $db = \Config\Database::connect();

        $db->table('racks')->insert(['name' => 'A1', 'floor' => 'Lantai 1']);
        $rackId = (int) $db->insertID();

        $db->table('categories')->insert(['name' => 'Fiksi']);
        $categoryId = (int) $db->insertID();

        $db->table('books')->insert([
            'slug'       => 'buku-uji-' . uniqid(),
            'title'      => 'Buku Uji',
            'author'     => 'Penulis',
            'publisher'  => 'Penerbit',
            'isbn'       => '9786020000099',
            'year'       => 2024,
            'rack_id'    => $rackId,
            'category_id' => $categoryId,
        ]);

        $bookId = (int) $db->insertID();

        $db->table('book_stock')->insert([
            'book_id'  => $bookId,
            'quantity' => $stock,
        ]);

        return $bookId;
    }

    private function seedLoan(int $memberId, int $bookId, int $quantity, ?string $returnDate = null): int
    {
        $db = \Config\Database::connect();

        $db->table('loans')->insert([
            'book_id'     => $bookId,
            'quantity'    => $quantity,
            'member_id'   => $memberId,
            'uid'         => sha1(uniqid('loan', true)),
            'loan_date'   => '2026-01-01 08:00:00',
            'due_date'    => '2026-01-08 00:00:00',
            'return_date' => $returnDate,
        ]);

        return (int) $db->insertID();
    }

    /**
     * Jumlah buku yang sedang dipinjam dihitung dari peminjaman yang belum kembali.
     */
    public function testCountBorrowedBooksIgnoresReturnedLoans()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(5);

        $this->seedLoan($memberId, $bookId, 2);
        $this->seedLoan($memberId, $bookId, 1, '2026-01-05 10:00:00');

        $this->assertSame(2, countMemberBorrowedBooks($memberId));
    }

    /**
     * Kuota berkurang sesuai jumlah buku yang sedang dipinjam.
     */
    public function testQuotaShrinksWithBorrowedBooks()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(10);

        $this->assertSame(MAX_BOOKS_PER_MEMBER, getMemberLoanQuota($memberId));

        $this->seedLoan($memberId, $bookId, 3);

        $this->assertSame(MAX_BOOKS_PER_MEMBER - 3, getMemberLoanQuota($memberId));
    }

    /**
     * Kuota tidak pernah negatif walau anggota owes melebihi batas.
     */
    public function testQuotaNeverNegative()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(20);

        $this->seedLoan($memberId, $bookId, MAX_BOOKS_PER_MEMBER + 2);

        $this->assertSame(0, getMemberLoanQuota($memberId));
    }

    /**
     * Kode label eksemplar unik dan berawalan MBK-.
     */
    public function testExemplarCodesAreUnique()
    {
        $bookId = $this->seedBook(5);
        $codes = [];

        for ($i = 0; $i < 5; $i++) {
            $code = generateExemplarCode();
            $this->assertStringStartsWith('MBK-', $code);
            $this->assertArrayNotHasKey($code, $codes);
            $codes[$code] = true;

            $db = \Config\Database::connect();
            $db->table('book_exemplars')->insert([
                'book_id' => $bookId,
                'code'    => $code,
                'status'  => 'available',
            ]);
        }
    }

    /**
     * Jumlah eksemplar mengikuti stok buku.
     */
    public function testSyncBookExemplarsFollowsStock()
    {
        $bookId = $this->seedBook(3);

        syncBookExemplars($bookId, 3);

        $this->assertSame(3, count(getAvailableExemplars($bookId)));

        syncBookExemplars($bookId, 5);

        $this->assertSame(5, count(getAvailableExemplars($bookId)));
    }

    /**
     * Eksemplar yang sedang dipinjam tidak boleh dihapus saat stok dikurangi.
     */
    public function testBorrowedExemplarIsKeptWhenStockReduced()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(3);

        syncBookExemplars($bookId, 3);

        $exemplars = getAvailableExemplars($bookId, 1);
        $loanId = $this->seedLoan($memberId, $bookId, 1);

        attachExemplarsToLoan($loanId, [(int) $exemplars[0]['id']]);

        syncBookExemplars($bookId, 1);

        $summary = getBookExemplarSummary($bookId);

        $this->assertSame(1, $summary['borrowed']);
        $this->assertSame(0, $summary['available']);
    }

    /**
     * Pembatalan pengembalian harus mengaitkan kembali eksemplar ke transaksi.
     */
    public function testReopenExemplarsWhenReturnCancelled()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(2);

        syncBookExemplars($bookId, 2);

        $exemplars = getAvailableExemplars($bookId, 1);
        $loanId = $this->seedLoan($memberId, $bookId, 1);

        attachExemplarsToLoan($loanId, [(int) $exemplars[0]['id']]);
        releaseExemplarsFromLoan($loanId);

        $this->assertSame(0, getBookExemplarSummary($bookId)['borrowed']);

        reopenExemplarsFromLoan($loanId);

        $summary = getBookExemplarSummary($bookId);

        $this->assertSame(1, $summary['borrowed']);
        $this->assertSame(1, $summary['available']);
    }

    /**
     * Eksemplar kembali tersedia setelah pengembalian.
     */
    public function testReleaseExemplarsOnReturn()
    {
        $memberId = $this->seedMember();
        $bookId = $this->seedBook(2);

        syncBookExemplars($bookId, 2);

        $exemplars = getAvailableExemplars($bookId, 1);
        $loanId = $this->seedLoan($memberId, $bookId, 1);

        attachExemplarsToLoan($loanId, [(int) $exemplars[0]['id']]);

        $this->assertSame(1, getBookExemplarSummary($bookId)['borrowed']);

        releaseExemplarsFromLoan($loanId);

        $summary = getBookExemplarSummary($bookId);

        $this->assertSame(0, $summary['borrowed']);
        $this->assertSame(2, $summary['available']);
    }
}
