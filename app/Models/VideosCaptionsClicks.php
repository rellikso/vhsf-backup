<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideosCaptionsClicks extends Model
{
    use HasFactory;

    protected $fillable = ['video_id', 'caption', 'second', 'clicks'];
}
