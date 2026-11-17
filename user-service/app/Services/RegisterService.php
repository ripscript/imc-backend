<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Models\MsRole;
use App\Models\User;
use App\Models\UserAkademisiProfile;
use App\Models\UserInstansiProfile;
use App\Services\DTOs\RegisterDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterService
{
    public function register(RegisterDTO $dto): User
    {
        return DB::transaction(function () use ($dto) {
            $role = MsRole::where('code', $dto->account_type)->firstOrFail();

            $user = new User;
            $user->name = $dto->name;
            $user->email = $dto->email;
            $user->username = $dto->email;
            $user->password = Hash::make($dto->password);
            $user->password_hint = $dto->password_hint;
            $user->role_id = $role->id;
            $user->status = true;
            $user->save();

            match ($dto->account_type) {
                'industri' => $this->createIndustriProfile($user, $dto),
                'akademisi' => $this->createAkademisiProfile($user, $dto),
                'instansi' => $this->createInstansiProfile($user, $dto),
            };

            return $user;
        });
    }

    protected function createIndustriProfile(User $user, RegisterDTO $dto): void
    {
        CompanyProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => $dto->profile_name,
            'kategori_id' => $dto->kategori_id,
            'phone_number' => $dto->phone_number,
            'description' => $dto->description,
            'license_no' => $dto->license_no,
            'alamat_kantor' => [
                'detail' => $dto->address,
            ],
            'email_perusahaan' => $dto->email,
        ]);
    }

    protected function createAkademisiProfile(User $user, RegisterDTO $dto): void
    {
        UserAkademisiProfile::create([
            'user_id' => $user->id,
            'universitas_id' => $dto->universitas_id,
            'kategori_id' => $dto->kategori_id,
            'address' => $dto->address,
            'phone_number' => $dto->phone_number,
            'description' => $dto->description,
            'license_no' => $dto->license_no,
            'created_by' => $dto->created_by,
            'updated_by' => $dto->updated_by,
        ]);
    }

    protected function createInstansiProfile(User $user, RegisterDTO $dto): void
    {
        UserInstansiProfile::create([
            'user_id' => $user->id,
            'name' => $dto->profile_name,
            'kategori_id' => $dto->kategori_id,
            'address' => $dto->address,
            'phone_number' => $dto->phone_number,
            'description' => $dto->description,
            'license_no' => $dto->license_no,
            'created_by' => $dto->created_by,
            'updated_by' => $dto->updated_by,
        ]);
    }
}