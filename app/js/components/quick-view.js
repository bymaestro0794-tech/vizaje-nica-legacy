;(function () {
	'use strict'

	const drawer = document.querySelector('[data-product-quick-view]')

	if (!drawer) {
		return
	}

	const body = drawer.querySelector('[data-quick-view-body]')

	const loader = drawer.querySelector('[data-quick-view-loader]')

	const panel = drawer.querySelector('.product-quick-view__panel')
	const sheetHandle = drawer.querySelector('.fast-add-sheet-handle')

	let controller = null
	let previousActiveElement = null
	let currentProductId = null
	let currentGiftMode = null
	let giftPromotionInterval = null
	let sheetDrag = null
	let skipHandleClick = false

	sheetHandle.addEventListener('pointerdown', event => {
		if (!event.isPrimary || event.button !== 0) return
		skipHandleClick = false
		sheetDrag = { id: event.pointerId, start: event.clientY, offset: 0 }
		sheetHandle.setPointerCapture(event.pointerId)
		panel.classList.add('is-sheet-dragging')
	})
	sheetHandle.addEventListener('pointermove', event => {
		if (sheetDrag?.id !== event.pointerId) return
		sheetDrag.offset = Math.max(0, event.clientY - sheetDrag.start)
		panel.style.setProperty('--fast-add-drag', sheetDrag.offset + 'px')
	})
	function finishSheetDrag(event) {
		if (sheetDrag?.id !== event.pointerId) return
		const dismiss = event.type === 'pointerup' && sheetDrag.offset >= 60
		skipHandleClick = sheetDrag.offset > 5
		sheetDrag = null
		panel.classList.remove('is-sheet-dragging')
		panel.style.removeProperty('--fast-add-drag')
		if (dismiss) close()
	}
	for (const type of ['pointerup', 'pointercancel', 'lostpointercapture']) {
		sheetHandle.addEventListener(type, finishSheetDrag)
	}

	/* ======================================================================
	   GLOBAL EVENTS
	   ====================================================================== */

	document.addEventListener('click', function (event) {
		const trigger = event.target.closest('[data-product-quick-view-open]')

		if (trigger) {
			event.preventDefault()

			const productId = Number(trigger.dataset.productId)

			if (productId > 0) {
				open(productId, trigger, null)
			}

			return
		}

		const closeButton = event.target.closest('[data-quick-view-close]')

		if (closeButton && drawer.contains(closeButton)) {
			event.preventDefault()
			if (closeButton === sheetHandle && event.detail !== 0 && skipHandleClick) return

			close()
		}
	})

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && !event.defaultPrevented && drawer.classList.contains('is-open')) {
			close()
		}
	})

	/* ======================================================================
	   OPEN
	   ====================================================================== */

	async function open(productId, trigger, giftMode) {
		if (!body) {
			return
		}

		previousActiveElement = trigger || document.activeElement

		currentProductId = productId
		if (giftPromotionInterval) {
			window.clearInterval(giftPromotionInterval)
			giftPromotionInterval = null
		}
		currentGiftMode = giftMode && Number(giftMode.promotionId) > 0
			? {
				promotionId: Number(giftMode.promotionId),
				title: giftMode.title || '',
				progressMode: giftMode.progressMode || 'time',
				dateTo: giftMode.dateTo || '',
				remainingStock: Number(giftMode.remainingStock) || 0
			}
			: null

		/*
		|--------------------------------------------------------------------------
		| Abort previous request
		|--------------------------------------------------------------------------
		*/

		if (controller) {
			controller.abort()
		}

		controller = new AbortController()
		const request = controller

		/*
		|--------------------------------------------------------------------------
		| Drawer state
		|--------------------------------------------------------------------------
		*/

		drawer.classList.toggle('is-card-quick-view', Boolean(trigger))
		drawer.classList.add('is-open', 'is-loading-product')

		drawer.setAttribute('aria-hidden', 'false')

		document.body.classList.add('product-quick-view-open')

		body.innerHTML = ''

		if (loader) {
			loader.hidden = false
		}

		/*
		|--------------------------------------------------------------------------
		| Request
		|--------------------------------------------------------------------------
		*/

		try {
			const lang = getCurrentLanguage()

			const requestBody = new URLSearchParams({
				product_id: String(productId),

				lang: lang
			})

			const response = await fetch('/product/quick-view', {
				method: 'POST',

				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},

				body: requestBody,

				signal: request.signal
			})

			const result = await response.json()

			if (!response.ok || !result || result.status !== 'ok') {
				throw new Error(result?.code || 'QUICK_VIEW_FAILED')
			}

			/*
			| Пользователь успел открыть
			| уже другой продукт.
			*/
			if (controller !== request || currentProductId !== productId) {
				return
			}

			body.innerHTML = result.html
			const product = body.querySelector('[data-quick-view-product]')
			if (product && trigger && Number(product.dataset.fastAddVariants) > 0) {
				product.classList.add('is-fast-add')
			}
			initProduct(product)
		} catch (error) {
			if (error.name === 'AbortError' || controller !== request) {
				return
			}

			console.error('Quick View:', error)

			body.innerHTML =
				'<div class="product-quick-view__error">' +
				(getCurrentLanguage() === 'ro'
					? 'Produsul nu a putut fi încărcat.'
					: 'Не удалось загрузить товар.') +
				'</div>'
		} finally {
			if (controller === request) {
				drawer.classList.remove('is-loading-product')
			}
		}
	}

	/* ======================================================================
	   CLOSE
	   ====================================================================== */

	function close() {
		if (!drawer.classList.contains('is-open')) {
			return
		}

		if (controller) {
			controller.abort()

			controller = null
		}

		currentProductId = null
		currentGiftMode = null
		if (giftPromotionInterval) {
			window.clearInterval(giftPromotionInterval)
			giftPromotionInterval = null
		}

		drawer.classList.remove('is-open', 'is-loading-product')

		drawer.setAttribute('aria-hidden', 'true')

		document.body.classList.remove('product-quick-view-open')

		window.setTimeout(function () {
			if (!drawer.classList.contains('is-open')) {
				body.innerHTML = ''
			}
		}, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 750)

		previousActiveElement?.focus?.()
	}

	/* ======================================================================
	   PRODUCT
	   ====================================================================== */

	function initProduct(root) {
		if (!root) {
			return
		}

		const dataElement = root.querySelector('[data-quick-view-data]')

		if (!dataElement) {
			return
		}

		let data

		try {
			data = JSON.parse(dataElement.textContent)
		} catch (error) {
			console.error('Quick View data:', error)

			return
		}

		const state = {
			selectedVariationId: Number(data.initial.variationId) || 0,

			images: Array.isArray(data.initial.images) ? data.initial.images : [],

			imageIndex: 0,

			isSubmitting: false
		}

		initGallery()
		const setColorSearchOpen = initColorSelect()
		initVariations()
		initGiftPromotionProgress()
		initAddToCart()

		/* ==================================================================
		   GALLERY
		   ================================================================== */

		function initGallery() {
			const stage = root.querySelector('[data-quick-view-stage]')

			root
				.querySelector('[data-quick-view-prev]')
				?.addEventListener('click', function () {
					showImage(state.imageIndex - 1)
				})

			root
				.querySelector('[data-quick-view-next]')
				?.addEventListener('click', function () {
					showImage(state.imageIndex + 1)
				})

			root.addEventListener('click', function (event) {
				const thumb = event.target.closest('[data-quick-view-thumb]')

				if (!thumb) {
					return
				}

				showImage(Number(thumb.dataset.imageIndex))
			})

			if (stage) {
				initSwipe(stage)
			}

			renderGallery()
		}

		function initSwipe(stage) {
			let startX = null
			let startY = null

			stage.addEventListener('pointerdown', function (event) {
				startX = event.clientX

				startY = event.clientY
			})

			stage.addEventListener('pointerup', function (event) {
				if (startX === null || startY === null) {
					return
				}

				const distanceX = event.clientX - startX

				const distanceY = event.clientY - startY

				if (
					Math.abs(distanceX) >= 45 &&
					Math.abs(distanceX) > Math.abs(distanceY)
				) {
					showImage(distanceX < 0 ? state.imageIndex + 1 : state.imageIndex - 1)
				}

				startX = null
				startY = null
			})

			stage.addEventListener('pointercancel', function () {
				startX = null
				startY = null
			})
		}

		function showImage(index) {
			if (!state.images.length) {
				return
			}

			if (index < 0) {
				index = state.images.length - 1
			}

			if (index >= state.images.length) {
				index = 0
			}

			state.imageIndex = index

			updateGallery()
		}

		function renderGallery() {
			const thumbs = root.querySelector('[data-quick-view-thumbs]')

			if (!thumbs) {
				return
			}

			thumbs.innerHTML = ''

			state.images.forEach(function (image, index) {
				const button = document.createElement('button')

				button.type = 'button'

				button.className = 'quick-view-gallery__thumb'

				if (index === state.imageIndex) {
					button.classList.add('is-active')
				}

				button.dataset.quickViewThumb = ''

				button.dataset.imageIndex = String(index)

				const img = document.createElement('img')

				img.src = image.src

				img.alt = ''

				img.loading = 'lazy'

				img.decoding = 'async'

				button.appendChild(img)

				thumbs.appendChild(button)
			})

			updateGallery()
		}

		function updateGallery() {
			const image = root.querySelector('[data-quick-view-image]')

			const current = root.querySelector('[data-quick-view-current]')

			const total = root.querySelector('[data-quick-view-total]')

			const prev = root.querySelector('[data-quick-view-prev]')

			const next = root.querySelector('[data-quick-view-next]')

			const selected = state.images[state.imageIndex]

			if (!image || !selected) {
				return
			}

			image.classList.add('is-changing')

			window.setTimeout(function () {
				image.src = selected.src

				image.alt = selected.alt || data.product.title

				image.classList.remove('is-changing')
			}, 100)

			root
				.querySelectorAll('[data-quick-view-thumb]')
				.forEach(function (thumb, index) {
					thumb.classList.toggle('is-active', index === state.imageIndex)
				})

			if (current) {
				current.textContent = String(state.imageIndex + 1)
			}

			if (total) {
				total.textContent = String(state.images.length)
			}

			const multiple = state.images.length > 1

			if (prev) {
				prev.disabled = !multiple
			}

			if (next) {
				next.disabled = !multiple
			}
		}

		function initColorSelect() {
			const select = root.querySelector('[data-quick-view-color-select]')

			if (!select) {
				return
			}

			const trigger = select.querySelector('[data-quick-view-color-trigger]')

			const dropdown = select.querySelector('[data-quick-view-color-dropdown]')

			if (!trigger || !dropdown) {
				return
			}

			const isFastAdd = root.classList.contains('is-fast-add')
			const search = dropdown.querySelector('[data-color-select-search]')
			const back = dropdown.querySelector('[data-color-select-close]')
			const options = [...dropdown.querySelectorAll('[data-quick-view-variation]')]
			let shadeTransition
			const swatches = options.map(option => ({
				option,
				background: getVariationSwatch(data.variations.find(item => Number(item.id) === Number(option.dataset.variationId)))
			}))
			if (isFastAdd && swatches.length <= 6 && swatches.every(item => item.background)) {
				select.classList.add('has-fast-add-swatches')
				const list = document.createElement('div')
				list.className = 'fast-add-swatches'
				swatches.forEach(({ option, background }) => {
					const button = document.createElement('button')
					button.type = 'button'
					button.className = 'fast-add-swatch'
					button.classList.toggle('is-selected', option.classList.contains('is-selected'))
					button.dataset.quickViewVariation = ''
					button.dataset.variationId = option.dataset.variationId
					button.disabled = option.disabled
					button.title = option.querySelector('.quick-view-color-select__option-label').textContent.trim()
					button.setAttribute('aria-label', button.title)
					button.style.setProperty('--fast-add-swatch', background)
					list.appendChild(button)
				})
				const label = document.createElement('span')
				label.className = 'fast-add-shade-value'
				label.dataset.fastAddShadeValue = ''
				label.textContent = select.querySelector('[data-quick-view-color-value]').textContent.trim()
				select.prepend(label, list)
			}

			trigger.addEventListener('click', function () {
				const isOpen = trigger.getAttribute('aria-expanded') === 'true'

				setOpen(!isOpen)
			})

			drawer.addEventListener('pointerdown', function (event) {
				if (!select.contains(event.target)) {
					setOpen(false)
				}
			}, { signal: controller.signal })

			search.addEventListener('input', () => {
				const query = search.value.trim().toLocaleLowerCase()
				options.forEach(option => {
					option.hidden = !option.textContent.toLocaleLowerCase().includes(query)
				})
			})
			back.addEventListener('click', () => setOpen(false, true))
			root.addEventListener('keydown', event => {
				if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true' && isFastAdd) {
					event.preventDefault()
					setOpen(false, true)
				}
			})

			function setOpen(isOpen, restoreFocus = false) {
				if ((trigger.getAttribute('aria-expanded') === 'true') === isOpen) return
				trigger.setAttribute('aria-expanded', String(isOpen))

				if (isOpen) dropdown.hidden = false
				const canAnimate = isFastAdd && dropdown.animate
					&& !window.matchMedia('(prefers-reduced-motion: reduce)').matches
				const current = shadeTransition ? getComputedStyle(dropdown) : null
				const from = current ? { transform: current.transform, opacity: current.opacity } : null
				shadeTransition?.cancel()
				shadeTransition = null
				const clearSearch = () => {
					search.value = ''
					options.forEach(option => { option.hidden = false })
				}
				if (canAnimate) {
					dropdown.inert = !isOpen
					const offscreen = { transform: 'translateX(100%)', opacity: 0 }
					const onscreen = { transform: 'translateX(0)', opacity: 1 }
					const animation = dropdown.animate([
						from || (isOpen ? offscreen : onscreen),
						isOpen ? onscreen : offscreen
					], { duration: 460, easing: 'cubic-bezier(.45, 0, .2, 1)', fill: 'both' })
					shadeTransition = animation
					animation.finished.then(() => {
						if (shadeTransition !== animation) return
						dropdown.hidden = !isOpen
						if (!isOpen) clearSearch()
						shadeTransition = null
						animation.cancel()
					}, () => {})
				} else {
					dropdown.hidden = !isOpen
					dropdown.inert = false
					if (!isOpen) clearSearch()
				}
				if (isOpen && isFastAdd) search.focus({ preventScroll: true })
				if (!isOpen && restoreFocus) trigger.focus({ preventScroll: true })
			}
			return setOpen
		}

		/* ==================================================================
		   VARIATIONS
		   ================================================================== */

		function initVariations() {
			root.addEventListener('click', function (event) {
				const option = event.target.closest('[data-quick-view-variation]')

				if (!option || option.disabled) {
					return
				}

				selectVariation(Number(option.dataset.variationId))
				if (option.closest('[data-quick-view-color-dropdown]')) setColorSearchOpen?.(false, true)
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

			state.images =
				Array.isArray(variation.images) && variation.images.length
					? variation.images
					: data.product.images

			root.dataset.selectedVariation = String(variationId)

			updateVariationControls(variation)

			updateProductInfo(variation)

			renderGallery()
		}

		function updateVariationControls(variation) {
			root
				.querySelectorAll('[data-quick-view-variation]')
				.forEach(function (button) {
					button.classList.toggle(
						'is-selected',
						Number(button.dataset.variationId) === Number(variation.id)
					)
				})

			/*
			|--------------------------------------------------------------------------
			| Custom select value
			|--------------------------------------------------------------------------
			*/

			const value = root.querySelector('[data-quick-view-color-value]')

			if (value) {
				value.textContent = formatVariationLabel(variation)
			}
			const inlineValue = root.querySelector('[data-fast-add-shade-value]')
			if (inlineValue) inlineValue.textContent = formatVariationLabel(variation)

			/*
			|--------------------------------------------------------------------------
			| Swatch
			|--------------------------------------------------------------------------
			*/

			const swatch = root.querySelector('[data-quick-view-color-swatch]')

			if (swatch) {
				const background = getVariationSwatch(variation)

				if (background) {
					swatch.hidden = false

					swatch.style.setProperty('--quick-view-swatch', background)
				} else {
					swatch.hidden = true

					swatch.style.removeProperty('--quick-view-swatch')
				}
			}

			/*
			|--------------------------------------------------------------------------
			| Close dropdown
			|--------------------------------------------------------------------------
			*/

		}
		function getVariationSwatch(variation) {
			if (!variation || !Array.isArray(variation.colors)) {
				return null
			}

			const colors = variation.colors
				.map(function (color) {
					return String(color || '')
						.trim()
						.toUpperCase()
				})
				.filter(function (color) {
					return /^#[0-9A-F]{6}$/.test(color)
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
		function updateProductInfo(variation) {
			const currentPrice = root.querySelector('[data-quick-view-price-current]')

			const oldPrice = root.querySelector('[data-quick-view-price-old]')

			const sku = root.querySelector('[data-quick-view-sku]')

			const bonus = root.querySelector('[data-quick-view-bonus]')

			const basePrice = data.isB2B ? variation.wholesalePrice : variation.price

			const discountPrice = data.isB2B ? null : variation.discountPrice
			const price = Math.ceil(Number(basePrice) || 0)
			const hasProductDiscount = Number(discountPrice) > 0 && Math.ceil(Number(discountPrice)) < price
			const showMatryoshka = Boolean(data.matryoshka && variation.available && price > 0 && !hasProductDiscount)
			const minCondition = root.querySelector('[data-matryoshka-min-condition]')
			if (minCondition) minCondition.hidden = !showMatryoshka
			const offer = root.querySelector('[data-matryoshka-preview]')
			if (offer && data.matryoshka) {
				offer.hidden = !showMatryoshka
				const current = offer.querySelector('[data-matryoshka-price]')
				const old = offer.querySelector('[data-matryoshka-old]')
				if (current) current.textContent = formatPrice(price - Math.ceil(price * data.matryoshka.percent / 100))
				if (old) old.textContent = formatPrice(price)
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

			if (sku) {
				sku.textContent = variation.sku || ''
			}
			root.querySelector('[data-fast-add-sku]').textContent = variation.sku || ''
			root.querySelector('[data-fast-add-barcode]').textContent = variation.barcode || ''
			root.querySelector('[data-fast-add-barcode-row]').hidden = !variation.barcode
			root.querySelector('[data-fast-add-option]').textContent = variation.color || variation.volume || ''
			root.querySelector('[data-fast-add-option-row]').hidden = !(variation.color || variation.volume)

			updateBonus(bonus, basePrice, discountPrice)
		}

		function updateBonus(element, basePrice, discountPrice) {
			if (!element || data.isB2B) {
				return
			}

			if (discountPrice) {
				element.textContent =
					data.language === 'ro'
						? 'Pentru produsele cu reducere nu se acordă bonusuri'
						: 'На товары со скидкой бонусы не начисляются'

				return
			}

			const percent = Number(data.bonusPercent) || 0

			if (percent <= 0) {
				return
			}

			const amount = Number(basePrice) * (percent / 100)

			element.textContent =
				'+' +
				formatNumber(amount, 1) +
				' ' +
				(data.language === 'ro' ? 'bonusuri' : 'бонусов')
		}

		function initGiftPromotionProgress() {
			const element = root.querySelector('[data-quick-view-gift-promotion]')
			const value = root.querySelector('[data-quick-view-gift-promotion-value]')

			if (!element || !value || !currentGiftMode) {
				return
			}

			const mode = ['time', 'stock', 'none'].includes(currentGiftMode.progressMode)
				? currentGiftMode.progressMode
				: 'time'

			if (mode === 'none') {
				return
			}

			if (mode === 'stock') {
				if (currentGiftMode.remainingStock <= 0) {
					return
				}

				value.textContent = getCurrentLanguage() === 'ro'
					? 'Au rămas: ' + currentGiftMode.remainingStock + ' buc.'
					: 'Осталось: ' + currentGiftMode.remainingStock + ' шт.'
				element.hidden = false
				return
			}

			if (!currentGiftMode.dateTo) {
				return
			}

			const deadline = Date.parse(currentGiftMode.dateTo + 'T23:59:59')
			if (Number.isNaN(deadline)) {
				return
			}

			const update = function () {
				const remaining = Math.max(0, deadline - Date.now())
				const totalSeconds = Math.floor(remaining / 1000)
				const days = Math.floor(totalSeconds / 86400)
				const hours = Math.floor((totalSeconds % 86400) / 3600)
				const minutes = Math.floor((totalSeconds % 3600) / 60)
				const seconds = totalSeconds % 60
				const pad = function (number) { return String(number).padStart(2, '0') }

				value.textContent = days > 0
					? days + ' д ' + pad(hours) + ':' + pad(minutes) + ':' + pad(seconds)
					: pad(hours) + ':' + pad(minutes) + ':' + pad(seconds)
				element.hidden = false

				if (remaining <= 0 && giftPromotionInterval) {
					window.clearInterval(giftPromotionInterval)
					giftPromotionInterval = null
				}
			}

			update()
			giftPromotionInterval = window.setInterval(update, 1000)
		}

		/* ==================================================================
		   CART
		   ================================================================== */

		function initAddToCart() {
			const button = root.querySelector('[data-quick-view-add]')

			if (currentGiftMode && button) {
				button.textContent = data.language === 'ro'
					? 'ALEGE CADOU'
					: 'ВЫБРАТЬ ПОДАРОК'
				button.setAttribute('data-gift-mode', 'true')
			}

			button?.addEventListener('click', addToCart)
		}

		function addToCart() {
			if (state.isSubmitting) {
				return
			}

			const button = root.querySelector('[data-quick-view-add]')

			if (!button || button.disabled) {
				return
			}

			state.isSubmitting = true

			button.disabled = true

			button.classList.add('is-loading')

			const requestData = {
				product_id: data.product.id,
				variable: state.selectedVariationId,
				quantity: 1,
				lang: data.language
			}

			if (currentGiftMode) {
				requestData.promotion_id = currentGiftMode.promotionId
			}

			$.ajax({
				url: currentGiftMode ? '/gift/promotion/add' : '/cart_add',

				type: 'POST',

				dataType: 'json',

				data: requestData,

				success: function (response) {
					if (!response || response.status !== 'ok') {
						showCartError(response)

						return
					}

					$('.actions-main-header__counts')
						.html(response.total_items)
						.toggleClass('d_none', Number(response.total_items) <= 0)

					if (
						!currentGiftMode &&
						window.VNB2CProductCart &&
						typeof window.VNB2CProductCart.onCartAdd === 'function'
					) {
						window.VNB2CProductCart.onCartAdd({
							productId: currentProductId,
							variantId: state.selectedVariationId,
							rowId: response.row_id,
							quantity: response.quantity || 1,
							maxQuantity: response.max_quantity
						})
					}

					close()

					if (window.VNGiftPromotions && response.gift_promotions) {
						window.VNGiftPromotions.handle(response.gift_promotions)
					}

					window.setTimeout(function () {
						if (
							window.VNCartDrawer &&
							typeof window.VNCartDrawer.open === 'function'
						) {
							window.VNCartDrawer.open({
								load: true,

								addedRowId: response.row_id || null
							})
						}
					}, 300)
				},

				error: function (xhr) {
					showCartError(xhr.responseJSON)
				},

				complete: function () {
					state.isSubmitting = false

					if (button) {
						button.disabled = false

						button.classList.remove('is-loading')
					}
				}
			})
		}

		function showCartError(response) {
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

		/* ==================================================================
		   HELPERS
		   ================================================================== */

		function formatVariationLabel(variation) {
			const main = variation.color || variation.title || ''

			const volume = variation.volume || ''

			if (main && volume) {
				if (main.toLowerCase().includes(volume.toLowerCase())) {
					return main
				}

				return main + ' · ' + volume
			}

			return main || volume || ''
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

		function formatNumber(value, digits) {
			return Number(value).toFixed(digits).replace(/\.0+$/, '')
		}
	}

	/* ======================================================================
	   HELPERS
	   ====================================================================== */

	function getCurrentLanguage() {
		const htmlLang = document.documentElement.lang?.toLowerCase()

		if (htmlLang && htmlLang.startsWith('ro')) {
			return 'ro'
		}

		const firstSegment = window.location.pathname.split('/').filter(Boolean)[0]

		return firstSegment === 'ro' ? 'ro' : 'ru'
	}

	/* ======================================================================
	   PUBLIC API
	   ====================================================================== */

	window.VNQuickView = {
		open: function (productId, options) {
			open(Number(productId), null, options || null)
		},

		close: close
	}
})()
