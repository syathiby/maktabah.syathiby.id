<?php

namespace App\Controllers\Books;

use App\Libraries\QRGenerator;
use App\Models\BookModel;
use App\Models\BookExemplarModel;
use App\Models\BookStockModel;
use App\Models\CategoryModel;
use App\Models\LoanModel;
use App\Models\RackModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\RESTful\ResourceController;

class BooksController extends ResourceController
{
    protected BookModel $bookModel;
    protected CategoryModel $categoryModel;
    protected RackModel $rackModel;
    protected BookStockModel $bookStockModel;
    protected BookExemplarModel $bookExemplarModel;
    protected LoanModel $loanModel;

    public function __construct()
    {
        $this->bookModel = new BookModel;
        $this->categoryModel = new CategoryModel;
        $this->rackModel = new RackModel;
        $this->bookStockModel = new BookStockModel;
        $this->bookExemplarModel = new BookExemplarModel;
        $this->loanModel = new LoanModel;

        helper('upload');
        helper('exemplar');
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
            $books = $this->bookModel
                ->select('books.*, book_stock.quantity, categories.name as category, racks.name as rack, racks.floor')
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->join('categories', 'books.category_id = categories.id', 'LEFT')
                ->join('racks', 'books.rack_id = racks.id', 'LEFT')
                ->like('title', $keyword, insensitiveSearch: true)
                ->orLike('slug', $keyword, insensitiveSearch: true)
                ->orLike('author', $keyword, insensitiveSearch: true)
                ->orLike('publisher', $keyword, insensitiveSearch: true)
                ->paginate($itemPerPage, 'books');

            $books = array_filter($books, function ($book) {
                return $book['deleted_at'] == null;
            });
        } else {
            $books = $this->bookModel
                ->select('books.*, book_stock.quantity, categories.name as category, racks.name as rack, racks.floor')
                ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
                ->join('categories', 'books.category_id = categories.id', 'LEFT')
                ->join('racks', 'books.rack_id = racks.id', 'LEFT')
                ->paginate($itemPerPage, 'books');
        }

        $data = [
            'books'         => $books,
            'pager'         => $this->bookModel->pager,
            'currentPage'   => $this->request->getVar('page_books') ?? 1,
            'itemPerPage'   => $itemPerPage,
            'search'        => $this->request->getGet('search')
        ];

        return view('books/index', $data);
    }

    /**
     * Return the properties of a resource object
     *
     * @return mixed
     */
    public function show($slug = null)
    {
        $book = $this->bookModel
            ->select('books.*, book_stock.quantity, categories.name as category, racks.name as rack, racks.floor')
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->join('categories', 'books.category_id = categories.id', 'LEFT')
            ->join('racks', 'books.rack_id = racks.id', 'LEFT')
            ->where('slug', $slug)->first();

        if (empty($book)) {
            throw new PageNotFoundException('Book with slug \'' . $slug . '\' not found');
        }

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

        $bookStock = $book['quantity'] - $loanCount;

        $data = [
            'book'      => $book,
            'loanCount' => $loanCount ?? 0,
            'bookStock' => $bookStock
        ];

        return view('books/show', $data);
    }

    /**
     * Return a new resource object, with default properties
     *
     * @return mixed
     */
    public function new()
    {
        $categories = $this->categoryModel->findAll();
        $racks = $this->rackModel->findAll();

        $data = [
            'categories' => $categories,
            'racks'      => $racks,
            'validation' => \Config\Services::validation(),
        ];

        return view('books/create', $data);
    }

    /**
     * Create a new resource object, from "posted" parameters
     *
     * @return mixed
     */
    public function create()
    {
        if (!$this->validate([
            'cover'     => 'is_image[cover]|mime_in[cover,image/jpg,image/jpeg,image/gif,image/png,image/webp]|max_size[cover,5120]',
            'ebook'     => 'permit_empty|mime_in[ebook,application/pdf]|max_size[ebook,20480]',
            'title'     => 'required|string|max_length[127]',
            'author'    => 'required|alpha_numeric_punct|max_length[64]',
            'publisher' => 'required|string|max_length[64]',
            'isbn'      => 'required|numeric|min_length[10]|max_length[13]',
            'year'      => 'required|numeric|min_length[4]|max_length[4]|less_than_equal_to[2100]',
            'rack'      => 'required|numeric',
            'category'  => 'required|numeric',
            'stock'     => 'required|numeric|greater_than_equal_to[1]',
        ])) {
            $categories = $this->categoryModel->findAll();
            $racks = $this->rackModel->findAll();

            $data = [
                'categories' => $categories,
                'racks'      => $racks,
                'validation' => \Config\Services::validation(),
                'oldInput'   => $this->request->getVar(),
            ];

            return view('books/create', $data);
        }

        $coverImage = $this->request->getFile('cover');

        if ($coverImage->getError() != 4) {
            $coverImageFileName = uploadBookCover($coverImage);
        }

        $ebookFile = $this->request->getFile('ebook');
        $ebookFileName = null;
        $ebookOriginalName = null;

        if ($ebookFile !== null && $ebookFile->getError() != 4) {
            $ebookFileName = uploadBookEbook($ebookFile);
            $ebookOriginalName = $ebookFile->getClientName();

            if ($ebookFileName === null) {
                $categories = $this->categoryModel->findAll();
                $racks = $this->rackModel->findAll();

                $data = [
                    'categories' => $categories,
                    'racks'      => $racks,
                    'validation' => \Config\Services::validation(),
                    'oldInput'   => $this->request->getVar(),
                ];

                session()->setFlashdata(['msg' => 'Gagal menyimpan file e-book', 'error' => true]);
                return view('books/create', $data);
            }
        }

        $slug = url_title(toValidUtf8($this->request->getVar('title') . ' ' . rand(0, 1000)), '-', true);

        if (!$this->bookModel->save([
            'slug' => $slug,
            'title' => $this->request->getVar('title'),
            'author' => $this->request->getVar('author'),
            'publisher' => $this->request->getVar('publisher'),
            'isbn' => $this->request->getVar('isbn'),
            'year' => $this->request->getVar('year'),
            'rack_id' => $this->request->getVar('rack'),
            'category_id' => $this->request->getVar('category'),
            'book_cover' => $coverImageFileName ?? null,
            'ebook_file' => $ebookFileName,
            'ebook_original_name' => $ebookOriginalName,
        ]) || !$this->bookStockModel->save([
            'book_id' => $this->bookModel->getInsertID(),
            'quantity' => $this->request->getVar('stock')
        ])) {
            $categories = $this->categoryModel->findAll();
            $racks = $this->rackModel->findAll();

            $data = [
                'categories' => $categories,
                'racks'      => $racks,
                'validation' => \Config\Services::validation(),
                'oldInput'   => $this->request->getVar(),
            ];

            session()->setFlashdata(['msg' => 'Insert failed']);
            return view('books/create', $data);
        }

        syncBookExemplars((int) $this->bookModel->getInsertID(), (int) $this->request->getVar('stock'));

        session()->setFlashdata(['msg' => 'Insert new book successful']);
        return redirect()->to('admin/books');
    }

    /**
     * Return the editable properties of a resource object
     *
     * @return mixed
     */
    public function edit($slug = null)
    {
        $book = $this->bookModel
            ->select('books.*, book_stock.quantity')
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->where('slug', $slug)->first();

        if (empty($book)) {
            throw new PageNotFoundException('Book with slug \'' . $slug . '\' not found');
        }

        $categories = $this->categoryModel->findAll();
        $racks = $this->rackModel->findAll();

        $data = [
            'book'       => $book,
            'categories' => $categories,
            'racks'      => $racks,
            'validation' => \Config\Services::validation(),
        ];

        return view('books/edit', $data);
    }

    /**
     * Add or update a model resource, from "posted" properties
     *
     * @return mixed
     */
    public function update($slug = null)
    {
        $book = $this->bookModel->where('slug', $slug)->first();

        if (empty($book)) {
            throw new PageNotFoundException('Book with slug \'' . $slug . '\' not found');
        }

        if (!$this->validate([
            'cover'     => 'is_image[cover]|mime_in[cover,image/jpg,image/jpeg,image/gif,image/png,image/webp]|max_size[cover,5120]',
            'ebook'     => 'permit_empty|mime_in[ebook,application/pdf]|max_size[ebook,20480]',
            'title'     => 'required|string|max_length[127]',
            'author'    => 'required|alpha_numeric_punct|max_length[64]',
            'publisher' => 'required|string|max_length[64]',
            'isbn'      => 'required|numeric|min_length[10]|max_length[13]',
            'year'      => 'required|numeric|min_length[4]|max_length[4]|less_than_equal_to[2100]',
            'rack'      => 'required|numeric',
            'category'  => 'required|numeric',
            'stock'     => 'required|numeric|greater_than_equal_to[1]',
        ])) {
            $categories = $this->categoryModel->findAll();
            $racks = $this->rackModel->findAll();

            $data = [
                'book'       => $book,
                'categories' => $categories,
                'racks'      => $racks,
                'validation' => \Config\Services::validation(),
                'oldInput'   => $this->request->getVar(),
            ];

            return view('books/edit', $data);
        }

        $bookStock = $this->bookStockModel->where('book_id', $book['id'])->first();

        $coverImage = $this->request->getFile('cover');

        if ($coverImage->getError() == 4) {
            $coverImageFileName = $book['book_cover'];
        } else {
            $coverImageFileName = updateBookCover(
                newCoverImage: $coverImage,
                formerCoverImageFileName: $book['book_cover']
            );
        }

        $ebookFile = $this->request->getFile('ebook');
        $ebookFileName = $book['ebook_file'];
        $ebookOriginalName = $book['ebook_original_name'];

        if ($ebookFile !== null && $ebookFile->getError() != 4) {
            $uploadedEbook = uploadBookEbook($ebookFile);

            if ($uploadedEbook === null) {
                session()->setFlashdata(['msg' => 'Gagal menyimpan file e-book', 'error' => true]);
            } else {
                $ebookFileName = $uploadedEbook;
                $ebookOriginalName = $ebookFile->getClientName();
            }
        }

        $slug = $this->request->getVar('title') != $book['title']
            ? url_title(toValidUtf8($this->request->getVar('title') . ' ' . rand(0, 1000)), '-', true)
            : $book['slug'];

        if (!$this->bookModel->save([
            'id'  => $book['id'],
            'slug' => $slug,
            'title' => $this->request->getVar('title'),
            'author' => $this->request->getVar('author'),
            'publisher' => $this->request->getVar('publisher'),
            'isbn' => $this->request->getVar('isbn'),
            'year' => $this->request->getVar('year'),
            'rack_id' => $this->request->getVar('rack'),
            'category_id' => $this->request->getVar('category'),
            'book_cover' => $coverImageFileName ?? null,
            'ebook_file' => $ebookFileName,
            'ebook_original_name' => $ebookOriginalName,
        ]) || !$this->bookStockModel->save([
            'id' => $bookStock['id'],
            'book_id' => $book['id'],
            'quantity' => $this->request->getVar('stock')
        ])) {
            $categories = $this->categoryModel->findAll();
            $racks = $this->rackModel->findAll();

            $data = [
                'book'       => $book,
                'categories' => $categories,
                'racks'      => $racks,
                'validation' => \Config\Services::validation(),
                'oldInput'   => $this->request->getVar(),
            ];

            session()->setFlashdata(['msg' => 'Update failed']);
            return view('books/edit', $data);
        }

        if ($ebookFileName !== $book['ebook_file']) {
            deleteBookEbook($book['ebook_file']);
        }

        syncBookExemplars((int) $book['id'], (int) $this->request->getVar('stock'));

        session()->setFlashdata(['msg' => 'Update book successful']);
        return redirect()->to('admin/books');
    }

    /**
     * Delete the designated resource object from the model
     *
     * @return mixed
     */
    public function delete($slug = null)
    {
        $book = $this->bookModel->where('slug', $slug)->first();

        if (empty($book)) {
            throw new PageNotFoundException('Book with slug \'' . $slug . '\' not found');
        }

        $bookStock = $this->bookStockModel->where('book_id', $book['id'])->first();

        if (!$this->bookModel->delete($book['id']) || !$this->bookStockModel->delete($bookStock['id'])) {
            session()->setFlashdata(['msg' => 'Failed to delete book', 'error' => true]);
            return redirect()->back();
        }

        // delete former image file
        deleteBookCover($book['book_cover']);

        deleteBookEbook($book['ebook_file']);

        foreach ($this->bookExemplarModel->where('book_id', $book['id'])->findAll() as $exemplar) {
            $this->bookExemplarModel->delete($exemplar['id']);
        }

        session()->setFlashdata(['msg' => 'Book deleted successfully']);
        return redirect()->to('admin/books');
    }

    public function labels($slug = null)
    {
        $book = $this->bookModel
            ->select('books.*, book_stock.quantity')
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->where('books.slug', $slug)->first();

        if (empty($book)) {
            throw new PageNotFoundException('Book with slug \'' . $slug . '\' not found');
        }

        $exemplars = $this->bookExemplarModel->where('book_id', $book['id'])->findAll();

        if (empty($exemplars)) {
            session()->setFlashdata(['msg' => 'Buku ini belum memiliki eksemplar. Tambahkan stok terlebih dahulu.', 'error' => true]);
            return redirect()->to('admin/books');
        }

        return view('books/labels', [
            'book'      => $book,
            'exemplars' => $exemplars,
        ]);
    }

    public function labelQr($code = null)
    {
        $exemplar = findExemplarByCode((string) $code);

        if (empty($exemplar)) {
            throw new PageNotFoundException('Label not found');
        }

        $qrGenerator = new QRGenerator();

        $png = $qrGenerator->generateQRCodeString($exemplar['code'], $exemplar['code']);

        return $this->response->setHeader('Content-Type', 'image/png')->setBody($png);
    }
}
