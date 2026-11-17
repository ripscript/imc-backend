<?php

namespace App\Services\DTOs;

class RegisterDTO extends BaseDTO
{
    public string $account_type;

    public string $name;

    public string $email;

    public string $password;

    public ?string $password_hint;

    public string $profile_name;

    public ?int $universitas_id;

    public int $kategori_id;

    public string $address;

    public string $phone_number;

    public ?string $description;

    public ?string $license_no;

    public ?string $created_by;

    public ?string $updated_by;

    public function __construct(array $data = [])
    {
        $this->account_type = $data['account_type'] ?? '';
        $this->name = $data['name'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->password = $data['password'] ?? '';
        $this->password_hint = $data['password_hint'] ?? null;
        $this->profile_name = $data['profile_name'] ?? '';
        $this->universitas_id = $data['universitas_id'] ?? null;
        $this->kategori_id = $data['kategori_id'] ?? 0;
        $this->address = $data['address'] ?? '';
        $this->phone_number = $data['phone_number'] ?? '';
        $this->description = $data['description'] ?? null;
        $this->license_no = $data['license_no'] ?? null;
        $this->created_by = $data['created_by'] ?? null;
        $this->updated_by = $data['updated_by'] ?? null;
    }
}
