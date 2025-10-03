<footer class="footer">
	<div class="footer__container">
		<div class="footer__top">
			<a class="footer__logo" href="/">
				<img src="{{ staticAsset('/images/logo-main.svg') }}" alt="Midnight logo">
			</a>
			<ul class="footer__info">
				<li>
					<a class="interactive-link--regular" href="/contact">Contact</a>
				</li>
				<li>
					<a class="interactive-link--regular" href="/content-removal">Content removal</a>
				</li>
				<li>
					<a class="interactive-link--regular" href="/terms-and-conditions">Terms & Conditions</a>
				</li>
				<li>
					<a class="interactive-link--regular" href="/privacy-policy">Privacy Policy</a>
				</li>
				<li>
					<a class="interactive-link--regular" href="/dmca">DMCA</a>
				</li>
				<li>
					<a class="interactive-link--regular" href="/2257">2257</a>
				</li>
			</ul>
			<div class="lang">
				<div class="lang-current">
					<i class="xh-flag gb"></i>
					<span id="currentLang">English</span>
				</div>
				<img src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow down icon">
				{{--
				<ul class="header__dropdown">
					<li class="header__language">
						<i class="xh-flag gb"></i>
						<a>English</a>
					</li>
					<li class="header__language">
						<i class="xh-flag de"></i>
						<a>Deutsch</a>
					</li>
					<li class="header__language">
						<i class="xh-flag fr"></i>
						<a>Franche</a>
					</li>
				</ul>
				--}}
			</div>
		</div>
		<div class="footer__middle-line"></div>
		<div class="footer__bottom">
			<p class="footer__bottom-left">&#169 Midnight.com, {{ date('Y') }}</p>
			<ul class="footer__bottom-center">
				<li>
					<a href="#">
						<img src="{{ staticAsset('/images/reddit-grey.svg') }}" alt="Reddit icon">
					</a>
				</li>
				<li>
					<a href="#">
						<img src="{{ staticAsset('/images/x_twitter-grey.svg') }}" alt="X/twitter icon">
					</a>
				</li>
				<li>
					<a href="#">
						<img src="{{ staticAsset('/images/instagram-grey.svg') }}" alt="Instagram icon">
					</a>
				</li>
			</ul>
			<div class="footer__bottom-right">
				<img src="{{ staticAsset('/images/rta-small.svg') }}" alt="RTA logo">
			</div>
		</div>
	</div>
</footer>
<script>
  location.pathname.includes("reset-password")&&(document.querySelector("footer").style.display="none");
</script>
