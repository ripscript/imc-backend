<?php

namespace App\Services;

use App\Models\MsUniversitas;
use App\Services\DTOs\QueryFilterDTO;
use App\Services\DTOs\UniversitasDTO;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UniversitasService
{
    public function __construct(
        protected QueryService $queryService
    ) {}

    public function index(QueryFilterDTO $filter)
    {
        $query = DB::table('ms_universitas')->select('id', 'name', 'address', 'is_active');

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
        return MsUniversitas::findOrFail($id);
    }

    public function create(UniversitasDTO $dto)
    {
        $universitas = new MsUniversitas;
        $universitas->name = $dto->name;
        $universitas->address = $dto->address;
        $universitas->is_active = $dto->is_active;
        $universitas->created_by = $dto->created_by;
        $universitas->updated_by = $dto->updated_by;
        $universitas->save();

        return $universitas;
    }

    public function update($id, UniversitasDTO $dto)
    {
        $universitas = MsUniversitas::findOrFail($id);
        $universitas->name = $dto->name;
        $universitas->address = $dto->address;
        $universitas->is_active = $dto->is_active;
        $universitas->updated_by = $dto->updated_by;
        $universitas->save();

        return $universitas;
    }

    public function destroy($id)
    {
        MsUniversitas::findOrFail($id)->delete();

        return true;
    }

    public function options(Request $request)
    {
        $query = DB::table('ms_universitas')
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