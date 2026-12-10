<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Bukti Pembayaran Denda</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php

use App\Models\FinesPerDayModel;
use CodeIgniter\I18n\Time;

$finePerDay = FinesPerDayModel::getAmount();
$quantity = (int) $return['quantity'];
$fineAmount = (int) $return['fine_amount'];
$amountPaid = (int) ($return['amount_paid'] ?? 0);
$remaining = max($fineAmount - $amountPaid, 0);
$isPaidOff = $remaining === 0;

$dueDate = Time::parse($return['due_date'], locale: 'id');
$returnDate = Time::parse($return['return_date'], locale: 'id');

$daysLate = 0;

$returnDateTime = new \DateTime((string) $return['return_date']);
$dueDateTime = new \DateTime((string) $return['due_date']);

$daysDiff = (int) $dueDateTime->diff($returnDateTime)->format('%r%a');

if ($daysDiff > 0) {
    $daysLate = $daysDiff;
}

$receiptNumber = 'BKD-' . str_pad((string) $return['fine_id'], 5, '0', STR_PAD_LEFT);
?>
<style>
  .receipt {
    max-width: 720px;
    margin: 0 auto;
  }

  .receipt-table {
    width: 100%;
    border-collapse: collapse;
  }

  .receipt-table td {
    padding: 6px 0;
    vertical-align: top;
    font-size: 14px;
  }

  .receipt-table td:first-child {
    width: 190px;
    color: #6c757d;
  }

  .receipt-table td:last-child {
    font-weight: 600;
  }

  .receipt-total {
    border-top: 2px solid #adb0bb;
  }

  @media print {
    .left-sidebar,
    .app-header,
    .align-self-end,
    .no-print {
      display: none !important;
    }

    .page-wrapper,
    .body-wrapper,
    .container-fluid,
    .w-100 {
      margin: 0 !important;
      padding: 0 !important;
      min-height: 0 !important;
      width: 100% !important;
    }

    .card {
      border: none !important;
      box-shadow: none !important;
    }

    .card-body {
      padding: 0 !important;
    }
  }
</style>

<div class="row">
  <div class="col-12">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 no-print">
      <a href="<?= base_url('admin/fines'); ?>" class="btn btn-outline-primary">
        <i class="ti ti-arrow-left"></i>
        Kembali
      </a>
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="ti ti-printer"></i>
        Cetak bukti
      </button>
    </div>

    <div class="card receipt">
      <div class="card-body">
        <div class="text-center mb-4">
          <h4 class="mb-1">Perpustakaan Maktabah Syathiby</h4>
          <p class="mb-1 text-muted fs-3">Ma'had Tahfizh al-Qur'an al-Imam as-Syathiby</p>
          <h5 class="fw-semibold mb-0">Bukti Pembayaran Denda</h5>
        </div>

        <div class="row mb-3">
          <div class="col-12 col-sm-6">
            <table class="receipt-table">
              <tr>
                <td>No. bukti</td>
                <td><?= $receiptNumber; ?></td>
              </tr>
              <tr>
                <td>Tanggal cetak</td>
                <td><?= Time::now(locale: 'id')->toLocalizedString('d MMMM Y HH:i'); ?></td>
              </tr>
              <tr>
                <td>Nama anggota</td>
                <td><?= esc(trim($return['first_name'] . ' ' . ($return['last_name'] ?? ''))); ?></td>
              </tr>
              <tr>
                <td>NIS/NIM</td>
                <td><?= esc($return['nis_nim'] ?? '-'); ?></td>
              </tr>
              <tr>
                <td>Kelas / Prodi</td>
                <td><?= esc($return['class_prodi'] ?? '-'); ?></td>
              </tr>
            </table>
          </div>
          <div class="col-12 col-sm-6">
            <table class="receipt-table">
              <tr>
                <td>Judul buku</td>
                <td><?= esc($return['title']); ?></td>
              </tr>
              <tr>
                <td>Jumlah</td>
                <td><?= $quantity; ?> eksemplar</td>
              </tr>
              <tr>
                <td>Tanggal pinjam</td>
                <td><?= Time::parse($return['loan_date'], locale: 'id')->toLocalizedString('d MMMM Y'); ?></td>
              </tr>
              <tr>
                <td>Tenggat pengembalian</td>
                <td><?= $dueDate->toLocalizedString('d MMMM Y'); ?></td>
              </tr>
              <tr>
                <td>Tanggal dikembalikan</td>
                <td><?= $returnDate->toLocalizedString('d MMMM Y'); ?></td>
              </tr>
            </table>
          </div>
        </div>

        <table class="receipt-table">
          <tr>
            <td>Terlambat</td>
            <td><?= $daysLate; ?> hari</td>
          </tr>
          <tr>
            <td>Denda per hari per buku</td>
            <td>Rp<?= $finePerDay; ?></td>
          </tr>
          <tr>
            <td>Total denda</td>
            <td>Rp<?= $fineAmount; ?></td>
          </tr>
          <tr>
            <td>Sudah dibayar</td>
            <td>Rp<?= $amountPaid; ?></td>
          </tr>
          <tr class="receipt-total">
            <td>Sisa denda</td>
            <td>Rp<?= $remaining; ?></td>
          </tr>
          <tr>
            <td>Status pembayaran</td>
            <td>
              <?php if ($isPaidOff) : ?>
                <span class="badge bg-success rounded-3 fw-semibold text-black">Lunas</span>
              <?php else : ?>
                <span class="badge bg-danger rounded-3 fw-semibold">Belum Lunas</span>
              <?php endif; ?>
            </td>
          </tr>
        </table>

        <div class="row mt-4">
          <div class="col-6">
            <p class="mb-0 text-muted fs-3">Penerima,</p>
            <p class="mb-0">&nbsp;</p>
            <p class="mb-0 fw-semibold">Petugas Perpustakaan</p>
          </div>
          <div class="col-6 text-end">
            <p class="mb-0 text-muted fs-3">Cileungsi, <?= Time::now(locale: 'id')->toLocalizedString('d MMMM Y'); ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
