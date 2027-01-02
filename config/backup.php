<?php

return [

    /*
    | Lokasi berkas backup. Berada di storage/app, yang tidak ikut Git.
    | Jangan pernah memindahkannya ke folder public atau ke repositori.
    */
    'directory' => storage_path('app/backups'),

    /*
    | Jumlah backup terbaru yang disimpan. Yang lebih lama dihapus otomatis.
    */
    'keep' => (int) env('BACKUP_KEEP', 14),

    /*
    | Lokasi program mysqldump. Bila tidak ada di PATH (umum di Windows + Laragon),
    | isi di .env, contoh:
    | MYSQLDUMP_PATH="C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe"
    */
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),

];
