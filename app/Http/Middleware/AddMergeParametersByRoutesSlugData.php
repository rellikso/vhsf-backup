<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Constants\RegExpPattern as Pattern;
use App\Constants\RoutePath;
use Illuminate\Support\Facades\Route;

class AddMergeParametersByRoutesSlugData
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {

        $currentRoute = Route::current();
        if($currentRoute->hasParameter('slugData')) {

            // If url, for example, https://midnight.com/year/longest/popular?name=ggg, $route = ['slugData' => 'year/longest/popular']:
            // If url, for example, https://midnight.com, $route = []:
            $route = $currentRoute->parametersWithoutNulls();

            // $route = [[0] => 'year', [1] => 'longest', [2] => 'popular']:
            $route = explode('/', $route['slugData']);

            if (in_array($route[0], RoutePath::ROUTE_PATH_TIME_ORDER)) {
                switch ($route[0]) {
                    case 'hour':
                    case 'today':
                    case 'week':
                    case 'month':
                    case 'year':
                    case 'all_time':
                        $request->merge([
                            'created_at' => $route[0],
                        ]);
                    break;
                    case 'newest':
                        $request->merge([
                            'orderby' => 'created_at',
                        ]);
                    break;
                    case 'random':
                        $request->merge([
                            'orderby' => 'random',
                        ]);
                    break;
                    case 'longest':
                        $request->merge([
                            'orderby' => 'duration',
                        ]);
                    break;
                    case 'top-rated':
                        $request->merge([
                            'orderby' => 'likes_percent',
                        ]);
                    break;
                    case 'popular':
                        $request->merge([
                            'orderby' => 'views',
                        ]);
                    break;
                }
            } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[0])) {
                $request->merge([
                    'duration' => explode('-', $route[0]),
                ]);
            } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[0])) {
                $request->merge([
                    'resolution' => $route[0],
                ]);
            } elseif ($route[0] == 'page') {
                if (!array_key_exists(1, $route) || (array_key_exists(1, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[1]))) {
                    return abort(404);
                } else {
                    if ($route[1] > 1) {
                        $request->merge([
                            'page' => $route[1],
                        ]);
                    }

                    unset($route[1]);
                }
            } else {
                return abort(404);
            }

            unset($route[0]);

            if (array_key_exists(1, $route)) {
                if (in_array($route[1], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[1]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                        break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                        break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                        break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                        break;
                        case 'popular':
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                        break;
                    }
                } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])) {
                    $request->merge([
                        'duration' => explode('-', $route[1]),
                    ]);
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])) {
                    $request->merge([
                        'resolution' => $route[1],
                    ]);
                } elseif ($route[1] == 'page') {
                    if (!array_key_exists(2, $route) || (array_key_exists(2, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[2]))) {
                        return abort(404);
                    } else {
                        if ($route[2] > 1) {
                            $request->merge([
                                'page' => $route[2],
                            ]);
                        }

                        unset($route[2]);
                    }
                } else {
                    return abort(404);
                }

                unset($route[1]);
            }

            if (array_key_exists(2, $route)) {
                if (in_array($route[2], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[2]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                        break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                        break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                        break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                        break;
                        case 'popular':
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                        break;
                    }
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])) {
                    $request->merge([
                        'resolution' => $route[2],
                    ]);
                } elseif ($route[2] == 'page') {
                    if (!array_key_exists(3, $route) || (array_key_exists(3, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[3]))) {
                        return abort(404);
                    } else {
                        if ($route[3] > 1) {
                            $request->merge([
                                'page' => $route[3],
                            ]);
                        }

                        unset($route[3]);
                    }
                } else {
                    return abort(404);
                }

                unset($route[2]);
            }

            if (array_key_exists(3, $route)) {
                if (in_array($route[3], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[3]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                        break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                        break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                        break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                        break;
                        case 'popular':
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                        break;
                    }
                } elseif ($route[3] == 'page') {
                    if (!array_key_exists(4, $route) || (array_key_exists(4, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[4]))) {
                        return abort(404);
                    } else {
                        if ($route[4] > 1) {
                            $request->merge([
                                'page' => $route[4],
                            ]);
                        }

                        unset($route[4]);
                    }
                } else {
                    return abort(404);
                }

                unset($route[3]);
            }

            if (array_key_exists(4, $route)) {
                if ($route[4] == 'page') {
                    if (!array_key_exists(5, $route) || (array_key_exists(5, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[5]))) {
                        return abort(404);
                    } else {
                        if ($route[5] > 1) {
                            $request->merge([
                                'page' => $route[5],
                            ]);
                        }

                        unset($route[5]);
                    }
                } else {
                    return abort(404);
                }

                unset($route[4]);
            }

            if (!empty($route))
                return abort(404);

        }

        return $next($request);
    }
}
