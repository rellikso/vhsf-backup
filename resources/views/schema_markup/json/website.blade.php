<script type="application/ld+json">
{
    "@context": "http://schema.org",
    "url": "{{ env('APP_URL', 'https://midnight.com') }}",
    "@type": "WebSite",
    "potentialAction": {
        "@type": "SearchAction",
        "target": "{{ env('APP_URL', 'https://midnight.com') }}/video/search?search={search_term_string}",
        "query-input": "required name=search_term_string"
    }
}
</script>
