export function initVideo() {
	const video = document.querySelector("[data-lazy-video]");
	const source = video?.querySelector("source[data-src]");
	if (!source) return;

	const startPreview = () => {
		source.src = source.dataset.src;
		video.muted = true;
		video.play().catch(() => {
			// Keep the poster available if autoplay is blocked.
		});
	};

	if (!("IntersectionObserver" in window)) {
		startPreview();
		return;
	}

	const observer = new IntersectionObserver((entries) => {
		if (!entries.some((entry) => entry.isIntersecting)) return;
		observer.disconnect();
		startPreview();
	}, { rootMargin: "400px 0px" });

	observer.observe(video);
}
