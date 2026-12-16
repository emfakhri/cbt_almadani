<?php
require_once __DIR__ . '/../includes/app.php';
require_role('admin');

$type = $_GET['type'] ?? '';

$reports = [
    'guru'       => ['title' => 'Data Guru', 'filename' => 'data-guru'],
    'siswa'      => ['title' => 'Data Siswa', 'filename' => 'data-siswa'],
    'kelas'      => ['title' => 'Data Kelas', 'filename' => 'data-kelas'],
    'mapel'      => ['title' => 'Data Mata Pelajaran', 'filename' => 'data-mata-pelajaran'],
    'anggota'    => ['title' => 'Anggota Kelas', 'filename' => 'anggota-kelas'],
    'periode'    => ['title' => 'Periode Ujian', 'filename' => 'periode-ujian'],
    'jadwal'     => ['title' => 'Jadwal Ujian', 'filename' => 'jadwal-ujian'],
    'ujian'      => ['title' => 'Data Ujian', 'filename' => 'data-ujian'],
    'nilai'      => ['title' => 'Data Nilai', 'filename' => 'data-nilai'],
    'penugasan_guru' => ['title' => 'Rekap Penugasan Guru', 'filename' => 'rekap-penugasan-guru'],
];

if (!isset($reports[$type])) {
    http_response_code(404);
    exit('Jenis laporan tidak ditemukan.');
}

$report = $reports[$type];
$rows = [];
$columns = [];

switch ($type) {
    case 'guru':
        $rows = all("SELECT t.nip, t.nama_lengkap, t.jenis_kelamin, t.no_hp, t.email, u.username, u.status
                     FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY t.nama_lengkap");
        $columns = [
            'No','NIP','Nama Lengkap','JK','No HP','Email','Username','Status'
        ];
        break;

    case 'siswa':
        $rows = all("SELECT s.nisn, s.nama_lengkap, s.jenis_kelamin, s.no_hp, s.email, u.username, u.status
                     FROM students s JOIN users u ON u.id=s.user_id ORDER BY s.nama_lengkap");
        $columns = [
            'No','NISN','Nama Lengkap','JK','No HP','Email','Username','Status'
        ];
        break;

    case 'kelas':
        $rows = all("SELECT nama_kelas, tingkat, keterangan, status
                     FROM classes ORDER BY tingkat, nama_kelas");
        $columns = ['No','Nama Kelas','Tingkat','Keterangan','Status'];
        break;

    case 'mapel':
        $rows = all("SELECT kode_mapel, nama_mapel, keterangan, status
                     FROM subjects ORDER BY nama_mapel");
        $columns = ['No','Kode','Nama Mata Pelajaran','Keterangan','Status'];
        break;

    case 'anggota':
        $rows = all("SELECT c.nama_kelas, cs.academic_year, s.nisn, s.nama_lengkap,
                            s.jenis_kelamin,
                            CASE WHEN cs.is_active=1 THEN 'Aktif' ELSE 'Nonaktif' END AS status_anggota
                     FROM class_students cs
                     JOIN classes c ON c.id=cs.class_id
                     JOIN students s ON s.id=cs.student_id
                     ORDER BY c.tingkat, c.nama_kelas, s.nama_lengkap");
        $columns = ['No','Kelas','Tahun Pelajaran','NISN','Nama Siswa','JK','Status'];
        break;

    case 'periode':
        $rows = all("SELECT nama_periode, tahun_pelajaran, semester,
                            tanggal_mulai, tanggal_selesai, status, keterangan
                     FROM exam_periods
                     ORDER BY tanggal_mulai DESC, id DESC");
        $columns = ['No','Nama Periode','Tahun Pelajaran','Semester','Mulai','Selesai','Status','Keterangan'];
        break;

    case 'jadwal':
        $rows = all("SELECT e.tanggal_ujian, e.jam_mulai, e.jam_selesai,
                            e.judul_ujian, s.nama_mapel, c.nama_kelas,
                            t.nama_lengkap AS guru, p.nama_periode, e.status
                     FROM exams e
                     JOIN subjects s ON s.id=e.subject_id
                     JOIN classes c ON c.id=e.class_id
                     JOIN teachers t ON t.id=e.teacher_id
                     JOIN exam_periods p ON p.id=e.period_id
                     ORDER BY e.tanggal_ujian, e.jam_mulai, c.nama_kelas");
        $columns = ['No','Tanggal','Mulai','Selesai','Ujian','Mata Pelajaran','Kelas','Guru','Periode','Status'];
        break;

    case 'ujian':
        $rows = all("SELECT e.judul_ujian, p.nama_periode, s.nama_mapel, c.nama_kelas,
                            t.nama_lengkap AS guru, e.jenis_ujian, e.tanggal_ujian,
                            e.durasi_menit, e.jumlah_soal, e.nilai_minimal, e.status,
                            (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id=e.id) AS soal_terhubung,
                            (SELECT COUNT(*) FROM exam_participants ep WHERE ep.exam_id=e.id) AS peserta
                     FROM exams e
                     JOIN exam_periods p ON p.id=e.period_id
                     JOIN subjects s ON s.id=e.subject_id
                     JOIN classes c ON c.id=e.class_id
                     JOIN teachers t ON t.id=e.teacher_id
                     ORDER BY e.tanggal_ujian DESC, e.id DESC");
        $columns = ['No','Judul Ujian','Periode','Mata Pelajaran','Kelas','Guru','Jenis','Tanggal',
                    'Durasi (menit)','Jumlah Soal','Nilai Minimal','Status','Soal Terhubung','Peserta'];
        break;

    case 'nilai':
        $period_id = (int)($_GET['periode'] ?? 0);
        $class_id = (int)($_GET['kelas'] ?? 0);
        $subject_id = (int)($_GET['mapel'] ?? 0);
        $where = [];
        $types = '';
        $args = [];
        if ($period_id > 0) { $where[] = 'e.period_id=?'; $types .= 'i'; $args[] = $period_id; }
        if ($class_id > 0) { $where[] = 'e.class_id=?'; $types .= 'i'; $args[] = $class_id; }
        if ($subject_id > 0) { $where[] = 'e.subject_id=?'; $types .= 'i'; $args[] = $subject_id; }
        $where_sql = $where ? 'WHERE '.implode(' AND ', $where) : '';
        $rows = all("SELECT st.nisn, st.nama_lengkap, c.nama_kelas, s.nama_mapel,
                            e.judul_ujian, e.tanggal_ujian, p.nama_periode,
                            g.automatic_score, g.manual_score, g.final_score, g.status
                     FROM grades g
                     JOIN students st ON st.id=g.student_id
                     JOIN exams e ON e.id=g.exam_id
                     JOIN exam_periods p ON p.id=e.period_id
                     JOIN subjects s ON s.id=e.subject_id
                     JOIN classes c ON c.id=e.class_id
                     $where_sql
                     ORDER BY e.tanggal_ujian DESC, c.nama_kelas, s.nama_mapel, st.nama_lengkap", $types, ...$args);
        $columns = ['No','NISN','Nama Siswa','Kelas','Mata Pelajaran','Periode','Ujian','Tanggal',
                    'Nilai Otomatis','Nilai Manual','Nilai Akhir','Status'];
        break;

    case 'penugasan_guru':
        $year = trim((string)($_GET['tahun'] ?? ''));
        if ($year === '') {
            $setting = one("SELECT setting_value FROM settings WHERE setting_key='academic_year' LIMIT 1");
            $year = trim((string)($setting['setting_value'] ?? ''));
            if ($year === '') $year = date('Y') . '/' . (date('Y') + 1);
        }
        $rows = all("SELECT t.nip, t.nama_lengkap, tc.academic_year,
                            COUNT(DISTINCT tc.id) AS jumlah_kelas,
                            GROUP_CONCAT(DISTINCT c.nama_kelas ORDER BY c.tingkat, c.nama_kelas SEPARATOR ', ') AS daftar_kelas,
                            (SELECT GROUP_CONCAT(DISTINCT s2.nama_mapel ORDER BY s2.nama_mapel SEPARATOR ', ') FROM teacher_subjects ts2 JOIN subjects s2 ON s2.id=ts2.subject_id WHERE ts2.teacher_id=t.id AND ts2.academic_year=? AND s2.status='aktif') AS daftar_mapel
                     FROM teacher_classes tc
                     JOIN teachers t ON t.id=tc.teacher_id
                     JOIN users u ON u.id=t.user_id
                     JOIN classes c ON c.id=tc.class_id
                     WHERE tc.academic_year=? AND u.status='aktif' AND c.status='aktif'
                     GROUP BY t.id, t.nip, t.nama_lengkap, tc.academic_year
                     ORDER BY t.nama_lengkap", 'ss', $year, $year);
        $columns = ['No','NIP','Nama Guru','Tahun Pelajaran','Mata Pelajaran','Kelas yang Ditugaskan','Jumlah Kelas'];
        break;
}

$school = one("SELECT setting_value FROM settings WHERE setting_key='school_name'");
$school_name = $school['setting_value'] ?? 'CBT Al Madani';

function cell_value($type, $row, $i) {
    switch ($type) {
        case 'guru':
            return [$i, $row['nip'], $row['nama_lengkap'], $row['jenis_kelamin'], $row['no_hp'],
                    $row['email'], $row['username'], $row['status']];
        case 'siswa':
            return [$i, $row['nisn'], $row['nama_lengkap'], $row['jenis_kelamin'], $row['no_hp'],
                    $row['email'], $row['username'], $row['status']];
        case 'kelas':
            return [$i, $row['nama_kelas'], $row['tingkat'], $row['keterangan'], $row['status']];
        case 'mapel':
            return [$i, $row['kode_mapel'], $row['nama_mapel'], $row['keterangan'], $row['status']];
        case 'anggota':
            return [$i, $row['nama_kelas'], $row['academic_year'], $row['nisn'],
                    $row['nama_lengkap'], $row['jenis_kelamin'], $row['status_anggota']];
        case 'periode':
            return [$i, $row['nama_periode'], $row['tahun_pelajaran'], $row['semester'],
                    $row['tanggal_mulai'], $row['tanggal_selesai'], $row['status'], $row['keterangan']];
        case 'jadwal':
            return [$i, $row['tanggal_ujian'], $row['jam_mulai'], $row['jam_selesai'],
                    $row['judul_ujian'], $row['nama_mapel'], $row['nama_kelas'], $row['guru'],
                    $row['nama_periode'], $row['status']];
        case 'ujian':
            return [$i, $row['judul_ujian'], $row['nama_periode'], $row['nama_mapel'],
                    $row['nama_kelas'], $row['guru'], $row['jenis_ujian'], $row['tanggal_ujian'],
                    $row['durasi_menit'], $row['jumlah_soal'], $row['nilai_minimal'], $row['status'],
                    $row['soal_terhubung'], $row['peserta']];
        case 'nilai':
            return [$i, $row['nisn'], $row['nama_lengkap'], $row['nama_kelas'], $row['nama_mapel'],
                    $row['nama_periode'], $row['judul_ujian'], $row['tanggal_ujian'], $row['automatic_score'],
                    $row['manual_score'], $row['final_score'], $row['status']];
        case 'penugasan_guru':
            return [$i, $row['nip'], $row['nama_lengkap'], $row['academic_year'],
                    $row['daftar_mapel'], $row['daftar_kelas'], $row['jumlah_kelas']];
    }
    return [];
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($report['title']) ?></title>
<style>
@page { size: A4 landscape; margin: 12mm; }
* { box-sizing: border-box; }
body { font-family: Arial, Helvetica, sans-serif; color:#111; margin:0; font-size:11px; }
.header { text-align:center; margin-bottom:16px; }
.header h2 { margin:0 0 4px; font-size:18px; }
.header h3 { margin:0 0 4px; font-size:15px; }
.header p { margin:0; font-size:11px; }
.meta { margin-bottom:10px; display:flex; justify-content:space-between; }
table { width:100%; border-collapse:collapse; }
th, td { border:1px solid #555; padding:5px 6px; vertical-align:top; }
th { background:#eee; text-align:center; }
.no-print { margin-bottom:12px; }
button { padding:7px 12px; cursor:pointer; }
.footer { margin-top:16px; text-align:right; font-size:10px; }
@media print { .no-print { display:none !important; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">Cetak</button>
    <button onclick="window.close()">Tutup</button>
</div>

<div class="header">
    <h2><?= e($school_name) ?></h2>
    <h3><?= e($report['title']) ?></h3>
    <?php if ($type === 'penugasan_guru'): ?>
        <p>Tahun Pelajaran: <?=e($year)?></p>
    <?php endif; ?>
    <p>Dicetak: <?= date('d-m-Y H:i') ?></p>
</div>

<table>
    <thead>
        <tr>
            <?php foreach ($columns as $c): ?>
                <th><?= e($c) ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="<?= count($columns) ?>" style="text-align:center">Tidak ada data.</td></tr>
    <?php else: ?>
        <?php $i=1; foreach ($rows as $row): ?>
            <tr>
                <?php foreach (cell_value($type, $row, $i++) as $value): ?>
                    <td><?= e($value ?? '-') ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<div class="footer">
    CBT Al Madani
</div>

<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 400);
});
</script>
</body>
</html>
