# Perbaikan Penugasan Guru ke Kelas

Fitur ini memperbaiki menu **Kelas Saya** pada akun Guru.

## Cara menggunakan

1. Login sebagai **Admin**.
2. Buka menu **Penugasan Guru** atau menu **Guru** lalu klik tombol **Kelas** pada guru yang ingin diatur.
3. Pilih guru.
4. Pastikan tahun pelajaran sesuai, misalnya `2026/2027`.
5. Centang semua kelas yang diajar guru tersebut.
6. Klik **Simpan Penugasan**.
7. Login sebagai guru tersebut.
8. Buka **Kelas Saya**. Kelas yang ditugaskan akan tampil.

## Catatan

- Penugasan disimpan pada tabel `teacher_classes`.
- Data penugasan dipisahkan berdasarkan `academic_year`.
- Menu Guru hanya menampilkan kelas pada **tahun pelajaran aktif** yang ada di tabel `settings` dengan `setting_key = 'academic_year'`.
- Jika siswa dikelola per tahun pelajaran, halaman detail Kelas Saya juga hanya menampilkan siswa pada tahun pelajaran aktif.
- Tidak perlu membuat tabel baru karena project sudah memiliki tabel `teacher_classes`.

## Rekap Penugasan Guru

Halaman `admin/penugasan_guru/index.php` sekarang juga menampilkan daftar guru yang sudah memiliki penugasan pada tahun pelajaran yang dipilih, lengkap dengan kelas yang ditugaskan dan jumlah kelas.

Tersedia tombol **Cetak Rekap** yang membuka `admin/cetak.php?type=penugasan_guru&tahun=...` untuk mencetak rekap penugasan guru.
