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

$search = trim($_GET['q'] ?? '');
$like = '%' . $search . '%';

// Semua siswa ditampilkan. Kolom kelas aktif membantu admin mengetahui
// apakah siswa masih berada di kelas lain pada tahun pelajaran yang sama.
$sql = "SELECT s.id, s.nisn, s.nama_lengkap, s.jenis_kelamin,
               cs.id AS membership_id, cs.is_active AS in_this_class,
               c2.nama_kelas AS current_class
        FROM students s
        LEFT JOIN class_students cs
          ON cs.student_id = s.id
         AND cs.class_id = ?
         AND cs.academic_year = ?
        LEFT JOIN class_students active_cs
          ON active_cs.student_id = s.id
         AND active_cs.academic_year = ?
         AND active_cs.is_active = 1
        LEFT JOIN classes c2 ON c2.id = active_cs.class_id
        WHERE s.nama_lengkap LIKE ? OR s.nisn LIKE ?
        GROUP BY s.id, s.nisn, s.nama_lengkap, s.jenis_kelamin,
                 cs.id, cs.is_active, c2.nama_kelas
        ORDER BY s.nama_lengkap ASC";
$students = all($sql, 'issss', $class_id, $year, $year, $like, $like);

$members_count = one("SELECT COUNT(*) AS total FROM class_students WHERE class_id = ? AND academic_year = ? AND is_active = 1", 'is', $class_id, $year);

layout_start('Kelola Siswa - ' . $kelas['nama_kelas'], 'admin');
flash();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-1">Kelola Siswa</h2>
        <div class="text-muted">
            Kelas <strong><?=e($kelas['nama_kelas'])?></strong>
            &middot; Tingkat <?=e($kelas['tingkat'])?>
            &middot; Tahun Pelajaran <?=e($year)?>
        </div>
    </div>
    <a class="btn btn-secondary" href="<?=url('admin/kelas/index.php')?>">Kembali</a>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm border-left-success">
            <div class="card-body py-3">
                <div class="text-xs text-uppercase text-muted">Siswa di kelas ini</div>
                <div class="h4 mb-0"><?=e($members_count['total'] ?? 0)?> siswa</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow">
    <div class="card-header bg-white">
        <form method="get" class="form-row align-items-end">
            <input type="hidden" name="id" value="<?=e($class_id)?>">
            <div class="col-md-6">
                <label>Cari Siswa</label>
                <input type="text" name="q" value="<?=e($search)?>" class="form-control" placeholder="Nama atau NISN">
            </div>
            <div class="col-md-3">
                <label>Tahun Pelajaran</label>
                <input type="text" name="tahun" value="<?=e($year)?>" class="form-control" placeholder="2026/2027">
            </div>
            <div class="col-md-3 mt-2 mt-md-0">
                <button class="btn btn-primary" type="submit">Cari</button>
                <a class="btn btn-light" href="<?=url('admin/kelas/kelola_siswa.php?id='.$class_id)?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-body">
        <form method="post" action="<?=url('admin/kelas/siswa_proses.php')?>">
            <input type="hidden" name="class_id" value="<?=e($class_id)?>">
            <input type="hidden" name="academic_year" value="<?=e($year)?>">

            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="checkAll">Pilih Semua</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="uncheckAll">Kosongkan</button>
                </div>
                <button class="btn btn-success" type="submit">
                    <i class="fas fa-save"></i> Simpan Penempatan
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th style="width:55px">Pilih</th>
                            <th style="width:150px">NISN</th>
                            <th>Nama Siswa</th>
                            <th style="width:80px">JK</th>
                            <th style="width:220px">Kelas Aktif</th>
                            <th style="width:130px">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$students): ?>
                        <tr><td colspan="6" class="text-center text-muted">Data siswa tidak ditemukan.</td></tr>
                    <?php else: foreach ($students as $s): ?>
                        <?php
                        $selected = ((int)($s['in_this_class'] ?? 0) === 1);
                        $current = $s['current_class'] ?: '-';
                        $same = $selected;
                        ?>
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="student-check" name="student_ids[]" value="<?=e($s['id'])?>" <?=$selected ? 'checked' : ''?>>
                            </td>
                            <td><?=e($s['nisn'])?></td>
                            <td><strong><?=e($s['nama_lengkap'])?></strong></td>
                            <td><?=e($s['jenis_kelamin'] ?? '')?></td>
                            <td>
                                <?=e($current)?>
                                <?php if ($same): ?><span class="badge badge-success ml-1">Kelas ini</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($selected): ?>
                                    <span class="badge badge-success">Terdaftar</span>
                                <?php elseif (!empty($s['current_class'])): ?>
                                    <span class="badge badge-warning">Kelas lain</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Belum ditempatkan</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </form>

        <div class="alert alert-info mb-0">
            <i class="fas fa-info-circle"></i>
            Centang siswa yang ingin ditempatkan di kelas ini. Jika siswa masih aktif di kelas lain pada tahun pelajaran yang sama, sistem akan memindahkannya ke kelas ini secara otomatis.
        </div>
    </div>
</div>

<script>
document.getElementById('checkAll')?.addEventListener('click', function(){
    document.querySelectorAll('.student-check').forEach(function(el){ el.checked = true; });
});
document.getElementById('uncheckAll')?.addEventListener('click', function(){
    document.querySelectorAll('.student-check').forEach(function(el){ el.checked = false; });
});
</script>

<?php layout_end(); ?>
