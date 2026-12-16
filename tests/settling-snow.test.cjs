const { test } = require('node:test')
const assert = require('node:assert/strict')
const fs = require('node:fs')
const path = require('node:path')
const vm = require('node:vm')

const source = fs.readFileSync(path.join(__dirname, '../app/js/components/settling-snow.js'), 'utf8')

function environment ({ reduced = false, gsapAvailable = true } = {}) {
	function events () {
		const handlers = new Map()
		return {
			addEventListener (name, fn) { handlers.set(name, fn) },
			removeEventListener (name) { handlers.delete(name) },
			emit (name, event = {}) { if (handlers.has(name)) handlers.get(name)(event) },
			handlers
		}
	}
	const window = Object.assign(events(), { innerWidth: 1200, innerHeight: 800, devicePixelRatio: 2, scrollY: 0 })
	const motion = Object.assign(events(), { matches: reduced })
	const ticks = new Set()
	if (gsapAvailable) window.gsap = { ticker: { add: fn => ticks.add(fn), remove: fn => ticks.delete(fn) } }
	window.matchMedia = () => motion
	const frames = new Map()
	let frameId = 0
	window.requestAnimationFrame = fn => { frames.set(++frameId, fn); return frameId }
	window.cancelAnimationFrame = id => frames.delete(id)
	const classes = new Set()
	const layer = { classList: { add: x => classes.add(x), remove: x => classes.delete(x) }, appendChild (child) { this.child = child } }
	const arcs = []
	const ctx = {
		setTransform () {}, clearRect () {}, beginPath () {}, moveTo () {}, quadraticCurveTo () {},
		lineTo () {}, closePath () {}, fill () {}, stroke () {}, arc (...args) { arcs.push(args) }
	}
	const canvas = { setAttribute () {}, getContext: () => ctx, remove () { layer.child = null } }
	const surface = {
		tagName: 'A', classList: { contains: () => false },
		closest: () => null,
		getBoundingClientRect: () => ({ left: 100, right: 300, top: 200, bottom: 400, width: 200, height: 200 })
	}
	const document = Object.assign(events(), {
		hidden: false, body: {}, querySelector: selector => selector === '.vn-new-year-snow' ? layer : null,
		querySelectorAll: () => [surface], createElement: () => canvas
	})
	class MutationObserver { observe () {} disconnect () {} }
	vm.runInNewContext(source, { window, document, MutationObserver, performance: { now: () => 100 }, Math, Float32Array, Map, Set })
	return {
		window, document, motion, layer, classes, canvas, ticks, arcs,
		flush () { for (const [id, fn] of frames) { frames.delete(id); fn() } }
	}
}

test('GSAP drives snow and releases its resources on page exit', () => {
	const env = environment()
	assert.equal(env.classes.has('is-gsap-ready'), true)
	assert.equal(env.canvas.width, 1800)
	assert.equal(env.ticks.size, 1)
	env.flush()
	const tick = [...env.ticks][0]
	tick(0, 16)
	const firstY = env.arcs[0][1]
	env.arcs.length = 0
	tick(16, 16)
	assert.notEqual(env.arcs[0][1], firstY)
	env.window.emit('pagehide', { persisted: false })
	assert.equal(env.ticks.size, 0)
	assert.equal(env.classes.has('is-gsap-ready'), false)
	assert.equal(env.layer.child, null)
})

test('reduced motion and missing GSAP leave the CSS fallback enabled', () => {
	for (const options of [{ reduced: true }, { gsapAvailable: false }]) {
		const env = environment(options)
		assert.equal(env.classes.size, 0)
		assert.equal(env.ticks.size, 0)
		assert.equal(env.layer.child, undefined)
	}
})
