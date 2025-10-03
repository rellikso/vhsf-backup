@php
  $pageTitle = 'Terms - ' . setting('site.title');
  $pageDescription = setting('site.description');
  $pageKeywords = setting('site.keywords');
@endphp

@extends('layouts/base')

@section('content')
	<main class="terms-conditions info__main">
		<div class="info__main-wrapper info__main-wrapper--height500">
			<h1 class="info__title">Terms</h1>
			<h2 class="info__subtitle">Title</h2>
			<p class="info__paragraph">
				We take claims of copyright infringement seriously.
			</p>
		</div>
	</main>
@endsection
