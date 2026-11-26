<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KegiatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menuKegiatan = DB::table('menus')->where('slug', '=', 'kegiatan')->first();
        if (!$menuKegiatan) {
            echo "menu kegiatan tidak ditemukan" , PHP_EOL;
            return;
        }

        $content = DB::table('contents')
        ->where('parent_type', '=', Menu::class)
        ->where('parent_id', '=', $menuKegiatan->id)->first();
        if (!$content) {
            echo "content tidak ditemukan" , PHP_EOL;
            return;
        }

        $layout = DB::table('ms_layout')->where('type', '=', 'publication_detail')->first();
        if (!$layout) {
            echo "layout publication_detail tidak ditemukan" , PHP_EOL;
            return;
        }

        $path = database_path('seeders/data/kegiatan.json');

        if (! file_exists($path)) {
            $this->command->error("File tidak ditemukan: {$path}");
            return;
        }

        $json = file_get_contents($path);
        $data_kegiatan = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->command->error('JSON tidak valid: ' . json_last_error_msg());
            return;
        }

        $total_kegiatan = count($data_kegiatan['data']);
        $jumlah_ditambahkan = 0;
        $jumlah_dilewati = 0;
        $jumlah_gagal = 0;
        $daftar_gagal = [];

        foreach ($data_kegiatan['data'] as $kegiatan) {
            $existingKegiatan = DB::table('content_detail_publications')
                ->where('content_id', '=', $content->id)
                ->where('title', '=', $kegiatan['title'])
                ->first();

            if ($existingKegiatan) {
                echo "Kegiatan '{$kegiatan['title']}' sudah ada, dilewati." , PHP_EOL;
                $jumlah_dilewati++;
                continue;
            }

            $makeSlug = Str::slug($kegiatan['title']);

            try {
                DB::table('content_detail_publications')->insert([
                    'content_id' => $content->id,
                    'title' => $kegiatan['title'],
                    'slug' => $makeSlug,
                    'headline' => '',
                    'description' => $kegiatan['content'] ?? null,
                    'is_publicated' => true,
                    'publish_date' => $kegiatan['publish_date'],
                    'layout_id' => $layout->id,
                    'created_by' => 'Superadmin',
                    'updated_by' => 'Superadmin',
                    'created_at' => $kegiatan['created_at'],
                    'updated_at' => $kegiatan['updated_at'],
                ]);
                $jumlah_ditambahkan++;
            } catch (\Throwable $e) {
                $jumlah_gagal++;
                $daftar_gagal[] = $kegiatan['title'] . ' => ' . $e->getMessage();
                echo "Gagal menambahkan kegiatan '{$kegiatan['title']}': {$e->getMessage()}" , PHP_EOL;
            }
        }

        echo PHP_EOL;
        echo "=== Ringkasan Seeder Kegiatan ===" , PHP_EOL;
        echo "Total data di JSON   : {$total_kegiatan}" , PHP_EOL;
        echo "Berhasil ditambahkan : {$jumlah_ditambahkan}" , PHP_EOL;
        echo "Dilewati (sudah ada) : {$jumlah_dilewati}" , PHP_EOL;
        echo "Gagal                : {$jumlah_gagal}" , PHP_EOL;

        if ($jumlah_gagal > 0) {
            echo PHP_EOL . "Detail yang gagal:" , PHP_EOL;
            foreach ($daftar_gagal as $gagal) {
                echo "- {$gagal}" , PHP_EOL;
            }
        }

        // sanity check: total harus sama dengan jumlah ditambahkan + dilewati + gagal
        $terhitung = $jumlah_ditambahkan + $jumlah_dilewati + $jumlah_gagal;
        if ($terhitung !== $total_kegiatan) {
            echo PHP_EOL . "PERINGATAN: jumlah terhitung ({$terhitung}) tidak cocok dengan total data ({$total_kegiatan})" , PHP_EOL;
        }
    }
}