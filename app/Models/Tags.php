<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tags extends Model
{
    use HasFactory;

    /**
     * Gets all tags for reel.
     */
    public function reels()
    {
        return $this->hasManyThrough(
            Reels::class,
            TagReel::class,
            'tag_id',
            'id',
            'id',
            'reel_id'
        );
    }

    /**
     * Gets all tags for video.
     */
    public function videos()
    {
        return $this->hasManyThrough(
            Videos::class,
            TagVideo::class,
            'tag_id',
            'id',
            'id',
            'video_id'
        );
    }
}
