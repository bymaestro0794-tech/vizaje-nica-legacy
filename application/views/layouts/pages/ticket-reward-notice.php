<?php
$isTicketNoticeRo = $lclang === 'ro';
$ticketNotice = $ticket_reward_save_notice ?? '';
?>
<dialog id="ticketRewardSaveNotice" class="ticket-reward-notice" aria-labelledby="ticketRewardSaveTitle">
    <button class="ticket-reward-notice__handle" type="button"
        aria-label="<?= $isTicketNoticeRo ? 'Închide' : 'Закрыть' ?>"></button>
    <h2 id="ticketRewardSaveTitle"
        data-saved="<?= $isTicketNoticeRo ? 'Cod salvat în profil' : 'Промокод сохранён в профиле' ?>"
        data-unavailable="<?= $isTicketNoticeRo ? 'Codul nu poate fi salvat momentan' : 'Пока не удалось сохранить промокод' ?>"></h2>
    <p>WISH15 · −15%</p>
    <form method="dialog">
        <button class="ticket-reward-notice__close" type="submit" autofocus><?= $isTicketNoticeRo ? 'Închide' : 'Закрыть' ?></button>
    </form>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('ticketRewardSaveNotice')
        const handle = dialog.querySelector('.ticket-reward-notice__handle')
        const mobile = matchMedia('(max-width: 767px)')
        const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)')
        let closing = false
        let dragStart = null
        let dragOffset = 0
        let dragged = false

        function closeNotice() {
            if (!dialog.open || closing) return
            closing = true
            dialog.classList.add('is-closing')
            const finish = () => {
                dialog.close()
                dialog.style.transform = ''
                dialog.classList.remove('is-closing')
                closing = false
            }
            if (reducedMotion.matches || !dialog.animate) {
                finish()
                return
            }
            const from = getComputedStyle(dialog)
            const exit = dialog.animate(
                mobile.matches
                    ? [{ transform: from.transform }, { transform: 'translateY(100%)' }]
                    : [{ opacity: from.opacity }, { opacity: 0 }],
                { duration: 260, easing: 'cubic-bezier(.4, 0, 1, 1)', fill: 'forwards' }
            )
            exit.finished.then(() => { finish(); exit.cancel() }, finish)
        }

        function outside(event) {
            const rect = dialog.getBoundingClientRect()
            return event.clientX < rect.left || event.clientX > rect.right
                || event.clientY < rect.top || event.clientY > rect.bottom
        }

        let downOnBackdrop = false
        dialog.addEventListener('pointerdown', event => {
            downOnBackdrop = event.target === dialog && outside(event)
        })
        dialog.addEventListener('click', event => {
            if (downOnBackdrop && event.target === dialog && outside(event)) closeNotice()
            downOnBackdrop = false
        })
        for (const event of ['submit', 'cancel']) {
            dialog.addEventListener(event, e => { e.preventDefault(); closeNotice() })
        }
        handle.addEventListener('click', event => {
            if (event.detail === 0 || !dragged) closeNotice()
        })
        handle.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.button !== 0 || closing) return
            dragStart = event.clientY
            dragOffset = 0
            dragged = false
            handle.setPointerCapture(event.pointerId)
        })
        handle.addEventListener('pointermove', event => {
            if (dragStart === null || !handle.hasPointerCapture(event.pointerId)) return
            dragOffset = Math.max(0, event.clientY - dragStart)
            if (dragOffset > 6) dragged = true
            dialog.style.transform = 'translateY(' + dragOffset + 'px)'
        })
        handle.addEventListener('pointerup', () => {
            if (dragOffset >= 48) closeNotice()
            else dialog.style.transform = ''
            dragStart = null
            dragOffset = 0
        })
        handle.addEventListener('pointercancel', () => {
            dragStart = null
            dragOffset = 0
            if (!closing) dialog.style.transform = ''
        })

        const notice = <?= json_encode($ticketNotice) ?>
        if (notice) {
            document.addEventListener('DOMContentLoaded', () => {
                const title = dialog.querySelector('h2')
                title.textContent = title.dataset[notice]
                dialog.showModal()
            }, { once: true })
        }
    })()
</script>
