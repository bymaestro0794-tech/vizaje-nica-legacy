/**
 * App Loader
 *
 * Reveal the shell as soon as the HTML is ready. Images, analytics and
 * non-critical widgets must not block the first usable screen.
 */
;(function () {
	'use strict'

	let revealStarted = false
	let removed = false
	const startedAt = performance.now()
	const loader = document.querySelector('#appLoader')
	const isStarLoader = loader !== null && loader.classList.contains('app-loader--star')
	const minIntroMs = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 380 : 2450

	const finishReveal = () => {
		if (removed) return
		removed = true

		document.body.classList.remove('is-loading')

		if (!loader) return

		loader.classList.add(isStarLoader ? 'is-revealing' : 'is-hidden')
		window.setTimeout(() => {
			loader.remove()
			if (isStarLoader) document.body.classList.add('ticket-reveal-ready')
		}, isStarLoader ? (minIntroMs === 380 ? 350 : 1450) : 500)
	}

	const reveal = () => {
		if (revealStarted) return
		revealStarted = true

		if (!isStarLoader || !document.body.classList.contains('is-loading') || document.body.classList.contains('skip-app-loader')) {
			finishReveal()
			return
		}

		const wait = Math.max(0, minIntroMs - (performance.now() - startedAt))
		window.setTimeout(finishReveal, wait)
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', reveal, { once: true })
	} else {
		reveal()
	}

	// Safety net for a page with a broken or very slow DOM dependency.
	window.setTimeout(reveal, isStarLoader ? 2200 : 1800)
}())
