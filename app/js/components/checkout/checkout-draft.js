const checkout = document.querySelector('form[data-checkout]')
const draftData = checkout?.querySelector('[data-checkout-draft-data]')
const draftToken = checkout?.elements.namedItem('checkout_draft_token')
const clearDraftButton = checkout?.querySelector('[data-checkout-draft-clear]')

if (draftData && draftToken && clearDraftButton) {
	const fields = JSON.parse(draftData.textContent)
	const fieldNames = [
		'name', 'surname', 'phone', 'email', 'city', 'address', 'house',
		'porch', 'apartament', 'floor', 'message', 'delivery', 'pay'
	]

	for (const name of fieldNames) {
		if (typeof fields[name] !== 'string') continue
		const control = checkout.elements.namedItem(name)
		if (control instanceof RadioNodeList) {
			const option = Array.from(control).find(input => input.value === fields[name] && !input.disabled)
			if (option) option.checked = true
		} else if (control) {
			control.value = fields[name]
		}
	}

	let timer
	let pending = Promise.resolve()
	let active = true

	function send(action, payload = new URLSearchParams()) {
		payload.set('checkout_draft_action', action)
		payload.set('checkout_draft_token', draftToken.value)
		return fetch(checkout.action, {
			method: 'POST',
			body: payload,
			credentials: 'same-origin',
			keepalive: true
		})
	}

	function save() {
		timer = undefined
		if (!active) return
		const payload = new URLSearchParams()
		for (const name of fieldNames) {
			const control = checkout.elements.namedItem(name)
			if (control && !control.disabled) payload.set(name, control.value)
		}
		pending = pending.then(async () => {
			if (!active) return
			const response = await send('save', payload)
			if (response.status === 409) active = false
		}).catch(() => {})
	}

	function scheduleSave(event) {
		if (!fieldNames.includes(event.target.name) && !event.target.matches('[data-checkout-phone-input]')) return
		window.clearTimeout(timer)
		timer = window.setTimeout(save, 350)
	}

	checkout.addEventListener('input', scheduleSave)
	checkout.addEventListener('change', scheduleSave)
	window.addEventListener('pagehide', () => {
		if (timer === undefined) return
		window.clearTimeout(timer)
		save()
	})
	checkout.addEventListener('submit', event => {
		if (event.defaultPrevented) return
		// The regular form POST also saves the final set of fields.
		queueMicrotask(() => {
			if (event.defaultPrevented) return
			window.clearTimeout(timer)
			timer = undefined
		})
	})
	clearDraftButton.addEventListener('click', async () => {
		active = false
		window.clearTimeout(timer)
		clearDraftButton.disabled = true
		try {
			await pending
			const response = await send('clear')
			if (response.ok || response.status === 409) {
				window.location.reload()
				return
			}
		} catch {
			// Leave the form available for another attempt.
		}
		active = true
		clearDraftButton.disabled = false
	})
}
