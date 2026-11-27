<?php

namespace App\Models;

use Database\Factories\PostMediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostMedia extends Model
{
    /** @use HasFactory<PostMediaFactory> */
    use HasFactory;

    protected $fillable = [
        'media_type', 'storage_path', 'thumbnail_path', 'alt_text',
        'mime_type', 'file_size', 'width', 'height', 'duration', 'position',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
