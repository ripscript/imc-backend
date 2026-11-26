<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentDetailPublication extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'title',
        'slug',
        'headline',
        'description',
        'is_publicated',
        'thumbnail_path',
        'publish_date',
        'has_additional_image',
        'has_additional_video',
        'has_additional_file',
        'has_additional_link',
        'has_additional_text',
        'layout_id',
        'is_slider',
        'kategori_content_id',
        'created_by',
        'updated_by',
    ];
}
