@php
  $pageTitle = '18 U.S.C. Section 2257 Compliance Notice - ' . setting('site.title');
  $pageDescription = setting('site.description');
  $pageKeywords = setting('site.keywords');
@endphp

@extends('layouts/base')

@section('content')
	<main class="ttfs info__main">
		<div class="info__main-wrapper">
			<h1 class="info__title info__title--mb32 info__title--center">18 U.S.C. Section 2257 Compliance Notice</h1>
			<p class="info__paragraph">
				The operator of Midnight is not the producer (whether primary or secondary as defined in 18 U.S.C. § 2257) of any of the content found on Midnight. The operator’s activities, with respect to such content, are limited to the transmission, storage, retrieval, hosting and/or formatting of depictions posted by third party users, on areas of the website under the user's control.
			</p>
			<p class="info__paragraph">
				Please direct any request you may have regarding §2257 records in relation to any content found on Midnight, directly to the respective uploader, amateur, producer, studio or account holder of the content (“Verified Uploaders”).
			</p>
			<p class="info__paragraph">
				For further assistance in communicating with the Verified Uploaders or any questions regarding this notice, please contact Midnight’s compliance department at
				<a class="interactive-link--underlined" href="mailto:{!! setting('site.contact_email') !!}">support@midnight.com</a>.
			</p>
			<div>
				<p>
					Midnight abides by the following strict compliance procedures regarding uploaded content:
				</p>
				<ul class="info__list">
					<li class="info__item">
						All Verified Uploaders must be over eighteen (18) years of age (or age required by their State, jurisdiction or Country if more than 18 years old) and are personally identified and verified by Midnight at account activation prior to being able to upload, share and sell content on Midnight;
					</li>
					<li class="info__item">
						Prior to uploads, Midnight ensures that all Verified Uploaders, provide evidence or certify that:
						<ul class="info__list">
							<li class="info__item">
								all individuals appearing in the content are over the age of 18 years old (or minimal age required to appear in such content by their State, jurisdiction or Country if more than 18 years old); that they freely consented to appear in the content at the time of its production and agree to its upload on Midnight;
							</li>
							<li class="info__item">
								as producer of said content, the Verified Uploader certifies being compliant with record keeping requirements under U.S.C. § 2257 for all content uploaded on Midnight, and agrees to deliver such documentation promptly upon request;
							</li>
							<li class="info__item">
								the uploaded content does not violate Midnight’s
								<a class="interactive-link--underlined" href="/terms-and-conditions">Terms of Service</a>,
								and any of its related policies namely but without limitation, its
								<a class="interactive-link--underlined" href="/privacy-policy">Child Sexual Abuse Material Policy</a>,
								or
								<a class="interactive-link--underlined" href="/privacy-policy">Non-Consensual Content Policy</a>.
							</li>
						</ul>
					</li>
				</ul>
			</div>
		</div>
	</main>
@endsection
