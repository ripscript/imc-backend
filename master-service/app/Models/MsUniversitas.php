<?php

namespace App\Models;

use App\Traits\HasActivityLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsUniversitas extends Model
{
    use HasFactory, SoftDeletes, HasActivityLog;

    protected $table = 'ms_universitas';

    protected $fillable = [
        'name',
        'address',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $logName = 'universitas';
}
