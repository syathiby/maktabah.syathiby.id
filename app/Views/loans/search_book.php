<?= $this->extend('layouts/admin_layout') ?>

<?= $this->section('head') ?>
<title>Peminjaman Baru</title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<a href="<?= base_url('admin/loans/new/members/search'); ?>" class="btn btn-outline-primary mb-3">
  <i class="ti ti-arrow-left"></i>
  Kembali
</a>
<div class="card">
  <div class="card-body">
    <div class="row">
      <div class="col-12 col-lg-6">
        <h5 class="card-title fw-semibold mb-4">Pilih Buku</h5>
        <div class="mb-4">
          <label for="search" class="form-label">Cari Judul, pengarang atau penerbit buku</label>
          <input type="text" class="form-control" id="search" name="search" placeholder="Cari buku">
          <div class="invalid-feedback">
          </div>
        </div>
        <button class="btn btn-primary" onclick="getBookData(document.querySelector('#search').value)">Cari</button>

        <hr class="my-4">

        <h5 class="card-title fw-semibold mb-2">Scan label buku</h5>
        <p class="text-muted fs-3">
          Pindai label buku, judulnya otomatis masuk ke daftar buku yang dipilih.
        </p>
        <div class="mb-3">
          <label for="labelCode" class="form-label">Kode label buku</label>
          <input type="text" class="form-control" id="labelCode" name="labelCode" placeholder="MBK-000001" autocomplete="off">
        </div>
        <button class="btn btn-outline-primary mb-3" onclick="scanBookCode(document.querySelector('#labelCode').value)">
          Tambahkan dari label
        </button>
        <div id="scanAlert"></div>
        <div id="reader" class="border border-2 border-primary my-3" style="max-width: 400px; min-height: 320px; border-radius: 10px; overflow: hidden;"></div>
        <button class="btn btn-primary mb-3" style="display: none;" id="resumeBtn" onclick="html5QrcodeScanner.resume(); this.style.display = 'none';">
          Scan ulang
        </button>
      </div>
      <div class="col-1 mb-3"></div>
      <div class="col-12 col-lg-5 d-flex flex-wrap">
        <h5 class="card-title fw-semibold mb-4">Data Anggota</h5>
        <div class="w-100 mb-4">
          <?php

          use CodeIgniter\I18n\Time;

          $tableData = [
            'Nama Lengkap'  => [$member['first_name'] . ' ' . $member['last_name']],
            'Email'         => $member['email'],
            'Nomor telepon' => $member['phone'],
            'Alamat'        => $member['address'],
            'Tanggal lahir' => empty($member['date_of_birth']) ? '-' : Time::parse($member['date_of_birth'], locale: 'id')->toLocalizedString('d MMMM Y'),
            'Jenis kelamin' => $member['gender'] == 'Male' ? 'Laki-laki' : 'Perempuan',
          ];
          ?>
          <table>
            <?php foreach ($tableData as $key => $value) : ?>
              <?php if (is_array($value)) : ?>
                <tr>
                  <td>
                    <h6 class="text-black-50"><b><?= $key; ?></b></h6>
                  </td>
                  <td style="width:15px" class="text-center">
                    <h6 class="text-black-50"><b>:</b></h6>
                  </td>
                  <td>
                    <h6 class="text-black-50"><b><?= $value[0]; ?></b></h6>
                  </td>
                </tr>
              <?php else : ?>
                <tr>
                  <td>
                    <h6 class="text-black-50"><?= $key; ?></h6>
                  </td>
                  <td class="text-center">
                    <h6 class="text-black-50">:</h6>
                  </td>
                  <td>
                    <h6 class="text-black-50"><?= $value; ?></h6>
                  </td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </table>
        </div>
      </div>
    </div>
    <div class="my-4">
      <h5 class="card-title fw-semibold mb-4">Buku dipilih</h5>
      <ul id="bookList" class="d-flex d-flex flex-wrap gap-2">
        <li id="none">--Silahkan cari dan pilih buku terlebih dahulu--</li>
      </ul>
      <form id="bookForm" action="<?= base_url('admin/loans/new'); ?>" method="post">
        <?= csrf_field(); ?>
        <input type="hidden" name="member_uid" value="<?= $member['uid']; ?>">
      </form>
    </div>
    <div class="row">
      <div class="col-12">
        <div id="bookResult">
          <p class="text-center mt-4">Data buku muncul disini</p>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url("assets/libs/html5-qrcode/html5-qrcode.min.js") ?>"></script>
<script>
  function escapeHtml(value) {
    return $('<div>').text(value == null ? '' : value).html();
  }

  function showScanAlert(message, isError) {
    document.querySelector('#scanAlert').innerHTML = '<div class="alert ' + (isError ? 'alert-danger' : 'alert-success') + ' py-2">' + escapeHtml(message) + '</div>';
  }

  function scanBookCode(code) {
    if (!code) {
      showScanAlert('Kode label masih kosong.', true);
      return;
    }

    jQuery.ajax({
      url: "<?= base_url('admin/loans/new/books/scan'); ?>",
      type: 'get',
      data: {
        'code': code
      },
      success: function(response) {
        if (response.status === 'ok') {
          selectBook({
            slug: response.slug,
            title: response.title,
            cover: response.cover,
            stock: response.stock
          });
          showScanAlert('Buku "' + response.title + '" ditambahkan ke daftar.', false);
          document.querySelector('#labelCode').value = '';
          return;
        }

        showScanAlert(response.message, true);
      },
      error: function(xhr, status, thrown) {
        showScanAlert('Gagal membaca label buku.', true);
      }
    });
  }

  function getBookData(param) {
    jQuery.ajax({
      url: "<?= base_url('admin/loans/new/books/search'); ?>",
      type: 'get',
      data: {
        'param': param,
        'memberUid': '<?= $member['uid']; ?>'
      },
      success: function(response, status, xhr) {
        $('#bookResult').html(response);

        $('html, body').animate({
          scrollTop: $("#bookResult").offset().top
        }, 500);
      },
      error: function(xhr, status, thrown) {
        console.log(thrown);
        $('#bookResult').html(thrown);
      }
    });
  }

  let bookSelection = new Map();

  const bookListElement = document.getElementById('bookList');
  const bookFormElement = document.getElementById('bookForm');

  function selectBook({
    slug,
    title,
    cover,
    stock
  }) {
    if (!bookSelection.has(slug) && bookListElement.querySelector(`#${slug}`) === null) {
      const book = {
        slug,
        title,
        cover,
        stock
      };

      bookSelection.set(slug, book);
      addBook(book);
    }
  }

  function unselectBook(slug) {
    bookSelection.delete(slug);
    removeBook(slug);
    document.getElementById(`book${slug}`).checked = false;
  }

  function addBook(book) {
    const safeTitle = $('<div>').text(book.title).html();
    const bookCard = `<li id="${book.slug}">
          <div class="card border border-2 border-primary overflow-hidden position-relative" style="height: 160px; max-width: 355px;">
            <div class="card-body">
              <div class="position-absolute top-50 start-0 translate-middle-y border border-black me-4"  style="background-image: url(<?= base_url(BOOK_COVER_URI); ?>${book.cover}); height: 160px; width: 120px; background-position: center; background-size: cover;">
              </div>
              <div class="d-flex align-items-start" style="margin-left: 100px;">
                <div>
                  <p style="overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; width: 150px;"><b>${safeTitle}</b></p>
                  <b>Sisa stock: ${book.stock}</b>
                </div>
                <div class="ps-2">
                  <button type="button" onclick="unselectBook('${book.slug}')" class="btn">
                    <i class="ti ti-x fs-8"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </li>`;

    if (bookSelection.size === 1) {
      bookListElement.querySelector('#none').remove();
      bookFormElement.innerHTML += `<button id="confirmBook" class="btn btn-primary" type="submit">Konfirmasi</button>`;
    }

    bookListElement.innerHTML += bookCard;
    bookFormElement.innerHTML += `<input type="hidden" name="slugs[]" value="${book.slug}" id="input-${book.slug}">`;
  }

  function removeBook(slug) {
    const bookElement = bookListElement.querySelector(`#${slug}`);
    const bookInputElement = bookFormElement.querySelector(`#input-${slug}`);

    if (bookElement !== null && bookInputElement !== null) {
      bookElement.parentNode.removeChild(bookElement);
      bookInputElement.parentNode.removeChild(bookInputElement);

      if (bookSelection.size <= 0) {
        bookListElement.innerHTML += `<li id="none">--Silahkan cari dan pilih buku terlebih dahulu--</li>`;
        bookFormElement.querySelector('#confirmBook').remove();
      }
    }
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
    false
  );

  function onScanSuccess(decodedText, decodedResult) {
    html5QrcodeScanner.pause(true);
    document.querySelector('#resumeBtn').style.display = 'block';
    scanBookCode(decodedText);
  }

  function onScanFailure(error) {
  }

  html5QrcodeScanner.render(onScanSuccess, onScanFailure);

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