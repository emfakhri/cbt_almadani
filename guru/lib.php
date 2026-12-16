<?php
require_once __DIR__ . '/../includes/app.php';
require_role('guru');

function guru_data() {
    static $data = null;
    if ($data !== null) return $data;
    $data = one("SELECT t.id, t.nama_lengkap, t.nip, t.user_id FROM teachers t WHERE t.user_id=?", 'i', (int)$_SESSION['user_id']);
    return $data;
}

function guru_id() {
    $g = guru_data();
    return $g ? (int)$g['id'] : 0;
}

function guru_active_academic_year() {
    static $year = null;
    if ($year !== null) return $year;
    $setting = one("SELECT setting_value FROM settings WHERE setting_key='academic_year' LIMIT 1");
    $year = trim((string)($setting['setting_value'] ?? ''));
    if ($year === '') $year = date('Y') . '/' . (date('Y') + 1);
    return $year;
}

function guru_classes() {
    $year = guru_active_academic_year();
    return all("SELECT c.id,c.nama_kelas,c.tingkat,tc.academic_year
                FROM teacher_classes tc JOIN classes c ON c.id=tc.class_id
                WHERE tc.teacher_id=? AND tc.academic_year=? AND c.status='aktif'
                ORDER BY c.tingkat,c.nama_kelas", 'is', guru_id(), $year);
}

function guru_subjects() {
    $year = guru_active_academic_year();
    return all("SELECT s.id,s.kode_mapel,s.nama_mapel,ts.academic_year
                FROM teacher_subjects ts JOIN subjects s ON s.id=ts.subject_id
                WHERE ts.teacher_id=? AND ts.academic_year=? AND s.status='aktif'
                ORDER BY s.nama_mapel", 'is', guru_id(), $year);
}

function guru_exam($id) {
    return one("SELECT e.*,s.kode_mapel,s.nama_mapel,c.nama_kelas,c.tingkat,ep.nama_periode,ep.tahun_pelajaran
                FROM exams e
                JOIN subjects s ON s.id=e.subject_id
                JOIN classes c ON c.id=e.class_id
                JOIN exam_periods ep ON ep.id=e.period_id
                WHERE e.id=? AND e.teacher_id=?", 'ii', (int)$id, guru_id());
}

function guru_question($id) {
    return one("SELECT q.*,s.nama_mapel,c.nama_kelas
                FROM questions q
                JOIN subjects s ON s.id=q.subject_id
                JOIN classes c ON c.id=q.class_id
                WHERE q.id=? AND q.teacher_id=?", 'ii', (int)$id, guru_id());
}

require_once __DIR__.'/../includes/grading.php';
