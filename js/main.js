/**
 * Ahmedabad PG Manager — Vanilla JavaScript Core
 * Responsive Nav, Dashboard Sidebar Toggle, Live Table Filters, 360 Viewer, Modal Dialogs
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Menu Toggle for Main Site Header
  const toggleBtn = document.getElementById('mobileToggle');
  const mainNav = document.getElementById('mainNav');
  if (toggleBtn && mainNav) {
    toggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      mainNav.classList.toggle('active');
      mainNav.classList.toggle('mobile-active');
      toggleBtn.classList.toggle('active');
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', (e) => {
      if (!mainNav.contains(e.target) && !toggleBtn.contains(e.target)) {
        mainNav.classList.remove('active');
        mainNav.classList.remove('mobile-active');
        toggleBtn.classList.remove('active');
      }
    });

    // Close mobile menu when a nav link is clicked
    mainNav.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        mainNav.classList.remove('active');
        mainNav.classList.remove('mobile-active');
        toggleBtn.classList.remove('active');
      });
    });
  }

  // 2. Mobile Dashboard Sidebar Toggle
  const dashSidebar = document.querySelector('.dashboard-sidebar');
  if (dashSidebar) {
    // Check if toggle button already exists; if not, create one in dash-header
    const dashHeader = document.querySelector('.dash-header');
    if (dashHeader && !document.getElementById('dashSidebarToggle')) {
      const sidebarBtn = document.createElement('button');
      sidebarBtn.id = 'dashSidebarToggle';
      sidebarBtn.type = 'button';
      sidebarBtn.className = 'btn btn-outline-sm dash-sidebar-toggle-btn';
      sidebarBtn.innerHTML = `
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
        <span>Portal Navigation</span>
      `;
      sidebarBtn.addEventListener('click', () => {
        dashSidebar.classList.toggle('mobile-open');
      });
      dashHeader.insertBefore(sidebarBtn, dashHeader.firstChild);
    }
  }

  // 3. Live Table Search (Filters rows on any .data-table with .table-search-input)
  const tableSearchInputs = document.querySelectorAll('.table-search-input');
  tableSearchInputs.forEach(input => {
    const targetTableId = input.getAttribute('data-table');
    const table = targetTableId ? document.getElementById(targetTableId) : input.closest('.table-wrapper')?.querySelector('table');
    if (table) {
      input.addEventListener('input', () => {
        const query = input.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
          const text = row.textContent.toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        });
      });
    }
  });

  // 4. Interactive Bed Selector for pg-details.php
  const bedButtons = document.querySelectorAll('.bed-select-btn');
  const selectedBedInput = document.getElementById('selectedBedId');
  const selectedBedLabel = document.getElementById('selectedBedDisplay');
  const submitBookingBtn = document.getElementById('submitBookingBtn');

  if (bedButtons.length > 0 && selectedBedInput) {
    bedButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        // Clear active class from siblings
        bedButtons.forEach(b => b.classList.remove('selected-bed'));
        
        // Select this bed
        btn.classList.add('selected-bed');
        const bedId = btn.getAttribute('data-bed-id');
        const bedName = btn.getAttribute('data-bed-name');
        const roomRent = btn.getAttribute('data-bed-rent');

        selectedBedInput.value = bedId;
        if (selectedBedLabel) {
          selectedBedLabel.innerHTML = `<strong>Selected Bed:</strong> ${bedName} <span class="rent-tag">₹${roomRent}/month</span>`;
        }
        if (submitBookingBtn) {
          submitBookingBtn.removeAttribute('disabled');
          submitBookingBtn.classList.remove('btn-disabled');
        }
      });
    });
  }

  // 5. 360 Virtual Tour Panorama Interactivity
  const panoContainers = document.querySelectorAll('.virtual-tour-360-stage');
  panoContainers.forEach(container => {
    let isDragging = false;
    let startX = 0;
    let currentX = 0;
    const panoImg = container.querySelector('.pano-360-image');
    if (!panoImg) return;

    container.addEventListener('mousedown', (e) => {
      isDragging = true;
      startX = e.clientX;
      container.style.cursor = 'grabbing';
    });

    window.addEventListener('mouseup', () => {
      if (isDragging) {
        isDragging = false;
        container.style.cursor = 'grab';
      }
    });

    window.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
      const deltaX = e.clientX - startX;
      currentX += deltaX * 0.5;
      startX = e.clientX;
      panoImg.style.transform = `translateX(${currentX % 1000}px)`;
    });

    // Touch support for mobile 360 dragging
    container.addEventListener('touchstart', (e) => {
      isDragging = true;
      startX = e.touches[0].clientX;
    }, { passive: true });

    window.addEventListener('touchend', () => {
      isDragging = false;
    });

    window.addEventListener('touchmove', (e) => {
      if (!isDragging) return;
      const deltaX = e.touches[0].clientX - startX;
      currentX += deltaX * 0.7;
      startX = e.touches[0].clientX;
      panoImg.style.transform = `translateX(${currentX % 1000}px)`;
    }, { passive: true });
  });

  // 6. Modal Open & Close Handler
  const modalTriggers = document.querySelectorAll('[data-modal-open]');
  modalTriggers.forEach(trigger => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      const modalId = trigger.getAttribute('data-modal-open');
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
      }
    });
  });

  const modalClosers = document.querySelectorAll('[data-modal-close], .modal-overlay');
  modalClosers.forEach(closer => {
    closer.addEventListener('click', (e) => {
      if (e.target === closer || closer.hasAttribute('data-modal-close')) {
        const modal = closer.closest('.modal-container') || document.querySelector('.modal-container.active');
        if (modal) {
          modal.classList.remove('active');
          document.body.style.overflow = '';
        }
      }
    });
  });

  // 7. Confirmation for Destructive Actions
  const confirmActions = document.querySelectorAll('[data-confirm]');
  confirmActions.forEach(element => {
    element.addEventListener('click', (e) => {
      const msg = element.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // 8. Auto-dismiss Flash Alerts
  const flashAlerts = document.querySelectorAll('.flash-alert');
  flashAlerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s ease';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }, 6000);
  });
});

// Helper for credential auto-fill on login page
function fillCreds(email, password) {
  const emailInput = document.getElementById('email');
  const passInput = document.getElementById('password');
  if (emailInput && passInput) {
    emailInput.value = email;
    passInput.value = password;
    emailInput.focus();
  }
}
