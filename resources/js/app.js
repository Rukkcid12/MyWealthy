import './bootstrap';

import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

// Bind sekali saja
document.addEventListener('DOMContentLoaded', () => {
  const btn   = document.getElementById('choosePhotoBtn');
  const input = document.getElementById('quickPhotoInput');
  const form  = document.getElementById('quickPhotoForm');

  if (btn && input && form) {
    btn.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
      if (input.files.length > 0) {
        form.submit();
      }
    });
  }
});
import './shell';
import './account';
