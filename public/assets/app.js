ini_set('display_errors', 1);
error_reporting(E_ALL);

const el = (id) => document.getElementById(id);

const state = {
  user: null,
  adminVerified: false,
  menuItems: [],
  menuCategoryTree: [],
  menuCategoryDescendants: {},
  rooms: [],
  posFeedRows: [],
  adminRestaurantRows: [],
  adminTransactionRows: [],
  reservationIndex: {},
  frontDeskSnapshot: {
    recentBookings: [],
    pendingReservations: [],
  },
  dashboardSummary: null,
};

const tableState = {};
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

let revealObserver = null;
let loadingOverlayTimer = null;
let loadingOverlayProgress = 0;

// cachedApi: return cached response immediately while refreshing in background
// cacheKey: string key to store in localStorage; ttlMs: milliseconds to consider cache fresh
async function cachedApi(path, cacheKey, ttlMs = 300000, options = {}) {
  try {
    const raw = localStorage.getItem('cache:' + cacheKey);
    if (raw) {
      try {
        const obj = JSON.parse(raw);
        const age = Date.now() - (obj._cachedAt || 0);
        if (age <= ttlMs && obj.data) {
          // Kick off background fetch to refresh cache, but return cached immediately
          (async () => {
            try {
              const fresh = await api(path, options);
              localStorage.setItem('cache:' + cacheKey, JSON.stringify({ _cachedAt: Date.now(), data: fresh }));
            } catch (_err) { /* ignore background refresh errors */ }
          })();
          return obj.data;
        }
      } catch (_e) {
        // corrupted cache - ignore
      }
    }

    // No fresh cache -> fetch now and store
    const data = await api(path, options);
    try {
      localStorage.setItem('cache:' + cacheKey, JSON.stringify({ _cachedAt: Date.now(), data }));
    } catch (_e) { /* ignore storage errors */ }
    return data;
  } catch (e) {
    // fallback to normal api() behaviour
    return api(path, options);
  }
}

function setLoadingOverlayProgress(value) {
  const overlay = el('globalLoader');
  if (!overlay) {
    return;
  }
  const progress = Math.max(0, Math.min(100, Number(value) || 0));
  const fill = overlay.querySelector('[data-loader-progress-fill]');
  const label = overlay.querySelector('[data-loader-progress-label]');
  if (fill) {
    fill.style.width = `${progress}%`;
  }
  if (label) {
    label.textContent = `${Math.round(progress)}%`;
  }
}

function startLoadingOverlayProgress() {
  if (loadingOverlayTimer) {
    clearInterval(loadingOverlayTimer);
    loadingOverlayTimer = null;
  }
  loadingOverlayProgress = 12;
  setLoadingOverlayProgress(loadingOverlayProgress);
  loadingOverlayTimer = setInterval(() => {
    // Simulate progress and reserve final completion until the real request finishes.
    if (loadingOverlayProgress < 88) {
      loadingOverlayProgress += Math.random() * 8;
      setLoadingOverlayProgress(loadingOverlayProgress);
    }
  }, 120);
}

function ensureRevealObserver() {
  if (revealObserver || prefersReducedMotion || !('IntersectionObserver' in window)) {
    return;
  }

  revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('fx-visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.14 });
}

function parseIdList(value) {
  return String(value || '')
    .split(',')
    .map((item) => Number(item.trim()))
    .filter((item) => Number.isFinite(item) && item > 0);
}

function normalizeAssetUrl(pathValue) {
  const raw = String(pathValue || '').trim();
  if (!raw) return '';
  if (/^(?:https?:)?\/\//i.test(raw) || raw.startsWith('data:') || raw.startsWith('blob:')) return raw;
  if (raw.startsWith('/')) return raw;
  if (raw.startsWith('public/')) return `/${raw.slice(7)}`;
  // If the path is relative but looks like a root asset (img/, uploads/, assets/),
  // normalize it to an absolute path so it resolves correctly from different pages.
  if (/^(?:img|uploads|assets|images)\//i.test(raw)) return '/' + raw;
  // Preserve explicit relative paths that begin with ./ or ../
  if (raw.startsWith('./') || raw.startsWith('../')) return raw;
  return raw;
}

function thumbFor(path) {
  const p = String(path || '').trim();
  if (!p) return '';
  const parts = p.split('/');
  const file = parts.pop();
  parts.push('thumb_' + file);
  return parts.join('/');
}

function buildMenuCategoryDescendants(rows) {
  const map = {};

  function visit(node) {
    const id = Number(node?.category_id || 0);
    if (!Number.isFinite(id) || id <= 0) {
      return [];
    }

    const children = Array.isArray(node?.children) ? node.children : [];
    const descendants = [id];
    children.forEach((child) => {
      descendants.push(...visit(child));
    });

    map[id] = Array.from(new Set(descendants));
    return descendants;
  }

  (rows || []).forEach((row) => {
    visit(row);
  });

  return map;
}

function expandMenuCategoryIds(ids) {
  const selected = Array.isArray(ids) ? ids : [];
  const expanded = new Set();

  selected.forEach((value) => {
    const id = Number(value);
    if (!Number.isFinite(id) || id <= 0) {
      return;
    }

    const descendants = state.menuCategoryDescendants[id];
    if (Array.isArray(descendants) && descendants.length > 0) {
      descendants.forEach((descendant) => expanded.add(String(descendant)));
      return;
    }

    expanded.add(String(id));
  });

  return Array.from(expanded);
}

// Global delegated handler for category/filter buttons across pages.
// This makes static category pills work even if individual pages don't attach listeners.
document.addEventListener('click', (ev) => {
  const btn = ev.target.closest('button[data-room-cat], button[data-room-category], button[data-menu-category], button[data-cat], button.filter-chip, button.parent-chip, button.cat-pill');
  if (!btn) return;
  // Prevent default behavior for these UI buttons
  ev.preventDefault();

  // Room category (string name or 'All')
  const roomCat = btn.getAttribute('data-room-cat') || btn.getAttribute('data-room-category') || btn.getAttribute('data-cat');
  if (roomCat !== null) {
    const roomFilter = el('roomCategoryFilter');
    if (roomFilter) {
      roomFilter.value = roomCat === 'All' ? '' : roomCat;
      roomFilter.dispatchEvent(new Event('change'));
    }
    if (typeof handleRoomCategoryClick === 'function') {
      try { handleRoomCategoryClick(roomCat); } catch (e) { /* ignore */ }
    }
    if (typeof loadRooms === 'function') {
      try { loadRooms().catch(() => {}); } catch (e) { /* ignore */ }
    }
    return;
  }

  // Menu/category chips
  const menuCat = btn.getAttribute('data-menu-category');
  if (menuCat !== null) {
    const menuFilter = el('menuCategoryFilter');
    if (menuFilter) {
      menuFilter.value = menuCat === '' ? '' : menuCat;
      menuFilter.dispatchEvent(new Event('change'));
    }
    if (typeof loadMenuItems === 'function') {
      try { loadMenuItems().catch(() => {}); } catch (e) { /* ignore */ }
    }
    return;
  }
});

function renderHomepageAdminPreview(settings = {}, rooms = [], menus = [], services = []) {
  const preview = el('homepagePreview');
  if (!preview) return;

  const bannerTitle = escapeHtml(settings.banner_title || 'Spend Your Best Holiday at Our Hotel');
  const heroBody = escapeHtml(settings.announcement_text || settings.banner_subtitle || 'Experience comfort, exceptional dining, and world-class amenities. Discover the perfect blend of luxury and warmth at Imelda\'s Garden.');
  const videoUrl = escapeHtml(settings.video_url || '../img/vid.mp4');
  const buttonText = escapeHtml(settings.button_text || 'BOOK A RESERVATION');

    const serviceCards = (services.length ? services : []).slice(0, 3).map((service) => {
    const serviceTitle = escapeHtml(service.title || 'Service');
    const serviceDesc = escapeHtml(service.description || '');
    const img = normalizeAssetUrl(service.imageUrl || service.image_url || '');
    const mainImg = img || '/img/single.jpg';
    const imgTag = `<img src="${escapeHtml(mainImg)}" alt="" style="height:140px;object-fit:cover;border-radius:12px;margin-bottom:12px;width:100%;" onerror="(function(){var i=this;if(!i.dataset._fb1){i.dataset._fb1='1';i.src='/${encodeURI(mainImg)}';}else if(!i.dataset._fb2){i.dataset._fb2='1';i.src='../${encodeURI(mainImg)}';}})()">`;
    return `<div class="homepage-preview-card">${imgTag}<strong>${serviceTitle}</strong><div class="homepage-preview-muted">${serviceDesc}</div></div>`;
  }).join('');

  const roomCards = (rooms.length ? rooms : [{ room_number: 'No featured rooms selected', room_type: '', price: 0, status: 'info' }]).slice(0, 3).map((room) => {
    const roomName = room.room_number ? `${room.room_number}${room.room_type ? ` - ${room.room_type}` : ''}` : 'Room';
    const price = Number(room.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
    return `<div class="homepage-preview-card"><strong>${escapeHtml(roomName)}</strong><div class="homepage-preview-muted">${escapeHtml(price)} · ${escapeHtml(room.status || 'available')}</div></div>`;
  }).join('');

    const menuCards = (menus.length ? menus : [{ name: 'No featured menu items selected', category_name: '', price: 0, availability: 'info' }]).slice(0, 3).map((item) => {
    const itemName = item.name || item.menu_name || 'Menu item';
    const category = item.category_name || item.category || '';
    const price = Number(item.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
    const img = normalizeAssetUrl(item.image_url || item.imageUrl || '');
    const mainImg = img || '/img/single.jpg';
    const imgTag = `<img src="${escapeHtml(mainImg)}" alt="" style="height:140px;object-fit:cover;border-radius:12px;margin-bottom:12px;width:100%;" onerror="(function(){var i=this;if(!i.dataset._fb1){i.dataset._fb1='1';i.src='/${encodeURI(mainImg)}';}else if(!i.dataset._fb2){i.dataset._fb2='1';i.src='../${encodeURI(mainImg)}';}})()">`;
    return `<div class="homepage-preview-card">${imgTag}<strong>${escapeHtml(itemName)}</strong><div class="homepage-preview-muted">${escapeHtml(category)}${category ? ' · ' : ''}${escapeHtml(price)} · ${escapeHtml(item.availability || 'available')}</div></div>`;
  }).join('');

  preview.innerHTML = `
    <div class="homepage-preview-hero">
      <video class="homepage-preview-video" autoplay muted loop playsinline>
        <source src="${videoUrl}" type="video/mp4">
        Your browser does not support the video tag.
      </video>
      <div class="homepage-preview-overlay">
        <div class="homepage-preview-copy">
          <h3>${bannerTitle}</h3>
          <p>${heroBody}</p>
          <div class="homepage-preview-actions">
            <span class="homepage-preview-pill">${buttonText}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="homepage-preview-bottom">
      <div class="homepage-preview-panel">
        <h4>Featured Services</h4>
        <div class="homepage-preview-list">${serviceCards || '<div class="homepage-preview-card">No services configured</div>'}</div>
      </div>
      <div class="homepage-preview-panel">
        <h4>Announcements</h4>
        <div class="homepage-preview-list">
          <div class="homepage-preview-card">
            <strong>${bannerTitle}</strong>
            <div class="homepage-preview-muted">${heroBody}</div>
          </div>
        </div>
      </div>
      <div class="homepage-preview-panel">
        <h4>Featured Rooms</h4>
        <div class="homepage-preview-list">${roomCards}</div>
      </div>
      <div class="homepage-preview-panel">
        <h4>Featured Menu</h4>
        <div class="homepage-preview-list">${menuCards}</div>
      </div>
    </div>
  `;
}

async function loadHomepageAdmin() {
  const title = el('homepageBannerTitle');
  if (!title) return;

  let getCurrentPreviewSettings = () => ({});
  let getCurrentServices = () => [];
  let renderCurrentPreview = () => {};
  let rooms = [];
  let menus = [];

  try {
    const data = await cachedApi('/api/public.php?action=homepage', 'homepage', 300000);
    const settings = data.data.settings || {};

    // Keep admin preview aligned with the original public homepage hero text
    // when legacy placeholder content is still stored.
    const normalizedSettings = {
      ...settings,
      banner_title: (settings.banner_title || '').trim() === 'Welcome to InnSync'
        ? 'Spend Your Best Holiday at Our Hotel'
        : (settings.banner_title || ''),
      announcement_text: (settings.announcement_text || '').trim() === 'We are thrilled to serve you! Please login or browse our offerings.'
        ? 'Experience comfort, exceptional dining, and world-class amenities. Discover the perfect blend of luxury and warmth at Imelda\'s Garden.'
        : (settings.announcement_text || ''),
    };

    title.value = normalizedSettings.banner_title || '';
    el('homepageBannerSubtitle').value = normalizedSettings.banner_subtitle || '';
    el('homepageAnnouncementText').value = normalizedSettings.announcement_text || '';
    el('homepageVideoUrl').value = normalizedSettings.video_url || '';
    el('homepageButtonText').value = normalizedSettings.button_text || 'BOOK A RESERVATION';

    const featuredServices = Array.isArray(normalizedSettings.featured_services_json) ? normalizedSettings.featured_services_json : [];
    const servicesContainer = el('homepageFeaturedServices');
    const featuredRooms = Array.isArray(normalizedSettings.featured_rooms_json) ? normalizedSettings.featured_rooms_json.map(Number) : [];
    const featuredMenus = Array.isArray(normalizedSettings.featured_menu_json) ? normalizedSettings.featured_menu_json.map(Number) : [];

    getCurrentPreviewSettings = () => ({
      banner_title: el('homepageBannerTitle')?.value || '',
      banner_subtitle: el('homepageBannerSubtitle')?.value || '',
      announcement_text: el('homepageAnnouncementText')?.value || '',
      video_url: el('homepageVideoUrl')?.value || '',
      button_text: el('homepageButtonText')?.value || 'BOOK A RESERVATION',
    });

    getCurrentServices = () => Array.from(servicesContainer?.querySelectorAll('.featured-service-editor') || []).map((editor) => ({
      title: editor.querySelector('.service-title').value,
      description: editor.querySelector('.service-description').value,
      imageUrl: editor.querySelector('.service-image').value,
    }));

    const getSelectedRooms = () => Array.from(document.querySelectorAll('#homepageFeaturedRooms input[type=checkbox]:checked'))
      .map((i) => Number(i.value))
      .filter((value) => Number.isFinite(value));

    const getSelectedMenus = () => Array.from(document.querySelectorAll('#homepageFeaturedMenus input[type=checkbox]:checked'))
      .map((i) => Number(i.value))
      .filter((value) => Number.isFinite(value));

    renderCurrentPreview = () => {
      const selectedRoomIds = getSelectedRooms();
      const selectedMenuIds = getSelectedMenus();
      renderHomepageAdminPreview(
        getCurrentPreviewSettings(),
        rooms.filter((room) => selectedRoomIds.includes(Number(room.room_id))),
        menus.filter((menu) => selectedMenuIds.includes(Number(menu.menu_id))),
        getCurrentServices()
      );
    };

    if (servicesContainer) {
      const servicesToRender = [];
      for (let i = 0; i < 3; i++) {
        servicesToRender.push(featuredServices[i] || { title: '', description: '', imageUrl: '' });
      }

      servicesContainer.innerHTML = servicesToRender.map((service, idx) => `
        <div class="featured-service-editor" data-service-index="${idx}">
          <h5>Service ${idx + 1}</h5>
          <input type="text" class="service-title" placeholder="Service title" value="${escapeHtml(service.title || '')}">
          <textarea class="service-description" placeholder="Service description">${escapeHtml(service.description || '')}</textarea>
          <input type="text" class="service-image" placeholder="Image URL (optional)" value="${escapeHtml(service.imageUrl || '')}">
        </div>
      `).join('');

      servicesContainer.querySelectorAll('.service-title, .service-description, .service-image').forEach((input) => {
        input.addEventListener('input', renderCurrentPreview);
      });
    }

    ['homepageBannerTitle', 'homepageBannerSubtitle', 'homepageAnnouncementText', 'homepageVideoUrl', 'homepageButtonText'].forEach((id) => {
      const input = el(id);
      if (input) {
        input.addEventListener('input', renderCurrentPreview);
      }
    });

    const settled = await Promise.allSettled([
      cachedApi('/api/hms.php?action=rooms.list', 'rooms', 300000),
      cachedApi('/api/rms.php?action=menu.list', 'menu', 300000),
      cachedApi('/api/hms.php?action=services.list', 'services', 300000)
    ]);
    const roomsRes = settled[0];
    const menusRes = settled[1];
    const servicesRes = settled[2];
    let servicesList = [];
    if (roomsRes.status === 'fulfilled') {
      rooms = roomsRes.value.data && Array.isArray(roomsRes.value.data.rows) ? roomsRes.value.data.rows : [];
    } else {
      rooms = [];
      console.warn('rooms.list failed:', roomsRes.reason?.message || roomsRes.reason);
    }
    if (menusRes.status === 'fulfilled') {
      menus = menusRes.value.data && Array.isArray(menusRes.value.data.rows) ? menusRes.value.data.rows : [];
    } else {
      menus = [];
      console.warn('menu.list failed:', menusRes.reason?.message || menusRes.reason);
    }
    if (servicesRes.status === 'fulfilled') {
      servicesList = servicesRes.value.data && Array.isArray(servicesRes.value.data.rows) ? servicesRes.value.data.rows : [];
    } else {
      servicesList = [];
      console.warn('services.list failed:', servicesRes.reason?.message || servicesRes.reason);
    }

    // Update featured services with actual image URLs from services catalog
    if (servicesContainer) {
      const servicesToRender = [];
      for (let i = 0; i < 3; i++) {
        const cfg = featuredServices[i] || { title: '', description: '', imageUrl: '' };
        let imageUrl = (cfg.imageUrl || cfg.image_url || '').trim();
        // If no explicit imageUrl, try to resolve from services list by id or title
        if (!imageUrl) {
          const sid = cfg.serviceId || cfg.id || null;
          let svc = null;
          if (sid) svc = servicesList.find((s) => Number(s.serviceId) === Number(sid) || Number(s.service_id) === Number(sid));
          if (!svc && cfg.title) svc = servicesList.find((s) => String(s.name || '').toLowerCase() === String(cfg.title || '').toLowerCase());
          if (svc) imageUrl = (svc.imageUrl || svc.image_url || '').trim();
        }

        servicesToRender.push({ title: cfg.title || '', description: cfg.description || '', imageUrl });
      }

      servicesContainer.innerHTML = servicesToRender.map((service, idx) => `
        <div class="featured-service-editor" data-service-index="${idx}">
          <h5>Service ${idx + 1}</h5>
          <input type="text" class="service-title" placeholder="Service title" value="${escapeHtml(service.title || '')}">
          <textarea class="service-description" placeholder="Service description">${escapeHtml(service.description || '')}</textarea>
          <input type="text" class="service-image" placeholder="Image URL (optional)" value="${escapeHtml(service.imageUrl || '')}">
        </div>
      `).join('');

      servicesContainer.querySelectorAll('.service-title, .service-description, .service-image').forEach((input) => {
        input.addEventListener('input', renderCurrentPreview);
      });
    }

    // Populate featured rooms checkboxes (moved outside conditional)
    const roomsContainer = el('homepageFeaturedRooms');
    if (roomsContainer) {
      if (typeof roomsRes !== 'undefined' && roomsRes.status === 'rejected') {
        roomsContainer.innerHTML = '<div class="hint">Unable to load rooms. An unexpected error occurred.</div>';
      } else {
        roomsContainer.innerHTML = rooms.map((room) => `
          <label><input type="checkbox" value="${room.room_id}" ${featuredRooms.includes(Number(room.room_id)) ? 'checked' : ''}> ${room.room_number || room.room_id} — ${room.room_type || ''}</label>
        `).join('');
      }
      roomsContainer.querySelectorAll('input[type=checkbox]').forEach((checkbox) => {
        checkbox.addEventListener('change', renderCurrentPreview);
      });
    }

    // Populate featured menus checkboxes (moved outside conditional)
    const menusContainer = el('homepageFeaturedMenus');
    if (menusContainer) {
      if (typeof menusRes !== 'undefined' && menusRes.status === 'rejected') {
        menusContainer.innerHTML = '<div class="hint">Unable to load menu items. An unexpected error occurred.</div>';
      } else {
        menusContainer.innerHTML = menus.map((menu) => `
          <label><input type="checkbox" value="${menu.menu_id}" ${featuredMenus.includes(Number(menu.menu_id)) ? 'checked' : ''}> ${menu.name || menu.menu_name} — ${menu.category || ''}</label>
        `).join('');
      }
      menusContainer.querySelectorAll('input[type=checkbox]').forEach((checkbox) => {
        checkbox.addEventListener('change', renderCurrentPreview);
      });
    }

    renderCurrentPreview();
    el('homepageStatus').textContent = 'Homepage settings loaded.';
  } catch (e) {
    const roomsContainer = el('homepageFeaturedRooms');
    if (roomsContainer && rooms.length === 0) roomsContainer.innerHTML = '<div class="hint">Unable to load rooms. ' + e.message + '</div>';
    const menusContainer = el('homepageFeaturedMenus');
    if (menusContainer && menus.length === 0) menusContainer.innerHTML = '<div class="hint">Unable to load menu items. ' + e.message + '</div>';
    el('homepageStatus').textContent = 'Error: ' + e.message;
    try { renderCurrentPreview(); } catch (_) { /* ignore render errors */ }
  }
}

function buildHomepagePayload() {
  const servicesContainer = el('homepageFeaturedServices');
  const featuredServices = Array.from(servicesContainer?.querySelectorAll('.featured-service-editor') || []).map((editor) => ({
    title: editor.querySelector('.service-title').value.trim(),
    description: editor.querySelector('.service-description').value.trim(),
    imageUrl: editor.querySelector('.service-image').value.trim(),
  })).filter((s) => s.title || s.description);

return {
    bannerTitle: el('homepageBannerTitle')?.value.trim() || '',
    bannerSubtitle: el('homepageBannerSubtitle').value.trim(),
    announcementText: el('homepageAnnouncementText').value.trim(),
    videoUrl: el('homepageVideoUrl').value.trim(),
    buttonText: el('homepageButtonText').value.trim() || 'BOOK A RESERVATION',
    featuredServices: featuredServices,
    featuredRoomIds: Array.from(document.querySelectorAll('#homepageFeaturedRooms input[type=checkbox]:checked')).map((i) => Number(i.value)),
    featuredMenuIds: Array.from(document.querySelectorAll('#homepageFeaturedMenus input[type=checkbox]:checked')).map((i) => Number(i.value)),
  };
}


async function saveHomepageAdmin(sectionName = 'Homepage', modalId = '') {
  if (!el('homepageBannerTitle')) return;

  const payload = buildHomepagePayload();


  try {
    const data = await api('/api/public.php?action=homepage.update', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    const message = data.message || `${sectionName} saved.`;
    el('homepageStatus').textContent = message;
    toast(message);
    if (modalId) {
      closeModal(modalId);
    }
    await loadHomepageAdmin();
  } catch (e) {
    toast(`Error saving ${sectionName.toLowerCase()}: ` + e.message);
  }
}

async function loadFeedbackAdmin() {
  const body = el('feedbackAdminBody');
  if (!body) return;

  const data = await api('/api/public.php?action=feedback.admin.list&limit=50');
  const rows = data.data.rows || [];

  // Helper: mask guest names for admin view to preserve confidentiality.
  function maskName(name) {
    if (!name) return '-';
    const s = String(name).trim();
    if (!s) return '-';
    // Keep only the last character visible, replace preceding chars with asterisks.
    if (s.length === 1) return '*';
    const last = s.slice(-1);
    return '*'.repeat(Math.max(1, s.length - 1)) + last;
  }

  body.innerHTML = rows.map((row) => `
    <tr>
      <td>${escapeHtml(maskName(row.guest_name))}</td>
      <td>${row.rating || 0}</td>
      <td>${escapeHtml(row.comment || '-')}</td>
      <td>${statusBadge(row.status)}</td>
    </tr>
  `).join('') || '<tr><td colspan="4">No feedback found.</td></tr>';
}

async function loadUsers() {
  const body = el('usersBody');
  if (!body) return;

  const q = encodeURIComponent(el('userSearch')?.value || '');
  const role = encodeURIComponent(el('userRoleFilter')?.value || '');
  const status = encodeURIComponent(el('userStatusFilter')?.value || '');
  const data = await api(`/api/admin.php?action=users.list&limit=500&q=${q}&role=${role}&status=${status}`);
  const rows = data.data.rows || [];

  body.innerHTML = rows.map((row) => {
    const profileParts = [];
    if (row.contactNumber) profileParts.push(`Phone: ${escapeHtml(row.contactNumber)}`);
    if (row.staffPosition) profileParts.push(`Position: ${escapeHtml(row.staffPosition)}`);
    if (row.address) profileParts.push(`Address: ${escapeHtml(row.address)}`);
    if (row.isVip) profileParts.push('VIP guest');
    if (row.deletedAt) profileParts.push(`Archived: ${escapeHtml(row.deletedAt)}`);

    return `
      <tr>
        <td>${Number(row.userId || 0)}</td>
        <td>${escapeHtml(row.name || '-')}</td>
        <td>${escapeHtml(row.email || '-')}</td>
        <td>${escapeHtml(row.role || '-')}</td>
        <td>${statusBadge(row.accountStatus || 'active')}</td>
        <td>${profileParts.join('<br>') || '-'}</td>
        <td>${shortDateTime(row.createdAt)}</td>
        <td>${shortDateTime(row.lastLoginAt)}</td>
      </tr>
    `;
  }).join('') || '<tr><td colspan="8">No users found.</td></tr>';

  enhanceTable('usersTable');
}

// ── Services admin / requests ───────────────────────────────────────────────
async function loadAdminServices() {
  const body = el('servicesBody');
  if (!body) return;
  const q = encodeURIComponent(el('serviceSearch')?.value || '');
  const data = await api(`/api/hms.php?action=services.list&q=${q}`);
  const rows = data.data.rows || [];

  body.innerHTML = rows.map((s) => `
    <tr>
      <td>${escapeHtml(s.name)}</td>
      <td>${(normalizeAssetUrl(s.imageUrl || s.image_url || '') ? `<img src="${escapeHtml(thumbFor(normalizeAssetUrl(s.imageUrl || s.image_url || '')))}" alt="" style="height:40px;object-fit:cover;border-radius:4px;">` : '')}</td>
      <td>${escapeHtml(s.description || '')}</td>
      <td>${money(s.price)}</td>
      <td>${s.isActive ? 'Yes' : 'No'}</td>
      <td>
        <button class="btn" data-edit-service="${s.serviceId}">Edit</button>
        <button class="btn" data-toggle-service="${s.serviceId}">${s.isActive ? 'Deactivate' : 'Activate'}</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="6">No services found.</td></tr>';

  enhanceTable('servicesTable');
}

function openServiceModalForEdit(service) {
  if (!service) return;
  el('serviceId').value = Number(service.serviceId || 0);
  el('serviceName').value = service.name || '';
  el('serviceDescription').value = service.description || '';
  el('servicePrice').value = Number(service.price || 0).toFixed(2);
  el('serviceImage').value = service.imageUrl || '';
  el('serviceActive').checked = !!service.isActive;
  el('serviceModalTitle').textContent = service.serviceId ? 'Edit Service' : 'Add Service';
  openModal('serviceModal');
}

async function saveService() {
  await withLoading('Saving service...', async () => {
    const id = Number(el('serviceId').value || 0) || 0;
    const payload = {
      name: el('serviceName').value.trim(),
      description: el('serviceDescription').value.trim(),
      price: Number(el('servicePrice').value || 0),
      isActive: el('serviceActive').checked ? 1 : 0,
      imageUrl: (el('serviceImage')?.value || '').trim(),
    };

    if (id > 0) {
      payload.serviceId = id;
      await api('/api/hms.php?action=services.update', { method: 'POST', body: JSON.stringify(payload) });
      toast('Service updated.');
    } else {
      await api('/api/hms.php?action=services.create', { method: 'POST', body: JSON.stringify(payload) });
      toast('Service created.');
    }

    closeModal('serviceModal');
    await loadAdminServices();
  });
}

async function toggleServiceActive(serviceId) {
  if (!serviceId) return;
  try {
    // Fetch existing to determine new value (simpler: toggle via update)
    const data = await api('/api/hms.php?action=services.list');
    const svc = (data.data.rows || []).find((s) => Number(s.serviceId) === Number(serviceId));
    if (!svc) { toast('Service not found.'); return; }
    await api('/api/hms.php?action=services.update', { method: 'POST', body: JSON.stringify({ serviceId, isActive: svc.isActive ? 0 : 1 }) });
    toast('Service updated.');
    await loadAdminServices();
  } catch (e) {
    toast('Error updating service: ' + e.message);
  }
}

async function loadAdminServiceRequests() {
  const body = el('adminServiceRequestsBody');
  if (!body) return;
  const data = await api('/api/hms.php?action=service_requests&limit=200');
  const rows = data.data.rows || [];

  body.innerHTML = rows.map((r) => `
    <tr>
      <td>${shortDateTime(r.requestDate)}</td>
      <td>${escapeHtml(r.guestName)} (${escapeHtml(r.guestEmail)})</td>
      <td>${escapeHtml(r.serviceName)}</td>
      <td>${escapeHtml(r.notes || '')}</td>
      <td>${statusBadge(r.status)}</td>
      <td>
        ${r.status === 'pending' ? `<button class="btn" data-req-action="approve" data-req-id="${r.requestId}">Approve</button>` : ''}
        ${r.status !== 'completed' ? `<button class="btn" data-req-action="in_progress" data-req-id="${r.requestId}">Start</button>` : ''}
        ${r.status !== 'completed' ? `<button class="btn" data-req-action="completed" data-req-id="${r.requestId}">Complete</button>` : ''}
        ${r.status !== 'rejected' ? `<button class="btn danger" data-req-action="rejected" data-req-id="${r.requestId}">Reject</button>` : ''}
      </td>
    </tr>
  `).join('') || '<tr><td colspan="6">No service requests.</td></tr>';

  enhanceTable('adminServiceRequestsTable');
}

async function loadFrontdeskServiceRequests() {
  const body = el('frontdeskServiceRequestsBody');
  if (!body) return;
  try {
    const data = await api('/api/hms.php?action=service_requests&limit=200');
    const rows = data.data.rows || [];
    body.innerHTML = rows.map((r) => `
      <tr>
        <td>${shortDateTime(r.requestDate)}</td>
        <td>${escapeHtml(r.guestName)}</td>
        <td>${escapeHtml(r.serviceName)}</td>
        <td>${escapeHtml(r.notes || '')}</td>
        <td>${statusBadge(r.status)}</td>
        <td>
          ${r.status === 'pending' ? `<button class="btn" data-req-action="approve" data-req-id="${r.requestId}">Approve</button>` : ''}
          ${r.status !== 'completed' ? `<button class="btn" data-req-action="in_progress" data-req-id="${r.requestId}">Start</button>` : ''}
          ${r.status !== 'completed' ? `<button class="btn" data-req-action="completed" data-req-id="${r.requestId}">Complete</button>` : ''}
          ${r.status !== 'rejected' ? `<button class="btn danger" data-req-action="rejected" data-req-id="${r.requestId}">Reject</button>` : ''}
        </td>
      </tr>
    `).join('') || '<tr><td colspan="6">No service requests</td></tr>';
  } catch (e) {
    body.innerHTML = `<tr><td colspan="6">Error loading requests: ${escapeHtml(e.message)}</td></tr>`;
  }
}

async function updateServiceRequestStatus(requestId, status) {
  try {
            await api('/api/hms.php?action=service_request.update_status', { method: 'POST', body: JSON.stringify({ requestId, status }) });
    toast('Request updated.');
    await loadAdminServiceRequests();
    await loadAdminServices().catch(() => {});
  } catch (e) {
    toast('Error updating request: ' + e.message);
  }
}

function renderMiniBarChart(containerId, items, getLabel, getValue, color = 'linear-gradient(180deg, #2a63d4, #1449b5)') {
  const container = el(containerId);
  if (!container) return;
  const rows = Array.isArray(items) ? items.slice(0, 6) : [];

  // If there is no data available, render placeholder bars so the chart
  // area still shows a useful visual instead of being empty.
  const safeRows = rows.length > 0 ? rows : Array.from({ length: 5 }).map((_, i) => ({ __placeholder: true, label: `P${i + 1}`, value: 0 }));
  const maxValue = Math.max(1, ...safeRows.map((item) => Number(getValue(item) || item.value || 0)));

  container.innerHTML = safeRows.map((item) => {
    const value = Number(getValue(item) || item.value || 0);
    const height = Math.max(8, (value / maxValue) * 160);
    const label = String(getLabel(item) || item.label || '-');
    const displayValue = Number.isFinite(value) ? (value.toFixed ? value.toFixed(0) : value) : 0;
    return `
      <div class="mini-chart-bar">
        <i style="height:${height}px;background:${color}"></i>
        <span>${label}<br>${displayValue}</span>
      </div>
    `;
  }).join('');
}

function renderRestaurantSalesCharts(dashboard = {}) {
  const sales = dashboard.restaurantSales || {};
  const daily = Array.isArray(sales.daily) ? sales.daily : [];
  const monthly = Array.isArray(sales.monthly) ? sales.monthly : [];
  const yearly = Array.isArray(sales.yearly) ? sales.yearly : [];

  const dailyTotal = daily.reduce((sum, row) => sum + numeric(row.total_sales), 0);
  const monthlyTotal = monthly.reduce((sum, row) => sum + numeric(row.total_sales), 0);
  const yearlyTotal = yearly.reduce((sum, row) => sum + numeric(row.total_sales), 0);

  if (el('dashboardSalesDailyMeta')) {
    el('dashboardSalesDailyMeta').textContent = `${daily.length} days · ${compactMoney(dailyTotal)}`;
  }
  if (el('dashboardSalesMonthlyMeta')) {
    el('dashboardSalesMonthlyMeta').textContent = `${monthly.length} months · ${compactMoney(monthlyTotal)}`;
  }
  if (el('dashboardSalesYearlyMeta')) {
    el('dashboardSalesYearlyMeta').textContent = `${yearly.length} years · ${compactMoney(yearlyTotal)}`;
  }

  renderSalesAreaChart(
    'dashboardSalesDailyChart',
    daily,
    (row) => String(row.sales_date || '').slice(5) || 'Day',
    (row) => numeric(row.total_sales),
    { accent: '#2563eb' }
  );

  renderSalesColumnChart(
    'dashboardSalesMonthlyChart',
    monthly,
    (row) => String(row.sales_period || '').slice(5) || 'Month',
    (row) => numeric(row.total_sales),
    { accent: '#0f766e' }
  );

  renderSalesDonutChart(
    'dashboardSalesYearlyChart',
    yearly,
    (row) => String(row.sales_period || '-'),
    (row) => numeric(row.total_sales),
    { accent: '#b45309' }
  );
}

function renderSalesAreaChart(containerId, items, getLabel, getValue, options = {}) {
  const container = el(containerId);
  if (!container) return;

  const rows = Array.isArray(items) ? items.slice(-30) : [];
  if (!rows.length) {
    container.innerHTML = '<div class="sales-chart-empty">No sales data yet.</div>';
    const best = el(containerId.replace('Chart', 'Best'));
    if (best) best.textContent = '--';
    return;
  }

  const values = rows.map((row) => numeric(getValue(row)));
  const labels = rows.map((row) => String(getLabel(row) || '-'));
  const max = Math.max(1, ...values);
  const width = 640;
  const height = 260;
  const padX = 34;
  const padY = 22;
  const chartW = width - (padX * 2);
  const chartH = height - (padY * 2) - 18;
  const step = values.length > 1 ? chartW / (values.length - 1) : chartW;
  const points = values.map((value, index) => {
    const x = padX + (index * step);
    const y = padY + (chartH - ((value / max) * chartH));
    return { x, y, value, label: labels[index] };
  });
  const linePath = points.map((p, index) => `${index === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ');
  const areaPath = `${linePath} L ${points[points.length - 1].x.toFixed(1)} ${padY + chartH} L ${points[0].x.toFixed(1)} ${padY + chartH} Z`;
  const gridLines = Array.from({ length: 4 }).map((_, index) => {
    const y = padY + (chartH / 3) * index;
    return `<line x1="${padX}" y1="${y}" x2="${width - padX}" y2="${y}" stroke="rgba(23,63,149,0.08)" stroke-width="1" />`;
  }).join('');
  const markerNodes = points.map((point, index) => `
    <g>
      <circle cx="${point.x.toFixed(1)}" cy="${point.y.toFixed(1)}" r="4.5" fill="#ffffff" stroke="${options.accent || '#2563eb'}" stroke-width="2">
        <title>${escapeHtml(point.label)}: ${money(point.value)}</title>
      </circle>
      ${index % Math.max(1, Math.ceil(points.length / 6)) === 0 || index === points.length - 1 ? `<text x="${point.x.toFixed(1)}" y="${height - 8}" text-anchor="middle" fill="#6a7483" font-size="12" font-weight="600">${escapeHtml(point.label)}</text>` : ''}
    </g>
  `).join('');
  const highest = points.reduce((best, point) => (point.value > best.value ? point : best), points[0]);

  container.innerHTML = `
    <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Restaurant sales trend chart">
      <defs>
        <linearGradient id="${containerId}-area" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${options.accent || '#2563eb'}" stop-opacity="0.36" />
          <stop offset="100%" stop-color="${options.accent || '#2563eb'}" stop-opacity="0.03" />
        </linearGradient>
      </defs>
      ${gridLines}
      <path d="${areaPath}" fill="url(#${containerId}-area)" />
      <path d="${linePath}" fill="none" stroke="${options.accent || '#2563eb'}" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
      ${markerNodes}
    </svg>
  `;

  const best = el(containerId.replace('Chart', 'Best'));
  if (best) {
    best.textContent = `${highest.label} · ${money(highest.value)}`;
  }
}

function renderSalesColumnChart(containerId, items, getLabel, getValue, options = {}) {
  const container = el(containerId);
  if (!container) return;

  const rows = Array.isArray(items) ? items.slice(-12) : [];
  if (!rows.length) {
    container.innerHTML = '<div class="sales-chart-empty">No sales data yet.</div>';
    const best = el(containerId.replace('Chart', 'Best'));
    if (best) best.textContent = '--';
    return;
  }

  const values = rows.map((row) => numeric(getValue(row)));
  const labels = rows.map((row) => String(getLabel(row) || '-'));
  const max = Math.max(1, ...values);
  const width = 640;
  const height = 260;
  const padX = 22;
  const padY = 22;
  const chartW = width - (padX * 2);
  const chartH = height - (padY * 2) - 28;
  const barGap = 10;
  const barWidth = Math.max(18, (chartW - (barGap * (values.length - 1))) / values.length);
  const bars = values.map((value, index) => {
    const barHeight = Math.max(8, (value / max) * chartH);
    const x = padX + index * (barWidth + barGap);
    const y = padY + (chartH - barHeight);
    return `
      <g>
        <rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${barWidth.toFixed(1)}" height="${barHeight.toFixed(1)}" rx="12" fill="${options.accent || '#0f766e'}" opacity="0.92">
          <title>${escapeHtml(labels[index])}: ${money(value)}</title>
        </rect>
        <text x="${(x + barWidth / 2).toFixed(1)}" y="${height - 10}" text-anchor="middle" fill="#6a7483" font-size="12" font-weight="600">${escapeHtml(labels[index])}</text>
      </g>
    `;
  }).join('');
  const highest = rows.reduce((best, row, index) => (values[index] > best.value ? { value: values[index], label: labels[index] } : best), { value: values[0], label: labels[0] });

  container.innerHTML = `
    <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Restaurant sales monthly chart">
      <defs>
        <linearGradient id="${containerId}-bar" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${options.accent || '#0f766e'}" />
          <stop offset="100%" stop-color="${options.accent || '#0f766e'}" stop-opacity="0.72" />
        </linearGradient>
      </defs>
      <line x1="${padX}" y1="${padY + chartH}" x2="${width - padX}" y2="${padY + chartH}" stroke="rgba(23,63,149,0.10)" stroke-width="1.2" />
      ${bars}
    </svg>
  `;

  const best = el(containerId.replace('Chart', 'Best'));
  if (best) {
    best.textContent = `${highest.label} · ${money(highest.value)}`;
  }
}

function renderSalesDonutChart(containerId, items, getLabel, getValue, options = {}) {
  const container = el(containerId);
  if (!container) return;

  const rows = Array.isArray(items) ? items.slice(-6) : [];
  if (!rows.length) {
    container.innerHTML = '<div class="sales-chart-empty">No sales data yet.</div>';
    const best = el(containerId.replace('Chart', 'Best'));
    if (best) best.textContent = '--';
    return;
  }

  const values = rows.map((row) => numeric(getValue(row)));
  const labels = rows.map((row) => String(getLabel(row) || '-'));
  const total = values.reduce((sum, value) => sum + value, 0) || 1;
  const width = 640;
  const height = 260;
  const cx = 160;
  const cy = 130;
  const radius = 78;
  const circumference = 2 * Math.PI * radius;

  let offset = 0;
  const segments = values.map((value, index) => {
    const length = (value / total) * circumference;
    const color = chartPalette(index);
    const node = `
      <circle cx="${cx}" cy="${cy}" r="${radius}" fill="none" stroke="${color}" stroke-width="26" stroke-dasharray="${length.toFixed(3)} ${circumference.toFixed(3)}" stroke-dashoffset="${(-offset).toFixed(3)}" transform="rotate(-90 ${cx} ${cy})">
        <title>${escapeHtml(labels[index])}: ${money(value)} (${((value / total) * 100).toFixed(1)}%)</title>
      </circle>
    `;
    offset += length;
    return node;
  }).join('');

  const legendItems = rows.map((row, index) => {
    const value = values[index];
    const share = ((value / total) * 100).toFixed(1);
    return `
      <div class="sales-donut-legend-item">
        <div class="sales-donut-legend-left">
          <span class="sales-donut-legend-swatch" style="background:${chartPalette(index)}"></span>
          <div><strong>${escapeHtml(labels[index])}</strong></div>
        </div>
        <div>${money(value)} · ${share}%</div>
      </div>
    `;
  }).join('');

  const topYear = rows.reduce((best, row, index) => (values[index] > best.value ? { value: values[index], label: labels[index] } : best), { value: values[0], label: labels[0] });

  container.innerHTML = `
    <div class="sales-donut-layout">
      <svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Restaurant sales yearly chart">
        <circle cx="${cx}" cy="${cy}" r="${radius}" fill="none" stroke="rgba(23,63,149,0.08)" stroke-width="26"></circle>
        ${segments}
        <text x="${cx}" y="${cy - 8}" text-anchor="middle" class="sales-donut-center-label">Yearly revenue</text>
        <text x="${cx}" y="${cy + 24}" text-anchor="middle" class="sales-donut-center-value">${compactMoney(total)}</text>
        <text x="${cx}" y="${cy + 48}" text-anchor="middle" class="sales-donut-center-subtitle">Total yearly sales</text>
      </svg>
      <div class="sales-donut-legend">
        ${legendItems}
      </div>
    </div>
  `;

  const best = el(containerId.replace('Chart', 'Best'));
  if (best) {
    best.textContent = `${topYear.label} · ${money(topYear.value)}`;
  }
}

function refreshMotionEffects(root = document) {
  const nodes = root.querySelectorAll('.card, .panel, .adminx-card, .adminx-rail-card, .summary-item, table tbody tr');
  let sequence = 0;

  nodes.forEach((node) => {
    if (node.dataset.fxBound === '1') {
      return;
    }

    node.dataset.fxBound = '1';
    node.classList.add('fx-reveal');
    node.style.setProperty('--fx-delay', `${Math.min(sequence * 26, 280)}ms`);
    sequence += 1;

    if (prefersReducedMotion) {
      node.classList.add('fx-visible');
      return;
    }

    ensureRevealObserver();
    if (revealObserver) {
      revealObserver.observe(node);
    } else {
      node.classList.add('fx-visible');
    }
  });
}

function wireRippleEffect() {
  document.addEventListener('click', (ev) => {
    const target = ev.target.closest('.btn, .tab-btn');
    if (!target) {
      return;
    }

    const rect = target.getBoundingClientRect();
    const ripple = document.createElement('span');
    ripple.className = 'fx-ripple';
    ripple.style.left = `${ev.clientX - rect.left}px`;
    ripple.style.top = `${ev.clientY - rect.top}px`;
    target.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove());
  });
}

async function api(path, opts = {}) {
  // Resolve API path for deployments served under a subfolder (e.g. /InnSync/public)
  let resolvedPath = path;
  try {
    if (typeof path === 'string' && path.indexOf('/api/') === 0) {
      // If the app is hosted under a /.../public/ path, compute the project root
      // e.g. /InnSync/public/... -> appBase = /InnSync
      const m = window.location.pathname.match(/^(.*)\/public(\/|$)/);
      const appBase = m ? m[1] : '';
      resolvedPath = (appBase || '') + path;
    }
  } catch (_e) { /* ignore resolution errors */ }

  const res = await fetch(resolvedPath, {
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    ...opts,
  });

  const isCsv = (res.headers.get('content-type') || '').includes('text/csv');
  if (isCsv) {
    return { csv: await res.blob(), raw: res };
  }

  const text = await res.text();
  let data = {};
  try {
    data = text ? JSON.parse(text) : {};
  } catch (_e) {
    const snippet = String(text || '').trim().slice(0, 240);
    const url = res.url || resolvedPath || '(unknown)';
    const status = res.status || 0;
    data = { success: false, message: `Invalid server response from ${url} (status ${status})${snippet ? ': ' + snippet : '.'}` };
  }
  if (!res.ok || data.success === false) {
    const fallback = data.message || (text ? String(text).trim().slice(0, 240) : 'Request failed.');
    const err = new Error(fallback || 'Request failed.');
    err.statusCode = res.status;
    err.module = data.module || '';
    err.action = data.action || '';
    throw err;
  }
  return data;
}

function toast(message) {
  const t = el('toast');
  t.textContent = message;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
}

async function readJsonResponse(res, fallbackMessage = 'Request failed.') {
  const text = await res.text();
  let data = {};
  try {
    data = text ? JSON.parse(text) : {};
  } catch (_e) {
    const snippet = String(text || '').trim().slice(0, 240);
    throw new Error(snippet ? `${fallbackMessage}: ${snippet}` : fallbackMessage);
  }

  if (!res.ok || data.success === false) {
    const message = data.message || (text ? String(text).trim().slice(0, 240) : fallbackMessage);
    throw new Error(message || fallbackMessage);
  }

  return data;
}

// ==================== FORM VALIDATION SYSTEM ====================

const ValidationRules = {
  // Menu Item Form
  menuItemName: {
    required: true,
    minLength: 2,
    maxLength: 100,
    errorMessages: {
      required: 'Menu item name is required',
      minLength: 'Name must be at least 2 characters',
      maxLength: 'Name must not exceed 100 characters'
    }
  },
  menuItemPrice: {
    required: true,
    min: 0.01,
    pattern: /^\d+(\.\d{1,2})?$/,
    errorMessages: {
      required: 'Price is required',
      min: 'Price must be greater than 0',
      pattern: 'Price must be a valid number (e.g., 99.99)'
    }
  },
  menuItemCategory: {
    required: true,
    errorMessages: {
      required: 'Category selection is required'
    }
  },

  // Room Form
  roomNumber: {
    required: true,
    minLength: 1,
    maxLength: 50,
    errorMessages: {
      required: 'Room number is required',
      minLength: 'Room number must be at least 1 character',
      maxLength: 'Room number must not exceed 50 characters'
    }
  },
  roomType: {
    required: true,
    minLength: 2,
    maxLength: 100,
    errorMessages: {
      required: 'Room type is required',
      minLength: 'Room type must be at least 2 characters',
      maxLength: 'Room type must not exceed 100 characters'
    }
  },
  roomCategoryId: {
    required: true,
    errorMessages: {
      required: 'Room category is required'
    }
  },
  roomCapacity: {
    required: true,
    min: 1,
    errorMessages: {
      required: 'Room capacity is required',
      min: 'Capacity must be at least 1'
    }
  },
  roomPrice: {
    required: true,
    min: 0,
    pattern: /^\d+(\.\d{1,2})?$/,
    errorMessages: {
      required: 'Price is required',
      min: 'Price cannot be negative',
      pattern: 'Price must be a valid number (e.g., 999.99)'
    }
  },

  // Reservation Form
  resGuestId: {
    required: true,
    min: 1,
    errorMessages: {
      required: 'Guest ID is required',
      min: 'Guest ID must be positive'
    }
  },
  resRoomId: {
    required: true,
    min: 1,
    errorMessages: {
      required: 'Room ID is required',
      min: 'Room ID must be positive'
    }
  },
  resCheckIn: {
    required: true,
    errorMessages: {
      required: 'Check-in date is required'
    }
  },
  resCheckOut: {
    required: true,
    errorMessages: {
      required: 'Check-out date is required'
    }
  },
  resAdults: {
    required: true,
    min: 1,
    errorMessages: {
      required: 'Number of adults is required',
      min: 'Must have at least 1 adult'
    }
  }
};

// Prefetch commonly-used API endpoints during idle time
function prefetchCommon() {
  const toPrefetch = [
    ['/api/public.php?action=homepage', 'homepage'],
    ['/api/hms.php?action=rooms.list', 'rooms'],
    ['/api/rms.php?action=menu.list', 'menu'],
    ['/api/auth.php?action=me', 'me']
  ];
  toPrefetch.forEach(([path, key]) => {
    cachedApi(path, key, 300000).catch(() => {});
  });
}

if ('requestIdleCallback' in window) {
  requestIdleCallback(() => prefetchCommon(), { timeout: 2000 });
} else {
  setTimeout(prefetchCommon, 2000);
}

/**
 * Show error message for a field
 */
function showFieldError(fieldId, message) {
  const input = el(fieldId);
  if (!input) return;

  input.classList.add('form-error');

  let errorMsg = input.parentElement?.querySelector('.form-error-message');
  if (!errorMsg) {
    errorMsg = document.createElement('div');
    errorMsg.className = 'form-error-message';
    input.parentElement?.appendChild(errorMsg);
  }

  errorMsg.textContent = message;
  errorMsg.classList.add('show');
}

/**
 * Clear error message for a field
 */
function clearFieldError(fieldId) {
  const input = el(fieldId);
  if (!input) return;

  input.classList.remove('form-error');

  const errorMsg = input.parentElement?.querySelector('.form-error-message');
  if (errorMsg) {
    errorMsg.classList.remove('show');
  }
}

/**
 * Validate a single field
 */
function validateField(fieldId, rules) {
  const input = el(fieldId);
  if (!input) return true;

  const value = input.value.trim();

  // Check required
  if (rules.required && !value) {
    showFieldError(fieldId, rules.errorMessages.required);
    return false;
  }

  if (!value) {
    clearFieldError(fieldId);
    return true;
  }

  // Check min length (for text)
  if (rules.minLength && value.length < rules.minLength) {
    showFieldError(fieldId, rules.errorMessages.minLength);
    return false;
  }

  // Check max length
  if (rules.maxLength && value.length > rules.maxLength) {
    showFieldError(fieldId, rules.errorMessages.maxLength);
    return false;
  }

  // Check numeric min/max
  const numValue = Number(value);
  if (rules.min !== undefined && numValue < rules.min) {
    showFieldError(fieldId, rules.errorMessages.min);
    return false;
  }

  if (rules.max !== undefined && numValue > rules.max) {
    showFieldError(fieldId, rules.errorMessages.max);
    return false;
  }

  // Check pattern
  if (rules.pattern && !rules.pattern.test(value)) {
    showFieldError(fieldId, rules.errorMessages.pattern);
    return false;
  }

  clearFieldError(fieldId);
  return true;
}

/**
 * Validate entire form
 */
function validateForm(fieldIds) {
  let isValid = true;

  fieldIds.forEach((fieldId) => {
    const rules = ValidationRules[fieldId];
    if (rules) {
      if (!validateField(fieldId, rules)) {
        isValid = false;
      }
    }
  });

  return isValid;
}

/**
 * Clear all errors for a modal form
 */
function clearFormErrors(fieldIds) {
  fieldIds?.forEach((fieldId) => {
    clearFieldError(fieldId);
  });
}

// ==================== END FORM VALIDATION SYSTEM ====================

function money(v) {
  return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(v || 0));
}

function statusBadge(status) {
  const raw = String(status || 'pending').toLowerCase();
  const key = raw === 'aligned'
    ? 'confirmed'
    : raw === 'partial'
      ? 'pending'
      : raw === 'not_aligned'
        ? 'failed'
        : raw;
  const classKey = key.replace(/[^a-z0-9_-]/g, '');
  return `<span class="status ${classKey}">${escapeHtml(status || 'pending')}</span>`;
}

function renderMenuRows(rows) {
  const body = el('menuBody');
  if (!body) return;

  body.innerHTML = rows.map((row) => `
    <tr>
      <td>${row.menu_id || '-'}</td>
      <td>${row.image_url ? `<img class="menu-thumb" src="${escapeHtml(row.image_url)}" alt="${escapeHtml(row.name || 'Menu item')}" loading="lazy">` : '<span class="hint">No image</span>'}</td>
      <td>${row.name || '-'}</td>
      <td>${row.category || '-'}</td>
      <td>PHP ${Number(row.price || 0).toFixed(2)}</td>
      <td>${statusBadge(row.availability)}</td>
      <td>
        <button class="btn small" type="button" data-edit-menu-id="${row.menu_id}">Edit</button>
        <button class="btn small danger" type="button" data-delete-menu-id="${row.menu_id}">Delete</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="7">No menu items found.</td></tr>';
  // Attach per-row handlers so Edit/Delete still work if global delegation isn't available
  body.querySelectorAll('[data-edit-menu-id]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
      const id = Number(btn.getAttribute('data-edit-menu-id'));
      if (Number.isFinite(id) && id > 0) showMenuItemModal(id).catch((e) => toast(e.message));
    });
  });
  body.querySelectorAll('[data-delete-menu-id]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
      const id = Number(btn.getAttribute('data-delete-menu-id'));
      if (Number.isFinite(id) && id > 0) confirmDelete('menu', id);
    });
  });
  enhanceTable('menuTable');
}

function renderRoomRows(rows) {
  const body = el('roomBody');
  if (!body) return;

  body.innerHTML = rows.map((row) => `
    <tr>
      <td>${row.room_number || row.room_id || '-'}</td>
      <td>${row.image_url ? `<img class="room-thumb" src="${escapeHtml(row.image_url)}" alt="${escapeHtml(row.room_type || row.room_number || 'Room')}" loading="lazy">` : '<span class="hint">No image</span>'}</td>
      <td>${row.category_name || row.room_type || '-'}</td>
      <td>${row.capacity || '-'}</td>
      <td>PHP ${Number(row.price || 0).toFixed(2)}${row.stay_time_label ? `<br><small>${row.stay_time_label}</small>` : ''}</td>
      <td>${statusBadge(row.status)}</td>
      <td>
        <button class="btn small" type="button" data-edit-room-id="${row.room_id}">Edit</button>
        <button class="btn small danger" type="button" data-delete-room-id="${row.room_id}">Delete</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="7">No rooms found.</td></tr>';
  body.querySelectorAll('[data-edit-room-id]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
      const id = Number(btn.getAttribute('data-edit-room-id'));
      if (Number.isFinite(id) && id > 0) showRoomModal(id).catch((e) => toast(e.message));
    });
  });
  body.querySelectorAll('[data-delete-room-id]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
      const id = Number(btn.getAttribute('data-delete-room-id'));
      if (Number.isFinite(id) && id > 0) confirmDelete('room', id);
    });
  });
  enhanceTable('roomTable');
}

function escapeHtml(value) {
  const div = document.createElement('div');
  div.textContent = value == null ? '' : String(value);
  return div.innerHTML;
}

function shortDateTime(value) {
  return value ? escapeHtml(String(value)) : '-';
}

function switchTab(name) {
  document.querySelectorAll('.tab-btn').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.tab === name);
  });
  document.querySelectorAll('.tab-view').forEach((view) => {
    view.classList.toggle('active', view.id === `view-${name}`);
  });
}

function getTableState(tableId) {
  if (!tableState[tableId]) {
    tableState[tableId] = {
      rows: [],
      page: 1,
      pageSize: 8,
      sortCol: 0,
      sortDir: 'asc',
      initialized: false,
    };
  }
  return tableState[tableId];
}

function asComparable(value) {
  const cleaned = String(value).replace(/[^0-9.-]/g, '');
  const n = Number(cleaned);
  if (!Number.isNaN(n) && cleaned !== '') {
    return n;
  }
  return String(value).toLowerCase();
}

function renderEnhancedTable(tableId) {
  const table = el(tableId);
  if (!table) return;

  const tbody = table.querySelector('tbody');
  const st = getTableState(tableId);
  const sortedRows = [...st.rows].sort((a, b) => {
    const av = asComparable(a.cells[st.sortCol]?.textContent || '');
    const bv = asComparable(b.cells[st.sortCol]?.textContent || '');
    if (av === bv) return 0;
    if (st.sortDir === 'asc') return av > bv ? 1 : -1;
    return av < bv ? 1 : -1;
  });

  const totalPages = Math.max(1, Math.ceil(sortedRows.length / st.pageSize));
  st.page = Math.min(st.page, totalPages);
  st.page = Math.max(1, st.page);

  const start = (st.page - 1) * st.pageSize;
  const pageRows = sortedRows.slice(start, start + st.pageSize);

  tbody.innerHTML = '';
  if (pageRows.length === 0) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = table.querySelectorAll('thead th').length || 1;
    td.textContent = 'No rows';
    tr.appendChild(td);
    tbody.appendChild(tr);
  } else {
    pageRows.forEach((row) => tbody.appendChild(row.cloneNode(true)));
  }

  let controls = table.parentElement.querySelector(`[data-table-controls="${tableId}"]`);
  if (!controls) {
    controls = document.createElement('div');
    controls.className = 'actions-row';
    controls.dataset.tableControls = tableId;
    table.parentElement.appendChild(controls);
  }

  controls.innerHTML = `
    <button class="btn primary" data-table-prev="${tableId}">Prev</button>
    <span>Page ${st.page} / ${totalPages}</span>
    <button class="btn primary" data-table-next="${tableId}">Next</button>
    <label>Rows</label>
    <select data-table-size="${tableId}">
      <option value="5" ${st.pageSize === 5 ? 'selected' : ''}>5</option>
      <option value="8" ${st.pageSize === 8 ? 'selected' : ''}>8</option>
      <option value="12" ${st.pageSize === 12 ? 'selected' : ''}>12</option>
      <option value="20" ${st.pageSize === 20 ? 'selected' : ''}>20</option>
    </select>
  `;

  refreshMotionEffects(table.parentElement || document);
}

function enhanceTable(tableId) {
  const table = el(tableId);
  if (!table) return;

  const st = getTableState(tableId);
  const tbody = table.querySelector('tbody');
  const rows = Array.from(tbody.querySelectorAll('tr')).filter((r) => r.children.length > 1);
  st.rows = rows.map((r) => r.cloneNode(true));

  if (!st.initialized) {
    const headers = Array.from(table.querySelectorAll('thead th'));
    headers.forEach((th, idx) => {
      th.style.cursor = 'pointer';
      th.title = 'Sort';
      th.addEventListener('click', () => {
        if (st.sortCol === idx) {
          st.sortDir = st.sortDir === 'asc' ? 'desc' : 'asc';
        } else {
          st.sortCol = idx;
          st.sortDir = 'asc';
        }
        st.page = 1;
        renderEnhancedTable(tableId);
      });
    });
    st.initialized = true;
  }

  renderEnhancedTable(tableId);
}

function wireTableControls() {
  document.addEventListener('click', (ev) => {
    const prevId = ev.target.getAttribute('data-table-prev');
    if (prevId) {
      const st = getTableState(prevId);
      st.page = Math.max(1, st.page - 1);
      renderEnhancedTable(prevId);
    }

    const nextId = ev.target.getAttribute('data-table-next');
    if (nextId) {
      const st = getTableState(nextId);
      const totalPages = Math.max(1, Math.ceil(st.rows.length / st.pageSize));
      st.page = Math.min(totalPages, st.page + 1);
      renderEnhancedTable(nextId);
    }
  });

  document.addEventListener('change', (ev) => {
    const tableId = ev.target.getAttribute('data-table-size');
    if (!tableId) return;
    const st = getTableState(tableId);
    st.pageSize = Number(ev.target.value || 8);
    st.page = 1;
    renderEnhancedTable(tableId);
  });
}

function connectLiveFeed() {
  if (!window.EventSource) {
    el('liveStatus').textContent = 'Live: Unsupported';
    el('liveStatus').className = 'status failed';
    return;
  }

  const source = new EventSource('/api/stream.php');

  source.addEventListener('open', () => {
    el('liveStatus').textContent = 'Live: Connected';
    el('liveStatus').className = 'status confirmed';
  });

  source.addEventListener('dashboard', (event) => {
    try {
      const payload = JSON.parse(event.data);
      if (payload.type === 'dashboard_update') {
        loadDashboard().catch(() => {});
      }
    } catch {
      // Ignore malformed payloads.
    }
  });

  source.addEventListener('error', () => {
    el('liveStatus').textContent = 'Live: Reconnecting';
    el('liveStatus').className = 'status pending';
  });

  setInterval(() => {
    if (state.user) {
      loadDashboard().catch(() => {});
      loadReservations().catch(() => {});
      loadAuditLogs().catch(() => {});
    }
  }, 30000);
}

async function loadDashboard() {
  try {
    const [dashboardResult, recentResult, pendingResult] = await Promise.allSettled([
      api('/api/reports.php?action=dashboard'),
      api('/api/hms.php?action=room.bookings.recent&limit=25'),
      api('/api/hms.php?action=frontdesk.pending.reservations&limit=25'),
    ]);

    const dashboardPayload = dashboardResult.status === 'fulfilled' ? dashboardResult.value : null;
    const d = dashboardPayload && dashboardPayload.data ? dashboardPayload.data : {
      occupancy: { occupancy_rate_percent: 0, occupied_rooms: 0, total_rooms: 0 },
      revenueTrend: [],
      reservationStats: { total_reservations: 0, pending_reservations: 0, active_reservations: 0 },
      restaurantSales: { daily: [], monthly: [], yearly: [] },
      popularMenuItems: [],
      inventoryUsage: [],
      lowStockAlerts: [],
    };
    state.dashboardSummary = d;

    const recentBookings = recentResult.status === 'fulfilled'
      ? (recentResult.value?.data?.rows || [])
      : [];
    const pendingReservations = pendingResult.status === 'fulfilled'
      ? ((pendingResult.value?.data?.reservations || []).map((row) => ({
          reservation_id: row.reservationId,
          reservation_code: row.code,
          guest_name: `${row.guest?.firstName || ''} ${row.guest?.lastName || ''}`.trim(),
          guest_email: row.guest?.email || '',
          check_in: row.checkIn,
          check_out: row.checkOut,
          status: row.status,
          total_amount: row.totalAmount,
          adult_count: row.adultCount,
          child_count: row.childCount,
          source_channel: 'guest',
          special_requests: row.specialRequests || '',
          created_at: row.createdAt,
          room_numbers: row.roomNumbers || '',
          room_types: row.roomCategories || '',
          room_count: row.roomCount || 0,
        })))
      : [];

    state.frontDeskSnapshot = {
      recentBookings,
      pendingReservations,
    };

    renderFrontDeskSnapshot();

    if (el('revenueBody')) {
      el('revenueBody').innerHTML = d.revenueTrend.map((r) => `
        <tr>
          <td>${r.revenue_date}</td>
          <td>${money(r.total_revenue)}</td>
          <td>${money(r.hotel_revenue)}</td>
          <td>${money(r.restaurant_revenue)}</td>
        </tr>
      `).join('') || '<tr><td colspan="4">No revenue data</td></tr>';
      enhanceTable('revenueTable');
    }
  } catch (e) {
    // Dashboard metrics failed — show empty state but don't block the rest
    if (el('dashboardCards')) {
      el('dashboardCards').innerHTML = '<div class="card"><h4>Dashboard</h4><p>Data unavailable</p></div>';
    }
    try { console.warn('loadDashboard metrics failed:', e); } catch {}
  }

  Promise.allSettled([
    loadPosFeed().catch((e) => { try { console.warn('loadPosFeed failed:', e); } catch {} }),
    loadGuestRequests().catch((e) => { try { console.warn('loadGuestRequests failed:', e); } catch {} }),
    loadAdminCheckoutQueue().catch((e) => { try { console.warn('loadAdminCheckoutQueue failed:', e); } catch {} }),
    loadAdminRestaurantOrders().catch((e) => { try { console.warn('loadAdminRestaurantOrders failed:', e); } catch {} }),
    loadAdminTransactions().catch((e) => { try { console.warn('loadAdminTransactions failed:', e); } catch {} }),
  ]);

  renderExecutiveDashboard();
  loadSalesAnalytics();
}

function renderFrontDeskSnapshot() {
  const dashboard = state.dashboardSummary || {};
  const snapshot = state.frontDeskSnapshot || { recentBookings: [], pendingReservations: [] };
  const recentBookings = Array.isArray(snapshot.recentBookings) ? snapshot.recentBookings : [];
  const pendingReservations = Array.isArray(snapshot.pendingReservations) ? snapshot.pendingReservations : [];

  const totalRecent = recentBookings.length;
  const totalPending = pendingReservations.length;
  const activeReservations = recentBookings.filter((row) => ['confirmed', 'checked_in'].includes(String(row.status || '').toLowerCase())).length;
  const recentSales = recentBookings.reduce((sum, row) => sum + numeric(row.total_amount || row.totalAmount), 0);

  if (el('frontDeskSummaryMeta')) {
    el('frontDeskSummaryMeta').textContent = `${totalRecent} recent bookings · ${totalPending} pending`;
  }

  if (el('frontDeskSummaryCards')) {
    const cards = [
      { title: 'Recent Bookings', value: String(totalRecent) },
      { title: 'Pending Requests', value: String(totalPending) },
      { title: 'Active Bookings', value: String(activeReservations) },
      { title: 'Front Desk Sales', value: money(recentSales) },
      { title: 'Total Reservations', value: String(dashboard?.reservationStats?.total_reservations || 0) },
    ];
    el('frontDeskSummaryCards').innerHTML = cards.map((c) => `<div class="card"><h4>${c.title}</h4><p>${c.value}</p></div>`).join('');
  }

  if (el('frontDeskBookingsBody')) {
    const rows = [...recentBookings, ...pendingReservations]
      .sort((a, b) => new Date(b.created_at || b.createdAt || 0) - new Date(a.created_at || a.createdAt || 0))
      .slice(0, 8);

    el('frontDeskBookingsBody').innerHTML = rows.map((row) => {
      const guestName = row.guest_name || [row.guest?.firstName, row.guest?.lastName].filter(Boolean).join(' ') || '-';
      const roomNumbers = row.room_numbers || row.roomNumbers || '-';
      const source = row.source_channel || row.sourceChannel || 'frontdesk';
      const totalAmount = row.total_amount || row.totalAmount || 0;
      const rid = row.reservation_id || row.reservationId || 0;
      return `
        <tr>
          <td>${escapeHtml(String(row.reservation_code || row.code || rid || '-'))}</td>
          <td>${escapeHtml(String(guestName))}</td>
          <td>${escapeHtml(String(row.check_in || row.checkIn || '-'))} to ${escapeHtml(String(row.check_out || row.checkOut || '-'))}</td>
          <td>${escapeHtml(String(roomNumbers))}</td>
          <td>${escapeHtml(String(source))}</td>
          <td>${money(totalAmount)}</td>
          <td><button class="btn" data-view-reservation="${rid}">View</button></td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7">No front desk activity yet.</td></tr>';
    enhanceTable('frontDeskBookingsTable');
  }
}

async function loadPosFeed() {
  const data = await api('/api/reports.php?action=pos.feed&limit=80');
  const rows = data.data.rows || [];
  state.posFeedRows = rows;
  if (el('posFeedBody')) {
    el('posFeedBody').innerHTML = rows.map((r) => `
      <tr>
        <td>${r.created_at || '-'}</td>
        <td>${String(r.source || '-').toUpperCase()}</td>
        <td>${r.actor_name || '-'} (${r.actor_email || '-'})</td>
        <td>${r.request_id || '-'}</td>
        <td>${r.reservation_id || '-'}</td>
        <td>${r.items_count || 0}</td>
        <td>${money(r.total || 0)}</td>
      </tr>
    `).join('') || '<tr><td colspan="7">No POS activity yet.</td></tr>';

    enhanceTable('posFeedTable');
  }
}

async function loadGuestRequests() {
  const data = await api('/api/hms.php?action=reservations&status=Pending');
  const rows = data.data.rows || [];
  if (el('guestRequestsBody')) {
    el('guestRequestsBody').innerHTML = rows.map((r) => `
      <tr>
        <td>${r.reservation_code || r.reservation_id || '-'}</td>
        <td>${r.guest_name || '-'}</td>
        <td>${r.check_in || '-'} to ${r.check_out || '-'}</td>
        <td>${r.room_numbers || '-'}</td>
        <td>${statusBadge(r.status)}</td>
      </tr>
    `).join('') || '<tr><td colspan="5">No pending guest booking requests.</td></tr>';

    enhanceTable('guestRequestsTable');
  }
}

async function loadAdminCheckoutQueue() {
  // read filter controls if present
  const q = new URLSearchParams();
  q.set('action', 'cashier.checkouts');
  const limit = Number(el('adminTxnLimit')?.value || 120);
  const page = Number(el('adminTxnPage')?.dataset?.page || 1);
  q.set('limit', String(limit));
  q.set('page', String(page));
  if (el('adminTxnStartDate') && el('adminTxnStartDate').value) q.set('startDate', el('adminTxnStartDate').value);
  if (el('adminTxnEndDate') && el('adminTxnEndDate').value) q.set('endDate', el('adminTxnEndDate').value);
  if (el('adminTxnStatus') && el('adminTxnStatus').value) q.set('status', el('adminTxnStatus').value);

  const data = await api('/api/hms.php?' + q.toString());
  const rows = data.data.rows || [];
  if (el('adminCheckoutQueueBody')) {
    el('adminCheckoutQueueBody').innerHTML = rows.map((r) => `
      <tr>
        <td>${r.createdAt || '-'}</td>
        <td>${r.guestName || 'Walk-in Customer'}</td>
        <td>${r.reservationLabel || 'Walk-in'}</td>
        <td>${r.itemsCount || 0}</td>
        <td>${money(r.total || 0)}</td>
        <td>${statusBadge(String(r.status || 'pending'))}</td>
      </tr>
    `).join('') || '<tr><td colspan="6">No checkout queue entries.</td></tr>';

    enhanceTable('adminCheckoutQueueTable');
  }
}

// inject simple admin filters UI if admin checkout table exists but no filters present
if (el('adminCheckoutQueueTable') && !el('adminCheckoutFilters')) {
  const table = el('adminCheckoutQueueTable');
  const wrapper = document.createElement('div');
  wrapper.id = 'adminCheckoutFilters';
  wrapper.style.display = 'flex';
  wrapper.style.gap = '8px';
  wrapper.style.alignItems = 'center';
  wrapper.style.margin = '8px 0';
  wrapper.innerHTML = `
    <label class="hint">From</label><input id="adminTxnStartDate" type="date">
    <label class="hint">To</label><input id="adminTxnEndDate" type="date">
    <label class="hint">Status</label>
    <select id="adminTxnStatus"><option value="">All</option><option value="pending">Pending</option><option value="processed">Processed</option></select>
    <label class="hint">Limit</label>
    <select id="adminTxnLimit"><option value="10">10</option><option value="25">25</option><option value="120" selected>120</option></select>
    <button id="adminTxnPrev" class="btn btn-link">Prev</button>
    <span id="adminTxnPage" data-page="1" class="hint">Page 1</span>
    <button id="adminTxnNext" class="btn btn-link">Next</button>
  `;
  table.parentNode.insertBefore(wrapper, table);

  // wire events
  const reloadAdminQueue = () => {
    // reset page when filters change
    el('adminTxnPage').dataset.page = '1';
    loadAdminCheckoutQueue().catch(() => {});
  };
  ['adminTxnStartDate','adminTxnEndDate','adminTxnStatus','adminTxnLimit'].forEach(id => {
    const n = el(id);
    if (n) n.addEventListener('change', reloadAdminQueue);
  });
  if (el('adminTxnPrev')) el('adminTxnPrev').addEventListener('click', () => {
    const pageNode = el('adminTxnPage');
    let p = Number(pageNode.dataset.page || 1);
    if (p > 1) { p -= 1; pageNode.dataset.page = String(p); pageNode.textContent = `Page ${p}`; loadAdminCheckoutQueue().catch(()=>{}); }
  });
  if (el('adminTxnNext')) el('adminTxnNext').addEventListener('click', () => {
    const pageNode = el('adminTxnPage');
    let p = Number(pageNode.dataset.page || 1);
    p += 1; pageNode.dataset.page = String(p); pageNode.textContent = `Page ${p}`; loadAdminCheckoutQueue().catch(()=>{});
  });
}

async function loadAdminRestaurantOrders() {
  const data = await api('/api/hms.php?action=restaurant.panel&limit=120');
  const rows = Array.isArray(data.data.rows) ? data.data.rows : [];
  state.adminRestaurantRows = rows;
  if (el('adminRestaurantOrdersBody')) {
    el('adminRestaurantOrdersBody').innerHTML = rows.map((row) => `
      <tr>
        <td>#${row.requestId || '-'}</td>
        <td>${row.guestName || 'Walk-in'}</td>
        <td>${row.reservationLabel || 'Walk-in'}</td>
        <td>${row.itemsCount || 0}</td>
        <td>${money(row.total || 0)}</td>
        <td>${statusBadge(String(row.status || 'pending'))}</td>
      </tr>
    `).join('') || '<tr><td colspan="6">No restaurant orders yet.</td></tr>';

    enhanceTable('adminRestaurantOrdersTable');
  }
}

async function loadAdminTransactions() {
  const data = await api('/api/billing.php?action=recent.transactions&limit=80');
  const rows = data.data.rows || [];
  state.adminTransactionRows = rows;
  if (el('adminTransactionsBody')) {
    el('adminTransactionsBody').innerHTML = rows.map((r) => `
      <tr>
        <td>${r.paid_at || '-'}</td>
        <td>${r.guest_name || 'Walk-in'}</td>
        <td>${r.invoice_no || r.invoice_id || '-'}</td>
        <td>${r.payment_method || '-'}</td>
        <td>${money(r.amount || 0)}</td>
        <td>${statusBadge(String(r.status || 'pending'))}</td>
      </tr>
    `).join('') || '<tr><td colspan="6">No recent cashier transactions.</td></tr>';

    enhanceTable('adminTransactionsTable');
  }
}

function renderExecutiveDashboard() {
  const dashboard = state.dashboardSummary || {};
  const orders = Array.isArray(state.adminRestaurantRows) ? state.adminRestaurantRows : [];
  const txns = Array.isArray(state.adminTransactionRows) ? state.adminTransactionRows : [];
  const feed = Array.isArray(state.posFeedRows) ? state.posFeedRows : [];
  const snapshot = state.frontDeskSnapshot || { recentBookings: [], pendingReservations: [] };

  const orderCount = orders.length;
  const orderRevenue = orders.reduce((sum, row) => sum + numeric(row.total), 0);
  const processedOrders = orders.filter((row) => String(row.status || '').toLowerCase() === 'processed').length;
  const processedRate = orderCount > 0 ? (processedOrders / orderCount) * 100 : 0;
  const avgOrderValue = orderCount > 0 ? orderRevenue / orderCount : 0;

  const txnRevenue = txns.reduce((sum, row) => sum + numeric(row.amount), 0);
  const occupancyRate = Number(dashboard?.occupancy?.occupancy_rate_percent || 0);
  const totalRooms = Number(dashboard?.occupancy?.total_rooms || 0);
  const frontDeskRecentCount = Array.isArray(snapshot.recentBookings) ? snapshot.recentBookings.length : 0;
  const frontDeskPendingCount = Array.isArray(snapshot.pendingReservations) ? snapshot.pendingReservations.length : 0;
  const frontDeskRevenue = Array.isArray(snapshot.recentBookings)
    ? snapshot.recentBookings.reduce((sum, row) => sum + numeric(row.total_amount || row.totalAmount), 0)
    : 0;

  const cards = [
    { title: 'Total Orders', value: String(orderCount) },
    { title: 'Restaurant Sales', value: money(orderRevenue) },
    { title: 'Avg Sale Price', value: money(avgOrderValue) },
    { title: 'Peak Yield', value: `${processedRate.toFixed(1)}%` },
    { title: 'Blended Revenue', value: money(txnRevenue) },
    { title: 'Occupancy', value: `${occupancyRate.toFixed(2)}%` },
    { title: 'Total Listings', value: String(totalRooms) },
  ];

  if (el('dashboardCards')) {
    el('dashboardCards').innerHTML = cards.map((c) => `<div class="card"><h4>${c.title}</h4><p>${c.value}</p></div>`).join('');
  }



  const topRows = Array.isArray(dashboard.popularMenuItems) ? dashboard.popularMenuItems : (Array.isArray(dashboard.popularMenu) ? dashboard.popularMenu : []);
  if (el('dashboardTopMenuBody')) {
    el('dashboardTopMenuBody').innerHTML = topRows.map((r) => {
      const name = r.item_name || r.menu_item || r.menu_name || '-';
      const qty = numeric(r.order_count || r.qty || r.quantity);
      const amount = numeric(r.total_sales || r.total_amount || r.amount);
      return `
        <tr>
          <td>${name}</td>
          <td>${qty}</td>
          <td>${money(amount)}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="3">No top menu data yet.</td></tr>';
    enhanceTable('dashboardTopMenuTable');
  }

  const methodMap = new Map();
  txns.forEach((row) => {
    const key = String(row.payment_method || 'unknown').trim() || 'unknown';
    if (!methodMap.has(key)) {
      methodMap.set(key, { count: 0, total: 0 });
    }
    const current = methodMap.get(key);
    current.count += 1;
    current.total += numeric(row.amount);
  });
  const methodRows = Array.from(methodMap.entries()).map(([method, v]) => ({ method, count: v.count, total: v.total }));

  if (el('dashboardMethodBody')) {
    el('dashboardMethodBody').innerHTML = methodRows.map((row) => `
      <tr>
        <td>${row.method}</td>
        <td>${row.count}</td>
        <td>${money(row.total)}</td>
      </tr>
    `).join('') || '<tr><td colspan="3">No payment data yet.</td></tr>';
    enhanceTable('dashboardMethodTable');
  }

  const hourlyMap = new Map();
  orders.forEach((row) => {
    const stamp = String(row.createdAt || row.created_at || '');
    const hour = stamp.length >= 13 ? stamp.slice(11, 13) : '00';
    if (!hourlyMap.has(hour)) {
      hourlyMap.set(hour, { count: 0, total: 0 });
    }
    const current = hourlyMap.get(hour);
    current.count += 1;
    current.total += numeric(row.total);
  });
  const hourlyRows = Array.from(hourlyMap.entries())
    .sort((a, b) => Number(a[0]) - Number(b[0]))
    .map(([hour, v]) => ({ hour, count: v.count, total: v.total }));

  if (el('dashboardHourlyBody')) {
    el('dashboardHourlyBody').innerHTML = hourlyRows.map((row) => `
      <tr>
        <td>${row.hour}:00</td>
        <td>${row.count}</td>
        <td>${money(row.total)}</td>
      </tr>
    `).join('') || '<tr><td colspan="3">No hourly sales data yet.</td></tr>';
    enhanceTable('dashboardHourlyTable');
  }

  const insights = [
    { signal: 'Avg Value Leader', metric: 'Average Order Value', value: money(avgOrderValue), action: avgOrderValue >= 150 ? 'Premium Mix' : 'Value Boost', confidence: processedRate >= 80 ? '95%' : '78%' },
    { signal: 'Transaction Flow', metric: 'Cashier Throughput', value: `${txns.length} txns`, action: txns.length >= 10 ? 'Fast Lane' : 'Queue Assist', confidence: txns.length >= 10 ? '90%' : '72%' },
    { signal: 'Yield Pressure', metric: 'Processed Ratio', value: `${processedRate.toFixed(1)}%`, action: processedRate >= 75 ? 'Sustain' : 'Ops Tune', confidence: processedRate >= 75 ? '93%' : '70%' },
    { signal: 'Sales Density', metric: 'Restaurant Revenue', value: money(orderRevenue), action: orderRevenue >= 5000 ? 'Scale Demand' : 'Promote Bundles', confidence: orderRevenue >= 5000 ? '92%' : '75%' },
  ];

  if (el('dashboardInsightsBody')) {
    el('dashboardInsightsBody').innerHTML = insights.map((row) => `
      <tr>
        <td>${row.signal}</td>
        <td>${row.metric}</td>
        <td>${row.value}</td>
        <td>${row.action}</td>
        <td>${row.confidence}</td>
      </tr>
    `).join('');
    enhanceTable('dashboardInsightsTable');
  }

  if (el('dashboardSignalCount')) {
    el('dashboardSignalCount').textContent = `${insights.length} signals`;
  }
  if (el('dashboardProcessedValue')) {
    el('dashboardProcessedValue').textContent = `${processedRate.toFixed(1)}%`;
  }
  if (el('dashboardProcessedBar')) {
    el('dashboardProcessedBar').style.width = `${Math.max(0, Math.min(100, processedRate))}%`;
  }
  if (el('dashboardAvgOrder')) {
    el('dashboardAvgOrder').textContent = money(avgOrderValue);
  }
  if (el('dashboardRevenue')) {
    el('dashboardRevenue').textContent = money(orderRevenue);
  }

  renderRestaurantSalesCharts(dashboard);
}

function numeric(value) {
  const n = Number(value || 0);
  return Number.isFinite(n) ? n : 0;
}

function compactMoney(value) {
  const amount = numeric(value);
  if (amount >= 1000000) {
    return `₱${(amount / 1000000).toFixed(1)}M`;
  }
  if (amount >= 1000) {
    return `₱${(amount / 1000).toFixed(1)}K`;
  }
  return money(amount);
}

function chartPalette(index) {
  const colors = ['#2563eb', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
  return colors[index % colors.length];
}

function loadSalesAnalytics() {
  const orders = Array.isArray(state.adminRestaurantRows) ? state.adminRestaurantRows : [];
  const txns = Array.isArray(state.adminTransactionRows) ? state.adminTransactionRows : [];
  const dashboard = state.dashboardSummary || {};

  const orderCount = orders.length;
  const orderRevenue = orders.reduce((sum, row) => sum + numeric(row.total), 0);
  const avgOrderValue = orderCount > 0 ? orderRevenue / orderCount : 0;
  const processedOrders = orders.filter((row) => String(row.status || '').toLowerCase() === 'processed').length;
  const processedRate = orderCount > 0 ? (processedOrders / orderCount) * 100 : 0;

  const txnCount = txns.length;
  const txnRevenue = txns.reduce((sum, row) => sum + numeric(row.amount), 0);

  const cards = [
    { title: 'Restaurant Orders', value: orderCount },
    { title: 'Restaurant Sales', value: money(orderRevenue) },
    { title: 'Average Order Value', value: money(avgOrderValue) },
    { title: 'Processed Orders', value: `${processedOrders} (${processedRate.toFixed(1)}%)` },
    { title: 'Cashier Transactions', value: txnCount },
    { title: 'Transaction Sales', value: money(txnRevenue) },
  ];

  if (el('salesCards')) {
    el('salesCards').innerHTML = cards.map((c) => `<div class="card"><h4>${c.title}</h4><p>${c.value}</p></div>`).join('');
  }

  const popularRows = Array.isArray(dashboard.popularMenuItems) ? dashboard.popularMenuItems : (Array.isArray(dashboard.popularMenu) ? dashboard.popularMenu : []);
  if (el('salesTopMenuBody')) {
    el('salesTopMenuBody').innerHTML = popularRows.map((r) => {
      const qty = numeric(r.order_count || r.qty || r.quantity || 0);
      const amount = numeric(r.total_sales || r.total_amount || r.amount || 0);
      const name = r.item_name || r.menu_item || r.menu_name || '-';
      return `
        <tr>
          <td>${name}</td>
          <td>${qty}</td>
          <td>${money(amount)}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="3">No popular menu data yet.</td></tr>';
    enhanceTable('salesTopMenuTable');
  }

  const byMethod = new Map();
  txns.forEach((r) => {
    const method = String(r.payment_method || 'unknown').trim() || 'unknown';
    if (!byMethod.has(method)) {
      byMethod.set(method, { count: 0, total: 0 });
    }
    const entry = byMethod.get(method);
    entry.count += 1;
    entry.total += numeric(r.amount);
  });
  const methodRows = Array.from(byMethod.entries()).map(([method, v]) => ({ method, count: v.count, total: v.total }));
  if (el('salesMethodBody')) {
    el('salesMethodBody').innerHTML = methodRows.map((r) => `
      <tr>
        <td>${r.method}</td>
        <td>${r.count}</td>
        <td>${money(r.total)}</td>
      </tr>
    `).join('') || '<tr><td colspan="3">No payment data yet.</td></tr>';
    enhanceTable('salesMethodTable');
  }

  const byHour = new Map();
  orders.forEach((r) => {
    const stamp = String(r.createdAt || r.created_at || '');
    const hour = stamp.length >= 13 ? stamp.slice(11, 13) : '00';
    if (!byHour.has(hour)) {
      byHour.set(hour, { count: 0, total: 0 });
    }
    const entry = byHour.get(hour);
    entry.count += 1;
    entry.total += numeric(r.total);
  });
  const hourRows = Array.from(byHour.entries())
    .sort((a, b) => Number(a[0]) - Number(b[0]))
    .map(([hour, v]) => ({ hour, count: v.count, total: v.total }));

  if (el('salesHourlyBody')) {
    el('salesHourlyBody').innerHTML = hourRows.map((r) => `
      <tr>
        <td>${r.hour}:00</td>
        <td>${r.count}</td>
        <td>${money(r.total)}</td>
      </tr>
    `).join('') || '<tr><td colspan="3">No hourly sales data yet.</td></tr>';
    enhanceTable('salesHourlyTable');
  }
}

async function loadReservations() {
  const q = encodeURIComponent(el('reservationSearch')?.value || '');
  const status = encodeURIComponent(String(el('reservationStatusFilter')?.value || '').trim().toLowerCase());
  const body = el('reservationsBody');
  if (!body) return;

  try {
    const [activeData, pendingData] = await Promise.all([
      api('/api/hms.php?action=room.bookings.recent&limit=500'),
      api('/api/hms.php?action=frontdesk.pending.reservations&limit=500'),
    ]);

    const activeRows = Array.isArray(activeData.data?.rows) ? activeData.data.rows : [];
    const pendingRows = Array.isArray(pendingData.data?.reservations) ? pendingData.data.reservations.map((row) => ({
      reservation_id: row.reservationId,
      reservation_code: row.code || row.reservation_code,
      guest_name: `${row.guest?.firstName || ''} ${row.guest?.lastName || ''}`.trim() || 'Guest',
      check_in: row.checkIn || row.check_in || '',
      check_out: row.checkOut || row.check_out || '',
      room_numbers: row.roomNumbers || row.room_numbers || '-',
      status: row.status || 'pending',
      created_at: row.createdAt || row.created_at || '',
      total_amount: row.totalAmount || row.total_amount || 0,
      source_channel: 'guest',
      adult_count: row.adultCount || row.adult_count || 0,
      child_count: row.childCount || row.child_count || 0,
    })) : [];

    const mergedRows = [...activeRows, ...pendingRows].reduce((acc, row) => {
      const key = String(row.reservation_id || row.reservationId || row.reservation_code || row.code || '').trim();
      if (!key) return acc;
      if (!acc.has(key)) acc.set(key, row);
      return acc;
    }, new Map());

    const rows = Array.from(mergedRows.values())
      .map((row) => ({
        reservation_id: row.reservation_id || row.reservationId,
        reservation_code: row.reservation_code || row.code || row.reservationCode || '',
        guest_name: row.guest_name || `${row.first_name || ''} ${row.last_name || ''}`.trim() || 'Guest',
        check_in: row.check_in || row.checkIn || '',
        check_out: row.check_out || row.checkOut || '',
        room_numbers: row.room_numbers || row.roomNumbers || '-',
        status: String(row.status || 'pending').toLowerCase(),
        created_at: row.created_at || row.createdAt || '',
        source_channel: row.source_channel || row.sourceChannel || '',
        total_amount: row.total_amount || row.totalAmount || 0,
        created_by: row.created_by || row.createdBy || '',
      }))
      .filter((row) => {
        const haystack = [row.reservation_code, row.guest_name, row.room_numbers, row.status, row.source_channel, row.created_at]
          .map((value) => String(value || '').toLowerCase())
          .join(' ');
        const query = decodeURIComponent(q).toLowerCase();
        const statusFilter = decodeURIComponent(status).toLowerCase();
        if (query && !haystack.includes(query)) return false;
        if (statusFilter && String(row.status || '').toLowerCase() !== statusFilter) return false;
        return true;
      })
      .sort((a, b) => String(b.created_at || b.check_in || '').localeCompare(String(a.created_at || a.check_in || '')));

    state.reservationIndex = rows.reduce((index, row) => {
      const key = Number(row.reservation_id || 0);
      if (key > 0) {
        index[key] = row;
      }
      return index;
    }, {});

    body.innerHTML = rows.map((r) => `
    <tr>
      <td>${r.reservation_code || r.reservation_id}</td>
      <td>${r.guest_name}</td>
      <td>${r.check_in} to ${r.check_out}</td>
      <td>${r.room_numbers || '-'}</td>
      <td>${escapeHtml(String(r.source_channel || 'frontdesk'))}</td>
      <td>${money(r.total_amount || 0)}</td>
      <td>${statusBadge(r.status)}</td>
      <td style="white-space:nowrap;">
        <button class="btn" data-view-reservation="${r.reservation_id}">View</button>
        <button class="btn danger" data-archive-reservation="${r.reservation_id}">Archive</button>
      </td>
    </tr>
    `).join('') || '<tr><td colspan="8">No reservations found</td></tr>';
    enhanceTable('reservationsTable');
  } catch (e) {
    console.warn('loadReservations failed', e);
    body.innerHTML = `<tr><td colspan="8">Error loading reservations: ${escapeHtml(String(e.message || 'Unknown error'))}</td></tr>`;
    enhanceTable('reservationsTable');
    toast('Failed to load reservations: ' + (e.message || 'Unknown error'));
  }
}

// View reservation details (delegated)
document.addEventListener('click', (ev) => {
  const v = (ev.target && ev.target.closest) ? ev.target.closest('[data-view-reservation]') : null;
  if (!v) return;
  const rid = Number(v.getAttribute('data-view-reservation') || 0);
  if (!rid) return;
  withLoading('Loading reservation...', () => viewReservation(rid));
});

async function viewReservation(reservationId) {
  try {
    const data = await api(`/api/hms.php?action=reservation.get&reservationId=${encodeURIComponent(reservationId)}`);
    const res = data.data && data.data.reservation ? data.data.reservation : null;
    const guest = data.data && data.data.guest ? data.data.guest : null;
    const rooms = data.data && Array.isArray(data.data.rooms) ? data.data.rooms : [];
    const frontDeskRow = state.reservationIndex && state.reservationIndex[Number(reservationId)] ? state.reservationIndex[Number(reservationId)] : null;

    el('rdReservationCode').textContent = res ? (res.reservationCode || res.reservationId) : '-';
    el('rdStatus').textContent = res ? res.status : '-';
    el('rdCheckIn').textContent = res ? (res.checkIn || '-') : '-';
    el('rdCheckOut').textContent = res ? (res.checkOut || '-') : '-';
    el('rdGuestName').textContent = guest ? `${guest.firstName || ''} ${guest.lastName || ''}`.trim() || '-' : '-';
    el('rdGuestEmail').textContent = guest ? (guest.email || '-') : '-';
    el('rdGuestPhone').textContent = guest ? (guest.phone || '-') : '-';
    el('rdRooms').textContent = rooms.length ? rooms.map((r) => r.roomNumber || r.roomId).join(', ') : '-';
    el('rdSource').textContent = res ? (res.sourceChannel || '-') : '-';
    el('rdRequests').textContent = res ? (res.specialRequests || '-') : '-';
    el('rdCreatedBy').textContent = res && res.createdBy ? (res.createdBy.name || '-') : '-';
    el('rdCreatedAt').textContent = res ? (res.createdAt || '-') : '-';
    el('rdGuestCount').textContent = res ? `${Number(res.adultCount || 0)} adults, ${Number(res.childCount || 0)} children` : '-';
    el('rdTotalAmount').textContent = res ? money(res.totalAmount || 0) : '-';

    if (el('rdTransactionBody')) {
      const transaction = frontDeskRow || {};
      el('rdTransactionBody').innerHTML = `
        <div><strong>Reservation Code:</strong> ${escapeHtml(String(transaction.reservation_code || res?.reservationCode || '-'))}</div>
        <div><strong>Source Channel:</strong> ${escapeHtml(String(transaction.source_channel || res?.sourceChannel || '-'))}</div>
        <div><strong>Created At:</strong> ${escapeHtml(String(transaction.created_at || res?.createdAt || '-'))}</div>
        <div><strong>Created By:</strong> ${escapeHtml(String(res?.createdBy?.name || '-'))}</div>
        <div><strong>Room Numbers:</strong> ${escapeHtml(String(transaction.room_numbers || rooms.map((r) => r.roomNumber || r.roomId).join(', ') || '-'))}</div>
        <div><strong>Total Amount:</strong> ${escapeHtml(money(transaction.total_amount || res?.totalAmount || 0))}</div>
        <div><strong>Guest Count:</strong> ${escapeHtml(`${Number(transaction.adult_count || res?.adultCount || 0)} adults, ${Number(transaction.child_count || res?.childCount || 0)} children`)}</div>
      `;
    }

    openModal('reservationDetailsModal');
  } catch (e) {
    toast('Failed to load reservation details: ' + e.message);
  }
}

const rdCloseBtn = el('rdCloseBtn');
if (rdCloseBtn) rdCloseBtn.addEventListener('click', () => closeModal('reservationDetailsModal'));

async function archiveReservation(reservationId) {
  showLoadingOverlay('Archiving reservation...');
  try {
    const data = await api('/api/hms.php?action=reservation.archive', {
      method: 'POST',
      body: JSON.stringify({ reservationId }),
    });
    toast(data.message || `Reservation #${reservationId} archived.`);
    await loadReservations();
  } catch (e) {
    toast('Error archiving reservation: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

async function loadArchivedReservations() {
  const q = encodeURIComponent((el('archiveSearch') && el('archiveSearch').value) || '');
  const data = await api(`/api/hms.php?action=reservations.archived&q=${q}`);

  el('archivedReservationsBody').innerHTML = data.data.rows.map((r) => `
    <tr>
      <td>${r.reservation_code || r.reservation_id}</td>
      <td>${r.guest_name}</td>
      <td>${r.check_in} to ${r.check_out}</td>
      <td>${r.room_numbers || '-'}</td>
      <td>${statusBadge(r.status)}</td>
      <td>${r.deleted_at || '-'}</td>
    </tr>
  `).join('') || '<tr><td colspan="6">No archived reservations</td></tr>';
  enhanceTable('archivedReservationsTable');
}

async function printTransactionSummary() {
  const container = document.querySelector('#view-history');
  if (!container) {
    throw new Error('Transaction history section not found.');
  }

  const clone = container.cloneNode(true);
  // Remove interactive controls from cloned node
  clone.querySelectorAll('button, input, select').forEach((el) => el.remove());

  const w = window.open('', '_blank');
  if (!w) throw new Error('Could not open print window (popup blocked).');

  const style = `
    body{font-family:Inter, Arial, sans-serif;padding:18px;color:#0f172a}
    h1{font-size:20px;margin-bottom:12px}
    .panel-card{border:0;padding:0}
    table{width:100%;border-collapse:collapse;margin-top:8px}
    th,td{border:1px solid #e6e9ef;padding:8px;text-align:left}
    th{background:#f8fafc}
  `;

  w.document.write(`<!doctype html><html><head><title>Transaction Summary</title><meta charset="utf-8"><style>${style}</style></head><body>`);
  w.document.write('<h1>Transaction Summary</h1>');
  w.document.write(clone.innerHTML);
  w.document.write('</body></html>');
  w.document.close();
  w.focus();
  setTimeout(() => { w.print(); w.close(); }, 500);
}

async function archiveAllReservations() {
  if (!confirm('Archive all reservations? This will soft-delete all non-archived reservations.')) return;
  showLoadingOverlay('Archiving all reservations...');
  try {
    const data = await api('/api/hms.php?action=reservation.archive_all', { method: 'POST', body: JSON.stringify({}) });
    toast(data.message || `Archived ${data.data.archivedCount || 0} reservations.`);
    await Promise.all([loadReservations().catch(() => {}), loadArchivedReservations().catch(() => {})]);
  } catch (e) {
    toast('Error archiving reservations: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

async function loadAuditLogs() {
  const data = await api('/api/reports.php?action=audit.logs&limit=200');

  el('auditLogsBody').innerHTML = data.data.rows.map((r) => `
    <tr>
      <td>${r.created_at || '-'}</td>
      <td>${r.actor_name} (${r.actor_email})</td>
      <td>${r.action || '-'}</td>
      <td>${r.module || '-'}</td>
      <td>${(r.entity_type || '-')}${r.entity_id ? ` #${r.entity_id}` : ''}</td>
    </tr>
  `).join('') || '<tr><td colspan="5">No audit logs</td></tr>';

  enhanceTable('auditLogsTable');
}

async function loadCriteriaSummary() {
  const data = await api('/api/reports.php?action=criteria.summary');
  const rows = data.data.rows || [];
  const counts = data.data.counts || {};

  el('criteriaBody').innerHTML = rows.map((r) => `
    <tr>
      <td>${r.id}</td>
      <td>${r.title}</td>
      <td>${statusBadge(r.status)}</td>
      <td>${r.details}</td>
    </tr>
  `).join('') || '<tr><td colspan="4">No criteria data available.</td></tr>';

  enhanceTable('criteriaTable');

  const aligned = Number(counts.aligned || 0);
  const partial = Number(counts.partial || 0);
  const notAligned = Number(counts.not_aligned || 0);
  toast(`Criteria updated: ${aligned} aligned, ${partial} partial, ${notAligned} not aligned.`);
}

function closeModal(id) {
  const node = el(id);
  if (node) node.classList.remove('open');
}

function openModal(id) {
  const node = el(id);
  if (node) node.classList.add('open');
}

function setAdminVerifyDebug(message = '', isError = false) {
  const debugNode = el('adminVerifyDebug');
  if (!debugNode) {
    return;
  }
  const text = String(message || '').trim();
  if (text === '') {
    debugNode.textContent = '';
    debugNode.style.display = 'none';
    return;
  }
  debugNode.textContent = text;
  debugNode.style.display = 'block';
  debugNode.style.color = isError ? '#b91c1c' : '#0f766e';
}

// ==================== LOADING OVERLAY BUTTON WRAPPER ====================

/**
 * Wraps an async action with the loading overlay.
 * Shows the overlay before the action and hides it after.
 */
async function withLoading(message, action) {
  showLoadingOverlay(message);
  try {
    return await action();
  } catch (e) {
    toast(e.message || 'An error occurred.');
  } finally {
    hideLoadingOverlay();
  }
}

// ==================== END LOADING OVERLAY BUTTON WRAPPER ====================
function showLoadingOverlay(message = 'Saving...') {
  let overlay = el('globalLoader');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'globalLoader';
    overlay.style.position = 'fixed';
    overlay.style.top = '0';
    overlay.style.left = '0';
    overlay.style.right = '0';
    overlay.style.bottom = '0';
    overlay.style.background = 'rgba(0,0,0,0.45)';
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    overlay.style.zIndex = '9999';
    overlay.innerHTML = `
      <div style="background:#fff;padding:24px 28px;border-radius:12px;min-width:320px;max-width:min(92vw,420px);display:flex;flex-direction:column;gap:12px;box-shadow:0 8px 24px rgba(2,6,23,0.3)">
        <div style="display:flex;align-items:center;gap:12px;">
          <div class="spinner" style="width:24px;height:24px;border-radius:50%;border:4px solid #e5e7eb;border-top-color:#1e40af;animation:spin 1s linear infinite"></div>
          <div data-loader-message style="font-weight:600;color:#0f172a">${escapeHtml(message)}</div>
        </div>
        <div style="height:10px;background:#e5e7eb;border-radius:999px;overflow:hidden;">
          <div data-loader-progress-fill style="height:100%;width:0%;background:linear-gradient(90deg,#2563eb,#0ea5e9);transition:width 120ms linear"></div>
        </div>
        <div data-loader-progress-label style="text-align:right;font-size:12px;font-weight:700;color:#334155">0%</div>
      </div>
    `;
    document.body.appendChild(overlay);
    let style = document.getElementById('globalLoaderStyles');
    if (!style) {
      style = document.createElement('style');
      style.id = 'globalLoaderStyles';
      style.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
      document.head.appendChild(style);
    }
  } else {
    overlay.style.display = 'flex';
    const msg = overlay.querySelector('[data-loader-message]');
    if (msg) msg.textContent = message;
  }
  startLoadingOverlayProgress();
}

function hideLoadingOverlay() {
  if (loadingOverlayTimer) {
    clearInterval(loadingOverlayTimer);
    loadingOverlayTimer = null;
  }
  setLoadingOverlayProgress(100);
  const overlay = el('globalLoader');
  if (overlay) {
    setTimeout(() => {
      overlay.style.display = 'none';
    }, 120);
  }
}

function scheduleBackgroundLoad(task, delay = 0) {
  const run = () => {
    try {
      const result = task();
      if (result && typeof result.catch === 'function') {
        result.catch((e) => {
          try { console.warn('Background load failed:', e); } catch {}
        });
      }
    } catch (e) {
      try { console.warn('Background load failed:', e); } catch {}
    }
  };

  if ('requestIdleCallback' in window && delay === 0) {
    window.requestIdleCallback(run, { timeout: 1500 });
    return;
  }

  setTimeout(run, delay);
}

function loadAdminShellData() {
  scheduleBackgroundLoad(() => loadDashboard({ background: true }), 0);
  scheduleBackgroundLoad(() => loadReservations(), 80);
  scheduleBackgroundLoad(() => loadAuditLogs(), 160);
  scheduleBackgroundLoad(() => loadHomepageAdmin(), 260);
  scheduleBackgroundLoad(() => loadFeedbackAdmin(), 360);
  scheduleBackgroundLoad(() => loadUsers(), 460);
  scheduleBackgroundLoad(() => loadAdminServices(), 520);
  scheduleBackgroundLoad(() => loadAdminServiceRequests(), 600);
}

// Also refresh front desk service requests where applicable (harmless if element missing)
scheduleBackgroundLoad(() => loadFrontdeskServiceRequests(), 700);

async function verifyAdminAccess() {
  const password = String(el('adminVerifyPassword').value || '');
  if (!password) {
    setAdminVerifyDebug('Enter admin verification password.', true);
    toast('Enter admin verification password.');
    return;
  }

  try {
    await withLoading('Verifying admin access...', async () => {
      setAdminVerifyDebug('Verifying admin access...', false);
      await api('/api/auth.php?action=admin.double_verify', {
        method: 'POST',
        body: JSON.stringify({ password }),
      });

      state.adminVerified = true;
      el('adminVerifyPassword').value = '';
      setAdminVerifyDebug('Verification passed.', false);
      closeModal('loginModal');
      toast('Admin access verified.');
      loadAdminShellData();
      return;

      // Load dashboard data — each loader handles its own errors gracefully.
      Promise.allSettled([
        loadDashboard().catch((e) => { try { console.warn('loadDashboard failed:', e); } catch {} }),
        loadReservations().catch((e) => { try { console.warn('loadReservations failed:', e); } catch {} }),
        loadAuditLogs().catch((e) => { try { console.warn('loadAuditLogs failed:', e); } catch {} }),
        loadHomepageAdmin().catch((e) => { try { console.warn('loadHomepageAdmin failed:', e); } catch {} }),
        loadFeedbackAdmin().catch((e) => { try { console.warn('loadFeedbackAdmin failed:', e); } catch {} }),
        loadUsers().catch((e) => { try { console.warn('loadUsers failed:', e); } catch {} }),
      ]);
    });
  } catch (e) {
    const code = e && typeof e.statusCode === 'number' ? e.statusCode : 0;
    const action = e && e.action ? String(e.action) : 'unknown';
    const msg = e && e.message ? String(e.message) : 'Verification failed.';
    setAdminVerifyDebug(`Verify failed [${code || 'n/a'} | ${action}]: ${msg}`, true);
    toast(msg);
  }
}

async function checkSession() {
  try {
    const data = await api('/api/auth.php?action=me');
    state.user = data.data.user;
    const role = String(state.user.role).toLowerCase();
    if (role === 'guest') {
      window.location.href = 'guest.php';
      return;
    }
    if (role === 'staff') {
      window.location.href = 'cashier.php';
      return;
    }
    if (role === 'kitchen') {
      window.location.href = 'kitchen.php';
      return;
    }

    function roleLabel(r) {
      const k = String(r || '').toLowerCase();
      if (k === 'admin') return 'Admin';
      if (['front_desk', 'staff', 'cashier'].includes(k)) return 'Front Desk Officer';
      if (['kitchen', 'kitchen_staff'].includes(k)) return 'Kitchen';
      if (k === 'guest') return 'Guest';
      return k.charAt(0).toUpperCase() + k.slice(1);
    }

    el('sessionUser').textContent = `${state.user.name} (${roleLabel(state.user.role)})`;
    state.adminVerified = false;
    openModal('loginModal');
    setAdminVerifyDebug('Enter admin verification password to continue.', false);
    toast('Enter admin verification password.');
  } catch {
    window.location.href = 'index.php';
  }
}

async function createReservation() {
  // If the frontdesk-style modal fields exist, use frontdesk.booking.create
  const guestNameEl = el('resModalGuestName');
  showLoadingOverlay('Creating reservation...');
  try {
    const readValue = (id, fallback = '') => {
      const node = el(id);
      return node ? String(node.value ?? fallback) : fallback;
    };
    const requiredValue = (id, label) => {
      const value = readValue(id, '').trim();
      if (!value) {
        throw new Error(`${label} is required.`);
      }
      return value;
    };

    if (guestNameEl) {
      const fullName = String(guestNameEl.value || '').trim();
      if (!fullName) {
        throw new Error('Guest full name is required.');
      }
      const parts = fullName.split(/\s+/);
      const first = parts.shift() || '';
      const last = parts.join(' ') || '';
      const checkIn = requiredValue('resModalCheckIn', 'Check-in');
      const checkOut = requiredValue('resModalCheckOut', 'Check-out');
      const roomId = Number(readValue('resModalRoomId', '0') || 0);
      if (!roomId) {
        throw new Error('Room ID is required.');
      }
      const payload = {
        checkIn,
        checkOut,
        roomId,
        guestFirstName: first,
        guestLastName: last,
        guestEmail: String(readValue('resModalEmail')).trim(),
        guestPhone: String(readValue('resModalPhone')).trim(),
        adultCount: Number(readValue('resModalPersons', '1') || 1),
        childCount: 0,
        specialRequests: String(readValue('resModalRequests')).trim(),
        serviceType: String(readValue('resModalService', 'none')).trim(),
      };

      const data = await api('/api/hms.php?action=frontdesk.booking.create', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      toast(`Reservation ${data.data.reservation.reservation_code || data.data.reservation.reservation_id} confirmed.`);
      closeModal('reservationModal');
      await loadReservations();
      return;
    }

    // Fallback to original reservation.create for older modal fields
    const payload = {
      guestId: Number(readValue('resGuestId', '0') || 0),
      roomId: Number(readValue('resRoomId', '0') || 0),
      checkIn: String(readValue('resCheckIn')).trim(),
      checkOut: String(readValue('resCheckOut')).trim(),
      adultCount: Number(readValue('resAdults', '1') || 1),
      childCount: Number(readValue('resChildren', '0') || 0),
      specialRequests: String(readValue('resRequests')).trim(),
    };

    const data = await api('/api/hms.php?action=reservation.create', {
      method: 'POST',
      body: JSON.stringify(payload),
    });

    toast(`Reservation ${data.data.reservation.reservation_code || data.data.reservation.reservation_id} confirmed.`);
    closeModal('reservationModal');
    await loadReservations();
  } catch (e) {
    toast('Error creating reservation: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

async function exportCsv(type) {
  try {
    const result = await api(`/api/reports.php?action=export.csv&type=${encodeURIComponent(type)}`);
    const url = URL.createObjectURL(result.csv);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${type}_report.csv`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    toast('Export started.');
  } catch (e) {
    toast('Error exporting CSV: ' + e.message);
  }
}

async function logout() {
  showLoadingOverlay('Signing out...');
  try {
    await api('/api/auth.php?action=logout', { method: 'POST' });
  } catch (e) {
    // Redirect even if the session is already gone.
  }
  window.location.href = 'index.php';
}

async function exitToHome() {
  closeModal('loginModal');
  window.location.href = 'index.php';
}

function wireUi() {
  document.querySelectorAll('.tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      switchTab(btn.dataset.tab);
      if (btn.dataset.tab === 'dashboard') {
        loadDashboard().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'sales') {
        loadSalesAnalytics();
      }
      if (btn.dataset.tab === 'homepage') {
        loadHomepageAdmin().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'feedback') {
        loadFeedbackAdmin().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'users') {
        loadUsers().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'restaurant') {
        loadMenuItems().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'rooms') {
        loadRooms().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'services') {
        loadAdminServices().catch((e) => toast(e.message));
        loadAdminServiceRequests().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'hotel') {
        loadReservations().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'reports') {
        loadSalesAnalytics().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'logs') {
        loadAuditLogs().catch((e) => toast(e.message));
      }
      if (btn.dataset.tab === 'cashier') {
        loadCashierFeed().catch((e) => toast(e.message));
      }
    });
  });

  el('btnAdminVerify').addEventListener('click', () => verifyAdminAccess());
  el('adminVerifyPassword').addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter') {
      ev.preventDefault();
      verifyAdminAccess();
    }
  });
  el('btnLogout').addEventListener('click', () => logout().catch((e) => toast(e.message)));
  const btnViewArchives = el('btnViewArchives');
  if (btnViewArchives) {
    btnViewArchives.addEventListener('click', () => {
      switchTab('archives');
      loadArchivedReservations().catch((e) => toast(e.message));
    });
  }
  const btnArchiveAll = el('btnArchiveAll');
  if (btnArchiveAll) {
    btnArchiveAll.addEventListener('click', () => archiveAllReservations().catch((e) => toast(e.message)));
  }
  const archiveSearch = el('archiveSearch');
  if (archiveSearch) archiveSearch.addEventListener('input', () => loadArchivedReservations().catch((e) => toast(e.message)));
  const btnAddService = el('btnAddService');
  if (btnAddService) btnAddService.addEventListener('click', () => {
    el('serviceId').value = '';
    el('serviceName').value = '';
    el('serviceDescription').value = '';
    el('servicePrice').value = '0.00';
    el('serviceImage').value = '';
    el('serviceActive').checked = true;
    el('serviceModalTitle').textContent = 'Add Service';
    openModal('serviceModal');
  });
  const btnSaveService = el('btnSaveService');
  if (btnSaveService) btnSaveService.addEventListener('click', () => saveService().catch((e) => toast(e.message)));
  const btnPrintHistory = el('btnPrintHistory');
  if (btnPrintHistory) {
    btnPrintHistory.addEventListener('click', () => {
      const printer = window.printHistorySummary || printTransactionSummary;
      Promise.resolve(printer()).catch((e) => toast(e.message));
    });
  }
  const btnUploadServiceImage = el('btnUploadServiceImage');
  if (btnUploadServiceImage) btnUploadServiceImage.addEventListener('click', async (ev) => {
    ev.preventDefault();
    const fileInput = el('serviceImageFile');
    const file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) { toast('Select an image file first.'); return; }
    const id = Number(el('serviceId').value || 0) || 0;
    const form = new FormData();
    form.append('type', 'service');
    form.append('id', String(id));
    form.append('image', file);
    try {
      withLoading('Uploading image...', async () => {
        const res = await fetch('/api/upload-image.php', { method: 'POST', body: form });
        const json = await readJsonResponse(res, 'Upload failed');
        el('serviceImage').value = json.image_url || '';
        const preview = el('serviceImagePreview');
        const thumb = json.thumb_url || '';
        if (preview) preview.innerHTML = `<img src="${escapeHtml(normalizeAssetUrl(thumb || json.image_url || ''))}" style="height:40px;object-fit:cover;border-radius:6px;">`;
        toast('Image uploaded.');
      });
    } catch (e) {
      toast('Upload failed: ' + e.message);
    }
  });
  // Menu item image upload
  const btnUploadMenuImage = el('btnUploadMenuImage');
  if (btnUploadMenuImage) btnUploadMenuImage.addEventListener('click', async (ev) => {
    ev.preventDefault();
    const fileInput = el('menuItemImageFile');
    const file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) { toast('Select an image file first.'); return; }
    const id = Number(el('menuItemId').value || 0) || 0;
    const form = new FormData();
    form.append('type', 'menu');
    form.append('id', String(id));
    form.append('image', file);
    try {
      withLoading('Uploading image...', async () => {
        const res = await fetch('/api/upload-image.php', { method: 'POST', body: form });
        const json = await readJsonResponse(res, 'Upload failed');
        el('menuItemImageUrl').value = json.image_url || '';
        const preview = el('menuItemImagePreview');
        const thumb = json.thumb_url || '';
        if (preview) preview.innerHTML = `<img src="${escapeHtml(normalizeAssetUrl(thumb || json.image_url || ''))}" style="height:40px;object-fit:cover;border-radius:6px;">`;
        toast('Image uploaded.');
      });
    } catch (e) {
      toast('Upload failed: ' + e.message);
    }
  });
  const menuFileInput = el('menuItemImageFile');
  if (menuFileInput) menuFileInput.addEventListener('change', (ev) => {
    const f = ev.target.files && ev.target.files[0];
    const preview = el('menuItemImagePreview');
    if (!preview) return;
    if (!f) { preview.innerHTML = ''; return; }
    const url = URL.createObjectURL(f);
    preview.innerHTML = `<img src="${url}" style="height:40px;object-fit:cover;border-radius:6px;">`;
    setTimeout(() => { try { URL.revokeObjectURL(url); } catch {} }, 5000);
  });
  const svcFileInput = el('serviceImageFile');
  if (svcFileInput) svcFileInput.addEventListener('change', (ev) => {
    const f = ev.target.files && ev.target.files[0];
    const preview = el('serviceImagePreview');
    if (!preview) return;
    if (!f) { preview.innerHTML = ''; return; }
    const url = URL.createObjectURL(f);
    preview.innerHTML = `<img src="${url}" style="height:40px;object-fit:cover;border-radius:6px;">`;
    setTimeout(() => { try { URL.revokeObjectURL(url); } catch {} }, 5000);
  });
  const btnOpenServiceCropper = el('btnOpenServiceCropper');
  if (btnOpenServiceCropper) btnOpenServiceCropper.addEventListener('click', async (ev) => {
    ev.preventDefault();
    const fileInput = el('serviceImageFile');
    const file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) { toast('Select an image file first.'); return; }
    // open modal and load image into canvas
    const modal = el('serviceCropperModal');
    const canvas = el('serviceCropCanvas');
    if (!modal || !canvas) { toast('Cropper unavailable.'); return; }
    openModal('serviceCropperModal');
    canvas.width = 800;
    canvas.height = 450;
    const ctx = canvas.getContext('2d');
    const img = new Image();
    img.onload = () => {
      // scale to fit canvas while keeping aspect
      const maxW = 1200; const maxH = 720;
      let w = img.width, h = img.height;
      let scale = Math.min(canvas.width / w, canvas.height / h, 1);
      const drawW = Math.round(w * scale); const drawH = Math.round(h * scale);
      canvas.dataset.imgW = String(w); canvas.dataset.imgH = String(h); canvas.dataset.scale = String(scale);
      ctx.clearRect(0,0,canvas.width,canvas.height);
      // center image
      const ox = Math.round((canvas.width - drawW) / 2);
      const oy = Math.round((canvas.height - drawH) / 2);
      canvas.dataset.ox = String(ox); canvas.dataset.oy = String(oy);
      ctx.drawImage(img, ox, oy, drawW, drawH);
      // initialize selection
      canvas.dataset.selX = ''; canvas.dataset.selY = ''; canvas.dataset.selW = ''; canvas.dataset.selH = '';
    };
    img.src = URL.createObjectURL(file);
    // simple drag-select implementation
    let dragging = false; let startX=0, startY=0;
    function drawOverlay() {
      const iw = parseFloat(canvas.dataset.imgW || 0); const ih = parseFloat(canvas.dataset.imgH || 0); const sc = parseFloat(canvas.dataset.scale || 1);
      const ox = parseFloat(canvas.dataset.ox || 0); const oy = parseFloat(canvas.dataset.oy || 0);
      // redraw image
      ctx.clearRect(0,0,canvas.width,canvas.height);
      ctx.drawImage(img, ox, oy, Math.round(iw*sc), Math.round(ih*sc));
      const sx = parseFloat(canvas.dataset.selX || 0); const sy = parseFloat(canvas.dataset.selY || 0);
      const sw = parseFloat(canvas.dataset.selW || 0); const sh = parseFloat(canvas.dataset.selH || 0);
      if (sw && sh) {
        ctx.fillStyle = 'rgba(0,0,0,0.35)';
        ctx.fillRect(ox, oy, Math.round(iw*sc), Math.round(ih*sc));
        ctx.clearRect(sx, sy, sw, sh);
        ctx.strokeStyle = '#00b4d8'; ctx.lineWidth = 2; ctx.strokeRect(sx+0.5, sy+0.5, sw-1, sh-1);
      }
    }
    function toCanvasCoords(clientX, clientY) {
      const rect = canvas.getBoundingClientRect();
      return { x: clientX - rect.left, y: clientY - rect.top };
    }
    canvas.onmousedown = (ev2) => {
      dragging = true; const p = toCanvasCoords(ev2.clientX, ev2.clientY); startX = p.x; startY = p.y; canvas.dataset.selX = startX; canvas.dataset.selY = startY; canvas.dataset.selW = 0; canvas.dataset.selH = 0; drawOverlay();
    };
    canvas.onmousemove = (ev2) => {
      if (!dragging) return; const p = toCanvasCoords(ev2.clientX, ev2.clientY); const sx = Math.min(startX, p.x); const sy = Math.min(startY, p.y); const sw = Math.abs(p.x - startX); const sh = Math.abs(p.y - startY); canvas.dataset.selX = sx; canvas.dataset.selY = sy; canvas.dataset.selW = sw; canvas.dataset.selH = sh; drawOverlay();
    };
    canvas.onmouseup = () => { dragging = false; };
    canvas.onmouseleave = () => { dragging = false; };
  });

  const btnCropCancel = el('btnCropCancel');
  if (btnCropCancel) btnCropCancel.addEventListener('click', () => { closeModal('serviceCropperModal'); });
  const btnCropConfirm = el('btnCropConfirm');
  if (btnCropConfirm) btnCropConfirm.addEventListener('click', async () => {
    const canvas = el('serviceCropCanvas'); if (!canvas) return; const ctx = canvas.getContext('2d');
    const selX = parseFloat(canvas.dataset.selX || 0); const selY = parseFloat(canvas.dataset.selY || 0); const selW = parseFloat(canvas.dataset.selW || 0); const selH = parseFloat(canvas.dataset.selH || 0);
    if (!selW || !selH) { toast('Draw a crop area first.'); return; }
    const imgW = parseFloat(canvas.dataset.imgW || 0); const imgH = parseFloat(canvas.dataset.imgH || 0); const scale = parseFloat(canvas.dataset.scale || 1); const ox = parseFloat(canvas.dataset.ox || 0); const oy = parseFloat(canvas.dataset.oy || 0);
    // Compute crop in original image coordinates
    const cropX = Math.max(0, Math.round((selX - ox) / scale));
    const cropY = Math.max(0, Math.round((selY - oy) / scale));
    const cropW = Math.max(1, Math.round(selW / scale));
    const cropH = Math.max(1, Math.round(selH / scale));
    // Create temp canvas to draw cropped region at desired thumbnail size (420x240)
    const tmp = document.createElement('canvas'); tmp.width = 420; tmp.height = 240; const tctx = tmp.getContext('2d');
    // Create image object from current file input
    const fileInput = el('serviceImageFile'); const f = fileInput && fileInput.files && fileInput.files[0]; if (!f) { toast('Source file missing.'); return; }
    const img = new Image(); img.onload = async () => {
      tctx.drawImage(img, cropX, cropY, cropW, cropH, 0, 0, 420, 240);
      tmp.toBlob(async (blob) => {
        if (!blob) { toast('Crop failed.'); return; }
        const id = Number(el('serviceId').value || 0) || 0;
        const form = new FormData(); form.append('type', 'service'); form.append('id', String(id)); form.append('image', blob, 'crop.jpg');
        try {
          withLoading('Uploading cropped image...', async () => {
            const res = await fetch('/api/upload-image.php', { method: 'POST', body: form });
            const json = await readJsonResponse(res, 'Upload failed');
            el('serviceImage').value = json.image_url || '';
            const preview = el('serviceImagePreview');
            if (preview) preview.innerHTML = `<img src="${escapeHtml(normalizeAssetUrl(json.thumb_url || json.image_url || ''))}" style="height:40px;object-fit:cover;border-radius:6px;">`;
            toast('Cropped image uploaded.');
            closeModal('serviceCropperModal');
          });
        } catch (e) { toast('Upload failed: ' + e.message); }
      }, 'image/jpeg', 0.9);
    };
    img.src = URL.createObjectURL(f);
  });
  const btnRefreshServiceRequests = el('btnRefreshServiceRequests');
  if (btnRefreshServiceRequests) btnRefreshServiceRequests.addEventListener('click', () => loadFrontdeskServiceRequests().catch((e) => toast(e.message)));
  const adminLogoutBtn = el('btnAdminLogout');
  if (adminLogoutBtn) {
    adminLogoutBtn.addEventListener('click', () => logout().catch((e) => toast(e.message)));
  }
  const adminExitBtn = el('btnAdminExit');
  if (adminExitBtn) {
    adminExitBtn.addEventListener('click', () => exitToHome().catch((e) => toast(e.message)));
  }

  const btnReservationModalEl = el('btnReservationModal');
  if (btnReservationModalEl) btnReservationModalEl.addEventListener('click', () => openModal('reservationModal'));
  const btnCloseReservationModalEl = el('btnCloseReservationModal');
  if (btnCloseReservationModalEl) btnCloseReservationModalEl.addEventListener('click', () => closeModal('reservationModal'));
  window.addEventListener('message', (ev) => {
    if (ev.origin !== window.location.origin) return;
    const payload = ev.data || {};
    if (payload && payload.type === 'innsync:reservation-created') {
      closeModal('reservationModal');
      loadReservations().catch(() => {});
      toast(`Reservation ${payload.reservationCode || payload.reservationId || ''} created.`.trim());
    }
  });
  el('btnRefreshLogs').addEventListener('click', () => withLoading('Loading audit logs...', () => loadAuditLogs()));
  const refreshHomepageBtn = el('btnRefreshHomepage');
  if (refreshHomepageBtn) {
    refreshHomepageBtn.addEventListener('click', () => withLoading('Loading homepage...', () => loadHomepageAdmin()));
  }
  const heroEditBtn = el('btnEditHomepageHero');
  if (heroEditBtn) heroEditBtn.addEventListener('click', () => withLoading('Loading hero editor...', async () => { await loadHomepageAdmin(); openModal('homepageHeroModal'); }));
  const servicesEditBtn = el('btnEditHomepageServices');
  if (servicesEditBtn) servicesEditBtn.addEventListener('click', () => withLoading('Loading services editor...', async () => { await loadHomepageAdmin(); openModal('homepageServicesModal'); }));
  const menuEditBtn = el('btnEditHomepageMenu');
  if (menuEditBtn) menuEditBtn.addEventListener('click', () => withLoading('Loading menu editor...', async () => { await loadHomepageAdmin(); openModal('homepageMenuModal'); }));
  const roomsEditBtn = el('btnEditHomepageRooms');
  if (roomsEditBtn) roomsEditBtn.addEventListener('click', () => withLoading('Loading rooms editor...', async () => { await loadHomepageAdmin(); openModal('homepageRoomsModal'); }));

  const saveHomepageHeroBtn = el('btnSaveHomepageHero');
  if (saveHomepageHeroBtn) {
    saveHomepageHeroBtn.addEventListener('click', () => withLoading('Saving hero...', () => saveHomepageAdmin('Hero & Announcement', 'homepageHeroModal')));
  }
  const saveHomepageServicesBtn = el('btnSaveHomepageServices');
  if (saveHomepageServicesBtn) {
    saveHomepageServicesBtn.addEventListener('click', () => withLoading('Saving services...', () => saveHomepageAdmin('Featured Services', 'homepageServicesModal')));
  }
  const saveHomepageMenuBtn = el('btnSaveHomepageMenu');
  if (saveHomepageMenuBtn) {
    saveHomepageMenuBtn.addEventListener('click', () => withLoading('Saving menu...', () => saveHomepageAdmin('Featured Menu', 'homepageMenuModal')));
  }
  const saveHomepageRoomsBtn = el('btnSaveHomepageRooms');
  if (saveHomepageRoomsBtn) {
    saveHomepageRoomsBtn.addEventListener('click', () => withLoading('Saving rooms...', () => saveHomepageAdmin('Featured Rooms', 'homepageRoomsModal')));
    
  }
  const refreshFeedbackBtn = el('btnRefreshFeedback');
  if (refreshFeedbackBtn) {
    refreshFeedbackBtn.addEventListener('click', () => withLoading('Loading feedback...', () => loadFeedbackAdmin()));
  }
  const refreshUsersBtn = el('btnRefreshUsers');
  if (refreshUsersBtn) {
    refreshUsersBtn.addEventListener('click', () => withLoading('Loading users...', () => loadUsers()));
  }
  const btnPrintReport = el('btnPrintReport');
  if (btnPrintReport) {
    btnPrintReport.addEventListener('click', () => {
      const container = el('reportsPrintArea');
      if (!container) { toast('Nothing to print.'); return; }
      const win = window.open('', '_blank');
      if (!win) { toast('Unable to open print window.'); return; }
      const headLinks = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).map((ln) => `<link rel="stylesheet" href="${ln.href}">`).join('\n');
      const doc = `<!doctype html><html><head><meta charset="utf-8"><title>Print Report</title>${headLinks}<style>body{padding:18px;font-family:Inter,system-ui,Segoe UI,Roboto,'Helvetica Neue',Arial}</style></head><body>${container.innerHTML}</body></html>`;
      win.document.open();
      win.document.write(doc);
      win.document.close();
      setTimeout(() => { try { win.focus(); win.print(); } catch (_e) { toast('Print dialog blocked.'); } }, 250);
    });
  }
  const btnExportPdf = el('btnExportPdf');
  if (btnExportPdf) {
    btnExportPdf.addEventListener('click', () => {
      // Reuse print flow; user can choose "Save as PDF" in the print dialog.
      const container = el('reportsPrintArea');
      if (!container) { toast('Nothing to export.'); return; }
      const win = window.open('', '_blank');
      if (!win) { toast('Unable to open export window.'); return; }
      const headLinks = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).map((ln) => `<link rel="stylesheet" href="${ln.href}">`).join('\n');
      const doc = `<!doctype html><html><head><meta charset="utf-8"><title>Export Report</title>${headLinks}<style>body{padding:18px;font-family:Inter,system-ui,Segoe UI,Roboto,'Helvetica Neue',Arial}</style></head><body>${container.innerHTML}</body></html>`;
      win.document.open();
      win.document.write(doc);
      win.document.close();
      setTimeout(() => { try { win.focus(); win.print(); } catch (_e) { toast('Export dialog blocked.'); } }, 250);
    });
  }
  const userSearch = el('userSearch');
  if (userSearch) {
    userSearch.addEventListener('input', () => loadUsers().catch((e) => toast(e.message)));
  }
  const userRoleFilter = el('userRoleFilter');
  if (userRoleFilter) {
    userRoleFilter.addEventListener('change', () => loadUsers().catch((e) => toast(e.message)));
  }
  const userStatusFilter = el('userStatusFilter');
  if (userStatusFilter) {
    userStatusFilter.addEventListener('change', () => loadUsers().catch((e) => toast(e.message)));
  }
  const refreshSalesBtn = el('btnRefreshSales');
  if (refreshSalesBtn) {
    refreshSalesBtn.addEventListener('click', () => {
      withLoading('Refreshing sales analytics...', () => loadDashboard());
    });
  }
  el('reservationSearch').addEventListener('input', () => loadReservations().catch((e) => toast(e.message)));
  el('reservationStatusFilter').addEventListener('change', () => loadReservations().catch((e) => toast(e.message)));

  document.querySelectorAll('[data-export]').forEach((btn) => {
    btn.addEventListener('click', () => withLoading('Exporting CSV...', () => exportCsv(btn.dataset.export)));
  });

  document.querySelectorAll('.modal').forEach((m) => {
    m.addEventListener('click', (ev) => {
      if (ev.target === m && m.id !== 'loginModal') {
        closeModal(m.id);
      }
    });
  });

  document.addEventListener('click', (ev) => {
    const raw = ev.target.getAttribute('data-archive-reservation');
    if (!raw) {
      return;
    }

    const reservationId = Number(raw);
    if (!Number.isFinite(reservationId) || reservationId <= 0) {
      toast('Invalid reservation ID.');
      return;
    }

    archiveReservation(reservationId).catch((e) => toast(e.message));
  });

  document.addEventListener('click', (ev) => {
    const target = ev.target.closest('[data-edit-menu-id], [data-delete-menu-id], [data-edit-room-id], [data-delete-room-id]');
    if (!target) {
      return;
    }

    const editMenuId = target.getAttribute('data-edit-menu-id');
    if (editMenuId) {
      showMenuItemModal(Number(editMenuId)).catch((e) => toast(e.message));
      return;
    }

    const deleteMenuId = target.getAttribute('data-delete-menu-id');
    if (deleteMenuId) {
      confirmDelete('menu', Number(deleteMenuId));
      return;
    }

    const editRoomId = target.getAttribute('data-edit-room-id');
    if (editRoomId) {
      showRoomModal(Number(editRoomId)).catch((e) => toast(e.message));
      return;
    }

    const deleteRoomId = target.getAttribute('data-delete-room-id');
    if (deleteRoomId) {
      confirmDelete('room', Number(deleteRoomId));
    }
  });

  // Menu Management Events
  const btnAddMenuItem = el('btnAddMenuItem');
  if (btnAddMenuItem) {
    btnAddMenuItem.addEventListener('click', () => showMenuItemModal(null));
  }

  const btnSaveMenuItem = el('btnSaveMenuItem');
  if (btnSaveMenuItem) {
     btnSaveMenuItem.addEventListener('click', () => saveMenuItem().catch((e) => toast(e.message)));
  }

  const btnDeleteMenuItem = el('btnDeleteMenuItem');
  if (btnDeleteMenuItem) {
    btnDeleteMenuItem.addEventListener('click', deleteMenuItem);
  }

  // Services and Requests click handlers (edit/toggle service, request actions)
  document.addEventListener('click', (ev) => {
    const editSvc = ev.target.getAttribute && ev.target.getAttribute('data-edit-service');
    if (editSvc) {
      (async () => {
        try {
          const data = await api('/api/hms.php?action=services.list');
          const svc = (data.data.rows || []).find((s) => Number(s.serviceId) === Number(editSvc));
          if (!svc) { toast('Service not found.'); return; }
          openServiceModalForEdit(svc);
        } catch (e) { toast(e.message); }
      })();
      return;
    }

    const toggleSvc = ev.target.getAttribute && ev.target.getAttribute('data-toggle-service');
    if (toggleSvc) {
      toggleServiceActive(Number(toggleSvc));
      return;
    }

    const reqAction = ev.target.getAttribute && ev.target.getAttribute('data-req-action');
    if (reqAction) {
      const id = Number(ev.target.getAttribute('data-req-id') || 0);
      if (!id) { toast('Invalid request id'); return; }
      updateServiceRequestStatus(id, reqAction).catch((e) => toast(e.message));
      return;
    }
  });

  // Real-time validation for menu item form fields
  const menuItemFields = ['menuItemName', 'menuItemPrice', 'menuItemCategory'];
  menuItemFields.forEach((fieldId) => {
    const field = el(fieldId);
    if (field) {
      field.addEventListener('blur', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
      field.addEventListener('input', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
    }
  });

  const menuSearch = el('menuSearch');
  if (menuSearch) {
    menuSearch.addEventListener('input', loadMenuItems);
  }

  const menuCategoryFilter = el('menuCategoryFilter');
  if (menuCategoryFilter) {
    menuCategoryFilter.addEventListener('change', loadMenuItems);
  }

  // Room Management Events
  const btnAddRoom = el('btnAddRoom');
  if (btnAddRoom) {
    btnAddRoom.addEventListener('click', () => showRoomModal(null));
  }

  const btnSaveRoom = el('btnSaveRoom');
  if (btnSaveRoom) {
    btnSaveRoom.addEventListener('click', saveRoom);
  }

  const btnDeleteRoom = el('btnDeleteRoom');
  if (btnDeleteRoom) {
    btnDeleteRoom.addEventListener('click', deleteRoom);
  }

  // Real-time validation for room form fields
  const roomFields = ['roomNumber', 'roomType', 'roomCategoryId', 'roomCapacity', 'roomPrice'];
  roomFields.forEach((fieldId) => {
    const field = el(fieldId);
    if (field) {
      field.addEventListener('blur', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
      field.addEventListener('input', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
    }
  });

  // Real-time validation for reservation form fields
  const reservationFields = ['resGuestId', 'resRoomId', 'resCheckIn', 'resCheckOut', 'resAdults'];
  reservationFields.forEach((fieldId) => {
    const field = el(fieldId);
    if (field) {
      field.addEventListener('blur', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
      field.addEventListener('input', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
      field.addEventListener('change', () => {
        const rules = ValidationRules[fieldId];
        if (rules) validateField(fieldId, rules);
      });
    }
  });

  const roomSearch = el('roomSearch');
  if (roomSearch) {
    roomSearch.addEventListener('input', loadRooms);
  }

  const roomTypeFilter = el('roomTypeFilter');
  if (roomTypeFilter) {
    roomTypeFilter.addEventListener('change', loadRooms);
  }

  const roomCategoryFilter = el('roomCategoryFilter');
  if (roomCategoryFilter) {
    roomCategoryFilter.addEventListener('change', loadRooms);
  }

  const roomStatusFilter = el('roomStatusFilter');
  if (roomStatusFilter) {
    roomStatusFilter.addEventListener('change', loadRooms);
  }
}

async function loadMenuItems(options = {}) {
  const body = el('menuBody');
  if (!body) return [];

  const q = el('menuSearch')?.value || '';
  const selectedCategory = el('menuCategoryFilter')?.value || '';
  const selectedCategoryIds = selectedCategory
    .split(',')
    .map((value) => value.trim())
    .filter((value) => value !== '');
  const categoryIds = expandMenuCategoryIds(selectedCategoryIds);
  let url = '/api/rms.php?action=menu.list';
  if (q) url += '&q=' + encodeURIComponent(q);
  if (categoryIds.length === 1) {
    url += '&categoryId=' + encodeURIComponent(categoryIds[0]);
  } else if (categoryIds.length > 1) {
    url += '&categoryIds=' + encodeURIComponent(categoryIds.join(','));
  }

  const refresh = options.refresh === true || state.menuItems.length === 0;
  if (!refresh) {
    let rows = state.menuItems.slice();
    if (q) {
      const needle = q.toLowerCase();
      rows = rows.filter((row) =>
        String(row.name || '').toLowerCase().includes(needle) ||
        String(row.category || '').toLowerCase().includes(needle)
      );
    }
    if (categoryIds.length > 0) {
      rows = rows.filter((row) => categoryIds.includes(String(row.category_id || '')));
    }
    console.debug('loadMenuItems: rendering from cache count=', rows.length, 'category=', selectedCategory);
    renderMenuRows(rows);
    return rows;
  }

  try {
    const data = await api(url);
    console.debug('loadMenuItems: fetched', url, data);
    state.menuItems = data.data.rows || [];
    let rows = state.menuItems.slice();

    // Keep a defensive client-side filter in case an upstream controller
    // returns more rows than requested.
    if (categoryIds.length > 0) {
      rows = rows.filter((row) => categoryIds.includes(String(row.category_id || '')));
    }

    console.debug('loadMenuItems: rendering rows count=', rows.length, 'category=', selectedCategory);
    renderMenuRows(rows);
    return rows;
  } catch (e) {
    toast(e.message);
    return [];
  }
}

async function loadRooms(options = {}) {
  const body = el('roomBody');
  if (!body) return;

  const q = el('roomSearch')?.value || '';
  const categoryId = el('roomCategoryFilter')?.value || '';
  const type = el('roomTypeFilter')?.value || '';
  const status = el('roomStatusFilter')?.value || '';
  let url = '/api/hms.php?action=rooms.list';
  if (q) url += '&q=' + encodeURIComponent(q);
  if (categoryId) url += '&categoryId=' + encodeURIComponent(categoryId);
  if (type) url += '&type=' + encodeURIComponent(type);
  if (status) url += '&status=' + encodeURIComponent(status);

  const refresh = options.refresh === true || state.rooms.length === 0;
  if (!refresh) {
    let rows = state.rooms.slice();
    if (q) {
      const needle = q.toLowerCase();
      rows = rows.filter((row) =>
        String(row.room_number || '').toLowerCase().includes(needle) ||
        String(row.room_type || '').toLowerCase().includes(needle) ||
        String(row.category_name || '').toLowerCase().includes(needle)
      );
    }
    if (categoryId) rows = rows.filter((row) => String(row.category_id || '') === String(categoryId));
    if (type) rows = rows.filter((row) => String(row.room_type || '') === String(type));
    if (status) rows = rows.filter((row) => String(row.status || '') === String(status));
    renderRoomRows(rows);
    return;
  }

  try {
    const data = await api(url);
    state.rooms = data.data.rows || [];
    renderRoomRows(state.rooms);
  } catch (e) {
    toast(e.message);
  }
}

async function showMenuItemModal(itemId = null) {
  const modal = el('menuItemModal');
  if (!modal) return;

  const titleEl = el('menuModalTitle');
  const idInput = el('menuItemId');
  const nameInput = el('menuItemName');
  const descInput = el('menuItemDescription');
  const priceInput = el('menuItemPrice');
  const categoryInput = el('menuItemCategory');
  const imageInput = el('menuItemImageUrl');
  const availInput = el('menuItemAvailability');
  const deleteBtn = el('btnDeleteMenuItem');

  await loadMenuCategories();

  // Clear form
  if (nameInput) nameInput.value = '';
  if (descInput) descInput.value = '';
  if (priceInput) priceInput.value = '';
  if (categoryInput) categoryInput.value = '';
  if (imageInput) imageInput.value = '';
  if (availInput) availInput.value = 'available';
  if (idInput) idInput.value = '';
  if (deleteBtn) deleteBtn.style.display = 'none';

  // Clear form validation errors
  const menuItemFields = ['menuItemName', 'menuItemPrice', 'menuItemCategory'];
  clearFormErrors(menuItemFields);

  if (itemId) {
    titleEl.textContent = 'Edit Menu Item';
    if (deleteBtn) deleteBtn.style.display = 'block';
    idInput.value = itemId;
    
    // Find item in cached state (instant, no API call)
    const item = state.menuItems.find(m => m.menu_id === itemId);
    if (item) {
      if (nameInput) nameInput.value = item.name || '';
      if (descInput) descInput.value = item.description || '';
      if (priceInput) priceInput.value = item.price || '';
      if (categoryInput) categoryInput.value = item.category_id || '';
      if (imageInput) imageInput.value = item.image_url || '';
      const preview = el('menuItemImagePreview');
      if (preview) {
        const thumb = (item.image_url && item.image_url.startsWith('uploads/')) ? ('/' + item.image_url) : (item.image_url || '');
        if (thumb) preview.innerHTML = `<img src="${escapeHtml(normalizeAssetUrl(thumb))}" style="height:40px;object-fit:cover;border-radius:6px;">`;
        else preview.innerHTML = '';
      }
      if (availInput) availInput.value = item.availability || 'available';
    }
  } else {
    titleEl.textContent = 'Add Menu Item';
  }

  openModal('menuItemModal');
}

async function showRoomModal(roomId = null) {
  const modal = el('roomModal');
  if (!modal) return;

  const titleEl = el('roomModalTitle');
  const idInput = el('roomId');
  const numberInput = el('roomNumber');
  const categoryInput = el('roomCategoryId');
  const typeInput = el('roomType');
  const rateLabelInput = el('roomRateLabel');
  const stayTimeInput = el('roomStayTimeLabel');
  const capacityInput = el('roomCapacity');
  const priceInput = el('roomPrice');
  const addHourRateInput = el('roomAdditionalHourRate');
  const airConditionedInput = el('roomAirConditioned');
  const includesBreakfastInput = el('roomIncludesBreakfast');
  const inclusionsInput = el('roomInclusions');
  const descriptionInput = el('roomDescription');
  const imageInput = el('roomImageUrl');
  const statusInput = el('roomStatus');
  const deleteBtn = el('btnDeleteRoom');

  // Clear form
  if (numberInput) numberInput.value = '';
  if (categoryInput) categoryInput.value = '';
  if (typeInput) typeInput.value = '';
  if (rateLabelInput) rateLabelInput.value = '';
  if (stayTimeInput) stayTimeInput.value = '';
  if (capacityInput) capacityInput.value = '';
  if (priceInput) priceInput.value = '';
  if (addHourRateInput) addHourRateInput.value = '';
  if (airConditionedInput) airConditionedInput.checked = true;
  if (includesBreakfastInput) includesBreakfastInput.checked = false;
  if (inclusionsInput) inclusionsInput.value = '';
  if (descriptionInput) descriptionInput.value = '';
  if (imageInput) imageInput.value = '';
  if (statusInput) statusInput.value = 'available';
  if (idInput) idInput.value = '';
  if (deleteBtn) deleteBtn.style.display = 'none';

  // Clear form validation errors
  const roomFields = ['roomNumber', 'roomType', 'roomCategoryId', 'roomCapacity', 'roomPrice'];
  clearFormErrors(roomFields);

  if (roomId) {
    titleEl.textContent = 'Edit Room';
    if (deleteBtn) deleteBtn.style.display = 'block';
    idInput.value = roomId;
    
    // Find room in cached state (instant, no API call)
    const room = state.rooms.find(r => r.room_id === roomId);
    if (room) {
      if (numberInput) numberInput.value = room.room_number || '';
      if (categoryInput) categoryInput.value = room.category_id || '';
      if (typeInput) typeInput.value = room.room_type || '';
      if (rateLabelInput) rateLabelInput.value = room.rate_label || '';
      if (stayTimeInput) stayTimeInput.value = room.stay_time_label || '';
      if (capacityInput) capacityInput.value = room.capacity || '';
      if (priceInput) priceInput.value = room.price || '';
      if (addHourRateInput) addHourRateInput.value = room.additional_hour_rate || '';
      if (airConditionedInput) airConditionedInput.checked = Number(room.is_air_conditioned) !== 0;
      if (includesBreakfastInput) includesBreakfastInput.checked = Number(room.includes_breakfast) === 1;
      if (inclusionsInput) inclusionsInput.value = room.inclusions || '';
      if (descriptionInput) descriptionInput.value = room.room_description || '';
      if (imageInput) imageInput.value = room.image_url || '';
      if (statusInput) statusInput.value = room.status || 'available';
    }
  } else {
    titleEl.textContent = 'Add Room';
  }

  openModal('roomModal');
}

async function saveMenuItem() {
  const idInput = el('menuItemId');
  const nameInput = el('menuItemName');
  const descInput = el('menuItemDescription');
  const priceInput = el('menuItemPrice');
  const categoryInput = el('menuItemCategory');
  const imageInput = el('menuItemImageUrl');
  const availInput = el('menuItemAvailability');

  const itemId = idInput?.value ? Number(idInput.value) : null;
  const name = nameInput?.value.trim() || '';
  const description = descInput?.value.trim() || '';
  const price = Number(priceInput?.value || 0);
  let categoryId = Number(categoryInput?.value || 0) || null;
  const imageUrl = imageInput?.value.trim() || '';
  const availability = availInput?.value || 'available';
  const saveBtn = el('btnSaveMenuItem');

  // Validate form fields
  const fieldsToValidate = ['menuItemName', 'menuItemPrice'];
  if (!itemId) {
    fieldsToValidate.push('menuItemCategory'); // Category required for new items
  }

  if (!validateForm(fieldsToValidate)) {
    return; // Error messages already displayed
  }

  if (itemId && categoryId === null) {
    const existingItem = state.menuItems.find((row) => row.menu_id === itemId);
    categoryId = existingItem?.category_id ? Number(existingItem.category_id) : null;
  }

  const startedAt = Date.now();
  const originalSaveBtnText = saveBtn ? saveBtn.textContent : '';
  if (saveBtn) {
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';
    saveBtn.style.opacity = '0.85';
    saveBtn.style.cursor = 'wait';
  }

  try {
    const payload = { name, description, price, categoryId, imageUrl, availability };
    let url, method;

    if (itemId) {
      url = '/api/rms.php?action=menu.update';
      payload.menuId = itemId;
      method = 'POST';
    } else {
      url = '/api/rms.php?action=menu.create';
      method = 'POST';
    }

    showLoadingOverlay('Saving menu item...');
    const data = await api(url, { method, body: JSON.stringify(payload) });
    closeModal('menuItemModal');
    toast(data.message || 'Menu item saved successfully.');
    
    // Always refresh the table to show the updated item
    await loadMenuItems({ refresh: true });
  } catch (e) {
    toast('Error saving menu item: ' + e.message);
  } finally {
    const elapsed = Date.now() - startedAt;
    if (elapsed < 300) {
      await new Promise((resolve) => setTimeout(resolve, 300 - elapsed));
    }
    hideLoadingOverlay();
    if (saveBtn) {
      saveBtn.disabled = false;
      saveBtn.textContent = originalSaveBtnText || 'Save Item';
      saveBtn.style.opacity = '';
      saveBtn.style.cursor = '';
    }
  }
}

async function saveRoom() {
  const idInput = el('roomId');
  const numberInput = el('roomNumber');
  const categoryInput = el('roomCategoryId');
  const typeInput = el('roomType');
  const rateLabelInput = el('roomRateLabel');
  const stayTimeInput = el('roomStayTimeLabel');
  const capacityInput = el('roomCapacity');
  const priceInput = el('roomPrice');
  const addHourRateInput = el('roomAdditionalHourRate');
  const airConditionedInput = el('roomAirConditioned');
  const includesBreakfastInput = el('roomIncludesBreakfast');
  const inclusionsInput = el('roomInclusions');
  const descriptionInput = el('roomDescription');
  const imageInput = el('roomImageUrl');
  const statusInput = el('roomStatus');

  const roomId = idInput?.value ? Number(idInput.value) : null;
  const roomNumber = numberInput?.value.trim() || '';
  const categoryId = Number(categoryInput?.value || 0) || null;
  const roomType = typeInput?.value.trim() || '';
  const rateLabel = rateLabelInput?.value.trim() || '';
  const stayTimeLabel = stayTimeInput?.value.trim() || '';
  const capacity = Number(capacityInput?.value || 1);
  const price = Number(priceInput?.value || 0);
  const additionalHourRate = Number(addHourRateInput?.value || 0) || null;
  const isAirConditioned = airConditionedInput?.checked ? 1 : 0;
  const includesBreakfast = includesBreakfastInput?.checked ? 1 : 0;
  const inclusions = inclusionsInput?.value.trim() || '';
  const roomDescription = descriptionInput?.value.trim() || '';
  const imageUrl = imageInput?.value.trim() || '';
  const status = statusInput?.value || 'available';

  // Validate form fields
  const fieldsToValidate = ['roomNumber', 'roomType', 'roomCategoryId', 'roomCapacity', 'roomPrice'];
  if (!validateForm(fieldsToValidate)) {
    return; // Error messages already displayed
  }

  try {
    const payload = {
      roomNumber,
      categoryId,
      roomType,
      rateLabel,
      stayTimeLabel,
      capacity,
      price,
      additionalHourRate,
      isAirConditioned,
      includesBreakfast,
      inclusions,
      roomDescription,
      imageUrl,
      status,
    };
    let url, method;

    if (roomId) {
      url = '/api/hms.php?action=rooms.update';
      payload.roomId = roomId;
      method = 'POST';
    } else {
      url = '/api/hms.php?action=rooms.create';
      method = 'POST';
    }

    showLoadingOverlay('Saving room...');
    const data = await api(url, { method, body: JSON.stringify(payload) });
    toast(data.message || 'Room saved successfully.');
    closeModal('roomModal');
    if (roomId) {
      const idx = state.rooms.findIndex(r => r.room_id === roomId);
      if (idx >= 0) {
        state.rooms[idx] = { ...state.rooms[idx], roomNumber, category_id: categoryId, room_type: roomType, rate_label: rateLabel, stay_time_label: stayTimeLabel, capacity, price, additional_hour_rate: additionalHourRate, is_air_conditioned: isAirConditioned, includes_breakfast: includesBreakfast, inclusions, room_description: roomDescription, image_url: imageUrl, status };
      }
      loadRooms();
      return;
    }

    // For new rooms, refresh once to capture the generated ID.
    loadRooms({ refresh: true });
  } catch (e) {
    toast('Error saving room: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

async function deleteMenuItem() {
  const idInput = el('menuItemId');
  const itemId = idInput?.value ? Number(idInput.value) : null;

  if (!itemId) {
    toast('No menu item selected.');
    return;
  }

  if (!confirm('Are you sure you want to delete this menu item?')) {
    return;
  }

  showLoadingOverlay('Deleting menu item...');
  try {
    const data = await api(`/api/rms.php?action=menu.delete&id=${itemId}`, { method: 'POST' });
    toast(data.message || 'Menu item deleted.');
    closeModal('menuItemModal');
    state.menuItems = state.menuItems.filter((row) => row.menu_id !== itemId);
    loadMenuItems();
  } catch (e) {
    toast('Error deleting menu item: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

async function deleteRoom() {
  const idInput = el('roomId');
  const roomId = idInput?.value ? Number(idInput.value) : null;

  if (!roomId) {
    toast('No room selected.');
    return;
  }

  if (!confirm('Are you sure you want to delete this room?')) {
    return;
  }

  showLoadingOverlay('Deleting room...');
  try {
    const data = await api(`/api/hms.php?action=rooms.delete&id=${roomId}`, { method: 'POST' });
    toast(data.message || 'Room deleted.');
    closeModal('roomModal');
    state.rooms = state.rooms.filter((row) => row.room_id !== roomId);
    loadRooms();
  } catch (e) {
    toast('Error deleting room: ' + e.message);
  } finally {
    hideLoadingOverlay();
  }
}

function confirmDelete(type, id) {
  if (type === 'menu') {
    el('menuItemId').value = id;
    deleteMenuItem();
  } else if (type === 'room') {
    el('roomId').value = id;
    deleteRoom();
  }
}

async function loadMenuCategories() {
  const filter = el('menuCategoryFilter');
  const modalSelect = el('menuItemCategory');
  const chipsWrap = el('menuCategoryChips');
  if (!filter && !modalSelect && !chipsWrap) return;

  try {
    const data = await api('/api/rms.php?action=menu_categories.list');
    const rows = data.data.rows || [];
    state.menuCategoryTree = rows;
    state.menuCategoryDescendants = buildMenuCategoryDescendants(rows);
    // If API returns nested categories (parents with children), render grouped UI
    if (rows.length > 0 && Array.isArray(rows[0].children)) {
      if (modalSelect) {
        modalSelect.innerHTML = '<option value="">Select Category</option>' + rows.map((parent) => {
          const opts = (parent.children || []).map((c) => `<option value="${c.category_id}">${c.name}</option>`).join('');
          return `<optgroup label="${parent.name}">${opts}</optgroup>`;
        }).join('');
      }

      if (chipsWrap && filter) {
        const activeValue = String(filter.value || '');
        const groupHtml = rows.map((parent) => `
          <div class="category-group">
            ${(parent.children || []).length > 0
              ? `<button type="button" class="parent-chip ${activeValue.split(',').some((id) => (parent.children || []).map((c) => String(c.category_id)).includes(id)) ? 'active' : ''}" data-menu-category-parent="${parent.category_id}" data-menu-child-ids="${(parent.children || []).map((c) => c.category_id).join(',')}">${parent.name}</button>
                 <div class="category-group-chips">${(parent.children || []).map((c) => `<button type="button" class="filter-chip ${activeValue === String(c.category_id) ? 'active' : ''}" data-menu-category="${c.category_id}">${c.name}</button>`).join('')}</div>`
              : `<button type="button" class="filter-chip ${activeValue === String(parent.category_id) ? 'active' : ''}" data-menu-category="${parent.category_id}">${parent.name}</button>`
            }
          </div>
        `).join('');

        chipsWrap.innerHTML = `<button type="button" class="filter-chip ${activeValue === '' ? 'active' : ''}" data-menu-category="">All Categories</button>` + groupHtml;

        chipsWrap.querySelectorAll('[data-menu-category-parent]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const childIds = String(btn.getAttribute('data-menu-child-ids') || '')
              .split(',')
              .map((value) => value.trim())
              .filter((value) => value !== '');
            filter.value = childIds.join(',');
            chipsWrap.querySelectorAll('.filter-chip, .parent-chip').forEach((n) => n.classList.remove('active'));
            btn.classList.add('active');
            loadMenuItems();
          });
        });

        chipsWrap.querySelectorAll('[data-menu-category]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const selected = String(btn.getAttribute('data-menu-category') || '');
            filter.value = selected;
            chipsWrap.querySelectorAll('.filter-chip').forEach((n) => n.classList.remove('active'));
            btn.classList.add('active');
            loadMenuItems();
          });
        });
      }
      return;
    }

    // Legacy flat categories fallback
    const options = rows.map((row) => `<option value="${row.category_id}">${row.name}</option>`).join('');
    if (modalSelect) {
      modalSelect.innerHTML = '<option value="">Select Category</option>' + options;
    }

    if (chipsWrap && filter) {
      const activeValue = String(filter.value || '');
      chipsWrap.innerHTML = [
        `<button type="button" class="filter-chip ${activeValue === '' ? 'active' : ''}" data-menu-category="">All Categories</button>`,
        ...rows.map((row) => `<button type="button" class="filter-chip ${activeValue === String(row.category_id) ? 'active' : ''}" data-menu-category="${row.category_id}">${row.name}</button>`),
      ].join('');

      chipsWrap.querySelectorAll('[data-menu-category]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const selected = String(btn.getAttribute('data-menu-category') || '');
          filter.value = selected;
          chipsWrap.querySelectorAll('.filter-chip').forEach((n) => n.classList.remove('active'));
          btn.classList.add('active');
          loadMenuItems();
        });
      });
    }
  } catch (e) {
    toast('Failed to load menu categories.');
  }
}

async function loadRoomCategories() {
  const filter = el('roomCategoryFilter');
  const modalSelect = el('roomCategoryId');
  const chipsWrap = el('roomCategoryChips');
  if (!filter && !modalSelect && !chipsWrap) return;

  try {
    const data = await api('/api/hms.php?action=room_categories.list');
    const rows = data.data.rows || [];
    const options = rows.map((row) => {
      const categoryId = row.category_id ?? row.room_category_id;
      return `<option value="${categoryId}">${row.name}</option>`;
    }).join('');
    if (modalSelect) {
      modalSelect.innerHTML = '<option value="">Select Category</option>' + options;
    }

    if (chipsWrap && filter) {
      const activeValue = String(filter.value || '');
      chipsWrap.innerHTML = [
        `<button type="button" class="filter-chip ${activeValue === '' ? 'active' : ''}" data-room-category="">All Categories</button>`,
        ...rows.map((row) => {
          const categoryId = row.category_id ?? row.room_category_id;
          return `<button type="button" class="filter-chip ${activeValue === String(categoryId) ? 'active' : ''}" data-room-category="${categoryId}">${row.name}</button>`;
        }),
      ].join('');

      chipsWrap.querySelectorAll('[data-room-category]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const selected = String(btn.getAttribute('data-room-category') || '');
          filter.value = selected;
          chipsWrap.querySelectorAll('.filter-chip').forEach((n) => n.classList.remove('active'));
          btn.classList.add('active');
          loadRooms();
        });
      });
    }
  } catch (e) {
    toast('Failed to load room categories.');
  }
}

async function loadAdminCategories() {
  await Promise.allSettled([loadMenuCategories(), loadRoomCategories()]);
}

async function loadCashierFeed() {
  const statusEl = el('cashierLiveStatus');
  if (statusEl) {
    statusEl.textContent = 'Live: Loading';
    statusEl.className = 'status pending';
  }

  // Load restaurant panel for cashier metrics
  try {
    const panelData = await api('/api/hms.php?action=restaurant.panel&limit=120');
    const panel = panelData.data || {};
    const summary = panel.summary || {};
    const rows = Array.isArray(panel.rows) ? panel.rows : [];

    // Update metric cards
    if (el('cashierMetricOrders')) {
      el('cashierMetricOrders').textContent = String(summary.totalOrders || 0);
    }
    if (el('cashierMetricSales')) {
      el('cashierMetricSales').textContent = money(summary.totalSales || 0);
    }
    if (el('cashierMetricAvg')) {
      el('cashierMetricAvg').textContent = money(summary.averageTicket || 0);
    }
    if (el('cashierMetricPending')) {
      el('cashierMetricPending').textContent = String(summary.pendingOrders || 0);
    }

    // Render feed table
    if (el('cashierFeedBody')) {
      el('cashierFeedBody').innerHTML = rows.map((r) => `
        <tr>
          <td>${r.createdAt || '-'}</td>
          <td>${String(r.source || '-').toUpperCase()}</td>
          <td>${r.actorName || r.guestName || '-'} (${r.actorEmail || '-'})</td>
          <td>${r.reservationId || r.reservationLabel || '-'}</td>
          <td>${r.itemsCount || 0}</td>
          <td>${money(r.total || 0)}</td>
          <td>${r.notes || '-'}</td>
        </tr>
      `).join('') || '<tr><td colspan="7">No cashier activity yet.</td></tr>';
    }

    if (statusEl) {
      statusEl.textContent = 'Live: Connected';
      statusEl.className = 'status confirmed';
    }

    enhanceTable('cashierFeedTable');
  } catch (e) {
    if (statusEl) {
      statusEl.textContent = 'Live: Error';
      statusEl.className = 'status failed';
    }
    toast('Failed to load cashier feed: ' + e.message);
  }

  // Add event listener for refresh button
  const refreshBtn = el('btnRefreshCashier');
  if (refreshBtn) {
    refreshBtn.onclick = () => loadCashierFeed().catch((e) => toast(e.message));
  }
}

wireTableControls();
wireUi();
wireRippleEffect();
refreshMotionEffects(document);

// Load initial data for visible admin pages
Promise.allSettled([
  loadAdminCategories().then(() => {
    // After menu/room categories load, proactively fetch menu and room lists
    try { loadMenuItems({ refresh: true }).catch(() => {}); } catch {}
    try { loadRooms({ refresh: true }).catch(() => {}); } catch {}
  }),
  loadDashboard().catch(() => {}), // Dashboard metrics and reservation stats
  loadReservations().catch(() => {}), // Active + pending reservations
  loadAuditLogs().catch(() => {}), // Audit logs
]).catch(() => {});

checkSession().catch((e) => toast(e.message));
connectLiveFeed();

