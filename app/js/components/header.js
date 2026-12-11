/**
 * Vizaje-Nica Header
 *
 * Требуется GSAP 3.
 *
 * Функции:
 * - premium desktop mega menu;
 * - плавное изменение высоты mega menu;
 * - crossfade между категориями;
 * - stagger-анимация колонок и ссылок;
 * - desktop user dropdown;
 * - mobile fullscreen navigation;
 * - mobile menu levels 1–3;
 * - открытие search overlay;
 * - Multisearch через #head_search;
 * - scroll-поведение desktop header;
 * - Escape и body lock.
 */

;(function () {
	'use strict'

	const SELECTORS = {
		header: '[data-site-header]',
		overlay: '[data-header-overlay]',

		mega: '[data-header-mega]',
		megaItem: '[data-mega-item]',
		megaTrigger: '[data-mega-trigger]',
		megaPanel: '[data-mega-panel]',
		megaIntro: '.header-mega__intro',
		megaColumn: '.header-mega__column',
		megaAnimatedElement: `
			.header-mega__eyebrow,
			.header-mega__title,
			.header-mega__all,
			.header-mega__column-title,
			.header-mega__list li
		`,

		mobileMenu: '[data-mobile-menu]',
		mobileOpen: '[data-mobile-menu-open]',
		mobileClose: '[data-mobile-menu-close]',
		mobileScreen: '[data-mobile-screen]',
		mobileScreenOpen: '[data-mobile-screen-open]',
		mobileScreenBack: '[data-mobile-screen-back]',
		mobileLevelTitle: '[data-mobile-level-title]',
		mobileRootLogo: '[data-mobile-root-logo]',
		mobileRootHeaderLeft: '[data-mobile-root-header-left]',
		mobileRootHeaderRight: '[data-mobile-root-header-right]',
		mobileNestedClose: '.mobile-navigation__nested-close',

		mobileHeader: '.mobile-navigation__header',
		mobileBody: '.mobile-navigation__body',
		mobileAccount: '.mobile-navigation__account',
		mobileLanguage: '.mobile-navigation__language',
		mobileCatalogItem: '.mobile-navigation__catalog-item',
		mobileSecondaryItem: '.mobile-navigation__secondary-item',
		mobileLevelItem: '.mobile-navigation__level-item',

		search: '[data-header-search]',
		searchOpen: '.search-actions-main-header__icon',
		searchClose: '[data-header-search-close]',
		searchInput: '#head_search',

		user: '[data-header-user]',
		userToggle: '[data-header-user-toggle]'
	}

	const MOBILE_BREAKPOINT = 991
	const SCROLL_THRESHOLD = 20
	const SCROLL_DIRECTION_THRESHOLD = 6
	const MOBILE_SCROLL_DIRECTION_THRESHOLD = 10

	const MEGA_OPEN_DELAY = 80
	const MEGA_CLOSE_DELAY = 180

	const MEGA_OPEN_DURATION = 0.48
	const MEGA_SWITCH_DURATION = 0.42
	const MEGA_CLOSE_DURATION = 0.34

	const CONTENT_IN_DURATION = 0.34
	const CONTENT_OUT_DURATION = 0.15

	const COLUMN_STAGGER = 0.04
	const LINK_STAGGER = 0.03

	const MOBILE_OPEN_DURATION = 0.46
	const MOBILE_CLOSE_DURATION = 0.36
	const MOBILE_SCREEN_OUT_DURATION = 0.18
	const MOBILE_SCREEN_IN_DURATION = 0.34
	const MOBILE_ITEM_STAGGER = 0.03

	function initHeader() {
		const header = document.querySelector(SELECTORS.header)

		if (!header) {
			return
		}

		if (header.dataset.headerInitialized === 'true') {
			return
		}

		header.dataset.headerInitialized = 'true'

		if (typeof window.gsap === 'undefined') {
			console.error('Vizaje-Nica Header: GSAP is not loaded.')

			return
		}

		const gsap = window.gsap

		/* ==========================================================
		   Elements
		   ========================================================== */

		const overlay = document.querySelector(SELECTORS.overlay)

		const mega = header.querySelector(SELECTORS.mega)

		const megaPanels = mega
			? Array.from(mega.querySelectorAll(SELECTORS.megaPanel))
			: []

		const megaTriggers = Array.from(
			header.querySelectorAll(SELECTORS.megaTrigger)
		)

		const mobileMenu = header.querySelector(SELECTORS.mobileMenu)

		const mobileBackButton = header.querySelector(SELECTORS.mobileScreenBack)

		const mobileLevelTitle = header.querySelector(SELECTORS.mobileLevelTitle)

		const mobileRootLogo = header.querySelector(SELECTORS.mobileRootLogo)

		const mobileRootHeaderLeft = header.querySelector(
			SELECTORS.mobileRootHeaderLeft
		)

		const mobileRootHeaderRight = header.querySelector(
			SELECTORS.mobileRootHeaderRight
		)

		const mobileNestedClose = header.querySelector(SELECTORS.mobileNestedClose)

		const mobileHeader = mobileMenu?.querySelector(SELECTORS.mobileHeader)

		const mobileBody = mobileMenu?.querySelector(SELECTORS.mobileBody)

		const search = header.querySelector(SELECTORS.search)

		const searchInput = header.querySelector(SELECTORS.searchInput)
		const languageModal = header.querySelector('[data-language-modal]')

		const catalogToolbar = document.querySelector(
			'.catalog-category-page .catalog-category__toolbar'
		)
		const catalogToolbarMarker = catalogToolbar
			? document.createElement('span')
			: null

		if (catalogToolbarMarker) {
			catalogToolbarMarker.className = 'catalog-category__toolbar-marker'
			catalogToolbarMarker.setAttribute('aria-hidden', 'true')
			catalogToolbar.before(catalogToolbarMarker)
		}

		/* ==========================================================
		   State
		   ========================================================== */

		let activeMegaPanel = null
		let activeMegaTrigger = null
		let megaTimeline = null

		let megaOpenTimer = null
		let megaCloseTimer = null

		let mobileScreenHistory = ['root']
		let mobileCatalogHistory = ['root']
		let lastFocusedElement = null
		let languageModalReturnFocus = null
		let languageModalCloseTimer = null
		let isLanguageModalClosing = false

		let mobileTimeline = null
		let mobileScreenTimeline = null
		let mobileIsAnimating = false

		let previousScrollY = Math.max(window.scrollY, 0)

		let scrollTicking = false
		let resizeTimer = null

		/* ==========================================================
		   Helpers
		   ========================================================== */

		const setHidden = (element, isHidden) => {
			if (!element) {
				return
			}

			element.hidden = isHidden
		}

		const isDesktop = () => {
			return window.innerWidth > MOBILE_BREAKPOINT
		}

		const getScrollThreshold = () => {
			if (isDesktop()) {
				return SCROLL_THRESHOLD
			}

			const mobileHeaderHeight = Number.parseFloat(
				window
					.getComputedStyle(document.documentElement)
					.getPropertyValue('--header-mobile-height')
			)

			return mobileHeaderHeight || 64
		}

		const updateCatalogToolbarPastState = scrollingUp => {
			if (!catalogToolbar || window.innerWidth > 767) {
				document.body.classList.remove('is-catalog-toolbar-past')
				return
			}

			const markerTop = catalogToolbarMarker.getBoundingClientRect().top
			const toolbarHeight = catalogToolbar.offsetHeight
			const headerHeight = getScrollThreshold()
			const hasPassed = scrollingUp
				? markerTop < headerHeight
				: markerTop + toolbarHeight <= 0

			document.body.classList.toggle('is-catalog-toolbar-past', hasPassed)
		}

		const isMobileMenuOpen = () => {
			return Boolean(mobileMenu?.classList.contains('is-open'))
		}

		const saveFocus = element => {
			if (element instanceof HTMLElement) {
				lastFocusedElement = element
				return
			}

			if (document.activeElement instanceof HTMLElement) {
				lastFocusedElement = document.activeElement
			}
		}

		const restoreFocus = () => {
			if (
				lastFocusedElement instanceof HTMLElement &&
				document.contains(lastFocusedElement)
			) {
				lastFocusedElement.focus({
					preventScroll: true
				})
			}

			lastFocusedElement = null
		}

		const syncBodyLock = () => {
			document.body.classList.toggle(
				'is-header-locked',
				isMobileMenuOpen() || isSearchOpen() || Boolean(languageModal?.open)
			)
		}

		const closeLanguageModal = () => {
			if (!languageModal?.open || isLanguageModalClosing) {
				return
			}

			const sheet = languageModal.querySelector('.mobile-language-modal__sheet')
			isLanguageModalClosing = true
			languageModal.classList.add('is-closing')

			const finishClose = () => {
				window.clearTimeout(languageModalCloseTimer)
				if (languageModal.open) {
					languageModal.close()
				}
			}

			const onExitAnimationEnd = event => {
				if (event.target === sheet && event.animationName === 'mobileLanguageSheetOut') {
					sheet.removeEventListener('animationend', onExitAnimationEnd)
					finishClose()
				}
			}

			sheet?.addEventListener('animationend', onExitAnimationEnd)
			languageModalCloseTimer = window.setTimeout(finishClose, 280)
		}

		const clearMegaTimers = () => {
			window.clearTimeout(megaOpenTimer)

			window.clearTimeout(megaCloseTimer)
		}

		const killMegaAnimation = () => {
			if (megaTimeline) {
				megaTimeline.kill()
				megaTimeline = null
			}

			if (mega) {
				gsap.killTweensOf(mega)
			}

			if (overlay) {
				gsap.killTweensOf(overlay)
			}

			megaPanels.forEach(panel => {
				gsap.killTweensOf(panel)

				gsap.killTweensOf(panel.querySelectorAll(SELECTORS.megaAnimatedElement))
			})
		}

		const killMobileAnimation = () => {
			if (mobileTimeline) {
				mobileTimeline.kill()
				mobileTimeline = null
			}

			if (mobileScreenTimeline) {
				mobileScreenTimeline.kill()
				mobileScreenTimeline = null
			}

			if (!mobileMenu) {
				return
			}

			gsap.killTweensOf([
				mobileMenu,
				mobileHeader,
				mobileBody,
				mobileLevelTitle
			])
			gsap.killTweensOf(mobileMenu.querySelectorAll(SELECTORS.mobileScreen))
			gsap.killTweensOf(
				mobileMenu.querySelectorAll(
					[
						SELECTORS.mobileAccount,
						SELECTORS.mobileLanguage,
						SELECTORS.mobileCatalogItem,
						SELECTORS.mobileSecondaryItem,
						SELECTORS.mobileLevelItem
					].join(',')
				)
			)

			mobileIsAnimating = false
		}

		const getMegaPanel = panelId => {
			if (!panelId) {
				return null
			}

			return (
				megaPanels.find(panel => {
					return panel.dataset.megaPanel === panelId
				}) || null
			)
		}

		const getPanelHeight = panel => {
			if (!panel || !mega) {
				return 0
			}

			const previousDisplay = panel.style.display

			const previousPosition = panel.style.position

			const previousVisibility = panel.style.visibility

			const previousOpacity = panel.style.opacity

			gsap.set(panel, {
				display: 'block',
				position: 'absolute',
				visibility: 'hidden',
				opacity: 0,
				pointerEvents: 'none'
			})

			const height = panel.scrollHeight || panel.offsetHeight

			panel.style.display = previousDisplay

			panel.style.position = previousPosition

			panel.style.visibility = previousVisibility

			panel.style.opacity = previousOpacity

			return height
		}

		const setTriggerState = trigger => {
			megaTriggers.forEach(item => {
				const isActive = item === trigger

				item.classList.toggle('is-mega-active', isActive)

				item.setAttribute('aria-expanded', String(isActive))
			})
		}

		/* ==========================================================
		   Overlay
		   ========================================================== */

		const showOverlay = () => {
			if (!overlay) {
				return
			}

			overlay.classList.add('is-visible')

			gsap.to(overlay, {
				opacity: 1,
				duration: 0.36,
				ease: 'power2.out',
				overwrite: true
			})
		}

		const hideOverlay = () => {
			if (!overlay) {
				return
			}

			gsap.to(overlay, {
				opacity: 0,
				duration: 0.24,
				ease: 'power1.in',
				overwrite: true,
				onComplete: () => {
					overlay.classList.remove('is-visible')
				}
			})
		}

		/* ==========================================================
		   User dropdown
		   ========================================================== */

		const closeUserPanels = exception => {
			header.querySelectorAll(`${SELECTORS.user}.is-open`).forEach(user => {
				if (user === exception) {
					return
				}

				user.classList.remove('is-open')

				user
					.querySelector(SELECTORS.userToggle)
					?.setAttribute('aria-expanded', 'false')
			})
		}

		const toggleUserPanel = user => {
			if (!user) {
				return
			}

			const shouldOpen = !user.classList.contains('is-open')

			closeMegaMenu({
				immediate: false
			})

			closeUserPanels(user)

			user.classList.toggle('is-open', shouldOpen)

			user
				.querySelector(SELECTORS.userToggle)
				?.setAttribute('aria-expanded', String(shouldOpen))
		}

		/* ==========================================================
		   Mega content animation
		   ========================================================== */

		const preparePanel = panel => {
			megaPanels.forEach(item => {
				if (item === panel) {
					gsap.set(item, {
						display: 'block',
						position: 'absolute',
						inset: '0 auto auto 0',
						width: '100%',
						visibility: 'visible',
						pointerEvents: 'auto'
					})
				} else if (item !== activeMegaPanel) {
					gsap.set(item, {
						display: 'none',
						visibility: 'hidden',
						pointerEvents: 'none'
					})
				}
			})
		}

		const animatePanelContentIn = (timeline, panel, startTime) => {
			if (!panel) {
				return
			}

			const intro = panel.querySelector(SELECTORS.megaIntro)

			const columns = Array.from(panel.querySelectorAll(SELECTORS.megaColumn))

			const introElements = intro
				? Array.from(intro.querySelectorAll(SELECTORS.megaAnimatedElement))
				: []

			gsap.set(panel, {
				opacity: 1,
				y: 0
			})

			if (introElements.length) {
				timeline.fromTo(
					introElements,
					{
						opacity: 0,
						y: 8
					},
					{
						opacity: 1,
						y: 0,
						duration: CONTENT_IN_DURATION,
						stagger: LINK_STAGGER,
						ease: 'power2.out',
						overwrite: true
					},
					startTime
				)
			}

			columns.forEach((column, columnIndex) => {
				const elements = Array.from(
					column.querySelectorAll(SELECTORS.megaAnimatedElement)
				)

				if (!elements.length) {
					return
				}

				timeline.fromTo(
					elements,
					{
						opacity: 0,
						y: 8
					},
					{
						opacity: 1,
						y: 0,
						duration: CONTENT_IN_DURATION,
						stagger: LINK_STAGGER,
						ease: 'power2.out',
						overwrite: true
					},
					startTime + 0.03 + columnIndex * COLUMN_STAGGER
				)
			})
		}

		const animatePanelOut = (timeline, panel, startTime = 0) => {
			if (!panel) {
				return
			}

			const elements = panel.querySelectorAll(SELECTORS.megaAnimatedElement)

			timeline.to(
				elements,
				{
					opacity: 0,
					y: -4,
					duration: CONTENT_OUT_DURATION,
					ease: 'power1.in',
					stagger: {
						each: 0.008,
						from: 'end'
					},
					overwrite: true
				},
				startTime
			)

			timeline.to(
				panel,
				{
					opacity: 0,
					duration: CONTENT_OUT_DURATION,
					ease: 'power1.in',
					overwrite: true
				},
				startTime
			)
		}

		/* ==========================================================
		   Mega open
		   ========================================================== */

		const openMegaMenu = trigger => {
			if (!trigger || !mega || !isDesktop()) {
				return
			}

			const panel = getMegaPanel(trigger.dataset.megaTrigger)

			if (!panel) {
				return
			}

			clearMegaTimers()

			if (
				activeMegaPanel === panel &&
				header.classList.contains('is-mega-open')
			) {
				setTriggerState(trigger)
				return
			}

			closeUserPanels()

			if (header.classList.contains('is-mega-open') && activeMegaPanel) {
				switchMegaPanel(trigger, panel)

				return
			}

			killMegaAnimation()

			activeMegaPanel = panel
			activeMegaTrigger = trigger

			preparePanel(panel)
			setTriggerState(trigger)

			const targetHeight = getPanelHeight(panel)

			header.classList.add('is-mega-open')

			mega.setAttribute('aria-hidden', 'false')

			gsap.set(mega, {
				height: 0,
				opacity: 1,
				visibility: 'visible',
				pointerEvents: 'auto',
				overflow: 'hidden'
			})

			gsap.set(panel, {
				display: 'block',
				opacity: 1,
				visibility: 'visible',
				pointerEvents: 'auto'
			})

			showOverlay()

			megaTimeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					gsap.set(mega, {
						height: targetHeight,
						overflow: 'hidden',
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					gsap.set(panel, {
						display: 'block',
						position: 'absolute',
						inset: '0 auto auto 0',
						width: '100%',
						opacity: 1,
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					megaTimeline = null
				}
			})

			megaTimeline.to(
				mega,
				{
					height: targetHeight,
					duration: MEGA_OPEN_DURATION,
					ease: 'power3.inOut'
				},
				0
			)

			animatePanelContentIn(megaTimeline, panel, 0.09)
		}

		/* ==========================================================
		   Mega switch
		   ========================================================== */

		const switchMegaPanel = (trigger, nextPanel) => {
			if (!mega || !activeMegaPanel || activeMegaPanel === nextPanel) {
				return
			}

			killMegaAnimation()

			const renderedHeight = Math.ceil(mega.getBoundingClientRect().height)

			gsap.set(mega, {
				height: renderedHeight,
				overflow: 'hidden',
				visibility: 'visible',
				pointerEvents: 'auto'
			})

			const currentPanel = activeMegaPanel

			const currentHeight = mega.getBoundingClientRect().height

			megaPanels.forEach(panel => {
				if (panel !== currentPanel && panel !== nextPanel) {
					gsap.set(panel, {
						display: 'none',
						opacity: 0,
						y: 0,
						visibility: 'hidden',
						pointerEvents: 'none'
					})
				}
			})

			preparePanel(nextPanel)

			const nextHeight = getPanelHeight(nextPanel)

			gsap.set(mega, {
				height: currentHeight,
				overflow: 'hidden'
			})

			gsap.set(nextPanel, {
				display: 'block',
				opacity: 0,
				y: 6,
				visibility: 'visible',
				pointerEvents: 'none',
				position: 'absolute',
				inset: '0 auto auto 0',
				width: '100%'
			})

			setTriggerState(trigger)

			activeMegaPanel = nextPanel
			activeMegaTrigger = trigger

			megaTimeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					gsap.set(currentPanel, {
						display: 'none',
						visibility: 'hidden',
						pointerEvents: 'none',
						opacity: 0,
						y: 0
					})

					gsap.set(nextPanel, {
						display: 'block',
						position: 'absolute',
						inset: '0 auto auto 0',
						width: '100%',
						opacity: 1,
						y: 0,
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					gsap.set(mega, {
						height: nextHeight,
						overflow: 'hidden',
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					megaTimeline = null
				}
			})

			animatePanelOut(megaTimeline, currentPanel, 0)

			megaTimeline.to(
				mega,
				{
					height: nextHeight,
					duration: MEGA_SWITCH_DURATION,
					ease: 'power3.inOut'
				},
				0
			)

			megaTimeline.to(
				nextPanel,
				{
					opacity: 1,
					y: 0,
					duration: 0.18,
					ease: 'power2.out'
				},
				0.1
			)

			animatePanelContentIn(megaTimeline, nextPanel, 0.12)
		}

		/* ==========================================================
		   Mega close
		   ========================================================== */

		function closeMegaMenu(options = {}) {
			const immediate = options.immediate === true

			clearMegaTimers()

			if (!mega || !header.classList.contains('is-mega-open')) {
				setTriggerState(null)
				return
			}

			killMegaAnimation()

			const panel = activeMegaPanel

			if (immediate) {
				header.classList.remove('is-mega-open')

				mega.setAttribute('aria-hidden', 'true')

				gsap.set(mega, {
					height: 0,
					visibility: 'hidden',
					pointerEvents: 'none',
					overflow: 'hidden'
				})

				megaPanels.forEach(item => {
					gsap.set(item, {
						display: 'none',
						visibility: 'hidden',
						pointerEvents: 'none'
					})
				})

				setTriggerState(null)
				activeMegaPanel = null
				activeMegaTrigger = null

				hideOverlay()
				return
			}

			const currentHeight = mega.getBoundingClientRect().height

			gsap.set(mega, {
				height: currentHeight,
				overflow: 'hidden'
			})

			megaTimeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					header.classList.remove('is-mega-open')

					mega.setAttribute('aria-hidden', 'true')

					gsap.set(mega, {
						height: 0,
						visibility: 'hidden',
						pointerEvents: 'none',
						overflow: 'hidden'
					})

					megaPanels.forEach(item => {
						gsap.set(item, {
							display: 'none',
							visibility: 'hidden',
							pointerEvents: 'none'
						})
					})

					setTriggerState(null)

					activeMegaPanel = null
					activeMegaTrigger = null
					megaTimeline = null
				}
			})

			animatePanelOut(megaTimeline, panel, 0)

			megaTimeline.to(
				mega,
				{
					height: 0,
					duration: MEGA_CLOSE_DURATION,
					ease: 'power3.inOut'
				},
				0.08
			)

			hideOverlay()
		}

		/* ==========================================================
		   Mega hover
		   ========================================================== */

		const scheduleMegaOpen = trigger => {
			window.clearTimeout(megaCloseTimer)

			window.clearTimeout(megaOpenTimer)

			if (header.classList.contains('is-mega-open')) {
				openMegaMenu(trigger)
				return
			}

			megaOpenTimer = window.setTimeout(() => {
				openMegaMenu(trigger)
			}, MEGA_OPEN_DELAY)
		}

		const scheduleMegaClose = () => {
			window.clearTimeout(megaOpenTimer)

			window.clearTimeout(megaCloseTimer)

			megaCloseTimer = window.setTimeout(() => {
				const triggerHovered = Boolean(
					header.querySelector(`${SELECTORS.megaItem}:hover`)
				)

				const megaHovered = Boolean(mega?.matches(':hover'))

				if (triggerHovered || megaHovered) {
					return
				}

				closeMegaMenu()
			}, MEGA_CLOSE_DELAY)
		}

		const initMegaMenu = () => {
			header.querySelectorAll(SELECTORS.megaItem).forEach(item => {
				const trigger = item.querySelector(SELECTORS.megaTrigger)

				if (!trigger) {
					return
				}

				trigger.setAttribute('aria-haspopup', 'true')

				trigger.setAttribute('aria-expanded', 'false')

				item.addEventListener('mouseenter', () => {
					window.clearTimeout(megaCloseTimer)

					scheduleMegaOpen(trigger)
				})

				item.addEventListener('mouseleave', event => {
					const related = event.relatedTarget

					if (related instanceof Node && mega?.contains(related)) {
						return
					}

					scheduleMegaClose()
				})

				trigger.addEventListener('focus', () => {
					openMegaMenu(trigger)
				})
			})

			mega?.addEventListener('mouseenter', () => {
				window.clearTimeout(megaCloseTimer)
			})

			mega?.addEventListener('mouseleave', event => {
				const related = event.relatedTarget

				const goingToTrigger =
					related instanceof Element &&
					Boolean(related.closest(SELECTORS.megaItem))

				if (goingToTrigger) {
					return
				}

				scheduleMegaClose()
			})
		}

		/* ==========================================================
		   Mobile screens
		   ========================================================== */

		const getMobileScreen = screenId => {
			if (!mobileMenu || !screenId) {
				return null
			}

			return (
				Array.from(mobileMenu.querySelectorAll(SELECTORS.mobileScreen)).find(
					screen => {
						return screen.dataset.mobileScreen === screenId
					}
				) || null
			)
		}

		const getMobileScreenItems = screen => {
			if (!screen) {
				return []
			}

			if (screen.dataset.mobileScreen === 'root') {
				return [
					...screen.querySelectorAll(SELECTORS.mobileAccount),
					...screen.querySelectorAll(SELECTORS.mobileLanguage),
					...screen.querySelectorAll(SELECTORS.mobileCatalogItem),
					...screen.querySelectorAll(SELECTORS.mobileSecondaryItem)
				]
			}

			return Array.from(screen.querySelectorAll(SELECTORS.mobileLevelItem))
		}

		const updateMobileHeader = () => {
			if (!mobileMenu) {
				return
			}

			const currentScreenId =
				mobileScreenHistory[mobileScreenHistory.length - 1] || 'root'

			const currentScreen = getMobileScreen(currentScreenId)

			const isRoot = currentScreenId === 'root'

			mobileMenu.classList.toggle('is-nested', !isRoot)

			setHidden(mobileBackButton, isRoot)

			setHidden(mobileLevelTitle, isRoot)

			setHidden(mobileRootLogo, !isRoot)

			setHidden(mobileRootHeaderLeft, !isRoot)

			setHidden(mobileRootHeaderRight, !isRoot)

			setHidden(mobileNestedClose, isRoot)

			if (mobileLevelTitle) {
				mobileLevelTitle.textContent = isRoot
					? ''
					: currentScreen?.dataset.mobileScreenTitle || ''
			}
		}

		const activateMobileScreen = (screenId, direction = 'forward') => {
			if (!mobileMenu) {
				return
			}

			const nextScreen = getMobileScreen(screenId)

			if (!nextScreen) {
				return
			}

			const currentScreen = mobileMenu.querySelector(
				`${SELECTORS.mobileScreen}.is-active`
			)

			if (currentScreen === nextScreen) {
				updateMobileHeader()
				return
			}

			killMobileAnimation()

			const isForward = direction === 'forward'

			const currentItems = getMobileScreenItems(currentScreen)

			const nextItems = getMobileScreenItems(nextScreen)

			mobileIsAnimating = true

			/*
			 * Подготавливаем следующий экран.
			 */
			mobileMenu.querySelectorAll(SELECTORS.mobileScreen).forEach(screen => {
				if (screen !== currentScreen && screen !== nextScreen) {
					gsap.set(screen, {
						opacity: 0,
						xPercent: 100,
						visibility: 'hidden',
						pointerEvents: 'none'
					})

					screen.classList.remove('is-active')
				}
			})

			nextScreen.classList.add('is-active')

			gsap.set(nextScreen, {
				visibility: 'visible',
				pointerEvents: 'none',
				opacity: 0,
				xPercent: isForward ? 7 : -7
			})

			gsap.set(nextItems, {
				opacity: 0,
				y: 8
			})

			mobileScreenTimeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					if (currentScreen) {
						currentScreen.classList.remove(
							'is-active',
							'is-leaving-left',
							'is-leaving-right'
						)

						gsap.set(currentScreen, {
							opacity: 0,
							visibility: 'hidden',
							pointerEvents: 'none',
							xPercent: isForward ? -7 : 7
						})
					}

					gsap.set(nextScreen, {
						opacity: 1,
						xPercent: 0,
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					nextScreen.scrollTop = 0

					mobileIsAnimating = false
					mobileScreenTimeline = null
				}
			})

			if (currentScreen) {
				mobileScreenTimeline.to(
					currentItems,
					{
						opacity: 0,
						y: -3,
						duration: MOBILE_SCREEN_OUT_DURATION,
						stagger: {
							each: 0.008,
							from: 'end'
						},
						ease: 'power1.in'
					},
					0
				)

				mobileScreenTimeline.to(
					currentScreen,
					{
						opacity: 0,
						xPercent: isForward ? -5 : 5,
						duration: MOBILE_SCREEN_OUT_DURATION,
						ease: 'power1.in'
					},
					0
				)
			}

			/*
			 * Новый уровень начинает появляться,
			 * пока старый ещё заканчивает исчезать.
			 */
			mobileScreenTimeline.to(
				nextScreen,
				{
					opacity: 1,
					xPercent: 0,
					duration: MOBILE_SCREEN_IN_DURATION,
					ease: 'power3.out'
				},
				0.1
			)

			mobileScreenTimeline.to(
				nextItems,
				{
					opacity: 1,
					y: 0,
					duration: 0.32,
					stagger: MOBILE_ITEM_STAGGER,
					ease: 'power2.out'
				},
				0.14
			)

			updateMobileHeader()
		}

		const openMobileScreen = screenId => {
			if (!getMobileScreen(screenId)) {
				return
			}

			mobileScreenHistory.push(screenId)

			activateMobileScreen(screenId, 'forward')
		}

		const goBackMobileScreen = () => {
			if (mobileScreenHistory.length <= 1) {
				return
			}

			mobileScreenHistory.pop()

			const previousScreenId =
				mobileScreenHistory[mobileScreenHistory.length - 1] || 'root'

			activateMobileScreen(previousScreenId, 'back')
		}

		const resetMobileScreens = () => {
			if (!mobileMenu) {
				return
			}

			mobileScreenHistory = ['root']

			mobileMenu.querySelectorAll(SELECTORS.mobileScreen).forEach(screen => {
				screen.classList.remove(
					'is-active',
					'is-leaving-left',
					'is-leaving-right'
				)
			})

			getMobileScreen('root')?.classList.add('is-active')

			updateMobileHeader()
		}

		/* ==========================================================
		   Search
		   ========================================================== */

		const isSearchOpen = () => {
			return Boolean(search?.classList.contains('is-open'))
		}

		let pointerOpenedSearchButton = null
		let pointerOpenedSearchTimer = null
		let searchCloseTimer = null
		let mobileSearchBackTimer = null
		const mobileSearchBack = search?.querySelector(SELECTORS.searchClose)

		const finishSearchClose = () => {
			window.clearTimeout(searchCloseTimer)
			searchCloseTimer = null
			search.classList.remove('is-closing')
			header.classList.remove('is-search-closing')
		}

		const updateSearchTop = () => {
			if (!search) {
				return
			}

			if (window.innerWidth <= 560) {
				search.style.setProperty('--header-search-top', '0px')
				return
			}

			const headerBottom = Math.max(
				0,
				Math.round(header.getBoundingClientRect().bottom)
			)

			search.style.setProperty('--header-search-top', `${headerBottom}px`)
		}

		const openSearch = trigger => {
			if (!search || !searchInput) {
				console.warn(
					'Header search: search container or #head_search not found.'
				)

				return
			}

			finishSearchClose()
			saveFocus(trigger)

			closeMobileMenu({
				restore: false,
				immediate: true
			})

			closeMegaMenu({
				immediate: true
			})

			closeUserPanels()

			header.classList.remove('is-scrolling-down')

			if (Math.max(window.scrollY, 0) > getScrollThreshold()) {
				header.classList.add('is-scrolling-up')
			} else {
				header.classList.remove('is-scrolling-up')
			}

			updateSearchTop()
			search.classList.add('is-open')
			header.classList.add('is-search-open')

			if (mobileSearchBack && window.matchMedia('(max-width: 560px)').matches) {
				window.clearTimeout(mobileSearchBackTimer)
				mobileSearchBack.disabled = true
				mobileSearchBackTimer = window.setTimeout(() => {
					mobileSearchBack.disabled = false
				}, 2000)
			}

			search.setAttribute('aria-hidden', 'false')
			searchInput.focus({
				preventScroll: true
			})
			window.dispatchEvent(new Event('vn:header-search-opened'))

			header.querySelectorAll(SELECTORS.searchOpen).forEach(button => {
				button.setAttribute('aria-expanded', 'true')
				button.setAttribute(
					'aria-label',
					button.dataset.searchCloseLabel || 'Close search'
				)
			})

			syncBodyLock()

			window.requestAnimationFrame(() => {
				updateSearchTop()
				window.setTimeout(() => {
					if (isSearchOpen()) {
						updateSearchTop()
						searchInput.focus({
							preventScroll: true
						})
					}
				}, 260)

				searchInput.focus({
					preventScroll: true
				})
			})
		}

		const closeSearch = options => {
			const restore = options?.restore === true

			if (!search) {
				return
			}

			if (options?.immediate) finishSearchClose()
			if (!isSearchOpen()) return
			window.clearTimeout(mobileSearchBackTimer)
			if (mobileSearchBack) mobileSearchBack.disabled = false

			if (!options?.immediate && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				search.classList.add('is-closing')
				header.classList.add('is-search-closing')
				let closeDuration = 220
				if (window.matchMedia('(min-width: 992px)').matches) closeDuration = 420
				else if (window.matchMedia('(max-width: 560px)').matches) closeDuration = 360
				searchCloseTimer = window.setTimeout(finishSearchClose, closeDuration)
			}
			search.classList.remove('is-open')
			header.classList.remove('is-search-open')

			search.setAttribute('aria-hidden', 'true')

			header.querySelectorAll(SELECTORS.searchOpen).forEach(button => {
				button.setAttribute('aria-expanded', 'false')
				button.setAttribute(
					'aria-label',
					button.dataset.searchLabel || 'Search'
				)
			})

			syncBodyLock()

			if (restore) {
				restoreFocus()
			}
		}

		/* ==========================================================
		   Mobile open / close
		   ========================================================== */

		const closeMobileMenu = options => {
			const restore = options?.restore === true

			const immediate = options?.immediate === true

			if (!mobileMenu?.classList.contains('is-open')) {
				return
			}

			killMobileAnimation()

			const activeScreen = mobileMenu.querySelector(
				`${SELECTORS.mobileScreen}.is-active`
			)

			const activeItems = getMobileScreenItems(activeScreen)

			if (immediate) {
				mobileMenu.classList.remove('is-open')

				mobileMenu.setAttribute('aria-hidden', 'true')

				gsap.set(mobileMenu, {
					height: 0,
					opacity: 0,
					visibility: 'hidden',
					pointerEvents: 'none',
					overflow: 'hidden'
				})

				header.querySelectorAll(SELECTORS.mobileOpen).forEach(button => {
					button.setAttribute('aria-expanded', 'false')
				})

				resetMobileScreens()
				syncBodyLock()

				if (restore) {
					restoreFocus()
				}

				return
			}

			mobileIsAnimating = true

			mobileTimeline = gsap.timeline({
				defaults: {
					overwrite: true
				},
				onComplete: () => {
					mobileMenu.classList.remove('is-open')

					mobileMenu.setAttribute('aria-hidden', 'true')

					gsap.set(mobileMenu, {
						height: 0,
						opacity: 0,
						visibility: 'hidden',
						pointerEvents: 'none',
						overflow: 'hidden'
					})

					header.querySelectorAll(SELECTORS.mobileOpen).forEach(button => {
						button.setAttribute('aria-expanded', 'false')
					})

					resetMobileScreens()
					syncBodyLock()

					mobileIsAnimating = false
					mobileTimeline = null

					if (restore) {
						restoreFocus()
					}
				}
			})

			mobileTimeline.to(
				activeItems,
				{
					opacity: 0,
					y: -4,
					duration: 0.15,
					stagger: {
						each: 0.008,
						from: 'end'
					},
					ease: 'power1.in'
				},
				0
			)

			mobileTimeline.to(
				mobileMenu,
				{
					height: varMobileHeaderHeight(),
					duration: MOBILE_CLOSE_DURATION,
					ease: 'power3.inOut'
				},
				0.08
			)

			mobileTimeline.to(
				mobileMenu,
				{
					opacity: 0,
					duration: 0.12,
					ease: 'power1.in'
				},
				0.28
			)
		}

		const varMobileHeaderHeight = () => {
			const value = getComputedStyle(document.documentElement).getPropertyValue(
				'--header-mobile-height'
			)

			const parsed = Number.parseFloat(value)

			return Number.isFinite(parsed) ? parsed : 64
		}

		const openMobileMenu = trigger => {
			if (!mobileMenu) {
				return
			}

			saveFocus(trigger)

			closeSearch({
				restore: false,
				immediate: true
			})

			closeMegaMenu({
				immediate: true
			})

			closeUserPanels()
			killMobileAnimation()
			resetMobileScreens()

			const rootScreen = getMobileScreen('root')

			if (!rootScreen) {
				return
			}

			const account = rootScreen.querySelector(SELECTORS.mobileAccount)

			const language = rootScreen.querySelector(SELECTORS.mobileLanguage)

			const catalogItems = Array.from(
				rootScreen.querySelectorAll(SELECTORS.mobileCatalogItem)
			)

			const secondaryItems = Array.from(
				rootScreen.querySelectorAll(SELECTORS.mobileSecondaryItem)
			)

			const allRootItems = [
				account,
				language,
				...catalogItems,
				...secondaryItems
			].filter(Boolean)

			/*
			 * Сначала приводим все mobile screens
			 * к предсказуемому состоянию.
			 */
			mobileMenu.querySelectorAll(SELECTORS.mobileScreen).forEach(screen => {
				const isRoot = screen === rootScreen

				screen.classList.toggle('is-active', isRoot)

				gsap.set(screen, {
					display: 'block',
					opacity: isRoot ? 1 : 0,
					xPercent: isRoot ? 0 : 100,
					visibility: isRoot ? 'visible' : 'hidden',
					pointerEvents: 'none'
				})
			})

			mobileScreenHistory = ['root']
			updateMobileHeader()

			/*
			 * Открываем внешний контейнер.
			 */
			mobileMenu.classList.add('is-open')

			mobileMenu.setAttribute('aria-hidden', 'false')

			header.querySelectorAll(SELECTORS.mobileOpen).forEach(button => {
				button.setAttribute('aria-expanded', String(button === trigger))
			})

			syncBodyLock()

			gsap.set(mobileMenu, {
				display: 'flex',
				height: varMobileHeaderHeight(),
				opacity: 1,
				visibility: 'visible',
				pointerEvents: 'auto',
				overflow: 'hidden',
				y: 0
			})

			gsap.set(mobileHeader, {
				opacity: 1,
				visibility: 'visible'
			})

			gsap.set(mobileBody, {
				display: 'block',
				opacity: 1,
				visibility: 'visible'
			})

			gsap.set(rootScreen, {
				display: 'block',
				opacity: 1,
				xPercent: 0,
				visibility: 'visible',
				pointerEvents: 'none'
			})

			/*
			 * Важно: очищаем старые inline transforms,
			 * которые могли остаться после переходов.
			 */
			gsap.set(allRootItems, {
				clearProps: 'transform,opacity'
			})

			mobileIsAnimating = true

			mobileTimeline = gsap.timeline({
				defaults: {
					overwrite: 'auto'
				},
				onComplete: () => {
					gsap.set(mobileMenu, {
						height: '100dvh',
						overflow: 'hidden'
					})

					gsap.set(rootScreen, {
						opacity: 1,
						xPercent: 0,
						visibility: 'visible',
						pointerEvents: 'auto'
					})

					gsap.set(allRootItems, {
						opacity: 1,
						y: 0,
						visibility: 'visible'
					})

					mobileIsAnimating = false
					mobileTimeline = null
				}
			})

			/*
			 * Фаза 1 — расширение белого контейнера.
			 */
			mobileTimeline.to(
				mobileMenu,
				{
					height: '100dvh',
					duration: MOBILE_OPEN_DURATION,
					ease: 'power3.inOut'
				},
				0
			)

			/*
			 * Фаза 2 — профиль.
			 */
			if (account) {
				mobileTimeline.fromTo(
					account,
					{
						opacity: 0,
						y: 8,
						visibility: 'visible'
					},
					{
						opacity: 1,
						y: 0,
						duration: 0.32,
						ease: 'power2.out',
						immediateRender: false
					},
					0.08
				)
			}

			/*
			 * Фаза 3 — переключатель языка.
			 */
			if (language) {
				mobileTimeline.fromTo(
					language,
					{
						opacity: 0,
						y: 8,
						visibility: 'visible'
					},
					{
						opacity: 1,
						y: 0,
						duration: 0.32,
						ease: 'power2.out',
						immediateRender: false
					},
					0.11
				)
			}

			/*
			 * Фаза 4 — основные категории.
			 */
			if (catalogItems.length) {
				mobileTimeline.fromTo(
					catalogItems,
					{
						opacity: 0,
						y: 8,
						visibility: 'visible'
					},
					{
						opacity: 1,
						y: 0,
						duration: 0.34,
						stagger: MOBILE_ITEM_STAGGER,
						ease: 'power2.out',
						immediateRender: false
					},
					0.14
				)
			}

			/*
			 * Фаза 5 — второстепенные ссылки.
			 */
			if (secondaryItems.length) {
				mobileTimeline.fromTo(
					secondaryItems,
					{
						opacity: 0,
						y: 8,
						visibility: 'visible'
					},
					{
						opacity: 1,
						y: 0,
						duration: 0.3,
						stagger: 0.025,
						ease: 'power2.out',
						immediateRender: false
					},
					0.22
				)
			}

			window.setTimeout(() => {
				mobileMenu.querySelector(SELECTORS.mobileClose)?.focus({
					preventScroll: true
				})
			}, 180)
		}

		/* ==========================================================
		   Click delegation
		   ========================================================== */

		/*
		 * Open on pointerdown so the input receives focus during the user's
		 * original gesture (especially important for the mobile keyboard).
		 * Prevent the follow-up click from immediately toggling the panel closed.
		 */
		document.addEventListener('pointerdown', event => {
			const target = event.target

			if (!(target instanceof Element) || event.button !== 0) {
				return
			}

			const searchOpenButton = target.closest(SELECTORS.searchOpen)
			if (!searchOpenButton) {
				return
			}

			if (isSearchOpen()) {
				if (pointerOpenedSearchButton === searchOpenButton) {
					pointerOpenedSearchButton = null
					window.clearTimeout(pointerOpenedSearchTimer)
				}
				return
			}

			event.preventDefault()
			pointerOpenedSearchButton = searchOpenButton
			window.clearTimeout(pointerOpenedSearchTimer)
			pointerOpenedSearchTimer = window.setTimeout(() => {
				pointerOpenedSearchButton = null
			}, 750)

			openSearch(searchOpenButton)
		}, true)

		document.addEventListener('click', event => {
			const target = event.target

			if (!(target instanceof Element)) {
				return
			}

			const languageOpenButton = target.closest('[data-language-modal-open]')
			if (languageOpenButton && languageModal) {
				event.preventDefault()
				languageModalReturnFocus = languageOpenButton
				window.clearTimeout(languageModalCloseTimer)
				isLanguageModalClosing = false
				languageModal.classList.remove('is-closing')
				if (!languageModal.open) {
					languageModal.showModal()
				}
				syncBodyLock()
				languageModal.querySelector('[data-language-modal-close]')?.focus({
					preventScroll: true
				})
				return
			}

			if (target.closest('[data-language-modal-close]') && languageModal?.open) {
				event.preventDefault()
				closeLanguageModal()
				return
			}

			const catalogPage = target.closest('[data-mobile-catalog-page]')
			if (catalogPage) {
				const catalogOpenButton = target.closest('[data-mobile-catalog-open]')
				if (catalogOpenButton && catalogPage.contains(catalogOpenButton)) {
					event.preventDefault()
					const nextScreenId = catalogOpenButton.dataset.mobileCatalogOpen
					const nextScreen = Array.from(
						catalogPage.querySelectorAll('[data-mobile-catalog-screen]')
					).find(screen => screen.dataset.mobileCatalogScreen === nextScreenId)
					if (nextScreen) {
						const activeScreen = catalogPage.querySelector('[data-mobile-catalog-screen].is-active')
						const activeScreenId = activeScreen?.dataset.mobileCatalogScreen || 'root'
						if (mobileCatalogHistory[mobileCatalogHistory.length - 1] !== activeScreenId) {
							mobileCatalogHistory = [activeScreenId]
						}
						catalogPage.querySelectorAll('[data-mobile-catalog-screen]').forEach(screen => {
							screen.hidden = screen !== nextScreen
							screen.classList.toggle('is-active', screen === nextScreen)
						})
						if (mobileCatalogHistory[mobileCatalogHistory.length - 1] !== nextScreenId) {
							mobileCatalogHistory.push(nextScreenId)
						}
						const title = catalogPage.querySelector('[data-mobile-catalog-title]')
						const back = catalogPage.querySelector('[data-mobile-catalog-back]')
						const searchButton = catalogPage.querySelector('.mobile-catalog-page__search')
						catalogPage.classList.add('is-nested')
						if (title) title.textContent = catalogOpenButton.dataset.mobileCatalogScreenTitle || ''
						if (back) back.hidden = false
						if (searchButton) searchButton.hidden = true
						window.scrollTo({ top: 0, behavior: 'smooth' })
					}
					return
				}

				if (target.closest('[data-mobile-catalog-back]')) {
					event.preventDefault()
					const activeScreen = catalogPage.querySelector('[data-mobile-catalog-screen].is-active')
					const activeScreenId = activeScreen?.dataset.mobileCatalogScreen || 'root'
					if (mobileCatalogHistory[mobileCatalogHistory.length - 1] !== activeScreenId) {
						mobileCatalogHistory = [activeScreenId]
					}
					if (mobileCatalogHistory.length > 1) mobileCatalogHistory.pop()
					const screenId = mobileCatalogHistory[mobileCatalogHistory.length - 1] || 'root'
					const screen = Array.from(
						catalogPage.querySelectorAll('[data-mobile-catalog-screen]')
					).find(item => item.dataset.mobileCatalogScreen === screenId)
					if (screen) {
						catalogPage.querySelectorAll('[data-mobile-catalog-screen]').forEach(item => {
							item.hidden = item !== screen
							item.classList.toggle('is-active', item === screen)
						})
						const title = catalogPage.querySelector('[data-mobile-catalog-title]')
						const back = catalogPage.querySelector('[data-mobile-catalog-back]')
						const searchButton = catalogPage.querySelector('.mobile-catalog-page__search')
						catalogPage.classList.toggle('is-nested', screenId !== 'root')
						if (title) title.textContent = screenId === 'root'
							? title.dataset.rootTitle
							: screen.dataset.mobileCatalogScreenTitle || ''
						if (back) back.hidden = screenId === 'root'
						if (searchButton) searchButton.hidden = screenId !== 'root'
						window.scrollTo({ top: 0, behavior: 'smooth' })
					}
					return
				}
			}

			const mobileOpenButton = target.closest(SELECTORS.mobileOpen)

			if (mobileOpenButton) {
				event.preventDefault()
				openMobileMenu(mobileOpenButton)
				return
			}

			if (target.closest(SELECTORS.mobileClose)) {
				event.preventDefault()

				closeMobileMenu({
					restore: true
				})

				return
			}

			const mobileScreenButton = target.closest(SELECTORS.mobileScreenOpen)

			if (mobileScreenButton) {
				event.preventDefault()

				openMobileScreen(mobileScreenButton.dataset.mobileScreenOpen)

				return
			}

			if (target.closest(SELECTORS.mobileScreenBack)) {
				event.preventDefault()
				goBackMobileScreen()
				return
			}

			const searchOpenButton = target.closest(SELECTORS.searchOpen)

			if (searchOpenButton) {
				event.preventDefault()

				if (pointerOpenedSearchButton === searchOpenButton) {
					pointerOpenedSearchButton = null
					window.clearTimeout(pointerOpenedSearchTimer)
					searchInput.focus({
						preventScroll: true
					})
					return
				}

				if (isSearchOpen()) {
					if (mobileSearchBack?.disabled) return
					closeSearch({
						restore: true
					})
				} else {
					openSearch(searchOpenButton)
				}

				return
			}

			if (target.closest(SELECTORS.searchClose)) {
				event.preventDefault()

				closeSearch({
					restore: true
				})

				return
			}

			const userToggle = target.closest(SELECTORS.userToggle)

			if (userToggle) {
				event.preventDefault()

				toggleUserPanel(userToggle.closest(SELECTORS.user))
			}
		})

		languageModal?.addEventListener('click', event => {
			if (event.target === languageModal && languageModal.open) {
				closeLanguageModal()
			}
		})

		languageModal?.addEventListener('cancel', event => {
			event.preventDefault()
			closeLanguageModal()
		})

		languageModal?.addEventListener('close', () => {
			window.clearTimeout(languageModalCloseTimer)
			languageModal.classList.remove('is-closing')
			isLanguageModalClosing = false
			syncBodyLock()
			if (languageModalReturnFocus instanceof HTMLElement && document.contains(languageModalReturnFocus)) {
				languageModalReturnFocus.focus({ preventScroll: true })
			}
			languageModalReturnFocus = null
		})

		/* ==========================================================
		   Outside clicks
		   ========================================================== */

		document.addEventListener('click', event => {
			const target = event.target

			if (!(target instanceof Element)) {
				return
			}

			if (!target.closest(SELECTORS.user)) {
				closeUserPanels()
			}
		})

		overlay?.addEventListener('click', () => {
			closeMegaMenu()
		})

		/* ==========================================================
		   Keyboard
		   ========================================================== */

		document.addEventListener('keydown', event => {
			if (event.key !== 'Escape') {
				return
			}
			if (languageModal?.open) {
				return
			}
			if (isMobileMenuOpen()) {
				event.preventDefault()

				if (mobileScreenHistory.length > 1) {
					goBackMobileScreen()
				} else {
					closeMobileMenu({
						restore: true
					})
				}

				return
			}

			if (header.classList.contains('is-mega-open')) {
				event.preventDefault()
				closeMegaMenu()
				return
			}

			closeUserPanels()
		})

		/* ==========================================================
		   Scroll
		   ========================================================== */

		const updateHeaderScroll = () => {
			const currentScrollY = Math.max(window.scrollY, 0)

			const difference = currentScrollY - previousScrollY
			// Не прячем мобильный header раньше, чем прокрутится его место в layout.
			const scrollThreshold = getScrollThreshold()

			header.classList.toggle('_scroll', currentScrollY > scrollThreshold)

			if (currentScrollY <= scrollThreshold) {
				header.classList.remove('is-scrolling-down', 'is-scrolling-up')
				updateCatalogToolbarPastState(false)

				previousScrollY = currentScrollY

				scrollTicking = false
				return
			}

			if (isMobileMenuOpen()) {
				previousScrollY = currentScrollY
				scrollTicking = false
				return
			}

			const directionThreshold = isDesktop()
				? SCROLL_DIRECTION_THRESHOLD
				: MOBILE_SCROLL_DIRECTION_THRESHOLD

			if (Math.abs(difference) < directionThreshold) {
				scrollTicking = false
				return
			}

			const scrollingDown = difference > 0

			header.classList.toggle('is-scrolling-down', scrollingDown)

			header.classList.toggle('is-scrolling-up', !scrollingDown)
			updateCatalogToolbarPastState(!scrollingDown)

			if (scrollingDown) {
				closeMegaMenu()
				closeUserPanels()
			}

			previousScrollY = currentScrollY

			scrollTicking = false
		}

		window.addEventListener(
			'scroll',
			() => {
				if (scrollTicking) {
					return
				}

				scrollTicking = true

				window.requestAnimationFrame(updateHeaderScroll)
			},
			{
				passive: true
			}
		)

		/* ==========================================================
		   Resize
		   ========================================================== */

		window.addEventListener('resize', () => {
			window.clearTimeout(resizeTimer)

			resizeTimer = window.setTimeout(() => {
				if (isDesktop()) {
					closeMobileMenu({
						restore: false
					})
				} else {
					closeMegaMenu({
						immediate: true
					})

					closeUserPanels()
				}

				previousScrollY = Math.max(window.scrollY, 0)
				updateCatalogToolbarPastState(
					header.classList.contains('is-scrolling-up')
				)

				if (isSearchOpen()) {
					updateSearchTop()
				}
			}, 100)
		})

		/* ==========================================================
		   Init
		   ========================================================== */

		if (mega) {
			gsap.set(mega, {
				height: 0,
				visibility: 'hidden',
				pointerEvents: 'none',
				overflow: 'hidden'
			})
		}

		if (mobileMenu) {
			gsap.set(mobileMenu, {
				height: 0,
				opacity: 0,
				visibility: 'hidden',
				pointerEvents: 'none',
				overflow: 'hidden'
			})
		}

		if (mobileMenu) {
			const rootScreen = getMobileScreen('root')

			mobileMenu.querySelectorAll(SELECTORS.mobileScreen).forEach(screen => {
				const isRoot = screen === rootScreen

				gsap.set(screen, {
					display: 'block',
					opacity: isRoot ? 1 : 0,
					xPercent: isRoot ? 0 : 100,
					visibility: isRoot ? 'visible' : 'hidden',
					pointerEvents: 'none'
				})
			})

			if (rootScreen) {
				gsap.set(getMobileScreenItems(rootScreen), {
					opacity: 1,
					y: 0,
					visibility: 'visible'
				})
			}
		}

		megaPanels.forEach(panel => {
			gsap.set(panel, {
				display: 'none',
				visibility: 'hidden',
				pointerEvents: 'none',
				opacity: 0
			})
		})

		if (overlay) {
			gsap.set(overlay, {
				opacity: 0
			})
		}

		resetMobileScreens()
		initMegaMenu()
		updateHeaderScroll()
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initHeader, {
			once: true
		})
	} else {
		initHeader()
	}
})()
