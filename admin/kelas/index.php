<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$setting = one("SELECT setting_value FROM settings WHERE setting_key = 'academic_year' LIMIT 1");
$academic_year = $setting['setting_value'] ?? date('Y') . '/' . (date('Y') + 1);

$rows = all("SELECT c.*,
                    (SELECT COUNT(*) FROM class_students cs
                     WHERE cs.class_id = c.id
                       AND cs.academic_year = ?
                       AND cs.is_active = 1) AS jumlah_siswa
             FROM classes c
             ORDER BY c.tingkat, c.nama_kelas", 's', $academic_year);

layout_start('Kelas','admin');
flash();
?>

<div class="d-flex justify-content-between mb-3">
    <div>
        <h2 class="mb-1">Data Kelas</h2>
        <div class="text-muted">Tahun Pelajaran Aktif: <?=e($academic_year)?></div>
    </div>
    <div>
        <a class="btn btn-secondary mr-1" target="_blank" href="<?=url('admin/cetak.php?type=kelas')?>">
            <i class="fas fa-print"></i> Cetak
        </a>
        <a class="btn btn-success" href="<?=url('admin/kelas/tambah.php')?>">Tambah Kelas</a>
    </div>
</div>

<div class="card shadow">
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Kelas</th>
                    <th>Tingkat</th>
                    <th>Jumlah Siswa</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $i=1; foreach ($rows as $r): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><a href="<?=url('admin/kelas/anggota.php?id='.$r['id'])?>" class="font-weight-bold text-primary"><?=e($r['nama_kelas'])?></a></td>
                    <td><?=e($r['tingkat'])?></td>
                    <td><span class="badge badge-info"><?=e($r['jumlah_siswa'])?> siswa</span></td>
                    <td><?=e($r['keterangan'] ?? '')?></td>
                    <td><?=e($r['status'])?></td>
                    <td>
                        <a class="btn btn-sm btn-info mb-1" href="<?=url('admin/kelas/anggota.php?id='.$r['id'])?>">
                            <i class="fas fa-users"></i> Anggota
                        </a>
                        <a class="btn btn-sm btn-success mb-1" href="<?=url('admin/kelas/kelola_siswa.php?id='.$r['id'])?>">
                            <i class="fas fa-user-cog"></i> Kelola Siswa
                        </a>
                        <a class="btn btn-sm btn-primary mb-1" href="<?=url('admin/kelas/edit.php?id='.$r['id'])?>">Edit</a>
                        <a class="btn btn-sm btn-danger mb-1" onclick="return confirm('Hapus data kelas?')" href="<?=url('admin/kelas/hapus.php?id='.$r['id'])?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php layout_end(); ?>
