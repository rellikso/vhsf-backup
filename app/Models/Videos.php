<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Videos extends Model
{
    use HasFactory;

    /**
     * Gets all of the comments for the video.
     */
    public function comments()
    {
        return $this->hasMany(
            Comments::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the pornstars for the video.
     */
    public function pornstars()
    {
        return $this->hasMany(
            VideosUsers::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the likes for the video.
     */
    public function likes()
    {
        return $this->hasMany(
            VideosLikes::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the enhanced thumbnails clicks for the video.
     */
    public function enhancedThumbsClicks()
    {
        return $this->hasMany(
            VideosEnhancedThumbsClicks::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the captions clicks for the video.
     */
    public function captionsClicks()
    {
        return $this->hasMany(
            VideosCaptionsClicks::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the timeline clicks for the video.
     */
    public function timelineClicks()
    {
        return $this->hasMany(
            VideosTimelineClicks::class,
            'video_id',
            'id'
        );
    }

    /**
     * Gets all of the categories for the video.
     */
    public function categories()
    {
        return $this->hasManyThrough(
            Categories::class,
            CategoryVideo::class,
            'video_id',
            'id',
            'id',
            'category_id'
        );
    }

    /**
     * Gets all of the tags for the video.
     */
    public function tags()
    {
        return $this->hasManyThrough(
            Tags::class,
            TagVideo::class,
            'video_id',
            'id',
            'id',
            'tag_id'
        );
    }
}
