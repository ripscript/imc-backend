<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\CreateKategoriPerusahaanRequest;
use App\Http\Requests\UpdateKategoriPerusahaanRequest;
use App\Http\Resources\KategoriPerusahaanResource;
use App\Models\MsKategoriPerusahaan;
use App\Services\DTOs\KategoriPerusahaanDTO;
use App\Services\DTOs\QueryFilterDTO;
use App\Services\KategoriPerusahaanService;
use Illuminate\Http\Request;

class KategoriPerusahaanController extends Controller
{
    public function __construct(
        protected KategoriPerusahaanService $kategoriPerusahaanService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', MsKategoriPerusahaan::class);

        $data = $this->kategoriPerusahaanService->index(QueryFilterDTO::fromRequest($request));

        return ApiResponse::success($data, 'Berhasil mengambil data kategori perusahaan');
    }

    public function options(Request $request)
    {
        $data = $this->kategoriPerusahaanService->options($request);

        return response()->json($data);
    }

    public function detail($id)
    {
        $kategori = $this->kategoriPerusahaanService->detail($id);
        $this->authorize('view', $kategori);

        return ApiResponse::success(new KategoriPerusahaanResource($kategori), 'Berhasil mengambil data detail kategori perusahaan');
    }

    public function create(CreateKategoriPerusahaanRequest $request)
    {
        $this->authorize('create', MsKategoriPerusahaan::class);

        $dto = new KategoriPerusahaanDTO($request->validated());
        $dto->created_by = auth('admin')->user()->name;
        $dto->updated_by = auth('admin')->user()->name;

        $result = $this->kategoriPerusahaanService->create($dto);

        return ApiResponse::success(new KategoriPerusahaanResource($result), 'Berhasil menambahkan data kategori perusahaan', 201);
    }

    public function update(UpdateKategoriPerusahaanRequest $request, $id)
    {
        $dto = new KategoriPerusahaanDTO($request->validated());
        $dto->updated_by = auth('admin')->user()->name;

        $result = $this->kategoriPerusahaanService->update($id, $dto);
        $this->authorize('update', $result);

        return ApiResponse::success(new KategoriPerusahaanResource($result), 'Berhasil memperbarui data kategori perusahaan');
    }

    public function destroy($id)
    {
        $kategori = $this->kategoriPerusahaanService->detail($id);
        $this->authorize('delete', $kategori);

        $this->kategoriPerusahaanService->destroy($id);

        return ApiResponse::success('', 'Berhasil menghapus data kategori perusahaan');
    }
}