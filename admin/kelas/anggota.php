<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$class_id = (int)($_GET['id'] ?? 0);
$kelas = one('SELECT * FROM classes WHERE id = ?', 'i', $class_id);
if (!$kelas) {
    $_SESSION['flash'] = 'Kelas tidak ditemukan.';
    go('admin/kelas/index.php');
}

$setting = one("SELECT setting_value FROM settings WHERE setting_key = 'academic_year' LIMIT 1");
$academic_year = $setting['setting_value'] ?? date('Y') . '/' . (date('Y') + 1);
$year = trim($_GET['tahun'] ?? $academic_year);
if ($year === '') $year = $academic_year;

$students = all("SELECT s.id, s.nisn, s.nama_lengkap, s.jenis_kelamin,
                        cs.created_at
                 FROM class_students cs
                 INNER JOIN students s ON s.id = cs.student_id
                 WHERE cs.class_id = ?
                   AND cs.academic_year = ?
                   AND cs.is_active = 1
                 ORDER BY s.nama_lengkap ASC", 'is', $class_id, $year);

layout_start('Anggota Kelas - ' . $kelas['nama_kelas'], 'admin');
flash();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-1">Anggota Kelas</h2>
        <div class="text-muted">
            Kelas <strong><?=e($kelas['nama_kelas'])?></strong>
            &middot; Tingkat <?=e($kelas['tingkat'])?>
            &middot; Tahun Pelajaran <?=e($year)?><br>
            <span class="badge badge-info mt-2"><?=count($students)?> siswa</span>
        </div>
    </div>
    <div>
        <a class="btn btn-primary" target="_blank" href="<?=url('cetak/anggota_kelas.php?id='.$class_id.'&tahun='.rawurlencode($year))?>">
            <i class="fas fa-print"></i> Cetak Daftar Siswa
        </a>
        <a class="btn btn-success" href="<?=url('admin/kelas/kelola_siswa.php?id='.$class_id.'&tahun='.rawurlencode($year))?>">
            <i class="fas fa-user-cog"></i> Kelola Siswa
        </a>
        <a class="btn btn-secondary" href="<?=url('admin/kelas/index.php')?>">Kembali</a>
    </div>
</div>

<div class="card shadow">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Daftar Siswa Kelas <?=e($kelas['nama_kelas'])?></strong>
        <form method="get" class="form-inline">
            <input type="hidden" name="id" value="<?=e($class_id)?>">
            <label class="mr-2">Tahun Pelajaran</label>
            <input type="text" name="tahun" value="<?=e($year)?>" class="form-control form-control-sm mr-2" style="width:130px">
            <button class="btn btn-sm btn-outline-primary">Tampilkan</button>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th style="width:160px">NISN</th>
                    <th>Nama Siswa</th>
                    <th style="width:100px">L/P</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$students): ?>
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        Belum ada siswa yang ditempatkan di kelas ini untuk tahun pelajaran <?=e($year)?>.
                    </td>
                </tr>
            <?php else: foreach ($students as $i => $s): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?=e($s['nisn'])?></td>
                    <td><strong><?=e($s['nama_lengkap'])?></strong></td>
                    <td><?=e($s['jenis_kelamin'] ?? '-')?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php layout_end(); ?>
