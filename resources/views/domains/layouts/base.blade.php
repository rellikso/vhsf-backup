@php
    /*
    use App\Models\Categories;
    use App\Models\CategoryUser;
    use App\Models\Reels;
    use App\Models\Tags;
    use App\Models\TagUser;
    use TCG\Voyager\Models\Role;
    use App\Actions\Users\SetRoles;

    if (!isset($user))
        $user = request()->user();

    if (!isset($user_id))
        $user_id = $user ? $user->id : NULL;

    $old = old('url');

    if (!isset($categoriesList)) {
          $categoriesListTop = categoriesList(request(), 0 , '', setting('site.top_menu_cats'), TRUE);
    } else {
        if (!isset($categoriesListTop)) {
          $categoriesListList = $categoriesList;
          shuffle($categoriesListList);
          $categoriesListTop = array_slice($categoriesListList, 0, setting('site.top_menu_cats'));
        }
    }

    SetRoles::SetRolesSession();

    $roles = Session::get('roles');

    if (!isset($preferences)) {
      $preferences = [
          'categories' => [],
          'tags' => [],
      ];

      if (!$user_id && request()->hasCookie('preferences') !== FALSE) {
          $preferences = json_decode(request()->cookie('preferences'), TRUE);
      } else if ($user_id) {
          $preferences['categories'] = CategoryUser::where('user_id', '=', $user_id)
              ->pluck('category_id')
              ->toArray();

          $preferences['tags'] = TagUser::where('user_id', '=', $user_id)
              ->pluck('tag_id')
              ->toArray();
      }

      if (!empty($preferences['categories'])) {
          $prefCats = Categories::where('hidden', '=', 0)
              ->whereIn('id', $preferences['categories'])
              ->pluck('id')
              ->toArray();

          $preferences['categories'] = $prefCats;
      }

      if (!empty($preferences['tags'])) {
          $prefTags = Tags::where('hidden', '=', 0)
              ->whereIn('id', $preferences['tags'])
              ->pluck('id')
              ->toArray();

          $preferences['tags'] = $prefTags;
      }
    }

    $lastPopularReel = Reels::where('public', '=', 1)
        ->orderBy('views', 'desc')
        ->limit(1)
        ->pluck('slug')
        ->toArray();
    */

    $localStorageURL = env('LOCAL_STORAGE_URL', env('APP_URL') . '/storage');
    $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-Q898NCPZJ8"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-Q898NCPZJ8');
  </script>

  {{--
  <script>
    let local_storage_url = '{{ $localStorageURL }}',
        assets_url = '{{ $assetsURL }}';

        0>document.referrer.indexOf('{{ env('APP_URL') }}')&&"/"===location.pathname&&/Android|webOS|iPhone|iPad|iPod|BlackBerry|BB|PlayBook|IEMobile|Windows Phone|Kindle|Silk|Opera Mini/i.test(navigator.userAgent)&&(location.href='{{ env('APP_URL') }}/reel/{{ $lastPopularReel[0] }}');
  </script>
  --}}

  <meta charset="UTF-8"/>
  <meta
    name="viewport"
    content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0"
  />
  <link rel="apple-touch-icon" sizes="57x57" href="{{ staticAsset('/images/favicon/apple-icon-57x57.png') }}">
  <link rel="apple-touch-icon" sizes="60x60" href="{{ staticAsset('/images/favicon/apple-icon-60x60.png') }}">
  <link rel="apple-touch-icon" sizes="72x72" href="{{ staticAsset('/images/favicon/apple-icon-72x72.png') }}">
  <link rel="apple-touch-icon" sizes="76x76" href="{{ staticAsset('/images/favicon/apple-icon-76x76.png') }}">
  <link rel="apple-touch-icon" sizes="114x114" href="{{ staticAsset('/images/favicon/apple-icon-114x114.png') }}">
  <link rel="apple-touch-icon" sizes="120x120" href="{{ staticAsset('/images/favicon/apple-icon-120x120.png') }}">
  <link rel="apple-touch-icon" sizes="144x144" href="{{ staticAsset('/images/favicon/apple-icon-144x144.png') }}">
  <link rel="apple-touch-icon" sizes="152x152" href="{{ staticAsset('/images/favicon/apple-icon-152x152.png') }}">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ staticAsset('/images/favicon/apple-icon-180x180.png') }}">
  <link rel="icon" type="image/png" sizes="192x192"  href="{{ staticAsset('/images/favicon/android-icon-192x192.png') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ staticAsset('/images/favicon/favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="96x96" href="{{ staticAsset('/images/favicon/favicon-96x96.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ staticAsset('/images/favicon/favicon-16x16.png') }}">
  <link rel="manifest" href="{{ staticAsset('/images/favicon/manifest.json') }}">
  <meta name="msapplication-TileColor" content="#ffffff">
  <meta name="msapplication-TileImage" content="{{ staticAsset('/images/favicon/ms-icon-144x144.png') }}">
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <meta http-equiv="X-UA-Compatible" content="ie=edge"/>
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="theme-color" content="#0c0d16">
  <meta name="apple-mobile-web-app-status-bar-style" content="#0c0d16">
  <link rel="stylesheet" href="{{ staticAsset(str_replace('/assets', '', mix('/assets/css/site.css'))) }}"/>

  <style type="text/css">
    .xh-flag {
      background-image: url('{{ $assetsURL }}/images/flags_2.png');
    }

    input[type='checkbox']:checked {
      background: url('{{ $assetsURL }}/images/fullcheck.svg');
    }

    input[type='radio']:checked {
      background: url('{{ $assetsURL }}/images/fullradio.svg');
    }

    .author-page {
      &__top {
        background: url('{{ $assetsURL }}/images/horizontaldummy.jpg') top center/cover no-repeat;

        @media (max-width: 1350px) {
          background: url('{{ $assetsURL }}/images/horizontaldummy.jpg') center center/cover no-repeat;
        }
      }
    }

    .choices {
      &[data-type*='select-one']::after {
        content: url('{{ $assetsURL }}/images/arrow-down.svg');
      }
    }

    .video-js .vjs-play-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/play-small.svg');
    }

    .video-js .vjs-big-play-button .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/play.svg');
    }

    .video-js .vjs-play-control.vjs-playing .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/pause-small.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-0 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-mute.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-1 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-low.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-2 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-medium.svg');
    }

    .video-js .vjs-mute-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-high.svg');
    }

    .video-js .vjs-fullscreen-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/zoom-out.svg');
    }

    .video-js.vjs-fullscreen .vjs-fullscreen-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/zoom-in.svg');
    }

    .vjs-quality-selector .vjs-icon-placeholder::before {
      content: url('{{ $assetsURL }}/images/player/settings.svg');
    }

    .video-js .vjs-play-control.vjs-ended .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/replay.svg');
    }

    .video-js .vjs-touch-overlay .vjs-play-control.vjs-paused .vjs-icon-placeholder:before {
      background-image: url('{{ $assetsURL }}/images/player/play.svg');
    }

    .video-js .vjs-touch-overlay .vjs-play-control .vjs-icon-placeholder:before {
      background-image: url('{{ $assetsURL }}/images/player/pause.svg');
    }

    .paginate_button.previous a::before {
      content: url('{{ $assetsURL }}/images/slide-arrow.svg');
    }

    .paginate_button.next a::after {
      content: url('{{ $assetsURL }}/images/slide-arrow.svg');
    }
  </style>

  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css"
    crossorigin="anonymous"
  />
  @if(isset($pageTitle))
    <title>{!! $pageTitle ?? '' !!}</title>
    <meta name="description" content="{!! $pageDescription ?? '' !!}" />
    <meta name="keywords" content="{!! $pageKeywords ?? '' !!}" />
    <meta property="og:title" content="{!! $pageTitle ?? '' !!}" />
    @sectionMissing('open_graph')
      <meta property="og:image" content="{{ staticAsset('/images/og-logo.jpg') }}" />
    @endif
    @yield('open_graph')
  @else
    @yield('inertia')
  @endif

  @yield('viewsScripts')
</head>
<body>
{{--
@section('header')
  @include('domains/header/index')

  @if ($errors->any())
    <div class="alert alert--error">
      <ul>
        @foreach ($errors->all() as $error)
          @php
            if (preg_match('/(?<=\s)url\.\d+(?=\s)/si', $error, $regs)) {
                $result = $regs[0];
                $resultArr = explode('.', $result);
                $error = str_replace($result, (empty($old[$resultArr[1]]) ? $resultArr[0] : $old[$resultArr[1]]), $error);
            }
          @endphp
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if (session('error'))
    <div class="alert alert--error">
      {{ session('error') }}
    </div>
  @endif

  @if (session('success'))
    <div class="alert alert--success">
      {{ session('success') }}
    </div>
  @endif

  @if (session('status'))
    <div class="alert alert--success">
      {{ session('status') }}
    </div>
  @endif

  @include('mobile_menus/burger_menu')

  @include('mobile_menus/search_menu')

  @if(!is_null($user_id))
    @include('mobile_menus/user_menu')
  @endif
@show
--}}

@yield('content')

{{--
@section('footer')
  @include('domains/footer/index')
@show
--}}

@section('footerScripts')
  <script src="{{ staticAsset(str_replace('/assets', '', mix('/assets/js/site.js'))) }}"></script>
@show
</body>
</html>
