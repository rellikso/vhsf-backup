@php
    $localStorageURL = env('LOCAL_STORAGE_URL', env('APP_URL') . '/storage');
    $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
@endphp

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title')</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.gstatic.com">
        <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet">

        <!-- Styles -->
        <style>
            html, body {
                background-color: #fff;
                color: #636b6f;
                font-family: 'Nunito', sans-serif;
                font-weight: 100;
                height: 100vh;
                margin: 0;
            }

            .full-height {
                height: 100vh;
            }

            .flex-center {
                align-items: center;
                display: flex;
                justify-content: center;
            }

            .position-ref {
                position: relative;
            }

            .content {
                text-align: center;
            }

            .title {
                font-size: 36px;
                padding: 20px;
            }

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
    </head>
    <body>
        <div class="flex-center position-ref full-height">
            <div class="content">
                <div class="title">
                    @yield('message')
                </div>
            </div>
        </div>
    </body>
</html>
