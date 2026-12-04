/* ==========================================================================
   Home Hero
   Custom slider
   ========================================================================== */

const initHero = hero => {
	const viewport = hero.querySelector('[data-hero-viewport]')
	const slides = [...hero.querySelectorAll('[data-hero-slide]')]

	if (!viewport || !slides.length) {
		return
	}

	const previousButton = hero.querySelector('[data-hero-previous]')
	const nextButton = hero.querySelector('[data-hero-next]')
	const cursor = hero.querySelector('[data-hero-cursor]')

	const delay = Number(hero.dataset.heroDuration) || 7000
	const transitionDuration = Number(hero.dataset.heroTransitionDuration) || 900

	const hasFinePointer = window.matchMedia(
		'(hover: hover) and (pointer: fine)'
	).matches

	const reducedMotion = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	).matches

	let activeIndex = 0
	let autoplayTimer = null
	const dots = [...hero.querySelectorAll('[data-hero-dot]')]
	const dotsTrack = hero.querySelector('[data-hero-dots-track]')

	let isVisible = !('IntersectionObserver' in window)
	let isHovered = false
	let isAnimating = false

	let swipePointer = null
	let startX = 0
	let startY = 0
	let suppressClick = false


	const normalizeIndex = index => (index + slides.length) % slides.length

	const updateSlide = () => {
		slides.forEach((slide, index) => {
			const isActive = index === activeIndex
			const link = slide.querySelector('[data-hero-link]')

			slide.classList.toggle('is-active', isActive)
			slide.setAttribute('aria-hidden', String(!isActive))

			const videoPlayButton = slide.querySelector('[data-hero-video-play]')
			if (videoPlayButton) {
				videoPlayButton.tabIndex = isActive ? 0 : -1
			}

			if (link) {
				link.tabIndex = isActive ? 0 : -1
			}
		})


		updateDots(activeIndex)

		const theme = slides[activeIndex].dataset.cursorTheme || 'light'
		if (cursor) cursor.dataset.theme = theme
	}

	const updateDots = (slideIndex, motion) => {
		if (dotsTrack) {
			const visibleCount = Math.min(6, dots.length)
			const beforeActive = Math.floor((visibleCount - 1) / 2)
			const first = normalizeIndex(slideIndex - beforeActive)
			dotsTrack.parentElement.style.setProperty('--hero-dot-count', visibleCount)
			dotsTrack.parentElement.style.setProperty('--hero-dots-before-active', beforeActive)
			dots.forEach((dot, index) => {
				const order = normalizeIndex(index - first)
				const isActive = index === slideIndex
				dot.hidden = order >= visibleCount
				dot.style.order = order
				dot.setAttribute('aria-current', String(isActive))
			})
			if (motion) {
				const step = dots[0].offsetWidth
				dotsTrack.animate(
					[{ transform: `translateX(${step}px)` }, { transform: 'translateX(0)' }],
					motion
				)
			}
		}
		hero.dataset.dotTheme = slides[slideIndex].dataset.cursorTheme || 'light'
	}

	const stopAutoplay = () => {
		clearTimeout(autoplayTimer)

		autoplayTimer = null
	}

	const canAutoplay = () =>
		slides.length > 1 &&
		isVisible &&
		!document.hidden &&
		!isAnimating &&
		!isHovered &&
		!hero.contains(document.activeElement) &&
		!reducedMotion &&
		!hero.querySelector('[data-hero-video-player]:not([hidden])')

	const startAutoplay = () => {
		stopAutoplay()

		if (!canAutoplay()) {
			return
		}

		autoplayTimer = setTimeout(() => {
			if (canAutoplay()) showSlide(activeIndex + 1)
		}, delay)
	}

	const showSlide = index => {
		if (isAnimating || slides.length < 2) return

		const nextIndex = normalizeIndex(index)
		if (nextIndex === activeIndex) return

		const outgoing = slides[activeIndex]
		const incoming = slides[nextIndex]
		const direction = Math.sign(index - activeIndex)

		stopAutoplay()
		resetHeroVideo(outgoing, false)

		const finish = () => {
			activeIndex = nextIndex
			updateSlide()
			outgoing.classList.remove('is-leaving')
			incoming.classList.remove('is-entering')
			isAnimating = false
			startAutoplay()
		}

		if (reducedMotion || typeof incoming.animate !== 'function') {
			finish()
			return
		}

		isAnimating = true
		outgoing.classList.add('is-leaving')
		incoming.classList.add('is-entering')

		const options = {
			duration: transitionDuration,
			easing: 'cubic-bezier(0.6, 0.08, 0.02, 0.99)',
			fill: 'both'
		}
		updateDots(nextIndex, { duration: options.duration, easing: options.easing })
		const slideBy = (element, from, to) => element?.animate(
			[{ transform: `translateX(${from}%)` }, { transform: `translateX(${to}%)` }],
			options
		)
		const entrance = slideBy(incoming, direction * 100, 0)
		const animations = [
			entrance,
			slideBy(outgoing, 0, -direction * 100),
			slideBy(incoming.querySelector('.home-hero__picture'), -direction * 50, 0),
			slideBy(outgoing.querySelector('.home-hero__picture'), 0, direction * 50)
		]
		const complete = () => {
			finish()
			animations.forEach(animation => animation?.cancel())
		}
		entrance.finished.then(complete, complete)
	}


	const resetHeroVideo = (slide, resumeAutoplay = true) => {
		const player = slide?.querySelector('[data-hero-video-player]')
		const playButton = slide?.querySelector('[data-hero-video-play]')

		if (!player) {
			return
		}

		player.querySelector('iframe')?.remove()
		player.hidden = true
		if (playButton) playButton.hidden = false

		if (resumeAutoplay && slide === slides[activeIndex]) {
			startAutoplay()
		}
	}

	hero.addEventListener('click', event => {
		const closeButton = event.target.closest('[data-hero-video-close]')
		if (closeButton) {
			event.preventDefault()
			event.stopPropagation()
			resetHeroVideo(closeButton.closest('[data-hero-slide]'))
			return
		}

		const playButton = event.target.closest('[data-hero-video-play]')
		if (!playButton) {
			return
		}

		event.preventDefault()
		event.stopPropagation()

		const videoId = playButton.dataset.videoId || ''
		const player = playButton.parentElement.querySelector('[data-hero-video-player]')
		if (!player || !/^[A-Za-z0-9_-]{11}$/.test(videoId)) {
			return
		}

		const iframe = document.createElement('iframe')
		iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(videoId)}?autoplay=1&rel=0`
		iframe.title = playButton.getAttribute('aria-label') || 'Campaign video'
		iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'
		iframe.allowFullscreen = true
		iframe.referrerPolicy = 'strict-origin-when-cross-origin'
		player.prepend(iframe)
		player.hidden = false
		playButton.hidden = true
		stopAutoplay()
	})

	const showPrevious = () => {
		showSlide(activeIndex - 1)
	}

	const showNext = () => {
		showSlide(activeIndex + 1)
	}

	previousButton?.addEventListener('click', event => {
		event.preventDefault()
		event.stopPropagation()
		showPrevious()
	})

	nextButton?.addEventListener('click', event => {
		event.preventDefault()
		event.stopPropagation()
		showNext()
	})

	dots.forEach((dot, index) => {
		dot.addEventListener('click', () => showSlide(index))
	})

	if (hasFinePointer) {
		hero.addEventListener('mouseenter', () => {
			isHovered = true
			stopAutoplay()
		})
		hero.addEventListener('mouseleave', () => {
			isHovered = false
			startAutoplay()
		})
	}
	hero.addEventListener('focusin', stopAutoplay)
	hero.addEventListener('focusout', event => {
		if (!hero.contains(event.relatedTarget)) requestAnimationFrame(startAutoplay)
	})

	hero.addEventListener('keydown', event => {
		if (event.key === 'ArrowLeft') {
			event.preventDefault()
			showPrevious()
		}

		if (event.key === 'ArrowRight') {
			event.preventDefault()
			showNext()
		}
	})

	if (hasFinePointer && cursor) {
		const moveCursor = (event, mode) => {
			const rect = viewport.getBoundingClientRect()

			cursor.style.left = `${event.clientX - rect.left}px`

			cursor.style.top = `${event.clientY - rect.top}px`

			cursor.classList.toggle('is-previous', mode === 'previous')

			cursor.classList.toggle('is-link', mode === 'link')
		}

		const bindCursorZone = (element, mode) => {
			if (!element) {
				return
			}

			element.addEventListener('mouseenter', event => {
				moveCursor(event, mode)
				cursor.classList.add('is-visible')
			})

			element.addEventListener('mousemove', event => {
				moveCursor(event, mode)
			})

			element.addEventListener('mouseleave', () => {
				cursor.classList.remove('is-visible')
				cursor.classList.remove('is-link')
			})
		}

		bindCursorZone(previousButton, 'previous')

		bindCursorZone(nextButton, 'next')

		viewport.addEventListener('mousemove', event => {
			const rect = viewport.getBoundingClientRect()
			const x = event.clientX - rect.left
			const leftBoundary = rect.width * 0.32
			const rightBoundary = rect.width * 0.68

			if (event.target.closest('[data-hero-previous], [data-hero-next]')) return

			if (x > leftBoundary && x < rightBoundary && event.target.closest('[data-hero-link]')) {
				moveCursor(event, 'link')
				cursor.classList.add('is-visible')
			} else {
				cursor.classList.remove('is-visible', 'is-link')
			}
		})

		viewport.addEventListener('mouseleave', () => {
			cursor.classList.remove('is-visible')
			cursor.classList.remove('is-link')
		})
	}

	viewport.addEventListener('pointerdown', event => {
		if (event.pointerType === 'mouse' && event.button !== 0) {
			return
		}

		swipePointer = event.pointerId
		startX = event.clientX
		startY = event.clientY
	})

	viewport.addEventListener('pointerup', event => {
		if (swipePointer !== event.pointerId) return
		swipePointer = null
		const deltaX = event.clientX - startX
		const deltaY = event.clientY - startY

		const isHorizontal = Math.abs(deltaX) > Math.abs(deltaY)

		const isSwipe = isHorizontal && Math.abs(deltaX) >= 50

		if (!isSwipe) {
			return
		}

		suppressClick = true

		if (deltaX < 0) {
			showNext()
		} else {
			showPrevious()
		}

		setTimeout(() => {
			suppressClick = false
		}, 100)
	})

	viewport.addEventListener(
		'click',
		event => {
			if (!suppressClick) {
				return
			}

			event.preventDefault()
			event.stopPropagation()
		},
		true
	)

	viewport.addEventListener('pointercancel', () => { swipePointer = null })

	document.addEventListener('visibilitychange', () => {
		if (document.hidden) {
			stopAutoplay()
		} else {
			startAutoplay()
		}
	})

	if ('IntersectionObserver' in window) {
		const observer = new IntersectionObserver(
			entries => {
				isVisible =
					entries[0].isIntersecting && entries[0].intersectionRatio >= 0.2

				if (isVisible) {
					startAutoplay()
				} else {
					stopAutoplay()
				}
			},
			{
				threshold: [0, 0.2]
			}
		)

		observer.observe(hero)
	} else {
		startAutoplay()
	}

	hero.classList.add('is-initialized')
	hero.tabIndex = 0

	updateSlide()

}

document.querySelectorAll('[data-home-hero]').forEach(hero => {
	if (hero.dataset.heroInitialized === 'true') {
		return
	}

	hero.dataset.heroInitialized = 'true'
	initHero(hero)
})
