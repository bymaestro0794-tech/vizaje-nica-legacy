document.querySelectorAll('[data-account-data-select]').forEach(select => {
	const summary = select.querySelector('summary')
	const value = select.querySelector('[data-account-data-value]')
	const form = select.closest('form')

	select.addEventListener('change', event => {
		if (!event.target.matches('input[name="request_type"]')) return
		value.textContent = event.target.nextElementSibling.textContent
		select.open = false
		summary.focus()
	})

	document.addEventListener('pointerdown', event => {
		if (select.open && !select.contains(event.target)) select.open = false
	})

	select.addEventListener('keydown', event => {
		if (event.key === 'Escape' && select.open) {
			select.open = false
			summary.focus()
		}
	})

	form.addEventListener('invalid', event => {
		if (event.target.name === 'request_type') select.open = true
	}, true)
})
