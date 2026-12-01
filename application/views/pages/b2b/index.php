<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
$b2bAssetBase = function_exists('base_url')
    ? rtrim(base_url(), '/') . '/app/b2b/'
    : '/app/b2b/';
$b2bAsset = static function ($path) use ($b2bAssetBase) {
    return htmlspecialchars($b2bAssetBase . ltrim($path, '/'), ENT_QUOTES, 'UTF-8');
};
$b2bIconCss = function_exists('base_url')
    ? base_url('static/assets/global/plugins/font-awesome/css/font-awesome.css')
    : '/static/assets/global/plugins/font-awesome/css/font-awesome.css';
?>
<!doctype html>
<html lang="en">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<title>Vizaje-Nica — B2B</title>
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/keen-slider@6.8.6/keen-slider.min.css" />
		<script defer src="https://cdn.jsdelivr.net/npm/keen-slider@6.8.6/keen-slider.min.js"></script>
		<link rel="stylesheet" href="<?= $b2bAsset('main.css'); ?>" />
		<link rel="stylesheet" href="<?= htmlspecialchars($b2bIconCss, ENT_QUOTES, 'UTF-8'); ?>" />
		<!-- Прячем элементы до анимации появления; если скрипты не запустились за 4 с, показываем всё как есть -->
		<script>
			document.documentElement.classList.add("js");
			setTimeout(function () {
				if (!document.documentElement.dataset.motion) document.documentElement.classList.remove("js");
			}, 4000);
		</script>

		<!-- Lenis -->
		<script
			src="https://unpkg.com/lenis@1.3.26/dist/lenis.min.js"
			defer
		></script>

		<!-- GSAP -->
		<script
			src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"
			defer
		></script>
		<script
			src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"
			defer
		></script>

		<!-- Motion (unified Motion One + Framer Motion engine: spring physics, inView, stagger) -->
		<script
			src="https://cdn.jsdelivr.net/npm/motion@13.4.2/dist/motion.js"
			defer
		></script>
	</head>
	<body>
		<header class="nav">
			<div class="nav__backdrop" aria-hidden="true"></div>
			<div class="nav__inner">
				<a href="#" class="nav__logo">
					<img src="<?= $b2bAsset('img/logo-1.svg'); ?>" alt="Vizaje-Nica" width="172" height="24" />
				</a>
				<ul class="nav__links">
					<li><a href="#business" class="nav__link">Business</a></li>
					<li><a href="#brands" class="nav__link">Brands</a></li>
					<li><a href="#stores" class="nav__link">Stores</a></li>
					<li><a href="#contact" class="nav__link">Contact</a></li>
				</ul>
				<a href="mailto:marketing@vizaje-nica.com" class="nav__partner">Become a partner</a>
			</div>
		</header>

		<section class="hero" aria-labelledby="hero-title">
			<div class="hero__intro">
				<p class="hero__eyebrow">WELCOME TO VIZAJE-NICA</p>
				<h1 class="hero__title" id="hero-title">Moldova’s #1 in Beauty</h1>
				<p class="hero__description">
					A family-owned beauty retail and distribution partner, connecting global brands with people across Moldova since 1989.
				</p>
			</div>
			<div class="hero__media">
				<video
					class="hero__video"
					autoplay
					muted
					playsinline
					loop
					preload="none"
					poster="<?= $b2bAsset('img/our-bussines/store.jpg'); ?>"
					aria-hidden="true"
					data-lazy-video
				>
					<source data-src="<?= $b2bAsset('img/videos/welcome.mp4'); ?>" type="video/mp4" />
				</video>
				<button class="hero__video-trigger" type="button" data-media-01-open="b2b-story" aria-haspopup="dialog" aria-expanded="false">
					<span class="hero__video-trigger-copy">
						<span>Watch our story</span>
						<small>1 minute</small>
					</span>
					<span class="hero__video-trigger-play" aria-hidden="true">
						<i class="fa fa-play"></i>
					</span>
				</button>
			</div>
			<a class="hero__scroll" href="#business" aria-label="Scroll down to Our business">
				<svg viewBox="0 0 24 24" aria-hidden="true">
					<path d="M12 4v15m-6-6 6 6 6-6" />
				</svg>
			</a>
		</section>

		<section class="our-business" id="business">
			<div class="our-business__inner">
				<h2 class="our-business__title">Our business</h2>
				<div class="our-business__cards">
					<button type="button" class="business-card" data-modal="retail">
						<div class="business-card__image">
							<img src="<?= $b2bAsset('img/our-bussines/store.jpg'); ?>" alt="" />
						</div>
						<div class="business-card__text">
							<p class="business-card__eyebrow">Retail</p>
							<p class="business-card__title">Moldova's #1 beauty retail chain.</p>
						</div>
						<span class="business-card__plus">
							<img src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
						</span>
					</button>
					<button type="button" class="business-card" data-modal="distribution">
						<div class="business-card__image">
							<img src="<?= $b2bAsset('img/our-bussines/warehouse.jpg'); ?>" alt="" />
						</div>
						<div class="business-card__text">
							<p class="business-card__eyebrow">Distribution</p>
							<p class="business-card__title">One partner. Full market coverage.</p>
						</div>
						<span class="business-card__plus">
							<img src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
						</span>
					</button>
					<button type="button" class="business-card" data-modal="ecom">
						<div class="business-card__image">
							<img src="<?= $b2bAsset('img/our-bussines/web.jpg'); ?>" alt="" />
						</div>
						<div class="business-card__text">
							<p class="business-card__eyebrow">E-com</p>
							<p class="business-card__title">Over 90% of our assortment is online.</p>
						</div>
						<span class="business-card__plus">
							<img src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
						</span>
					</button>
				</div>
			</div>
		</section>

		<section class="numbers">
			<div class="numbers__inner">
				<h2 class="numbers__title">Vizaje-Nica in numbers</h2>
				<div class="numbers__row numbers__row--top">
					<div class="number-card number-card--wide">
						<p class="number-card__value">35</p>
						<p class="number-card__label">
							Years of market experience.<br />
							A second-generation family company, started in 1989.
						</p>
					</div>
					<div class="number-card number-card--narrow">
						<p class="number-card__value number-card__value--red">12</p>
						<p class="number-card__label">
							Stores in Chisinau,<br />
							with a new door opening in 2026.
						</p>
					</div>
				</div>
				<div class="numbers__row numbers__row--bottom">
					<div class="number-card number-card--narrow">
						<p class="number-card__value number-card__value--blue">100+</p>
						<p class="number-card__label">Global brands in our retail portfolio.</p>
					</div>
					<div class="number-card number-card--wide">
						<p class="number-card__value">115,000+</p>
						<p class="number-card__label">
							Loyal customers in our client base.<br />
							Over 90% of our assortment is also available online.
						</p>
					</div>
				</div>
			</div>
		</section>

		<section class="brands" id="brands">
			<div class="brands__inner">
				<h2 class="brands__title">Brands we carry</h2>
				<div class="brands__grid" id="brandsGrid"></div>
			</div>
		</section>

		<section class="stores" id="stores" aria-label="Our stores">
			<div class="keen-slider" id="storesTrack" data-parallax-carousel data-drag-speed="0.502" data-lenis-prevent-wheel tabindex="0" role="group" aria-roledescription="carousel" aria-label="Vizaje-Nica stores"></div>
		</section>

		<section class="offer">
			<div class="offer__inner">
				<header class="offer__header">
					<p class="offer__eyebrow">WHAT WE OFFER</p>
					<h2 class="offer__title">One partner.<br />The whole market.</h2>
					<p class="offer__lead">From import and logistics to nationwide retail distribution.</p>
				</header>

				<div class="offer-card">
					<div class="offer-card__list">
						<h3 class="offer-card__title">Everything in one place</h3>
						<ol class="offer-card__rows">
							<li class="offer-card__row">
								<span class="offer-card__num">01</span>
								<span class="offer-card__text">360° market coverage</span>
							</li>
							<li class="offer-card__row">
								<span class="offer-card__num">02</span>
								<span class="offer-card__text">One point of contact</span>
							</li>
							<li class="offer-card__row">
								<span class="offer-card__num">03</span>
								<span class="offer-card__text">Import &amp; logistics</span>
							</li>
							<li class="offer-card__row">
								<span class="offer-card__num">04</span>
								<span class="offer-card__text">Distribution to key retailers</span>
							</li>
						</ol>
					</div>
					<div class="offer-card__visual" aria-hidden="true">
						<div class="offer-card__glow"></div>
						<div class="offer-card__shadow"></div>
						<!-- Четыре копии пазла, каждая обрезана по своей части: из них «собирается» объект при скролле.
						     Целая картинка сверху проявляется в конце и скрывает швы между частями -->
						<div class="offer-card__puzzle">
							<img class="offer-card__piece offer-card__piece--top" src="<?= $b2bAsset('img/360.png'); ?>" alt="" />
							<img class="offer-card__piece offer-card__piece--right" src="<?= $b2bAsset('img/360.png'); ?>" alt="" />
							<img class="offer-card__piece offer-card__piece--bottom" src="<?= $b2bAsset('img/360.png'); ?>" alt="" />
							<img class="offer-card__piece offer-card__piece--left" src="<?= $b2bAsset('img/360.png'); ?>" alt="" />
							<img class="offer-card__whole" src="<?= $b2bAsset('img/360.png'); ?>" alt="" />
						</div>
					</div>
				</div>

				<div class="offer-growth">
					<h3 class="offer-growth__title">Built for long-term growth.</h3>
					<div class="offer-growth__principles">
						<div class="principle">
							<span class="principle__line" aria-hidden="true"></span>
							<h4 class="principle__title">Visibility</h4>
							<p class="principle__text">Maximum visibility and prestige image.</p>
						</div>
						<div class="principle">
							<span class="principle__line" aria-hidden="true"></span>
							<h4 class="principle__title">Stability</h4>
							<p class="principle__text">Financially stable and growing local partner.</p>
						</div>
						<div class="principle">
							<span class="principle__line" aria-hidden="true"></span>
							<h4 class="principle__title">Partnership</h4>
							<p class="principle__text">Long-term partnership.</p>
						</div>
					</div>
				</div>
			</div>
		</section>

		<section class="faq" id="faq">
			<div class="faq__inner">
				<div class="faq__heading">
					<h2 class="faq__title">Frequently asked questions</h2>
					<a href="mailto:marketing@vizaje-nica.com" class="faq__link">Contact us ›</a>
				</div>

				<div class="faq__items">
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="true" aria-controls="faq-1">
								<span class="faq-item__question">What is Vizaje-Nica?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-1">
							<p class="faq-item__answer">
								A second-generation family company, started in 1989 and grown into the #1 retailer and
								distributor in beauty in Moldova.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-2">
								<span class="faq-item__question">What do you offer to brands?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-2" hidden>
							<p class="faq-item__answer">
								A 360° solution to cover the market: one point of contact, import and logistics,
								distribution to all key retailers, and maximum visibility for your brand.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-3">
								<span class="faq-item__question">Which brands do you work with?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-3" hidden>
							<p class="faq-item__answer">
								Over 100 global brands across fragrances, niche fragrances, make-up and skin care, and 80+
								brands in our distribution portfolio.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-4">
								<span class="faq-item__question">How big is your retail network?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-4" hidden>
							<p class="faq-item__answer">
								12 stores in Chisinau, with a new door opening by mid 2026, plus 4 franchise partners, 3
								exclusive regional partners and our own e-commerce store.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-5">
								<span class="faq-item__question">Do you handle import and logistics?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-5" hidden>
							<p class="faq-item__answer">
								Yes. We act as your import and logistics partner, with our own warehouse and a fully
								automated IT system and ordering process.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-6">
								<span class="faq-item__question">How do you support brands in marketing?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-6" hidden>
							<p class="faq-item__answer">
								Through 360° marketing support: dedicated beauty advisors, in-store and BTL activations, CRM
								with email, SMS and loyalty programs, PR, ATL and digital.
							</p>
						</div>
					</div>
					<div class="faq-item">
						<h3>
							<button type="button" class="faq-item__toggle" aria-expanded="false" aria-controls="faq-7">
								<span class="faq-item__question">How do we start working together?</span>
								<img class="faq-item__icon" src="<?= $b2bAsset('img/plus.svg'); ?>" alt="" />
							</button>
						</h3>
						<div class="faq-item__panel" id="faq-7" hidden>
							<p class="faq-item__answer">
								Send us a business inquiry and tell us about your brand. Our team will get back to you to
								discuss the next steps.
							</p>
						</div>
					</div>
				</div>
			</div>
		</section>

		<section class="cta" id="contact">
			<div class="cta__inner">
				<h2 class="cta__title">Ready to become a partner?</h2>
				<p class="cta__lead">
					Tell us about your brand and we will get back to you to discuss the next steps.
				</p>
				<a href="mailto:marketing@vizaje-nica.com" class="btn btn-dark cta__button"
					>Business inquiry <span class="btn__arrow" aria-hidden="true">→</span></a
				>
			</div>
		</section>

		<footer class="footer">
			<div class="footer__inner">
				<div class="footer__top">
					<div class="footer__brand">
						<a href="#" class="footer__logo">
							<img src="<?= $b2bAsset('img/logo.svg'); ?>" alt="Vizaje-Nica" width="172" height="24" />
						</a>
						<p class="footer__tagline">Beauty brings people together.</p>
					</div>
					<nav class="footer__col" aria-label="Company">
						<p class="footer__col-title">COMPANY</p>
						<a href="#business">Business</a>
						<a href="#company">Company</a>
						<a href="#brands">Brands</a>
						<a href="#stores">Stores</a>
					</nav>
					<div class="footer__col">
						<p class="footer__col-title">CONTACT</p>
						<a
							href="https://www.google.com/maps/search/?api=1&amp;query=Vizaje-Nica%2C%20str.%20Puskin%2032%2C%20Chisinau"
							target="_blank"
							rel="noopener"
							>32 Puskin str, Chisinau, Moldova</a
						>
						<a href="https://www.instagram.com/vizaje_nica/" target="_blank" rel="noopener">@vizaje_nica</a>
						<a href="https://www.vizaje-nica.com" target="_blank" rel="noopener">www.vizaje-nica.com</a>
					</div>
				</div>
				<div class="footer__bottom">
					<p>Copyright © 2026 Vizaje-Nica. All rights reserved.</p>
					<p>People&nbsp;&nbsp;·&nbsp;&nbsp;Beauty&nbsp;&nbsp;·&nbsp;&nbsp;Progress</p>
				</div>
			</div>
		</footer>

		<!-- data-lenis-prevent: остановленный Lenis иначе гасит колесо и свайпы и внутри модалки, и её нельзя прокрутить -->
		<dialog class="modal" id="modal" data-lenis-prevent>
			<button type="button" class="modal__close" aria-label="Close">
				<img src="<?= $b2bAsset('img/close.svg'); ?>" alt="" />
			</button>
			<div class="modal__header">
				<p class="modal__eyebrow"></p>
				<p class="modal__title"></p>
			</div>
			<div class="modal__panel"></div>
			<div class="modal__image">
				<img src="" alt="" />
			</div>
		</dialog>

		<dialog
  class="media-01" data-lenis-prevent
  data-media-01-player="b2b-story"
  data-media-modal
  role="dialog"
  aria-modal="true"
  aria-label="Watch the Vizaje-Nica story"
  hidden
>
  <div
    class="backdrop"
    data-media-close
    aria-hidden="true"></div>

  <div class="frame">
    <button
      class="close"
      type="button"
      data-media-close
      aria-label="Close video player"
    >
      <svg viewBox="0 0 20 20" aria-hidden="true">
        <path stroke-width="1.5" d="m2 2 16 16"></path>
        <path stroke-width="1.5" d="M2 18 18 2"></path>
      </svg>
    </button>

    <section class="shell" data-media-shell>
      <div class="stage" data-media-stage>
        <video
          class="video"
          data-media-video
          data-default-speed="1"
          data-src="<?= $b2bAsset('img/videos/welcome.mp4'); ?>"
          preload="none"
          playsinline></video>

        <div class="loader" aria-hidden="true">
          <svg viewBox="0 0 19 19">
            <path
              d="M9.5 2.938v2.625
                m0 7.875v2.624
                M2.938 9.5h2.625
                m7.875 0h2.624
                M4.86 4.86l1.856 1.856
                m5.569 5.568 1.856 1.856
                m-9.28 0 1.855-1.856
                m5.569-5.568L14.14 4.86"
              stroke-linecap="round"
              stroke-width="1.875"></path>
          </svg>
        </div>

        <div class="shade" aria-hidden="true"></div>
        <div class="pulse" data-media-pulse aria-hidden="true">
          <svg class="pulse-play" viewBox="0 0 36 36">
            <path
              d="M11.45 8.68C9.7 7.78 7.7 9 7.7 10.96V25.04C7.7 27 9.7 28.22 11.45 27.32L23.95 20.86C25.96 19.82 27.9 19.12 27.9 18C27.9 16.88 25.96 16.18 23.95 15.14L11.45 8.68Z"
            ></path>
          </svg>
          <svg class="pulse-pause" viewBox="0 0 36 36">
            <rect
              x="10"
              y="8"
              width="6.5"
              height="20"
              rx="1.75"></rect>
            <rect
              x="19.5"
              y="8"
              width="6.5"
              height="20"
              rx="1.75"></rect>
          </svg>
        </div>

        <button
          class="center-toggle"
          type="button"
          data-media-center-toggle
          aria-label="Play video"
        >
          <svg
            class="center-play"
            viewBox="0 0 36 36"
            aria-hidden="true"
          >
            <path
              d="M11.45 8.68C9.7 7.78 7.7 9 7.7 10.96V25.04C7.7 27 9.7 28.22 11.45 27.32L23.95 20.86C25.96 19.82 27.9 19.12 27.9 18C27.9 16.88 25.96 16.18 23.95 15.14L11.45 8.68Z"
            ></path>
          </svg>
          <svg
            class="center-pause"
            viewBox="0 0 36 36"
            aria-hidden="true"
          >
            <rect
              x="10"
              y="8"
              width="6.5"
              height="20"
              rx="1.75"></rect>
            <rect
              x="19.5"
              y="8"
              width="6.5"
              height="20"
              rx="1.75"></rect>
          </svg>
        </button>

        <div class="seek">
          <div
            class="preview"
            data-media-preview-card
            aria-hidden="true"
          >
            <video
              class="thumb"
              data-media-preview-video
              data-src="<?= $b2bAsset('img/videos/welcome.mp4'); ?>"
              preload="none"
              playsinline
              muted></video>
            <div class="meta">
              <span data-media-preview-time>0:00</span>
              <span data-media-preview-title>Vizaje-Nica story</span
              >
            </div>
          </div>

          <div
            class="timeline"
            data-media-timeline
            role="slider"
            tabindex="0"
            aria-label="Seek video"
            aria-valuemin="0"
            aria-valuemax="0"
            aria-valuenow="0"
            aria-valuetext="0:00"
          >
            <div class="track" data-media-chapter-track>
            </div>
            <div class="scrubber" data-media-scrubber></div>
          </div>
        </div>

        <div class="controls">
          <button
            class="control play"
            type="button"
            data-media-play
            aria-label="Play video"
          >
            <svg
              class="morph"
              viewBox="0 0 36 36"
              aria-hidden="true"
            >
              <defs>
                <filter
                  id="media-01-round-icon"
                  data-media-round-filter
                  x="-18%"
                  y="-18%"
                  width="136%"
                  height="136%"
                  color-interpolation-filters="sRGB"
                >
                  <feGaussianBlur
                    in="SourceGraphic"
                    stdDeviation="0.7"
                    result="blur"></feGaussianBlur>
                  <feColorMatrix
                    in="blur"
                    mode="matrix"
                    values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 22 -10"
                  ></feColorMatrix>
                </filter>
              </defs>
              <path
                data-media-play-path
                filter="url(#media-01-round-icon)"
                d="M 11 10 L 18 13.74 L 18 22.28 L 11 26 Z M 18 13.74 L 26 18 L 26 18 L 18 22.28 Z"
              ></path>
            </svg>
          </button>

          <div class="volume">
            <button
              class="control mute"
              type="button"
              data-media-mute
              aria-label="Mute video"
            >
              <svg
                class="volume-icon volume-low"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"
                ></path>
              </svg>
              <svg
                class="volume-icon volume-mid"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"
                ></path>
                <path d="M16 9a5 5 0 0 1 0 6"></path>
              </svg>
              <svg
                class="volume-icon volume-high"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"
                ></path>
                <path d="M16 9a5 5 0 0 1 0 6"></path>
                <path
                  d="M19.364 18.364a9 9 0 0 0 0-12.728"
                ></path>
              </svg>
              <svg
                class="volume-icon muted"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path
                  d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"
                ></path>
                <line x1="22" x2="16" y1="9" y2="15"
                ></line>
                <line x1="16" x2="22" y1="9" y2="15"
                ></line>
              </svg>
            </button>
            <input
              class="range"
              data-media-volume
              type="range"
              min="0"
              max="1"
              step="0.01"
              value="1"
              aria-label="Volume"
            />
          </div>

          <div class="time" aria-live="off">
            <span data-media-current>0:00</span>
            <span aria-hidden="true">/</span>
            <span data-media-duration>0:00</span>
          </div>

          <div class="speed" data-media-speed>
            <button
              class="control speed-toggle"
              type="button"
              data-media-speed-toggle
              aria-label="Playback speed"
              aria-expanded="false"
            >
              <span data-media-speed-label>1x</span>
            </button>
            <div
              class="speed-menu"
              data-media-speed-menu
              hidden
            >
              <button
                type="button"
                data-media-speed-option
                data-speed="1">1x</button
              >
              <button
                type="button"
                data-media-speed-option
                data-speed="1.25">1.25x</button
              >
              <button
                type="button"
                data-media-speed-option
                data-speed="1.5">1.5x</button
              >
              <button
                type="button"
                data-media-speed-option
                data-speed="1.75">1.75x</button
              >
              <button
                type="button"
                data-media-speed-option
                data-speed="2">2x</button
              >
            </div>
          </div>

          <button
            class="control pip"
            type="button"
            data-media-pip
            aria-label="Enter picture in picture"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path
                d="M21 9V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v10c0 1.1.9 2 2 2h4"
              ></path>
              <rect
                width="10"
                height="7"
                x="12"
                y="13"
                rx="2"></rect>
            </svg>
          </button>

          <button
            class="control full"
            type="button"
            data-media-fullscreen
            aria-label="Enter fullscreen"
          >
            <svg
              class="enter"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path d="M8 3H5a2 2 0 0 0-2 2v3"></path>
              <path d="M21 8V5a2 2 0 0 0-2-2h-3"></path>
              <path d="M3 16v3a2 2 0 0 0 2 2h3"></path>
              <path d="M16 21h3a2 2 0 0 0 2-2v-3"></path>
            </svg>
            <svg
              class="exit"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path
                d="M9 4v5H4M20 9h-5V4M15 20v-5h5M4 15h5v5"
              ></path>
            </svg>
          </button>
        </div>
      </div>

      <ul class="chapters" hidden><li data-media-chapter data-start="0" data-title="Vizaje-Nica story"></li></ul>
    </section>
  </div>
</dialog>

		<script>
			window.B2B_ASSET_BASE = <?= json_encode($b2bAssetBase, JSON_UNESCAPED_SLASHES); ?>;
			window.B2B_ASSET_URL = (path) => new URL(path.replace(/^\.\//, ''), window.B2B_ASSET_BASE).href;
		</script>
		<script defer src="<?= $b2bAsset('sections/video/media-01.js'); ?>"></script>
		<script type="module" src="<?= $b2bAsset('main.js'); ?>"></script>
	</body>
</html>
