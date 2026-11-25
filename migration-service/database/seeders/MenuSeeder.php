<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    private string $datetime;

    public function run(): void
    {
        $this->datetime = date('Y-m-d H:i:s');

        // --- Menus ---
        $berandaId = $this->upsertMenu([
            'title' => 'Beranda',
            'slug' => 'beranda',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 1,
            'is_show_front' => true,
        ]);

        $tentangImcId = $this->upsertMenu([
            'title' => 'Tentang IMC',
            'slug' => 'tentang-imc',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => true,
            'order' => 2,
            'is_show_front' => true,
            'is_show_side_menu' => true,
        ]);

        $proyekId = $this->upsertMenu([
            'title' => 'Proyek Kolaborasi',
            'slug' => 'proyek-kolaborasi',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 3,
            'is_show_front' => true,
        ]);

        // $hasilId = $this->upsertMenu([
        //     'title' => 'Hasil Kolaborasi',
        //     'slug' => 'hasil-kolaborasi',
        //     'is_active' => 1,
        //     'is_dedicated' => 1,
        //     'has_sub' => false,
        //     'order' => 4,
        //     'is_show_front' => true,
        // ]);

        $showcaseId = $this->upsertMenu([
            'title' => 'Showcase',
            'slug' => 'showcase',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 5,
            'is_show_front' => true,
        ]);

        $agendaId = $this->upsertMenu([
            'title' => 'Agenda',
            'slug' => 'agenda',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 6,
            'is_show_front' => true,
        ]);

        $beritaId = $this->upsertMenu([
            'title' => 'Berita dan Kegiatan',
            'slug' => 'berita-dan-kegiatan',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 7,
            'is_show_front' => true,
        ]);

        $kegiatanId = $this->upsertMenu([
            'title' => 'Kegiatan',
            'slug' => 'kegiatan',
            'is_active' => 1,
            'is_dedicated' => 1,
            'has_sub' => false,
            'order' => 7,
            'is_show_front' => true,
        ]);

        // --- Content records for non-Beranda, non-TentangIMC menus ---
        $this->upsertContentRecord('App\Models\Menu', $proyekId, 'project');
        // $this->upsertContentRecord('App\Models\Menu', $hasilId, 'project'); takeout karena sama dgn showcase
        $this->upsertContentRecord('App\Models\Menu', $showcaseId, 'showcase');
        $this->upsertContentRecord('App\Models\Menu', $agendaId, 'agenda');
        $this->upsertContentRecord('App\Models\Menu', $beritaId, 'publication');
        $this->upsertContentRecord('App\Models\Menu', $kegiatanId, 'publication');

        // --- Tentang IMC sub-menus ---
        $this->createTentangImcSubMenus($tentangImcId);

        // --- Beranda sections ---
        $this->createBerandaSections($berandaId);
    }

    /**
     * Insert or update a menu by its unique slug.
     */
    private function upsertMenu(array $data): int
    {
        $existing = DB::table('menus')->where('slug', $data['slug'])->first();

        $data['updated_at'] = $this->datetime;

        if ($existing) {
            DB::table('menus')->where('id', $existing->id)->update($data);

            return $existing->id;
        }

        $data['created_at'] = $this->datetime;

        return DB::table('menus')->insertGetId($data);
    }

    /**
     * Insert or update a sub_menu by its unique (menu_id, slug) combination.
     */
    private function upsertSubMenu(array $data): int
    {
        $existing = DB::table('sub_menus')
            ->where('menu_id', $data['menu_id'])
            ->where('slug', $data['slug'])
            ->first();

        $data['updated_at'] = $this->datetime;

        if ($existing) {
            DB::table('sub_menus')->where('id', $existing->id)->update($data);

            return $existing->id;
        }

        $data['created_at'] = $this->datetime;

        return DB::table('sub_menus')->insertGetId($data);
    }

    /**
     * Insert or update the Content record attached to a given parent (Menu/SubMenu).
     */
    private function upsertContentRecord(string $parentType, int $parentId, string $type, array $extra = []): void
    {
        $layout = DB::table('ms_layout')->where('type', $type)->first();

        $existing = DB::table('contents')
            ->where('parent_type', $parentType)
            ->where('parent_id', $parentId)
            ->first();

        $payload = array_merge([
            'parent_type' => $parentType,
            'parent_id' => $parentId,
            'type' => $type,
            'layout_id' => $layout?->id,
            'is_section' => false,
            'is_show_tag' => true,
            'is_accessible' => true,
            'updated_at' => $this->datetime,
        ], $extra);

        if ($existing) {
            DB::table('contents')->where('id', $existing->id)->update($payload);

            return;
        }

        $payload['created_at'] = $this->datetime;
        DB::table('contents')->insert($payload);
    }

    private function createTentangImcSubMenus(int $tentangImcId): void
    {
        $subMenus = [
            ['title' => 'Profil IMC', 'slug' => 'profil-imc', 'order' => 1, 'type' => 'image_carousel', 'has_additional_text' => true],
            ['title' => 'Tugas dan Fungsi', 'slug' => 'tugas-dan-fungsi', 'order' => 2, 'type' => 'image_carousel', 'has_additional_text' => true],
            ['title' => 'Visi dan Misi', 'slug' => 'visi-dan-misi', 'order' => 3, 'type' => 'image_carousel', 'has_additional_text' => true],
            ['title' => 'Sejarah IMC', 'slug' => 'sejarah-imc', 'order' => 4, 'type' => 'image_carousel', 'has_additional_text' => true],
            ['title' => 'Struktur Organisasi', 'slug' => 'struktur-organisasi', 'order' => 5, 'type' => 'organizational_structure'],
            ['title' => 'Layanan Kami', 'slug' => 'layanan-kami', 'order' => 6, 'type' => 'image_carousel', 'has_additional_text' => true],
            ['title' => 'Kontak Kami', 'slug' => 'kontak-kami', 'order' => 7, 'type' => 'text'],
        ];

        foreach ($subMenus as $subMenuData) {
            $subMenuId = $this->upsertSubMenu([
                'menu_id' => $tentangImcId,
                'title' => $subMenuData['title'],
                'slug' => $subMenuData['slug'],
                'order' => $subMenuData['order'],
                'has_child' => false,
                'is_active' => true,
                'is_show_side_menu' => true,
            ]);

            $this->upsertContentRecord('App\Models\SubMenu', $subMenuId, $subMenuData['type'], [
                'is_show_home' => false,
                'has_additional_text' => $subMenuData['has_additional_text'] ?? false,
            ]);
        }
    }

    private function createBerandaSections(int $berandaId): void
    {
        $sections = [
            ['title' => 'Hero', 'type' => 'hero_carousel', 'description' => '', 'order' => 1],
            ['title' => 'Layanan Unggulan', 'type' => 'image_link', 'description' => 'Solusi terpadu dari pengembangan konsep hingga produksi massal yang siap bersaing di pasar.', 'order' => 2],
            ['title' => 'Proyek Kolaborasi & Manufaktur', 'type' => 'consume', 'description' => 'Sinergi riset, rekayasa industri, dan pengembangan komponen utama mesin manufaktur yang diproduksi oleh talenta nasional.', 'order' => 3],
            ['title' => 'Showcase Teknologi & Hasil Karya Manufaktur', 'type' => 'consume', 'description' => 'Eksplorasi prototipe, mesin hasil rekkayasa balik (reverse engineering), dan proyek kolaborasi teknologi karya anak bangsa binaan Indonesia Manufacturing Center (IMC)', 'order' => 4],
            ['title' => 'Bagaimana Ekosistem IMC Bekerja untuk Industri?', 'type' => 'image_link', 'description' => 'Indonesia Manufacturing Center (IMC) adalah jembatan akselerasi teknologi industri yang mendukung percepatan kemandirian mesin dan alat rekayasa manufaktur nasional melalui kolaborasi terstruktur akademisi, riset asosiasi, dan pelaku industri.', 'order' => 5],
            ['title' => 'Mitra', 'type' => 'image_link', 'description' => '', 'order' => 6],
        ];

        foreach ($sections as $section) {
            $existing = DB::table('contents')
                ->where('parent_type', 'App\Models\Menu')
                ->where('parent_id', $berandaId)
                ->where('is_section', true)
                ->where('section_title', $section['title'])
                ->first();

            $payload = [
                'parent_type' => 'App\Models\Menu',
                'parent_id' => $berandaId,
                'section_title' => $section['title'],
                'type' => $section['type'],
                'order' => $section['order'],
                'section_description' => $section['description'],
                'is_section' => true,
                'is_show_home' => true,
                'is_show_tag' => false,
                'is_accessible' => true,
                'updated_at' => $this->datetime,
            ];

            if ($existing) {
                DB::table('contents')->where('id', $existing->id)->update($payload);
                continue;
            }

            $payload['created_at'] = $this->datetime;
            DB::table('contents')->insert($payload);
        }
    }
}