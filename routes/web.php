<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Request;
use TCG\Voyager\Events\Routing;
use TCG\Voyager\Events\RoutingAdmin;
use TCG\Voyager\Events\RoutingAdminAfter;
use TCG\Voyager\Events\RoutingAfter;
use TCG\Voyager\Facades\Voyager;
use App\Actions\Users\SetRoles;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['domain' => env('APP_URL')], function () {
    Route::view('/2257','info.ttfs');
    Route::view('/dmca','info.dmca');
    Route::view('/privacy-policy','info.privacyPolicy');
    Route::view('/terms-and-conditions','info.termsConditions');

    Route::any('/getcomments/{id}', 'VideoController@getCommentsHtml');
    Route::any('/getreelcomments/{id}', 'VideoController@getReelCommentsHtml');

    Route::get('/account', function () {
        SetRoles::SetRolesSession();

        $roles = Session::get('roles');

        $rank = 1;

        if (Auth::user()) {
            $maxViews = User::whereIn('role_id', $roles)
                ->where('videos_number', '>', 0)
                ->max('views');

            $maxThousands = floor($maxViews / 1000);

            $rank = $maxThousands - floor(Auth::user()->views / 1000) + 1;
        }

        return Inertia::render('Dashboard', [
            'storagePath' => Storage::disk('public')->url(''),
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'creator' => !Auth::user()->hasRole('user'),
            'external_creator' => Auth::user()->hasRole('external_creator'),
            'followers' => Auth::user()
                ->followers()
                ->paginate(100, ['*'], 'followersPage')
                ->toJson(),

            'following' => Auth::user()
                ->following()
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->paginate(100, ['*'], 'followingPage')
                ->toJson(),

            'rank' => $rank
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('dashboard');

    Route::get('/account/followers', 'UserController@followersPage')
        ->middleware(['auth', 'verified'])
        ->name('account-followers');

    Route::get('/account/following', 'UserController@followingPage')
        ->middleware(['auth', 'verified'])
        ->name('account-following');

    Route::get('/account/get-verified', function () {
        return Inertia::render('GetVerified', [
            'storagePath' => Storage::disk('public')->url('')
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('get-verified');

    Route::get('/account/reel/{slug}/{slugData?}', 'VideoController@reel')
        ->where('slugData', '.*')
        ->name('account.reel')
        ->middleware(['auth', 'verified']);

    Route::get('/account/settings', function () {
        return Inertia::render('Settings', [
            'storagePath' => Storage::disk('public')->url(''),
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL),
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('settings');

    Route::get('/account/subscriptions', function () {
        SetRoles::SetRolesSession();

        $roles = Session::get('roles');

        $rank = 1;

        if (Auth::user()) {
            $maxViews = User::whereIn('role_id', $roles)
                ->where('videos_number', '>', 0)
                ->max('views');

            $maxThousands = floor($maxViews / 1000);

            $rank = $maxThousands - floor(Auth::user()->views / 1000) + 1;
        }

        return Inertia::render('Subscriptions', [
            'storagePath' => Storage::disk('public')->url(''),
            'success' => (Session::get('success') ? Session::get('success') : NULL),

            'followers' => Auth::user()
                ->followers()
                ->paginate(100, ['*'], 'followersPage')
                ->toJson(),

            'following' => Auth::user()
                ->following()
                ->paginate(100, ['*'], 'followingPage')
                ->toJson(),

            'rank' => $rank
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('subscriptions');

    Route::get('/account/videos', function () {
        return Inertia::render('Videos', [
            'storagePath' => Storage::disk('public')->url(''),
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL),
            'creator' => !Auth::user()->hasRole('user'),
            'external_creator' => Auth::user()->hasRole('external_creator'),
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('videos');

    Route::get('/account/videos/edit-video', function () {
        return Inertia::render('EditVideo', [
            'id' => $_GET['id'],
            'video_type' => $_GET['video_type'],
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ], [
            'success' => (Session::get('success') ? Session::get('success') : NULL),
            'error' => (Session::get('error') ? Session::get('error') : NULL)
        ]);
    })->middleware(['auth', 'verified'])->name('edit-video');

    Route::get('/account/videos/get-video-data', 'VideoController@getVideoDataForEdit')->middleware(['auth', 'verified']);
});

require __DIR__.'/auth.php';

Route::group(['domain' => env('APP_URL')], function () {
    Route::group(['prefix' => 'admin'], function () {
        Route::group(['as' => 'voyager.'], function () {
            event(new Routing());

            $namespacePrefix = '\\'.config('voyager.controllers.namespace').'\\';

            Route::get('login', ['uses' => $namespacePrefix.'VoyagerAuthController@login',     'as' => 'login']);
            Route::post('login', ['uses' => 'Voyager\VoyagerAuthController@postLogin', 'as' => 'postlogin']);

            Route::group(['middleware' => 'admin.user'], function () use ($namespacePrefix) {
                event(new RoutingAdmin());

                // Main Admin and Logout Route
                Route::get(DIRECTORY_SEPARATOR, ['uses' => 'Voyager\DashboardController@index',   'as' => 'dashboard']);
                Route::post('logout', ['uses' => $namespacePrefix.'VoyagerController@logout',  'as' => 'logout']);
                Route::post('upload', ['uses' => $namespacePrefix.'VoyagerController@upload',  'as' => 'upload']);

                Route::get('profile', ['uses' => 'Voyager\UserController@profile', 'as' => 'profile']);

                try {
                    foreach (Voyager::model('DataType')::all() as $dataType) {
                        $breadController = $dataType->controller
                            ? Str::start($dataType->controller, '\\')
                            : $namespacePrefix.'VoyagerBaseController';

                        Route::get($dataType->slug.'/order', $breadController.'@order')->name($dataType->slug.'.order');
                        Route::post($dataType->slug.'/action', $breadController.'@action')->name($dataType->slug.'.action');
                        Route::post($dataType->slug.'/order', $breadController.'@update_order')->name($dataType->slug.'.update_order');
                        Route::get($dataType->slug.'/{id}/restore', $breadController.'@restore')->name($dataType->slug.'.restore');
                        Route::get($dataType->slug.'/relation', $breadController.'@relation')->name($dataType->slug.'.relation');
                        Route::post($dataType->slug.'/remove', $breadController.'@remove_media')->name($dataType->slug.'.media.remove');
                        Route::resource($dataType->slug, $breadController, ['parameters' => [$dataType->slug => 'id']]);
                    }
                } catch (\InvalidArgumentException $e) {
                    throw new \InvalidArgumentException("Custom routes hasn't been configured because: ".$e->getMessage(), 1);
                } catch (\Exception $e) {
                    // do nothing, might just be because table not yet migrated.
                }

                // Menu Routes
                Route::group([
                    'as'     => 'menus.',
                    'prefix' => 'menus/{menu}',
                ], function () use ($namespacePrefix) {
                    Route::get('builder', ['uses' => $namespacePrefix.'VoyagerMenuController@builder',    'as' => 'builder']);
                    Route::post('order', ['uses' => $namespacePrefix.'VoyagerMenuController@order_item', 'as' => 'order_item']);

                    Route::group([
                        'as'     => 'item.',
                        'prefix' => 'item',
                    ], function () use ($namespacePrefix) {
                        Route::delete('{id}', ['uses' => $namespacePrefix.'VoyagerMenuController@delete_menu', 'as' => 'destroy']);
                        Route::post(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerMenuController@add_item',    'as' => 'add']);
                        Route::put(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerMenuController@update_item', 'as' => 'update']);
                    });
                });

                // Settings
                Route::group([
                    'as'     => 'settings.',
                    'prefix' => 'settings',
                ], function () use ($namespacePrefix) {
                    Route::get(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerSettingsController@index',        'as' => 'index']);
                    Route::post(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerSettingsController@store',        'as' => 'store']);
                    Route::put(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerSettingsController@update',       'as' => 'update']);
                    Route::delete('{id}', ['uses' => $namespacePrefix.'VoyagerSettingsController@delete',       'as' => 'delete']);
                    Route::get('{id}/move_up', ['uses' => $namespacePrefix.'VoyagerSettingsController@move_up',      'as' => 'move_up']);
                    Route::get('{id}/move_down', ['uses' => $namespacePrefix.'VoyagerSettingsController@move_down',    'as' => 'move_down']);
                    Route::put('{id}/delete_value', ['uses' => $namespacePrefix.'VoyagerSettingsController@delete_value', 'as' => 'delete_value']);
                });

                // Admin Media
                Route::group([
                    'as'     => 'media.',
                    'prefix' => 'media',
                ], function () use ($namespacePrefix) {
                    Route::get(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerMediaController@index',              'as' => 'index']);
                    Route::post('files', ['uses' => $namespacePrefix.'VoyagerMediaController@files',              'as' => 'files']);
                    Route::post('new_folder', ['uses' => $namespacePrefix.'VoyagerMediaController@new_folder',         'as' => 'new_folder']);
                    Route::post('delete_file_folder', ['uses' => $namespacePrefix.'VoyagerMediaController@delete', 'as' => 'delete']);
                    Route::post('move_file', ['uses' => $namespacePrefix.'VoyagerMediaController@move',          'as' => 'move']);
                    Route::post('rename_file', ['uses' => $namespacePrefix.'VoyagerMediaController@rename',        'as' => 'rename']);
                    Route::post('upload', ['uses' => $namespacePrefix.'VoyagerMediaController@upload',             'as' => 'upload']);
                    Route::post('crop', ['uses' => $namespacePrefix.'VoyagerMediaController@crop',             'as' => 'crop']);
                });

                // BREAD Routes
                Route::group([
                    'as'     => 'bread.',
                    'prefix' => 'bread',
                ], function () use ($namespacePrefix) {
                    Route::get(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerBreadController@index',              'as' => 'index']);
                    Route::get('{table}/create', ['uses' => $namespacePrefix.'VoyagerBreadController@create',     'as' => 'create']);
                    Route::post(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerBreadController@store',   'as' => 'store']);
                    Route::get('{table}/edit', ['uses' => $namespacePrefix.'VoyagerBreadController@edit', 'as' => 'edit']);
                    Route::put('{id}', ['uses' => $namespacePrefix.'VoyagerBreadController@update',  'as' => 'update']);
                    Route::delete('{id}', ['uses' => $namespacePrefix.'VoyagerBreadController@destroy',  'as' => 'delete']);
                    Route::post('relationship', ['uses' => $namespacePrefix.'VoyagerBreadController@addRelationship',  'as' => 'relationship']);
                    Route::get('delete_relationship/{id}', ['uses' => $namespacePrefix.'VoyagerBreadController@deleteRelationship',  'as' => 'delete_relationship']);
                });

                // Database Routes
                Route::resource('database', $namespacePrefix.'VoyagerDatabaseController');

                // Compass Routes
                Route::group([
                    'as'     => 'compass.',
                    'prefix' => 'compass',
                ], function () use ($namespacePrefix) {
                    Route::get(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerCompassController@index',  'as' => 'index']);
                    Route::post(DIRECTORY_SEPARATOR, ['uses' => $namespacePrefix.'VoyagerCompassController@index',  'as' => 'post']);
                });

                event(new RoutingAdminAfter());
            });

            //Asset Routes
            Route::get('voyager-assets', ['uses' => $namespacePrefix.'VoyagerController@assets', 'as' => 'voyager_assets']);

            event(new RoutingAfter());
        });

        Route::get('/logging', 'Voyager\LoggingController@index')->name('voyager.logging.index');
    });

    Route::get('/author/followers', 'UserController@authorFollowersPage')
        // ->middleware(['auth', 'verified'])
        ->name('author-followers');

    Route::get('/author/following', 'UserController@authorFollowingPage')
        // ->middleware(['auth', 'verified'])
        ->name('author-following');

    Route::get('/author/{slug}/favorites/{slugData?}', 'VideoController@authorPage')
        ->name('author.favorites')
        ->where('slugData', '.*');

    Route::get('/author/{slug}/following/{slugData?}', 'VideoController@authorPage')
        ->name('author.following')
        ->where('slugData', '.*');

    Route::get('/author/{slug}/reels/{slugData?}', 'VideoController@authorPage')
        ->name('author.reels')
        ->where('slugData', '.*');

    Route::get('/author/{slug}/videos/{slugData?}', 'VideoController@authorPage')
        ->name('author.videos')
        ->where('slugData', '.*');

    Route::get('/author/{slug}/{slugData?}', 'VideoController@authorPage')
        ->name('author.all')
        ->where('slugData', '.*');

    Route::get('/categories/show/{start?}', 'CategoryController@getAll');
    Route::get('/categories/{slug}/reels/{slugData?}', 'CategoryController@reels')
        ->name('category.reels')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/categories/{slug}/videos/{slugData?}', 'CategoryController@index')
        ->name('category.videos')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/categories/{slug}/{slugData?}', 'CategoryController@index')
        ->name('category.all')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/contact','InfoController@contactForm');

    Route::get('/content-removal/{slugData?}','InfoController@contentRemovalForm')
        ->name('remove.content.form')
        ->where('slugData', '.*');

    Route::get('/grabbed/count','Voyager\SitesController@getGrabbedCount');
    Route::get('/shorts-grabbed/count','Voyager\ShortsSitesController@getGrabbedCount');
    Route::get('/information/dmcaform','InfoController@dmcaForm');
    Route::get('/library/get', 'UserController@getUserVideos')->middleware(['auth', 'verified']);

    Route::get('/pornstars/{slugData?}','UserController@index')
        ->name('pornstars')
        ->where('slugData', '.*');

    Route::get('/preferences', 'UserController@getPreferencesData')->name('get-preferences');

    Route::get('/reel/{slug}/{slugData?}', 'VideoController@reel')
        ->name('reel')
        ->where('slugData', '.*');

    Route::get('/reels/{slugData?}', 'HomeController@reels')
        ->name('reels')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/search/reels/{slugData?}', 'VideoController@searchReels')
        ->name('videos_searchReels')
        ->where('slugData', '.*');

    Route::get('/search/videos/{slugData?}', 'VideoController@search')
        ->name('videos_searchVideos')
        ->where('slugData', '.*');

    Route::get('/search/{slugData?}', 'VideoController@search')
        ->name('videos_search')
        ->where('slugData', '.*');

    Route::get('/tags/show/{start?}', 'TagsController@getAll');

    Route::get('/tags/{tag}/reels/{slugData?}', 'TagsController@reels')
        ->name('tags.reels')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/tags/{tag}/videos/{slugData?}', 'TagsController@index')
        ->name('tags.videos')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/tags/{tag}/{slugData?}', 'TagsController@index')
        ->name('tags.all')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/upload','UploadController@index')->middleware(['auth', 'verified']);

    Route::get('/create-reel/{slugData?}', 'VideoController@createReel')
        ->name('create-reel')
        ->where('slugData', '.*');

    Route::get('/video/{slug}', 'VideoController@index');

    Route::get('/videos/searchsuggestions', 'VideoController@searchSuggestions');

    Route::get('/videos/{slugData?}', 'HomeController@index')
        ->name('all-videos')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::get('/{slugData?}', 'HomeController@index')
        ->name('home')
        ->where('slugData', '.*')
        ->middleware(['slugDataSixParts', 'addMergeParamsBySlugData']);

    Route::post('/account/delete', 'UserController@deleteUser')
        ->middleware(['auth', 'verified'])
        ->name('user.delete');

    Route::post('/account/get-verified', 'UserController@getVerified')->middleware(['auth', 'verified']);

    Route::post('/account/reset-password', 'UserController@resetPassword')
        ->middleware(['auth', 'verified'])
        ->name('user.reset.password');

    Route::post('/account/update', 'UserController@updateInfo')
        ->middleware(['auth', 'verified'])
        ->name('user.update.info');

    Route::post('/contact','InfoController@contactSend')->name('contact.us');
    Route::post('/content-removal','InfoController@contentRemovalSend')->name('remove.content');
    Route::post('/deletevideo', 'VideoController@deleteVideo');
    Route::post('/follow', 'VideoController@follow');
    Route::post('/information/dmcaform','InfoController@dmcaSend')->name('dmca');
    Route::post('/library/add','UploadController@libraryAdd')->middleware(['auth', 'verified'])->name('library.add');
    Route::post('/preferences', 'UserController@setPreferencesData')->name('preferences');
    Route::post('/library/edit','UploadController@libraryEdit')->middleware(['auth', 'verified'])->name('library.edit');
    Route::post('/uploadfile','UploadController@uploadFile')->middleware(['auth', 'verified'])->name('upload.file');
    Route::post('/site/toggle','Voyager\SitesController@toggle');
    Route::post('/short-site/toggle','Voyager\ShortsSitesController@toggle');
    Route::post('/video/{id}/make-reel', 'VideoController@makeReel')->name('make_reel');
    Route::post('/thumb_click', 'VideoController@processEnhancedThumbnailClick');
    Route::post('/togglefollower', 'VideoController@toggleFollower');
    Route::post('/togglefollowing', 'VideoController@toggleFollowing');

    Route::post('/video/showhide', 'VideoController@showHideVideo')
        ->middleware(['auth', 'verified'])
        ->name('show.hide.video');

    Route::post('/reel/showhide', 'VideoController@showHideReel')
        ->middleware(['auth', 'verified'])
        ->name('show.hide.reel');
});

if (\request()->getSchemeAndHttpHost() == env('APP_URL')) {
    $brokenURL = DB::select("select count(`url`) as `cnt` from `broken_urls` where `url` = '" . trim(str_replace([env('APP_URL') . '/', "'"], ['', "''"], url()->current()), '/') . "'");

    if ($brokenURL[0]->cnt) {
        header('Location: /', true, 301);
        exit;
    }
}

Route::get('/{slug?}', 'DomainsController@index');
