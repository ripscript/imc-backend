<?php

namespace Database\Seeders;

use App\Models\ContentDetailPublication;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class NormalizePublicationContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $get_content_publication = DB::table('contents')->where('type', '=', 'publication')->first();
        if (!$get_content_publication) {
            echo "Tidak ada data content publication yang tersedia.\n";
            return;
        }

        $now = now();

        $result_ilmate = $this->normalizeFromSource([
            'label' => 'ILMATE',
            'publication_table' => 'content_detail_publications_ilmate',
            'content_tag_table' => 'content_tags_ilmate',
            'ms_tag_table' => 'ms_tags_ilmate',
            'build_insert' => function ($value) use ($get_content_publication, $now) {
                return [
                    'content_id' => $get_content_publication->id,
                    'title' => $value->title,
                    'slug' => $value->slug,
                    'headline' => $value->headline,
                    'description' => $value->description,
                    'is_publicated' => $value->is_publicated,
                    'thumbnail_path' => $value->thumbnail_path,
                    'publish_date' => $value->publish_date,
                    'has_additional_image' => $value->has_additional_image,
                    'has_additional_video' => $value->has_additional_video,
                    'has_additional_file' => $value->has_additional_file,
                    'has_additional_link' => $value->has_additional_link,
                    'has_additional_text' => $value->has_additional_text,
                    'kategori_content_id' => null,
                    'created_by' => 'Superadmin',
                    'updated_by' => 'Superadmin',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            },
        ]);

        $result_legacy_imc = $this->normalizeFromSource([
            'label' => 'LEGACY_IMC',
            'publication_table' => 'content_detail_publications_legacy_imc',
            'content_tag_table' => 'content_tags_legacy_imc',
            'ms_tag_table' => 'ms_tags_legacy_imc',
            'build_insert' => function ($value) use ($get_content_publication, $now) {
                return [
                    'content_id' => $get_content_publication->id,
                    'title' => $value->title,
                    'slug' => $value->slug,
                    'headline' => $value->headline,
                    'description' => $value->description,
                    'is_publicated' => $value->is_publicated,
                    'thumbnail_path' => $value->thumbnail_path,
                    'publish_date' => $value->publish_date,
                    'has_additional_image' => $value->has_additional_image,
                    'has_additional_video' => $value->has_additional_video,
                    'has_additional_file' => $value->has_additional_file,
                    'has_additional_link' => $value->has_additional_link,
                    'has_additional_text' => $value->has_additional_text,
                    'kategori_content_id' => null,
                    'created_by' => 'Superadmin',
                    'updated_by' => 'Superadmin',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            },
        ]);

        dd([
            'ilmate' => $result_ilmate,
            'legacy_imc' => $result_legacy_imc,
        ]);
    }

    /**
     * Normalisasi publication + tag dari satu sumber data lama (ilmate / legacy_imc / dst)
     * ke tabel content_detail_publications, ms_tags, dan content_tags yang baru.
     *
     * @param array{
     *   label: string,
     *   publication_table: string,
     *   content_tag_table: string,
     *   ms_tag_table: string,
     *   build_insert: \Closure
     * } $config
     * @return array ringkasan hasil proses
     */
    private function normalizeFromSource(array $config): array
    {
        $label = $config['label'];
        $publication_table = $config['publication_table'];
        $content_tag_table = $config['content_tag_table'];
        $ms_tag_table = $config['ms_tag_table'];
        $build_insert = $config['build_insert'];

        $now = now();

        $source_publications = DB::table($publication_table)->get();

        if ($source_publications->isEmpty()) {
            echo "[{$label}] Tidak ada data publication yang tersedia di {$publication_table}.\n";
            return [
                'jumlah_data_tersedia' => 0,
                'jumlah_data_tidak_tersedia' => 0,
                'jumlah_data_diskip' => 0,
                'jumlah_tag_baru' => 0,
                'jumlah_relasi_baru' => 0,
            ];
        }

        // Preload semua tag dari sumber ini, sekaligus (hindari N+1)
        $tags_by_source_publication = DB::table($content_tag_table)
            ->join($ms_tag_table, "{$content_tag_table}.tag_id", '=', "{$ms_tag_table}.id")
            ->select("{$content_tag_table}.*", "{$ms_tag_table}.title", "{$ms_tag_table}.is_active")
            ->get()
            ->groupBy('content_id');

        // Preload lookup existing data (di-refresh tiap kali fungsi ini dipanggil,
        // supaya hasil insert dari source sebelumnya ikut terbaca)
        $existing_publications = DB::table('content_detail_publications')->get()->keyBy('title');
        $existing_tags = DB::table('ms_tags')->get();
        $tag_id_map = $existing_tags->pluck('id', 'title')->toArray();

        $existing_publication_tags = DB::table('content_tags')
            ->where('content_type', '=', ContentDetailPublication::class)
            ->get()
            ->keyBy(fn ($row) => $row->content_id . '-' . $row->tag_id);

        $jumlah_data_tersedia = 0;
        $jumlah_data_tidak_tersedia = 0;
        $jumlah_data_diskip = 0;

        // --- PASS 1: siapkan publication baru ---
        $publication_id_map = []; // key: id di tabel sumber, value: publication_id final
        $pending_new_publications = []; // key: id di tabel sumber, value: title
        $publications_to_insert = [];

        foreach ($source_publications as $value) {
            if (isset($existing_publications[$value->title])) {
                $jumlah_data_tersedia++;
                $publication_id_map[$value->id] = $existing_publications[$value->title]->id;
            } else {
                $jumlah_data_tidak_tersedia++;
                $pending_new_publications[$value->id] = $value->title;
                $publications_to_insert[] = $build_insert($value);
            }
        }

        if (!empty($publications_to_insert)) {
            collect($publications_to_insert)->chunk(500)->each(function ($chunk) {
                DB::table('content_detail_publications')->insert($chunk->values()->toArray());
            });

            $titles_inserted = array_values($pending_new_publications);
            $newly_inserted = DB::table('content_detail_publications')
                ->whereIn('title', $titles_inserted)
                ->get()
                ->keyBy('title');

            foreach ($pending_new_publications as $source_id => $title) {
                if (isset($newly_inserted[$title])) {
                    $publication_id_map[$source_id] = $newly_inserted[$title]->id;
                }
            }
        }

        // --- PASS 2: siapkan tag baru ---
        $pending_new_tags = []; // key: title, value: data insert

        foreach ($source_publications as $value) {
            $publication_id = $publication_id_map[$value->id] ?? null;

            if ($publication_id === null) {
                echo "[{$label}] Gagal mendapatkan publication_id untuk data publication dengan title: " . $value->title . "\n";
                $jumlah_data_diskip++;
                continue;
            }

            $tags_for_this_publication = $tags_by_source_publication->get($value->id, collect());

            foreach ($tags_for_this_publication as $tag_value) {
                if (!isset($tag_id_map[$tag_value->title]) && !isset($pending_new_tags[$tag_value->title])) {
                    $pending_new_tags[$tag_value->title] = [
                        'title' => $tag_value->title,
                        'is_active' => $tag_value->is_active,
                        'created_by' => 'Superadmin',
                        'updated_by' => 'Superadmin',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (!empty($pending_new_tags)) {
            collect(array_values($pending_new_tags))->chunk(500)->each(function ($chunk) {
                DB::table('ms_tags')->insert($chunk->values()->toArray());
            });

            $titles_inserted = array_keys($pending_new_tags);
            $newly_inserted_tags = DB::table('ms_tags')->whereIn('title', $titles_inserted)->get();

            foreach ($newly_inserted_tags as $tag) {
                $tag_id_map[$tag->title] = $tag->id;
            }
        }

        // --- PASS 3: siapkan relasi content_tags ---
        $publication_tags_to_insert = [];

        foreach ($source_publications as $value) {
            $publication_id = $publication_id_map[$value->id] ?? null;
            if ($publication_id === null) {
                continue; // sudah di-log di PASS 2
            }

            $tags_for_this_publication = $tags_by_source_publication->get($value->id, collect());

            foreach ($tags_for_this_publication as $tag_value) {
                $tag_id = $tag_id_map[$tag_value->title] ?? null;

                if ($tag_id === null) {
                    echo "[{$label}] Gagal mendapatkan tag_id untuk data tag dengan title: " . $tag_value->title . "\n";
                    continue;
                }

                $relation_key = $publication_id . '-' . $tag_id;

                if (!isset($existing_publication_tags[$relation_key]) && !isset($publication_tags_to_insert[$relation_key])) {
                    $publication_tags_to_insert[$relation_key] = [
                        'content_type' => ContentDetailPublication::class,
                        'content_id' => $publication_id,
                        'tag_id' => $tag_id,
                        'created_by' => 'Superadmin',
                        'updated_by' => 'Superadmin',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (!empty($publication_tags_to_insert)) {
            collect(array_values($publication_tags_to_insert))->chunk(500)->each(function ($chunk) {
                DB::table('content_tags')->insert($chunk->values()->toArray());
            });
        }

        echo "[{$label}] Selesai diproses.\n";

        return [
            'jumlah_data_tersedia' => $jumlah_data_tersedia,
            'jumlah_data_tidak_tersedia' => $jumlah_data_tidak_tersedia,
            'jumlah_data_diskip' => $jumlah_data_diskip,
            'jumlah_tag_baru' => count($pending_new_tags),
            'jumlah_relasi_baru' => count($publication_tags_to_insert),
        ];
    }
}