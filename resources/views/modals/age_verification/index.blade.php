<div class="age-verification">
	<div class="modal-component__modal age-verification__modal">
		<div class="age-verification__logo">
			<img src="{{ staticAsset('/images/logo-main.svg') }}" alt="Midnight logo">
		</div>
		<strong class="modal-component__title age-verification__title">Are you 18 years of or older?</strong>
		<p class="age-verification__message">Adult Content AheadMidnight.com is an adult community that contains age-restricted content. You must be 18 years or older to enter.</p>
		<button class="regular-button regular-button--light age-verification__save modal-component__button">ENTER MIDNIGHT</button>
	</div>
</div>
<script>
  localStorage.getItem("ageVerification")||document.querySelector(".age-verification").classList.add("age-verification--open");
</script>