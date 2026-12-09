<?php

namespace App\Controllers\Dashboard;

use App\Models\BookModel;
use App\Models\BookStockModel;
use App\Models\CategoryModel;
use App\Models\FineModel;
use App\Models\LoanModel;
use App\Models\MemberModel;
use App\Models\RackModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\RESTful\ResourceController;

class DashboardController extends ResourceController
{
    protected BookModel $bookModel;
    protected BookStockModel $bookStockModel;
    protected RackModel $rackModel;
    protected CategoryModel $categoryModel;
    protected MemberModel $memberModel;
    protected LoanModel $loanModel;
    protected FineModel $fineModel;

    public function __construct()
    {
        $this->bookModel = new BookModel;
        $this->bookStockModel = new BookStockModel;
        $this->rackModel = new RackModel;
        $this->categoryModel = new CategoryModel;
        $this->memberModel = new MemberModel;
        $this->loanModel = new LoanModel;
        $this->fineModel = new FineModel;
    }

    public function index()
    {
        return redirect('admin/dashboard');
    }

    public function dashboard()
    {
        $data = array_merge(
            $this->getDataSummaries(),
            $this->getReports(),
            $this->getWeeklyOverview(),
            $this->getMonthlyFines(),
            $this->getTotalArrears(),
            $this->getKpiSummary(),
            $this->getMonthlyCirculation(),
            $this->getDueAlerts(),
            $this->getTopBooks(),
        );

        return view('dashboard/index', $data);
    }

    protected function getKpiSummary(): array
    {
        $now = Time::now(locale: 'id');

        $todayMidnight = $now->today()->toDateTimeString();
        $tomorrowMidnight = $now->tomorrow()->toDateTimeString();

        $totalStock = 0;

        foreach ($this->bookStockModel->findAll() as $stock) {
            $totalStock += (int) $stock['quantity'];
        }

        $borrowed = 0;

        foreach ($this->loanModel->where('return_date', null)->findAll() as $loan) {
            $borrowed += (int) $loan['quantity'];
        }

        $loansToday = $this->loanModel
            ->where("created_at BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->countAllResults();

        $returnsToday = $this->loanModel
            ->where("return_date BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->countAllResults();

        return [
            'totalTitles'       => $this->bookModel->countAllResults(),
            'totalStock'        => $totalStock,
            'borrowedStock'     => $borrowed,
            'availableStock'    => max($totalStock - $borrowed, 0),
            'activeMembers'     => $this->memberModel->where('status', 'active')->countAllResults(),
            'totalMembers'      => $this->memberModel->countAllResults(),
            'loansToday'        => $loansToday,
            'returnsToday'      => $returnsToday,
            'transactionsToday' => $loansToday + $returnsToday,
        ];
    }

    protected function getMonthlyCirculation(int $months = 6): array
    {
        $now = Time::now(locale: 'id');

        $start = $now->today()->subMonths($months - 1)->setDay(1)->toDateTimeString();

        $labels = [];
        $loanCounts = [];
        $returnCounts = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $period = $now->today()->subMonths($i);
            $key = $period->format('Y-m');

            $labels[] = $period->toLocalizedString('MMM Y');
            $loanCounts[$key] = 0;
            $returnCounts[$key] = 0;
        }

        foreach ($this->loanModel->where("loan_date >= '{$start}'")->findAll() as $loan) {
            $key = substr((string) $loan['loan_date'], 0, 7);

            if (isset($loanCounts[$key])) {
                $loanCounts[$key]++;
            }
        }

        foreach ($this->loanModel->where("return_date >= '{$start}'")->findAll() as $loan) {
            $key = substr((string) $loan['return_date'], 0, 7);

            if (isset($returnCounts[$key])) {
                $returnCounts[$key]++;
            }
        }

        return [
            'circulationLabels'   => $labels,
            'circulationLoans'    => array_values($loanCounts),
            'circulationReturns'  => array_values($returnCounts),
        ];
    }

    protected function getDueAlerts(int $withinDays = 3, int $limit = 10): array
    {
        $loans = $this->loanModel
            ->select('loans.*, members.first_name, members.last_name, members.uid as member_uid, books.title, books.slug, racks.name as rack')
            ->join('members', 'members.id = loans.member_id', 'left')
            ->join('books', 'books.id = loans.book_id', 'left')
            ->join('racks', 'racks.id = books.rack_id', 'left')
            ->where('loans.return_date', null)
            ->where('loans.deleted_at', null)
            ->orderBy('loans.due_date', 'ASC')
            ->findAll();

        $today = new \DateTime(date('Y-m-d'));
        $alerts = [];

        foreach ($loans as $loan) {
            $dueDate = new \DateTime((string) $loan['due_date']);
            $days = (int) $today->diff($dueDate)->format('%r%a');

            if ($days > $withinDays) {
                continue;
            }

            if ($days < 0) {
                $status = 'Terlambat';
                $label = 'Terlambat ' . abs($days) . ' hari';
            } elseif ($days === 0) {
                $status = 'Jatuh tempo';
                $label = 'Jatuh tempo hari ini';
            } else {
                $status = 'Mendekati';
                $label = 'Mendekati ' . $days . ' hari';
            }

            $loan['days_left'] = $days;
            $loan['due_status'] = $status;
            $loan['due_label'] = $label;

            $alerts[] = $loan;
        }

        return [
            'dueAlerts' => $alerts,
            'overdueCount' => count(array_filter($alerts, fn($alert) => $alert['days_left'] < 0)),
            'dueAlertsTotal' => count($alerts),
        ];
    }

    protected function getTopBooks(int $limit = 5): array
    {
        $rows = $this->loanModel
            ->select('book_id, COUNT(*) as loan_count, SUM(quantity) as borrowed_copies')
            ->where('deleted_at', null)
            ->groupBy('book_id')
            ->orderBy('loan_count', 'DESC')
            ->findAll();

        $bookIds = array_map(fn($row) => (int) $row['book_id'], $rows);

        if ($bookIds === []) {
            return ['topBooks' => []];
        }

        $books = $this->bookModel
            ->select('books.id, books.title, books.author, books.slug, racks.name as rack')
            ->join('racks', 'racks.id = books.rack_id', 'left')
            ->whereIn('books.id', $bookIds)
            ->findAll();

        $titles = [];

        foreach ($books as $book) {
            $titles[(int) $book['id']] = $book;
        }

        $topBooks = [];

        foreach ($rows as $row) {
            $bookId = (int) $row['book_id'];

            if (! isset($titles[$bookId])) {
                continue;
            }

            $topBooks[] = array_merge($titles[$bookId], [
                'loan_count'       => (int) $row['loan_count'],
                'borrowed_copies'  => (int) $row['borrowed_copies'],
            ]);
        }

        return [
            'topBooks' => array_slice($topBooks, 0, $limit),
        ];
    }

    protected function getDataSummaries(): array
    {
        $books = $this->bookModel
            ->join('book_stock', 'books.id = book_stock.book_id', 'LEFT')
            ->findAll();

        $totalBookStocks = array_reduce(
            array_map(function ($book) {
                return $book['quantity'];
            }, $books),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );

        return [
            'books'                 => $books,
            'totalBookStock'        => $totalBookStocks,
            'racks'                 => $this->rackModel->findAll(),
            'categories'            => $this->categoryModel->findAll(),
            'members'               => $this->memberModel->findAll(),
            'loans'                 => $this->loanModel->findAll(),
        ];
    }

    protected function getReports(): array
    {
        $now = Time::now(locale: 'id');

        $todayMidnight = $now->today()->toDateTimeString();
        $tomorrowMidnight = $now->tomorrow()->toDateTimeString();

        $newMembersToday = $this->memberModel
            ->where("created_at BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->findAll();

        $newLoansToday = $this->loanModel
            ->where("created_at BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->findAll();

        $newBookReturnsToday = $this->loanModel
            ->where("return_date BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->findAll();

        $returnDueToday = $this->loanModel
            ->where("due_date BETWEEN '{$todayMidnight}' AND '{$tomorrowMidnight}'")
            ->findAll();

        return [
            'newMembersToday'       => $newMembersToday,
            'newLoansToday'         => $newLoansToday,
            'newBookReturnsToday'   => $newBookReturnsToday,
            'returnDueToday'        => $returnDueToday,
        ];
    }

    protected function getWeeklyOverview(): array
    {
        $now = Time::now(locale: 'id');
        $lastWeekDateStringRange = [];

        $newMembersOverview = [];
        $loansOverview = [];
        $returnsOverview = [];

        for ($i = 6; $i >= 0; $i--) {
            $t = $now->today()->subDays($i);

            $todayDateTimeString = $now->today()->subDays($i)->toDateTimeString();
            $tomorrowDateTimeString = $now->tomorrow()->subDays($i)->toDateTimeString();

            array_push($lastWeekDateStringRange, "{$t->getDay()}/" . ($t->getMonth() <= 9 ? '0' : '') . $t->getMonth());

            array_push(
                $newMembersOverview,
                count(
                    $this->memberModel
                        ->where("created_at BETWEEN '{$todayDateTimeString}' AND '{$tomorrowDateTimeString}'")
                        ->findAll()
                )
            );
            array_push(
                $loansOverview,
                count(
                    $this->loanModel
                        ->where("created_at BETWEEN '{$todayDateTimeString}' AND '{$tomorrowDateTimeString}'")
                        ->findAll()
                )
            );
            array_push(
                $returnsOverview,
                count(
                    $this->loanModel
                        ->where("return_date BETWEEN '{$todayDateTimeString}' AND '{$tomorrowDateTimeString}'")
                        ->findAll()
                )
            );
        }

        return [
            'dateNow'                   => $now,
            'lastWeekDateStringRange'   => $lastWeekDateStringRange,
            'newMembersOverview'        => $newMembersOverview,
            'loansOverview'             => $loansOverview,
            'returnsOverview'           => $returnsOverview,
        ];
    }

    protected function getMonthlyFines(): array
    {
        $now = Time::now(locale: 'id');

        $firstDayLastMonth = $now->today()->subMonths(1)->setDay(1)->toDateTimeString();
        $lastDayLastMonth = $now->today()->setDay(1)->subSeconds(1)->toDateTimeString();
        $firstDayThisMonth = $now->today()->setDay(1)->toDateTimeString();
        $now;

        $finesDataLastMonth = $this->fineModel
            ->where("created_at BETWEEN '{$firstDayLastMonth}' AND '{$lastDayLastMonth}'")
            ->findAll();
        $finesDataThisMonth = $this->fineModel
            ->where("created_at BETWEEN '{$firstDayThisMonth}' AND '{$now->toDateTimeString()}'")
            ->findAll();

        $fineIncomeLastMonth['value'] = array_reduce(
            array_map(function ($fine) {
                return $fine['amount_paid'] ?? 0;
            }, $finesDataLastMonth),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );
        $fineIncomeLastMonth['month'] = $now->subMonths(1)->toLocalizedString('MMMM Y');

        $fineIncomeThisMonth['value'] = array_reduce(
            array_map(function ($fine) {
                return $fine['amount_paid'] ?? 0;
            }, $finesDataThisMonth),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );
        $fineIncomeThisMonth['month'] = $now->toLocalizedString('MMMM Y');

        return [
            'fineIncomeLastMonth' => $fineIncomeLastMonth,
            'fineIncomeThisMonth' => $fineIncomeThisMonth
        ];
    }

    protected function getTotalArrears(): array
    {
        $fines = $this->fineModel->findAll();

        $totalFines = array_reduce(
            array_map(function ($fine) {
                return $fine['fine_amount'];
            }, $fines),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );

        $totalFinesPaid = array_reduce(
            array_map(function ($fine) {
                if (($fine['amount_paid'] ?? 0) > $fine['fine_amount']) {
                    return $fine['fine_amount'];
                }
                return $fine['amount_paid'];
            }, $fines),
            function ($carry, $item) {
                return ($carry + $item);
            },
            0
        );

        $fines = $this->fineModel->limit(100)->orderBy('created_at')->findAll();

        $carry = 0;
        $arrears = [];

        foreach ($fines as $fine) {
            $arrear = $carry;

            if (($fine['amount_paid'] ?? 0) <= $fine['fine_amount']) {
                $arrear = $carry + ($fine['fine_amount'] - $fine['amount_paid']);
            }

            array_push($arrears, [
                'arrear' => $arrear,
                'date' => Time::parse($fine['created_at'], locale: 'id')->toLocalizedString('d MMMM Y')
            ]);
            $carry = $arrear;
        }

        $totalArrears = $totalFines - $totalFinesPaid;

        $oldestFineDate = Time::parse($this->fineModel->selectMin('created_at')->first()['created_at'] ?? 'now', locale: 'id');

        return [
            'arrears' => $arrears,
            'totalArrears' => $totalArrears,
            'oldestFineDate' => $oldestFineDate,
        ];
    }
}
