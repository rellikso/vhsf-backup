<?php

namespace App\Constants;

class RoutePath
{

    /** @var array ROUTE_PATH_TIME_ORDER_PAGE constant */
    const ROUTE_PATH_TIME_ORDER_PAGE = ['hour', 'today', 'week', 'month', 'year', 'all_time', 'newest', 'longest', 'random', 'popular', 'top-rated', 'page'];
    // RoutePath::ROUTE_PATH_TIME_ORDER_PAGE

    /** @var array ROUTE_PATH_TIME_ORDER constant */
    const ROUTE_PATH_TIME_ORDER = ['hour', 'today', 'week', 'month', 'year', 'all_time', 'newest', 'longest', 'random', 'popular', 'top-rated'];
    // RoutePath::ROUTE_PATH_TIME_ORDER

    /** @var array ROUTE_PATH_ORDER_PAGE constant */
    const ROUTE_PATH_ORDER_PAGE = ['newest', 'longest', 'random', 'popular', 'top-rated', 'page'];
    // RoutePath::ROUTE_PATH_ORDER_PAGE

    /** @var array ROUTE_PATH_ORDER constant */
    const ROUTE_PATH_ORDER = ['newest', 'longest', 'random', 'popular', 'top-rated'];
    // RoutePath::ROUTE_PATH_ORDER

}