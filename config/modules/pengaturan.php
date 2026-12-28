<?php

return [
    'title' => 'Pengaturan', 'icon' => 'settings', 'color' => 'bg-modul-abu', 'order' => 70, 'pinned' => true,
    'about' => 'Pengguna, hak akses, dan riwayat perubahan.',
    'links' => [
        ['Pengguna', 'users', 'users.manage', 'pengguna'],
        ['Hak akses', 'roles', 'users.manage', 'hak-akses'],
        ['Riwayat perubahan', 'audit', 'audit_logs.view', 'riwayat'],
    ],
];
