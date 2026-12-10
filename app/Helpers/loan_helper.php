<?php

use App\Models\LoanModel;

/**
 * Counts the books a member currently holds on loan.
 */
function countMemberBorrowedBooks(int $memberId): int
{
    $loanModel = new LoanModel;

    $loans = $loanModel
        ->where('member_id', $memberId)
        ->where('return_date', null)
        ->findAll();

    return array_reduce(
        array_map(function ($loan) {
            return (int) $loan['quantity'];
        }, $loans),
        function ($carry, $item) {
            return ($carry + $item);
        },
        0
    );
}

/**
 * Remaining quota of a member, based on MAX_BOOKS_PER_MEMBER.
 */
function getMemberLoanQuota(int $memberId): int
{
    return max(MAX_BOOKS_PER_MEMBER - countMemberBorrowedBooks($memberId), 0);
}
