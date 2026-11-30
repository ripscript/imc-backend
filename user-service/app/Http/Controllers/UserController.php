<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\DTOs\QueryFilterDTO;
use App\Services\DTOs\UserDTO;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(Request $request)
    {
        try {
            $this->authorize('viewAny', User::class);

            $data = $this->userService->index(QueryFilterDTO::fromRequest($request));

            return ApiResponse::success($data, 'Berhasil mengambil data pengguna');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function detail($id)
    {
        try {
            $user = $this->userService->detail($id);
            $this->authorize('view', $user);

            return ApiResponse::success(new UserResource($user), 'Berhasil mengambil data detail pengguna');
        } catch (\Exception $th) {
            throw $th;
        }
    }

    public function create(CreateUserRequest $request)
    {
        try {
            $this->authorize('create', User::class);

            $dto = new UserDTO($request->validated());
            $dto->created_by = auth('admin')->user()->name;
            $dto->updated_by = auth('admin')->user()->name;

            $result = $this->userService->create($dto);

            return ApiResponse::success(new UserResource($result), 'Berhasil menambahkan data pengguna', 201);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function update(UpdateUserRequest $request, $id)
    {
        try {
            $dto = new UserDTO($request->validated());
            $dto->updated_by = auth('admin')->user()->name;

            $result = $this->userService->update($id, $dto);
            $this->authorize('update', $result);

            return ApiResponse::success(new UserResource($result), 'Berhasil memperbarui data pengguna');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $this->authorize('delete', $user);

            $this->userService->destroy($id);

            return ApiResponse::success('', 'Berhasil menghapus data pengguna');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function pendingApproval(Request $request)
    {
        try {
            $this->authorize('viewAny', User::class);

            $data = $this->userService->pendingApproval(QueryFilterDTO::fromRequest($request));

            return ApiResponse::success($data, 'Berhasil mengambil daftar pengguna menunggu persetujuan');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function approve($id)
    {
        try {
            $user = $this->userService->detail($id);
            $this->authorize('update', $user);

            $result = $this->userService->approve($id, auth('admin')->user());

            return ApiResponse::success(new UserResource($result), 'Berhasil menyetujui pendaftaran pengguna');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function reject(Request $request, $id)
    {
        try {
            $user = $this->userService->detail($id);
            $this->authorize('update', $user);

            $request->validate([
                'rejection_reason' => ['required', 'string', 'max:500'],
            ]);

            $result = $this->userService->reject($id, auth('admin')->user(), $request->input('rejection_reason'));

            return ApiResponse::success(new UserResource($result), 'Berhasil menolak pendaftaran pengguna');
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
