<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['Dasar', 'dasar', 149000, 1, 250, ['SPP & pembayaran online', 'Data induk & impor Excel', 'Portal orang tua']],
            ['Pro', 'pro', 299000, 3, 1000, ['Semua Dasar', 'Presensi + notifikasi WhatsApp', 'Nilai & rapor PDF', 'Banyak sekolah dalam yayasan']],
            ['Unggulan', 'unggulan', 749000, 10, 5000, ['Semua Pro', 'Dukungan prioritas', 'Audit log lengkap', 'Backup terenkripsi terjadwal']],
        ];

        foreach ($plans as [$name, $slug, $price, $schools, $students, $features]) {
            Plan::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'price_monthly' => $price,
                'max_schools' => $schools,
                'max_students' => $students,
                'features' => $features,
                'is_active' => true,
            ]);
        }
    }
}
