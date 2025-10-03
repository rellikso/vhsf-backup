<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categories extends Model
{
    use HasFactory;

    /**
     * Gets all reels for category.
     */
    public function reels()
    {
        return $this->hasManyThrough(
            Reels::class,
            CategoryReel::class,
            'category_id',
            'id',
            'id',
            'reel_id'
        );
    }

    /**
     * Gets all videos for category.
     */
    public function videos()
    {
        return $this->hasManyThrough(
            Videos::class,
            CategoryVideo::class,
            'category_id',
            'id',
            'id',
            'video_id'
        );
    }

    /**
     * Gets all of the headers for the category.
     */
    public function headers()
    {
        return $this->hasMany(
            CategoryHeader::class,
            'category_id',
            'id'
        );
    }
}
