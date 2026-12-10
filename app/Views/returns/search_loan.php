<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Pengembalian Baru</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<a href="<?= base_url('admin/returns'); ?>" class="btn btn-outline-primary mb-3">
  <i class="ti ti-arrow-left"></i>
  Kembali
</a>

<?php if (session()->getFlashdata('msg')) : ?>
  <div class="pb-2">
    <div class="alert <?= (session()->getFlashdata('error') ?? false) ? 'alert-danger' : 'alert-success'; ?> alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('msg') ?>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-body">
    <div class="row">
      <div class="col-12 col-md-6">
        <h5 class="card-title fw-semibold">Scan label buku / QR peminjaman</h5>
        <p class="text-muted fs-3">
          Pindai label buku yang dikembalikan, transaksi aktifnya ditemukan otomatis dan dendanya
          dihitung sebelum disimpan.
        </p>
        <div>
          <div id="reader" class="border border-2 border-primary my-4" style="max-width: 400px; min-height: 400px; border-radius: 10px; overflow: hidden;"></div>
          <button class="btn btn-primary mb-3" style="display: none;" id="resumeBtn" onclick="html5QrcodeScanner.resume(); this.style.display = 'none';">
            Scan ulang
          </button>
        </div>
      </div>
      <div class="col-12 col-md-6">
        <h5 class="card-title fw-semibold mb-4">Atau cari anggota / buku</h5>
        <div class="mb-3">
          <label for="search" class="form-label">Cari UID, nama, email, judul buku</label>
          <input type="text" class="form-control" id="search" name="search" placeholder="'Ahmad', 'ahmad@email.com', 'Tafsir'">
          <div class="invalid-feedback">
          </div>
        </div>
        <button class="btn btn-primary" onclick="getLoan(document.querySelector('#search').value)">Cari</button>

        <hr class="my-4">

        <h5 class="card-title fw-semibold mb-4">Atau ketik kode label buku</h5>
        <div class="mb-3">
          <label for="labelCode" class="form-label">Kode label buku</label>
          <input type="text" class="form-control" id="labelCode" name="labelCode" placeholder="MBK-000001" autocomplete="off">
        </div>
        <button class="btn btn-outline-primary" onclick="scanCode(document.querySelector('#labelCode').value)">
          Proses label buku
        </button>
      </div>
    </div>
    <div class="row">
      <div class="col-12">
        <div id="loanResult">
          <p class="text-center mt-4">Data peminjaman muncul disini</p>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url("assets/libs/html5-qrcode/html5-qrcode.min.js") ?>"></script>
<script>
  let csrfToken = '<?= csrf_hash(); ?>';

  function getLoan(param) {
    // console.log(param);

    jQuery.ajax({
      url: "<?= base_url('admin/returns/new/search'); ?>",
      type: 'get',
      data: {
        'param': param
      },
      success: function(response, status, xhr) {
        $('#loanResult').html(response);

        $('html, body').animate({
          scrollTop: $("#loanResult").offset().top
        }, 500);
      },
      error: function(xhr, status, thrown) {
        console.log(thrown);
        $('#loanResult').html(thrown);
      }
    });
  }

  function escapeHtml(value) {
    return $('<div>').text(value == null ? '' : value).html();
  }

  function showLoanAlert(message, isError) {
    $('#loanResult').html('<div class="alert ' + (isError ? 'alert-danger' : 'alert-success') + ' mt-4">' + escapeHtml(message) + '</div>');
  }

  function scanCode(code) {
    jQuery.ajax({
      url: "<?= base_url('admin/returns/new/scan'); ?>",
      type: 'get',
      data: {
        'code': code
      },
      success: function(response) {
        if (response.status === 'ok') {
          showReturnConfirm(response);
          return;
        }

        if (response.message.indexOf('Label buku tidak ditemukan') === 0) {
          getLoan(code);
          return;
        }

        showLoanAlert(response.message, true);
      },
      error: function(xhr, status, thrown) {
        showLoanAlert('Gagal membaca kode.', true);
      }
    });
  }

  function showReturnConfirm(data) {
    const fineText = data.is_late
      ? 'Terlambat ' + data.days_late + ' hari x ' + data.quantity + ' buku x Rp' + data.fine_per_day + ' = Rp' + data.fine_amount
      : 'Tepat waktu, tidak ada denda.';

    $('#loanResult').html(
      '<div class="card mt-4">' +
        '<div class="card-body">' +
          '<h5 class="card-title fw-semibold mb-3">Konfirmasi Pengembalian</h5>' +
          '<div class="row">' +
            '<div class="col-12 col-sm-6 mb-2"><span class="text-muted fs-3">Anggota</span><div class="fw-semibold">' + escapeHtml(data.member_name) + '</div></div>' +
            '<div class="col-12 col-sm-6 mb-2"><span class="text-muted fs-3">Judul buku</span><div class="fw-semibold">' + escapeHtml(data.book_title) + '</div></div>' +
            '<div class="col-12 col-sm-6 mb-2"><span class="text-muted fs-3">Jumlah</span><div class="fw-semibold">' + data.quantity + '</div></div>' +
            '<div class="col-12 col-sm-6 mb-2"><span class="text-muted fs-3">Tenggat</span><div class="fw-semibold">' + data.due_date + '</div></div>' +
          '</div>' +
          '<div class="alert ' + (data.is_late ? 'alert-danger' : 'alert-success') + ' mt-3 mb-3">' + fineText + '</div>' +
          '<button type="button" class="btn btn-primary" id="confirmReturn" data-uid="' + data.uid + '">Selesaikan Pengembalian</button>' +
        '</div>' +
      '</div>'
    );

    document.querySelector('#confirmReturn').addEventListener('click', function() {
      completeReturn(this.dataset.uid, this);
    });
  }

  function completeReturn(uid, button) {
    button.disabled = true;

    jQuery.ajax({
      url: "<?= base_url('admin/returns'); ?>",
      type: 'post',
      data: {
        'loan_uid': uid,
        'date': new Date().toISOString().slice(0, 19).replace('T', ' ')
      },
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken
      },
      success: function(response) {
        if (response.csrf_token) {
          csrfToken = response.csrf_token;
        }

        if (response.status === 'ok') {
          showLoanAlert('Pengembalian selesai. Denda tercatat: Rp' + response.fine_amount, false);
          return;
        }

        button.disabled = false;
        showLoanAlert(response.message, true);
      },
      error: function(xhr, status, thrown) {
        button.disabled = false;
        showLoanAlert('Gagal menyimpan pengembalian.', true);
      }
    });
  }

  const html5QrcodeScanner = new Html5QrcodeScanner(
    "reader", {
      formatsToSupport: [
        Html5QrcodeSupportedFormats.QR_CODE,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.EAN_13
      ]
    }, {
      fps: 30,
      qrbox: {
        width: 250,
        height: 250
      }
    },
    /* verbose= */
    false
  );

  function onScanSuccess(decodedText, decodedResult) {
    // handle the scanned code as you like, for example:
    console.log(`Code matched = ${decodedText}`, decodedResult);

    html5QrcodeScanner.pause(true);

    // show resume button
    document.querySelector('#resumeBtn').style.display = 'block';

    scanCode(decodedText);
  }

  function onScanFailure(error) {
    // handle scan failure, usually better to ignore and keep scanning.
    // for example:
    // console.warn(`Code scan error = ${error}`);
  }

  html5QrcodeScanner.render(onScanSuccess, onScanFailure);

  setTimeout(() => {
    // Tombol scanner tidak selalu ada, mis. kamera tidak tersedia di perangkat.
    const scannerButtons = [
      document.querySelector('#html5-qrcode-button-camera-start'),
      document.querySelector('#html5-qrcode-button-camera-stop'),
      document.querySelector('#html5-qrcode-button-file-selection'),
    ];

    scannerButtons.forEach((button) => {
      if (button) {
        button.classList.add('btn', 'btn-primary', 'mb-2');
      }
    });
  }, 3000);
</script>
<?= $this->endSection() ?>
