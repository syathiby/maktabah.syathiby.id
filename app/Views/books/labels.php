<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Label Buku</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
  .label-sheet {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 12px;
  }

  .book-label {
    border: 1px dashed #adb0bb;
    border-radius: 8px;
    padding: 10px;
    text-align: center;
    break-inside: avoid;
  }

  .book-label img {
    width: 130px;
    height: 130px;
    object-fit: contain;
  }

  .label-code {
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-top: 6px;
  }

  .label-title {
    font-size: 12px;
    color: #6c757d;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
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

<div class="card">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 no-print">
      <div>
        <a href="<?= base_url('admin/books/' . $book['slug']); ?>" class="btn btn-outline-primary">
          <i class="ti ti-arrow-left"></i>
          Kembali
        </a>
        <h5 class="card-title fw-semibold mt-3 mb-1">Label buku: <?= esc($book['title']); ?></h5>
        <p class="mb-0 text-muted fs-3">
          <?= count($exemplars); ?> label untuk ditempel pada buku. Cetak lalu potong mengikuti garis.
        </p>
      </div>
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="ti ti-printer"></i>
        Cetak label
      </button>
    </div>

    <div class="label-sheet">
      <?php foreach ($exemplars as $exemplar) : ?>
        <div class="book-label">
          <img src="<?= base_url('admin/book-labels/qr/' . $exemplar['code']); ?>" alt="<?= esc($exemplar['code']); ?>">
          <div class="label-code"><?= esc($exemplar['code']); ?></div>
          <div class="label-title"><?= esc($book['title']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
