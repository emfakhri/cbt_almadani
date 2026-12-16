# Fitur Buat Banyak Soal - Tipe Berbeda per Nomor

Form `guru/soal/bulk.php` sekarang dapat membuat maksimal 50 soal dalam satu halaman.

## Cara kerja
- Pilih jumlah: 10, 20, 30, 40, atau 50 soal.
- Pilih mata pelajaran dan kelas sekali.
- Pilih **Tipe Awal Soal** sebagai tipe awal semua nomor.
- Setelah soal ditampilkan, setiap nomor memiliki dropdown **Tipe Soal** sendiri.
- Guru bebas mencampur tipe dalam satu batch, misalnya:
  - No. 1 Pilihan Ganda
  - No. 2 Benar/Salah
  - No. 3 Isian
  - No. 4 Pilihan Ganda Kompleks
  - No. 5 Menjodohkan
  - dan seterusnya sampai No. 50.
- Klik **Simpan Semua Soal** satu kali.

## Database
Tidak ada perubahan struktur database. Tipe per nomor disimpan pada kolom `questions.type` masing-masing soal.
