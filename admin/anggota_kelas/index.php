<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$setting = one("SELECT setting_value FROM settings WHERE setting_key = 'academic_year' LIMIT 1");
$academic_year = $setting['setting_value'] ?? date('Y') . '/' . (date('Y') + 1);

$rows = all("SELECT cs.id, c.id AS class_id, c.nama_kelas, cs.academic_year,
                    s.nisn, s.nama_lengkap, s.jenis_kelamin
             FROM class_students cs
             JOIN classes c ON c.id = cs.class_id
             JOIN students s ON s.id = cs.student_id
             WHERE cs.academic_year = ? AND cs.is_active = 1
             ORDER BY c.tingkat, c.nama_kelas, s.nama_lengkap", '', $academic_year);

layout_start('Anggota Kelas','admin');
flash();
?>
<div class="d-flex justify-content-between mb-3">
    <div>
        <h2 class="mb-1">Anggota Kelas</h2>
        <div class="text-muted">Tahun Pelajaran <?=e($academic_year)?></div>
    </div>
    <a class="btn btn-primary" href="<?=url('admin/kelas/index.php')?>"><i class="fas fa-users-cog"></i> Kelola per Kelas</a>
</div>

<div class="card shadow">
    <div class="card-body table-responsive">
        <table class="table table-striped">
            <thead><tr><th>#</th><th>Kelas</th><th>NISN</th><th>Nama Siswa</th><th>JK</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada siswa yang ditempatkan.</td></tr>
            <?php else: $i=1; foreach ($rows as $r): ?>
                <tr>
                    <td><?=$i++?></td>
                    <td><?=e($r['nama_kelas'])?></td>
                    <td><?=e($r['nisn'])?></td>
                    <td><?=e($r['nama_lengkap'])?></td>
                    <td><?=e($r['jenis_kelamin'] ?? '')?></td>
                    <td><a class="btn btn-sm btn-success" href="<?=url('admin/kelas/kelola_siswa.php?id='.$r['class_id'])?>">Kelola</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_end(); ?>
