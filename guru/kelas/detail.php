<?php
require_once __DIR__.'/../lib.php';
$id = (int)($_GET['id'] ?? 0);
$year = guru_active_academic_year();
$kelas = one("SELECT c.*, tc.academic_year
              FROM classes c
              JOIN teacher_classes tc ON tc.class_id=c.id
              WHERE c.id=? AND tc.teacher_id=? AND tc.academic_year=? AND c.status='aktif'
              LIMIT 1", 'iis', $id, guru_id(), $year);
if (!$kelas) { go('guru/kelas/index.php'); }

$students = all("SELECT st.nisn,st.nama_lengkap,st.jenis_kelamin
                 FROM class_students cs
                 JOIN students st ON st.id=cs.student_id
                 WHERE cs.class_id=? AND cs.academic_year=? AND cs.is_active=1
                 ORDER BY st.nama_lengkap", 'is', $id, $year);

layout_start('Siswa '.$kelas['nama_kelas'],'guru');
?>
<div class="d-flex justify-content-between mb-3">
    <div>
        <h2>Siswa Kelas <?=e($kelas['nama_kelas'])?></h2>
        <div class="text-muted">Tingkat <?=e($kelas['tingkat'])?> · Tahun Pelajaran <?=e($kelas['academic_year'])?></div>
    </div>
    <div>
        <a class="btn btn-secondary mr-1" href="<?=url('guru/kelas/index.php')?>">Kembali</a>
        <a class="btn btn-dark" target="_blank" href="<?=url('guru/cetak.php?type=kelas&id='.(int)$id)?>"><i class="fas fa-print mr-1"></i>Cetak Daftar Siswa</a>
    </div>
</div>
<div class="card shadow">
    <div class="card-body table-responsive">
        <table class="table table-striped">
            <thead><tr><th>#</th><th>NISN</th><th>Nama</th><th>JK</th></tr></thead>
            <tbody>
            <?php foreach($students as $i=>$s): ?>
                <tr><td><?=$i+1?></td><td><?=e($s['nisn'])?></td><td><?=e($s['nama_lengkap'])?></td><td><?=e($s['jenis_kelamin'])?></td></tr>
            <?php endforeach; if(!$students): ?>
                <tr><td colspan="4" class="text-center text-muted">Belum ada siswa pada tahun pelajaran ini.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <div class="text-muted small">Jumlah siswa: <?=count($students)?></div>
    </div>
</div>
<?php layout_end(); ?>
