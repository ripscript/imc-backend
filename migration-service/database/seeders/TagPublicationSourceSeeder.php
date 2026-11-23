<?php

namespace Database\Seeders;

use App\Models\ContentDetailPublication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TagPublicationSourceSeeder extends Seeder
{
    /**
     * Tandai setiap publication hasil migrasi dengan tag penanda asal sumber data,
     * supaya bisa dibedakan mana yang berasal dari ILMATE dan mana dari LEGACY_IMC.
     */
    public function run(): void
    {
        $now = now();

        $result_ilmate = $this->tagPublicationsBySource([
            'label' => 'ILMATE',
            'publication_table' => 'content_detail_publications_ilmate',
            'tag_title' => 'Ditjen ILMATE',
            'now' => $now,
        ]);

        $result_legacy_imc = $this->tagPublicationsBySource([
            'label' => 'LEGACY_IMC',
            'publication_table' => 'content_detail_publications_legacy_imc',
            'tag_title' => 'Legacy IMC',
            'now' => $now,
        ]);

        dd([
            'ilmate' => $result_ilmate,
            'legacy_imc' => $result_legacy_imc,
        ]);
    }

    /**
     * Tandai semua publication yang title-nya berasal dari tabel sumber tertentu
     * dengan 1 tag tetap (dibuat dulu kalau belum ada).
     *
     * @param array{
     *   label: string,
     *   publication_table: string,
     *   tag_title: string,
     *   now: \Illuminate\Support\Carbon
     * } $config
     * @return array ringkasan hasil proses
     */
    private function tagPublicationsBySource(array $config): array
    {
        $label = $config['label'];
        $publication_table = $config['publication_table'];
        $tag_title = $config['tag_title'];
        $now = $config['now'];

        // 1. Pastikan tag penanda sumber sudah ada di ms_tags (buat kalau belum)
        $tag = DB::table('ms_tags')->where('title', '=', $tag_title)->first();

        if ($tag) {
            $tag_id = $tag->id;
        } else {
            $tag_id = DB::table('ms_tags')->insertGetId([
                'title' => $tag_title,
                'is_active' => true,
                'created_by' => 'Superadmin',
                'updated_by' => 'Superadmin',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            echo "[{$label}] Tag '{$tag_title}' belum ada, berhasil dibuat dengan id: {$tag_id}\n";
        }

        // 2. Ambil semua title publication dari tabel sumber (ilmate / legacy_imc)
        $source_titles = DB::table($publication_table)->pluck('title');

        if ($source_titles->isEmpty()) {
            echo "[{$label}] Tidak ada data publication yang tersedia di {$publication_table}.\n";
            return [
                'jumlah_publication_ditemukan' => 0,
                'jumlah_publication_tidak_ditemukan' => 0,
                'jumlah_relasi_baru' => 0,
                'jumlah_relasi_sudah_ada' => 0,
            ];
        }

        // 3. Cari publication_id di content_detail_publications berdasarkan title tersebut
        $matched_publications = DB::table('content_detail_publications')
            ->whereIn('title', $source_titles)
            ->get(['id', 'title']);

        $jumlah_publication_ditemukan = $matched_publications->count();
        $jumlah_publication_tidak_ditemukan = $source_titles->count() - $jumlah_publication_ditemukan;

        if ($jumlah_publication_tidak_ditemukan > 0) {
            $matched_titles = $matched_publications->pluck('title');
            $missing_titles = $source_titles->diff($matched_titles);
            foreach ($missing_titles as $missing_title) {
                echo "[{$label}] Publication dengan title '{$missing_title}' tidak ditemukan di content_detail_publications.\n";
            }
        }

        if ($matched_publications->isEmpty()) {
            return [
                'jumlah_publication_ditemukan' => 0,
                'jumlah_publication_tidak_ditemukan' => $jumlah_publication_tidak_ditemukan,
                'jumlah_relasi_baru' => 0,
                'jumlah_relasi_sudah_ada' => 0,
            ];
        }

        $publication_ids = $matched_publications->pluck('id');

        // 4. Cek relasi content_tags yang sudah ada untuk kombinasi publication_id + tag_id ini
        //    (preload sekaligus, bukan query per-row)
        $existing_relations = DB::table('content_tags')
            ->where('content_type', '=', ContentDetailPublication::class)
            ->where('tag_id', '=', $tag_id)
            ->whereIn('content_id', $publication_ids)
            ->pluck('content_id')
            ->flip(); // key: content_id, untuk lookup O(1) pakai isset()

        $jumlah_relasi_sudah_ada = 0;
        $relations_to_insert = [];

        foreach ($publication_ids as $publication_id) {
            if (isset($existing_relations[$publication_id])) {
                $jumlah_relasi_sudah_ada++;
                continue;
            }

            $relations_to_insert[] = [
                'content_type' => ContentDetailPublication::class,
                'content_id' => $publication_id,
                'tag_id' => $tag_id,
                'created_by' => 'Superadmin',
                'updated_by' => 'Superadmin',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($relations_to_insert)) {
            collect($relations_to_insert)->chunk(500)->each(function ($chunk) {
                DB::table('content_tags')->insert($chunk->values()->toArray());
            });
        }

        echo "[{$label}] Selesai: {$jumlah_publication_ditemukan} publication ditemukan, "
            . count($relations_to_insert) . " relasi tag baru ditambahkan, "
            . "{$jumlah_relasi_sudah_ada} sudah ada sebelumnya.\n";

        return [
            'jumlah_publication_ditemukan' => $jumlah_publication_ditemukan,
            'jumlah_publication_tidak_ditemukan' => $jumlah_publication_tidak_ditemukan,
            'jumlah_relasi_baru' => count($relations_to_insert),
            'jumlah_relasi_sudah_ada' => $jumlah_relasi_sudah_ada,
        ];
    }
}