<?php

namespace App\Http\Controllers\Voyager;

use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Http\Controllers\Controller as MainController;
use TCG\Voyager\Models\User;

class DashboardController extends MainController
{
    public function index()
    {
        $user = User::find(\auth()->id());

        if ($user->hasRole('superadmin')) {
            return redirect('/admin/sites');
        } elseif ($user->hasRole('admin')) {
            return redirect('/admin/videos?source=grabbers');
        }
    }
}
