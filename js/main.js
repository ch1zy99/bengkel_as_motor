/**
 * Bengkel AS Motor - Global Responsive UI Actions
 * Handles dynamic hamburger menu injection, mobile sidebar toggles, 
 * backdrop overlays, and dynamic table responsive wrappers.
 */

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initMobileNav();
        initTableResponsive();
        initLogoutConfirm();
    });
} else {
    initMobileNav();
    initTableResponsive();
    initLogoutConfirm();
}

/**
 * Initialize Mobile Navigation Drawer & Hamburger Menu Trigger
 */
function initMobileNav() {
    const topBar = document.querySelector('.top-bar');
    const sidebar = document.querySelector('.sidebar');

    if (!topBar || !sidebar) return;

    // Check if toggle button already exists to prevent duplication
    let toggleBtn = document.querySelector('.mobile-toggle-btn');
    if (!toggleBtn) {
        toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'mobile-toggle-btn';
        toggleBtn.setAttribute('aria-label', 'Toggle Navigation Menu');
        toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';

        // Prepend toggle button to topbar (it will align nicely via flexbox)
        topBar.prepend(toggleBtn);
    }

    // Create backdrop element if it doesn't exist
    let backdrop = document.querySelector('.sidebar-backdrop');
    if (!backdrop) {
        backdrop = document.createElement('div');
        backdrop.className = 'sidebar-backdrop';
        document.body.appendChild(backdrop);
    }

    // Toggle Menu Function
    const toggleMenu = (show) => {
        const isCurrentlyOpen = sidebar.classList.contains('sidebar-open');
        const shouldOpen = typeof show === 'boolean' ? show : !isCurrentlyOpen;

        if (shouldOpen) {
            sidebar.classList.add('sidebar-open');
            toggleBtn.classList.add('active');
            toggleBtn.innerHTML = '<i class="fas fa-times"></i>';
            backdrop.classList.add('show');
            document.body.style.overflow = 'hidden'; // Prevent main page scrolling when sidebar is open
        } else {
            sidebar.classList.remove('sidebar-open');
            toggleBtn.classList.remove('active');
            toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
            backdrop.classList.remove('show');
            document.body.style.overflow = ''; // Restore scroll
        }
    };

    // Event listeners
    toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleMenu();
    });

    backdrop.addEventListener('click', () => {
        toggleMenu(false);
    });

    // Close mobile menu if window is resized to desktop width
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            toggleMenu(false);
        }
    });

    // Highlight Active Link in Sidebar with dynamic scroll-to-view if necessary
    const activeLink = sidebar.querySelector('.nav-item.active');
    if (activeLink) {
        activeLink.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
}

/**
 * Dynamically wraps .data-table in responsive container for smooth mobile viewing
 * and injects horizontal scroll cues on touch screens.
 */
function initTableResponsive() {
    const tables = document.querySelectorAll('.data-table');

    tables.forEach(table => {
        // Prevent wrapping if it's already wrapped
        if (table.parentElement.classList.contains('table-responsive')) {
            return;
        }

        // Create wrapping element
        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';

        // Insert wrapper before the table in DOM tree
        table.parentNode.insertBefore(wrapper, table);

        // Move table inside wrapper
        wrapper.appendChild(table);

        // Add visual cue for scrollable tables on small screens
        const addScrollCue = () => {
            const hasHorizontalScroll = wrapper.scrollWidth > wrapper.clientWidth;

            // Check if hint already exists
            let hint = wrapper.parentElement.querySelector('.table-scroll-hint');

            if (hasHorizontalScroll && window.innerWidth < 768) {
                if (!hint) {
                    hint = document.createElement('div');
                    hint.className = 'table-scroll-hint';
                    hint.innerHTML = '<i class="fas fa-arrows-left-right"></i> Geser tabel ke kanan/kiri untuk melihat kolom detail →';
                    wrapper.parentNode.insertBefore(hint, wrapper);
                }
            } else {
                if (hint) {
                    hint.remove();
                }
            }
        };

        // Run checks
        addScrollCue();
        window.addEventListener('resize', addScrollCue);

        // Touch indicator auto fade out on scroll
        wrapper.addEventListener('scroll', function onFirstScroll() {
            let hint = wrapper.parentElement.querySelector('.table-scroll-hint');
            if (hint) {
                hint.style.opacity = '0';
                hint.style.transition = 'opacity 0.5s ease';
                setTimeout(() => hint.remove(), 500);
            }
            wrapper.removeEventListener('scroll', onFirstScroll);
        });
    });
}

/**
 * Initialize Logout Confirmation Dialog
 */
function initLogoutConfirm() {
    document.addEventListener('click', (e) => {
        const logoutBtn = e.target.closest('.logout-btn');
        if (logoutBtn) {
            e.preventDefault();
            const logoutUrl = logoutBtn.getAttribute('href') || 'logout.php';
            showLogoutModal(logoutUrl);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const activeModal = document.querySelector('.logout-modal-overlay.active');
            if (activeModal) {
                closeLogoutModal(activeModal);
            }
        }
    });
}

/**
 * Create and show the premium logout confirmation modal dynamically
 * @param {string} logoutUrl 
 */
function showLogoutModal(logoutUrl) {
    // Check if modal already exists to prevent duplicate injections
    let modal = document.querySelector('.logout-modal-overlay');
    if (!modal) {
        modal = document.createElement('div');
        modal.className = 'logout-modal-overlay';
        modal.innerHTML = `
            <div class="logout-modal-card">
                <div class="logout-modal-icon">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <h3 class="logout-modal-title">Konfirmasi Keluar</h3>
                <p class="logout-modal-message">Apakah Anda yakin ingin keluar dari sistem Bengkel AS Motor?</p>
                <div class="logout-modal-buttons">
                    <button type="button" class="logout-modal-btn logout-modal-btn-cancel">Batal</button>
                    <a href="${logoutUrl}" class="logout-modal-btn logout-modal-btn-confirm">Ya, Keluar</a>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Cancel button action
        modal.querySelector('.logout-modal-btn-cancel').addEventListener('click', () => {
            closeLogoutModal(modal);
        });

        // Close when clicking overlay background
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeLogoutModal(modal);
            }
        });
    }

    // Trigger smooth fade-in and scale animation
    setTimeout(() => {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden'; // Lock background scrolling
    }, 10);
}

/**
 * Close and destroy the logout confirmation modal with transition
 * @param {HTMLElement} modal 
 */
function closeLogoutModal(modal) {
    modal.classList.remove('active');
    document.body.style.overflow = ''; // Restore background scrolling
    
    // Wait for the transition to end before removing from DOM
    setTimeout(() => {
        if (modal && modal.parentNode) {
            modal.parentNode.removeChild(modal);
        }
    }, 300);
}
