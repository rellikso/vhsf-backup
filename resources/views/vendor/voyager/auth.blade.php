@php
	$localStorageURL = env('LOCAL_STORAGE_URL', env('APP_URL') . '/storage');
    $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
@endphp

<!DOCTYPE html>
<html lang="{{ config('app.locale') }}" dir="{{ __('voyager::generic.is_rtl') == 'true' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="none" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="admin login">
    <title>@yield('title', 'Admin - '.Voyager::setting("admin.title"))</title>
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
</head>
<body class="body-login">
	@if(!$errors->isEmpty())
		<div class="alert alert--error">
			<ul class="list-unstyled">
				@foreach($errors->all() as $err)
					<li>{{ $err }}</li>
				@endforeach
			</ul>
		</div>
	@endif
	<div class="body-login__panel">
		<div class="body-login__logo">
			<img src="{{ staticAsset('/images/logo-main.svg') }}" alt="Midnight logo">
		</div>
		<h1 class="body-login__title">{{ __('voyager::login.signin_below') }}</h1>
		<form class="body-login__form" action="{{ route('voyager.login') }}" method="POST">
			{{ csrf_field() }}
			<div id="emailGroup">
				<label class="body-login__label">{{ __('voyager::generic.email') }}</label>
				<input class="body-login__input" type="text" name="email" id="email" value="{{ old('email') }}" placeholder="{{ __('voyager::generic.email') }}" class="form-control" required>
			</div>
			<div id="passwordGroup">
				<label class="body-login__label">{{ __('voyager::generic.password') }}</label>
				<input class="body-login__input" type="password" name="password" placeholder="{{ __('voyager::generic.password') }}" class="form-control" required>
			</div>
			<div class="body-login__checkbox-wrapper" id="rememberMeGroup">
				<input class="body-login__checkbox" type="checkbox" name="remember" id="remember" value="1">
				<label class="body-login__label-for" for="remember">{{ __('voyager::generic.remember_me') }}</label>
			</div>
			<button class="regular-button regular-button--light body-login__button" type="submit">
				{{ __('voyager::generic.login') }}
			</button>
		</form>
		<div style="clear:both"></div>
	</div>

	<script>
		const btn=document.querySelector('button[type="submit"]'),form=document.forms[0];btn.addEventListener("click",e=>{form.checkValidity()?(btn.querySelector(".signingin").className="signingin",btn.querySelector(".signin").className="signin hidden"):e.preventDefault()});const email=document.querySelector('[name="email"]');email.focus(),document.getElementById("emailGroup").classList.add("focused"),email.addEventListener("focusin",function(e){document.getElementById("emailGroup").classList.add("focused")}),email.addEventListener("focusout",function(e){document.getElementById("emailGroup").classList.remove("focused")});const password=document.querySelector('[name="password"]');password.addEventListener("focusin",function(e){document.getElementById("passwordGroup").classList.add("focused")}),password.addEventListener("focusout",function(e){document.getElementById("passwordGroup").classList.remove("focused")});const alert=document.querySelector(".alert");alert&&(alert.style.top="90px",new Promise(e=>{let t=setTimeout(()=>{alert.removeAttribute("style"),clearTimeout(t),e()},5e3)}).then(e=>{let t=setTimeout(()=>{alert.remove(),clearTimeout(t)},2e3)}));
	</script>
</body>
</html>
