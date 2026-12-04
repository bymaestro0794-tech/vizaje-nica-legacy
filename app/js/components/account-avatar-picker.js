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
    index = (index + direction + images.length) % images.length;
    stage.classList.add('is-changing');
    render();
    window.setTimeout(() => stage.classList.remove('is-changing'), 180);
  };

  openButton.addEventListener('click', () => {
    dialog.showModal();
    render();
  });

  dialog.querySelector('[data-account-avatar-close]')?.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  dialog.querySelector('.account-avatar-picker__content')?.addEventListener('click', (event) => {
    if (event.target.classList.contains('account-avatar-picker__content')) dialog.close();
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
