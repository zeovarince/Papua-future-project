document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-partner-file]').forEach((input) => {
    input.addEventListener('change', () => {
      const label = input.parentElement?.querySelector('[data-partner-file-name]');
      if (!label) return;

      label.textContent = input.files?.[0]?.name || 'Belum ada file dipilih';
    });
  });
});
