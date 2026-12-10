<?php

namespace App\Controllers\Loans;

use App\Libraries\QRGenerator;
use App\Models\BookModel;
use App\Models\LoanModel;
use App\Models\MemberModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Method;
use CodeIgniter\I18n\Time;
use CodeIgniter\RESTful\ResourceController;

class LoansController extends ResourceController
{
    protected LoanModel $loanModel;
    protected MemberModel $memberModel;
    protected BookModel $bookModel;

    public function __construct()
    {
        $this->loanModel = new LoanModel;
        $this->memberModel = new MemberModel;
        $this->bookModel = new BookModel;

        helper('upload');
        helper('exemplar');
        helper('loan');
    }

    /**
     * Return an array of resource objects, themselves in array format
     *
     * @return mixed
     */
    public function index()
    {
        $itemPerPage = 20;

        if ($this->request->getGet('search')) {
            $keyword = $this->request->getGet('search');
            $loans = $this->loanModel
                ->select('members.*, members.uid as member_uid, books.*, loans.*')
                ->join('members', 'loans.member_id = members.id', 'LEFT')
                ->join('books', 'loans.book_id = books.id', 'LEFT')
                ->like('first_name', $keyword, insensitiveSearch: true)
                ->orLike('last_name', $keyword, insensitiveSearch: true)
                ->orLike('email', $keyword, insensitiveSearch: true)
                ->orLike('title', $keyword, insensitiveSearch: true)
                ->orLike('slug', $keyword, insensitiveSearch: true)
                ->paginate($itemPerPage, 'loans');
        } else {
            $loans = $this->loanModel
                ->select('members.*, members.uid as member_uid, books.*, loans.*')
                ->join('members', 'loans.member_id = members.id', 'LEFT')
                ->join('books', 'loans.book_id = books.id', 'LEFT')
                ->paginate($itemPerPage, 'loans');
        }

        $loans = array_filter($loans, function ($loan) {
            return $loan['deleted_at'] == null && $loan['return_date'] == null;
        });

        $data = [
            'loans'         => $loans,
            'pager'         => $this->loanModel->pager,
            'currentPage'   => $this->request->getVar('page_loans') ?? 1,
            'itemPerPage'   => $itemPerPage,
            'search'        => $this->request->getGet('search')
        ];

        return view('loans/index', $data);
    }

    /**
     * Return the properties of a resource object
     *
     * @return mixed
     */
    public function show($uid = null)
    {
        $loan = $this->loanModel
            ->select('members.*, members.uid as member_uid, books.*, loans.*, loans.qr_code as loan_qr_code, book_stock.quantity as book_stock, racks.name as rack, categories.name as category')
            ->join('members', 'loans.member_id = members.id', 'LEFT')
            ->join('books', 'loans.book_id = books.id', 'LEFT')
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->join('racks', 'books.rack_id = racks.id', 'LEFT')
            ->join('categories', 'books.category_id = categories.id', 'LEFT')
            ->where('loans.uid', $uid)
            ->first();

        if (empty($loan)) {
            throw new PageNotFoundException('Loan not found');
        }

        if ($this->request->getGet('update-qr-code') && $loan['return_date'] == null) {
            $qrGenerator = new QRGenerator();
            $qrCodeLabel = truncateUtf8($loan['first_name'] . ($loan['last_name'] ? " {$loan['last_name']}" : ''), 12) . '_' . truncateUtf8($loan['title'], 12);
            $qrCode = $qrGenerator->generateQRCode(
                $loan['uid'],
                labelText: $qrCodeLabel,
                dir: LOANS_QR_CODE_PATH,
                filename: $qrCodeLabel
            );

            // delete former qr code
            deleteLoansQRCode($loan['qr_code']);

            $this->loanModel->update($loan['id'], ['qr_code' => $qrCode]);

            $loan = $this->loanModel
                ->select('members.*, members.uid as member_uid, books.*, loans.*, loans.qr_code as loan_qr_code, book_stock.quantity as book_stock, racks.name as rack, categories.name as category')
                ->join('members', 'loans.member_id = members.id', 'LEFT')
                ->join('books', 'loans.book_id = books.id', 'LEFT')
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->join('racks', 'books.rack_id = racks.id', 'LEFT')
                ->join('categories', 'books.category_id = categories.id', 'LEFT')
                ->where('loans.uid', $uid)
                ->first();

            return redirect()->to("admin/loans/{$loan['uid']}");
        }

        $data = [
            'loan'         => $loan,
        ];

        return view('loans/show', $data);
    }

    public function searchMember()
    {
        if ($this->request->isAJAX()) {
            $param = $this->request->getVar('param');

            if (empty($param)) return;

            $members = $this->memberModel
                ->like('first_name', $param, insensitiveSearch: true)
                ->orLike('last_name', $param, insensitiveSearch: true)
                ->orLike('email', $param, insensitiveSearch: true)
                ->orLike('nis_nim', $param, insensitiveSearch: true)
                ->orWhere('uid', $param)
                ->findAll();

            $members = array_filter($members, function ($member) {
                return $member['deleted_at'] == null;
            });

            if (empty($members)) {
                return view('loans/member', ['msg' => 'Member not found']);
            }

            return view('loans/member', ['members' => $members]);
        }

        return view('loans/search_member');
    }

    public function scanMember()
    {
        $code = trim((string) $this->request->getVar('code'));

        if ($code === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kode kartu anggota kosong.',
            ]);
        }

        $member = $this->memberModel->where('uid', $code)->first();

        if (empty($member) || $member['deleted_at'] !== null) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Anggota tidak ditemukan.',
            ]);
        }

        if (($member['status'] ?? 'active') !== 'active') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Anggota ini diblokir, tidak bisa melakukan peminjaman.',
            ]);
        }

        return $this->response->setJSON([
            'status'   => 'ok',
            'name'     => trim($member['first_name'] . ' ' . ($member['last_name'] ?? '')),
            'redirect' => base_url('admin/loans/new/books/search?member-uid=' . $member['uid']),
        ]);
    }

    public function scanBook()
    {
        $code = trim((string) $this->request->getVar('code'));

        if ($code === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kode label buku kosong.',
            ]);
        }

        $exemplar = findExemplarByCode($code);

        if (empty($exemplar)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Label buku tidak ditemukan.',
            ]);
        }

        $book = $this->bookModel
            ->select('books.*, book_stock.quantity')
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->where('books.id', $exemplar['book_id'])
            ->first();

        if (empty($book)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Data buku tidak ditemukan.',
            ]);
        }

        $stock = $this->getRemainingBookStocks($book);

        if ($stock <= 0) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Stok buku ini habis.',
            ]);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'code'   => $exemplar['code'],
            'slug'   => $book['slug'],
            'title'  => "{$book['title']} ({$book['year']})",
            'cover'  => ! empty($book['book_cover']) ? $book['book_cover'] : DEFAULT_BOOK_COVER,
            'stock'  => $stock,
        ]);
    }

    public function searchBook()
    {
        if ($this->request->isAJAX()) {
            $param = $this->request->getVar('param');
            $memberUid = $this->request->getVar('memberUid');

            if (empty($param)) return;

            if (empty($memberUid)) {
                return view('loans/book', ['msg' => 'Member UID is empty']);
            }

            $books = $this->bookModel
                ->select('books.*, book_stock.quantity, categories.name as category, racks.name as rack, racks.floor')
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->join('categories', 'books.category_id = categories.id', 'LEFT')
                ->join('racks', 'books.rack_id = racks.id', 'LEFT')
                ->like('title', $param, insensitiveSearch: true)
                ->orLike('slug', $param, insensitiveSearch: true)
                ->orLike('author', $param, insensitiveSearch: true)
                ->orLike('publisher', $param, insensitiveSearch: true)
                ->orWhere('isbn', $param)
                ->findAll();

            $books = array_filter($books, function ($book) {
                return $book['deleted_at'] == null;
            });

            if (empty($books)) {
                return view('loans/book', ['msg' => 'Book not found']);
            }

            $books = array_map(function ($book) {
                $newBook = $book;
                $newBook['stock'] = $this->getRemainingBookStocks($book);
                return $newBook;
            }, $books);

            return view('loans/book', ['books' => $books, 'memberUid' => $memberUid]);
        }

        $memberUid = $this->request->getVar('member-uid');

        if (empty($memberUid)) {
            session()->setFlashdata(['msg' => 'Select member first', 'error' => true]);
            return redirect()->to('admin/loans/new/members/search');
        }

        $member = $this->memberModel->where('uid', $memberUid)->first();

        if (empty($member)) {
            session()->setFlashdata(['msg' => 'Member not found', 'error' => true]);
            return redirect()->to('admin/loans/new/members/search');
        }

        return view('loans/search_book', ['member' => $member]);
    }

    protected function getRemainingBookStocks($book)
    {
        $loans = $this->loanModel->where([
            'book_id' => $book['id'],
            'return_date' => null
        ])->findAll();

        $loanCount = array_reduce(
            array_map(function ($loan) {
                return $loan['quantity'];
            }, $loans),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );

        return $book['quantity'] - $loanCount;
    }


    /**
     * Return a new resource object, with default properties
     *
     * @return mixed
     */
    public function new($validation = null, $oldInput = null)
    {
        if ($this->request->getMethod() !== Method::POST) {
            return redirect()->to('admin/loans/new/members/search');
        }

        $member = $this->memberModel
            ->where('uid', $this->request->getVar('member_uid'))
            ->first();

        if (empty($member)) {
            session()->setFlashdata(['msg' => 'Member not found', 'error' => true]);
            return redirect()->to('admin/loans/new/members/search');
        }

        if (($member['status'] ?? 'active') !== 'active') {
            session()->setFlashdata(['msg' => 'Anggota ini diblokir, tidak bisa melakukan peminjaman', 'error' => true]);
            return redirect()->to('admin/loans/new/members/search');
        }

        $books = [];

        $bookSlugs = $this->request->getVar('slugs');

        if (empty($bookSlugs)) {
            return redirect()->back();
        }

        foreach ($bookSlugs as $slug) {
            $book = $this->bookModel
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->where('books.slug', $slug)->first();

            if (!empty($book)) {
                $book['stock'] = $this->getRemainingBookStocks($book);
                array_push($books, $book);
            }
        }

        $data = [
            'books'           => $books,
            'member'          => $member,
            'memberBorrowed'  => countMemberBorrowedBooks((int) $member['id']),
            'memberQuota'     => MAX_BOOKS_PER_MEMBER,
            'validation'      => $validation ?? \Config\Services::validation(),
            'oldInput'        => $oldInput,
        ];

        return view('loans/create', $data);
    }

    /**
     * Create a new resource object, from "posted" parameters
     *
     * @return mixed
     */
    public function create()
    {
        $validation = [
            'member_uid' => 'required|string|max_length[64]',
        ];

        $bookSlugs = $this->request->getVar('slugs') or die();

        foreach ($bookSlugs as $slug) {
            $validation['quantity-' . $slug] = 'required|numeric|integer|greater_than[0]|less_than_equal_to[10]';
            $validation['duration-' . $slug] = 'required|numeric|integer|greater_than[0]|less_than_equal_to[' . MAX_LOAN_DURATION . ']';
        }

        if (!$this->validate($validation)) {
            return $this->new(\Config\Services::validation(), $this->request->getVar());
        }

        $memberUid = $this->request->getVar('member_uid') or die();

        $member = $this->memberModel->where('uid', $memberUid)->first();

        if (empty($member)) {
            session()->setFlashdata(['msg' => 'Member not found']);
            return redirect()->to('admin/loans/new/members/search');
        }

        if (($member['status'] ?? 'active') !== 'active') {
            session()->setFlashdata(['msg' => 'Anggota ini diblokir, tidak bisa melakukan peminjaman', 'error' => true]);
            return redirect()->to('admin/loans/new/members/search');
        }

        $requestedTotal = 0;
        $requestedBooks = [];

        foreach ($bookSlugs as $slug) {
            $duration = $this->request->getVar('duration-' . $slug);
            $quantity = (int) $this->request->getVar('quantity-' . $slug);

            $book = $this->bookModel
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->where('slug', $slug)->first();

            if (empty($duration) || empty($quantity) || empty($book)) {
                continue;
            }

            $stock = $this->getRemainingBookStocks($book);

            if ($quantity > $stock) {
                session()->setFlashdata([
                    'msg'   => "Stok buku \"{$book['title']}\" tidak cukup. Tersedia {$stock} eksemplar.",
                    'error' => true,
                ]);
                return redirect()->to('admin/loans/new/books/search?member-uid=' . $member['uid']);
            }

            $requestedTotal += $quantity;
            $requestedBooks[] = ['book' => $book, 'quantity' => $quantity, 'duration' => (int) $duration];
        }

        $borrowed = countMemberBorrowedBooks((int) $member['id']);
        $remaining = getMemberLoanQuota((int) $member['id']);

        if ($requestedTotal > $remaining) {
            session()->setFlashdata([
                'msg'   => "Anggota sudah meminjam {$borrowed} buku. Batas maksimal peminjaman adalah " . MAX_BOOKS_PER_MEMBER . ' buku.',
                'error' => true,
            ]);
            return redirect()->to('admin/loans/new/books/search?member-uid=' . $member['uid']);
        }

        $exemplarPlan = [];

        foreach ($requestedBooks as $requested) {
            $exemplars = getAvailableExemplars((int) $requested['book']['id'], $requested['quantity']);

            if (count($exemplars) < $requested['quantity']) {
                session()->setFlashdata([
                    'msg'   => "Label buku \"{$requested['book']['title']}\" belum lengkap. Tambah stok buku terlebih dahulu.",
                    'error' => true,
                ]);

                return redirect()->to('admin/loans/new/books/search?member-uid=' . $member['uid']);
            }

            $exemplarPlan[] = array_map(fn($exemplar) => (int) $exemplar['id'], $exemplars);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $newLoanIds = [];

        foreach ($requestedBooks as $index => $requested) {
            $book = $requested['book'];
            $duration = $requested['duration'];
            $quantity = $requested['quantity'];

            $loanUid = sha1($book['slug'] . $member['uid'] . time());

            $qrGenerator = new QRGenerator();

            $qrCodeLabel = truncateUtf8($member['first_name'] . ($member['last_name'] ? " {$member['last_name']}" : ''), 12) . '_' . truncateUtf8($book['title'], 12);

            $qrCode = $qrGenerator->generateQRCode(
                data: $loanUid,
                labelText: $qrCodeLabel,
                dir: LOANS_QR_CODE_PATH,
                filename: $qrCodeLabel
            );

            $newLoan = [
                'book_id' => $book['id'],
                'quantity' => $quantity,
                'member_id' => $member['id'],
                'uid' => $loanUid,
                'loan_date' => Time::now()->toDateTimeString(),
                'due_date' => Time::now()->addDays(intval($duration))->toDateTimeString(),
                'qr_code' => $qrCode,
            ];

            $this->loanModel->insert($newLoan);

            $loanId = (int) $this->loanModel->getInsertID();

            attachExemplarsToLoan($loanId, $exemplarPlan[$index]);

            array_push($newLoanIds, $loanId);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            session()->setFlashdata(['msg' => 'Peminjaman gagal disimpan', 'error' => true]);
            return redirect()->to('admin/loans/new/books/search?member-uid=' . $member['uid']);
        }

        $newLoans = array_map(function ($id) {
            return $this->loanModel->select('members.*, members.uid as member_uid, books.*, loans.*')
                ->join('members', 'loans.member_id = members.id', 'LEFT')
                ->join('books', 'loans.book_id = books.id', 'LEFT')
                ->where('loans.id', $id)->first();
        }, $newLoanIds);

        return view('loans/result', [
            'newLoans'  => $newLoans
        ]);
    }

    /**
     * Return the editable properties of a resource object
     *
     * @return mixed
     */
    // public function edit($uid = null)
    // {
    //! Not implemented
    // }

    /**
     * Add or update a model resource, from "posted" properties
     *
     * @return mixed
     */
    // public function update($uid = null)
    // {
    //! Not implemented
    // }

    /**
     * Delete the designated resource object from the model
     *
     * @return mixed
     */
    public function delete($uid = null)
    {
        $loan = $this->loanModel->where('uid', $uid)->first();

        if (empty($loan)) {
            throw new PageNotFoundException('Loan not found');
        };

        if (!$this->loanModel->delete($loan['id'])) {
            session()->setFlashdata(['msg' => 'Failed to delete loan', 'error' => true]);
            return redirect()->back();
        }

        deleteLoansQRCode($loan['qr_code']);

        session()->setFlashdata(['msg' => 'Loan deleted successfully']);
        return redirect()->to('admin/loans');
    }
}
