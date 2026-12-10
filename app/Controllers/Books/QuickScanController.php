<?php

namespace App\Controllers\Books;

use App\Controllers\BaseController;

class QuickScanController extends BaseController
{
    public function __construct()
    {
        helper('exemplar');
    }

    public function index()
    {
        return view('quick_scan/index');
    }

    public function lookup()
    {
        $code = trim((string) $this->request->getVar('code'));

        $exemplar = findExemplarByCode($code);

        if (empty($exemplar)) {
            return view('quick_scan/result', [
                'msg' => 'Kode label tidak ditemukan. Pastikan label buku yang dipindai benar.',
            ]);
        }

        $bookId = (int) $exemplar['book_id'];

        return view('quick_scan/result', [
            'exemplar'    => $exemplar,
            'summary'     => getBookExemplarSummary($bookId),
            'activeLoans' => getActiveLoansByExemplar((int) $exemplar['id']),
        ]);
    }
}
