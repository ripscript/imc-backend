<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AdminAuthService;
use App\Services\DTOs\LoginDTO;
use App\Services\DTOs\RegisterDTO;
use App\Services\RegisterService;

class AdminAuthController extends Controller
{
    public function __construct(
        protected AdminAuthService $adminAuthService,
        protected RegisterService $registerService
    ) {}

    public function login(LoginRequest $request)
    {
        try {
            // \Log::info($request->all());
            $dto = new LoginDTO($request->validated());
            $result = $this->adminAuthService->login($dto);

            return response()->json($result);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function logout()
    {
        try {
            $this->adminAuthService->logout();

            return ApiResponse::success('', 'Berhasil logout');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function profile()
    {
        try {
            $user = $this->adminAuthService->profile();

            return ApiResponse::success(new UserResource($user), 'Berhasil mengambil data profil');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function registerAdmin(RegisterRequest $request)
    {
        $dto = new RegisterDTO($request->validated());

        $user = $this->registerService->register($dto);

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ], 'Registrasi berhasil', 201);
    }
}
