<?php

namespace App\Services;

use App\Models\MsKategoriPerusahaan;
use App\Services\DTOs\KategoriPerusahaanDTO;
use App\Services\DTOs\QueryFilterDTO;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KategoriPerusahaanService
{
    public function __construct(
        protected QueryService $queryService
    ) {}

    public function index(QueryFilterDTO $filter)
    {
        $query = DB::table('ms_kategori_perusahaan')->select('id', 'name', 'is_active');

        if ($filter->is_active !== null) {
            $query->where('is_active', $filter->is_active);
        }

        if ($filter->without_pagination) {
            return $query->get();
        }

        return $this->queryService->applyFiltersAndPaginate($query, $filter, ['name']);
    }

    public function detail($id)
    {
        return MsKategoriPerusahaan::findOrFail($id);
    }

    public function create(KategoriPerusahaanDTO $dto)
    {
        $kategori = new MsKategoriPerusahaan;
        $kategori->name = $dto->name;
        $kategori->is_active = $dto->is_active;
        $kategori->created_by = $dto->created_by;
        $kategori->updated_by = $dto->updated_by;
        $kategori->save();

        return $kategori;
    }

    public function update($id, KategoriPerusahaanDTO $dto)
    {
        $kategori = MsKategoriPerusahaan::findOrFail($id);
        $kategori->name = $dto->name;
        $kategori->is_active = $dto->is_active;
        $kategori->updated_by = $dto->updated_by;
        $kategori->save();

        return $kategori;
    }

    public function destroy($id)
    {
        MsKategoriPerusahaan::findOrFail($id)->delete();

        return true;
    }

    public function options(Request $request)
    {
        $query = DB::table('ms_kategori_perusahaan')
            ->select('id', 'name')
            ->where('is_active', true);

        if ($request->filled('search')) {
            $query->where('name', 'ilike', '%' . $request->search . '%');
        }

        $perPage = $request->get('per_page', 20);
        $page = $request->get('page', 1);

        $paginator = $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);

        return [
            'results' => $paginator->getCollection()->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->name,
                ];
            })->values(),
            'pagination' => [
                'more' => $paginator->currentPage() < $paginator->lastPage(),
            ],
        ];
    }
}