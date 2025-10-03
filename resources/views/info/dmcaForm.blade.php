@php
  $old = old('url');
@endphp

@extends('layouts/base')

@section('content')
	<main class="dmca-form info__main">
		<div class="info__main-wrapper">
			<h1 class="info__title">DMCA Takedown Form</h1>
			<h2 class="info__subtitle">Reporting claims of copyright infringement</h2>
			<form method="POST" action="{{ route('dmca') }}">
				{{ csrf_field() }}
				<div class="dmca-form__url-wrapper info__url-wrapper">
					<label class="info__label">Location (URL) of the allegedly infringing work or material</label>
					<input class="info__input info__input--long info__input--mb0" type="url" name="url[]" id="url" value="{{ (is_array(old('url')) && array_key_exists(0, old('url')) ? old('url')[0] : '') }}" placeholder="Enter url here" required autocomplete="off">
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
				<label class="info__label">Description of the work claimed to be infringed</label>
				<div class="info__select-wrapper">
					<select class="info__select" name="description" id="dmcaFormDescription">
						<option value="" selected>Select</option>
						<option value="Option 0"{{ (old('description') == 'Option 0' ? ' selected' : '') }}>Option 0</option>
						<option value="Option 1"{{ (old('description') == 'Option 1' ? ' selected' : '') }}>Option 1</option>
						<option value="Option 2"{{ (old('description') == 'Option 2' ? ' selected' : '') }}>Option 2</option>
						<option value="Option 3"{{ (old('description') == 'Option 3' ? ' selected' : '') }}>Option 3</option>
					</select>
				</div>
				<button class="regular-button regular-button--dark info__button info__button--plus" id="dmcaPlusButton" type="button">
					<img src="{{ staticAsset('/images/plus.svg') }}" alt="Plus icon">
					Add another url
				</button>
				<h2 class="info__subtitle">Please provide the following contact information</h2>
				<label class="info__label">First name</label>
				<input class="info__input" type="text" name="firstName" id="firstName" value="{{ old('firstName') ?? '' }}" placeholder="First name" required autocomplete="off">
				<label class="info__label">Last name</label>
				<input class="info__input" type="text" name="lastName" id="lastName" value="{{ old('lastName') ?? '' }}" placeholder="Last name" required autocomplete="off">
				<label class="info__label">Address</label>
				<input class="info__input" type="text" name="address" id="address" value="{{ old('address') ?? '' }}" placeholder="Address" required autocomplete="off">
				<label class="info__label">Copyright holder name (ex: company, stage name or full legal name):</label>
				<input class="info__input" type="text" name="copyrightHolder" id="copyrightHolder" value="{{ old('copyrightHolder') ?? '' }}" required autocomplete="off">
				<label class="info__label">City</label>
				<input class="info__input" type="text" name="city" id="city" value="{{ old('city') ?? '' }}" placeholder="City" required autocomplete="off">
				<label class="info__label">State/Region/Province</label>
				<input class="info__input" type="text" name="state" id="stateRegionProvince" value="{{ old('state') ?? '' }}" required autocomplete="off">
				<label class="info__label">Country</label>
				<div class="info__select-wrapper info__select-wrapper--short">
					<select class="info__select" name="country" id="dmcaFormCountry">
						<option value="">Select country</option>
						<option value="Great Britain"{{ (old('country') == 'Great Britain' ? ' selected' : '') }}>Great Britain</option>
						<option value="Germany"{{ (old('country') == 'Germany' ? ' selected' : '') }}>Germany</option>
						<option value="France"{{ (old('country') == 'France' ? ' selected' : '') }}>France</option>
						<option value="USA"{{ (old('country') == 'USA' ? ' selected' : '') }}>USA</option>
					</select>
				</div>
				<label class="info__label">Zip / Postal code</label>
				<input class="info__input" type="text" name="zip" id="postCode" value="{{ old('zip') ?? '' }}" placeholder="Zip / Postal code" required autocomplete="off">
				<label class="info__label">Phone</label>
				<input class="info__input" type="tel" name="phone" id="phone" value="{{ old('phone') ?? '' }}" placeholder="Phone" pattern="[^\+?([0-9]{1,2})\)?[-. ]?(\(?\d{3}\)?[\- ]?)?[\d\- ]{6,22}$" required autocomplete="off">
				<label class="info__label">E-mail</label>
				<input class="info__input" type="email" name="email" id="email" value="{{ old('email') ?? $user['email'] ?? '' }}" placeholder="E-mail" required autocomplete="off">
				<div class="dmca-form__checkboxes-wrapper">
					<span class="info__label">Check the following boxes to state that</span>
					<div class="info__input-wrapper info__input-wrapper--mt8">
						<input type="checkbox" name="checkOwner" id="checkOwner" value="1"{{ (old('checkOwner') ? ' checked' : '') }}>
						<label>Under penalty of perjury, you are the owner or an agent authorized to act on behalf of the owner of an exclusive right that is allegedly infringed.</label>
					</div>
					<div class="info__input-wrapper">
						<input type="checkbox" name="checkSure" id="checkSure" value="1"{{ (old('checkSure') ? ' checked' : '') }}>
						<label>You have a good faith belief that the use of the content in the manner complained of, is not authorized by the copyright owner, its agent, or the law.</label>
					</div>
					<div class="info__input-wrapper">
						<input type="checkbox" name="checkLiability" id="checkLiability" value="1"{{ (old('checkLiability') ? ' checked' : '') }}>
						<label>You acknowledge that you may be subject to liability if you knowingly make a material misrepresentation that activity is infringing. Fair use should also be taken into consideration.</label>
					</div>
					<div class="info__input-wrapper">
						<input type="checkbox" name="checkInformationAccurate" id="checkInformationAccurate" value="1"{{ (old('checkInformationAccurate') ? ' checked' : '') }}>
						<label>The information in this notification is accurate.</label>
					</div>
					<div class="info__input-wrapper">
						<input type="checkbox" name="checkAcknowledgeTermination" id="checheckAcknowledgeTerminationckKnowledgeTermination" value="1"{{ (old('checkAcknowledgeTermination') ? ' checked' : '') }}>
						<label>You acknowledge that abuse of this tool may result in termination of your account.</label>
					</div>
				</div>
				<h2 class="info__subtitle">Please note</h2>
				<p class="info__paragraph">
					The copyright owner’s name will be published on Pornhub in place of the disabled content. This will become part of the public record of your request, along with your description of the work(s) allegedly infringed. All the information provided in this DMCA Takedown Form (including your personal information) are part of the full takedown notice and may be forwarded to the uploader of the allegedly infringing content. By submitting this form you consent to having your information revealed in this way.
				</p>
				<p class="info__paragraph">
					We reserve the right to challenge abuses of the DMCA process, and your use of this form does not waive that right.
				</p>
				<label class="info__label">
					Type your full name here to provide your
					<br>
					electronic signature:</label>
				<input class="info__input" type="text" name="fullName" id="fullName" value="{{ old('fullName') ?? $user['name'] ?? '' }}" placeholder="Full name" required autocomplete="off">
				<button class="regular-button regular-button--light info__button" type="submit">Send message</button>
			</form>
		</div>
	</main>
@endsection
