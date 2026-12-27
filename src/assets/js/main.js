document.addEventListener('error', (event) => {
  const image = event.target;
  if (!(image instanceof HTMLImageElement) || image.dataset.fallbackApplied) return;
  if (!image.closest('.service-card__image, .detail-layout, .map-popup, .admin-card')) return;
  image.dataset.fallbackApplied = 'true';
  image.hidden = true;
}, true);

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (!window.confirm(element.dataset.confirm || 'Bạn có chắc chắn muốn thực hiện thao tác này?')) event.preventDefault();
    });
  });
});