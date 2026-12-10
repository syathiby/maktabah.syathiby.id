<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Kartu Anggota</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
  .member-card {
    width: 86mm;
    min-height: 54mm;
    border: 1px solid #adb0bb;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
  }

  .member-card .card-band {
    background: #3849b9;
    color: #ffffff;
    padding: 6px 10px;
  }

  .member-card .card-band .library-name {
    font-weight: 700;
    font-size: 14px;
  }

  .member-card .card-band .library-sub {
    font-size: 10px;
    opacity: 0.85;
  }

  .member-card .card-body-part {
    padding: 10px;
  }

  .member-card .field-label {
    font-size: 10px;
    color: #6c757d;
  }

  .member-card .field-value {
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 6px;
  }

  .member-card .qr {
    width: 22mm;
    height: 22mm;
    object-fit: contain;
  }

  .member-card .member-code {
    font-size: 9px;
    color: #6c757d;
    text-align: center;
    word-break: break-all;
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

<div class="row justify-content-center">
  <div class="col-12 col-md-auto">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
      <a href="<?= base_url('admin/members/' . $member['uid']); ?>" class="btn btn-outline-primary">
        <i class="ti ti-arrow-left"></i>
        Kembali
      </a>
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="ti ti-printer"></i>
        Cetak kartu
      </button>
    </div>

    <div class="member-card">
      <div class="card-band">
        <div class="library-name">Perpustakaan Maktabah Syathiby</div>
        <div class="library-sub">Ma'had Tahfizh al-Qur'an al-Imam as-Syathiby</div>
      </div>
      <div class="card-body-part">
        <div class="row">
          <div class="col-8">
            <div class="field-label">Nama</div>
            <div class="field-value"><?= esc(trim($member['first_name'] . ' ' . ($member['last_name'] ?? ''))); ?></div>
            <div class="field-label">NIS/NIM</div>
            <div class="field-value"><?= esc($member['nis_nim'] ?? '-'); ?></div>
            <div class="field-label">Kelas / Prodi</div>
            <div class="field-value"><?= esc($member['class_prodi'] ?? '-'); ?></div>
          </div>
          <div class="col-4 text-center">
            <img class="qr" src="<?= base_url(MEMBERS_QR_CODE_URI . $member['qr_code']); ?>" alt="QR anggota">
            <div class="member-code"><?= esc($member['uid']); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
