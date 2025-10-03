@extends('layouts/base')

@section('content')
	<main class="contact info__main">
		<div class="info__main-wrapper">
			<h1 class="info__title">Contact Us</h1>
			<h2 class="info__subtitle">Midnight Support</h2>
			<p class="info__paragraph info__paragraph--mb16">
				Need help? Please fill out the form below. If you have a Midnight account, please log into your account first to help us expedite your request.
			</p>
			<p class="info__paragraph">
				For any content removal requests please use our
				<a class="interactive-link--underlined" href="/content-removal">content removal form</a>
			</p>
			<form method="POST" action="{{ route('contact.us') }}">
				{{ csrf_field() }}
				<label class="info__label">E-mail</label>
				<input class="info__input" type="email" name="email" id="email" value="{{ old('email') ?? $user['email'] ?? '' }}" placeholder="E-mail" required autocomplete="off">
				<label class="info__label">Name</label>
				<input class="info__input" type="text" name="name" id="name" value="{{ old('name') ?? $user['name'] ?? '' }}" placeholder="Name" required autocomplete="off">
				<label class="info__label">Support type</label>
				<div class="info__select-wrapper info__select-wrapper--short">
					<select class="info__select" name="type" id="contactSelect">
						<option value="">Select categories</option>
						<option value="Option 0"{{ (old('type') == 'Option 0' ? ' selected' : '') }}>Option 0</option>
						<option value="Option 1"{{ (old('type') == 'Option 1' ? ' selected' : '') }}>Option 1</option>
						<option value="Option 2"{{ (old('type') == 'Option 2' ? ' selected' : '') }}>Option 2</option>
						<option value="Option 3"{{ (old('type') == 'Option 3' ? ' selected' : '') }}>Option 3</option>
					</select>
				</div>
				<div class="contact__textarea-wrapper">
					<label class="info__label">Message</label>
					<textarea class="contact__textarea info__textarea" name="message" id="message" maxlength="300" placeholder="Message">{{ old('message') ?? '' }}</textarea>
					<span class="info__counter">
						<span id="messageCounter">0</span>
						/300
					</span>
				</div>
				<button class="regular-button regular-button--light info__button" type="submit">Send message</button>
			</form>
		</div>
	</main>
@endsection
