<?php if (! empty($msg)) : ?>
  <div class="alert alert-warning mb-0"><?= $msg; ?></div>
<?php else : ?>
  <?php
  $isBorrowed = ! empty($activeLoans);
  $rackLabel = $exemplar['rack']
      ? 'Rak ' . $exemplar['rack'] . (! empty($exemplar['floor']) ? ' (' . $exemplar['floor'] . ')' : '')
      : '-';
  ?>
  <div class="text-center mb-3">
    <span class="badge rounded-3 fs-6 px-3 py-2 bg-<?= $isBorrowed ? 'danger' : 'success'; ?>">
      <?= $isBorrowed ? 'Sedang Dipinjam' : 'Tersedia'; ?>
    </span>
  </div>
  <h4 class="mb-1"><?= esc($exemplar['title']); ?></h4>
  <p class="text-muted mb-4"><?= esc($exemplar['author']); ?></p>
  <div class="row g-3">
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Kode label</div>
      <div class="fw-semibold"><?= esc($exemplar['code']); ?></div>
    </div>
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Lokasi rak</div>
      <div class="fw-semibold"><?= esc($rackLabel); ?></div>
    </div>
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Kategori</div>
      <div class="fw-semibold"><?= ! empty($exemplar['category']) ? esc($exemplar['category']) : '-'; ?></div>
    </div>
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Penerbit</div>
      <div class="fw-semibold"><?= esc($exemplar['publisher']); ?></div>
    </div>
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Tahun terbit</div>
      <div class="fw-semibold"><?= esc($exemplar['year']); ?></div>
    </div>
    <div class="col-6 col-sm-4">
      <div class="text-muted fs-3">Eksemplar tersedia</div>
      <div class="fw-semibold"><?= $summary['available']; ?> dari <?= $summary['total']; ?></div>
    </div>
  </div>
  <?php if ($isBorrowed) : ?>
    <hr>
    <h6 class="fw-semibold">Peminjam saat ini</h6>
    <ul class="list-group list-group-flush">
      <?php foreach ($activeLoans as $loan) : ?>
        <li class="list-group-item px-0">
          <a href="<?= base_url('admin/loans/' . $loan['uid']); ?>" class="fw-semibold text-dark">
            <?= esc(trim($loan['first_name'] . ' ' . (! empty($loan['last_name']) ? $loan['last_name'] : ''))); ?>
          </a>
          <span class="text-muted fs-3 d-block">
            Jatuh tempo <?= \CodeIgniter\I18n\Time::parse($loan['due_date'], locale: 'id')->toLocalizedString('d MMMM Y'); ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
<?php endif; ?>
