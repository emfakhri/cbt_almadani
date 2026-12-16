# CBT Al Madani - Paket Perbaikan

## Instalasi XAMPP
1. Salin folder `cbt_almadani` ke `C:/xampp/htdocs/`.
2. Aktifkan Apache dan MySQL.
3. Pastikan extension PHP `mysqli` aktif di `php.ini`, lalu restart Apache.
4. Buka phpMyAdmin dan import `database/cbt_almadani.sql`.
5. Buka `http://localhost/cbt_almadani/`.

## Akun awal
- Username: `admin`
- Password: `password`

## Perbaikan yang sudah dilakukan
- Mengisi 95 file PHP yang sebelumnya 0 byte dengan modul/handler aman.
- Memperbaiki layout wrapper dan path asset.
- Memperbaiki hash password admin agar `password_verify()` menerima password `password`.
- Menyediakan CRUD dasar Guru, Siswa, Kelas, Mapel, dan Periode.
- Menyediakan alur dasar siswa melihat ujian, mengerjakan, dan mengirim jawaban.
- Menambahkan helper database, session, auth, layout, flash message, dan sanitasi output.

## Catatan
Paket sumber awal kehilangan implementasi pada banyak modul. Paket ini memulihkan aplikasi menjadi MVP yang bisa dijalankan, tetapi fitur CBT lanjutan seperti timer real-time, auto-grading semua tipe soal, randomisasi soal/jawaban, import Excel, dan laporan PDF penuh masih perlu pengembangan lanjutan.
