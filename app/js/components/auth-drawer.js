/**
 * Vizaje-Nica Auth Drawer
 *
 * Возможности:
 * - открытие и закрытие drawer;
 * - GSAP-анимация панели и экранов;
 * - AJAX-вход;
 * - AJAX-регистрация;
 * - подтверждение SMS-кода;
 * - восстановление пароля;
 * - вывод ошибок backend;
 * - loading-состояния кнопок;
 * - показ и скрытие пароля;
 * - перенос телефона в SMS-экран;
 * - управление шестью полями SMS-кода;
 * - Escape, overlay, focus restore;
 * - блокировка прокрутки страницы.
 */

;(function () {
	'use strict'

	const SELECTORS = {
		drawer: '[data-auth-drawer]',
		panel: '.auth-drawer__panel',
		overlay: '.auth-drawer__overlay',

		trigger: '[data-auth-trigger]',
		close: '[data-auth-close]',
		screen: '[data-auth-screen]',
		screenOpen: '[data-auth-open]',

		formLogin: '.login_form, [data-auth-sms-request]',
		formRegister: '.register_form',
		formCode: '.login_formcode, [data-auth-sms-verify]',
		formSmsProfile: '[data-auth-sms-profile]',
		formReset: '.reset_form',

		error: '.auth-drawer__message--error',
		success: '.auth-drawer__message--success',

		passwordToggle: '[data-password-toggle]',

		codeBlock: '[data-auth-code]',
		codeInput: '.auth-code__input',
		codeValue: '[data-auth-code-value]',
		codePhone: '[data-auth-code-phone]',
		codePhonePreview: '[data-auth-phone-preview]',
		codeTimer: '[data-auth-code-timer]',
		codeResend: '[data-auth-code-resend]',
		profileToken: '[data-auth-profile-token]',
		profilePhone: '[data-auth-profile-phone]',

		primaryButton: '.auth-drawer__primary-button',
		phoneInput: '[data-auth-phone-input]'
	}

	const SCREEN_NAMES = {
		login: 'login',
		smsLogin: 'sms-login',
		smsLoginProfile: 'sms-login-profile',
		register: 'register',
		forgot: 'forgot',
		forgotSent: 'forgot-sent',
		code: 'sms-code',
		registerSuccess: 'register-success'
	}

	const drawerDuration = (seconds) => window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : seconds

	const SCREEN_OUT_DURATION = 0.2
	const SCREEN_IN_DURATION = 0.36

	const SCREEN_ITEM_DURATION = 0.42
	const SCREEN_ITEM_STAGGER = 0.035

	const CODE_LENGTH = 6
	const CODE_RESEND_SECONDS = 45

	function initAuthDrawer() {
		const drawer = document.querySelector(SELECTORS.drawer)

		if (!drawer) {
			return
		}

		if (drawer.dataset.authInitialized === 'true') {
			return
		}

		drawer.dataset.authInitialized = 'true'

		const panel = drawer.querySelector(SELECTORS.panel)
		const closedPanelPosition = () => window.matchMedia('(min-width: 768px)').matches
			? { xPercent: 100, yPercent: 0 }
			: { xPercent: 0, yPercent: 100 }

		const overlay = drawer.querySelector(SELECTORS.overlay)

		const screens = Array.from(drawer.querySelectorAll(SELECTORS.screen))

		if (!panel || !screens.length) {
			console.warn('Auth drawer: required elements not found.')

			return
		}

		const gsapAvailable = typeof window.gsap !== 'undefined'

		const gsap = gsapAvailable ? window.gsap : null

		let activeScreen =
			drawer.querySelector(`${SELECTORS.screen}.is-active`) || screens[0]

		let lastTrigger = null
		let isDrawerAnimating = false
		let isScreenAnimating = false

		let authIntent = null
		let authIntentUrl = null
		let codeCountdownInterval = null
		let smsProfileToken = ''

		/* ==========================================================
		   Helpers
		   ========================================================== */

		const isOpen = () => {
			return drawer.classList.contains('is-open')
		}
		const clearAuthIntent = () => {
			authIntent = null
			authIntentUrl = null
			delete drawer.dataset.authCheckout
		}

		const completeAuthIntent = () => {
			if ((authIntent === 'checkout' || authIntent === 'return') && authIntentUrl) {
				const url = authIntentUrl

				clearAuthIntent()

				const target = new URL(url, window.location.href)
				if (target.origin !== window.location.origin) {
					window.location.reload()
					return true
				}

				window.location.href = target.href

				return true
			}

			return false
		}

		const getScreen = screenName => {
			if (!screenName) {
				return null
			}

			return drawer.querySelector(`[data-auth-screen="${screenName}"]`) || null
		}

		const getScreenItems = screen => {
			if (!screen) {
				return []
			}

			return Array.from(
				screen.querySelectorAll(`
					.auth-drawer__back,
					.auth-drawer__status-icon,
					.auth-drawer__header,
					.auth-drawer__message,
					.auth-drawer__field,
					.auth-drawer__form-meta,
					.auth-drawer__checks,
					.auth-code,
					.auth-drawer__primary-button,
					.auth-drawer__secondary-button,
					.auth-drawer__text-link,
					.auth-drawer__switch,
					.auth-drawer__status-link
				`)
			)
		}

		const setScreenAccessibility = (screen, isActive) => {
			if (!screen) {
				return
			}

			screen.setAttribute('aria-hidden', String(!isActive))

			const focusableElements = screen.querySelectorAll(
				['a[href]', 'button', 'input', 'select', 'textarea', '[tabindex]'].join(
					','
				)
			)

			focusableElements.forEach(element => {
				if (!(element instanceof HTMLElement)) {
					return
				}

				if (isActive) {
					if (element.dataset.authPreviousTabindex !== undefined) {
						const previousValue = element.dataset.authPreviousTabindex

						if (previousValue === '') {
							element.removeAttribute('tabindex')
						} else {
							element.setAttribute('tabindex', previousValue)
						}

						delete element.dataset.authPreviousTabindex
					}

					return
				}

				if (element.dataset.authPreviousTabindex === undefined) {
					element.dataset.authPreviousTabindex =
						element.getAttribute('tabindex') || ''
				}

				element.setAttribute('tabindex', '-1')
			})
		}

		const syncScreens = active => {
			screens.forEach(screen => {
				const isActive = screen === active

				screen.classList.toggle('is-active', isActive)

				setScreenAccessibility(screen, isActive)
			})
		}

		const focusFirstElement = screen => {
			if (!screen) {
				return
			}

			const element = screen.querySelector(
				[
					'input:not([type="hidden"]):not([disabled])',
					'button:not([disabled])',
					'a[href]'
				].join(',')
			)

			if (element instanceof HTMLElement) {
				window.setTimeout(() => {
					element.focus({
						preventScroll: true
					})
				}, 80)
			}
		}

		const saveFocus = trigger => {
			if (trigger instanceof HTMLElement) {
				lastTrigger = trigger
				return
			}

			if (document.activeElement instanceof HTMLElement) {
				lastTrigger = document.activeElement
			}
		}

		const restoreFocus = () => {
			if (
				lastTrigger instanceof HTMLElement &&
				document.contains(lastTrigger)
			) {
				lastTrigger.focus({
					preventScroll: true
				})
			}

			lastTrigger = null
		}

		const clearMessages = container => {
			if (!container) {
				return
			}

			container
				.querySelectorAll(`${SELECTORS.error}, ${SELECTORS.success}`)
				.forEach(message => {
					message.textContent = ''
					message.classList.remove('is-visible')
				})
		}

		const showMessage = (form, type, text) => {
			if (!form || !text) {
				return
			}

			const selector = type === 'success' ? SELECTORS.success : SELECTORS.error

			const message = form.querySelector(selector)

			if (!message) {
				return
			}

			message.textContent = String(text)
			message.classList.add('is-visible')

			if (gsapAvailable) {
				gsap.killTweensOf(message)

				gsap.fromTo(
					message,
					{
						opacity: 0,
						y: -5
					},
					{
						opacity: 1,
						y: 0,
						duration: 0.28,
						ease: 'power2.out',
						clearProps: 'transform,opacity'
					}
				)
			}
		}

		const normalizePhone = value => {
			return String(value || '')
				.replace(/\D/g, '')
				.slice(-8)
		}

		const formatPhone = value => {
			const digits = normalizePhone(value)

			if (digits.length !== 8) {
				return digits ? `+373 ${digits}` : '+373'
			}

			return [
				'+373',
				digits.slice(0, 2),
				digits.slice(2, 5),
				digits.slice(5, 8)
			].join(' ')
		}

		const formatLocalPhoneInput = value => {
			const digits = String(value || '')
				.replace(/\D/g, '')
				.slice(0, 8)

			const parts = []

			if (digits.length > 0) {
				parts.push(digits.slice(0, 2))
			}

			if (digits.length > 2) {
				parts.push(digits.slice(2, 5))
			}

			if (digits.length > 5) {
				parts.push(digits.slice(5, 8))
			}

			return parts.join(' ')
		}

		const initializePhoneInputs = () => {
			drawer.querySelectorAll(SELECTORS.phoneInput).forEach(input => {
				if (!(input instanceof HTMLInputElement)) {
					return
				}
				const demoError = input
					.closest('[data-auth-screen="social-phone"]')
					?.querySelector('[data-auth-demo-phone-error]')

				input.addEventListener('input', () => {
					const formatted = formatLocalPhoneInput(input.value)

					input.value = formatted
					if (demoError) demoError.textContent = ''
				})

				input.addEventListener('paste', event => {
					event.preventDefault()

					const pastedValue = event.clipboardData?.getData('text') || ''

					const pastedDigits = pastedValue.replace(/\D/g, '')
					const localDigits = /^373\d{8}$/.test(pastedDigits) ? pastedDigits.slice(3) : pastedDigits
					input.value = formatLocalPhoneInput(localDigits)

					input.dispatchEvent(
						new Event('input', {
							bubbles: true
						})
					)
				})
			})
		}

		const setButtonLoading = (button, isLoading) => {
			if (!(button instanceof HTMLButtonElement)) {
				return
			}

			if (isLoading) {
				if (button.dataset.originalText === undefined) {
					button.dataset.originalText = button.textContent.trim()
				}

				button.disabled = true
				button.classList.add('is-loading')
				button.setAttribute('aria-busy', 'true')

				return
			}

			button.disabled = button.dataset.authResendWaiting === 'true'
			button.classList.remove('is-loading')
			button.removeAttribute('aria-busy')

			if (button.dataset.originalText !== undefined) {
				button.textContent = button.dataset.originalText

				delete button.dataset.originalText
			}
		}

		const parseJsonResponse = async response => {
			const text = await response.text()

			let data = null

			try {
				data = JSON.parse(text)
			} catch (error) {
				throw new Error('Сервер вернул некорректный ответ.')
			}

			if (!response.ok) {
				throw new Error(data?.error || `HTTP ${response.status}`)
			}

			return data
		}

		const submitRequest = async (url, body = new FormData()) => {
			const controller = new AbortController()

			const timeoutId = window.setTimeout(() => {
				controller.abort()
			}, 20000)

			try {
				const response = await fetch(url, {
					method: 'POST',
					body,

					headers: {
						'X-Requested-With': 'XMLHttpRequest',
						Accept: 'application/json'
					},

					credentials: 'same-origin',
					redirect: 'follow',
					signal: controller.signal
				})

				return await parseJsonResponse(response)
			} catch (error) {
				if (error instanceof DOMException && error.name === 'AbortError') {
					throw new Error('Сервер слишком долго отвечает. Попробуйте ещё раз.')
				}

				throw error
			} finally {
				window.clearTimeout(timeoutId)
			}
		}

		const submitForm = form => {
			return submitRequest(form.action, new FormData(form))
		}

		/* ==========================================================
		   Screen animation
		   ========================================================== */

		const animateScreenItems = screen => {
			if (!screen || !gsapAvailable) {
				return
			}

			const items = getScreenItems(screen)

			if (!items.length) {
				return
			}

			gsap.killTweensOf(items)

			gsap.fromTo(
				items,
				{
					opacity: 0,
					y: 14
				},
				{
					opacity: 1,
					y: 0,
					duration: SCREEN_ITEM_DURATION,
					stagger: SCREEN_ITEM_STAGGER,
					ease: 'power3.out',
					clearProps: 'transform,opacity'
				}
			)
		}

		const showScreen = (screenName, options = {}) => {
			const nextScreen = getScreen(screenName)

			if (!nextScreen) {
				console.warn(`Auth drawer: screen "${screenName}" not found.`)

				return
			}

			const direction = options.direction === -1 ? -1 : 1

			const shouldFocus = options.focus !== false

			const previousScreen = activeScreen

			if (nextScreen === previousScreen) {
				if (shouldFocus) {
					focusFirstElement(nextScreen)
				}

				return
			}

			if (isScreenAnimating) {
				return
			}

			isScreenAnimating = true

			clearMessages(nextScreen)

			/*
			 * При переходе на экран сбрасываем его прокрутку.
			 */
			nextScreen.scrollTop = 0

			if (!previousScreen || !gsapAvailable) {
				activeScreen = nextScreen
				syncScreens(nextScreen)

				isScreenAnimating = false

				if (shouldFocus) {
					focusFirstElement(nextScreen)
				}

				return
			}

			const previousItems = getScreenItems(previousScreen)

			const nextItems = getScreenItems(nextScreen)

			gsap.killTweensOf([
				previousScreen,
				nextScreen,
				...previousItems,
				...nextItems
			])

			/*
			 * Сначала подготавливаем следующий экран,
			 * пока он ещё не отображён пользователю.
			 */
			gsap.set(nextScreen, {
				display: 'block',
				visibility: 'hidden',
				pointerEvents: 'none',
				opacity: 0,
				xPercent: direction > 0 ? 8 : -8
			})

			if (nextItems.length) {
				gsap.set(nextItems, {
					opacity: 0,
					y: 10
				})
			}

			/*
			 * Только после подготовки делаем экран активным.
			 */
			nextScreen.classList.add('is-active')

			setScreenAccessibility(nextScreen, true)

			gsap.set(nextScreen, {
				visibility: 'visible'
			})

			const timeline = gsap.timeline({
				defaults: {
					overwrite: true
				},

				onComplete: () => {
					previousScreen.classList.remove('is-active')

					setScreenAccessibility(previousScreen, false)

					gsap.set(previousScreen, {
						display: 'none',
						visibility: 'hidden',
						pointerEvents: 'none',
						opacity: 0,
						xPercent: 0
					})

					if (previousItems.length) {
						gsap.set(previousItems, {
							clearProps: 'transform,opacity'
						})
					}

					gsap.set(nextScreen, {
						display: 'block',
						visibility: 'visible',
						pointerEvents: 'auto',
						opacity: 1,
						xPercent: 0
					})

					if (nextItems.length) {
						gsap.set(nextItems, {
							clearProps: 'transform,opacity'
						})
					}

					activeScreen = nextScreen
					isScreenAnimating = false

					if (shouldFocus) {
						focusFirstElement(nextScreen)
					}
				}
			})

			/*
			 * Старый экран уходит.
			 */
			timeline.to(
				previousScreen,
				{
					opacity: 0,
					xPercent: direction > 0 ? -6 : 6,
					duration: 0.22,
					ease: 'power2.in'
				},
				0
			)

			if (previousItems.length) {
				timeline.to(
					previousItems,
					{
						opacity: 0,
						y: -5,
						duration: 0.16,
						stagger: {
							each: 0.008,
							from: 'end'
						},
						ease: 'power1.in'
					},
					0
				)
			}

			/*
			 * Новый экран начинает появляться ещё до того,
			 * как старый исчез полностью.
			 */
			timeline.to(
				nextScreen,
				{
					opacity: 1,
					xPercent: 0,
					duration: 0.38,
					ease: 'power3.out'
				},
				0.12
			)

			if (nextItems.length) {
				timeline.to(
					nextItems,
					{
						opacity: 1,
						y: 0,
						duration: 0.36,
						stagger: SCREEN_ITEM_STAGGER,
						ease: 'power3.out'
					},
					0.16
				)
			}
		}

		/* ==========================================================
		   Drawer open / close
		   ========================================================== */

		const openDrawer = (screenName = SCREEN_NAMES.login, trigger = null) => {
			saveFocus(trigger)

			const targetScreen =
				getScreen(screenName) || getScreen(SCREEN_NAMES.login)

			if (!targetScreen) {
				return
			}

			if (isOpen()) {
				showScreen(screenName)
				return
			}

			if (isDrawerAnimating) {
				return
			}

			isDrawerAnimating = true

			activeScreen = targetScreen
			syncScreens(targetScreen)
			clearMessages(drawer)

			document.documentElement.classList.add('auth-drawer-lock')

			if (!gsapAvailable) {
				drawer.classList.add('is-open')
				drawer.setAttribute('aria-hidden', 'false')

				isDrawerAnimating = false
				focusFirstElement(targetScreen)

				return
			}

			gsap.killTweensOf([drawer, panel, overlay])

			const screenItems = getScreenItems(targetScreen)

			/*
			 * Сначала полностью подготавливаем скрытое состояние.
			 * Drawer ещё не имеет класса is-open.
			 */
			gsap.set(drawer, {
				visibility: 'visible',
				pointerEvents: 'auto'
			})

			/*
			 * Неактивные экраны скрываются inline-стилями при инициализации.
			 * При прямом открытии регистрации выбранный экран нужно вернуть
			 * в видимое состояние до запуска анимации drawer.
			 */
			gsap.set(targetScreen, {
				display: 'block',
				visibility: 'visible',
				pointerEvents: 'auto',
				opacity: 1,
				xPercent: 0
			})

			gsap.set(panel, {
				...closedPanelPosition()
			})

			if (overlay) {
				gsap.set(overlay, {
					opacity: 0
				})
			}

			/*
			 * Также заранее скрываем содержимое,
			 * чтобы оно не мелькало до появления панели.
			 */
			if (screenItems.length) {
				gsap.set(screenItems, {
					opacity: 0,
					y: 14
				})
			}

			/*
			 * Только после подготовки разрешаем
			 * визуальное открытие компонента.
			 */
			drawer.classList.add('is-open')

			drawer.setAttribute('aria-hidden', 'false')

			const timeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					isDrawerAnimating = false

					gsap.set(panel, {
						xPercent: 0
					})

					if (screenItems.length) {
						gsap.set(screenItems, {
							clearProps: 'transform,opacity'
						})
					}

					focusFirstElement(targetScreen)
				}
			})

			if (overlay) {
				timeline.to(
					overlay,
					{
						opacity: 1,
						duration: drawerDuration(1),
						ease: 'power2.out'
					},
					0
				)
			}

			timeline.to(
				panel,
				{
					xPercent: 0,
					yPercent: 0,
					duration: drawerDuration(1),
					ease: 'power4.out'
				},
				0
			)

			if (screenItems.length) {
				timeline.to(
					screenItems,
					{
						opacity: 1,
						y: 0,
						duration: 0.4,
						stagger: SCREEN_ITEM_STAGGER,
						ease: 'power3.out'
					},
					0.16
				)
			}
		}

		const closeDrawer = options => {
			const restore = options?.restore !== false

			if (!isOpen() || isDrawerAnimating) {
				return
			}

			isDrawerAnimating = true

			const completeClose = () => {
				drawer.classList.remove('is-open')

				drawer.setAttribute('aria-hidden', 'true')

				document.documentElement.classList.remove('auth-drawer-lock')

				if (gsapAvailable) {
					gsap.set(drawer, {
						visibility: 'hidden',
						pointerEvents: 'none'
					})
				}

				isDrawerAnimating = false

				if (restore) {
					restoreFocus()
				}
			}

			if (!gsapAvailable) {
				completeClose()
				return
			}

			gsap.killTweensOf([panel, overlay])

			const timeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: completeClose
			})

			timeline.to(
				panel,
				{
					...closedPanelPosition(),
					duration: drawerDuration(0.75),
					ease: 'power3.out'
				},
				0
			)

			if (overlay) {
				timeline.to(
					overlay,
					{
						opacity: 0,
						duration: drawerDuration(0.75),
						ease: 'power3.out'
					},
					0
				)
			}
		}

		/* ==========================================================
		   Password visibility
		   ========================================================== */

		const togglePassword = button => {
			if (!(button instanceof HTMLButtonElement)) {
				return
			}

			const inputId = button.getAttribute('aria-controls')

			const input = inputId
				? document.getElementById(inputId)
				: button.closest('.auth-password')?.querySelector('input')

			if (!(input instanceof HTMLInputElement)) {
				return
			}

			const shouldShow = input.type === 'password'

			input.type = shouldShow ? 'text' : 'password'

			button.setAttribute('aria-pressed', String(shouldShow))

			button.classList.toggle('is-active', shouldShow)

			button.setAttribute(
				'aria-label',
				shouldShow ? 'Скрыть пароль' : 'Показать пароль'
			)
		}

		/* ==========================================================
		   SMS code
		   ========================================================== */

		const syncCodeValue = codeBlock => {
			if (!codeBlock) {
				return ''
			}

			const inputs = Array.from(codeBlock.querySelectorAll(SELECTORS.codeInput))

			const hiddenInput = codeBlock.querySelector(SELECTORS.codeValue)

			const code = inputs
				.map(input => input.value)
				.join('')
				.slice(0, CODE_LENGTH)

			if (hiddenInput instanceof HTMLInputElement) {
				hiddenInput.value = code
			}

			return code
		}

		const clearCode = () => {
			drawer.querySelectorAll(SELECTORS.codeBlock).forEach(codeBlock => {
				codeBlock.querySelectorAll(SELECTORS.codeInput).forEach(input => {
					input.value = ''
				})

				syncCodeValue(codeBlock)
			})
		}

		const startCodeResendTimer = screen => {
			if (!screen) return

			const timer = screen.querySelector(SELECTORS.codeTimer)
			const resend = screen.querySelector(SELECTORS.codeResend)
			if (!timer || !(resend instanceof HTMLButtonElement)) return
			const timerValue = timer.querySelector('strong') || timer

			if (codeCountdownInterval) window.clearInterval(codeCountdownInterval)

			const expiresAt = Date.now() + CODE_RESEND_SECONDS * 1000
			resend.disabled = true
			resend.dataset.authResendWaiting = 'true'
			timer.classList.remove('is-complete')

			const renderCountdown = () => {
				const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000))
				const minutes = String(Math.floor(remaining / 60)).padStart(2, '0')
				const seconds = String(remaining % 60).padStart(2, '0')
				timerValue.textContent = `${minutes}:${seconds}`

				if (remaining <= 0) {
					window.clearInterval(codeCountdownInterval)
					codeCountdownInterval = null
					resend.disabled = false
					delete resend.dataset.authResendWaiting
					timer.classList.add('is-complete')
					return
				}
			}

			renderCountdown()
			codeCountdownInterval = window.setInterval(renderCountdown, 1000)
		}

		const setCodePhone = number => {
			const normalized = normalizePhone(number)

			drawer.querySelectorAll(SELECTORS.codePhone).forEach(input => {
				if (input instanceof HTMLInputElement) {
					input.value = normalized
				}
			})

			drawer.querySelectorAll(SELECTORS.codePhonePreview).forEach(element => {
				element.textContent = formatPhone(normalized)
			})
		}

		const setSmsPurpose = (purpose = 'login', phone = '') => {
			const form = drawer.querySelector('[data-auth-sms-request]')
			if (!form) return
			const purposeInput = form.querySelector('[data-auth-sms-purpose]')
			const phoneInput = form.querySelector(SELECTORS.phoneInput)
			const description = form.querySelector('[data-auth-sms-description]')
			const title = form.querySelector('[data-auth-sms-title]')
			const submit = form.querySelector('[data-auth-sms-submit]')
			const isLink = purpose === 'link_card'

			if (purposeInput) purposeInput.value = isLink ? 'link_card' : 'login'
			if (phoneInput instanceof HTMLInputElement) {
				phoneInput.readOnly = isLink
				phoneInput.value = isLink ? formatLocalPhoneInput(normalizePhone(phone)) : ''
			}
			if (description) {
				description.textContent = isLink
					? description.dataset.linkText || ''
					: description.dataset.loginText || ''
			}
			if (title) title.textContent = isLink ? title.dataset.linkTitle || '' : title.dataset.loginTitle || ''
			if (submit) submit.textContent = isLink ? submit.dataset.linkSubmit || '' : submit.dataset.loginSubmit || ''
			const switchToPassword = form.querySelector('.auth-drawer__sms-switch')
			const switchToRegister = form.querySelector('.auth-drawer__switch')
			if (switchToPassword) switchToPassword.hidden = isLink
			if (switchToRegister) switchToRegister.hidden = isLink
		}

		const initializeCodeInputs = () => {
			drawer.querySelectorAll(SELECTORS.codeBlock).forEach(codeBlock => {
				const inputs = Array.from(
					codeBlock.querySelectorAll(SELECTORS.codeInput)
				)
				const demoError = codeBlock
					.closest('[data-auth-screen="social-phone-code"]')
					?.querySelector('[data-auth-demo-code-error]')

				inputs.forEach((input, index) => {
					input.addEventListener('input', () => {
						input.value = input.value.replace(/\D/g, '').slice(0, 1)
						if (demoError) demoError.textContent = ''

						syncCodeValue(codeBlock)

						if (input.value && inputs[index + 1]) {
							inputs[index + 1].focus()
						}
					})

					input.addEventListener('keydown', event => {
						if (
							event.key === 'Backspace' &&
							!input.value &&
							inputs[index - 1]
						) {
							inputs[index - 1].focus()
						}

						if (event.key === 'ArrowLeft' && inputs[index - 1]) {
							event.preventDefault()

							inputs[index - 1].focus()
						}

						if (event.key === 'ArrowRight' && inputs[index + 1]) {
							event.preventDefault()

							inputs[index + 1].focus()
						}
					})

					input.addEventListener('paste', event => {
						event.preventDefault()

						const pasted =
							event.clipboardData
								?.getData('text')
								.replace(/\D/g, '')
								.slice(0, CODE_LENGTH) || ''

						pasted.split('').forEach((digit, digitIndex) => {
							if (inputs[digitIndex]) {
								inputs[digitIndex].value = digit
							}
						})

						syncCodeValue(codeBlock)

						const nextIndex = Math.min(pasted.length, inputs.length - 1)

						inputs[nextIndex]?.focus()
					})
				})
			})
		}

		/* ==========================================================
		   Form validation
		   ========================================================== */

		const validateForm = form => {
			if (!form) {
				return false
			}

			if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
				form.reportValidity()
				return false
			}

			return true
		}

		const validateCodeForm = form => {
			const codeBlock = form.querySelector(SELECTORS.codeBlock)

			const code = syncCodeValue(codeBlock)

			if (code.length !== CODE_LENGTH) {
				showMessage(form, 'error', 'Введите полный код из SMS.')

				codeBlock?.querySelector(SELECTORS.codeInput)?.focus()

				return false
			}

			return true
		}

		const validatePhoneInput = form => {
			const input = form.querySelector(SELECTORS.phoneInput)

			if (!(input instanceof HTMLInputElement)) {
				return true
			}

			const phone = normalizePhone(input.value)

			if (phone.length !== 8) {
				showMessage(form, 'error', 'Введите корректный номер телефона.')

				input.focus()

				return false
			}

			return true
		}

		/* ==========================================================
		   AJAX handlers
		   ========================================================== */

		const handleLogin = async (form, feedbackForm = form, actionButton = null) => {
			clearMessages(feedbackForm)

			if (!validateForm(form)) {
				return
			}

			if (!validatePhoneInput(form)) {
				return
			}

			const button = actionButton || form.querySelector(SELECTORS.primaryButton)

			setButtonLoading(button, true)

			try {
				const response = await submitForm(form)

				if (response?.success) {
					if (completeAuthIntent()) {
						return
					}

					window.location.reload()

					return
				}

				if (response?.code_auth) {
					const purpose = response.purpose || form.querySelector('[data-auth-sms-purpose]')?.value || 'login'
					if (form.hasAttribute('data-auth-sms-request')) {
						setSmsPurpose(purpose, response.number)
						const codeTitle = getScreen('sms-login-code')?.querySelector('[data-auth-sms-code-title]')
						if (codeTitle) codeTitle.textContent = purpose === 'link_card'
							? codeTitle.dataset.linkTitle || ''
							: codeTitle.dataset.loginTitle || ''
					}
					setCodePhone(response.number)

					clearCode()
					const codeScreenName = form.hasAttribute('data-auth-sms-request')
						? 'sms-login-code'
						: SCREEN_NAMES.code
					showScreen(codeScreenName)
					startCodeResendTimer(getScreen(codeScreenName))

					return
				}

				showMessage(
					feedbackForm,
					'error',
					response?.error || 'Не удалось выполнить вход.'
				)
			} catch (error) {
				showMessage(
					feedbackForm,
					'error',
					error.message || 'Ошибка соединения с сервером.'
				)
			} finally {
				setButtonLoading(button, false)
				if (button?.dataset.authResendWaiting === 'true') button.disabled = true
			}
		}

		const handleRegister = async form => {
			clearMessages(form)

			if (!validateForm(form)) {
				return
			}

			if (!validatePhoneInput(form)) {
				return
			}

			const password = form.querySelector('[name="password"]')

			const passwordCheck = form.querySelector('[name="password_check"]')

			if (
				password instanceof HTMLInputElement &&
				passwordCheck instanceof HTMLInputElement &&
				password.value !== passwordCheck.value
			) {
				showMessage(form, 'error', 'Пароли не совпадают.')

				passwordCheck.focus()
				return
			}

			const button = form.querySelector(SELECTORS.primaryButton)

			setButtonLoading(button, true)

			try {
				const response = await submitForm(form)

				if (response?.code_auth) {
					setCodePhone(response.number)

					clearCode()

					showScreen(SCREEN_NAMES.code)
					startCodeResendTimer(getScreen(SCREEN_NAMES.code))

					return
				}

				showMessage(
					form,
					'error',
					response?.error || 'Не удалось зарегистрироваться.'
				)
			} catch (error) {
				showMessage(
					form,
					'error',
					error.message || 'Ошибка соединения с сервером.'
				)
			} finally {
				setButtonLoading(button, false)
			}
		}

		const handleRegisterResend = async button => {
			const screen = button.closest('[data-auth-screen="sms-code"]')
			const form = screen?.querySelector('form')
			const url = button.dataset.authRegisterResendUrl
			if (!form || !url || button.disabled) return

			clearMessages(form)
			setButtonLoading(button, true)

			try {
				const response = await submitRequest(url)
				if (response?.success) {
					clearCode()
					startCodeResendTimer(screen)
				} else {
					showMessage(form, 'error', response?.error || 'Не удалось отправить код повторно.')
				}
			} catch (error) {
				showMessage(form, 'error', error.message || 'Ошибка соединения с сервером.')
			} finally {
				setButtonLoading(button, false)
				if (button.dataset.authResendWaiting === 'true') button.disabled = true
			}
		}

		const handleCode = async form => {
			clearMessages(form)

			if (!validateCodeForm(form)) {
				return
			}

			const button = form.querySelector(SELECTORS.primaryButton)

			setButtonLoading(button, true)

			try {
				const response = await submitForm(form)

				if (form.hasAttribute('data-auth-sms-verify') && response?.profile_required) {
					smsProfileToken = String(response.token || '')
					const profileForm = drawer.querySelector(SELECTORS.formSmsProfile)
					const tokenInput = profileForm?.querySelector(SELECTORS.profileToken)
					const phoneLabel = profileForm?.querySelector(SELECTORS.profilePhone)
					if (tokenInput instanceof HTMLInputElement) tokenInput.value = smsProfileToken
					if (phoneLabel) phoneLabel.textContent = formatPhone(response.phone)
					showScreen(SCREEN_NAMES.smsLoginProfile)
					return
				}

				if (response?.success) {
					if (form.hasAttribute('data-auth-sms-verify')) {
						if (response.card_linked === false) {
							showMessage(form, 'success', response.message || 'Номер подтверждён, но карта 1С не найдена.')
							window.setTimeout(() => window.location.reload(), 2200)
							return
						}
						if (!completeAuthIntent()) window.location.reload()
						return
					}
					if (response.welcome_offer_expires_at) {
						document.dispatchEvent(new CustomEvent('welcome-offer:activated', {
							detail: {
								expiresAt: response.welcome_offer_expires_at
							}
						}))
					}

					showScreen(SCREEN_NAMES.registerSuccess)

					return
				}

				showMessage(
					form,
					'error',
					response?.error || 'Неверный код подтверждения.'
				)
			} catch (error) {
				showMessage(
					form,
					'error',
					error.message || 'Ошибка соединения с сервером.'
				)
			} finally {
				setButtonLoading(button, false)
			}
		}

		const handleSmsProfile = async form => {
			clearMessages(form)
			if (!validateForm(form)) return
			const tokenInput = form.querySelector(SELECTORS.profileToken)
			if (tokenInput instanceof HTMLInputElement) tokenInput.value = smsProfileToken
			const button = form.querySelector(SELECTORS.primaryButton)
			setButtonLoading(button, true)
			try {
				const response = await submitForm(form)
				if (response?.success) {
					window.location.reload()
					return
				}
				showMessage(form, 'error', response?.error || 'Не удалось создать аккаунт.')
			} catch (error) {
				showMessage(form, 'error', error.message || 'Ошибка соединения с сервером.')
			} finally {
				setButtonLoading(button, false)
			}
		}

		const handleReset = async form => {
			clearMessages(form)

			if (!validateForm(form)) {
				return
			}

			const button = form.querySelector(SELECTORS.primaryButton)

			setButtonLoading(button, true)

			try {
				const response = await submitForm(form)

				if (response?.success) {
					showScreen(SCREEN_NAMES.forgotSent)

					return
				}

				showMessage(
					form,
					'error',
					response?.error || 'Не удалось отправить письмо.'
				)
			} catch (error) {
				showMessage(
					form,
					'error',
					error.message || 'Ошибка соединения с сервером.'
				)
			} finally {
				setButtonLoading(button, false)
			}
		}

		/* ==========================================================
		   Submit delegation
		   ========================================================== */

		drawer.addEventListener('submit', event => {
			const form = event.target

			if (!(form instanceof HTMLFormElement)) {
				return
			}

			if (form.matches('[data-auth-social-code-form]')) {
				form.elements.code.value = Array.from(form.querySelectorAll(SELECTORS.codeInput), input => input.value).join('')
				return
			}

			if (form.matches(SELECTORS.formLogin)) {
				event.preventDefault()
				handleLogin(form)
				return
			}

			if (form.matches(SELECTORS.formRegister)) {
				event.preventDefault()
				handleRegister(form)
				return
			}

			if (form.matches(SELECTORS.formCode)) {
				event.preventDefault()
				handleCode(form)
				return
			}

			if (form.matches(SELECTORS.formSmsProfile)) {
				event.preventDefault()
				handleSmsProfile(form)
				return
			}

			if (form.matches(SELECTORS.formReset)) {
				event.preventDefault()
				handleReset(form)
			}
		})

		/* ==========================================================
		   Click delegation
		   ========================================================== */

		document.addEventListener('click', event => {
			const target = event.target

			if (!(target instanceof Element)) {
				return
			}

			const trigger = target.closest(SELECTORS.trigger)

			if (trigger) {
				event.preventDefault()

				clearAuthIntent()
				const returnUrl = trigger.getAttribute('data-auth-return-url')
				if (returnUrl) {
					authIntent = 'return'
					authIntentUrl = returnUrl
				}

				const screenName =
					trigger.getAttribute('data-auth-trigger') || SCREEN_NAMES.login
				if (screenName === 'sms-login') setSmsPurpose('login')

				openDrawer(screenName, trigger)

				return
			}

			const linkCardTrigger = target.closest('[data-auth-link-card]')
			if (linkCardTrigger) {
				event.preventDefault()
				clearAuthIntent()
				setSmsPurpose('link_card', linkCardTrigger.getAttribute('data-phone') || '')
				openDrawer('sms-login', linkCardTrigger)
				return
			}

			if (!drawer.contains(target)) {
				return
			}

			const closeButton = target.closest(SELECTORS.close)

			if (closeButton) {
				event.preventDefault()

				closeDrawer({
					restore: true
				})

				return
			}

			const screenButton = target.closest(SELECTORS.screenOpen)

			if (screenButton) {
				event.preventDefault()

				const screenName = screenButton.getAttribute('data-auth-open')
				if (screenName === 'sms-login') setSmsPurpose('login')
				if (screenName === 'social-phone-code') {
					const demoScreen = getScreen(screenName)
					demoScreen?.querySelectorAll(SELECTORS.codeInput).forEach(input => {
						input.value = ''
					})
					const demoError = demoScreen?.querySelector('[data-auth-demo-code-error]')
					if (demoError) demoError.textContent = ''
				}
				if (screenName === 'social-phone' && !screenButton.hasAttribute('data-auth-back')) {
					const phoneScreen = getScreen(screenName)
					const phoneInput = phoneScreen?.querySelector(SELECTORS.phoneInput)
					if (phoneInput instanceof HTMLInputElement) phoneInput.value = ''
					const phoneError = phoneScreen?.querySelector('[data-auth-demo-phone-error]')
					if (phoneError) phoneError.textContent = ''
				}

				const direction = screenButton.hasAttribute('data-auth-back') ? -1 : 1

				showScreen(screenName, {
					direction
				})

				return
			}

			const demoPhoneSubmit = target.closest('[data-auth-demo-phone-submit]')
			if (demoPhoneSubmit) {
				event.preventDefault()

				const phoneScreen = demoPhoneSubmit.closest('[data-auth-screen="social-phone"]')
				const phoneInput = phoneScreen?.querySelector(SELECTORS.phoneInput)
				const phoneError = phoneScreen?.querySelector('[data-auth-demo-phone-error]')
				const phone = normalizePhone(phoneInput?.value)

				if (phone.length !== 8) {
					if (phoneError) phoneError.textContent = phoneScreen?.dataset.authDemoPhoneMessage || ''
					phoneInput?.focus()
					return
				}

				if (phoneError) phoneError.textContent = ''
				const codeScreen = getScreen('social-phone-code')
				const phonePreview = codeScreen?.querySelector('[data-auth-demo-phone-preview]')
				if (phonePreview) phonePreview.textContent = formatPhone(phone)
				codeScreen?.querySelectorAll(SELECTORS.codeInput).forEach(input => {
					input.value = ''
				})
				const codeError = codeScreen?.querySelector('[data-auth-demo-code-error]')
				if (codeError) codeError.textContent = ''
				showScreen('social-phone-code')
				startCodeResendTimer(codeScreen)
				return
			}

			const demoCodeSubmit = target.closest('[data-auth-demo-code-submit]')
			if (demoCodeSubmit) {
				event.preventDefault()

				const demoScreen = demoCodeSubmit.closest('[data-auth-screen="social-phone-code"]')
				const inputs = Array.from(demoScreen?.querySelectorAll(SELECTORS.codeInput) || [])
				const code = inputs.map(input => input.value).join('')
				const error = demoScreen?.querySelector('[data-auth-demo-code-error]')

				if (code.length !== CODE_LENGTH) {
					if (error) {
						error.textContent = demoScreen?.dataset.authDemoCodeMessageIncomplete || ''
					}
					inputs.find(input => !input.value)?.focus()
					return
				}

				if (code !== '123456') {
					if (error) {
						error.textContent = demoScreen?.dataset.authDemoCodeMessageInvalid || ''
					}
					inputs[0]?.focus()
					return
				}

				if (error) error.textContent = ''
				showScreen('social-phone-success')
				return
			}

			const guestCheckoutButton = target.closest('[data-auth-guest-checkout]')

			if (guestCheckoutButton) {
				event.preventDefault()

				if (authIntent === 'checkout' && authIntentUrl) {
					completeAuthIntent()

					return
				}

				closeDrawer({
					restore: true
				})

				return
			}

			const resend = target.closest(SELECTORS.codeResend)
			if (resend) {
				event.preventDefault()
				if (resend.disabled) return

				if (resend.hasAttribute('data-auth-sms-resend')) {
					const requestForm = drawer.querySelector('[data-auth-sms-request]')
					if (requestForm) handleLogin(requestForm, resend.form, resend)
				} else if (resend.hasAttribute('data-auth-register-resend')) {
					handleRegisterResend(resend)
				} else if (resend.hasAttribute('data-auth-demo-code-resend')) {
					const screen = resend.closest('[data-auth-screen="social-phone-code"]')
					const error = screen?.querySelector('[data-auth-demo-code-error]')
					if (error) error.textContent = ''
					startCodeResendTimer(screen)
				}
				return
			}

			const passwordButton = target.closest(SELECTORS.passwordToggle)

			if (passwordButton) {
				event.preventDefault()
				togglePassword(passwordButton)
			}
		})

		/* ==========================================================
		   Success screen
		   ========================================================== */

		drawer.addEventListener('click', event => {
			const target = event.target

			if (!(target instanceof Element)) {
				return
			}

			const successButton = target.closest('[data-auth-success-shopping]')

			if (!successButton) {
				return
			}

			event.preventDefault()

			if (completeAuthIntent()) {
				return
			}

			window.location.reload()
		})

		/* ==========================================================
		   Keyboard
		   ========================================================== */

		document.addEventListener('keydown', event => {
			if (event.key !== 'Escape' || !isOpen()) {
				return
			}

			event.preventDefault()

			closeDrawer({
				restore: true
			})
		})
		
		/* ==========================================================
		   reset password
		   ========================================================== */

		document.addEventListener('click', event => {
			const button = event.target.closest('[data-reset-password-toggle]')

			if (!button) {
				return
			}

			const inputId = button.getAttribute('aria-controls')

			const input = document.getElementById(inputId)

			if (!(input instanceof HTMLInputElement)) {
				return
			}

			const show = input.type === 'password'

			input.type = show ? 'text' : 'password'

			button.classList.toggle('is-active', show)
		})

		/* ==========================================================
		   Init states
		   ========================================================== */

		syncScreens(activeScreen)

		screens.forEach(screen => {
			if (screen === activeScreen) {
				return
			}

			if (gsapAvailable) {
				gsap.set(screen, {
					display: 'none',
					visibility: 'hidden',
					pointerEvents: 'none',
					opacity: 0
				})
			}
		})

		if (gsapAvailable) {
			gsap.set(drawer, {
				visibility: 'hidden',
				pointerEvents: 'none'
			})

			gsap.set(panel, {
				...closedPanelPosition()
			})

			if (overlay) {
				gsap.set(overlay, {
					opacity: 0
				})
			}
		}

		initializeCodeInputs()
		initializePhoneInputs()

		const socialResend = drawer.querySelector('[data-auth-social-resend]')
		if (socialResend) {
			const countdown = drawer.querySelector('[data-auth-social-resend-time]')
			const availableAt = Date.now() + Number(socialResend.dataset.authSocialResend) * 1000
			const update = () => {
				const remaining = Math.max(0, Math.ceil((availableAt - Date.now()) / 1000))
				socialResend.disabled = remaining > 0
				countdown.textContent = remaining ? '00:' + String(remaining).padStart(2, '0') : ''
				if (remaining) window.setTimeout(update, 250)
			}
			update()
		}

		window.authDrawer = {
			open: (screenName = SCREEN_NAMES.login) => {
				clearAuthIntent()
				if (screenName === SCREEN_NAMES.smsLogin) setSmsPurpose('login')

				openDrawer(screenName)
			},

			openForCheckout: checkoutUrl => {
				if (!checkoutUrl) {
					return
				}

				authIntent = 'checkout'
				authIntentUrl = checkoutUrl
				drawer.dataset.authCheckout = 'true'

				openDrawer(SCREEN_NAMES.login)
			},

			close: () => {
				clearAuthIntent()

				closeDrawer({
					restore: false
				})
			},

			show: (screenName, options = {}) => {
				if (!isOpen()) {
					openDrawer(screenName)
					return
				}

				showScreen(screenName, options)
			},

			setPhone: setCodePhone
		}

		const autoOpen = document.querySelector('[data-account-auth-auto-open]')
		if (drawer.hasAttribute('data-auth-social-confirm')) {
			openDrawer('social-confirm')
		} else if (autoOpen) {
			autoOpen.click()
		} else if (new URLSearchParams(window.location.search).get('login') === '1') {
			openDrawer(SCREEN_NAMES.login)
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAuthDrawer, {
			once: true
		})
	} else {
		initAuthDrawer()
	}
})()
