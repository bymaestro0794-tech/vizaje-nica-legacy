const stores = [
	{
		name: 'Malldova',
		address: 'str. Arborilor 21',
		image: '/app/b2b/img/stores/store-malldova.png'
	},
	{
		name: 'Port Mall',
		address: 'str. Mihai Sadoveanu 42/6',
		image: '/app/b2b/img/stores/store-port-mall.png'
	},
	{
		name: 'Oasis',
		address: 'str. Bogdan Voievod 1/C',
		image: '/app/b2b/img/stores/store-oasis.png'
	},
	{
		name: 'Sun City 1',
		address: 'str. Puskin 32',
		image: '/app/b2b/img/stores/store-sun-city-1.png'
	},
	{
		name: 'Unic',
		address: 'bul. Stefan cel Mare 8',
		image: '/app/b2b/img/stores/store-unic.png'
	},
	{
		name: 'Soiuz',
		address: 'str. Alecu Russo 1/5',
		image: '/app/b2b/img/stores/store-soiuz.png'
	}
]

function createCard(store, index) {
	const card = document.createElement('figure');
	card.className = 'card';
	card.setAttribute('role', 'group');
	card.setAttribute('aria-roledescription', 'slide');
	card.setAttribute('aria-label', `${index + 1} of ${stores.length}`);

	const image = new Image();
	image.loading = 'eager';
	image.fetchPriority = 'high';
	image.decoding = 'async';
	image.draggable = false;
	image.alt = `Vizaje-Nica store at ${store.name}`;
	image.src = store.image;

	const frame = document.createElement('div');
	frame.className = 'frame';
	const media = document.createElement('div');
	media.className = 'media';
	media.append(image);
	frame.append(media);

	const caption = document.createElement('figcaption');
	caption.className = 'caption';
	const address = document.createElement('span');
	address.className = 'eyebrow';
	address.textContent = store.address;
	const name = document.createElement('span');
	name.className = 'title';
	name.textContent = store.name;
	caption.append(address, name);
	card.append(frame, caption);
	return card;
}

export function initStores() {
	const track = document.getElementById('storesTrack');
	if (!track || track.childElementCount) return;

	track.append(...stores.map(createCard));
	if (typeof window.KeenSlider === 'function' && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
		track.classList.add('is-parallax');
		parallaxCarousel(track);
	}
}

function parallaxCarousel(scope = document) {
  const selector = "[data-parallax-carousel]";
  const roots = scope.matches?.(selector) ? [scope] : scope.querySelectorAll(selector);

  roots.forEach((root) => {
    root.parallaxCarouselCleanup?.();

    const cards = [...root.querySelectorAll(":scope > .card")];
    const media = cards.map((card) => card.querySelector(".media"));
    if (cards.length < 2 || media.some((layer) => !layer)) return;

    const styles = getComputedStyle(root);
    const gap = Number.parseFloat(styles.getPropertyValue("--gap")) || 0;
    const dragSpeed = Number.parseFloat(root.dataset.dragSpeed) || 0.502;
    const lineHeight = Number.parseFloat(styles.lineHeight) || 16;
    const dragGlide = 0.7;
    const wheelResponse = 130;
    const positions = [];
    const offsets = [];
    const events = new AbortController();
    let renderFrame = 0;
    let wheelRemaining = 0;
    let wheelTime = 0;
    let dragged = false;
    let travel = Number.parseFloat(styles.getPropertyValue("--parallax")) || 0;

    media.forEach((layer) => {
      const image = layer.querySelector("img");
      if (!image) return;

      const reveal = async () => {
        try {
          // Decode every card, including offscreen ones, before revealing pixels.
          await image.decode();
          if (!events.signal.aborted) image.setAttribute("data-ready", "");
        } catch {
          // Keep the placeholder; a later source load can retry decoding.
        }
      };

      image.addEventListener("load", reveal, { signal: events.signal });
      if (image.complete && image.naturalWidth > 0) reveal();
    });

    const stopWheel = () => {
      wheelRemaining = 0;
      wheelTime = 0;
    };

    const render = (instance) => {
      const details = instance.track.details;
      if (!details) return;

      let origin = 0;
      details.slides.forEach((slide, index) => {
        // Keen owns motion and looping; this callback only renders its geometry.
        const position = slide.distance * instance.size - origin;
        origin += slide.size * instance.size;
        if (positions[index] !== position) {
          positions[index] = position;
          cards[index].style.transform = `translate3d(${position}px, 0, 0)`;
        }

        if (slide.portion === 0) return;

        // Both distance and size are relative to the carousel width.
        const progress = Math.max(0, Math.min(1, (1 - slide.distance) / (1 + slide.size)));
        const offset = travel * progress;
        if (offsets[index] === offset) return;

        offsets[index] = offset;
        media[index].style.transform = `translate3d(${offset}px, 0, 0)`;
      });
    };

    const flush = (instance, time) => {
      if (wheelRemaining !== 0) {
        const elapsed = wheelTime ? Math.min(time - wheelTime, 64) : 1000 / 60;
        wheelTime = time;
        const step = Math.abs(wheelRemaining) < 0.1
          ? wheelRemaining
          : wheelRemaining * (1 - Math.exp(-elapsed / wheelResponse));
        wheelRemaining -= step;
        // Keep renderFrame set while track.add emits detailsChanged.
        const { position, min, max } = instance.track.details;
        const next = Math.min(max, Math.max(min, position + step / instance.size));
        instance.track.to(next);
        if (next === min || next === max) stopWheel();
      }

      render(instance);
      renderFrame = 0;
      if (wheelRemaining !== 0) {
        renderFrame = requestAnimationFrame((nextTime) => flush(instance, nextTime));
      } else {
        wheelTime = 0;
      }
    };

    const scheduleRender = (instance) => {
      // Render within Keen's inertia frame; coalesce raw pointer/wheel events.
      if (instance.animator.active) {
        cancelAnimationFrame(renderFrame);
        renderFrame = 0;
        render(instance);
      } else if (!renderFrame) {
        renderFrame = requestAnimationFrame((time) => flush(instance, time));
      }
    };

    const slider = new window.KeenSlider(root, {
      selector: cards,
      loop: false,
      mode: "free",
      dragSpeed,
      renderMode: "custom",
      slides: { perView: "auto", spacing: gap, origin: "auto" },
      created: scheduleRender,
      detailsChanged: scheduleRender,
      updated(instance) {
        stopWheel();
        travel = Number.parseFloat(getComputedStyle(root).getPropertyValue("--parallax")) || 0;
        scheduleRender(instance);
      },
      dragStarted() {
        stopWheel();
        dragged = false;
        root.setAttribute("data-dragging", "");
      },
      dragChecked() {
        dragged = true;
      },
      dragEnded(instance) {
        root.removeAttribute("data-dragging");
        if (!dragged) return;

        const velocity = instance.track.velocity();
        const speed = Math.abs(velocity);
        if (!speed) return;

        // Scale Keen's free-mode distance and duration together, keeping its ease.
        const decay = 147e-9 + speed / 1000;
        const { position, min, max } = instance.track.details;
        if (position < min || position > max) return;
        const distance = velocity * speed / decay * dragGlide;
        const boundedDistance = Math.min(max - position, Math.max(min - position, distance));
        if (!boundedDistance) return;
        instance.animator.start([{
          distance: boundedDistance,
          duration: 2 * speed / decay * dragGlide * Math.abs(boundedDistance / distance),
          easing: (progress) => 1 - (1 - progress) ** 3,
        }]);
      },
      animationStarted: stopWheel,
    });

    root.addEventListener("wheel", (event) => {
      if (event.defaultPrevented || event.ctrlKey || event.metaKey) return;
      if (root.hasAttribute("data-dragging") || !slider.track.details) return;

      const horizontal = Math.abs(event.deltaX) > Math.abs(event.deltaY);
      if (!horizontal) return;
      const delta = event.deltaX;
      if (!delta) return;
      const { position, min, max } = slider.track.details;
      const tolerance = 0.5 / slider.size;
      if (delta < 0 ? position <= min + tolerance : position >= max - tolerance) {
        stopWheel();
        return;
      }

      const unit = event.deltaMode === 1 ? lineHeight
        : event.deltaMode === 2 ? slider.size : 1;

      event.preventDefault();
      event.stopPropagation();
      slider.animator.stop();
      // Add wheel distance without restarting a tween or synthesizing a fling.
      wheelRemaining += delta * unit * dragSpeed;
      scheduleRender(slider);
    }, { passive: false, signal: events.signal });

    root.addEventListener("keydown", (event) => {
      if (event.target !== root || event.altKey || event.ctrlKey || event.metaKey) return;
      if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
      event.preventDefault();
      event.stopPropagation();
      stopWheel();
      event.key === "ArrowRight" ? slider.next() : slider.prev();
    }, { signal: events.signal });

    const stop = () => {
      stopWheel();
      slider.animator.stop();
      cancelAnimationFrame(renderFrame);
      renderFrame = 0;
    };
    const visibility = new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) stop();
    });
    const resize = new ResizeObserver(([entry]) => {
      const width = entry.contentRect.width;
      if (width > 0 && Math.abs(width - slider.size) > 0.5) slider.update();
    });

    document.addEventListener("visibilitychange", () => {
      if (document.hidden) stop();
    }, { signal: events.signal });

    visibility.observe(root);
    resize.observe(root);

    root.parallaxCarouselCleanup = () => {
      events.abort();
      visibility.disconnect();
      resize.disconnect();
      cancelAnimationFrame(renderFrame);
      stop();
      slider.destroy();
      cards.forEach((card) => card.style.removeProperty("transform"));
      media.forEach((layer) => layer.style.removeProperty("transform"));
      root.removeAttribute("data-dragging");
      delete root.parallaxCarouselCleanup;
    };
  });
}
