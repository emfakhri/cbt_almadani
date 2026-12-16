<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('guru');

$userId = (int)($_SESSION['user_id'] ?? 0);
$guru = one("SELECT t.*, u.username FROM teachers t JOIN users u ON u.id=t.user_id WHERE t.user_id=? LIMIT 1", 'i', $userId);

layout_start('Profil Guru', 'guru');
flash();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Profil Guru</h2>
    <?php if ($guru): ?><a class="btn btn-success" href="<?=e(url('guru/profil/edit.php'))?>"><i class="fas fa-edit mr-1"></i> Edit Profil</a><?php endif; ?>
</div>
<?php if (!$guru): ?>
<div class="alert alert-warning">Data guru belum ditemukan atau akun belum terhubung dengan data guru.</div>
<?php else: ?>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="row">
      <div class="col-md-3 text-center mb-4 mb-md-0">
        <?php if (!empty($guru['foto'])): ?>
          <img src="<?=e(url('uploads/'.ltrim($guru['foto'],'/')))?>" alt="Foto guru" style="width:150px;height:180px;object-fit:cover;border-radius:8px;border:1px solid #ddd">
        <?php else: ?>
          <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:150px;height:180px;border-radius:8px;border:1px solid #ddd"><i class="fas fa-user-tie fa-5x"></i></div>
        <?php endif; ?>
      </div>
      <div class="col-md-9">
        <table class="table table-borderless mb-0">
          <tr><th width="200">Username</th><td><?=e($guru['username'])?></td></tr>
          <tr><th>NIP</th><td><?=e($guru['nip'] ?: '-')?></td></tr>
          <tr><th>Nama Lengkap</th><td><?=e($guru['nama_lengkap'])?></td></tr>
          <tr><th>Jenis Kelamin</th><td><?=e($guru['jenis_kelamin'] ?: '-')?></td></tr>
          <tr><th>Tempat, Tanggal Lahir</th><td><?=e($guru['tempat_lahir'] ?: '-')?><?=!empty($guru['tanggal_lahir']) ? ', '.e(date('d-m-Y',strtotime($guru['tanggal_lahir']))) : ''?></td></tr>
          <tr><th>No. HP</th><td><?=e($guru['no_hp'] ?: '-')?></td></tr>
          <tr><th>Email</th><td><?=e($guru['email'] ?: '-')?></td></tr>
          <tr><th>Alamat</th><td><?=nl2br(e($guru['alamat'] ?: '-'))?></td></tr>
        </table>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php layout_end(); ?>
