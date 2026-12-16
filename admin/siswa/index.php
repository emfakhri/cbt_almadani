<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$rows=all('SELECT t.*,u.username FROM students t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC');
layout_start('Data Siswa','admin'); flash();
?>
<div class="d-flex justify-content-between mb-3"><h2>Data Siswa</h2><div><a class="btn btn-success mr-1" href="<?=url('admin/siswa/tambah.php')?>">Tambah</a> <a class="btn btn-secondary" target="_blank" href="<?=url('admin/cetak.php?type=siswa')?>">Cetak</a></div></div>
<div class="alert alert-info"><strong>Password:</strong> password login disimpan sebagai hash sehingga password lama tidak dapat dilihat kembali. Gunakan <b>Atur Password</b> untuk mengganti password siswa/guru.</div>
<div class="card shadow"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Username</th><th>NISN</th><th>Nama Lengkap</th><th>JK</th><th>No HP</th><th>Email</th><th>Password</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?>
<tr><td><?=e($r['username'])?></td><td><?=e($r["nisn"]??"")?></td><td><?=e($r["nama_lengkap"]??"")?></td><td><?=e($r["jenis_kelamin"]??"")?></td><td><?=e($r["no_hp"]??"")?></td><td><?=e($r["email"]??"")?></td><td><span class="text-muted">Tidak dapat ditampilkan</span><br><a class="btn btn-sm btn-warning mt-1" href="<?=url('admin/siswa/password.php?id='.$r['id'])?>">Atur Password</a></td><td><a class="btn btn-sm btn-primary" href="<?=url('admin/siswa/edit.php?id='.$r['id'])?>">Edit</a> <a class="btn btn-sm btn-danger" href="<?=url('admin/siswa/hapus.php?id='.$r['id'])?>" onclick="return confirm('Hapus?')">Hapus</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php layout_end();
