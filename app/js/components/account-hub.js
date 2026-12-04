document.querySelectorAll('.account-hub').forEach(hub => {
	const products = hub.querySelector('[data-account-hub-products]')
	if (!products) return

	hub.querySelectorAll('[data-account-hub-slide]').forEach(button => {
		button.addEventListener('click', () => {
			const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
			products.scrollBy({
				left: products.clientWidth * Number(button.dataset.accountHubSlide),
				behavior: reducedMotion ? 'auto' : 'smooth'
			})
		})
	})
})
