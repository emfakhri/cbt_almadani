-- Jalankan file ini SEKALI jika database cbt_almadani sudah terlanjur dibuat.
-- Fitur ini dipakai untuk menampilkan siapa yang sedang login/online.

ALTER TABLE `users`
    ADD COLUMN `last_activity` DATETIME NULL AFTER `last_login`;
