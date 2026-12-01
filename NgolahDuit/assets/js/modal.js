// Helper modal sederhana.
document.addEventListener('click', (event) => {
  if (event.target.matches('[data-modal-close]')) {
    const modal = event.target.closest('.modal');
    if (modal) modal.hidden = true;
  }
});
