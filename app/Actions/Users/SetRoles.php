<?php

namespace App\Actions\Users;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Session;
use TCG\Voyager\Models\Role;

class SetRoles
{
    /**
     * Set roles into the session
     *
     * @return true
     */
    public static function SetRolesSession(): bool
    {
        if (!Session::exists('roles')) {
            $roles = Role::where('name', 'like', '%creator%')
                ->pluck('id', 'name')
                ->toArray();

            Session::put('roles', $roles);
            Session::save();
        }

        return true;
    }

    /**
     * Set roles into the session and Redis
     *
     * @return true
     */
    public static function SetRolesSessionRedis(): bool
    {
        if (!Session::exists('roles')) {
            $cachedRoles = Redis::get('creators_roles');

            if (isset($cachedRoles)) {
                Redis::expire($cachedRoles, setting('site.redis_cache_ttl'));
                $roles = json_decode($cachedRoles, TRUE);
            } else {
                $roles = Role::where('name', 'like', '%creator%')
                    ->pluck('id', 'name')
                    ->toArray();

                Redis::setex('creators_roles', setting('site.redis_cache_ttl'), json_encode($roles));
            }

            Session::put('roles', $roles);
            Session::save();
        }

        return true;
    }
}
