/* Modern Public Player — Native AzuraCast Sidebar & Overview Navigation Hook
 * Injected via App\Event\BuildView on AzuraCast 0.24.x panel pages (body.page-full).
 * Resilient to Vue SPA navigation, strictly idempotent, zero external dependencies.
 */
(() => {
  'use strict';

  if (!document.body || !document.body.classList.contains('page-full')) {
    return;
  }

  const MARKER_ATTR = 'data-mpp-injected';
  const ICON_PLAYER =
    '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;vertical-align:middle"><circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l5.5-3.5L10 8.5Z" fill="currentColor" stroke="none"/></svg>';
  const ICON_CUSTOMIZER =
    '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;vertical-align:middle"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>';
  const ICON_EXTERNAL =
    '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="opacity:0.65;margin-left:auto;flex-shrink:0"><path d="M14 5h5v5M19 5l-8.5 8.5M18 13.5V18a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5"/></svg>';

  let debounceTimer = null;

  function parseStationId(pathname) {
    const match = pathname.match(/^\/station\/(\d+)(?:\/|$)/);
    return match ? match[1] : null;
  }

  function findStationShortcode(stationId) {
    const publicLinks = document.querySelectorAll('a[href*="/public/"]');
    for (const link of publicLinks) {
      const href = link.getAttribute('href') || '';
      const match = href.match(/\/public\/([a-zA-Z0-9_-]+)/);
      if (match && match[1]) {
        return match[1];
      }
    }
    return stationId;
  }

  function createSidebarLink(href, label, iconSvg, isExternal, markerKey, stationId) {
    const li = document.createElement('li');
    li.className = 'nav-item';
    li.setAttribute(MARKER_ATTR, '1');
    li.setAttribute('data-mpp-key', markerKey);
    if (stationId) {
      li.setAttribute('data-mpp-station', stationId);
    }

    const a = document.createElement('a');
    a.className = 'nav-link';
    a.href = href;
    a.style.display = 'flex';
    a.style.alignItems = 'center';
    a.style.gap = '0.5rem';
    if (isExternal) {
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
    }

    a.innerHTML = `${iconSvg}<span class="nav-link-title">${label}</span>${isExternal ? ICON_EXTERNAL : ''}`;
    li.appendChild(a);
    return li;
  }

  function injectStationSidebar(stationId, shortcode) {
    const playUrl = `/play/${encodeURIComponent(shortcode)}`;
    const adminUrl = `/play-admin/${encodeURIComponent(stationId)}`;

    // Update existing links if SPA navigated between stations
    const existing = document.querySelectorAll(`li[${MARKER_ATTR}="1"][data-mpp-key^="station-sidebar-"]`);
    if (existing.length > 0) {
      for (const node of existing) {
        const key = node.getAttribute('data-mpp-key');
        const a = node.querySelector('a');
        if (!a) {
          continue;
        }
        if (key === 'station-sidebar-play') {
          a.href = playUrl;
        } else if (key === 'station-sidebar-admin') {
          a.href = adminUrl;
        }
        node.setAttribute('data-mpp-station', stationId);
      }
      return;
    }

    // Locate the Public Pages submenu container in AzuraCast's sidebar
    const sidebar =
      document.querySelector('#sidebar') ||
      document.querySelector('aside nav') ||
      document.querySelector('.navdrawer-nav') ||
      document.querySelector('.navbar-vertical');

    if (!sidebar) {
      return;
    }

    // Look for a submenu containing Branding / Public Player / Podcasts / Schedule links
    let targetList = null;
    const candidates = sidebar.querySelectorAll('a[href]');
    for (const a of candidates) {
      const href = a.getAttribute('href') || '';
      const text = (a.textContent || '').trim().toLowerCase();
      if (
        /\/(branding|podcasts|schedule|public)\b/i.test(href) ||
        text === 'public player' ||
        text === 'podcasts' ||
        text === 'branding'
      ) {
        const parentUl = a.closest('ul');
        if (parentUl) {
          targetList = parentUl;
          break;
        }
      }
    }

    // Fallback: look for a nav item whose label says "Public Pages"
    if (!targetList) {
      const headers = sidebar.querySelectorAll('a, button, span, h6, div');
      for (const el of headers) {
        if ((el.textContent || '').trim().toLowerCase() === 'public pages') {
          const container = el.closest('li, .nav-item, section');
          const ul = container && container.querySelector('ul');
          if (ul) {
            targetList = ul;
            break;
          }
        }
      }
    }

    // Final fallback: primary sidebar list
    if (!targetList) {
      targetList = sidebar.querySelector('ul.nav, ul.navbar-nav, ul');
    }

    if (!targetList) {
      return;
    }

    targetList.appendChild(
      createSidebarLink(playUrl, 'Modern Player', ICON_PLAYER, true, 'station-sidebar-play', stationId)
    );
    targetList.appendChild(
      createSidebarLink(adminUrl, 'Player Customizer', ICON_CUSTOMIZER, false, 'station-sidebar-admin', stationId)
    );
  }

  function injectStationOverviewCard(stationId, shortcode) {
    const playUrl = `/play/${encodeURIComponent(shortcode)}`;
    const adminUrl = `/play-admin/${encodeURIComponent(stationId)}`;

    const existing = document.querySelectorAll(`[${MARKER_ATTR}="1"][data-mpp-key^="station-card-"]`);
    if (existing.length > 0) {
      for (const el of existing) {
        const a = el.matches('a') ? el : el.querySelector('a');
        if (!a) {
          continue;
        }
        const key = el.getAttribute('data-mpp-key');
        if (key === 'station-card-play') {
          a.href = playUrl;
        } else if (key === 'station-card-admin') {
          a.href = adminUrl;
        }
      }
      return;
    }

    const headings = document.querySelectorAll('.card-header h2, .card-header h3, .card-header h4, .card-title');
    let publicCard = null;
    for (const heading of headings) {
      if ((heading.textContent || '').trim().toLowerCase() === 'public pages') {
        publicCard = heading.closest('.card');
        break;
      }
    }

    if (!publicCard) {
      return;
    }

    const listGroup = publicCard.querySelector('ul.list-group, .list-group');
    const tbody = publicCard.querySelector('table tbody');

    if (tbody) {
      const makeRow = (href, title, subtitle, isExternal, key) => {
        const tr = document.createElement('tr');
        tr.setAttribute(MARKER_ATTR, '1');
        tr.setAttribute('data-mpp-key', key);

        const td = document.createElement('td');
        td.colSpan = 2;
        const a = document.createElement('a');
        a.href = href;
        a.style.display = 'inline-flex';
        a.style.alignItems = 'center';
        a.style.gap = '0.45rem';
        a.style.fontWeight = '600';
        if (isExternal) {
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
        }
        a.textContent = title;
        if (subtitle) {
          const small = document.createElement('small');
          small.className = 'text-muted ms-2';
          small.textContent = subtitle;
          td.append(a, small);
        } else {
          td.append(a);
        }
        tr.appendChild(td);
        return tr;
      };

      tbody.appendChild(makeRow(playUrl, 'Modern Player', 'Glassmorphism player & embed', true, 'station-card-play'));
      tbody.appendChild(makeRow(adminUrl, 'Player Customizer', 'Logo, colors & features', false, 'station-card-admin'));
      return;
    }

    if (listGroup) {
      const makeItem = (href, title, isExternal, key) => {
        const el = document.createElement(listGroup.tagName === 'UL' ? 'li' : 'div');
        el.className = 'list-group-item';
        el.setAttribute(MARKER_ATTR, '1');
        el.setAttribute('data-mpp-key', key);
        const a = document.createElement('a');
        a.href = href;
        a.style.display = 'flex';
        a.style.alignItems = 'center';
        a.style.gap = '0.5rem';
        a.style.textDecoration = 'none';
        if (isExternal) {
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
        }
        a.innerHTML = `${isExternal ? ICON_PLAYER : ICON_CUSTOMIZER}<span>${title}</span>${isExternal ? ICON_EXTERNAL : ''}`;
        el.appendChild(a);
        return el;
      };

      listGroup.appendChild(makeItem(playUrl, 'Modern Player', true, 'station-card-play'));
      listGroup.appendChild(makeItem(adminUrl, 'Player Customizer', false, 'station-card-admin'));
    }
  }

  function injectGlobalNav() {
    if (document.querySelector(`[${MARKER_ATTR}="1"][data-mpp-key="global-modern-player"]`)) {
      return;
    }

    const navList =
      document.querySelector('#sidebar ul.nav') ||
      document.querySelector('.navdrawer-nav ul') ||
      document.querySelector('aside nav ul') ||
      document.querySelector('header .navbar-nav');

    if (!navList) {
      return;
    }

    const li = document.createElement('li');
    li.className = 'nav-item';
    li.setAttribute(MARKER_ATTR, '1');
    li.setAttribute('data-mpp-key', 'global-modern-player');

    const a = document.createElement('a');
    a.className = 'nav-link';
    a.href = '/play-admin';
    a.style.display = 'flex';
    a.style.alignItems = 'center';
    a.style.gap = '0.5rem';
    a.innerHTML = `${ICON_CUSTOMIZER}<span class="nav-link-title">Modern Player</span>`;

    li.appendChild(a);
    navList.appendChild(li);
  }

  function cleanupMismatched(isStationPage) {
    if (!isStationPage) {
      document
        .querySelectorAll(`[${MARKER_ATTR}="1"][data-mpp-key^="station-"]`)
        .forEach((node) => node.remove());
    } else {
      document
        .querySelectorAll(`[${MARKER_ATTR}="1"][data-mpp-key="global-modern-player"]`)
        .forEach((node) => node.remove());
    }
  }

  function runInject() {
    const pathname = window.location.pathname || '/';
    const stationId = parseStationId(pathname);

    if (stationId) {
      cleanupMismatched(true);
      const shortcode = findStationShortcode(stationId);
      injectStationSidebar(stationId, shortcode);
      injectStationOverviewCard(stationId, shortcode);
      return;
    }

    if (/^\/(admin|dashboard)(\/|$)/.test(pathname)) {
      cleanupMismatched(false);
      injectGlobalNav();
      return;
    }

    cleanupMismatched(false);
  }

  function scheduleInject() {
    if (debounceTimer !== null) {
      window.clearTimeout(debounceTimer);
    }
    debounceTimer = window.setTimeout(() => {
      debounceTimer = null;
      runInject();
    }, 120);
  }

  // Patch History API once for Vue SPA route transitions
  if (!window.__mppHistoryPatched) {
    window.__mppHistoryPatched = true;
    const origPush = history.pushState;
    const origReplace = history.replaceState;
    history.pushState = function (...args) {
      const result = origPush.apply(this, args);
      scheduleInject();
      return result;
    };
    history.replaceState = function (...args) {
      const result = origReplace.apply(this, args);
      scheduleInject();
      return result;
    };
    window.addEventListener('popstate', scheduleInject);
  }

  // Observe SPA DOM mounts inside AzuraCast shell
  const observer = new MutationObserver(scheduleInject);
  observer.observe(document.body, { childList: true, subtree: true });

  // Initial pass
  runInject();
})();
