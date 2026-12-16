/* Seasonal snowfall for the storefront. GSAP drives the canvas; CSS is the fallback. */
;(function () {
	'use strict'

	const layer = document.querySelector('.vn-new-year-snow')
	const header = document.querySelector('.header[data-site-header]')
	const gsap = window.gsap
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')
	if (!layer || !gsap || !gsap.ticker || reducedMotion.matches) return

	const canvas = document.createElement('canvas')
	canvas.className = 'vn-new-year-snow__canvas'
	canvas.setAttribute('aria-hidden', 'true')
	const ctx = canvas.getContext('2d')
	if (!ctx) return

	const selector = '.wrapper h1, .wrapper h2, .quick-view-product__title'
	const random = (min, max) => min + Math.random() * (max - min)
	let width = 0, height = 0, scale = 1, elapsed = 0, frame = 0
	let flakes = [], headingBoxes = [], ticking = false, disposed = false
	let headerBox = null
	let pointerX = -1000, pointerY = -1000

	function makeFlake (initial) {
		return {
			x: random(0, width), y: initial ? random(0, height) : random(-35, -5),
			radius: random(.65, 2.25), speed: random(24, 63),
			phase: random(0, Math.PI * 2), drift: random(-13, 13), vx: 0
		}
	}

	function refresh () {
		frame = 0
		if (disposed) return
		headerBox = header ? header.getBoundingClientRect() : null
		headingBoxes = Array.from(document.querySelectorAll(selector))
			.filter(element => !element.closest('[aria-hidden="true"], [hidden]'))
			.map(element => element.getBoundingClientRect())
			.filter(box => box.width > 0 && box.height > 0 && box.bottom > 0 && box.top < height)
	}

	function schedule () {
		if (!disposed && !frame) frame = window.requestAnimationFrame(refresh)
	}

	function resize () {
		width = window.innerWidth
		height = window.innerHeight
		scale = Math.min(window.devicePixelRatio || 1, width < 700 ? 1.25 : 1.5)
		canvas.width = Math.round(width * scale)
		canvas.height = Math.round(height * scale)
		ctx.setTransform(scale, 0, 0, scale, 0, 0)
		const count = width < 700 ? 48 : 120
		flakes.length = Math.min(flakes.length, count)
		while (flakes.length < count) flakes.push(makeFlake(true))
		schedule()
	}

	function draw () {
		ctx.clearRect(0, 0, width, height)
		for (const flake of flakes) {
			ctx.beginPath()
			ctx.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2)
			ctx.fillStyle = `rgba(172, 192, 211, ${.45 + flake.radius * .13})`
			ctx.fill()
		}
		for (const box of headingBoxes) ctx.clearRect(box.left, box.top, box.width, box.height)
		if (headerBox) ctx.clearRect(headerBox.left, headerBox.top, headerBox.width, headerBox.height)
	}

	function tick (time, deltaMs) {
		const dt = Math.min(deltaMs / 1000, .04)
		elapsed += dt
		for (let i = 0; i < flakes.length; i++) {
			const flake = flakes[i]
			const dx = flake.x - pointerX, dy = flake.y - pointerY
			const distance = Math.hypot(dx, dy)
			if (distance < 85 && distance > .1) flake.vx += (dx / distance) * (1 - distance / 85) * 420 * dt
			flake.vx *= Math.exp(-2.5 * dt)
			flake.x += (flake.drift + Math.sin(elapsed * 1.3 + flake.phase) * 12 + flake.vx) * dt
			flake.y += flake.speed * dt
			if (flake.x < -8) flake.x = width + 5
			if (flake.x > width + 8) flake.x = -5
			if (flake.y > height + 8) flakes[i] = makeFlake(false)
		}
		draw()
	}

	function onPointer (event) {
		pointerX = event.clientX
		pointerY = event.clientY

	}
	function onLeave () { pointerX = -1000; pointerY = -1000 }
	function onScroll () {
		schedule()
	}
	function syncVisibility () {
		if (!document.hidden && !ticking) { gsap.ticker.add(tick); ticking = true; schedule() }
		if (document.hidden && ticking) { gsap.ticker.remove(tick); ticking = false }
	}
	function onPageHide (event) {
		if (ticking) { gsap.ticker.remove(tick); ticking = false }
		if (!event.persisted) dispose()
	}
	function onPageShow () { syncVisibility(); schedule() }
	function onMotionChange () {
		if (reducedMotion.matches) dispose()
	}
	const observer = new MutationObserver(schedule)
	function onLayoutChange () { schedule() }
	function dispose () {
		if (disposed) return
		disposed = true
		if (ticking) gsap.ticker.remove(tick)
		if (frame) window.cancelAnimationFrame(frame)
		observer.disconnect()
		window.removeEventListener('resize', resize)
		window.removeEventListener('scroll', onScroll)
		window.removeEventListener('pointermove', onPointer)
		window.removeEventListener('transitionend', onLayoutChange, true)
		window.removeEventListener('animationend', onLayoutChange, true)
		window.removeEventListener('load', onLayoutChange)
		window.removeEventListener('pagehide', onPageHide)
		window.removeEventListener('pageshow', onPageShow)
		document.removeEventListener('pointerleave', onLeave)
		document.removeEventListener('visibilitychange', syncVisibility)
		reducedMotion.removeEventListener('change', onMotionChange)
		canvas.remove()
		layer.classList.remove('is-gsap-ready')
	}

	layer.appendChild(canvas)
	resize()
	layer.classList.add('is-gsap-ready')
	observer.observe(document.querySelector('.wrapper') || document.body, { childList: true, subtree: true, characterData: true })
	window.addEventListener('resize', resize)
	window.addEventListener('scroll', onScroll, { passive: true })
	window.addEventListener('pointermove', onPointer, { passive: true })
	window.addEventListener('transitionend', onLayoutChange, true)
	window.addEventListener('animationend', onLayoutChange, true)
	window.addEventListener('load', onLayoutChange)
	window.addEventListener('pagehide', onPageHide)
	window.addEventListener('pageshow', onPageShow)
	document.addEventListener('pointerleave', onLeave)
	document.addEventListener('visibilitychange', syncVisibility)
	reducedMotion.addEventListener('change', onMotionChange)
	if (document.fonts) document.fonts.ready.then(() => schedule())
	syncVisibility()
})()
