@php
  $pageTitle = 'DMCA - ' . setting('site.title');
  $pageDescription = setting('site.description');
  $pageKeywords = setting('site.keywords');
@endphp

@extends('layouts/base')

@section('content')
	<main class="dmca info__main">
		<div class="info__main-wrapper">
			<h1 class="info__title">DMCA</h1>
			<h2 class="info__subtitle">Reporting claims of copyright infringement</h2>
			<p class="info__paragraph">
				We take claims of copyright infringement seriously. We will respond to notices of alleged copyright infringement that comply with the Digital Millennium Copyright Act (the “DMCA”) or any other applicable intellectual property legislation or laws. Responses may include removing, blocking or disabling access to material claimed to be the subject of infringing activity, terminating the user’s access to
				<a class="interactive-link--underlined" href="/">https://www.midnight.com</a>
				(“Midnight”), or all of the foregoing.
			</p>
			<p class="info__paragraph">
				If you believe any material accessible on Midnight infringes your copyright, you may submit a copyright infringement notification (see below, “Filing a DMCA Notice of Copyright Infringement” for instructions on filing such a notice). These requests should only be submitted by the copyright owner or an agent authorized to act on the owner’s behalf.
			</p>
			<p class="info__paragraph">
				If we remove or disable access to material in response to such a notice, we will take reasonable steps to notify the user that uploaded the affected content material that we have removed or disabled access to so that the user has the opportunity to submit a counter notification (see below, “Counter-Notification Procedures” for instructions on filing a counter notification). It is our policy to document all notices of alleged infringement on which we act.
			</p>
			<p class="info__paragraph">
				All copyright infringement notifications and counter-notifications must be written in English. Any attempted notifications written in foreign languages or using foreign characters may, at our discretion, be deemed non-compliant and disregarded.
			</p>
			<h2 class="info__subtitle">Filling a DMCA notice of copyright infringement</h2>
			<div>
				<p class="info__paragraph">
				If you choose to request removal of content by submitting an infringement notification, please remember that you are initiating a legal process. Do not make false claims. Misuse of this process may result in the suspension of your account or other legal consequences.
				<br>
				You may notify Midnight of alleged copyright infringement via our form found at
				<a class="interactive-link--underlined" href="/information/dmcaform">https://nl.midnight.com/information/dmcaform</a>
				This form is designed to help you identify your content accurately and help speed up the process of content take-down.
				</p>
				<p>
					We also accept free-form copyright infringement notifications. In that case, in accordance with the DMCA, the written notice (the “DMCA Notice”) must include substantially the following:
				</p>
				<ul class="info__list">
					<li class="info__item">
						Identification of the copyrighted work you believe to have been infringed or, if the claim involves multiple works, a representative list of such works.
					</li>
					<li class="info__item">
						Identification of the material you believe to be infringing in a sufficiently precise manner to allow us to locate that material. If your complaint does not contain the specific URL of the video you believe infringes your rights, we may be unable to locate and remove it. General information about the video, such as a channel URL or username, is typically not adequate. Please include the URL(s) of the exact video(s).
					</li>
					<li class="info__item">
						Adequate information by which we, and the uploader(s) of any video(s) you remove, can contact you (including your name, postal address, telephone number and, if available, e-mail address).
					</li>
					<li class="info__item">
						A statement that you have a good faith belief that use of the copyrighted material is not authorized by the copyright owner, its agent or the law..
					</li>
					<li class="info__item">
						A statement that the information in the written notice is accurate, and under penalty of perjury, that you are the owner, or an agent authorized to act on behalf of the owner, of an exclusive right that is allegedly infringed.
					</li>
					<li class="info__item">
						Complete complaints require the physical or electronic signature of the copyright owner or a representative authorized to act on their behalf. To satisfy this requirement, you may type your full legal name to act as your signature at the bottom of your complaint.
					</li>
				</ul>
			</div>
		</div>
	</main>
@endsection
