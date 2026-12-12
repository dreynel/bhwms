/**
 * =====================================================================
 * Native PHP Single Page Application (SPA) Dynamic Router
 * BHWMS - Barangay Health Worker Management System
 * =====================================================================
 * Dynamically loads and updates content inside index.php container
 * without full page reloads, supporting browser history and scripts.
 * =====================================================================
 */

(function () {
    'use strict';

    // Prevent duplicate initializations if script is loaded multiple times
    if (window.__BHWMS_SPA_ROUTER_INITIALIZED__) {
        return;
    }
    window.__BHWMS_SPA_ROUTER_INITIALIZED__ = true;

    const CONTAINER_ID = 'app-dynamic-container';
    const PROGRESS_BAR_ID = 'spa-progress-bar';
    const SCROLL_CONTAINER_ID = 'spa-main-scroll';

    // Track active request to allow cancelling if new click occurs
    let activeController = null;

    /**
     * Shows and animates the top loading progress bar
     */
    function showProgress(percent) {
        const bar = document.getElementById(PROGRESS_BAR_ID);
        if (!bar) return;
        bar.style.opacity = '1';
        bar.style.width = percent + '%';
    }

    /**
     * Hides the top loading progress bar
     */
    function hideProgress() {
        const bar = document.getElementById(PROGRESS_BAR_ID);
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => {
                bar.style.width = '0%';
            }, 300);
        }, 200);
    }

    /**
     * Closes the mobile sidebar drawer safely across Alpine & Vanilla DOM
     */
    function closeSidebar() {
        const sidebar = document.getElementById('spa-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
        }
        if (backdrop) {
            backdrop.style.display = 'none';
        }
        // Sync Alpine state if present
        const alpineEl = document.querySelector('[x-data]');
        if (alpineEl && window.Alpine && typeof window.Alpine.$data === 'function') {
            try {
                const data = window.Alpine.$data(alpineEl);
                if (data && 'sidebarOpen' in data) {
                    data.sidebarOpen = false;
                }
            } catch (e) {}
        }
    }

    /**
     * Toggles the mobile sidebar drawer safely
     */
    function toggleSidebar() {
        const sidebar = document.getElementById('spa-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (!sidebar) return;

        const isOpen = sidebar.classList.contains('translate-x-0');
        if (isOpen) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
            if (backdrop) backdrop.style.display = 'none';
        } else {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            if (backdrop) backdrop.style.display = 'block';
        }

        // Sync Alpine state if present
        const alpineEl = document.querySelector('[x-data]');
        if (alpineEl && window.Alpine && typeof window.Alpine.$data === 'function') {
            try {
                const data = window.Alpine.$data(alpineEl);
                if (data && 'sidebarOpen' in data) {
                    data.sidebarOpen = !isOpen;
                }
            } catch (e) {}
        }
    }

    /**
     * Toggles the user profile menu dropdown safely
     */
    function toggleProfileMenu() {
        const menu = document.querySelector('[data-profile-menu]');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.classList.contains('hidden') || getComputedStyle(menu).display === 'none';
        menu.style.display = isHidden ? 'block' : 'none';
    }

    /**
     * Closes the user profile menu dropdown safely
     */
    function closeProfileMenu() {
        const menu = document.querySelector('[data-profile-menu]');
        if (menu) {
            menu.style.display = 'none';
        }
    }

    /**
     * Updates sidebar active navigation state based on active nav identifier
     */
    function updateSidebarActive(activeNavId) {
        if (!activeNavId) return;

        const links = document.querySelectorAll('#spa-sidebar .spa-nav-link');
        links.forEach((link) => {
            const navId = link.getAttribute('data-nav-id');
            const icon = link.querySelector('i');

            if (navId === activeNavId) {
                link.classList.add('active-item');
                if (icon) {
                    icon.classList.remove('text-emerald-400');
                    icon.classList.add('text-amber-300');
                }
            } else {
                link.classList.remove('active-item');
                if (icon) {
                    icon.classList.remove('text-amber-300');
                    icon.classList.add('text-emerald-400');
                }
            }
        });
    }

    /**
     * Safely tears down previous chart, modal and map instances before injecting new DOM
     */
    function teardownInstances() {
        // Clean up Bootstrap modals and backdrops
        document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');

        if (window.bootstrap && window.bootstrap.Modal) {
            document.querySelectorAll('.modal').forEach(m => {
                try {
                    const instance = window.bootstrap.Modal.getInstance(m);
                    if (instance) {
                        instance.hide();
                        instance.dispose();
                    }
                } catch (e) {}
            });
        }

        // Destroy existing Leaflet maps if present
        if (window.mapInstance && typeof window.mapInstance.remove === 'function') {
            try {
                window.mapInstance.remove();
            } catch (e) {
                console.warn('Map cleanup notice:', e);
            }
            window.mapInstance = null;
        }

        // Destroy Chart.js instances if present
        if (window.Chart && typeof window.Chart.getChart === 'function') {
            try {
                const canvases = document.querySelectorAll('canvas');
                canvases.forEach(canvas => {
                    const chart = window.Chart.getChart(canvas);
                    if (chart) chart.destroy();
                });
            } catch (e) {
                console.warn('Chart cleanup notice:', e);
            }
        }
    }

    /**
     * Re-executes script tags present in injected HTML
     */
    function executeScripts(container) {
        const scripts = container.querySelectorAll('script');
        scripts.forEach((oldScript) => {
            try {
                const newScript = document.createElement('script');
                // Copy attributes
                Array.from(oldScript.attributes).forEach(attr => {
                    newScript.setAttribute(attr.name, attr.value);
                });
                // Copy inline script text
                newScript.textContent = oldScript.textContent;

                // Replace script to force execution
                oldScript.parentNode.replaceChild(newScript, oldScript);
            } catch (scriptErr) {
                console.error('SPA script execution notice:', scriptErr);
            }
        });

        // Trigger custom page loaded event for modules
        try {
            document.dispatchEvent(new CustomEvent('bhwms:page-loaded'));
        } catch (e) {
            console.warn('Page-loaded event notice:', e);
        }
    }

    /**
     * Re-initializes Alpine.js on the dynamic container
     */
    function reinitAlpine(container) {
        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            try {
                window.Alpine.initTree(container);
            } catch (err) {
                console.warn('Alpine.js initTree notice:', err);
            }
        }
    }

    /**
     * Smoothly loads a page URL via AJAX and injects into dynamic container
     */
    async function loadPage(url, pushState = true) {
        const container = document.getElementById(CONTAINER_ID);
        if (!container) {
            window.location.href = url;
            return;
        }

        // Auto close mobile drawer and dropdown when navigation starts
        closeSidebar();
        closeProfileMenu();

        // Cancel previous pending request if any
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        try {
            showProgress(35);
            container.style.opacity = '0.6';

            const response = await fetch(url, {
                method: 'GET',
                signal: activeController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': '1',
                },
            });

            showProgress(75);

            if (!response.ok && response.status !== 302) {
                throw new Error(`HTTP Error: ${response.status}`);
            }

            const rawHtml = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(rawHtml, 'text/html');

            // Find page fragment or fallback container
            let fragment = doc.getElementById('spa-page-fragment');
            let contentHtml = '';
            let pageTitle = '';
            let activeNav = '';

            if (fragment) {
                contentHtml = fragment.innerHTML;
                pageTitle = fragment.getAttribute('data-page-title') || '';
                activeNav = fragment.getAttribute('data-active-nav') || '';
            } else {
                const dynamicContainer = doc.getElementById(CONTAINER_ID);
                if (dynamicContainer) {
                    contentHtml = dynamicContainer.innerHTML;
                } else {
                    const mainEl = doc.querySelector('main');
                    contentHtml = mainEl ? mainEl.innerHTML : rawHtml;
                }
            }

            // Extract title from response headers, attribute, or title tag
            const headerTitle = response.headers.get('X-Page-Title');
            if (headerTitle) {
                pageTitle = decodeURIComponent(headerTitle);
            } else if (!pageTitle) {
                const titleTag = doc.querySelector('title');
                if (titleTag) pageTitle = titleTag.textContent;
            }

            // Extract active nav from header if available
            const headerNav = response.headers.get('X-Active-Nav');
            if (headerNav) {
                activeNav = decodeURIComponent(headerNav);
            }

            // Teardown previous maps/charts
            teardownInstances();

            // Inject new content
            container.innerHTML = contentHtml;
            container.style.opacity = '1';

            // Update title
            if (pageTitle) {
                document.title = pageTitle;
            }

            // Update sidebar active styling
            if (activeNav) {
                updateSidebarActive(activeNav);
            }

            // Update browser URL
            const finalUrl = response.url || url;
            if (pushState) {
                window.history.pushState({ url: finalUrl }, '', finalUrl);
            }

            // Execute scripts & reinit Alpine
            executeScripts(container);
            reinitAlpine(container);

            // Reset scroll position to top
            const scrollContainer = document.getElementById(SCROLL_CONTAINER_ID);
            if (scrollContainer) {
                scrollContainer.scrollTop = 0;
            }

            hideProgress();
        } catch (err) {
            if (err.name === 'AbortError') return;
            console.error('SPA loadPage error:', err);
            container.style.opacity = '1';
            hideProgress();

            // Fallback: full browser navigation if AJAX encountered error
            window.location.href = url;
        }
    }

    /**
     * Submits a form via AJAX fetch and replaces dynamic container with response
     */
    async function submitForm(form) {
        const container = document.getElementById(CONTAINER_ID);
        if (!container) {
            form.submit();
            return;
        }

        const actionUrl = form.action || window.location.href;
        const formData = new FormData(form);

        showProgress(40);
        container.style.opacity = '0.6';

        try {
            const response = await fetch(actionUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': '1',
                },
            });

            showProgress(85);

            const rawHtml = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(rawHtml, 'text/html');

            const fragment = doc.getElementById('spa-page-fragment');
            let contentHtml = '';
            let pageTitle = '';
            let activeNav = '';

            if (fragment) {
                contentHtml = fragment.innerHTML;
                pageTitle = fragment.getAttribute('data-page-title') || '';
                activeNav = fragment.getAttribute('data-active-nav') || '';
            } else {
                const dynamicContainer = doc.getElementById(CONTAINER_ID);
                if (dynamicContainer) {
                    contentHtml = dynamicContainer.innerHTML;
                } else {
                    const mainEl = doc.querySelector('main');
                    contentHtml = mainEl ? mainEl.innerHTML : rawHtml;
                }
            }

            const headerTitle = response.headers.get('X-Page-Title');
            if (headerTitle) pageTitle = decodeURIComponent(headerTitle);

            const headerNav = response.headers.get('X-Active-Nav');
            if (headerNav) activeNav = decodeURIComponent(headerNav);

            teardownInstances();
            container.innerHTML = contentHtml;
            container.style.opacity = '1';

            if (pageTitle) document.title = pageTitle;
            if (activeNav) updateSidebarActive(activeNav);

            const finalUrl = response.url || actionUrl;
            window.history.pushState({ url: finalUrl }, '', finalUrl);

            executeScripts(container);
            reinitAlpine(container);

            const scrollContainer = document.getElementById(SCROLL_CONTAINER_ID);
            if (scrollContainer) scrollContainer.scrollTop = 0;

            hideProgress();
        } catch (err) {
            console.error('SPA submitForm error:', err);
            container.style.opacity = '1';
            hideProgress();
            form.submit(); // fallback to standard submit
        }
    }

    /**
     * Global unified click event handler:
     * Handles mobile sidebar toggles, profile dropdown, modal triggers, and SPA links.
     */
    document.addEventListener('click', function (e) {
        // 1. Mobile Sidebar toggle button
        const sidebarToggle = e.target.closest('[data-toggle-sidebar]');
        if (sidebarToggle) {
            e.preventDefault();
            toggleSidebar();
            return;
        }

        // 2. Mobile Sidebar close button or backdrop
        const sidebarClose = e.target.closest('[data-close-sidebar]');
        if (sidebarClose) {
            e.preventDefault();
            closeSidebar();
            return;
        }

        // 3. User profile toggle button
        const profileToggle = e.target.closest('[data-toggle-profile]');
        if (profileToggle) {
            e.preventDefault();
            toggleProfileMenu();
            return;
        }

        // 4. Close profile menu if clicking outside
        const profileContainer = e.target.closest('[data-profile-container]');
        if (!profileContainer) {
            closeProfileMenu();
        }

        // 5. Intercept internal anchor link clicks
        const link = e.target.closest('a');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href) return;

        // Skip conditions:
        if (
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            link.getAttribute('target') === '_blank' ||
            link.hasAttribute('download') ||
            link.getAttribute('data-no-spa') === 'true' ||
            link.getAttribute('onclick')?.includes('window.print') ||
            link.hasAttribute('data-confirm')
        ) {
            return;
        }

        // Check if dynamic container exists before taking over navigation
        const container = document.getElementById(CONTAINER_ID);
        if (!container) {
            // Normal browser navigation if no dynamic container on page
            return;
        }

        // Check if same origin
        const currentOrigin = window.location.origin;
        let targetUrl;
        try {
            targetUrl = new URL(href, window.location.href);
        } catch (err) {
            return;
        }

        if (targetUrl.origin !== currentOrigin) {
            return;
        }

        // Don't intercept logout or external auth
        if (targetUrl.pathname.endsWith('logout.php') || targetUrl.pathname.endsWith('login.php')) {
            return;
        }

        e.preventDefault();
        loadPage(targetUrl.href, true);
    });

    /**
     * Intercepts internal form submissions
     */
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form) return;

        // Ignore forms marked to skip SPA
        if (form.getAttribute('data-no-spa') === 'true') {
            return;
        }

        // If form requires SweetAlert confirmation and isn't confirmed yet, don't hijack yet
        if (form.getAttribute('data-confirm') && !form.dataset.confirmed) {
            return;
        }

        const method = (form.method || 'GET').toUpperCase();
        const action = form.action || window.location.href;
        let targetUrl;
        try {
            targetUrl = new URL(action, window.location.href);
        } catch (err) {
            return;
        }

        if (targetUrl.origin !== window.location.origin) {
            return;
        }

        const container = document.getElementById(CONTAINER_ID);
        if (!container) {
            return;
        }

        if (method === 'GET') {
            e.preventDefault();
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            const finalUrl = targetUrl.pathname + (params.toString() ? '?' + params.toString() : '');
            loadPage(finalUrl, true);
        } else if (method === 'POST') {
            e.preventDefault();
            submitForm(form);
        }
    });

    /**
     * Handles keyboard shortcuts (e.g. Escape to close drawers/menus)
     */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            closeSidebar();
            closeProfileMenu();
        }
    });

    /**
     * Handles browser Back / Forward buttons
     */
    window.addEventListener('popstate', function () {
        loadPage(window.location.href, false);
    });

    /**
     * Expose global helpers for programmatic interaction
     */
    window.spaNavigate = function (url) {
        loadPage(url, true);
    };
    window.toggleSidebar = toggleSidebar;
    window.closeSidebar = closeSidebar;
    window.toggleProfileMenu = toggleProfileMenu;
    window.closeProfileMenu = closeProfileMenu;

    /**
     * Global Bootstrap Modal Safety & Backdrop Cleanup Handlers
     */
    document.addEventListener('hidden.bs.modal', function () {
        const activeModals = document.querySelectorAll('.modal.show');
        if (activeModals.length === 0) {
            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    });

    document.addEventListener('click', function (e) {
        const dismissBtn = e.target.closest('[data-bs-dismiss="modal"]');
        if (dismissBtn) {
            const modalEl = dismissBtn.closest('.modal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                try {
                    const inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) {
                        inst.hide();
                    }
                } catch (err) {}
            }
        }
    });

    console.log('BHWMS Native PHP Single Page Application (SPA) Router Initialized.');
})();
