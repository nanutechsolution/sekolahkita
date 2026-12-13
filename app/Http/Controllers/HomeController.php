<?php

namespace App\Http\Controllers;

use App\Models\Plan;

class HomeController extends Controller
{
    public function __invoke()
    {
        $plans = Plan::where('is_active', true)->orderBy('price_monthly')->get();
        if ($plans->isEmpty()) {
            $plans = collect([
                (object) ['name' => 'Dasar', 'slug' => 'dasar', 'price_monthly' => 149000, 'max_schools' => 1, 'max_students' => 250, 'features' => ['SPP & pembayaran online', 'Data induk & impor Excel', 'Portal orang tua']],
                (object) ['name' => 'Pro', 'slug' => 'pro', 'price_monthly' => 299000, 'max_schools' => 3, 'max_students' => 1000, 'features' => ['Semua Dasar', 'Presensi + notifikasi WhatsApp', 'Nilai & rapor PDF', 'Banyak sekolah dalam yayasan']],
                (object) ['name' => 'Unggulan', 'slug' => 'unggulan', 'price_monthly' => 749000, 'max_schools' => 10, 'max_students' => 5000, 'features' => ['Semua Pro', 'Dukungan prioritas', 'Audit log lengkap', 'Backup terenkripsi terjadwal']],
            ]);
        }

        return view('landing', ['plans' => $plans]);
    }
}
