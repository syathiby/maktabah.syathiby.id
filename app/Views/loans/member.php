<?php if (empty($members)) : ?>
  <h5 class="card-title fw-semibold my-4 text-danger">Anggota tidak ditemukan</h5>
  <p class="text-danger"><?= $msg ?? ''; ?></p>
<?php else : ?>
  <h5 class="card-title fw-semibold my-4">Hasil pencarian anggota</h5>
  <div class="overflow-x-scroll">
    <table class="table table-hover table-striped">
      <thead class="table-light">
        <tr>
          <th scope="col">#</th>
          <th scope="col">Nama lengkap</th>
          <th scope="col">NIS/NIM</th>
          <th scope="col">Email</th>
          <th scope="col">Phone</th>
          <th scope="col">Kelas/Prodi</th>
          <th scope="col" class="text-center">Status</th>
          <th scope="col" class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody class="table-group-divider">
        <?php $i = 1 ?>
        <?php foreach ($members as $key => $member) : ?>
          <?php if (!$member['deleted_at']) : ?>
            <?php $isActive = ($member['status'] ?? 'active') === 'active'; ?>
            <tr>
              <th scope="row"><?= $i++; ?></th>
              <td>
                <b><?= $member['first_name'] . ' ' . $member['last_name']; ?></b>
              </td>
              <td><?= esc($member['nis_nim'] ?? '-'); ?></td>
              <td><?= $member['email']; ?></td>
              <td><?= $member['phone']; ?></td>
              <td><?= esc($member['class_prodi'] ?? '-'); ?></td>
              <td class="text-center">
                <?php if ($isActive) : ?>
                  <span class="badge bg-success rounded-3 fw-semibold text-black">Aktif</span>
                <?php else : ?>
                  <span class="badge bg-danger rounded-3 fw-semibold">Diblokir</span>
                <?php endif; ?>
              </td>
              <td style="width: 120px;" class="text-center">
                <?php if ($isActive) : ?>
                  <a href="<?= base_url("admin/loans/new/books/search?member-uid={$member['uid']}"); ?>" class="btn btn-primary mb-2">
                    <i class="ti ti-check"></i>
                    Pilih
                  </a>
                <?php else : ?>
                  <button class="btn btn-secondary mb-2" disabled title="Anggota diblokir">
                    Diblokir
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
