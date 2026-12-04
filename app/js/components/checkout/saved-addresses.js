document.querySelectorAll('[data-checkout-saved-address]').forEach(picker => {
	const address = picker.closest('[data-delivery-address]')
	const details = picker.querySelector('details')
	const trigger = details.querySelector('summary')
	const value = trigger.querySelector('span')
	const options = details.querySelector('.vn-checkout-address-picker__options')
	const sheet = picker.querySelector('.vn-checkout-address-sheet')
	const sheetPanel = sheet.querySelector('[role="dialog"]')
	const mobile = window.matchMedia('(max-width: 767px)')

	trigger.addEventListener('click', event => {
		if (!mobile.matches || !window.VNModal?.open(sheet, {
			kind: 'checkout-addresses',
			trigger,
			onClose: closeSheet
		})) return

		event.preventDefault()
		details.open = false
		sheetPanel.append(options)
	})

	async function closeSheet() {
		await window.VNModal.close(sheet)
		details.append(options)
	}

	options.addEventListener('click', event => {
		const option = event.target.closest('button[data-fields]')
		if (!option) return

		const fields = JSON.parse(option.dataset.fields)
		const inputs = [...address.querySelectorAll('input[name]')]
			.filter(input => Object.prototype.hasOwnProperty.call(fields, input.name))

		inputs.forEach(input => { input.value = fields[input.name] ?? '' })
		inputs.forEach(input => {
			input.dispatchEvent(new Event('input', { bubbles: true }))
			input.dispatchEvent(new Event('change', { bubbles: true }))
		})

		options.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false')
		option.setAttribute('aria-pressed', 'true')
		value.textContent = option.textContent.trim()
		trigger.classList.add('has-address')

		if (sheet.contains(options)) {
			void closeSheet()
		} else {
			details.open = false
			trigger.focus()
		}
	})

	document.addEventListener('click', event => {
		if (!details.contains(event.target)) details.open = false
	})
	details.addEventListener('keydown', event => {
		if (event.key === 'Escape' && details.open) {
			details.open = false
			trigger.focus()
		}
	})
})
