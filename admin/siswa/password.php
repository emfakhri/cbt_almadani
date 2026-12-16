<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$id=(int)($_GET['id']??0);
$r=one('SELECT t.id,t.nama_lengkap,u.username FROM students t JOIN users u ON u.id=t.user_id WHERE t.id=?','i',$id);
if(!$r){$_SESSION['flash']='Siswa tidak ditemukan.';go('admin/siswa/index.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $password=(string)($_POST['password']??'');
    $confirm=(string)($_POST['confirm_password']??'');
    if(strlen($password)<6){$err='Password minimal 6 karakter.';}
    elseif($password!==$confirm){$err='Konfirmasi password tidak sama.';}
    else{q('UPDATE users SET password=? WHERE id=(SELECT user_id FROM students WHERE id=?)','si',password_hash($password,PASSWORD_DEFAULT),$id);$_SESSION['flash']='Password siswa berhasil diubah. Simpan password baru tersebut untuk diberikan kepada siswa.';go('admin/siswa/index.php');}
}
layout_start('Atur Password Siswa','admin');
if(isset($err)) echo '<div class="alert alert-danger">'.e($err).'</div>';
?>
<div class="card shadow">
<div class="card-body">
<h2>Atur Password Siswa</h2>
<p><b>Nama:</b> <?=e($r['nama_lengkap'])?><br><b>Username:</b> <?=e($r['username'])?></p>
<form method="post">
<div class="form-group"><label>Password Baru</label>
<div class="input-group"><input id="pw" class="form-control" type="password" name="password" minlength="6" required>
<div class="input-group-append"><button class="btn btn-outline-secondary" type="button" onclick="var x=document.getElementById('pw');x.type=x.type==='password'?'text':'password'">Lihat</button></div></div></div>
<div class="form-group"><label>Konfirmasi Password</label><input class="form-control" type="password" name="confirm_password" minlength="6" required></div>
<button class="btn btn-success">Simpan Password</button> <a class="btn btn-secondary" href="<?=url('admin/siswa/index.php')?>">Batal</a>
</form></div></div>
<?php layout_end();
