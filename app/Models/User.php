<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use TCG\Voyager\Models\Role;

class User extends \TCG\Voyager\Models\User
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /*protected $appends = [
        'external_creator',
        'creator',
        'rank',
    ];*/

    /**
     * Gets all user's followers.
     */
    public function followers()
    {
        return $this->hasManyThrough(
            User::class,
            Followers::class,
            'user_id',
            'id',
            'id',
            'follower_id'
        );
    }

    /**
     * Gets all user's following.
     */
    public function following()
    {
        return $this->hasManyThrough(
            User::class,
            Followers::class,
            'follower_id',
            'id',
            'id',
            'user_id'
        );
    }

    /**
     * Gets all user's favorite videos.
     */
    public function favoriteVideos()
    {
        return $this->hasMany(
            VideosFavorites::class,
            'user_id',
            'id'
        );
    }

    /**
     * Gets all user's favorite reel.
     */
    public function favoriteReels()
    {
        return $this->hasMany(
            ReelsFavorites::class,
            'user_id',
            'id'
        );
    }

    /**
     * Gets all user's videos.
     */
    public function videos()
    {
        return $this->hasMany(
            Videos::class,
            'user_id',
            'id'
        );
    }

    /**
     * Gets all user's reels.
     */
    public function reels()
    {
        return $this->hasMany(
            Reels::class,
            'user_id',
            'id'
        );
    }

    /**
     * Gets user's rank.
     */
    /*public function rank()
    {
        $roleId = Role::where('name', 'LIKE', '%creator%')
            ->pluck('id')
            ->toArray();

        $maxVideos = $this::whereIn('role_id', $roleId)
            ->max('users.views');

        $maxThousands = floor($maxVideos / 1000);
        return $maxThousands - floor($this->views / 1000) + 1;
    }*/

    /**
     * Get the user's rank.
     *
     * @return float
     */
    /*public function getRankAttribute()
    {
        return $this->rank();
    }*/

    /**
     * Is user an external creator?
     *
     * @return boolean
     */
    /*public function getexternal_creatorAttribute()
    {
        return $this->hasRole('external_creator');
    }*/

    /**
     * Is user a creator?
     *
     * @return boolean
     */
    /*public function getCreatorAttribute()
    {
        return $this->hasRole('creator');
    }*/

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
