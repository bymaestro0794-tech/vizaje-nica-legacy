;(function () {
	'use strict'

	function initProductPage() {
		const page = document.querySelector('[data-product-page]')
		const dataElement = document.getElementById('product-page-data')

		if (!page || !dataElement) {
			console.warn('Product page: root или data element не найден', {
				page: Boolean(page),
				dataElement: Boolean(dataElement)
			})

			return
		}

		let data

		try {
			data = JSON.parse(dataElement.textContent)
		} catch (error) {
			console.error('Не удалось прочитать данные страницы товара', error)

			return
		}

		const state = {
			selectedVariationId: Number(data.initial.variationId) || 0,

			images: Array.isArray(data.initial.images) ? data.initial.images : [],

			imageIndex: 0,

			galleryReturnIndex: null,

			isSubmitting: false,

			availabilityController: null,

			availabilityCache: new Map(),

			lightboxOpen: false,

			lightboxScale: 1,

			lightboxX: 0,

			lightboxY: 0
		}

		let cancelGalleryTransition = null
		initGallery()
		initBackNavigation()
		initLightbox()
		initColorSelect()
		initVariationOptions()
		initAccordions()
		initExpandableTitle()
		initExpandableContent()
		initReadingDrawer()
		initCartActions()
		initStickyCart()

		/* ======================================================================
	   BACK NAVIGATION
	   ====================================================================== */

		function initBackNavigation() {
			const backLink = page.querySelector('[data-product-back]')

			if (!backLink) {
				return
			}

			backLink.addEventListener('click', function (event) {
				if (
					event.defaultPrevented ||
					event.button !== 0 ||
					event.metaKey ||
					event.ctrlKey ||
					event.shiftKey ||
					event.altKey
				) {
					return
				}

				let sameOriginReferrer = false

				try {
					sameOriginReferrer =
						Boolean(document.referrer) &&
						new URL(document.referrer).origin === window.location.origin
				} catch (error) {
					sameOriginReferrer = false
				}

				if (sameOriginReferrer && window.history.length > 1) {
					event.preventDefault()
					window.history.back()
				}
			})
		}

		/* ======================================================================
	   GALLERY
	   ====================================================================== */

		function initGallery() {
			const gallery = page.querySelector('[data-product-gallery]')

			if (!gallery) {
				return
			}

			const viewport = gallery.querySelector('[data-gallery-viewport]')

			gallery
				.querySelector('[data-gallery-prev]')
				?.addEventListener('click', function () {
					showImage(state.imageIndex - 1)
				})

			gallery
				.querySelector('[data-gallery-next]')
				?.addEventListener('click', function () {
					showImage(state.imageIndex + 1)
				})

			gallery
				.querySelector('[data-gallery-video-play]')
				?.addEventListener('click', function () {
					const selected = state.images[state.imageIndex]
					const player = gallery.querySelector('[data-gallery-video-player]')
					const viewport = gallery.querySelector('[data-gallery-viewport]')

					if (!selected || selected.type !== 'youtube' || !player || !/^[A-Za-z0-9_-]{11}$/.test(selected.videoId || '')) {
						return
					}

					const iframe = document.createElement('iframe')
					iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(selected.videoId) + '?autoplay=1&rel=0'
					iframe.title = selected.alt || data.product.title
					iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'
					iframe.allowFullscreen = true
					iframe.referrerPolicy = 'strict-origin-when-cross-origin'

					player.replaceChildren(iframe)
					player.hidden = false
					if (viewport) viewport.hidden = true
					gallery.querySelector('[data-gallery-video-close]')?.removeAttribute('hidden')
					gallery.querySelector('.product-gallery__stage')?.classList.add('is-video-playing')
					this.hidden = true
				})

			gallery
				.querySelector('[data-gallery-video-close]')
				?.addEventListener('click', function () {
					const firstImageIndex = state.images.findIndex(image => image.type !== 'youtube')
					const returnIndex = Number.isInteger(state.galleryReturnIndex)
						? state.galleryReturnIndex
						: Math.max(firstImageIndex, 0)

					showImage(returnIndex)
				})

			gallery.addEventListener('click', function (event) {
				const thumb = event.target.closest('[data-gallery-thumb]')

				if (!thumb) {
					return
				}

				showImage(Number(thumb.dataset.galleryIndex))
			})

			if (viewport) {
				initGallerySwipe(viewport)
				initGalleryZoomIndicator(viewport)
			}

			renderGallery()
		}

		function initGallerySwipe(viewport) {
			let startX = null
			let startY = null
			let pointerId = null
			let moved = false

			viewport.addEventListener('pointerdown', function (event) {
				startX = event.clientX
				startY = event.clientY
				pointerId = event.pointerId
				moved = false

				viewport.setPointerCapture?.(event.pointerId)
			})

			viewport.addEventListener('pointermove', function (event) {
				if (startX === null || pointerId !== event.pointerId) {
					return
				}

				const distanceX = event.clientX - startX

				const distanceY = event.clientY - startY

				if (Math.abs(distanceX) > 10 || Math.abs(distanceY) > 10) {
					moved = true
				}
			})

			viewport.addEventListener('pointerup', function (event) {
				if (startX === null || pointerId !== event.pointerId) {
					return
				}

				const distanceX = event.clientX - startX

				const distanceY = event.clientY - startY

				viewport.dataset.swipeDistance = String(Math.abs(distanceX))

				if (
					Math.abs(distanceX) >= 45 &&
					Math.abs(distanceX) > Math.abs(distanceY)
				) {
					showImage(distanceX < 0 ? state.imageIndex + 1 : state.imageIndex - 1)
				}

				window.setTimeout(function () {
					viewport.dataset.swipeDistance = '0'
				}, 50)

				startX = null
				startY = null
				pointerId = null
				moved = false
			})

			viewport.addEventListener('pointercancel', function () {
				startX = null
				startY = null
				pointerId = null
				moved = false
			})
		}

		function initGalleryZoomIndicator(viewport) {
			const indicator = viewport.querySelector('[data-gallery-zoom-indicator]')

			if (!indicator) {
				return
			}

			viewport.addEventListener('pointermove', function (event) {
				if (event.pointerType && event.pointerType !== 'mouse') {
					return
				}

				const rect = viewport.getBoundingClientRect()

				const x = event.clientX - rect.left

				const y = event.clientY - rect.top

				indicator.style.left = x + 'px'

				indicator.style.top = y + 'px'
			})
		}

		function renderGallery() {
			const thumbs = page.querySelector('[data-gallery-thumbs]')

			if (!thumbs) {
				return
			}

			thumbs.innerHTML = ''

			state.images.forEach(function (image, index) {
				const button = document.createElement('button')

				button.type = 'button'

				button.className = 'product-gallery__thumb'

				if (index === state.imageIndex) {
					button.classList.add('product-gallery__thumb--active')
				}

				button.dataset.galleryThumb = ''

				button.dataset.galleryIndex = String(index)

				button.dataset.galleryMediaType = image.type || 'image'

				if (image.type === 'youtube') {
					button.classList.add('product-gallery__thumb--video')
				}

				button.setAttribute('aria-label', image.alt || data.product.title)

				const img = document.createElement('img')

				img.src = image.src
				img.alt = ''

				img.loading = index === 0 ? 'eager' : 'lazy'

				img.decoding = 'async'

				button.appendChild(img)

				if (image.type === 'youtube') {
					const play = document.createElement('span')
					play.className = 'product-gallery__thumb-play'
					play.setAttribute('aria-hidden', 'true')
					play.innerHTML = '<svg viewBox="0 0 24 24" fill="none"><path d="M9 6.75v10.5L17.25 12 9 6.75Z" fill="currentColor"/></svg>'
					button.appendChild(play)
				}

				thumbs.appendChild(button)
			})

			updateGalleryImage()
		}

		function showImage(index) {
			if (!state.images.length || cancelGalleryTransition) {
				return
			}

			const direction = Math.sign(index - state.imageIndex)
			if (index < 0) {
				index = state.images.length - 1
			}

			if (index >= state.images.length) {
				index = 0
			}

			if (
				state.images[index]?.type === 'youtube' &&
				state.images[state.imageIndex]?.type !== 'youtube'
			) {
				state.galleryReturnIndex = state.imageIndex
			}

			state.imageIndex = index

			updateGalleryImage(direction)
		}

		function transitionGalleryImage(image, selected, direction, viewport) {
			const applyImage = () => {
				image.src = selected.src
				image.alt = selected.alt || data.product.title
			}

			if (!direction || !viewport || image.getAttribute('src') === selected.src ||
				selected.type === 'youtube' || typeof image.animate !== 'function' ||
				window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				applyImage()
				return
			}

			const incoming = new Image()
			incoming.src = selected.src
			if (typeof incoming.decode !== 'function') {
				applyImage()
				return
			}

			const layers = []
			const animations = []
			const cancel = () => {
				cancelGalleryTransition = null
				animations.forEach(animation => animation.cancel())
				layers.forEach(layer => layer.remove())
				image.classList.remove('product-gallery__image--transitioning')
			}
			const complete = () => {
				if (cancelGalleryTransition !== cancel) return
				applyImage()
				cancel()
			}
			cancelGalleryTransition = cancel

			incoming.decode().then(() => {
				if (cancelGalleryTransition !== cancel) return

				const makeLayer = photo => {
					const layer = document.createElement('span')
					layer.className = 'product-gallery__motion-layer'
					layer.setAttribute('aria-hidden', 'true')
					photo.className = 'product-gallery__image'
					photo.alt = ''
					layer.append(photo)
					viewport.append(layer)
					layers.push(layer)
					return layer
				}
				const outgoing = image.cloneNode()
				outgoing.removeAttribute('data-gallery-image')
				const fromLayer = makeLayer(outgoing)
				const toLayer = makeLayer(incoming)
				image.classList.add('product-gallery__image--transitioning')

				const options = { duration: 900, easing: 'cubic-bezier(0.6, 0.08, 0.02, 0.99)', fill: 'both' }
				const move = (element, from, to) => element.animate(
					[{ transform: `translateX(${from}%)` }, { transform: `translateX(${to}%)` }],
					options
				)
				const entrance = move(toLayer, direction * 100, 0)
				animations.push(
					entrance,
					move(fromLayer, 0, -direction * 100),
					move(incoming, -direction * 50, 0),
					move(outgoing, 0, direction * 50)
				)
				return entrance.finished
			}).then(complete, complete)
		}

		function updateGalleryImage(direction = 0) {
			cancelGalleryTransition?.()
			const image = page.querySelector('[data-gallery-image]')

			const current = page.querySelector('[data-gallery-current]')

			const total = page.querySelector('[data-gallery-total]')

			const previousButton = page.querySelector('[data-gallery-prev]')

			const nextButton = page.querySelector('[data-gallery-next]')

			const selected = state.images[state.imageIndex]

			if (!image || !selected) {
				return
			}

			const playButton = page.querySelector('[data-gallery-video-play]')
			const player = page.querySelector('[data-gallery-video-player]')
			const viewport = page.querySelector('[data-gallery-viewport]')
			const stage = page.querySelector('.product-gallery__stage')
			const closeVideoButton = page.querySelector('[data-gallery-video-close]')

			if (player) {
				player.replaceChildren()
				player.hidden = true
			}
			if (viewport) viewport.hidden = false
			if (playButton) playButton.hidden = selected.type !== 'youtube'
			if (closeVideoButton) closeVideoButton.hidden = true
			if (stage) stage.classList.remove('is-video-playing')

			transitionGalleryImage(image, selected, direction, viewport)

			page
				.querySelectorAll('[data-gallery-thumb]')
				.forEach(function (thumb, index) {
					thumb.classList.toggle(
						'product-gallery__thumb--active',
						index === state.imageIndex
					)
				})

			if (current) {
				current.textContent = String(state.imageIndex + 1)
			}

			if (total) {
				total.textContent = String(state.images.length)
			}

			const hasMultiple = state.images.length > 1

			if (previousButton) {
				previousButton.disabled = !hasMultiple
			}

			if (nextButton) {
				nextButton.disabled = !hasMultiple
			}
		}

		/* ======================================================================
	   LIGHTBOX
	   ====================================================================== */

		function initLightbox() {
			const lightbox = document.querySelector('[data-product-lightbox]')

			if (!lightbox) {
				return
			}

			const viewport = lightbox.querySelector('[data-lightbox-viewport]')

			page
				.querySelector('[data-gallery-viewport]')
				?.addEventListener('click', function (event) {
					if (cancelGalleryTransition || state.images[state.imageIndex]?.type === 'youtube') {
						event.preventDefault()
						return
					}

					const distance = Number(
						event.currentTarget.dataset.swipeDistance || 0
					)

					if (distance >= 20) {
						return
					}

					openLightbox(event.currentTarget)
				})

			lightbox
				.querySelectorAll('[data-lightbox-close]')
				.forEach(function (button) {
					button.addEventListener('click', closeLightbox)
				})

			lightbox
				.querySelector('[data-lightbox-prev]')
				?.addEventListener('click', function () {
					showLightboxImage(state.imageIndex - 1)
				})

			lightbox
				.querySelector('[data-lightbox-next]')
				?.addEventListener('click', function () {
					showLightboxImage(state.imageIndex + 1)
				})

			lightbox
				.querySelector('[data-lightbox-reset]')
				?.addEventListener('click', resetLightboxZoom)

			lightbox.addEventListener('click', function (event) {
				const thumb = event.target.closest('[data-lightbox-thumb]')

				if (!thumb) {
					return
				}

				showLightboxImage(Number(thumb.dataset.lightboxIndex))
			})

			document.addEventListener('keydown', function (event) {
				if (!state.lightboxOpen) {
					return
				}

				if (event.key === 'ArrowLeft') {
					showLightboxImage(state.imageIndex - 1)
				}

				if (event.key === 'ArrowRight') {
					showLightboxImage(state.imageIndex + 1)
				}
			})

			if (viewport) {
				initLightboxZoom(viewport)
				initLightboxSwipe(viewport)
			}
		}

		function initLightboxSwipe(viewport) {
			let startX = null
			let startY = null
			let pointerId = null

			viewport.addEventListener('pointerdown', function (event) {
				if (state.lightboxScale > 1) {
					return
				}

				startX = event.clientX
				startY = event.clientY
				pointerId = event.pointerId
			})

			viewport.addEventListener('pointerup', function (event) {
				if (
					startX === null ||
					pointerId !== event.pointerId ||
					state.lightboxScale > 1
				) {
					return
				}

				const distanceX = event.clientX - startX

				const distanceY = event.clientY - startY

				if (
					Math.abs(distanceX) >= 50 &&
					Math.abs(distanceX) > Math.abs(distanceY)
				) {
					showLightboxImage(
						distanceX < 0 ? state.imageIndex + 1 : state.imageIndex - 1
					)
				}

				startX = null
				startY = null
				pointerId = null
			})

			viewport.addEventListener('pointercancel', function () {
				startX = null
				startY = null
				pointerId = null
			})
		}

		function initLightboxZoom(viewport) {
			let isDragging = false

			let startX = 0
			let startY = 0

			let initialX = 0
			let initialY = 0

			viewport.addEventListener('dblclick', function (event) {
				event.preventDefault()

				if (state.lightboxScale > 1) {
					resetLightboxZoom()

					return
				}

				state.lightboxScale = 2

				applyLightboxTransform()
			})

			viewport.addEventListener(
				'wheel',
				function (event) {
					if (!state.lightboxOpen) {
						return
					}

					event.preventDefault()

					const direction = event.deltaY < 0 ? 1 : -1

					state.lightboxScale = clamp(
						state.lightboxScale + direction * 0.25,
						1,
						3
					)

					if (state.lightboxScale === 1) {
						state.lightboxX = 0
						state.lightboxY = 0
					}

					applyLightboxTransform()
				},
				{
					passive: false
				}
			)

			viewport.addEventListener('pointerdown', function (event) {
				if (state.lightboxScale <= 1) {
					return
				}

				isDragging = true

				startX = event.clientX
				startY = event.clientY

				initialX = state.lightboxX

				initialY = state.lightboxY

				viewport.classList.add('is-dragging')

				viewport.setPointerCapture?.(event.pointerId)
			})

			viewport.addEventListener('pointermove', function (event) {
				if (!isDragging) {
					return
				}

				state.lightboxX = initialX + event.clientX - startX

				state.lightboxY = initialY + event.clientY - startY

				applyLightboxTransform(false)
			})

			const finishDragging = function () {
				isDragging = false

				viewport.classList.remove('is-dragging')
			}

			viewport.addEventListener('pointerup', finishDragging)

			viewport.addEventListener('pointercancel', finishDragging)
		}

		function applyLightboxTransform(animate = true) {
			const viewport = document.querySelector('[data-lightbox-viewport]')

			const image = document.querySelector('[data-lightbox-image]')

			const resetButton = document.querySelector('[data-lightbox-reset]')

			if (!viewport || !image) {
				return
			}

			viewport.classList.toggle('is-zoomed', state.lightboxScale > 1)

			image.style.transition = animate ? '' : 'none'

			image.style.setProperty('--lightbox-scale', String(state.lightboxScale))

			image.style.setProperty('--lightbox-x', state.lightboxX + 'px')

			image.style.setProperty('--lightbox-y', state.lightboxY + 'px')

			if (resetButton) {
				resetButton.hidden = state.lightboxScale <= 1
			}
		}

		function resetLightboxZoom() {
			state.lightboxScale = 1
			state.lightboxX = 0
			state.lightboxY = 0

			applyLightboxTransform()
		}

		function openLightbox(trigger) {
			const lightbox = document.querySelector('[data-product-lightbox]')

			if (!lightbox) {
				return
			}

			renderLightbox()

			resetLightboxZoom()

			state.lightboxOpen = window.VNModal?.open(lightbox, {
				kind: 'gallery',
				onClose: closeLightbox,
				trigger,
			}) === true
		}

		function closeLightbox() {
			const lightbox = document.querySelector('[data-product-lightbox]')

			if (!lightbox) {
				return
			}

			state.lightboxOpen = false

			window.VNModal?.close(lightbox).then(resetLightboxZoom)
		}

		function renderLightbox() {
			const lightbox = document.querySelector('[data-product-lightbox]')

			const thumbs = lightbox?.querySelector('[data-lightbox-thumbs]')

			if (!lightbox || !thumbs) {
				return
			}

			const hasMultipleImages = state.images.length > 1

			lightbox.classList.toggle('product-lightbox--single', !hasMultipleImages)

			thumbs.innerHTML = ''

			state.images.forEach(function (image, index) {
				const button = document.createElement('button')

				button.type = 'button'

				button.className = 'product-lightbox__thumb'

				if (index === state.imageIndex) {
					button.classList.add('is-active')
				}

				button.dataset.lightboxThumb = ''

				button.dataset.lightboxIndex = String(index)

				const img = document.createElement('img')

				img.src = image.src
				img.alt = ''
				img.loading = 'lazy'
				img.decoding = 'async'

				button.appendChild(img)

				thumbs.appendChild(button)
			})

			updateLightboxImage()
		}

		function showLightboxImage(index) {
			if (!state.images.length) {
				return
			}

			if (index < 0) {
				index = state.images.length - 1
			}

			if (index >= state.images.length) {
				index = 0
			}

			if (state.images[index]?.type === 'youtube') {
				closeLightbox()
				showImage(index)
				return
			}

			state.imageIndex = index

			resetLightboxZoom()

			updateGalleryImage()
			updateLightboxImage()
		}

		function updateLightboxImage() {
			const lightbox = document.querySelector('[data-product-lightbox]')

			const image = lightbox?.querySelector('[data-lightbox-image]')

			const current = lightbox?.querySelector('[data-lightbox-current]')

			const total = lightbox?.querySelector('[data-lightbox-total]')

			const prev = lightbox?.querySelector('[data-lightbox-prev]')

			const next = lightbox?.querySelector('[data-lightbox-next]')

			const selected = state.images[state.imageIndex]

			if (!image || !selected) {
				return
			}

			const applyImage = function () {
				image.src = selected.src

				image.alt = selected.alt || data.product.title
			}

			if (!image.getAttribute('src')) {
				applyImage()
			} else {
				image.classList.add('is-changing')

				window.setTimeout(function () {
					applyImage()

					image.classList.remove('is-changing')
				}, 120)
			}

			lightbox
				.querySelectorAll('[data-lightbox-thumb]')
				.forEach(function (thumb, index) {
					thumb.classList.toggle('is-active', index === state.imageIndex)
				})

			if (current) {
				current.textContent = String(state.imageIndex + 1)
			}

			if (total) {
				total.textContent = String(state.images.length)
			}

			const hasMultiple = state.images.length > 1

			if (prev) {
				prev.disabled = !hasMultiple
			}

			if (next) {
				next.disabled = !hasMultiple
			}
		}

		/* ======================================================================
	   VARIATIONS
	   ====================================================================== */

		function initColorSelect() {
			const select = page.querySelector('[data-color-select]')

			if (!select) {
				return
			}

			const trigger = select.querySelector('[data-color-select-trigger]')

			const dropdown = select.querySelector('[data-color-select-dropdown]')
			const backdrop = select.querySelector('[data-color-select-backdrop]')
			const closeButton = select.querySelector('[data-color-select-close]')
			const searchInput = select.querySelector('[data-color-select-search]')
			const pageColorTrigger = page.querySelector('[data-product-page-color-trigger]')
			const mobileMedia = window.matchMedia('(max-width: 767px)')
			const dropdownParent = dropdown.parentNode
			const backdropParent = backdrop?.parentNode
			const dropdownPlaceholder = document.createComment('product-color-dropdown')
			const backdropPlaceholder = document.createComment('product-color-backdrop')
			let lastOpenTrigger = trigger

			dropdownParent?.insertBefore(dropdownPlaceholder, dropdown)
			backdropParent?.insertBefore(backdropPlaceholder, backdrop)

			if (!trigger || !dropdown) {
				return
			}

			function focusWithoutScroll(element) {
				if (!element) {
					return
				}

				try {
					element.focus({ preventScroll: true })
				} catch (error) {
					element.focus()
				}
			}

			trigger.addEventListener('click', function () {
				const isOpen = trigger.getAttribute('aria-expanded') === 'true'
				lastOpenTrigger = trigger
				setColorSelectOpen(!isOpen)
			})

			pageColorTrigger?.addEventListener('click', function () {
				lastOpenTrigger = pageColorTrigger
				setColorSelectOpen(true)
			})

			dropdown.addEventListener('click', function (event) {
				const option = event.target.closest('[data-color-variation-option]')

				if (!option || !mobileMedia.matches) {
					return
				}

				event.preventDefault()
				event.stopPropagation()
				if (option.disabled) {
					return
				}

				selectVariation(Number(option.dataset.variationId))
				setColorSelectOpen(false)
				focusWithoutScroll(lastOpenTrigger || trigger)
			})

			closeButton?.addEventListener('click', function () {
				setColorSelectOpen(false)
				focusWithoutScroll(lastOpenTrigger || trigger)
			})

			function filterColorOptions() {
				const query = (searchInput?.value || '').trim().toLocaleLowerCase()

				dropdown
					.querySelectorAll('[data-color-variation-option]')
					.forEach(function (option) {
						const label = option
							.querySelector('.product-color-select__option-label')
							?.textContent
							.trim()
							.toLocaleLowerCase() || ''

						option.hidden = query !== '' && !label.startsWith(query)
					})
			}

			searchInput?.addEventListener('input', filterColorOptions)
			searchInput?.addEventListener('search', filterColorOptions)
			searchInput?.addEventListener('change', filterColorOptions)

			backdrop?.addEventListener('click', function () {
				setColorSelectOpen(false)
				focusWithoutScroll(lastOpenTrigger || trigger)
			})

			document.addEventListener('pointerdown', function (event) {
				if (
					!select.contains(event.target)
					&& !dropdown.contains(event.target)
					&& !backdrop?.contains(event.target)
				) {
					setColorSelectOpen(false)
				}
			})

			document.addEventListener('keydown', function (event) {
				const isMobileSheetOpen =
					mobileMedia.matches &&
					trigger.getAttribute('aria-expanded') === 'true'

				if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
					setColorSelectOpen(false)
					focusWithoutScroll(lastOpenTrigger || trigger)
					return
				}

				if (event.key !== 'Tab' || !isMobileSheetOpen) {
					return
				}

				const options = Array.from(
					dropdown.querySelectorAll(
						'[data-color-variation-option]:not(:disabled):not([hidden])'
					)
					)

				if (!options.length) {
					event.preventDefault()
					focusWithoutScroll(dropdown)
					return
				}

				const firstOption = options[0]
				const lastOption = options[options.length - 1]

				if (
					event.shiftKey &&
					(document.activeElement === firstOption ||
						document.activeElement === dropdown)
				) {
					event.preventDefault()
					focusWithoutScroll(lastOption)
				} else if (
					!event.shiftKey &&
					document.activeElement === lastOption
				) {
					event.preventDefault()
					focusWithoutScroll(firstOption)
				}
			})

			function setColorSelectOpen(isOpen) {
				if (isOpen && mobileMedia.matches) {
					document.body.append(dropdown)
					if (backdrop) {
						document.body.append(backdrop)
					}
				}

				trigger.setAttribute('aria-expanded', String(isOpen))
				pageColorTrigger?.setAttribute('aria-expanded', String(isOpen))

				dropdown.hidden = !isOpen

				if (!isOpen && searchInput) {
					searchInput.value = ''
					filterColorOptions()
				}

				if (!isOpen) {
					if (dropdownPlaceholder.parentNode) {
						dropdownPlaceholder.parentNode.insertBefore(
							dropdown,
							dropdownPlaceholder.nextSibling
						)
					}

					if (backdrop && backdropPlaceholder.parentNode) {
						backdropPlaceholder.parentNode.insertBefore(
							backdrop,
							backdropPlaceholder.nextSibling
						)
					}
				}

				if (backdrop) {
					backdrop.hidden = !isOpen
				}

				document.body.classList.toggle(
					'product-color-sheet-open',
					isOpen && mobileMedia.matches
				)

				if (mobileMedia.matches && isOpen) {
					dropdown.setAttribute('role', 'dialog')
					dropdown.setAttribute('aria-modal', 'true')
					dropdown.setAttribute(
						'aria-label',
						data.language === 'ro' ? 'Alegeți nuanța' : 'Выберите оттенок'
					)
					requestAnimationFrame(function () {
						const firstOption = dropdown.querySelector(
							'[data-color-variation-option]:not(:disabled):not([hidden])'
						)
						focusWithoutScroll(firstOption || dropdown)
					})
				} else {
					dropdown.removeAttribute('role')
					dropdown.removeAttribute('aria-modal')
					dropdown.removeAttribute('aria-label')
				}
			}
		}

		function initVariationOptions() {
			page.addEventListener('click', function (event) {
				const option = event.target.closest('[data-variation-option]')

				if (!option || option.disabled) {
					return
				}

				if (
					option.hasAttribute('data-color-variation-option') &&
					window.matchMedia('(max-width: 767px)').matches
				) {
					return
				}

				const variationId = Number(option.dataset.variationId)

				selectVariation(variationId)
			})
		}

		function selectVariation(variationId) {
			const variation = data.variations.find(function (item) {
				return Number(item.id) === variationId
			})

			if (!variation || !variation.available) {
				return
			}

			state.selectedVariationId = variationId

			state.imageIndex = 0
			state.galleryReturnIndex = null

			const variationImages = variation.images.length
				? variation.images
				: data.product.images

			state.images = variationImages.filter(function (image) {
				return image.type !== 'youtube'
			})

			if (data.product.videoMedia) {
				state.images.push(data.product.videoMedia)
			}

			page.dataset.selectedVariation = String(variationId)

			updateSelectedOptions(variation)

			updateProductInfo(variation)

			renderGallery()

			if (state.lightboxOpen) {
				renderLightbox()
			}

			document.dispatchEvent(
				new CustomEvent('product:variation-changed', {
					detail: {
						productId: data.product.id,

						variation: variation
					}
				})
			)
		}

		function syncDesktopColorOption(variation) {
			const optionsContainer = page.querySelector(
				'.product-color-select__desktop-options'
			)

			const swatchBackground = getVariationSwatch(variation)

			if (!optionsContainer || !swatchBackground) {
				return
			}

			const variationId = String(variation.id)
			const options = Array.from(
				optionsContainer.querySelectorAll('[data-color-variation-option]')
			)

			let option = options.find(function (item) {
				return item.dataset.variationId === variationId
			})

			if (!option) {
				option = options[options.length - 1]
			}

			if (!option) {
				return
			}

			const label = formatVariationLabel(variation)
			const swatch = option.querySelector('.product-color-select__desktop-swatch')

			option.dataset.variationId = variationId
			option.setAttribute('aria-label', label)
			option.setAttribute('title', label)

			if (swatch) {
				swatch.style.setProperty('--product-swatch', swatchBackground)
			}
		}

		function updateSelectedOptions(variation) {
			syncDesktopColorOption(variation)

			document
				.querySelectorAll('[data-variation-option]')
				.forEach(function (option) {
					const selected =
						Number(option.dataset.variationId) === Number(variation.id)

					option.classList.toggle(
						'product-color-select__option--selected',
						selected
					)

					option.classList.toggle(
						'product-volume-list__option--selected',
						selected
					)
				})

			page
				.querySelectorAll('[data-product-page-color-option]')
				.forEach(function (option) {
					option.classList.toggle(
						'product-page-color-options__swatch--selected',
						Number(option.dataset.variationId) === Number(variation.id)
					)
				})

			const value = page.querySelector('[data-color-select-value]')

			const swatch = page.querySelector('[data-color-select-swatch]')

			if (value) {
				value.textContent = formatVariationLabel(variation)
			}

			if (swatch) {
				const background = getVariationSwatch(variation)

				if (background) {
					swatch.hidden = false

					swatch.style.setProperty('--product-swatch', background)
				} else {
					swatch.hidden = true

					swatch.style.removeProperty('--product-swatch')
				}
			}

			const trigger = page.querySelector('[data-color-select-trigger]')

			const dropdown = page.querySelector('[data-color-select-dropdown]')

			if (trigger && dropdown) {
				trigger.setAttribute('aria-expanded', 'false')

				dropdown.hidden = true

				const backdrop = page.querySelector('[data-color-select-backdrop]')

				if (backdrop) {
					backdrop.hidden = true
				}

				dropdown.removeAttribute('role')
				dropdown.removeAttribute('aria-modal')
				dropdown.removeAttribute('aria-label')
				document.body.classList.remove('product-color-sheet-open')
			}
		}

		function updateProductInfo(variation) {
			const currentPrice = page.querySelector('[data-price-current]')

			const oldPrice = page.querySelector('[data-price-old]')

			const sku = page.querySelector('[data-product-sku]')

			const volume = page.querySelector('[data-product-volume]')

			const volumeRow = page.querySelector('[data-product-volume-row]')

			const basePrice = data.isB2B ? variation.wholesalePrice : variation.price

			const discountPrice = data.isB2B ? null : variation.discountPrice
			const price = Math.ceil(Number(basePrice) || 0)
			const hasProductDiscount = Number(discountPrice) > 0 && Math.ceil(Number(discountPrice)) < price
			const showMatryoshka = Boolean(data.matryoshka && variation.available && price > 0 && !hasProductDiscount)
			const minCondition = page.querySelector('[data-matryoshka-min-condition]')
			if (minCondition) minCondition.hidden = !showMatryoshka
			const matryoshkaPreview = page.querySelector('[data-matryoshka-preview]')
			if (matryoshkaPreview) {
				matryoshkaPreview.hidden = !showMatryoshka
				const offerPrice = matryoshkaPreview.querySelector('[data-matryoshka-price]')
				const oldOfferPrice = matryoshkaPreview.querySelector('[data-matryoshka-old]')
				if (oldOfferPrice) oldOfferPrice.textContent = formatPrice(basePrice)
				if (offerPrice && data.matryoshka) {
					const price = Math.ceil(Number(basePrice) || 0)
					offerPrice.textContent = formatPrice(price - Math.ceil(price * data.matryoshka.percent / 100))
				}
			}

			if (currentPrice) {
				currentPrice.textContent = formatPrice(showMatryoshka
					? price - Math.ceil(price * data.matryoshka.minimum.percent / 100)
					: discountPrice || basePrice)
			}

			if (oldPrice) {
				if (discountPrice || showMatryoshka) {
					oldPrice.hidden = false

					oldPrice.textContent = formatPrice(basePrice)
				} else {
					oldPrice.hidden = true
					oldPrice.textContent = ''
				}
			}

			const saleBadge = page.querySelector('[data-product-sale-badge]')
			const badges = page.querySelector('.product-summary__badges')

			if (saleBadge) {
				if (discountPrice && Number(basePrice) > Number(discountPrice)) {
					const discountPercent = Math.round(
						(1 - Number(discountPrice) / Number(basePrice)) * 100
					)
					saleBadge.hidden = false
					saleBadge.textContent = '-' + discountPercent + '%'
				} else {
					saleBadge.hidden = true
				}
			}

			if (badges) {
				const hasStaticBadges = Boolean(
					badges.querySelector('.product-summary__badge:not([data-product-sale-badge])')
				)
				badges.hidden = !discountPrice && !hasStaticBadges
			}

			if (sku) {
				sku.textContent = variation.sku || ''
			}

			if (volume && volumeRow) {
				volume.textContent = variation.volume || ''

				volumeRow.hidden = !variation.volume
			}

			const availabilityVariant = document.querySelector(
				'[data-availability-variant]'
			)

			if (availabilityVariant) {
				const variantParts = [variation.color, variation.volume].filter(Boolean)

				availabilityVariant.textContent =
					variantParts.join(' · ') || variation.title || ''
			}

			/*
			 * Sticky price.
			 */
			const stickyPrice = document.querySelector('[data-product-sticky-price]')

			if (stickyPrice) {
				stickyPrice.textContent = formatPrice(discountPrice || basePrice)
			}
		}
		function formatVariationLabel(variation) {
			return variation.color || variation.title || ''
		}

		function getVariationSwatch(variation) {
			if (!variation || !Array.isArray(variation.colors)) {
				return null
			}

			const colors = []

			variation.colors.forEach(function (color) {
				color = String(color || '')
					.trim()
					.toUpperCase()

				if (!/^#[0-9A-F]{6}$/.test(color)) {
					return
				}

				if (!colors.includes(color)) {
					colors.push(color)
				}
			})

			if (!colors.length) {
				return null
			}

			if (colors.length === 1) {
				return colors[0]
			}

			const step = 100 / colors.length

			const parts = colors.map(function (color, index) {
				const start = index * step

				const end = (index + 1) * step

				return color + ' ' + start + '% ' + end + '%'
			})

			return 'conic-gradient(' + parts.join(', ') + ')'
		}
		function formatPrice(value) {
			const amount = Math.ceil(Math.max(0, Number(value) || 0))

			return (
				new Intl.NumberFormat(data.language === 'ro' ? 'ro-MD' : 'ru-MD', {
					maximumFractionDigits: 0
				}).format(amount) +
				' ' +
				data.currency
			)
		}

		/* ======================================================================
	   TITLE
	   ====================================================================== */

		function initExpandableTitle() {
			const container = page.querySelector('[data-expandable-title]')

			if (!container) {
				return
			}

			const title = container.querySelector('[data-expandable-title-text]')

			const toggle = container.querySelector('[data-expandable-title-toggle]')

			if (!title || !toggle) {
				return
			}

			let isExpanded = false

			let collapsedHeight = 0
			let fullHeight = 0

			const calculate = function () {
				container.classList.remove('product-title--expanded')

				title.style.height = 'auto'

				const computedStyle = window.getComputedStyle(title)

				const lineHeight = parseFloat(computedStyle.lineHeight)

				collapsedHeight = lineHeight * 2

				fullHeight = title.scrollHeight

				const isOverflowing = fullHeight > collapsedHeight + 2

				toggle.hidden = !isOverflowing

				if (!isOverflowing) {
					title.style.height = 'auto'

					return
				}

				title.style.height = isExpanded
					? fullHeight + 'px'
					: collapsedHeight + 'px'

				container.classList.toggle('product-title--expanded', isExpanded)
			}

			toggle.addEventListener('click', function () {
				isExpanded = !isExpanded

				title.style.height = title.getBoundingClientRect().height + 'px'

				container.classList.toggle('product-title--expanded', isExpanded)

				requestAnimationFrame(function () {
					title.style.height = isExpanded
						? fullHeight + 'px'
						: collapsedHeight + 'px'
				})

				toggle.setAttribute('aria-expanded', String(isExpanded))

				toggle.textContent = isExpanded
					? toggle.dataset.labelClose
					: toggle.dataset.labelOpen
			})

			window.addEventListener('resize', debounce(calculate, 150))

			calculate()
		}

		/* ======================================================================
	   ACCORDIONS
	   ====================================================================== */

		function initAccordions() {
			page.addEventListener('click', function (event) {
				const trigger = event.target.closest('[data-product-accordion-trigger]')

				if (!trigger) {
					return
				}

				const content = trigger.nextElementSibling

				if (!content || !content.matches('[data-product-accordion-content]')) {
					return
				}

				const isOpen = trigger.getAttribute('aria-expanded') === 'true'

				if (isOpen) {
					closeAccordion(trigger, content)
				} else {
					openAccordion(trigger, content)
				}
			})
		}

		function openAccordion(trigger, content) {
			const body = content.querySelector('.product-accordion__body')

			if (!body) {
				return
			}

			trigger.setAttribute('aria-expanded', 'true')

			content.classList.add('is-open')

			content.style.height = '0px'

			requestAnimationFrame(function () {
				content.style.height = body.scrollHeight + 'px'
			})

			const onTransitionEnd = function (event) {
				if (event.propertyName !== 'height') {
					return
				}

				content.style.height = 'auto'

				content.removeEventListener('transitionend', onTransitionEnd)
			}

			content.addEventListener('transitionend', onTransitionEnd)
		}

		function closeAccordion(trigger, content) {
			const currentHeight = content.scrollHeight

			content.style.height = currentHeight + 'px'

			content.offsetHeight

			trigger.setAttribute('aria-expanded', 'false')

			content.classList.remove('is-open')

			requestAnimationFrame(function () {
				content.style.height = '0px'
			})
		}

		/* ======================================================================
	   EXPANDABLE CONTENT
	   ====================================================================== */

		function initExpandableContent() {
			const blocks = page.querySelectorAll('[data-expandable-content]')

			blocks.forEach(function (block) {
				const viewport = block.querySelector(
					'[data-expandable-content-viewport]'
				)

				const inner = block.querySelector('[data-expandable-content-inner]')

				const toggle = block.querySelector('[data-expandable-content-toggle]')

				if (!viewport || !inner || !toggle) {
					return
				}

				const collapsedHeight = 240

				let expanded = false

				let fullHeight = 0

				const calculate = function () {
					viewport.style.height = 'auto'

					fullHeight = inner.scrollHeight

					const needsToggle = fullHeight > collapsedHeight + 10

					toggle.hidden = !needsToggle

					if (!needsToggle) {
						viewport.style.height = 'auto'

						block.classList.add('product-rich-text--expanded')

						return
					}

					viewport.style.height = expanded
						? fullHeight + 'px'
						: collapsedHeight + 'px'

					block.classList.toggle('product-rich-text--expanded', expanded)
				}

				toggle.addEventListener('click', function () {
					expanded = !expanded

					viewport.style.height = viewport.getBoundingClientRect().height + 'px'

					requestAnimationFrame(function () {
						viewport.style.height = expanded
							? fullHeight + 'px'
							: collapsedHeight + 'px'
					})

					block.classList.toggle('product-rich-text--expanded', expanded)

					toggle.setAttribute('aria-expanded', String(expanded))

					toggle.textContent = expanded
						? toggle.dataset.labelClose
						: toggle.dataset.labelOpen

					updateParentAccordionHeight(block)
				})

				window.addEventListener('resize', debounce(calculate, 150))

				calculate()
			})
		}

		function updateParentAccordionHeight(element) {
			const content = element.closest('[data-product-accordion-content]')

			if (!content || !content.classList.contains('is-open')) {
				return
			}

			const body = content.querySelector('.product-accordion__body')

			if (!body) {
				return
			}

			content.style.height = body.scrollHeight + 'px'

			const onTransitionEnd = function (event) {
				if (event.propertyName !== 'height') {
					return
				}

				content.style.height = 'auto'

				content.removeEventListener('transitionend', onTransitionEnd)
			}

			content.addEventListener('transitionend', onTransitionEnd)
		}

		/* ======================================================================
	   READING DRAWER
	   ====================================================================== */

		function initReadingDrawer() {
			const drawer = document.querySelector('[data-reading-drawer]')

			const openButton = page.querySelector('[data-reading-drawer-open]')

			if (!drawer || !openButton) {
				return
			}

			const closeButtons = drawer.querySelectorAll(
				'[data-reading-drawer-close]'
			)

			let previousActiveElement = null

			page.addEventListener(
				'click',
				function (event) {
				const trigger = event.target.closest('[data-product-accordion-trigger]')
				const content = trigger?.nextElementSibling

				if (
					!trigger ||
					!window.matchMedia('(max-width: 767px)').matches ||
					!content?.querySelector('[data-reading-drawer-open]')
				) {
					return
				}

				event.preventDefault()
				event.stopImmediatePropagation()
				openReadingDrawer()
				},
				true
			)

			openButton.addEventListener('click', openReadingDrawer)

			function openReadingDrawer() {
				previousActiveElement = document.activeElement

				drawer.classList.add('is-open')

				drawer.setAttribute('aria-hidden', 'false')

				document.body.classList.add('product-reading-drawer-open')

				requestAnimationFrame(function () {
					drawer.querySelector('.product-reading-drawer__close')?.focus()
				})
			}

			closeButtons.forEach(function (button) {
				button.addEventListener('click', closeReadingDrawer)
			})

			document.addEventListener('keydown', function (event) {
				if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
					closeReadingDrawer()
				}
			})

			function closeReadingDrawer() {
				drawer.classList.remove('is-open')

				drawer.setAttribute('aria-hidden', 'true')

				document.body.classList.remove('product-reading-drawer-open')

				previousActiveElement?.focus()
			}
		}

		/* ======================================================================
	   AVAILABILITY
	   ====================================================================== */

		function getCurrentExternalId() {
			const variation = data.variations.find(function (item) {
				return Number(item.id) === Number(state.selectedVariationId)
			})

			return String(
				variation?.sku || data.product.guid || data.product.sku || ''
			)
		}

		function loadCurrentAvailability() {
			const externalId = getCurrentExternalId()

			if (!externalId) {
				renderAvailabilityUnavailable()

				return
			}

			loadAvailability(externalId)
		}

		async function loadAvailability(externalId) {
			const root = page.querySelector('[data-product-availability]')

			if (!root) {
				return
			}

			const summary = root.querySelector('[data-availability-summary]')

			const loader = root.querySelector('[data-availability-loader]')

			const drawerSummary = document.querySelector(
				'[data-availability-drawer-summary]'
			)

			const list = document.querySelector('[data-availability-list]')

			const empty = document.querySelector('[data-availability-empty]')

			if (!summary || !loader || !drawerSummary || !list || !empty) {
				console.error('Не найдены элементы интерфейса наличия')

				return
			}

			if (state.availabilityCache.has(externalId)) {
				renderAvailability(state.availabilityCache.get(externalId))

				return
			}

			state.availabilityController?.abort()

			state.availabilityController = new AbortController()

			const loadingText =
				data.language === 'ro'
					? 'Verificăm disponibilitatea...'
					: 'Проверяем наличие...'

			summary.textContent = loadingText

			drawerSummary.textContent = loadingText

			loader.hidden = false

			empty.hidden = true

			list.innerHTML = ''

			try {
				const body = new URLSearchParams({
					external_id: externalId
				})

				const response = await fetch(root.dataset.url, {
					method: 'POST',

					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
					},

					body: body,

					signal: state.availabilityController.signal
				})

				if (!response.ok) {
					throw new Error('Availability request failed: ' + response.status)
				}

				const result = await response.json()

				state.availabilityCache.set(externalId, result)

				renderAvailability(result)
			} catch (error) {
				if (error.name === 'AbortError') {
					return
				}

				const errorText =
					data.language === 'ro'
						? 'Disponibilitatea nu a putut fi încărcată'
						: 'Не удалось загрузить наличие'

				summary.textContent = errorText

				drawerSummary.textContent = errorText

				console.error('Ошибка загрузки наличия', error)
			} finally {
				loader.hidden = true
			}
		}

		function renderAvailability(result) {
			const root = page.querySelector('[data-product-availability]')

			if (!root) {
				return
			}

			const summary = root.querySelector('[data-availability-summary]')

			const drawerSummary = document.querySelector(
				'[data-availability-drawer-summary]'
			)

			const list = document.querySelector('[data-availability-list]')

			const empty = document.querySelector('[data-availability-empty]')

			if (!summary || !drawerSummary || !list || !empty) {
				return
			}

			const stores = Array.isArray(result.stores) ? result.stores : []

			list.innerHTML = ''

			empty.hidden = stores.length > 0

			const summaryText = stores.length
				? data.language === 'ro'
					? `Disponibil în ${stores.length} magazine`
					: `Доступно в ${stores.length} магазинах`
				: data.language === 'ro'
					? 'Indisponibil în magazine'
					: 'Нет в наличии в магазинах'

			summary.textContent = summaryText

			drawerSummary.textContent = summaryText

			if (!stores.length) {
				return
			}

			stores.forEach(function (store) {
				const item = document.createElement('article')

				item.className = 'product-availability__store'

				const statusText =
					store.status === 'low'
						? data.language === 'ro'
							? 'Stoc limitat'
							: 'Осталось мало'
						: data.language === 'ro'
							? 'În stoc'
							: 'В наличии'

				item.innerHTML = `
					<div class="product-availability__store-main">
						<h4 class="product-availability__store-title">
							${escapeHtml(store.title)}
						</h4>

						${
							store.address
								? `
									<p class="product-availability__store-address">
										${escapeHtml(store.address)}
									</p>
								`
								: ''
						}

						${
							store.time
								? `
									<p class="product-availability__store-time">
										${escapeHtml(store.time)}
									</p>
								`
								: ''
						}

						${
							store.phone
								? `
									<p class="product-availability__store-phone">
										<a href="tel:${escapeHtml(store.phone)}">
											${escapeHtml(store.phone)}
										</a>
									</p>
								`
								: ''
						}
					</div>

					<span
						class="
							product-availability__status
							product-availability__status--${store.status}
						"
					>
						${statusText}
					</span>
				`

				list.appendChild(item)
			})
		}

		function renderAvailabilityUnavailable() {
			const root = page.querySelector('[data-product-availability]')

			const summary = root?.querySelector('[data-availability-summary]')

			const drawerSummary = document.querySelector(
				'[data-availability-drawer-summary]'
			)

			const list = document.querySelector('[data-availability-list]')

			const empty = document.querySelector('[data-availability-empty]')

			const text =
				data.language === 'ro'
					? 'Disponibilitatea nu este specificată'
					: 'Данные о наличии пока отсутствуют'

			if (summary) {
				summary.textContent = text
			}

			if (drawerSummary) {
				drawerSummary.textContent = text
			}

			if (list) {
				list.innerHTML = ''
			}

			if (empty) {
				empty.hidden = false
				empty.textContent = text
			}
		}

		/* ======================================================================
	   AVAILABILITY DRAWER
	   ====================================================================== */

		/* ======================================================================
	   CART
	   ====================================================================== */

		function initCartActions() {
			page
				.querySelector('[data-product-add]')
				?.addEventListener('click', function () {
					addCurrentProduct(false)
				})

			page
				.querySelector('[data-product-add-top]')
				?.addEventListener('click', function () {
					addCurrentProduct(false)
				})
		}

		function addCurrentProduct(redirectToCheckout, checkoutUrl) {
			if (state.isSubmitting) {
				return
			}

			state.isSubmitting = true

			setButtonsLoading(true)

			$.ajax({
				url: '/cart_add',

				type: 'POST',

				dataType: 'json',

				data: {
					product_id: data.product.id,

					variable: state.selectedVariationId,

					quantity: 1
				},

				success: function (response) {
					if (!response || response.status !== 'ok') {
						console.error('Товар не был добавлен', response)

						showCartResponseError(response)

						return
					}

					/*
					|--------------------------------------------------------------------------
					| GA4 — add_to_cart
					|--------------------------------------------------------------------------
					|
					| Отправляем только после подтверждения сервера.
					| quantity берём из response.added_quantity,
					| потому что backend может ограничить количество по остатку.
					|
					*/

					if (
						window.VNAnalytics &&
						typeof window.VNAnalytics.getCurrentProductItem === 'function' &&
						typeof window.VNAnalytics.push === 'function'
					) {
						const analyticsItem = window.VNAnalytics.getCurrentProductItem()

						if (analyticsItem) {
							const addedQuantity = Math.max(
								1,
								Number(response.added_quantity || 1)
							)

							analyticsItem.quantity = addedQuantity

							window.VNAnalytics.push('add_to_cart', {
								currency: 'MDL',

								value: Number(analyticsItem.price) * addedQuantity,

								items: [analyticsItem]
							})
						}
					}

					/*
					|--------------------------------------------------------------------------
					| Header cart count
					|--------------------------------------------------------------------------
					*/

					$('.actions-main-header__counts')
						.html(response.total_items)
						.toggleClass('d_none', Number(response.total_items) <= 0)

					if (
						window.VNB2CProductCart &&
						typeof window.VNB2CProductCart.onCartAdd === 'function'
					) {
						window.VNB2CProductCart.onCartAdd({
							productId: data.product.id,
							variantId: state.selectedVariationId,
							rowId: response.row_id,
							quantity: response.quantity || 1,
							maxQuantity: response.max_quantity
						})
					}

					/*
					|--------------------------------------------------------------------------
					| Buy now
					|--------------------------------------------------------------------------
					*/

					if (redirectToCheckout && checkoutUrl) {
						window.location.href = checkoutUrl

						return
					}

					/*
					|--------------------------------------------------------------------------
					| Cart Drawer
					|--------------------------------------------------------------------------
					*/

					if (
						window.VNCartDrawer &&
						typeof window.VNCartDrawer.open === 'function'
					) {
						window.VNCartDrawer.open({
							load: true,
							addedRowId: response.row_id || null
						})

						return
					}

					console.warn('VNCartDrawer не инициализирован')
				},

				error: function (xhr) {
					console.error('Ошибка добавления товара', xhr.responseText || xhr)

					const response = xhr.responseJSON

					showCartResponseError(response)
				},

				complete: function () {
					state.isSubmitting = false

					setButtonsLoading(false)
				}
			})
		}

		function showCartResponseError(response) {
			if (window.VNNotify && typeof window.VNNotify.toast === 'function') {
				window.VNNotify.toast({
					type: 'warning',

					title:
						data.language === 'ro'
							? 'Produsul nu a fost adăugat'
							: 'Товар не добавлен',

					message:
						response?.message ||
						(data.language === 'ro'
							? 'Încearcă din nou.'
							: 'Попробуйте ещё раз.'),

					duration: 4500
				})
			}
		}

		function setButtonsLoading(isLoading) {
			page
				.querySelectorAll(
					'[data-product-add], [data-product-add-top], ' +
						'[data-product-buy-now]'
				)
				.forEach(function (button) {
					button.disabled = isLoading

					button.classList.toggle('is-loading', isLoading)
				})

			const stickyButton = document.querySelector('[data-product-sticky-add]')

			if (stickyButton) {
				stickyButton.disabled = isLoading

				stickyButton.classList.toggle('is-loading', isLoading)
			}
		}

		/* ======================================================================
	   MOBILE STICKY CART
	   ====================================================================== */

		function initStickyCart() {
			const stickyBar = document.querySelector('[data-product-sticky-bar]')

			const stickyButton = document.querySelector('[data-product-sticky-add]')

			const stickyPrice = document.querySelector('[data-product-sticky-price]')

			const originalButton =
				page.querySelector('[data-product-add-top]') ||
				page.querySelector('[data-product-add]')

			if (!stickyBar || !stickyButton || !originalButton) {
				console.warn('Product sticky cart: элементы не найдены', {
					stickyBar: Boolean(stickyBar),

					stickyButton: Boolean(stickyButton),

					originalButton: Boolean(originalButton)
				})

				return
			}

			const mobileMedia = window.matchMedia('(max-width: 900px)')

			let ticking = false

			let currentlyVisible = false

			function getCurrentPrice() {
				const currentPrice = page.querySelector('[data-price-current]')

				return currentPrice?.textContent?.trim() || ''
			}

			function syncStickyContent() {
				if (stickyPrice) {
					stickyPrice.textContent = getCurrentPrice()
				}

				stickyButton.disabled = originalButton.disabled || state.isSubmitting

				stickyButton.classList.toggle('is-loading', state.isSubmitting)
			}

			function setVisible(shouldShow) {
				if (currentlyVisible === shouldShow) {
					return
				}

				currentlyVisible = shouldShow

				stickyBar.classList.toggle('is-visible', shouldShow)

				stickyBar.setAttribute('aria-hidden', shouldShow ? 'false' : 'true')
			}

			function updateVisibility() {
				ticking = false

				if (!mobileMedia.matches) {
					setVisible(false)

					return
				}

				const rect = originalButton.getBoundingClientRect()

				/*
				 * Пока пользователь ещё НЕ дошёл
				 * до основной кнопки, она находится
				 * ниже viewport:
				 *
				 * rect.top > window.innerHeight
				 *
				 * Sticky не показываем.
				 *
				 * После прокрутки кнопка проходит
				 * верхнюю границу:
				 *
				 * rect.bottom < 0
				 *
				 * Тогда sticky появляется.
				 */
				const passedAbove = rect.bottom <= 0

				if (passedAbove) {
					syncStickyContent()
				}

				setVisible(passedAbove)
			}

			function requestUpdate() {
				if (ticking) {
					return
				}

				ticking = true

				window.requestAnimationFrame(updateVisibility)
			}

			stickyButton.addEventListener('click', function () {
				if (stickyButton.disabled || state.isSubmitting) {
					return
				}

				/*
				 * Используем ТОТ ЖЕ cart flow.
				 *
				 * Второго AJAX-обработчика
				 * здесь нет.
				 */
				addCurrentProduct(false)
			})

			const mutationObserver = new MutationObserver(function () {
				syncStickyContent()
			})

			mutationObserver.observe(originalButton, {
				attributes: true,

				attributeFilter: ['class', 'disabled']
			})

			document.addEventListener('product:variation-changed', function () {
				syncStickyContent()

				requestUpdate()
			})

			window.addEventListener('scroll', requestUpdate, {
				passive: true
			})

			window.addEventListener('resize', requestUpdate, {
				passive: true
			})

			if (mobileMedia.addEventListener) {
				mobileMedia.addEventListener('change', function () {
					requestUpdate()
				})
			}

			syncStickyContent()

			updateVisibility()
		}

		/* ======================================================================
	   HELPERS
	   ====================================================================== */

		function escapeHtml(value) {
			const element = document.createElement('div')

			element.textContent = String(value || '')

			return element.innerHTML
		}

		function clamp(value, min, max) {
			return Math.min(Math.max(value, min), max)
		}

		function debounce(callback, delay) {
			let timeoutId

			return function () {
				const args = arguments
				const context = this

				window.clearTimeout(timeoutId)

				timeoutId = window.setTimeout(function () {
					callback.apply(context, args)
				}, delay)
			}
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Safe initialization
	|--------------------------------------------------------------------------
	*/

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initProductPage, {
			once: true
		})
	} else {
		initProductPage()
	}
})()
