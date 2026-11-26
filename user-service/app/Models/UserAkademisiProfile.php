<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserAkademisiProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'user_akademisi_profiles';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function universitas()
    {
        return $this->belongsTo(MsUniversitas::class, 'universitas_id');
    }

    public function kategori()
    {
        return $this->belongsTo(MsKategoriPerusahaan::class, 'kategori_id');
    }
}
