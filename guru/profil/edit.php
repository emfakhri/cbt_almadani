<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('guru');

$userId = (int)($_SESSION['user_id'] ?? 0);
$guru = one("SELECT t.*, u.username FROM teachers t JOIN users u ON u.id=t.user_id WHERE t.user_id=? LIMIT 1", 'i', $userId);
if (!$guru) { layout_start('Edit Profil Guru','guru'); echo '<div class="alert alert-warning">Data guru belum ditemukan.</div>'; layout_end(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $nip = trim($_POST['nip'] ?? '');
    $jk = $_POST['jenis_kelamin'] ?? '';
    $tempat = trim($_POST['tempat_lahir'] ?? '');
    $tgl = trim($_POST['tanggal_lahir'] ?? '');
    $hp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') $error = 'Nama lengkap wajib diisi.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid.';
    elseif ($nip !== '' && one("SELECT id FROM teachers WHERE nip=? AND id<>? LIMIT 1", 'si', $nip, (int)$guru['id'])) $error = 'NIP sudah digunakan guru lain.';
    else {
        $tglVal = $tgl === '' ? null : $tgl;
        $jkVal = in_array($jk, ['L','P'], true) ? $jk : null;
        q("UPDATE teachers SET nama_lengkap=?, nip=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, no_hp=?, email=?, alamat=? WHERE id=? AND user_id=?", 'ssssssssii', $nama,$nip,$jkVal,$tempat,$tglVal,$hp,$email,$alamat,(int)$guru['id'],$userId);
        $_SESSION['flash'] = 'Profil guru berhasil diperbarui.';
        go('guru/profil/index.php');
    }
}

layout_start('Edit Profil Guru', 'guru');
?>
<div class="card shadow-sm"><div class="card-body">
<h2 class="mb-4">Edit Profil Guru</h2>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post">
<div class="row">
<div class="col-md-6"><div class="form-group"><label>Username</label><input class="form-control" value="<?=e($guru['username'])?>" readonly></div></div>
<div class="col-md-6"><div class="form-group"><label>NIP</label><input class="form-control" name="nip" value="<?=e($_POST['nip'] ?? $guru['nip'])?>"></div></div>
<div class="col-md-6"><div class="form-group"><label>Nama Lengkap</label><input class="form-control" name="nama_lengkap" value="<?=e($_POST['nama_lengkap'] ?? $guru['nama_lengkap'])?>" required></div></div>
<div class="col-md-6"><div class="form-group"><label>Jenis Kelamin</label><select class="form-control" name="jenis_kelamin"><option value="">- pilih -</option><option value="L" <?=($_POST['jenis_kelamin'] ?? $guru['jenis_kelamin'])==='L'?'selected':''?>>Laki-laki</option><option value="P" <?=($_POST['jenis_kelamin'] ?? $guru['jenis_kelamin'])==='P'?'selected':''?>>Perempuan</option></select></div></div>
<div class="col-md-6"><div class="form-group"><label>Tempat Lahir</label><input class="form-control" name="tempat_lahir" value="<?=e($_POST['tempat_lahir'] ?? $guru['tempat_lahir'])?>"></div></div>
<div class="col-md-6"><div class="form-group"><label>Tanggal Lahir</label><input class="form-control" type="date" name="tanggal_lahir" value="<?=e($_POST['tanggal_lahir'] ?? $guru['tanggal_lahir'])?>"></div></div>
<div class="col-md-6"><div class="form-group"><label>No. HP</label><input class="form-control" name="no_hp" value="<?=e($_POST['no_hp'] ?? $guru['no_hp'])?>"></div></div>
<div class="col-md-6"><div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="<?=e($_POST['email'] ?? $guru['email'])?>"></div></div>
<div class="col-12"><div class="form-group"><label>Alamat</label><textarea class="form-control" name="alamat" rows="4"><?=e($_POST['alamat'] ?? $guru['alamat'])?></textarea></div></div>
</div>
<button class="btn btn-success"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
<a class="btn btn-secondary" href="<?=e(url('guru/profil/index.php'))?>">Batal</a>
</form>
</div></div>
<?php layout_end(); ?>
