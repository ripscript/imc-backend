<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\CreateUniversitasRequest;
use App\Http\Requests\UpdateUniversitasRequest;
use App\Http\Resources\UniversitasResource;
use App\Models\MsUniversitas;
use App\Services\DTOs\QueryFilterDTO;
use App\Services\DTOs\UniversitasDTO;
use App\Services\UniversitasService;
use Illuminate\Http\Request;

class UniversitasController extends Controller
{
    public function __construct(
        protected UniversitasService $universitasService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', MsUniversitas::class);

        $data = $this->universitasService->index(QueryFilterDTO::fromRequest($request));

        return ApiResponse::success($data, 'Berhasil mengambil data universitas');
    }

    public function detail($id)
    {
        $universitas = $this->universitasService->detail($id);
        $this->authorize('view', $universitas);

        return ApiResponse::success(new UniversitasResource($universitas), 'Berhasil mengambil data detail universitas');
    }

    public function create(CreateUniversitasRequest $request)
    {
        $this->authorize('create', MsUniversitas::class);

        $dto = new UniversitasDTO($request->validated());
        $dto->created_by = auth('admin')->user()->name;
        $dto->updated_by = auth('admin')->user()->name;

        $result = $this->universitasService->create($dto);

        return ApiResponse::success(new UniversitasResource($result), 'Berhasil menambahkan data universitas', 201);
    }

    public function update(UpdateUniversitasRequest $request, $id)
    {
        $dto = new UniversitasDTO($request->validated());
        $dto->updated_by = auth('admin')->user()->name;

        $result = $this->universitasService->update($id, $dto);
        $this->authorize('update', $result);

        return ApiResponse::success(new UniversitasResource($result), 'Berhasil memperbarui data universitas');
    }

    public function destroy($id)
    {
        $universitas = $this->universitasService->detail($id);
        $this->authorize('delete', $universitas);

        $this->universitasService->destroy($id);

        return ApiResponse::success('', 'Berhasil menghapus data universitas');
    }

    public function options(Request $request)
    {
        $data = $this->universitasService->options($request);

        return ApiResponse::success($data, 'Berhasil mengambil data option universitas');
    }
}