<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reels extends Model
{
    use HasFactory;

    /**
     * Gets all of the categories for the reel.
     */
    public function categories()
    {
        return $this->hasManyThrough(
            Categories::class,
            CategoryReel::class,
            'reel_id',
            'id',
            'id',
            'category_id'
        );
    }

  /**
   * Gets all of the comments for the reel.
   */
  public function comments()
  {
      return $this->hasMany(
          ReelsComments::class,
          'reel_id',
          'id'
      );
  }

    /**
     * Gets all of the pornstars for the video.
     */
    public function pornstars()
    {
        return $this->hasMany(
            ReelsUsers::class,
            'reel_id',
            'id'
        );
    }

    /**
     * Gets all of the likes for the video.
     */
    public function likes()
    {
        return $this->hasMany(
            ReelsLikes::class,
            'reel_id',
            'id'
        );
    }

    /**
     * Gets all of the tags for the reel.
     */
    public function tags()
    {
        return $this->hasManyThrough(
            Tags::class,
            TagReel::class,
            'reel_id',
            'id',
            'id',
            'tag_id'
        );
    }
}
