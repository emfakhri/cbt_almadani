# Perbaikan Bank Soal Guru

Perbaikan ini menambahkan tombol **Simpan & Buat Soal Berikutnya** pada halaman `guru/soal/tambah.php`.

## Cara menggunakan
1. Login sebagai Guru.
2. Buka **Bank Soal** → **Buat Soal**.
3. Isi soal nomor 1.
4. Klik **Simpan & Buat Soal Berikutnya**.
5. Soal nomor 1 disimpan, lalu form baru terbuka otomatis.
6. Mapel, kelas, dan tipe soal terakhir tetap terpilih sehingga guru tinggal mengisi soal nomor 2.
7. Ulangi untuk nomor 3, 4, 5, dan seterusnya.
8. Jika sudah selesai, klik **Simpan Soal** atau kembali ke Bank Soal.

Setiap soal tetap menjadi data terpisah di tabel `questions`, sehingga dapat dipakai kemudian pada menu **Ujian → Pilih Soal**.

Tidak diperlukan perubahan database.

## Fitur Baru: Buat Banyak Soal Sekaligus

Pada menu **Guru → Bank Soal**, tersedia tombol **Buat 10/20/30/40/50 Soal**. Guru dapat memilih mata pelajaran, kelas, tipe soal, dan jumlah 10/20/30/40/50, lalu mengisi seluruh nomor pada satu halaman dan menekan **Simpan Semua Soal** sekali saja.

Semua soal disimpan sebagai nomor soal terpisah dan menggunakan transaksi database agar tidak tersimpan setengah apabila terjadi kesalahan validasi.
