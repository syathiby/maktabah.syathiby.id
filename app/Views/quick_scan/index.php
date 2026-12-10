<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Cek Cepat Buku</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<a href="<?= base_url('admin/dashboard'); ?>" class="btn btn-outline-primary mb-3">
  <i class="ti ti-arrow-left"></i>
  Kembali
</a>

<div class="card">
  <div class="card-body">
    <div class="row">
      <div class="col-12 col-md-6">
        <h5 class="card-title fw-semibold">Scan label buku</h5>
        <p class="text-muted fs-3">
          Arahkan kamera ke QR label pada buku. Judul, ketersediaan, lokasi rak, dan peminjamnya
          langsung tampil tanpa harus mencari di daftar.
        </p>
        <div id="reader" class="border border-2 border-primary my-4" style="max-width: 400px; min-height: 400px; border-radius: 10px; overflow: hidden;"></div>
        <button class="btn btn-primary mb-3" style="display: none;" id="resumeBtn">
          Scan ulang
        </button>
      </div>
      <div class="col-12 col-md-6">
        <h5 class="card-title fw-semibold mb-4">Atau ketik kode label</h5>
        <div class="mb-3">
          <label for="code" class="form-label">Kode label buku</label>
          <input type="text" class="form-control" id="code" name="code" placeholder="MBK-000001" autocomplete="off">
        </div>
        <button class="btn btn-primary" id="searchBtn">Cari buku</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="quickScanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Buku</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="quickScanResult"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url("assets/libs/html5-qrcode/html5-qrcode.min.js") ?>"></script>
<script>
  function showQuickScanResult(html) {
    document.querySelector('#quickScanResult').innerHTML = html;
    new bootstrap.Modal(document.querySelector('#quickScanModal')).show();
  }

  function lookupBook(code) {
    if (!code) {
      showQuickScanResult('<div class="alert alert-warning mb-0">Kode label masih kosong.</div>');
      return;
    }

    jQuery.ajax({
      url: "<?= base_url('admin/quick-scan/lookup'); ?>",
      type: 'get',
      data: {
        'code': code
      },
      success: function(response) {
        showQuickScanResult(response);
      },
      error: function(xhr, status, thrown) {
        showQuickScanResult('<div class="alert alert-danger mb-0">Gagal membaca kode label.</div>');
      }
    });
  }

  document.querySelector('#searchBtn').addEventListener('click', function() {
    lookupBook(document.querySelector('#code').value);
  });

  document.querySelector('#code').addEventListener('keydown', function(event) {
    if (event.key === 'Enter') {
      event.preventDefault();
      lookupBook(document.querySelector('#code').value);
    }
  });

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
    false
  );

  function onScanSuccess(decodedText, decodedResult) {
    html5QrcodeScanner.pause(true);
    document.querySelector('#resumeBtn').style.display = 'block';
    lookupBook(decodedText);
  }

  function onScanFailure(error) {
  }

  html5QrcodeScanner.render(onScanSuccess, onScanFailure);

  document.querySelector('#resumeBtn').addEventListener('click', function() {
    html5QrcodeScanner.resume();
    this.style.display = 'none';
  });

  setTimeout(() => {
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
