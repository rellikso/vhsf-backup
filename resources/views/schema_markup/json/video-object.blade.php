<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "VideoObject",
        "name": "{{ $title }}",
        "url": "{{ env('APP_URL', 'https://midnight.com') }}{{ $url }}",
        @if($description)
        "description": "{{ $description }}",
        @endif
        "thumbnailUrl": "{{ env('APP_URL', 'https://midnight.com') }}{{ $thumbnailUrl }}",
        "duration": "{{ convertToISO8601($duration) }}",
        @if($uploadDate)
        "uploadDate": "{{ $uploadDate }}",
        @endif
        "contentUrl": "{{ $contentUrl }}",
        "inLanguage": "EN",
        "interactionStatistic": [
        {
            "@type": "InteractionCounter",
            "interactionType": { "@type": "WatchAction" },
            "userInteractionCount": "{{ $watchAction }}"
        },
        {
            "@type": "InteractionCounter",
            "interactionType": { "@type": "LikeAction" },
            "userInteractionCount": "{{ $likeAction }}"
        }@if($bookmarkAction),
        {
            "@type": "InteractionCounter",
            "interactionType": { "@type": "BookmarkAction" },
            "userInteractionCount": "{{ $bookmarkAction }}"
        }
        @endif
        {{--,
        {
            "@type": "InteractionCounter",
            "interactionType": { "@type": "ShareAction" },
            "userInteractionCount": 2
        }--}}
        ],
        "publisher": {
        "@type": "Organization",
        "name": "{{ $authorName }}",
        "url": "{{ env('APP_URL', 'https://midnight.com') }}{{ $authorUrl }}",
        @if($authorLogo)
        "logo": "{{ $authorLogo }}",
        @endif
        {{--"sameAs": [
            "https://twitter.com/bangbros",
            "https://www.instagram.com/bangbros/"
        ],--}}
        "areaServed": "Worldwide"
        }
    }
</script>

