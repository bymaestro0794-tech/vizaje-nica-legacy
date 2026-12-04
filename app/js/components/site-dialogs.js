(() => {
	'use strict'

	const manager = window.VNSiteDialogManager
	const dialogs = Array.from(document.querySelectorAll('[data-site-dialog]'))
	if (!dialogs.length || !manager) return

	dialogs.forEach(dialog => {
		const id = `campaign-${dialog.dataset.siteDialog}`
		const open = () => {
			if (manager.isDialogOpen()) return false
			return window.VNModal?.open(dialog, { kind: 'campaign', onClose: close }) === true
		}
		const close = () => {
			if (!dialog.classList.contains('is-open')) return
			manager.dismiss(id)
			window.VNModal.close(dialog)
		}

		dialog.addEventListener('click', event => {
			if (event.target.closest('[data-site-dialog-close], [data-site-dialog-action]')) close()
		})

		manager.requestAutoOpen(id, open, {
			delayMs: Number(dialog.dataset.delayMs) || 0,
			priority: 40 + Math.max(-100, Math.min(100, Number(dialog.dataset.priority) || 0)),
			ttlMs: 2 * 60 * 60 * 1000,
		})
	})
})()
