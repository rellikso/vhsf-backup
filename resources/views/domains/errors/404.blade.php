@extends('domains/layouts/base')

@section('content')
    <main class="error404">
        <div class="error404__container">
            <div class="error404__top">
                <div class="error404-container">
                    <h2 class="error404-title">404</h2>
                    <div class="error404-subtitle">Page not found</div>
                    <div class="error404-info">Oops, the page you requested seems to be non-existent. If you are confident your request is 100% correct, please get in touch with us.</div>
                    <a class="error404-button-back" href="/">Return to Home Page</a>
                    <div class="error404-underline"></div>
                </div>
            </div>
        </div>
    </main>
@endsection
