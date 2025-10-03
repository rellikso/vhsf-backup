@extends('domains.layouts.base')

@php
use Illuminate\Support\Facades\Storage;
@endphp

@section('content')
    <main class="tag">
		<div class="tag__container">
            <div class="video-list-template video-list-template--full">
                @foreach ($videosToShow as $video)
                    <div class="video-list-template__item">
                        <a class="video-list-template__video-container" href="{{ env('APP_URL') }}/video/{{ $video['slug'] }}?utm_medium=referral&utm_source={{ $domainURL }}&utm_campaign=contentlist">
                            <div class="video-list-template__image-wrapper" data-video="{{ Storage::disk('public')->url($video['live_preview']) }}">
                                <img class="video-list-template__image" src="{{ Storage::disk('public')->url($video['preview']) }}" loading="lazy" alt="{{ $video['title'] }}">
                                <span class="video-list-template__duration">{{ $video['duration'] }}</span>
                                <div class="regular-over-display video-list-template__display"></div>
                            </div>
                        </a>
                        <div class="video-list-template__title-container">
                            <a class="interactive-link--regular video-list-template__title video-list-template__title--tag" href="{{ env('APP_URL') }}/video/{{ $video['slug'] }}?utm_medium=referral&utm_source={{ $domainURL }}&utm_campaign=contentlist">{{ $video['title'] }}</a>
                        </div>
                        <div class="video-list-template__info">
                            <div class="video-list-template__description">
                                <a class="interactive-link--regular video-list-template__author" href="{{ env('APP_URL') }}/author/{{ $video['user_slug'] }}?utm_medium=referral&utm_source={{ $domainURL }}&utm_campaign=contentlist">{{$video['user_name']}}</a>
                                <img src="{{staticAsset('/images/verified.svg')}}" alt="verified">
                            </div>
                            <div class="video-list-template__description">
                                <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
                                <span>
                                    {{ $video['likes_percent'] }}%
                                </span>
                            </div>
                            <div class="video-list-template__description">
                                <img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
                                <span>
                                    {{ $video['views'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="tag__line"></div>
            <div class="tag__list">
                <ul class="tag__list-wrapper tag__list-wrapper--gap-8">
                    @foreach ($tags as $tag)
                        <li class="tag__list-cattags">
                            <a href="{{ env('APP_URL') }}/tags/{{ $tag['slug'] }}?utm_medium=referral&utm_source={{ $domainURL }}&utm_campaign=contentlist" rel="tag">
                                {!! str_replace('-', ' ', ucfirst($tag['tag'])) !!}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </main>
@endsection
