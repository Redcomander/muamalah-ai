<?php

return [
    'dasar-fiqh-muamalah' => [
        'mengenali-unsur-akad' => [
            'revision' => 'competency-unsur-akad-v1',
            'questions' => [
                'ketentuan' => [
                    'prompt' => 'Nisa dan penjual sudah sepakat tentang jenis kain dan harga. Penjual belum menyebut kapan kain dikirim. Ketentuan apa yang masih perlu diperjelas?',
                    'choices' => ['A' => 'Jenis kain', 'B' => 'Waktu pengiriman', 'C' => 'Harga kain'],
                    'correct' => 'B',
                    'explanation' => 'Jenis dan harga sudah disepakati dalam skenario. Waktu pengiriman belum ditentukan.',
                    'competency' => 'mengenali-ketentuan-akad',
                    'competency_label' => 'Mengenali ketentuan akad',
                ],
                'klarifikasi' => [
                    'prompt' => 'Pertanyaan mana yang langsung memperjelas waktu pengiriman kain?',
                    'choices' => ['A' => 'Apakah ada jenis kain lain?', 'B' => 'Di mana kain diproduksi?', 'C' => 'Kapan kain akan dikirim?'],
                    'correct' => 'C',
                    'explanation' => 'Menanyakan kapan barang dikirim langsung membahas ketentuan yang masih belum jelas.',
                    'competency' => 'memperjelas-ketentuan-akad',
                    'competency_label' => 'Memperjelas ketentuan akad',
                ],
            ],
        ],
    ],
];
