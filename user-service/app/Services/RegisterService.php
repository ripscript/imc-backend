<?php

namespace App\Services;

use App\Exceptions\Domain\ValidationException;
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
    protected array $hashableFields = [
        'name', 'email', 'profile_name', 'kategori_id',
        'address', 'phone_number', 'universitas_id',
    ];

    protected function buildHash(array $data): string
    {
        $subset = array_intersect_key($data, array_flip($this->hashableFields));
        ksort($subset);

        return hash('sha256', json_encode($subset));
    }

    public function register(RegisterDTO $dto): User
    {
        return DB::transaction(function () use ($dto) {
            $hash = $this->buildHash($dto->toArray());
            $role = MsRole::where('code', $dto->account_type)->firstOrFail();

            $existingUser = User::where('email', $dto->email)->first();

            if ($existingUser) {
                if ($existingUser->approval_status === User::STATUS_APPROVAL_APPROVED) {
                    throw new ValidationException('Email sudah terdaftar dan aktif.');
                }

                if ($existingUser->approval_status === User::STATUS_APPROVAL_PENDING) {
                    throw new ValidationException('Registrasi Anda masih dalam proses review.');
                }

                // Hanya tersisa kemungkinan: approval_status === rejected
                if ($existingUser->registration_data_hash === $hash) {
                    throw new ValidationException(
                        'Registrasi Anda sebelumnya ditolak dan data tidak diubah. Silakan perbaiki data sebelum mendaftar ulang.'
                    );
                }
            }

            $user = $existingUser ?? new User;
            $user->name = $dto->name;
            $user->email = $dto->email;
            $user->username = $dto->email;
            $user->password = Hash::make($dto->password);
            $user->password_hint = $dto->password_hint;
            $user->role_id = $role->id;
            $user->status = false;
            $user->approval_status = User::STATUS_APPROVAL_PENDING;
            $user->registration_data_hash = $hash;

            if ($existingUser) {
                $user->resubmit_count++;
            }

            $user->save();

            match ($dto->account_type) {
                'industri' => $this->createOrUpdateIndustriProfile($user, $dto),
                'akademisi' => $this->createOrUpdateAkademisiProfile($user, $dto),
                'instansi' => $this->createOrUpdateInstansiProfile($user, $dto),
            };

            return $user;
        });
    }

    protected function createOrUpdateIndustriProfile(User $user, RegisterDTO $dto): void
    {
        CompanyProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_perusahaan' => $dto->profile_name,
                'kategori_id' => $dto->kategori_id,
                'phone_number' => $dto->phone_number,
                'description' => $dto->description,
                'license_no' => $dto->license_no,
                'alamat_kantor' => [
                    'detail' => $dto->address,
                ],
                'email_perusahaan' => $dto->email,
            ]
        );
    }

    protected function createOrUpdateAkademisiProfile(User $user, RegisterDTO $dto): void
    {
        UserAkademisiProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'universitas_id' => $dto->universitas_id,
                'kategori_id' => $dto->kategori_id,
                'address' => $dto->address,
                'phone_number' => $dto->phone_number,
                'description' => $dto->description,
                'license_no' => $dto->license_no,
                'created_by' => $dto->created_by,
                'updated_by' => $dto->updated_by,
            ]
        );
    }

    protected function createOrUpdateInstansiProfile(User $user, RegisterDTO $dto): void
    {
        UserInstansiProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $dto->profile_name,
                'kategori_id' => $dto->kategori_id,
                'address' => $dto->address,
                'phone_number' => $dto->phone_number,
                'description' => $dto->description,
                'license_no' => $dto->license_no,
                'created_by' => $dto->created_by,
                'updated_by' => $dto->updated_by,
            ]
        );
    }
}