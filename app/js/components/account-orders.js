const accountOrders = document.querySelector('.page--account-orders [data-account-orders]')

if (accountOrders) {
	const buttons = accountOrders.querySelectorAll('[data-order-filter]')
	const orders = accountOrders.querySelectorAll('[data-order-status]')
	const empty = accountOrders.querySelector('[data-orders-empty]')

	function applyOrderFilter() {
		const active = accountOrders.querySelector('[data-order-filter][aria-pressed="true"]').dataset.orderFilter
		let hasVisibleOrders = false

		orders.forEach(order => {
			order.hidden = active !== 'all' && order.dataset.orderStatus !== active
			hasVisibleOrders ||= !order.hidden
		})

		empty.hidden = hasVisibleOrders
	}

	buttons.forEach(button => button.addEventListener('click', () => {
		buttons.forEach(filter => filter.setAttribute('aria-pressed', String(filter === button)))
		applyOrderFilter()
	}))
}
