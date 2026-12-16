# Pembaruan Modul Guru CBT Al Madani

Pembaruan ini menambahkan alur kerja guru tanpa mengubah struktur tabel database yang sudah ada.

## Fitur Guru

- Dashboard guru menampilkan identitas guru, jumlah kelas, mapel, ujian mendatang, dan ujian aktif.
- Kelas Saya menampilkan kelas yang berasal dari `teacher_classes`.
- Bank Soal untuk:
  - Pilihan Ganda
  - Pilihan Ganda Kompleks
  - Menjodohkan
  - Benar/Salah
  - Isian
- Guru menentukan skor setiap soal.
- Soal dapat dipilih/ditambahkan ke ujian yang ditugaskan kepada guru.
- Skor dapat diberi override khusus pada sebuah ujian.
- Ujian Reguler, Remedial, dan Susulan menggunakan jadwal yang ditugaskan oleh admin.
- Koreksi otomatis dan pembentukan nilai otomatis.
- Nilai manual dapat dimasukkan guru dan menjadi nilai akhir bila diisi.
- Nilai dapat dikirim ke admin dan status kirim dapat dibatalkan.

## Catatan

Database sudah memiliki tabel `questions`, `question_options`, `exam_questions`, `student_answers`, dan `grades`, sehingga tidak diperlukan SQL migration tambahan untuk fitur ini.

Untuk remedial/susulan, admin membuat jadwal pada **Jadwal Ujian** dengan jenis `remedial` atau `susulan`, lalu guru membuka menu **Remedial & Susulan** dan memilih soal untuk jadwal tersebut.
