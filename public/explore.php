<?php
require_once __DIR__ . '/../api/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Explore | InnSync - Imelda's Garden Hotel and Restaurant</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    * { box-sizing: border-box; }
    
    body {
      font-family: "Segoe UI Variable", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.5;
      background: #eceff3;
      margin: 0;
      padding: 0;
    }

    .explore-header {
      background: linear-gradient(135deg, #173f95 0%, #1d5ab8 50%, #2a6a83 100%);
      color: #fff;
      padding: 40px 20px;
      text-align: center;
    }

    .explore-header h1 {
      font-family: Georgia, serif;
      font-size: 3rem;
      margin: 0 0 10px;
      font-weight: 700;
      letter-spacing: 1px;
    }

    .explore-header p {
      font-size: 1.1rem;
      margin: 0;
      color: rgba(255, 255, 255, 0.9);
      max-width: 700px;
      margin: 10px auto 0;
    }

    .explore-container {
      max-width: 1500px;
      margin: 0 auto;
      padding: 40px 20px;
      background: transparent;
      backdrop-filter: none;
      border-radius: 0;
      box-shadow: none;
    }

    .section-title {
      font-family: Georgia, serif;
      font-size: 2.2rem;
      color: #1f3652;
      text-align: center;
      margin: 50px 0 30px;
      position: relative;
      padding-bottom: 15px;
    }

    .section-title::after {
      content: "";
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 3px;
      background: linear-gradient(90deg, #d4aa6a, #bf8a43);
      border-radius: 2px;
    }

    .filter-row {
      display: flex;
      justify-content: center;
      gap: 10px;
      margin: 20px 0 30px;
      flex-wrap: wrap;
    }

    .filter-btn {
      padding: 10px 20px;
      border: 2px solid #d3dceb;
      border-radius: 25px;
      background: #fff;
      color: #1f3652;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
      font-size: 0.95rem;
    }

    .filter-btn:hover,
    .filter-btn.active {
      background: linear-gradient(120deg, #d4aa6a, #bf8a43);
      color: #1b1207;
      border-color:#bf8a43;
    }

    .cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 28px;
      margin-bottom: 60px;
    }

    .item-card {
      background: #f3f5f7;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(26, 33, 45, 0.06);
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
      will-change: transform;
      animation: exploreCardFloat 1.9s ease-in-out infinite alternate;
    }

    .cards-grid .item-card:nth-child(odd) {
      animation-delay: -0.95s;
    }

    .cards-grid .item-card:nth-child(even) {
      animation-delay: 0s;
    }

    .item-card:hover {
      box-shadow: 0 16px 40px rgba(26, 33, 45, 0.16);
    }

    .item-image {
      width: 100%;
      height: 160px;
      object-fit: cover;
      display: block;
      background: #f0f0f0;
    }

    .item-body {
      padding: 14px 16px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .item-title {
      font-family: Georgia, serif;
      font-size: 1.05rem;
      color: #1f3652;
      margin: 0 0 4px;
      font-weight: 700;
    }

    .item-category {
      font-size: 0.85rem;
      color: #d4aa6a;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 700;
      margin-bottom: 12px;
    }

    .item-description {
      color: #5c6672;
      font-size: 0.85rem;
      line-height: 1.4;
      margin-bottom: 8px;
      flex: 1;
      display: none;
    }

    .item-specs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-bottom: 8px;
      padding-top: 6px;
      border-top: 1px solid #e4d6bf;
    }

    .item-spec {
      font-size: 0.75rem;
      color: #546070;
    }

    .item-spec strong {
      display: block;
      color: #1f3652;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .item-price {
      font-family: Georgia, serif;
      font-size: 1rem;
      color: #1f3652;
      font-weight: 700;
      margin-bottom: 8px;
    }

    .item-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      margin-bottom: 8px;
    }

    .item-tag {
      display: inline-flex;
      align-items: center;
      padding: 3px 8px;
      border-radius: 20px;
      font-size: 0.7rem;
      font-weight: 600;
      background: #eef4fb;
      color: #27425f;
      border: 1px solid #d7e3ef;
    }

    .item-tag.available {
      background: #edf8ef;
      color: #1f6d37;
      border-color: #cce8d2;
    }

    .item-tag.special {
      background: #fff5e8;
      color: #995b12;
      border-color: #f0ddbf;
    }

    .item-action {
      display: flex;
      gap: 8px;
      margin-top: auto;
    }

    .item-action-menu {
      display: none;
    }

    .item-btn {
      flex: 1;
      padding: 8px 12px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 0.85rem;
    }

    .item-btn-primary {
      background: linear-gradient(180deg, #1e8cf0, #1676da);
      color: #fff;
    }

    .item-btn-primary:hover {
      filter: brightness(1.05);
      transform: translateY(-2px);
    }

    .item-btn-secondary {
      background: #f6f8fb;
      color: #1f3652;
      border: 1px solid #d3dceb;
      display: none;
    }

    .item-btn-secondary:hover {
      background: #eaf0f8;
    }

    .menu-item .item-price {
      display: none;
    }

    .room-item .item-price {
      display: none;
    }

    .menu-item .item-action {
      display: none;
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #5d6774;
    }

    @keyframes exploreCardFloat {
      from {
        transform: translateY(-3px);
      }
      to {
        transform: translateY(-11px);
      }
    }

    .empty-state h3 {
      font-size: 1.5rem;
      margin: 0 0 10px;
      color: #1f3652;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: #4a87db;
      text-decoration: none;
      font-weight: 600;
      margin-bottom: 30px;
      transition: all 0.3s ease;
    }

    .back-link:hover {
      gap: 12px;
    }

    @media (max-width: 768px) {
      .explore-header h1 {
        font-size: 2rem;
      }

      .section-title {
        font-size: 1.6rem;
      }

      .cards-grid {
        grid-template-columns: 1fr;
        gap: 20px;
      }
    }
  </style>
</head>
<body>
  <header class="app-header">
    <div class="brand-block">
      <h1>InnSync</h1>
      <p>Imelda's Garden Hotel and Restaurant</p>
    </div>
    <div class="user-block">
      <a href="index.php" class="back-link">← Back to Home</a>
    </div>
  </header>

  <div class="explore-header">
    <h1>Discover Our Collection</h1>
    <p>Explore our finest rooms, accommodations, and culinary delights. Experience luxury and comfort tailored to your needs.</p>
  </div>

  <div class="explore-container">
    <!-- Rooms Section -->
    <section>
      <h2 class="section-title">Our Rooms & Accommodations</h2>
      <div class="filter-row">
        <button class="filter-btn active" data-filter="all-rooms">All Rooms</button>
        <button class="filter-btn" data-filter="deluxe">De Luxe</button>
        <button class="filter-btn" data-filter="executive">Executive Suite</button>
        <button class="filter-btn" data-filter="family">Family Room</button>
        <button class="filter-btn" data-filter="dorm">Dormitory</button>
      </div>
      <div class="cards-grid" id="roomsGrid"></div>
    </section>

    <!-- Menu Section -->
    <section>
      <h2 class="section-title">Our Menu & Culinary Offerings</h2>
      <div class="filter-row">
        <button class="filter-btn active" data-filter="all-menu">All Items</button>
        <button class="filter-btn" data-filter="breakfast">Breakfast</button>
        <button class="filter-btn" data-filter="main">Main Course</button>
        <button class="filter-btn" data-filter="drinks">Drinks & Beverages</button>
        <button class="filter-btn" data-filter="dessert">Desserts</button>
      </div>
      <div class="cards-grid" id="menuGrid"></div>
    </section>
  </div>

  <script>
    const el = (id) => document.getElementById(id);
    let exploreRooms = [];
    let exploreMenu = [];

    async function api(path, opts = {}) {
      const res = await fetch(path, {
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        ...opts,
      });
      const data = await res.json().catch(() => ({ success: false, message: 'Invalid JSON response.' }));
      if (!res.ok || data.success === false) {
        throw new Error(data.message || 'Request failed.');
      }
      return data;
    }

    function escapeHtml(value) {
      const div = document.createElement('div');
      div.textContent = value == null ? '' : String(value);
      return div.innerHTML;
    }

    function roomImageFor(row) {
      if (row.image_url) return row.image_url;
      const type = String(row.room_type || row.category_name || '').toLowerCase();
      if (type.includes('suite')) return '../img/executive%20suite.jpg';
      if (type.includes('family')) return '../img/family.jpg';
      if (type.includes('deluxe')) return '../img/de%20luxe.jpg';
      if (type.includes('dorm')) return '../img/dormitory.jpg';
      return '../img/single.jpg';
    }

    function menuImageFor(row) {
      if (row.image_url) return row.image_url;
      const category = String(row.category_name || row.name || '').toLowerCase();
      if (category.includes('drink') || category.includes('beverage')) return '../img/de%20luxe.jpg';
      if (category.includes('breakfast')) return '../img/family.jpg';
      return '../img/single.jpg';
    }

    function renderRoomsGrid(rooms) {
      const grid = el('roomsGrid');
      if (!grid) return;
      if (!rooms.length) {
        grid.innerHTML = '<div class="empty-state"><h3>No rooms available at the moment</h3></div>';
        return;
      }
      grid.innerHTML = rooms.map((row) => `
        <div class="item-card room-item">
          <img src="${escapeHtml(roomImageFor(row))}" alt="Room ${row.room_number}" class="item-image">
          <div class="item-body">
            <div class="item-category">${escapeHtml(row.category_name || row.room_type || 'Room')}</div>
            <h3 class="item-title">${escapeHtml(row.room_number || '')} ${escapeHtml(row.category_name || row.room_type || 'Room')}</h3>
            <p class="item-description">${escapeHtml(row.room_description || row.inclusions || 'Comfortable accommodation with modern amenities.')}</p>
            <div class="item-specs">
              <div class="item-spec"><strong>Capacity</strong> ${row.capacity || 1} pax</div>
              <div class="item-spec"><strong>Type</strong> ${Number(row.is_air_conditioned || 0) === 1 ? 'Air-conditioned' : 'Fan room'}</div>
            </div>
            <div class="item-tags">
              <span class="item-tag ${String(row.status || 'available').toLowerCase() === 'available' ? 'available' : ''}">${String(row.status || 'available').toUpperCase()}</span>
              ${Number(row.includes_breakfast || 0) === 1 ? '<span class="item-tag special">Breakfast Included</span>' : ''}
            </div>
            <div class="item-price">${Number(row.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}</div>
            <div class="item-action">
              <button class="item-btn item-btn-primary" onclick="window.location.href='index.php';">Book Now</button>
              <button class="item-btn item-btn-secondary">View Details</button>
            </div>
          </div>
        </div>
      `).join('');
    }

    function renderMenuGrid(items) {
      const grid = el('menuGrid');
      if (!grid) return;
      if (!items.length) {
        grid.innerHTML = '<div class="empty-state"><h3>No menu items available at the moment</h3></div>';
        return;
      }
      grid.innerHTML = items.map((row) => `
        <div class="item-card menu-item">
          <img src="${escapeHtml(menuImageFor(row))}" alt="${escapeHtml(row.name || 'Menu Item')}" class="item-image">
          <div class="item-body">
            <div class="item-category">${escapeHtml(row.category_name || 'Menu')}</div>
            <h3 class="item-title">${escapeHtml(row.name || row.menu_name || 'Menu Item')}</h3>
            <p class="item-description">${escapeHtml(row.description || 'Carefully prepared with the finest ingredients.')}</p>
            <div class="item-tags">
              <span class="item-tag ${String(row.availability || 'available').toLowerCase() === 'available' ? 'available' : ''}">${String(row.availability || 'available').toUpperCase()}</span>
              ${row.is_vegan ? '<span class="item-tag special">Vegan Option</span>' : ''}
            </div>
            <div class="item-price">${Number(row.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}</div>
            <div class="item-action">
              <button class="item-btn item-btn-primary" onclick="window.location.href='guest.php';">Order Now</button>
              <button class="item-btn item-btn-secondary">Learn More</button>
            </div>
          </div>
        </div>
      `).join('');
    }

    async function loadExploreData() {
      try {
        const [roomsRes, menuRes] = await Promise.all([
          fetch('/InnSync/api/public.php?action=rooms', { credentials: 'include' }).then(r => r.json()),
          fetch('/InnSync/api/public.php?action=menu', { credentials: 'include' }).then(r => r.json())
        ]);
        
        exploreRooms = roomsRes.data?.rows || [];
        exploreMenu = menuRes.data?.rows || [];

        renderRoomsGrid(exploreRooms);
        renderMenuGrid(exploreMenu);
      } catch (err) {
        console.error('Error loading explore data:', err);
        el('roomsGrid').innerHTML = '<div class="empty-state"><h3>Unable to load rooms</h3><p>' + escapeHtml(err.message) + '</p></div>';
        el('menuGrid').innerHTML = '<div class="empty-state"><h3>Unable to load menu items</h3><p>' + escapeHtml(err.message) + '</p></div>';
      }
    }

    function applyExploreFilter(targetSection, filterKey) {
      // normalize
      const key = String(filterKey || '').toLowerCase();
      // Rooms filters
      if (targetSection === 'rooms') {
        if (!key || key === 'all-rooms' || key === 'all') {
          renderRoomsGrid(exploreRooms);
          return;
        }
        const rows = (exploreRooms || []).filter((r) => {
          const cat = String(r.category_name || r.room_type || '').toLowerCase();
          return cat.includes(key) || String(r.room_number || '').toLowerCase().includes(key);
        });
        renderRoomsGrid(rows);
        return;
      }

      // Menu filters
      if (targetSection === 'menu') {
        if (!key || key === 'all-menu' || key === 'all') {
          renderMenuGrid(exploreMenu);
          return;
        }
        const rows = (exploreMenu || []).filter((m) => {
          const cat = String(m.category_name || m.category || m.name || '').toLowerCase();
          return cat.includes(key) || String(m.name || '').toLowerCase().includes(key);
        });
        renderMenuGrid(rows);
        return;
      }
    }

    // Wire filter buttons (delegated)
    document.addEventListener('click', (ev) => {
      const btn = ev.target.closest('.filter-btn');
      if (!btn) return;
      ev.preventDefault();
      // remove active from siblings
      const parent = btn.closest('.filter-row');
      if (parent) parent.querySelectorAll('.filter-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const filter = btn.getAttribute('data-filter') || '';
      // decide section: rooms or menu
      const section = (btn.closest('section') && btn.closest('section').querySelector('#roomsGrid')) ? 'rooms' : 'menu';
      applyExploreFilter(section, filter);
    });

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', loadExploreData);
  </script>
</body>
</html>
