<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('admin');

$setting = one("SELECT setting_value FROM settings WHERE setting_key='academic_year' LIMIT 1");
$active_year = trim((string)($setting['setting_value'] ?? ''));
if ($active_year === '') {
    $active_year = date('Y') . '/' . (date('Y') + 1);
}

$teachers = all("SELECT t.id, t.nip, t.nama_lengkap, u.username
                 FROM teachers t
                 JOIN users u ON u.id=t.user_id
                 WHERE u.status='aktif'
                 ORDER BY t.nama_lengkap");
$classes = all("SELECT id, nama_kelas, tingkat, keterangan
                FROM classes
                WHERE status='aktif'
                ORDER BY tingkat, nama_kelas");
$subjects = all("SELECT id, kode_mapel, nama_mapel, keterangan
                 FROM subjects
                 WHERE status='aktif'
                 ORDER BY nama_mapel");

$teacher_id = (int)($_GET['teacher_id'] ?? 0);
$year = trim((string)($_GET['tahun'] ?? $active_year));
if ($year === '') $year = $active_year;

$selected_teacher = null;
$assigned = [];
$assigned_subjects = [];
if ($teacher_id > 0) {
    $selected_teacher = one("SELECT t.id, t.nip, t.nama_lengkap, u.username
                             FROM teachers t
                             JOIN users u ON u.id=t.user_id
                             WHERE t.id=? AND u.status='aktif'", 'i', $teacher_id);
    if (!$selected_teacher) {
        $teacher_id = 0;
    } else {
        $assigned_rows = all("SELECT class_id FROM teacher_classes WHERE teacher_id=? AND academic_year=?", 'is', $teacher_id, $year);
        foreach ($assigned_rows as $r) $assigned[(int)$r['class_id']] = true;
        $assigned_subject_rows = all("SELECT subject_id FROM teacher_subjects WHERE teacher_id=? AND academic_year=?", 'is', $teacher_id, $year);
        foreach ($assigned_subject_rows as $r) $assigned_subjects[(int)$r['subject_id']] = true;
    }
}

// Rekap guru yang sudah memiliki penugasan pada tahun pelajaran terpilih.
$assigned_teachers = all("SELECT t.id, t.nip, t.nama_lengkap,
                                tc.academic_year,
                                COUNT(DISTINCT tc.id) AS jumlah_kelas,
                                GROUP_CONCAT(DISTINCT c.nama_kelas ORDER BY c.tingkat, c.nama_kelas SEPARATOR ', ') AS daftar_kelas,
                                (SELECT GROUP_CONCAT(DISTINCT s2.nama_mapel ORDER BY s2.nama_mapel SEPARATOR ', ')
                                 FROM teacher_subjects ts2 JOIN subjects s2 ON s2.id=ts2.subject_id
                                 WHERE ts2.teacher_id=t.id AND ts2.academic_year=? AND s2.status='aktif') AS daftar_mapel
                         FROM teacher_classes tc
                         JOIN teachers t ON t.id=tc.teacher_id
                         JOIN users u ON u.id=t.user_id
                         JOIN classes c ON c.id=tc.class_id
                         WHERE tc.academic_year=? AND u.status='aktif' AND c.status='aktif'
                         GROUP BY t.id, t.nip, t.nama_lengkap, tc.academic_year
                         ORDER BY t.nama_lengkap", 'ss', $year, $year);

layout_start('Penugasan Guru', 'admin');
flash();
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div>
        <h2 class="mb-1">Penugasan Guru</h2>
        <div class="text-muted">Atur guru yang mengajar kelas pada tahun pelajaran tertentu.</div>
    </div>
    <div class="mt-2 mt-md-0">
        <a class="btn btn-secondary mr-1" target="_blank" href="<?=url('admin/cetak.php?type=penugasan_guru&tahun='.rawurlencode($year))?>"><i class="fas fa-print mr-1"></i> Cetak Rekap</a>
        <a class="btn btn-outline-secondary" href="<?=url('admin/guru/index.php')?>"><i class="fas fa-arrow-left mr-1"></i> Kembali ke Guru</a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row align-items-end">
            <div class="col-md-5 form-group mb-md-0">
                <label class="font-weight-bold">Pilih Guru</label>
                <select name="teacher_id" class="form-control" required>
                    <option value="">- pilih guru -</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= $teacher_id === (int)$t['id'] ? 'selected' : '' ?>>
                            <?=e($t['nama_lengkap'])?><?= $t['nip'] ? ' - NIP '.$t['nip'] : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 form-group mb-md-0">
                <label class="font-weight-bold">Tahun Pelajaran</label>
                <input type="text" name="tahun" class="form-control" value="<?=e($year)?>" placeholder="Contoh: 2026/2027" required>
            </div>
            <div class="col-md-3 form-group mb-md-0">
                <button class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i> Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h5 class="mb-1"><i class="fas fa-list mr-1 text-success"></i>Daftar Guru yang Telah Ditugaskan</h5>
            <div class="small text-muted">Rekap penugasan untuk tahun pelajaran <strong><?=e($year)?></strong>.</div>
        </div>
        <span class="badge badge-success px-3 py-2 mt-2 mt-md-0"><?=count($assigned_teachers)?> guru ditugaskan</span>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-bordered mb-0">
            <thead><tr><th style="width:50px">No</th><th>NIP</th><th>Nama Guru</th><th>Mata Pelajaran</th><th>Kelas yang Ditugaskan</th><th style="width:110px">Jumlah Kelas</th><th style="width:100px">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$assigned_teachers): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada guru yang ditugaskan pada tahun pelajaran <?=e($year)?>.</td></tr>
            <?php else: ?>
                <?php foreach ($assigned_teachers as $i => $at): ?>
                    <tr>
                        <td><?=($i+1)?></td>
                        <td><?=e($at['nip'] ?: '-')?></td>
                        <td class="font-weight-bold"><?=e($at['nama_lengkap'])?></td>
                        <td><?=e($at['daftar_mapel'] ?: '-')?></td>
                        <td><?=e($at['daftar_kelas'] ?: '-')?></td>
                        <td class="text-center"><span class="badge badge-info"><?=e($at['jumlah_kelas'])?></span></td>
                        <td class="text-center"><a class="btn btn-sm btn-primary" href="<?=url('admin/penugasan_guru/index.php?teacher_id='.(int)$at['id'].'&tahun='.rawurlencode($year))?>"><i class="fas fa-edit mr-1"></i>Kelola</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!$teachers): ?>
    <div class="alert alert-warning">Belum ada data guru aktif. Tambahkan guru terlebih dahulu melalui menu <strong>Guru</strong>.</div>
<?php elseif (!$classes): ?>
    <div class="alert alert-warning">Belum ada kelas aktif. Tambahkan kelas terlebih dahulu melalui menu <strong>Kelas</strong>.</div>
<?php elseif (!$subjects): ?>
    <div class="alert alert-warning">Belum ada mata pelajaran aktif. Tambahkan mata pelajaran terlebih dahulu melalui menu <strong>Mapel</strong>.</div>
<?php elseif ($selected_teacher): ?>
    <div class="card shadow">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="mb-1 text-success"><i class="fas fa-user-tie mr-1"></i><?=e($selected_teacher['nama_lengkap'])?></h5>
                    <div class="small text-muted">
                        Username: <?=e($selected_teacher['username'])?>
                        <?php if ($selected_teacher['nip']): ?> · NIP: <?=e($selected_teacher['nip'])?><?php endif; ?>
                        · Tahun Pelajaran: <strong><?=e($year)?></strong>
                    </div>
                </div>
                <span class="badge badge-success px-3 py-2 mt-2 mt-md-0"><?=count($assigned)?> kelas ditugaskan</span>
            </div>
        </div>
        <div class="card-body">
            <form method="post" action="<?=url('admin/penugasan_guru/proses.php')?>">
                <input type="hidden" name="teacher_id" value="<?= (int)$teacher_id ?>">
                <input type="hidden" name="academic_year" value="<?=e($year)?>">

                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i>
                    Atur <strong>mata pelajaran</strong> dan <strong>kelas</strong> yang menjadi tugas guru ini untuk tahun pelajaran yang dipilih. Data ini digunakan oleh menu <strong>Bank Soal</strong>, sehingga mapel yang muncul saat membuat soal hanya mapel yang ditugaskan.
                </div>

                <h6 class="font-weight-bold mb-3"><i class="fas fa-book mr-1 text-primary"></i> Mata Pelajaran yang Ditugaskan</h6>
                <div class="row mb-3">
                    <?php foreach ($subjects as $s): ?>
                        <?php $sid = (int)$s['id']; $checked = isset($assigned_subjects[$sid]); ?>
                        <div class="col-md-4 col-lg-3 mb-3">
                            <label class="border rounded p-3 d-block h-100 mb-0" style="cursor:pointer;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input subject-check" id="mapel_<?=$sid?>" name="subject_ids[]" value="<?=$sid?>" <?=$checked?'checked':''?>>
                                    <span class="custom-control-label font-weight-bold" for="mapel_<?=$sid?>">
                                        <?=e($s['nama_mapel'])?>
                                    </span>
                                </div>
                                <div class="small text-muted mt-2"><?=e($s['kode_mapel'])?></div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mb-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-1" onclick="toggleSubjects(true)">Pilih Semua Mapel</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleSubjects(false)">Kosongkan Mapel</button>
                </div>

                <h6 class="font-weight-bold mb-3"><i class="fas fa-school mr-1 text-success"></i> Kelas yang Ditugaskan</h6>
                <div class="row">
                    <?php foreach ($classes as $c): ?>
                        <?php $cid = (int)$c['id']; $checked = isset($assigned[$cid]); ?>
                        <div class="col-md-4 col-lg-3 mb-3">
                            <label class="border rounded p-3 d-block h-100 mb-0" style="cursor:pointer;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="kelas_<?=$cid?>" name="class_ids[]" value="<?=$cid?>" <?=$checked?'checked':''?>>
                                    <span class="custom-control-label font-weight-bold" for="kelas_<?=$cid?>">
                                        <?=e($c['nama_kelas'])?>
                                    </span>
                                </div>
                                <div class="small text-muted mt-2">Tingkat <?=e($c['tingkat'])?></div>
                                <?php if (!empty($c['keterangan'])): ?><div class="small text-muted"><?=e($c['keterangan'])?></div><?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="border-top pt-3 mt-2">
                    <button type="button" class="btn btn-outline-secondary mr-1" onclick="toggleClasses(true)">Pilih Semua</button>
                    <button type="button" class="btn btn-outline-secondary mr-2" onclick="toggleClasses(false)">Kosongkan</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Simpan Penugasan</button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="fas fa-user-cog fa-3x text-muted mb-3"></i>
            <h5>Pilih guru terlebih dahulu</h5>
            <p class="text-muted mb-0">Setelah guru dipilih, daftar kelas aktif akan muncul dan dapat dicentang.</p>
        </div>
    </div>
<?php endif; ?>

<script>
function toggleSubjects(state) {
    document.querySelectorAll('input[name="subject_ids[]"]').forEach(function (el) { el.checked = state; });
}
function toggleClasses(state) {
    document.querySelectorAll('input[name="class_ids[]"]').forEach(function (el) {
        el.checked = state;
    });
}
</script>

<?php layout_end(); ?>
