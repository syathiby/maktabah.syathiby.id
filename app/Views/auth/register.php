<?= $this->extend('layouts/home_layout') ?>

<?= $this->section('head') ?>
<title><?= lang('Auth.register') ?></title>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container d-flex justify-content-center p-5">
  <div class="card col-12 col-md-5 shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-5"><?= lang('Auth.register') ?></h5>

      <?php if (session('error') !== null) : ?>
        <div class="alert alert-danger" role="alert"><?= session('error') ?></div>
      <?php elseif (session('errors') !== null) : ?>
        <div class="alert alert-danger" role="alert">
          <?php if (is_array(session('errors'))) : ?>
            <?php foreach (session('errors') as $error) : ?>
              <?= $error ?>
              <br>
            <?php endforeach ?>
          <?php else : ?>
            <?= session('errors') ?>
          <?php endif ?>
        </div>
      <?php endif ?>

      <form action="<?= base_url('admin/users') ?>" method="post">
        <?= csrf_field() ?>

        <!-- Email -->
        <div class="mb-2">
          <input type="email" class="form-control" name="email" inputmode="email" autocomplete="email" placeholder="<?= lang('Auth.email') ?>" value="<?= old('email') ?>" required />
        </div>

        <!-- Username -->
        <div class="mb-4">
          <input type="text" class="form-control" name="username" inputmode="text" autocomplete="username" placeholder="<?= lang('Auth.username') ?>" value="<?= old('username') ?>" required />
        </div>

        <!-- Password -->
        <div class="mb-2">
          <input type="password" class="form-control" name="password" inputmode="text" autocomplete="new-password" placeholder="<?= lang('Auth.password') ?>" required />
        </div>

        <!-- Password (Again) -->
        <div class="mb-4">
          <input type="password" class="form-control" name="password_confirm" inputmode="text" autocomplete="new-password" placeholder="<?= lang('Auth.passwordConfirm') ?>" required />
        </div>

        <!-- Group -->
        <?php if (! empty($showRole)) : ?>
        <div class="mb-4">
          <label for="group" class="form-label">Peran</label>
          <select class="form-select" name="group" id="group">
            <option value="pustakawan" <?= old('group') === 'pustakawan' ? 'selected' : ''; ?>>Pustakawan / Petugas</option>
            <option value="admin" <?= old('group') === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="superadmin" <?= old('group') === 'superadmin' ? 'selected' : ''; ?>>Super Admin</option>
          </select>
        </div>
        <?php endif; ?>

        <div class="d-grid col-12 mx-auto m-3">
          <button type="submit" class="btn btn-primary btn-block"><?= lang('Auth.register') ?></button>
        </div>
        <!-- 
        <p class="text-center"><?= lang('Auth.haveAccount') ?> <a href="<?= url_to('login') ?>"><?= lang('Auth.login') ?></a></p> -->

      </form>
    </div>
  </div>
</div>

<?= $this->endSection() ?>