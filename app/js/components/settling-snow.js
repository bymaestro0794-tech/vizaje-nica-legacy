/* Seasonal snowfall for the storefront. GSAP drives the canvas; CSS is the fallback. */
;(function () {
	'use strict'

	const layer = document.querySelector('.vn-new-year-snow')
	const gsap = window.gsap
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')
	if (!layer || !gsap || !gsap.ticker || reducedMotion.matches) return

	const canvas = document.createElement('canvas')
	canvas.className = 'vn-new-year-snow__canvas'
	canvas.setAttribute('aria-hidden', 'true')
	const ctx = canvas.getContext('2d')
	if (!ctx) return

	const selector = '.wrapper h1, .wrapper h2, .head-product__image, .product-gallery__viewport, .quick-view-product__title'
	const surfaces = new Map()
	const random = (min, max) => min + Math.random() * (max - min)
	let width = 0, height = 0, scale = 1, elapsed = 0, frame = 0
	let flakes = [], visible = [], dirty = true, ticking = false, disposed = false
	let pointerX = -1000, pointerY = -1000, lastShake = 0, lastScroll = window.scrollY

	function makeFlake (initial) {
		return {
			x: random(0, width), y: initial ? random(0, height) : random(-35, -5),
			radius: random(.9, 2.8), speed: random(24, 63),
			phase: random(0, Math.PI * 2), drift: random(-13, 13), vx: 0
		}
	}

	function makeCap (x, y, size, depth) {
		const count = Math.max(1, Math.ceil(size / 6))
		const snow = new Float32Array(count)
		const phase = random(0, 6)
		for (let i = 0; i < count; i++) {
			snow[i] = depth * (.32 + .14 * Math.sin(i * .52 + phase) + random(0, .1))
		}
		return { x, y, width: size, depth, snow }
	}

	function measure (element, box) {
		const caps = []
		if (/^H[1-2]$/.test(element.tagName) || element.classList.contains('quick-view-product__title')) {
			const style = window.getComputedStyle(element)
			const metrics = document.createElement('canvas').getContext('2d')
			if (metrics) metrics.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`
			const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT)
			const range = document.createRange()
			let node
			while ((node = walker.nextNode())) {
				for (let i = 0; i < node.textContent.length; i++) {
					const letter = node.textContent[i]
					if (/\s/.test(letter)) continue
					range.setStart(node, i)
					range.setEnd(node, i + 1)
					const rect = range.getBoundingClientRect()
					if (rect.width < 1 || rect.height < 1) continue
					const glyph = metrics && metrics.measureText(letter)
					const offset = glyph ? Math.max(0, (glyph.fontBoundingBoxAscent || rect.height * .8) - glyph.actualBoundingBoxAscent) : 0
					caps.push(makeCap(rect.left - box.left, rect.top - box.top + offset, rect.width, Math.min(4, parseFloat(style.fontSize) * .085)))
				}
			}
		} else {
			caps.push(makeCap(0, 0, box.width, Math.min(12, box.width * .055)))
		}
		return { width: box.width, caps }
	}

	function refresh () {
		frame = 0
		if (disposed) return
		const next = []
		const elements = new Set(document.querySelectorAll(selector))
		for (const element of surfaces.keys()) if (!elements.has(element)) surfaces.delete(element)
		for (const element of elements) {
			if (element.closest('[aria-hidden="true"], [hidden]')) continue
			const box = element.getBoundingClientRect()
			if (box.width <= 12 || box.height <= 8 || box.bottom < -80 || box.top > height + 80 || box.right < 0 || box.left > width) continue
			let surface = surfaces.get(element)
			if (!surface || dirty || Math.abs(surface.width - box.width) > 1) {
				surface = measure(element, box)
				surfaces.set(element, surface)
			}
			for (const cap of surface.caps) {
				const x = box.left + cap.x, y = box.top + cap.y
				if (x + cap.width >= 0 && x <= width && y >= -20 && y <= height + 20) next.push({ x, y, cap })
			}
		}
		visible = next
		dirty = false
	}

	function schedule (remeasure) {
		if (disposed) return
		dirty = dirty || !!remeasure
		if (!frame) frame = window.requestAnimationFrame(refresh)
	}

	function resize () {
		width = window.innerWidth
		height = window.innerHeight
		scale = Math.min(window.devicePixelRatio || 1, width < 700 ? 1.25 : 1.5)
		canvas.width = Math.round(width * scale)
		canvas.height = Math.round(height * scale)
		ctx.setTransform(scale, 0, 0, scale, 0, 0)
		flakes = Array.from({ length: width < 700 ? 48 : 120 }, () => makeFlake(true))
		schedule(true)
	}

	function shake (x, y) {
		for (const item of visible) {
			if (x !== undefined && (x < item.x - 40 || x > item.x + item.cap.width + 40 || Math.abs(y - item.y) > 55)) continue
			const cap = item.cap
			for (let i = 0; i < cap.snow.length; i++) {
				if (cap.snow[i] < .5 || Math.random() > .15) continue
				cap.snow[i] *= .65
				const flake = flakes[Math.floor(Math.random() * flakes.length)]
				if (flake) {
					flake.x = item.x + (i + .5) * cap.width / cap.snow.length
					flake.y = item.y - cap.snow[i] - 1
					flake.vx = random(-85, 85)
				}
			}
		}
	}

	function draw () {
		ctx.clearRect(0, 0, width, height)
		for (const { x, y, cap } of visible) {
			const step = cap.width / cap.snow.length
			ctx.beginPath()
			ctx.moveTo(x, y + .7)
			for (let i = 0; i < cap.snow.length; i++) {
				const left = x + i * step
				const h = (cap.snow[Math.max(0, i - 1)] + cap.snow[i] * 2 + cap.snow[Math.min(cap.snow.length - 1, i + 1)]) / 4
				ctx.quadraticCurveTo(left + step / 2, y - h, left + step, y - cap.snow[i])
			}
			ctx.lineTo(x + cap.width, y + 1)
			ctx.closePath()
			ctx.fillStyle = '#f3f8fd'
			ctx.strokeStyle = 'rgba(133, 167, 198, .45)'
			ctx.lineWidth = .8
			ctx.fill()
			ctx.stroke()
		}
		for (const flake of flakes) {
			ctx.beginPath()
			ctx.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2)
			ctx.fillStyle = `rgba(162, 191, 218, ${Math.min(.8, .34 + flake.radius * .14)})`
			ctx.fill()
			if (flake.radius > 1.8) {
				ctx.beginPath()
				ctx.arc(flake.x - .35, flake.y - .45, flake.radius * .55, 0, Math.PI * 2)
				ctx.fillStyle = 'rgba(255, 255, 255, .9)'
				ctx.fill()
			}
		}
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
			const previousY = flake.y
			flake.y += flake.speed * dt
			if (flake.x < -8) flake.x = width + 5
			if (flake.x > width + 8) flake.x = -5
			let landed = false
			for (const { x, y, cap } of visible) {
				if (flake.x < x || flake.x > x + cap.width || previousY > y + 2 || flake.y < y - cap.depth - flake.radius) continue
				const cell = Math.min(cap.snow.length - 1, Math.max(0, Math.floor((flake.x - x) / cap.width * cap.snow.length)))
				const top = y - cap.snow[cell]
				if (previousY <= top + flake.radius && flake.y + flake.radius >= top) {
					cap.snow[cell] = Math.min(cap.depth, cap.snow[cell] + flake.radius * .19)
					flakes[i] = makeFlake(false)
					landed = true
					break
				}
			}
			if (!landed && flake.y > height + 8) flakes[i] = makeFlake(false)
		}
		draw()
	}

	function onPointer (event) {
		pointerX = event.clientX
		pointerY = event.clientY
		const now = performance.now()
		if (now - lastShake > 80) { shake(pointerX, pointerY); lastShake = now }
	}
	function onLeave () { pointerX = -1000; pointerY = -1000 }
	function onScroll () {
		const distance = Math.abs(window.scrollY - lastScroll)
		lastScroll = window.scrollY
		if (distance > 14) shake()
		schedule(false)
	}
	function syncVisibility () {
		if (!document.hidden && !ticking) { gsap.ticker.add(tick); ticking = true; schedule(false) }
		if (document.hidden && ticking) { gsap.ticker.remove(tick); ticking = false }
	}
	function onPageHide (event) {
		if (ticking) { gsap.ticker.remove(tick); ticking = false }
		if (!event.persisted) dispose()
	}
	function onPageShow () { syncVisibility(); schedule(true) }
	function onMotionChange () {
		if (reducedMotion.matches) dispose()
	}
	const observer = new MutationObserver(records => {
		for (const record of records) {
			const target = record.target.nodeType === 1 ? record.target : record.target.parentElement
			const heading = target && target.closest('h1, h2, .quick-view-product__title')
			if (heading) surfaces.delete(heading)
		}
		// Preserve accumulated snow on unchanged surfaces when other widgets update.
		schedule(false)
	})
	function onLayoutChange () { schedule(false) }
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
	if (document.fonts) document.fonts.ready.then(() => schedule(true))
	syncVisibility()
})()
