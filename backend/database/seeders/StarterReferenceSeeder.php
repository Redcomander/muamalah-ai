<?php

namespace Database\Seeders;

use App\Modules\Academic\Course;
use App\Modules\Knowledge\CourseReference;
use Illuminate\Database\Seeder;

final class StarterReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::where('slug', 'dasar-fiqh-muamalah')->firstOrFail();

        CourseReference::firstOrCreate(
            ['course_id' => $course->id, 'slug' => 'panduan-contoh-akad', 'version' => 'v1'],
            [
                'title' => 'Panduan latihan: memperjelas pesanan buku',
                'attribution' => 'Muamalah AI',
                'source_type' => 'original_practice_note',
                'reference_tier' => CourseReference::SECONDARY_STUDY,
                'locator' => 'Contoh latihan: memesan buku',
                'rights_note' => 'Materi latihan asli untuk ditampilkan dalam purwarupa.',
                'provenance' => 'Catatan latihan internal Muamalah AI; bukan publikasi ilmiah atau sumber fatwa.',
                'access_level' => CourseReference::EXCERPT,
                'excerpt' => 'Dalam contoh pemesanan buku, judul dan harga sudah disepakati. Waktu pengambilan belum ditentukan dan perlu diperjelas.',
                'published_at' => now(),
            ],
        );
    }
}
