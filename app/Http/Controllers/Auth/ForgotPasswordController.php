<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use DB;
use Carbon\Carbon;
use App\Models\User;
use Mail;
use Hash;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Write code on Method
     *
     * @return response()
     */

    public function showForgetPasswordForm(Request $request, $token)
    {
        $pageTitle = 'Password reset - ' . setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');
        $filter = '';

        if (!is_null($request->filter))
            $filter = $request->filter;

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'filter', 'token');

        return view('auth.forgetPassword', $viewData);
    }
}
