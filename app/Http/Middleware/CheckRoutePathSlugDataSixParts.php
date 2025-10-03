<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Constants\RegExpPattern as Pattern;
use App\Constants\RoutePath;
use Illuminate\Support\Facades\Route;

class CheckRoutePathSlugDataSixParts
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

            // Checking that the route matches the criteria. If it doesn't, return 404:
            if (
                (
                    // The $route[0] must be in the ['hour', 'today', 'week', ...]. If not - return 404:
                    !in_array($route[0], RoutePath::ROUTE_PATH_TIME_ORDER_PAGE)
                    &&
                    // If the $route[0] match the regular expression, return the home page; if don't - return 404:
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[0])
                    &&
                    // If the $route[0] match the regular expression, return the home page; if don't - return 404:
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[0])
                    &&
                    // If the $route[0] match the regular expression, return the home page; if don't - return 404:
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[0])
                )
                ||
                (
                    array_key_exists(1, $route)
                    &&
                    !in_array($route[1], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[1])
                )
                ||
                (
                    array_key_exists(2, $route)
                    &&
                    !in_array($route[2], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[2])
                )
                ||
                (
                    array_key_exists(3, $route)
                    &&
                    !in_array($route[3], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[3])
                )
                ||
                (
                    array_key_exists(4, $route)
                    &&
                    $route[4] !='page'
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[4])
                )
                ||
                (
                    array_key_exists(5, $route)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[5])
                )
            ) {
                return abort(404);
            }

        }

        return $next($request);
    }
}
