<?php

namespace Database\Seeders;

use App\Modules\Academic\Course;
use Illuminate\Database\Seeder;

final class StarterCourseSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::firstOrCreate(['slug' => 'dasar-fiqh-muamalah'], [
            'title' => 'Dasar Fiqh Muamalah',
            'description' => 'Pelajari konsep dasar akad dan hubungkan ketentuan transaksi dengan contoh sehari-hari.',
        ]);

        $course->lessons()->firstOrCreate(['slug' => 'mengenali-unsur-akad'], [
            'title' => 'Mengenali unsur akad',
            'position' => 1,
            'published_at' => now(),
            'sections' => [
                [
                    'heading' => 'Tujuan belajar',
                    'paragraphs' => [
                        'Kenali siapa yang terlibat, apa yang disepakati, dan ketentuan yang perlu diperjelas.',
                    ],
                ],
                [
                    'heading' => 'Contoh latihan: memesan buku',
                    'paragraphs' => [
                        'Rani memesan buku dari toko kampus. Keduanya sudah menyepakati judul buku dan harga, tetapi belum menentukan waktu pengambilan.',
                        'Sebutkan ketentuan yang sudah jelas dan satu hal yang sebaiknya ditanyakan Rani sebelum menyelesaikan pesanan.',
                    ],
                ],
                [
                    'heading' => 'Refleksi',
                    'paragraphs' => [
                        'Waktu pengambilan masih perlu disepakati. Coba tulis pertanyaan yang bisa diajukan Rani kepada penjual.',
                        'Contoh ini adalah bahan latihan, bukan penilaian hukum atas suatu transaksi.',
                    ],
                ],
            ],
        ]);
    }
}
