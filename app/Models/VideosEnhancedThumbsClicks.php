<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideosEnhancedThumbsClicks extends Model
{
    use HasFactory;

    protected $fillable = ['video_id', 'thumb_id', 'clicks'];
}
