/**
 * Interaksi UI global, dukungan input RFID Keyboard-Wedge, modal konfirmasi, dan fallback chart offline.
 */
document.addEventListener('DOMContentLoaded', () => {
  // Transparansi navbar landing page saat di-scroll agar menyatu dengan halaman
  const mainNavbar = document.getElementById('mainNavbar');
  if (mainNavbar) {
    const syncNavbar = () => {
      if (window.scrollY > 12) {
        mainNavbar.classList.remove('bg-transparent');
        mainNavbar.classList.add('bg-white/65', 'backdrop-blur-xl', 'shadow-sm', 'border-b', 'border-slate-200/50');
      } else {
        mainNavbar.classList.add('bg-transparent');
        mainNavbar.classList.remove('bg-white/65', 'backdrop-blur-xl', 'shadow-sm', 'border-b', 'border-slate-200/50');
      }
    };
    syncNavbar();
    window.addEventListener('scroll', syncNavbar, { passive: true });
  }

  // Auto-dismiss flash banner setelah 6 detik (kecuali alert error penting)
  const flashEl = document.querySelector('[data-flash-autoclose="true"]');
  if (flashEl) {
    setTimeout(() => {
      flashEl.classList.add('opacity-0', 'transition-opacity', 'duration-500');
      setTimeout(() => flashEl.remove(), 500);
    }, 6000);
  }

  // Toggle sidebar mobile pada panel admin
  const sidebarBtn = document.getElementById('mobileSidebarToggle');
  const sidebarEl = document.getElementById('adminSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');

  if (sidebarBtn && sidebarEl && sidebarBackdrop) {
    const toggleSidebar = (open) => {
      if (open) {
        sidebarEl.classList.remove('-translate-x-full');
        sidebarBackdrop.classList.remove('hidden');
      } else {
        sidebarEl.classList.add('-translate-x-full');
        sidebarBackdrop.classList.add('hidden');
      }
    };

    sidebarBtn.addEventListener('click', () => {
      const isClosed = sidebarEl.classList.contains('-translate-x-full');
      toggleSidebar(isClosed);
    });

    sidebarBackdrop.addEventListener('click', () => toggleSidebar(false));
  }

  // Fokus otomatis dan normalisasi input RFID Keyboard-Wedge
  const rfidInputs = document.querySelectorAll('[data-rfid-input="true"]');
  rfidInputs.forEach((input) => {
    const keepFocus = input.dataset.keepFocus === 'true';
    if (document.activeElement === document.body || keepFocus) {
      input.focus();
    }

    input.addEventListener('input', () => {
      const pos = input.selectionStart;
      input.value = input.value.toUpperCase().replace(/\s+/g, '');
      if (typeof pos === 'number') {
        input.setSelectionRange(pos, pos);
      }
    });

    if (keepFocus) {
      document.addEventListener('click', (evt) => {
        const tag = evt.target && evt.target.tagName;
        if (!['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'A', 'LABEL'].includes(tag)) {
          input.focus();
        }
      });
    }
  });
});

/**
 * Helper untuk merender chart Chart.js atau fallback bar HTML bila offline.
 */
window.EvotingCharts = {
  renderBarOrDoughnut(canvasId, fallbackId, config) {
    const canvas = document.getElementById(canvasId);
    const fallback = document.getElementById(fallbackId);
    if (!canvas) return;

    if (typeof window.Chart !== 'undefined') {
      new window.Chart(canvas.getContext('2d'), config);
      return;
    }

    // Fallback offline jika CDN Chart.js tidak tersedia
    canvas.classList.add('hidden');
    if (fallback) {
      fallback.classList.remove('hidden');
    }
  }
};
