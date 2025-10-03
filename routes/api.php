<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group(['domain' => env('APP_URL')], function () {
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/cattags/list', 'CategoryController@getList');
    Route::get('/categories/list', 'CategoryController@JSONCategoriesList');
    Route::get('/tags/list', 'TagsController@JSONTagsList');
    Route::get('/pornstars/list', 'UserController@JSONPornstarsList');

    Route::post('/caption_click', 'VideoController@processCaptionClick');
    Route::post('/likevideo', 'VideoController@likeVideo');
    Route::post('/likereel', 'VideoController@likeReel');
    Route::post('/favoritevideo', 'VideoController@favoriteVideo');
    Route::post('/favoritereel', 'VideoController@favoriteReel');
    Route::post('/timeline_click', 'VideoController@processTimelineClick');
    Route::post('/update-reel-views', 'VideoController@updateReelViews');

    Route::view('/login-modal', 'modals.auth.login');
    Route::view('/sign-up-modal', 'modals.auth.sign_up');
    Route::view('/forgot-password-modal', 'modals.auth.forgot_password');
    Route::view('/upload-media-form-modal', 'modals.upload_media.upload_media_modal');
    Route::view('/upload-type-video-form-modal', 'modals.upload_media.upload_forms.upload_video_form');
    Route::view('/upload-type-reel-form-modal', 'modals.upload_media.upload_forms.upload_reel_form');
    Route::view('/selection-videos-modal', 'modals.selection_videos.index');
    Route::view('/become-creator-modal', 'modals.upload_media.become_creator');
    Route::view('/preferences-inner-layout-modal', 'modals.preferences.inner_layout');
    Route::view('/follow-modal', 'modals.followers.index');
});
