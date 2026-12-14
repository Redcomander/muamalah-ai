<?php

return [
    'dasar-fiqh-muamalah' => [
        'mengenali-unsur-akad' => [
            'revision' => 'unsur-akad-v1',
            'questions' => [
                'ketentuan' => [
                    'competency' => 'mengenali-ketentuan-akad',
                    'prompt' => 'Dalam contoh pemesanan buku, apa yang belum disepakati?',
                    'choices' => ['A' => 'Judul buku', 'B' => 'Harga buku', 'C' => 'Waktu pengambilan'],
                    'correct' => 'C',
                    'explanation' => 'Judul dan harga sudah jelas. Waktu pengambilan masih perlu disepakati.',
                ],
                'klarifikasi' => [
                    'competency' => 'memperjelas-ketentuan-akad',
                    'prompt' => 'Pertanyaan mana yang membantu Rani memperjelas pesanan?',
                    'choices' => ['A' => 'Kapan buku dapat saya ambil?', 'B' => 'Apa warna meja toko?', 'C' => 'Siapa pelanggan sebelumnya?'],
                    'correct' => 'A',
                    'explanation' => 'Pertanyaan tentang waktu pengambilan langsung membahas ketentuan yang belum jelas.',
                ],
            ],
        ],
    ],
];
