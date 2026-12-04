(() => {
  const dialog = document.querySelector('[data-account-avatar-picker]');
  const openButton = document.querySelector('[data-account-avatar-open]');
  if (!dialog || !openButton || typeof dialog.showModal !== 'function') return;

  const stage = dialog.querySelector('[data-account-avatar-stage]');
  const currentImage = dialog.querySelector('[data-account-avatar-image]');
  const currentFrame = dialog.querySelector('[data-account-avatar-current]');
  const previousImage = dialog.querySelector('[data-account-avatar-previous]');
  const nextImage = dialog.querySelector('[data-account-avatar-next]');
  const counter = dialog.querySelector('[data-account-avatar-count]');
  const valueInput = dialog.querySelector('[data-account-avatar-value]');
  const names = JSON.parse(stage?.dataset.avatarNames || '[]');
  const images = JSON.parse(stage?.dataset.avatarImages || '[]');
  if (!stage || !currentImage || !previousImage || !nextImage || !counter || !valueInput || !names.length || names.length !== images.length) return;

  let index = Number.parseInt(stage.dataset.avatarIndex || '0', 10);
  if (!Number.isInteger(index) || index < 0 || index >= images.length) index = 0;
  let touchStartX = null;
  let ignoreStepClickUntil = 0;
  let isTransitioning = false;
  let exitTimer = 0;
  let enterTimer = 0;
  const transitionClasses = [
    'is-leaving-next',
    'is-leaving-previous',
    'is-entering-next',
    'is-entering-previous',
  ];

  const render = () => {
    const previousIndex = (index + images.length - 1) % images.length;
    const nextIndex = (index + 1) % images.length;
    currentImage.src = images[index];
    currentImage.alt = '';
    currentFrame?.setAttribute('aria-label', names[index]);
    previousImage.src = images[previousIndex];
    previousImage.alt = '';
    nextImage.src = images[nextIndex];
    nextImage.alt = '';
    counter.value = `${index + 1}/${images.length}`;
    counter.textContent = `${index + 1}/${images.length}`;
    valueInput.value = String(index + 1);
    stage.dataset.avatarIndex = String(index);
  };

  const move = (direction) => {
    if (isTransitioning) return;
    const nextIndex = (index + direction + images.length) % images.length;
    if (nextIndex === index) return;

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      index = nextIndex;
      render();
      return;
    }

    isTransitioning = true;
    const directionName = direction > 0 ? 'next' : 'previous';
    stage.classList.add(`is-leaving-${directionName}`);
    exitTimer = window.setTimeout(() => {
      index = nextIndex;
      render();
      stage.classList.remove(`is-leaving-${directionName}`);
      stage.classList.add(`is-entering-${directionName}`);
      enterTimer = window.setTimeout(() => {
        stage.classList.remove(`is-entering-${directionName}`);
        isTransitioning = false;
      }, 260);
    }, 180);
  };

  openButton.addEventListener('click', () => {
    dialog.showModal();
    render();
  });

  dialog.querySelector('[data-account-avatar-close]')?.addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    window.clearTimeout(exitTimer);
    window.clearTimeout(enterTimer);
    stage.classList.remove(...transitionClasses);
    isTransitioning = false;
  });

  dialog.querySelectorAll('[data-account-avatar-step]').forEach((button) => {
    button.addEventListener('click', () => {
      if (Date.now() < ignoreStepClickUntil) return;
      move(Number(button.dataset.accountAvatarStep) || 1);
    });
  });

  stage.addEventListener('pointerdown', (event) => {
    if (window.matchMedia('(max-width: 767px)').matches) touchStartX = event.clientX;
  });
  stage.addEventListener('pointerup', (event) => {
    if (touchStartX === null) return;
    const delta = event.clientX - touchStartX;
    touchStartX = null;
    if (Math.abs(delta) < 45) return;
    ignoreStepClickUntil = Date.now() + 400;
    move(delta < 0 ? 1 : -1);
  });
  stage.addEventListener('pointercancel', () => { touchStartX = null; });

  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowRight') {
      event.preventDefault();
      move(1);
    } else if (event.key === 'ArrowLeft') {
      event.preventDefault();
      move(-1);
    }
  });

  render();
})();
