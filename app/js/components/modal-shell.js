(() => {
	'use strict'

	const shell = document.querySelector('[data-vn-modal]')
	if (!shell || typeof shell.showModal !== 'function') return

	const panel = shell.querySelector('[data-vn-modal-panel]')
	const body = shell.querySelector('[data-vn-modal-body]')
	const backdrop = shell.querySelector('[data-vn-modal-backdrop]')
	const closeButton = shell.querySelector('[data-vn-modal-close]')
	const mobile = window.matchMedia('(max-width: 767px)')
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')
	const page = document.documentElement
	let current = null
	let drag = null
	let ignoreHandleClickUntil = 0

	function open(content, { kind, onClose, trigger = document.activeElement }) {
		if (current || !content) return false
		const inner = content.querySelector('[role="dialog"]')
		if (!inner) return false

		const placeholder = document.createComment('modal content')
		content.before(placeholder)
		const labels = ['aria-label', 'aria-labelledby', 'aria-describedby']
		for (const label of labels) {
			if (inner.hasAttribute(label)) shell.setAttribute(label, inner.getAttribute(label))
		}
		inner.removeAttribute('role')
		inner.removeAttribute('aria-modal')
		const x = window.scrollX
		const y = window.scrollY
		const state = { content, inner, placeholder, trigger, onClose, x, y, labels, animations: [], sheet: mobile.matches }
		current = state
		shell.dataset.kind = kind
		inner.classList.add('vn-modal-content__panel')
		content.classList.add('is-open', 'vn-modal-content')
		content.hidden = false
		content.inert = false
		content.setAttribute('aria-hidden', 'false')
		body.append(content)
		body.scrollTop = 0
		page.classList.add('vn-modal-locked')
		shell.hidden = false
		shell.showModal()
		closeButton.focus({ preventScroll: true })

		if (reducedMotion.matches || typeof panel.animate !== 'function') return true
		const animate = (node, from, to, duration, delay, easing) => {
			state.animations.push(node.animate([from, to], { duration, delay, easing, fill: 'both' }))
		}
		const desktopEase = 'cubic-bezier(.645,.045,.355,1)'
		const sheetEase = 'cubic-bezier(.165,.84,.44,1)'
		animate(backdrop, { opacity: 0 }, { opacity: 1 }, state.sheet ? 180 : 400, 0, desktopEase)
		if (state.sheet) {
			animate(panel, { transform: 'translateY(100%)' }, { transform: 'none' }, 320, 30, sheetEase)
			const logo = content.querySelector('.welcome-offer__logo, .roulette-modal__logo')
			if (logo) animate(logo, { opacity: 0, transform: 'translateY(18px)' }, { opacity: 1, transform: 'none' }, 320, 60, sheetEase)
		} else {
			animate(panel, { opacity: 0, transform: 'scale(.95)' }, { opacity: 1, transform: 'none' }, 400, 0, desktopEase)
			animate(closeButton, { opacity: 0, transform: 'translateX(-12px)' }, { opacity: 1, transform: 'none' }, 300, 400, sheetEase)
		}
		return true
	}

	function close(content) {
		const state = current
		if (!state || state.content !== content) return Promise.resolve()
		if (state.closing) return state.closing

		const finish = () => {
			state.animations.forEach(animation => animation.cancel())
			panel.style.removeProperty('translate')
			shell.close()
			shell.hidden = true
			state.content.hidden = true
			state.content.inert = true
			state.content.setAttribute('aria-hidden', 'true')
			state.content.classList.remove('is-open', 'vn-modal-content')
			state.inner.classList.remove('vn-modal-content__panel')
			state.inner.setAttribute('role', 'dialog')
			state.inner.setAttribute('aria-modal', 'true')
			state.placeholder.replaceWith(state.content)
			state.labels.forEach(label => shell.removeAttribute(label))
			page.classList.remove('vn-modal-locked')
			window.scrollTo({ left: state.x, top: state.y, behavior: 'instant' })
			if (state.trigger instanceof HTMLElement && state.trigger.isConnected) {
				state.trigger.focus({ preventScroll: true })
			}
			current = null
		}

		state.closing = Promise.allSettled(state.animations.map(animation => {
			animation.reverse()
			if (state.sheet) animation.updatePlaybackRate(-1.5)
			return animation.finished
		})).then(finish)
		return state.closing
	}

	const requestClose = () => {
		if (!current || current.closing) return
		if (current.onClose) current.onClose()
		else close(current.content)
	}

	closeButton.addEventListener('click', event => {
		if (event.detail === 0 || performance.now() >= ignoreHandleClickUntil) requestClose()
	})
	backdrop.addEventListener('click', requestClose)
	shell.addEventListener('cancel', event => {
		event.preventDefault()
		requestClose()
	})
	shell.addEventListener('keydown', event => {
		if (event.key !== 'Tab') return
		const focusable = Array.from(shell.querySelectorAll('a[href], button, input, select, textarea, [tabindex]'))
			.filter(node => !node.disabled && node.tabIndex >= 0 && node.getClientRects().length)
		if (!focusable.length) return
		const first = focusable[0]
		const last = focusable[focusable.length - 1]
		if ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
			event.preventDefault()
			;(event.shiftKey ? last : first).focus({ preventScroll: true })
		}
	})
	closeButton.addEventListener('pointerdown', event => {
		if (!mobile.matches || event.button !== 0 || current?.closing) return
		drag = { id: event.pointerId, y: event.clientY, distance: 0 }
		closeButton.setPointerCapture(event.pointerId)
	})
	closeButton.addEventListener('pointermove', event => {
		if (drag?.id !== event.pointerId) return
		drag.distance = Math.max(0, event.clientY - drag.y)
		if (!reducedMotion.matches && drag.distance > 4) panel.style.translate = `0 ${drag.distance}px`
	})
	const endDrag = event => {
		if (drag?.id !== event.pointerId) return
		const shouldClose = event.type === 'pointerup' && drag.distance > 72
		if (drag.distance > 8) ignoreHandleClickUntil = performance.now() + 300
		drag = null
		if (shouldClose) requestClose()
		else panel.style.removeProperty('translate')
	}
	closeButton.addEventListener('pointerup', endDrag)
	closeButton.addEventListener('pointercancel', endDrag)

	window.VNModal = { open, close, isOpen: () => current !== null }
})()
