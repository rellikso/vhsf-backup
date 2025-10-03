@php
  $old = old('url');
@endphp

@extends('layouts/base')

@section('content')
	<main class="content-removal info__main">
		<div class="info__main-wrapper">
			<h1 class="info__title">Content Removal</h1>
			<h2 class="info__subtitle">Report abusive or illegal content</h2>
			<p>
				Midnight takes all content removal requests seriously and our dedicated support team works around the clock to quickly process and remove content that violates our
				<a class="interactive-link--underlined" href="/terms-and-conditions">Terms of Service</a>.
				<br>
				Your report is completely confidential. When you report content, the user who posted the content will not see your name or any information about you.
				<br>
				Please complete the form below should you be the victim of, or come across content that you have personal knowledge of as constituting:
			</p>
			<ul class="info__list">
				<li class="info__item">
					Non-consensual production and/or distribution of your image (including but not limited to such things as: revenge porn, blackmail, exploitation);
				</li>
				<li class="info__item">
					Content that reveals personally identifiable information (including but not limited to such things as: name, address, phone number, IP address);
				</li>
				<li class="info__item">
					Content that violates our Child Sexual Abuse Material Policy “CSAM”; OR
				</li>
				<li class="info__item">
					Otherwise abusive and/or illegal content
				</li>
			</ul>
			<p class="info__paragraph">
				You may not like everything you see on Midnight. For content that you think is inappropriate or think may violate our Terms of Service, we invite our Midnight community to use our Flagging feature.
			</p>
			<form method="POST" action="{{ route('remove.content') }}">
				{{ csrf_field() }}
				<label class="info__label">E-mail</label>
				<input class="info__input" type="email" name="email" id="email" value="{{ old('email') ?? $user['email'] ?? '' }}" placeholder="E-mail" required autocomplete="off">
				<label class="info__label">Confirm e-mail</label>
				<input class="info__input" type="email" name="confirmEmail" id="confirmEmail" value="{{ old('confirmEmail') ?? $user['email'] ?? '' }}" placeholder="Confirm e-mail" required autocomplete="off">
				<label class="info__label">Legal name</label>
				<input class="info__input" type="text" name="legalNameFirst" id="legalNameFirst" value="{{ old('legalNameFirst') ?? $user['name'] ?? '' }}" placeholder="Legal name" required autocomplete="off">
				<div class="content-removal__inputs-wrapper">
					<span class="info__label">You are reporting</span>
					<div class="info__input-wrapper info__input-wrapper--mt8">
						<input type="checkbox" name="checkOwner" id="checkOwner" value="1"{{ (old('checkOwner') ? ' checked' : '') }}>
						<label>Abusive or illegal content</label>
					</div>
					<div class="info__input-wrapper info__input-wrapper--mt8">
						<input type="checkbox" name="checkSure" id="checkSure" value="1"{{ (old('checkSure') ? ' checked' : '') }}>
						<label>Copyright infringement</label>
					</div>
				</div>
				<div class="content-removal__url-wrapper info__url-wrapper">
					<label class="info__label">URL of the content you are reporting</label>
					<input class="info__input info__input--long info__input--mb0" type="url" name="url[]" id="url" value="{{ (is_array(old('url')) && array_key_exists(0, old('url')) ? old('url')[0] : (isset($videoURL) ? $videoURL :'')) }}" placeholder="Enter url here" required autocomplete="off">
					@if(!is_null($old))
							@foreach($old as $key => $url)
									@if($key != 0)
									<div class="info__url-additional">
											<input class="info__input info__input--long info__input--additional" type="url" name="url[]" value="{{ $url }}" placeholder="Enter url here" autocomplete="off">
											<button class="regular-button regular-button--dark info__button info__button--delete" type="button">
												<img class="info__button--delete-img" src="{{ staticAsset('/images/trash-can.svg') }}" alt="Trash can icon">
										</button>
									</div>
									@endif
							@endforeach
					@endif
				</div>
				<button class="regular-button regular-button--dark info__button info__button--plus" id="contentRemovalPlusButton" type="button">
					<img src="{{ staticAsset('/images/plus.svg') }}" alt="Plus icon">
					Add another url
				</button>
				<div class="content-removal__inputs-wrapper content-removal__inputs-wrapper--radio">
					<span class="info__label">
						Do you appear in this content or have first-hand knowledge that the content violates our
						<a class="interactive-link--underlined" href="/privacy-policy">Non-consensual Content Policy</a>
						or
						<a class="interactive-link--underlined" href="/privacy-policy">CSAM Policy</a>?
					</span>
					<div class="info__input-wrapper info__input-wrapper--mt8">
						<input type="radio" name="nonconsensual" id="radioNo" value="0"{{ (old('radio') && old('radio') == 0 ? ' checked' : (old('radio') && old('radio') == 1 ? '' : ' checked')) }}>
						<label>No</label>
					</div>
					<div class="info__input-wrapper info__input-wrapper--mt8">
						<input type="radio" name="nonconsensual" id="radioYes" value="1"{{ (old('radio') && old('radio') == 1 ? ' checked' : '') }}>
						<label>Yes</label>
					</div>
				</div>
				<h2 class="info__subtitle">Additional Information</h2>
				<p>
					Please provide any additional information which might help us to resolve your request. If you are submitting a request on the behalf of someone else appearing in the content, please provide your association to this person.
				</p>
				<div class="content-removal__textarea-wrapper">
					<label class="info__label">Additional information</label>
					<textarea class="content-removal__textarea info__textarea" name="additionalInformation" id="additionalInformation" maxlength="300" placeholder="...">{{ (old('additionalInformation') ? old('additionalInformation') : '') }}</textarea>
					<span class="info__counter">
						<span id="messageCounter">0</span>
						/300
					</span>
				</div>
				<p class="info__paragraph--mb0">
					Please be aware that abuse of this content removal request process hinders our team’s ability to process valid and actionable removal requests.
				</p>
				<h2 class="info__subtitle">Digital Signature</h2>
				<p class="info__paragraph--mb16">
					By typing your name in the field below, you guarantee that you are the person being named and represented on this form and that all provided information is accurate.
				</p>
				<label class="info__label">Legal name</label>
				<input class="info__input" type="text" name="legalNameSecond" id="legalNameSecond" value="{{ old('legalNameSecond') ?? $user['name'] ?? '' }}" placeholder="Legal name" required autocomplete="off">
				<button class="regular-button regular-button--light info__button" type="submit">Send message</button>
				<h2 class="info__subtitle">How we make sure a video never gets uploaded to Midnight again:</h2>
				<p>
					We use MediaWise®, a third-party automated audiovisual identification system, to assist us in identifying and blocking content from being uploaded by users. Videos uploaded to Midnight are compared against MediaWise®’s database of digital fingerprints. When a video is matched to a digital fingerprint, access to it is disabled. If you are interested in having your content digitally fingerprinted by the provider of the automated audiovisual identification system we use.
				</p>
			</form>
		</div>
	</main>
@endsection
