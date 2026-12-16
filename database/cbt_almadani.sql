-- ============================================================
-- CBT AL MADANI
-- Database : cbt_almadani
-- Versi    : 1.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS `cbt_almadani`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `cbt_almadani`;

SET FOREIGN_KEY_CHECKS = 0;


-- ============================================================
-- HAPUS TABEL LAMA
-- ============================================================

DROP TABLE IF EXISTS `student_answers`;
DROP TABLE IF EXISTS `grades`;
DROP TABLE IF EXISTS `exam_participants`;
DROP TABLE IF EXISTS `exam_questions`;
DROP TABLE IF EXISTS `question_options`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `exam_period_students`;
DROP TABLE IF EXISTS `exam_periods`;
DROP TABLE IF EXISTS `teacher_subjects`;
DROP TABLE IF EXISTS `teacher_classes`;
DROP TABLE IF EXISTS `class_students`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `settings`;


-- ============================================================
-- 1. SETTINGS
-- Pengaturan sekolah
-- ============================================================

CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,

    `setting_key` VARCHAR(100) NOT NULL,

    `setting_value` TEXT NULL,

    `description` VARCHAR(255) NULL,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_settings_key`
        (`setting_key`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


INSERT INTO `settings`
(
    `setting_key`,
    `setting_value`,
    `description`
)
VALUES
(
    'school_name',
    'Madrasah Al Madani',
    'Nama sekolah/madrasah'
),
(
    'school_address',
    '',
    'Alamat sekolah/madrasah'
),
(
    'school_phone',
    '',
    'Nomor telepon sekolah/madrasah'
),
(
    'school_logo',
    'logo.png',
    'Nama file logo sekolah'
),
(
    'academic_year',
    '2026/2027',
    'Tahun pelajaran aktif'
);


-- ============================================================
-- 2. USERS
-- Akun login semua pengguna
-- ============================================================

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `username` VARCHAR(50) NOT NULL,

    `password` VARCHAR(255) NOT NULL,

    `role` ENUM(
        'admin',
        'guru',
        'siswa'
    ) NOT NULL,

    `status` ENUM(
        'aktif',
        'nonaktif'
    ) NOT NULL DEFAULT 'aktif',

    `last_login` DATETIME NULL,

    `last_activity` DATETIME NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_users_username`
        (`username`),

    KEY `idx_users_role`
        (`role`),

    KEY `idx_users_status`
        (`status`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- ADMIN AWAL
--
-- Username : admin
-- Password : password
--
-- Password ini hanya untuk pengujian awal.
-- ============================================================

INSERT INTO `users`
(
    `username`,
    `password`,
    `role`,
    `status`
)
VALUES
(
    'admin',
    '$2y$12$/PMtMUBZAujmgrfrRMq2cOAuUvJ9PXFUptR21CKV/pILq5jy7L6/S',
    'admin',
    'aktif'
);


-- ============================================================
-- 3. TEACHERS
-- Data guru
-- ============================================================

CREATE TABLE `teachers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `user_id` BIGINT UNSIGNED NOT NULL,

    `nip` VARCHAR(30) NULL,

    `nama_lengkap` VARCHAR(150) NOT NULL,

    `jenis_kelamin` ENUM(
        'L',
        'P'
    ) NULL,

    `tempat_lahir` VARCHAR(100) NULL,

    `tanggal_lahir` DATE NULL,

    `no_hp` VARCHAR(20) NULL,

    `email` VARCHAR(150) NULL,

    `alamat` TEXT NULL,

    `foto` VARCHAR(255) NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_teachers_user`
        (`user_id`),

    UNIQUE KEY `uk_teachers_nip`
        (`nip`),

    KEY `idx_teachers_nama`
        (`nama_lengkap`),

    CONSTRAINT `fk_teachers_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 4. STUDENTS
-- Data siswa
--
-- Tidak menggunakan NIS.
-- Identitas siswa menggunakan NISN.
-- ============================================================

CREATE TABLE `students` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `user_id` BIGINT UNSIGNED NOT NULL,

    `nisn` VARCHAR(30) NOT NULL,

    `nama_lengkap` VARCHAR(150) NOT NULL,

    `jenis_kelamin` ENUM(
        'L',
        'P'
    ) NULL,

    `tempat_lahir` VARCHAR(100) NULL,

    `tanggal_lahir` DATE NULL,

    `no_hp` VARCHAR(20) NULL,

    `email` VARCHAR(150) NULL,

    `alamat` TEXT NULL,

    `foto` VARCHAR(255) NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_students_user`
        (`user_id`),

    UNIQUE KEY `uk_students_nisn`
        (`nisn`),

    KEY `idx_students_nama`
        (`nama_lengkap`),

    CONSTRAINT `fk_students_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 5. CLASSES
-- Data kelas
--
-- Tidak ada jurusan.
-- ============================================================

CREATE TABLE `classes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `nama_kelas` VARCHAR(50) NOT NULL,

    `tingkat` VARCHAR(20) NOT NULL,

    `keterangan` VARCHAR(255) NULL,

    `status` ENUM(
        'aktif',
        'nonaktif'
    ) NOT NULL DEFAULT 'aktif',

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_classes_name`
        (`nama_kelas`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 6. CLASS STUDENTS
-- Penempatan siswa ke kelas
-- ============================================================

CREATE TABLE `class_students` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `class_id` BIGINT UNSIGNED NOT NULL,

    `student_id` BIGINT UNSIGNED NOT NULL,

    `academic_year` VARCHAR(20) NOT NULL,

    `is_active` TINYINT(1) NOT NULL DEFAULT 1,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_class_student_year`
    (
        `class_id`,
        `student_id`,
        `academic_year`
    ),

    KEY `idx_class_students_student`
        (`student_id`),

    KEY `idx_class_students_active`
        (`is_active`),

    CONSTRAINT `fk_class_students_class`
        FOREIGN KEY (`class_id`)
        REFERENCES `classes` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_class_students_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 7. SUBJECTS
-- Mata pelajaran
-- ============================================================

CREATE TABLE `subjects` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `kode_mapel` VARCHAR(30) NOT NULL,

    `nama_mapel` VARCHAR(100) NOT NULL,

    `keterangan` VARCHAR(255) NULL,

    `status` ENUM(
        'aktif',
        'nonaktif'
    ) NOT NULL DEFAULT 'aktif',

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_subjects_code`
        (`kode_mapel`),

    KEY `idx_subjects_name`
        (`nama_mapel`)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 8. TEACHER CLASSES
-- Guru yang mengajar kelas
-- ============================================================

CREATE TABLE `teacher_classes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `teacher_id` BIGINT UNSIGNED NOT NULL,

    `class_id` BIGINT UNSIGNED NOT NULL,

    `academic_year` VARCHAR(20) NOT NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_teacher_class_year`
    (
        `teacher_id`,
        `class_id`,
        `academic_year`
    ),

    KEY `idx_teacher_classes_class`
        (`class_id`),

    CONSTRAINT `fk_teacher_classes_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_teacher_classes_class`
        FOREIGN KEY (`class_id`)
        REFERENCES `classes` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 9. TEACHER SUBJECTS
-- Guru yang mengajar mata pelajaran
-- ============================================================

CREATE TABLE `teacher_subjects` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `teacher_id` BIGINT UNSIGNED NOT NULL,

    `subject_id` BIGINT UNSIGNED NOT NULL,

    `academic_year` VARCHAR(20) NOT NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_teacher_subject_year`
    (
        `teacher_id`,
        `subject_id`,
        `academic_year`
    ),

    KEY `idx_teacher_subjects_subject`
        (`subject_id`),

    CONSTRAINT `fk_teacher_subjects_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_teacher_subjects_subject`
        FOREIGN KEY (`subject_id`)
        REFERENCES `subjects` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 10. EXAM PERIODS
-- Periode ujian
--
-- Contoh:
-- PAS Ganjil 2026/2027
-- PAS Genap 2026/2027
-- Ujian Madrasah 2026/2027
--
-- Satu periode mempunyai satu kartu peserta per siswa.
-- ============================================================

CREATE TABLE `exam_periods` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `nama_periode` VARCHAR(150) NOT NULL,

    `tahun_pelajaran` VARCHAR(20) NOT NULL,

    `semester` ENUM(
        'ganjil',
        'genap'
    ) NULL,

    `tanggal_mulai` DATE NOT NULL,

    `tanggal_selesai` DATE NOT NULL,

    `status` ENUM(
        'draft',
        'aktif',
        'selesai',
        'nonaktif'
    ) NOT NULL DEFAULT 'draft',

    `keterangan` TEXT NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_exam_period_status`
        (`status`),

    KEY `idx_exam_period_dates`
    (
        `tanggal_mulai`,
        `tanggal_selesai`
    )
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 11. EXAM PERIOD STUDENTS
-- Peserta dalam sebuah periode ujian
--
-- INI YANG MENYIMPAN NOMOR PESERTA.
--
-- Satu siswa dapat memiliki nomor peserta berbeda
-- pada setiap periode ujian.
-- ============================================================

CREATE TABLE `exam_period_students` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `exam_period_id` BIGINT UNSIGNED NOT NULL,

    `student_id` BIGINT UNSIGNED NOT NULL,

    `nomor_peserta` VARCHAR(50) NOT NULL,

    `status` ENUM(
        'aktif',
        'nonaktif'
    ) NOT NULL DEFAULT 'aktif',

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_period_student`
    (
        `exam_period_id`,
        `student_id`
    ),

    UNIQUE KEY `uk_period_nomor_peserta`
    (
        `exam_period_id`,
        `nomor_peserta`
    ),

    KEY `idx_eps_student`
        (`student_id`),

    CONSTRAINT `fk_eps_period`
        FOREIGN KEY (`exam_period_id`)
        REFERENCES `exam_periods` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_eps_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 12. EXAMS
-- Jadwal ujian
-- ============================================================

CREATE TABLE `exams` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `period_id` BIGINT UNSIGNED NOT NULL,

    `teacher_id` BIGINT UNSIGNED NOT NULL,

    `subject_id` BIGINT UNSIGNED NOT NULL,

    `class_id` BIGINT UNSIGNED NOT NULL,

    `judul_ujian` VARCHAR(200) NOT NULL,

    `jenis_ujian` ENUM(
        'reguler',
        'remedial',
        'susulan'
    ) NOT NULL DEFAULT 'reguler',

    `tanggal_ujian` DATE NOT NULL,

    `jam_mulai` TIME NOT NULL,

    `jam_selesai` TIME NOT NULL,

    `durasi_menit` INT UNSIGNED NOT NULL,

    `jumlah_soal` INT UNSIGNED NOT NULL DEFAULT 0,

    `acak_soal` TINYINT(1) NOT NULL DEFAULT 1,

    `acak_jawaban` TINYINT(1) NOT NULL DEFAULT 1,

    `nilai_minimal` DECIMAL(5,2) NOT NULL DEFAULT 75.00,

    `status` ENUM(
        'draft',
        'aktif',
        'selesai',
        'dibatalkan'
    ) NOT NULL DEFAULT 'draft',

    `keterangan` TEXT NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_exams_period`
        (`period_id`),

    KEY `idx_exams_teacher`
        (`teacher_id`),

    KEY `idx_exams_subject`
        (`subject_id`),

    KEY `idx_exams_class`
        (`class_id`),

    KEY `idx_exams_date`
        (`tanggal_ujian`),

    KEY `idx_exams_status`
        (`status`),

    CONSTRAINT `fk_exams_period`
        FOREIGN KEY (`period_id`)
        REFERENCES `exam_periods` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT `fk_exams_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT `fk_exams_subject`
        FOREIGN KEY (`subject_id`)
        REFERENCES `subjects` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT `fk_exams_class`
        FOREIGN KEY (`class_id`)
        REFERENCES `classes` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 13. QUESTIONS
-- Bank soal guru
-- ============================================================

CREATE TABLE `questions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `teacher_id` BIGINT UNSIGNED NOT NULL,

    `subject_id` BIGINT UNSIGNED NOT NULL,

    `class_id` BIGINT UNSIGNED NOT NULL,

    `type` ENUM(
        'pilihan_ganda',
        'pilihan_ganda_kompleks',
        'menjodohkan',
        'benar_salah',
        'isian'
    ) NOT NULL,

    `question_text` LONGTEXT NOT NULL,

    `image` VARCHAR(255) NULL,

    `score` DECIMAL(8,2) NOT NULL DEFAULT 1.00,

    `explanation` TEXT NULL,

    `status` ENUM(
        'draft',
        'aktif',
        'nonaktif'
    ) NOT NULL DEFAULT 'aktif',

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_questions_teacher`
        (`teacher_id`),

    KEY `idx_questions_subject`
        (`subject_id`),

    KEY `idx_questions_class`
        (`class_id`),

    KEY `idx_questions_type`
        (`type`),

    CONSTRAINT `fk_questions_teacher`
        FOREIGN KEY (`teacher_id`)
        REFERENCES `teachers` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT `fk_questions_subject`
        FOREIGN KEY (`subject_id`)
        REFERENCES `subjects` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT `fk_questions_class`
        FOREIGN KEY (`class_id`)
        REFERENCES `classes` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 14. QUESTION OPTIONS
-- Pilihan jawaban
-- ============================================================

CREATE TABLE `question_options` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `question_id` BIGINT UNSIGNED NOT NULL,

    `option_code` VARCHAR(10) NULL,

    `option_text` LONGTEXT NOT NULL,

    `match_key` VARCHAR(50) NULL,

    `is_correct` TINYINT(1) NOT NULL DEFAULT 0,

    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (`id`),

    KEY `idx_question_options_question`
        (`question_id`),

    CONSTRAINT `fk_question_options_question`
        FOREIGN KEY (`question_id`)
        REFERENCES `questions` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 15. EXAM QUESTIONS
-- Menghubungkan soal dengan ujian
-- ============================================================

CREATE TABLE `exam_questions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `exam_id` BIGINT UNSIGNED NOT NULL,

    `question_id` BIGINT UNSIGNED NOT NULL,

    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,

    `score_override` DECIMAL(8,2) NULL,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_exam_question`
    (
        `exam_id`,
        `question_id`
    ),

    KEY `idx_exam_questions_question`
        (`question_id`),

    CONSTRAINT `fk_exam_questions_exam`
        FOREIGN KEY (`exam_id`)
        REFERENCES `exams` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_exam_questions_question`
        FOREIGN KEY (`question_id`)
        REFERENCES `questions` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 16. EXAM PARTICIPANTS
-- Status siswa dalam suatu ujian
-- ============================================================

CREATE TABLE `exam_participants` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `exam_id` BIGINT UNSIGNED NOT NULL,

    `student_id` BIGINT UNSIGNED NOT NULL,

    `started_at` DATETIME NULL,

    `finished_at` DATETIME NULL,

    `status` ENUM(
        'belum',
        'sedang',
        'selesai',
        'tidak_hadir'
    ) NOT NULL DEFAULT 'belum',

    `ip_address` VARCHAR(45) NULL,

    `user_agent` VARCHAR(500) NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_exam_participant`
    (
        `exam_id`,
        `student_id`
    ),

    KEY `idx_participant_student`
        (`student_id`),

    KEY `idx_participant_status`
        (`status`),

    CONSTRAINT `fk_exam_participants_exam`
        FOREIGN KEY (`exam_id`)
        REFERENCES `exams` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_exam_participants_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 17. STUDENT ANSWERS
-- Jawaban siswa
-- ============================================================

CREATE TABLE `student_answers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `exam_id` BIGINT UNSIGNED NOT NULL,

    `student_id` BIGINT UNSIGNED NOT NULL,

    `question_id` BIGINT UNSIGNED NOT NULL,

    `answer_text` LONGTEXT NULL,

    `answer_data` JSON NULL,

    `is_correct` TINYINT(1) NULL,

    `score` DECIMAL(8,2) NOT NULL DEFAULT 0.00,

    `answered_at` DATETIME NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_student_exam_question`
    (
        `exam_id`,
        `student_id`,
        `question_id`
    ),

    KEY `idx_answers_student`
        (`student_id`),

    KEY `idx_answers_question`
        (`question_id`),

    CONSTRAINT `fk_student_answers_exam`
        FOREIGN KEY (`exam_id`)
        REFERENCES `exams` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_student_answers_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_student_answers_question`
        FOREIGN KEY (`question_id`)
        REFERENCES `questions` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 18. GRADES
-- Nilai siswa
-- ============================================================

CREATE TABLE `grades` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `exam_id` BIGINT UNSIGNED NOT NULL,

    `student_id` BIGINT UNSIGNED NOT NULL,

    `automatic_score` DECIMAL(8,2) NOT NULL DEFAULT 0.00,

    `manual_score` DECIMAL(8,2) NULL,

    `final_score` DECIMAL(8,2) NOT NULL DEFAULT 0.00,

    `status` ENUM(
        'draft',
        'terkirim',
        'dibatalkan',
        'dikunci'
    ) NOT NULL DEFAULT 'draft',

    `submitted_at` DATETIME NULL,

    `locked_at` DATETIME NULL,

    `notes` TEXT NULL,

    `created_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    `updated_at` TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uk_grade_exam_student`
    (
        `exam_id`,
        `student_id`
    ),

    KEY `idx_grades_student`
        (`student_id`),

    KEY `idx_grades_status`
        (`status`),

    CONSTRAINT `fk_grades_exam`
        FOREIGN KEY (`exam_id`)
        REFERENCES `exams` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT `fk_grades_student`
        FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- DATA AWAL
-- ============================================================

INSERT INTO `classes`
(
    `nama_kelas`,
    `tingkat`,
    `status`
)
VALUES
('VII A', 'VII', 'aktif'),
('VII B', 'VII', 'aktif'),
('VIII A', 'VIII', 'aktif'),
('VIII B', 'VIII', 'aktif'),
('IX A', 'IX', 'aktif'),
('IX B', 'IX', 'aktif');


INSERT INTO `subjects`
(
    `kode_mapel`,
    `nama_mapel`,
    `status`
)
VALUES
('MTK', 'Matematika', 'aktif'),
('IPA', 'Ilmu Pengetahuan Alam', 'aktif'),
('BIND', 'Bahasa Indonesia', 'aktif'),
('BING', 'Bahasa Inggris', 'aktif'),
('IPS', 'Ilmu Pengetahuan Sosial', 'aktif');


-- ============================================================
-- SELESAI
-- ============================================================

SET FOREIGN_KEY_CHECKS = 1;