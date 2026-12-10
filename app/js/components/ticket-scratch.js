(function () {
function createCoverage(columns, rows, threshold) {
    const cells = new Uint8Array(columns * rows)
    let cleared = 0
    return {
        clear(x, y) {
            const index = y * columns + x
            if (cells[index]) return false
            cells[index] = 1
            cleared++
            return true
        },
        reset() { cells.fill(0); cleared = 0 },
        get ratio() { return cleared / cells.length },
        get complete() { return cleared >= Math.ceil(cells.length * threshold) },
    }
}

function mountScratchCard(card, options = {}) {
    const config = {
        revealThreshold: .55,
        brushSize: .095,
        foilTexture: .13,
        particleCount: 75,
        autoRevealDuration: 740,
        onProgress() {},
        onRevealStart() {},
        onRevealComplete() {},
        ...options,
    }
    const columns = 160
    const rows = 100
    const coverage = createCoverage(columns, rows, config.revealThreshold)
    const foil = card.querySelector('[data-ticket-scratch]')
    const flakes = card.querySelector('[data-ticket-flakes]')
    const ctx = foil.getContext('2d')
    const fx = flakes.getContext('2d')
    const reduced = matchMedia('(prefers-reduced-motion: reduce)')
    const listeners = new AbortController()
    const stamps = []
    let particles = []
    let width, height, pointer, lastPoint, frame = 0, previousTime
    let revealTime = null
    let state = 'idle'

    function setState(next) {
        state = card.dataset.state = next
    }


    function paintFoil() {
        ctx.globalCompositeOperation = 'source-over'
        const metal = ctx.createLinearGradient(0, 0, width, height)
        for (const [at, color] of [[0, '#680612'], [.26, '#870a17'], [.53, '#ab1422'], [.76, '#870a17'], [1, '#680612']]) {
            metal.addColorStop(at, color)
        }
        ctx.fillStyle = metal
        ctx.fillRect(0, 0, width, height)

        let seed = 149
        const random = () => {
            seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0
            return seed / 4294967296
        }
        for (let i = 0; i < 6500; i++) {
            const alpha = random() * config.foilTexture
            ctx.fillStyle = i % 2 ? 'rgba(255,255,255,' + alpha + ')' : 'rgba(48,39,25,' + alpha + ')'
            ctx.fillRect(random() * width, random() * height, 1 + random(), 1)
        }


        ctx.fillStyle = '#f4d691'
        ctx.textAlign = 'center'
        ctx.textBaseline = 'middle'
        ctx.font = '500 ' + Math.max(13, width * .04) + 'px Geist, sans-serif'
        ctx.fillText(foil.dataset.coatingTitle, width / 2, height * .73)
    }

    function brushPath(stamp) {
        const x = stamp.x * width
        const y = stamp.y * height
        ctx.beginPath()
        stamp.radii.forEach((radius, i) => {
            const angle = i * Math.PI / 6
            const px = x + Math.cos(angle) * radius * width
            const py = y + Math.sin(angle) * radius * height
            if (i === 0) ctx.moveTo(px, py)
            else ctx.lineTo(px, py)
        })
        ctx.closePath()
        return { x, y }
    }

    function erase(stamp, measure) {
        ctx.globalCompositeOperation = 'destination-out'
        const { x, y } = brushPath(stamp)
        ctx.fillStyle = '#000'
        ctx.fill()
        if (!measure) return false

        const radius = Math.max(...stamp.radii)
        const left = Math.max(0, Math.floor((stamp.x - radius) * columns))
        const right = Math.min(columns, Math.ceil((stamp.x + radius) * columns))
        const top = Math.max(0, Math.floor((stamp.y - radius) * rows))
        const bottom = Math.min(rows, Math.ceil((stamp.y + radius) * rows))
        let fresh = false
        for (let row = top; row < bottom; row++) {
            for (let col = left; col < right; col++) {
                if (ctx.isPointInPath((col + .5) * width / columns * foil.width / width,
                                      (row + .5) * height / rows * foil.height / height)) {
                    fresh = coverage.clear(col, row) || fresh
                }
            }
        }
        return fresh && { x, y }
    }

    function resize() {
        const bounds = card.getBoundingClientRect()
        if (!bounds.width || !bounds.height) return
        width = bounds.width
        height = bounds.height
        const dpr = Math.min(devicePixelRatio || 1, 2)
        for (const [layer, context] of [[foil, ctx], [flakes, fx]]) {
            layer.width = Math.round(width * dpr)
            layer.height = Math.round(height * dpr)
            context.setTransform(layer.width / width, 0, 0, layer.height / height, 0, 0)
        }
        if (state !== 'revealed') {
            paintFoil()
            for (const stamp of stamps) erase(stamp, false)
        }
    }

    function schedule() {
        if (!frame) frame = requestAnimationFrame(tick)
    }

    function emit(x, y) {
        if (reduced.matches || particles.length >= config.particleCount) return
        particles.push({
            x, y, vx: (Math.random() - .5) * 65, vy: -15 - Math.random() * 25,
            size: 1 + Math.random() * 3, angle: Math.random() * 6,
            age: 0, life: .25 + Math.random() * .45,
        })
        schedule()
    }

    function tick(now) {
        frame = 0
        const dt = Math.min((now - (previousTime ?? now)) / 1000, .032)
        previousTime = now
        fx.clearRect(0, 0, width, height)
        particles = particles.filter(p => p.age < p.life)
        for (const p of particles) {
            p.age += dt
            p.x += p.vx * dt
            p.y += p.vy * dt
            p.vy += 165 * dt
            p.angle += dt * 2
            fx.save()
            fx.translate(p.x, p.y)
            fx.rotate(p.angle)
            fx.globalAlpha = Math.max(0, 1 - p.age / p.life)
            fx.fillStyle = p.size > 2.5 ? '#c8ac78' : '#dfcaa0'
            fx.fillRect(0, 0, p.size, p.size * .45)
            fx.restore()
        }

        if (state === 'revealing') {
            revealTime ??= now
            const t = reduced.matches ? 1 : Math.min(1, (now - revealTime) / config.autoRevealDuration)
            const fade = t * t * (3 - 2 * t)
            foil.style.opacity = String(1 - fade)
            config.onProgress(coverage.ratio + (1 - coverage.ratio) * fade)
            if (t === 1) {
                ctx.clearRect(0, 0, width, height)
                setState('revealed')
                config.onRevealComplete()
            }
        }
        if (state === 'revealing' || particles.length) schedule()
        else previousTime = undefined
    }

    function stop() {
        const id = pointer
        pointer = undefined
        lastPoint = undefined
        if (id !== undefined && foil.hasPointerCapture(id)) foil.releasePointerCapture(id)
        if (state === 'scratching') setState('idle')
    }

    function reveal() {
        if (state === 'revealing' || state === 'revealed') return
        setState('revealing')
        stop()
        config.onRevealStart()
        schedule()
    }

    function scratch(event) {
        const bounds = foil.getBoundingClientRect()
        const next = {
            x: Math.min(1, Math.max(0, (event.clientX - bounds.left) / width)),
            y: Math.min(1, Math.max(0, (event.clientY - bounds.top) / height)),
        }
        const from = lastPoint || next
        const distance = Math.hypot((next.x - from.x) * width, (next.y - from.y) * height)
        const count = Math.max(1, Math.ceil(distance / (width * config.brushSize * .22)))
        for (let i = 1; i <= count; i++) {
            const t = i / count
            const stamp = { x: from.x + (next.x - from.x) * t, y: from.y + (next.y - from.y) * t,
                radii: Array.from({ length: 12 }, () => config.brushSize * (.44 + Math.random() * .12)) }
            stamps.push(stamp)
            const fresh = erase(stamp, true)
            if (fresh) emit(fresh.x, fresh.y)
            if (coverage.complete) {
                config.onProgress(coverage.ratio)
                reveal()
                return
            }
        }
        lastPoint = next
        config.onProgress(coverage.ratio)
    }

    function listen(target, type, handler) {
        target.addEventListener(type, handler, { signal: listeners.signal })
    }
    listen(foil, 'pointerdown', event => {
        if (!event.isPrimary || event.button !== 0 || state !== 'idle') return
        foil.setPointerCapture(event.pointerId)
        pointer = event.pointerId
        card.classList.add('has-started-scratch')
        setState('scratching')
        scratch(event)
    })
    listen(foil, 'pointermove', event => {
        if (state === 'scratching' && event.pointerId === pointer) scratch(event)
    })
    for (const type of ['pointerup', 'pointercancel', 'lostpointercapture']) {
        listen(foil, type, event => { if (event.pointerId === pointer) stop() })
    }
    listen(window, 'blur', stop)

    const observer = new ResizeObserver(resize)
    setState('idle')
    observer.observe(card)
    resize()
    return {
        reveal,
        reset() {
            stop()
            cancelAnimationFrame(frame)
            frame = 0
            previousTime = undefined
            revealTime = null
            setState('idle')
            coverage.reset()
            stamps.length = 0
            particles = []
            foil.style.opacity = ''
            resize()
            config.onProgress(0)
        },
        destroy() {
            stop()
            listeners.abort()
            observer.disconnect()
            cancelAnimationFrame(frame)
            stamps.length = 0
            particles = []
            foil.width = flakes.width = 0
        },
    }
}

	function copyCode() {
		if (!copyButton) return
		const code = copyButton.dataset.code || ''
		const copiedText = copyButton.dataset.copied || (root.lang === 'ro' ? 'Copiat' : 'Скопировано')
		const originalText = copyButton.textContent
		const finishCopy = function () {
			copyButton.textContent = copiedText
			copyButton.classList.add('is-copied')
			window.setTimeout(function () {
				copyButton.textContent = originalText
				copyButton.classList.remove('is-copied')
			}, 1800)
		}
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(code).then(finishCopy).catch(function () {})
		} else {
			const input = document.createElement('textarea')
			input.value = code
			input.setAttribute('readonly', '')
			input.style.position = 'fixed'
			input.style.opacity = '0'
			document.body.appendChild(input)
			input.select()
			try { document.execCommand('copy'); finishCopy() } catch (error) { /* Clipboard is optional. */ }
			input.remove()
		}
	}


const root = document.querySelector('[data-ticket-reveal]')
const reward = root?.querySelector('[data-ticket-reward]')
if (!reward?.querySelector('[data-ticket-scratch]')) return

const status = root.querySelector('[data-ticket-scratch-status]')
const controls = root.querySelector('[data-ticket-scratch-controls]')
const revealed = root.querySelector('[data-ticket-revealed]')
const actions = root.querySelector('[data-ticket-actions]')
const copyButton = root.querySelector('[data-ticket-copy]')
const saveButton = root.querySelector('[data-ticket-save]')
const authTrigger = root.querySelector('[data-ticket-auth-trigger]')
const saveNotice = document.getElementById('ticketRewardSaveNotice')
const openButton = root.querySelector('[data-ticket-reveal-all]')
const resetButton = root.querySelector('[data-ticket-reset]')
let rewardRequest
let revealedReward
let destroyed = false

function showSaveNotice(state) {
    const title = saveNotice.querySelector('h2')
    title.textContent = title.dataset[state]
    if (!saveNotice.open) saveNotice.showModal()
}

async function requestReward(saveAfterLogin = false) {
    const body = new URLSearchParams({
        ticket: root.dataset.ticketNumber,
        proof: root.dataset.ticketProof || '',
    })
    if (saveAfterLogin) body.set('save_after_login', '1')
    const response = await fetch(root.dataset.ticketRewardUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body,
    })
    const data = await response.json()
    if (!response.ok || !data.ok) throw new Error(data.message || '')
    return data
}

async function showReward() {
    try {
        const data = await rewardRequest
        if (destroyed) return
        revealedReward = data
        root.querySelector('[data-ticket-discount]').textContent = data.discount || '✦'
        const prizeCode = root.querySelector('[data-ticket-prize-code]')
        prizeCode.textContent = data.code
        prizeCode.hidden = false
        root.querySelector('.ticket-reveal__prize').removeAttribute('aria-hidden')
        copyButton.dataset.code = data.code
        reward.classList.add('is-unlocked')
        revealed.hidden = false
        revealed.querySelector('[data-ticket-saved]').hidden = !data.saved
        actions.hidden = false
        controls.hidden = true
        copyButton.focus({ preventScroll: true })
    } catch (error) {
        if (destroyed) return
        scratchCard.reset()
        openButton.disabled = resetButton.disabled = false
        controls.classList.add('has-message')
        status.textContent = error.message || status.dataset.error
    }
}

const scratchCard = mountScratchCard(reward, {
    revealThreshold: .30,
    onRevealStart() {
        openButton.disabled = resetButton.disabled = true
        controls.classList.add('has-message')
        status.textContent = status.dataset.loading
        rewardRequest = requestReward()
        rewardRequest.catch(() => {})
    },
    onRevealComplete: showReward,
})

openButton.addEventListener('click', scratchCard.reveal)
resetButton.addEventListener('click', () => {
    scratchCard.reset()
    reward.classList.remove('is-unlocked', 'has-started-scratch')
    root.querySelector('.ticket-reveal__prize').setAttribute('aria-hidden', 'true')
    openButton.hidden = false
    openButton.disabled = false
    controls.classList.remove('has-message')
    status.textContent = status.dataset.ready
})
copyButton.addEventListener('click', copyCode)
saveButton.addEventListener('click', async () => {
    if (!revealedReward) return
    if (revealedReward.authenticated) {
        showSaveNotice(revealedReward.saved ? 'saved' : 'unavailable')
        return
    }

    saveButton.disabled = true
    try {
        const data = await requestReward(true)
        if (data.authenticated) {
            revealedReward = data
            showSaveNotice(data.saved ? 'saved' : 'unavailable')
        } else if (data.queued && window.authDrawer) {
            authTrigger.click()
        } else {
            showSaveNotice('unavailable')
        }
    } catch {
        showSaveNotice('unavailable')
    } finally {
        saveButton.disabled = false
    }
})
window.addEventListener('pagehide', event => {
    if (!event.persisted) {
        destroyed = true
        scratchCard.destroy()
    }
})

})()
