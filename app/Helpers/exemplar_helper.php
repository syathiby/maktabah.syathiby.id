<?php

use App\Models\BookExemplarModel;
use App\Models\LoanExemplarModel;
use App\Models\LoanModel;

/**
 * Generates a unique label code for a physical book copy.
 */
function generateExemplarCode(?int $sequence = null): string
{
    $model = new BookExemplarModel;

    $sequence ??= (int) $model->withDeleted()->countAllResults() + 1;

    do {
        $code = 'MBK-' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        $sequence++;
    } while ($model->withDeleted()->where('code', $code)->first() !== null);

    return $code;
}

/**
 * Lists exemplar ids of a book that are currently on loan.
 */
function getBorrowedExemplarIds(int $bookId): array
{
    $model = new BookExemplarModel;

    $rows = $model->select('loan_exemplars.exemplar_id')
        ->join('loan_exemplars', 'loan_exemplars.exemplar_id = book_exemplars.id', 'inner')
        ->join('loans', 'loans.id = loan_exemplars.loan_id', 'inner')
        ->where('book_exemplars.book_id', $bookId)
        ->where('loan_exemplars.returned_at', null)
        ->where('loans.return_date', null)
        ->where('loans.deleted_at', null)
        ->get()
        ->getResultArray();

    return array_map(fn($row) => (int) $row['exemplar_id'], $rows);
}

/**
 * Keeps the number of exemplars of a book in sync with its stock quantity.
 * Copies that are on loan are never removed.
 */
function syncBookExemplars(int $bookId, int $targetQuantity): void
{
    $model = new BookExemplarModel;

    $exemplars = $model->where('book_id', $bookId)->findAll();

    $borrowedIds = getBorrowedExemplarIds($bookId);

    $difference = count($exemplars) - $targetQuantity;

    if ($difference > 0) {
        $removable = array_values(array_filter(
            $exemplars,
            fn($exemplar) => ! in_array((int) $exemplar['id'], $borrowedIds, true)
        ));

        foreach (array_slice($removable, 0, $difference) as $exemplar) {
            $model->delete($exemplar['id']);
        }

        return;
    }

    $sequence = (int) $model->withDeleted()->countAllResults() + 1;

    for ($i = 0; $i < abs($difference); $i++) {
        $code = generateExemplarCode($sequence);
        $sequence = (int) substr($code, 4) + 1;

        $model->save([
            'book_id' => $bookId,
            'code'    => $code,
            'status'  => 'available',
        ]);
    }
}

/**
 * Lists exemplars of a book that can be lent, optionally limited in number.
 */
function getAvailableExemplars(int $bookId, int $limit = 0): array
{
    $model = new BookExemplarModel;

    $exemplars = $model->where('book_id', $bookId)->findAll();

    $borrowedIds = getBorrowedExemplarIds($bookId);

    $available = array_values(array_filter(
        $exemplars,
        fn($exemplar) => ! in_array((int) $exemplar['id'], $borrowedIds, true)
    ));

    if ($limit > 0) {
        $available = array_slice($available, 0, $limit);
    }

    return $available;
}

/**
 * Finds one exemplar by its label code, with its book data attached.
 */
function findExemplarByCode(string $code): ?array
{
    $code = trim($code);

    if ($code === '') {
        return null;
    }

    $model = new BookExemplarModel;

    $rows = $model->select('book_exemplars.*, books.title, books.author, books.publisher, books.isbn, books.year, books.slug as book_slug, books.rack_id, books.category_id, books.book_cover, racks.name as rack, racks.floor, categories.name as category')
        ->join('books', 'books.id = book_exemplars.book_id', 'inner')
        ->join('racks', 'racks.id = books.rack_id', 'left')
        ->join('categories', 'categories.id = books.category_id', 'left')
        ->where('book_exemplars.code', $code)
        ->where('book_exemplars.deleted_at', null)
        ->get()
        ->getResultArray();

    return $rows[0] ?? null;
}

/**
 * Counts exemplars of a book by state.
 */
function getBookExemplarSummary(int $bookId): array
{
    $model = new BookExemplarModel;

    $total = $model->where('book_id', $bookId)->countAllResults();

    $borrowed = count(getBorrowedExemplarIds($bookId));

    return [
        'total'     => $total,
        'borrowed'  => $borrowed,
        'available' => max($total - $borrowed, 0),
    ];
}

/**
 * Links exemplars to a loan and marks them as lent.
 */
function attachExemplarsToLoan(int $loanId, array $exemplarIds): void
{
    if ($exemplarIds === []) {
        return;
    }

    $model = new LoanExemplarModel;
    $exemplarModel = new BookExemplarModel;

    foreach ($exemplarIds as $exemplarId) {
        $exemplarId = (int) $exemplarId;

        $already = $model->where([
            'loan_id'     => $loanId,
            'exemplar_id' => $exemplarId,
        ])->first();

        if (! empty($already)) {
            continue;
        }

        $model->save([
            'loan_id'     => $loanId,
            'exemplar_id' => $exemplarId,
        ]);

        $exemplarModel->update($exemplarId, ['status' => 'borrowed']);
    }
}

/**
 * Releases the exemplars of a loan so the copies become available again.
 */
function releaseExemplarsFromLoan(int $loanId): void
{
    $model = new LoanExemplarModel;

    $rows = $model->select('id, exemplar_id')
        ->where('loan_id', $loanId)
        ->where('returned_at', null)
        ->get()
        ->getResultArray();

    if ($rows === []) {
        return;
    }

    $exemplarIds = array_map(fn($row) => (int) $row['exemplar_id'], $rows);

    foreach ($rows as $row) {
        $model->update($row['id'], ['returned_at' => date('Y-m-d H:i:s')]);
    }

    $exemplarModel = new BookExemplarModel;

    foreach ($exemplarIds as $exemplarId) {
        $exemplarModel->update($exemplarId, ['status' => 'available']);
    }
}

/**
 * Re-links the exemplars of a loan whose return was cancelled, so the copies
 * are treated as lent again.
 */
function reopenExemplarsFromLoan(int $loanId): void
{
    $model = new LoanExemplarModel;

    $rows = $model->select('id, exemplar_id')
        ->where('loan_id', $loanId)
        ->get()
        ->getResultArray();

    if ($rows === []) {
        return;
    }

    foreach ($rows as $row) {
        $model->update($row['id'], ['returned_at' => null]);
    }

    $exemplarModel = new BookExemplarModel;

    foreach ($rows as $row) {
        $exemplarModel->update((int) $row['exemplar_id'], ['status' => 'borrowed']);
    }
}

/**
 * Lists the loans that are still running for an exemplar.
 */
function getActiveLoansByExemplar(int $exemplarId): array
{
    $model = new LoanModel;

    return $model->select('loans.*, members.first_name, members.last_name, members.uid as member_uid')
        ->join('loan_exemplars', 'loan_exemplars.loan_id = loans.id', 'inner')
        ->join('members', 'members.id = loans.member_id', 'left')
        ->where('loan_exemplars.exemplar_id', $exemplarId)
        ->where('loan_exemplars.returned_at', null)
        ->where('loans.return_date', null)
        ->where('loans.deleted_at', null)
        ->get()
        ->getResultArray();
}
