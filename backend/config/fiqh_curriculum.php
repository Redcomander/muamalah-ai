<?php

return [
    'course' => 'dasar-fiqh-muamalah',
    'id' => 'fiqh-muamalah',
    'version' => '1.0-draft',
    'title' => 'Fiqh Muamalah',
    'units' => [
        ['id' => 'unit-1', 'title' => 'Fondasi Muamalah', 'topics' => [
            'FM-01' => 'Hak dan Pembagiannya',
            'FM-02' => 'Harta Benda dan Hak Milik',
            'FM-03' => 'Akad / Perjanjian',
        ]],
        ['id' => 'unit-2', 'title' => 'Jual Beli dan Ketentuan Transaksi', 'topics' => [
            'FM-04' => 'Akad Jual Beli dan Khiyar',
            'FM-05' => 'Akad Salam dan Istisna',
            'FM-06' => 'Riba',
        ]],
        ['id' => 'unit-3', 'title' => 'Pinjaman, Jaminan, dan Manfaat', 'topics' => [
            'FM-07' => 'Hutang Piutang (Al-Qardh)',
            'FM-08' => 'Gadai (Ar-Rahn)',
            'FM-09' => 'Sewa Menyewa (Al-Ijarah)',
        ]],
        ['id' => 'unit-4', 'title' => 'Kerja Sama dan Pengelolaan Usaha', 'topics' => [
            'FM-10' => 'Perkongsian (Syirkah)',
            'FM-11' => 'Mudharabah',
            'FM-12' => "Muzara'ah, Musaqah, dan Mukhabarah",
        ]],
    ],
    'publishedLessonMappings' => [
        'FM-03' => ['mengenali-unsur-akad'],
    ],
];
