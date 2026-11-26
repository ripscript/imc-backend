<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MsKategoriPerusahaanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $kategori = [
            'Technology',
            'Health',
            'Molding',
            'Alat Berat',
            'Penunjang Migas',
            'Alat Kesehatan',
            'Mesin Perkakas',
            'Alat Mesin Perindustrian',
            'Pembangkit & Transmisi',
            'Makanan',
            'Minuman',
            'Medis',
            'Mesin',
            'Elektronik',
            'Kendaraan',
            'Alat Laboratorium & Bahan Kimia',
            'Kategori Lainnya',
            'Komponen Permesinan',
            'Pembangkit Listrik',
            'Alat Mesin Pertanian',
            'Katup',
            'Pompa',
        ];

        foreach ($kategori as $name) {
            DB::table('ms_kategori_perusahaan')->updateOrInsert(
                ['name' => $name],
                [
                    'is_active' => true,
                    'created_by' => 'seeder',
                    'updated_by' => 'seeder',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
