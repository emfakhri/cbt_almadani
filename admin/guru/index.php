<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$rows=all('SELECT t.*,u.username FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC');
layout_start('Data Guru','admin'); flash();
?>
<div class="d-flex justify-content-between mb-3"><h2>Data Guru</h2><div><a class="btn btn-success mr-1" href="<?=url('admin/guru/tambah.php')?>">Tambah</a> <a class="btn btn-secondary" target="_blank" href="<?=url('admin/cetak.php?type=guru')?>">Cetak</a></div></div>
<div class="alert alert-info"><strong>Password:</strong> password login disimpan sebagai hash sehingga password lama tidak dapat dilihat kembali. Gunakan <b>Atur Password</b> untuk mengganti password siswa/guru.</div>
<div class="card shadow"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Username</th><th>NIP</th><th>Nama Lengkap</th><th>JK</th><th>No HP</th><th>Email</th><th>Password</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?>
<tr><td><?=e($r['username'])?></td><td><?=e($r["nip"]??"")?></td><td><?=e($r["nama_lengkap"]??"")?></td><td><?=e($r["jenis_kelamin"]??"")?></td><td><?=e($r["no_hp"]??"")?></td><td><?=e($r["email"]??"")?></td><td><span class="text-muted">Tidak dapat ditampilkan</span><br><a class="btn btn-sm btn-warning mt-1" href="<?=url('admin/guru/password.php?id='.$r['id'])?>">Atur Password</a></td><td><a class="btn btn-sm btn-success" href="<?=url('admin/penugasan_guru/index.php?teacher_id='.$r['id'])?>"><i class="fas fa-school mr-1"></i>Kelas</a> <a class="btn btn-sm btn-primary" href="<?=url('admin/guru/edit.php?id='.$r['id'])?>">Edit</a> <a class="btn btn-sm btn-danger" href="<?=url('admin/guru/hapus.php?id='.$r['id'])?>" onclick="return confirm('Hapus?')">Hapus</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php layout_end();
