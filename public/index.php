<?php
require_once __DIR__ . '/../api/bootstrap.php';
 $sessionUser = current_user();
if ($sessionUser !== null) {
$role = strtolower((string)($sessionUser['role'] ?? ''));
  if ($role === 'guest') {
    header('Location: guest.php');
    exit;
  }
  if ($role === 'staff' || $role === 'front_desk') {
    header('Location: cashier.php');
    exit;
  }
  if ($role === 'kitchen' || $role === 'kitchen_staff') {
    header('Location: kitchen.php');
    exit;
  }
  if ($role === 'admin') {
    header('Location: admin.php');
    exit;
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>InnSync | Imelda's Garden Hotel and Restaurant</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    body {
      font-family: "Segoe UI Variable", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.45;
    }

    .home-shell {
      max-width: 1440px;
      margin: 0 auto;
      padding: 30px 16px 30px;
    }

    body {
      background: #eceff3;
      background-attachment: fixed;
    }

    .home-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
      align-items: stretch;
    }

    .hero-card,
    .image-card,
    .feature-card {
      border-radius: 26px;
      overflow: hidden;
      box-shadow: 0 18px 40px rgba(10, 31, 68, 0.14);
    }

    .hero-card,
    .image-card,
    .feature-card,
    .service-card,
    .info-card {
      transition: transform 0.28s ease, box-shadow 0.28s ease;
      will-change: transform;
      animation: cardFloat 1.9s ease-in-out infinite alternate;
    }

    .services-grid .service-card:nth-child(odd),
    .info-grid .info-card:nth-child(odd) {
      animation-delay: -0.95s;
    }

    .services-grid .service-card:nth-child(even),
    .info-grid .info-card:nth-child(even) {
      animation-delay: 0s;
    }

    .hero-card:hover,
    .image-card:hover,
    .feature-card:hover,
    .service-card:hover,
    .info-card:hover {
      box-shadow: 0 22px 46px rgba(10, 31, 68, 0.18);
    }

    @keyframes cardFloat {
      from {
        transform: translateY(-3px);
      }
      to {
        transform: translateY(-11px);
      }
    }

    .hero-card {
      background: linear-gradient(160deg, #173f95, #214c6d 58%, #2a6a83);
      color: #fff;
      padding: 30px 32px;
      min-height: 560px;
      position: relative;
    }

    .hero-card::after {
      content: "";
      position: absolute;
      right: -60px;
      bottom: -60px;
      width: 260px;
      height: 260px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(255,255,255,0.12), rgba(255,255,255,0));
    }

    .eyebrow {
      margin: 0 0 10px;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-size: 0.85rem;
      color: #f3d9ab;
      font-weight: 700;
    }

    .hero-card h2 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      font-size: clamp(3rem, 6vw, 5.1rem);
      line-height: 0.94;
      text-transform: uppercase;
      letter-spacing: 1px;
      max-width: 8ch;
    }

    .hero-card p {
      max-width: 46ch;
      margin: 18px 0 0;
      font-size: 1.08rem;
      color: rgba(255, 255, 255, 0.92);
      line-height: 1.6;
    }

    .hero-actions {
      margin-top: 24px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .btn-hero {
      min-height: 46px;
      border-radius: 999px;
      padding: 0 18px;
      font-size: 0.95rem;
      font-weight: 700;
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.14);
    }

    .btn-outline-hero {
      background: transparent;
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.45);
    }

    .btn-google-hero {
      background: #ffffff;
      color: #1f3652;
      border: 1px solid #d3dceb;
    }

    .btn-google-hero:hover {
      background: #f5f8fc;
      color: #1f3652;
      border-color: #c3d0df;
    }

    .modal-card .btn-outline-hero {
      background: #f6f8fb;
      color: #1f3652;
      border: 1px solid #d3dceb;
    }

    .modal-card .btn-outline-hero:hover {
      background: #eaf0f8;
    }

    #btnCreateAccount {
      background: #1d4ed8;
      color: #ffffff;
      border: 1px solid #1d4ed8;
    }

    #btnCreateAccount:hover {
      background: #1e40af;
      border-color: #1e40af;
    }

    #btnCloseLogin {
      background: #b91c1c;
      color: #ffffff;
      border: 1px solid #b91c1c;
    }

    #btnCloseLogin:hover {
      background: #991b1b;
      border-color: #991b1b;
    }

    .btn-gold-hero {
      background: linear-gradient(120deg, #d4aa6a, #bf8a43);
      color: #1b1207;
    }

    .image-card {
      border: 4px solid rgba(212, 175, 127, 0.6);
      min-height: 560px;
      background: #fff;
    }

    .image-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .services-section {
      margin-top: 18px;
      background: transparent;
      border: 0;
      border-radius: 0;
      padding: 0;
      box-shadow: none;
    }

    .services-section h3,
    .info-section h3 {
      margin: 0 0 12px;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 1.55rem;
      color: #1f3652;
    }

    .services-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
    }

    .service-card {
      background: #f3f5f7;
      border: 1px solid #dde3ea;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 22px rgba(26, 33, 45, 0.06);
    }

    .service-card img {
      width: 100%;
      height: 178px;
      object-fit: cover;
      display: block;
    }

    .service-card .body {
      padding: 12px;
    }

    .service-card .meta-row {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-top: 10px;
    }

    .pill {
      display: inline-flex;
      align-items: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.02em;
      background: #eef4fb;
      color: #27425f;
      border: 1px solid #d7e3ef;
    }

    .pill.success {
      background: #edf8ef;
      color: #1f6d37;
      border-color: #cce8d2;
    }

    .pill.warn {
      background: #fff5e8;
      color: #995b12;
      border-color: #f0ddbf;
    }

    .pill.muted {
      background: #f4f5f7;
      color: #5d6674;
      border-color: #e3e7ec;
    }

    .service-card h4 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 1.05rem;
      color: #293344;
    }

    .service-card .price-line {
      margin: 8px 0 0;
      font-weight: 700;
      color: #1f3652;
    }

    .service-card p {
      margin: 6px 0 0;
      color: #5c6672;
      line-height: 1.55;
    }

    .empty-state {
      grid-column: 1 / -1;
      background: #fff;
      border: 1px dashed #d8dfe8;
      border-radius: 18px;
      padding: 16px;
      color: #5d6674;
    }

    .info-grid {
      margin-top: 16px;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
    }

    .info-card {
      background: #f3f5f7;
      border-radius: 18px;
      border: 1px solid #dde3ea;
      box-shadow: 0 10px 22px rgba(26, 33, 45, 0.06);
      padding: 24px;
      grid-column: 1 / -1;
    }

    .info-card h4 {
      margin: 0 0 12px;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 1.22rem;
      color: #1a3555;
    }

    .info-list {
      margin: 0;
      padding: 0;
      list-style: none;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .info-list li {
      background: #f7fbff;
      border: 1px solid #dce8f4;
      border-radius: 12px;
      padding: 10px 12px;
    }

    .food-row {
      display: grid;
      grid-template-columns: 128px 1fr;
      gap: 10px;
      align-items: center;
      margin-bottom: 12px;
    }

    .food-row img {
      width: 128px;
      height: 96px;
      border-radius: 12px;
      object-fit: cover;
    }

    .footer-note {
      margin: 18px 0 0;
      text-align: center;
      color: #5d6674;
      font-size: 0.95rem;
    }

    .modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(5, 10, 18, 0.58);
      z-index: 30;
    }

    .modal.open { display: flex; }

    .modal-card {
      width: min(520px, 100%);
      background: #fff;
      border-radius: 16px;
      padding: 16px;
      display: grid;
      gap: 10px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
    }

    .modal-card h3 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      color: #1f3652;
    }

    .modal-card input,
    .modal-card textarea {
      font: inherit;
      border: 1px solid #c8d2df;
      border-radius: 10px;
      padding: 10px 12px;
      background: #fff;
      width: 100%;
      box-sizing: border-box;
    }

    .modal-card textarea { min-height: 84px; resize: vertical; }

    .modal-card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(135deg, #1285e6, #1676da);
      color: #fff;
      padding: 16px 18px;
      margin: -18px -18px 10px;
      border-radius: 22px 22px 0 0;
    }

    .modal-card-header h3 {
      margin: 0;
      font-size: 1.1rem;
      font-weight: 700;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      color: #fff;
    }

    .modal-close-btn {
      background: none;
      border: none;
      color: rgba(255, 255, 255, 0.95);
      font-size: 1.4rem;
      cursor: pointer;
      padding: 0;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    .modal-close-btn:hover { color: #fff; opacity: 0.85; }

    .modal-body {
      display: grid;
      gap: 12px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .form-group label {
      font-size: 0.9rem;
      color: #394655;
      font-weight: 500;
    }

    .checkbox-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      font-size: 0.9rem;
      margin: 2px 0 4px;
    }

    .checkbox-row label {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: #546070;
    }

    .checkbox-row input[type="checkbox"] {
      margin: 0;
      width: 14px;
      height: 14px;
      cursor: pointer;
      accent-color: #1676da;
    }

    .forgot-link {
      color: #4a87db;
      text-decoration: none;
      cursor: pointer;
      font-weight: 500;
      white-space: nowrap;
    }

    .forgot-link:hover { text-decoration: underline; }

    .sign-in-btn {
      background: linear-gradient(180deg, #1e8cf0, #1676da);
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 13px 14px;
      font-size: 0.98rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.15s ease, filter 0.15s ease;
      width: 100%;
    }

    .sign-in-btn:hover {
      filter: brightness(1.02);
      transform: translateY(-1px);
    }

    .oauth-divider {
      text-align: center;
      margin: 8px 0 2px;
      font-size: 0.82rem;
      color: #8a96a3;
      position: relative;
    }

    .oauth-divider::before {
      content: "";
      position: absolute;
      left: 0;
      top: 50%;
      width: 100%;
      border-top: 1px solid #e4e9ef;
    }

    .oauth-divider span {
      position: relative;
      background: #fff;
      padding: 0 10px;
    }

    .oauth-buttons {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
    }

    .oauth-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 10px;
      border: 1px solid #e3e7ee;
      border-radius: 8px;
      background: #fff;
      cursor: pointer;
      font-size: 0.9rem;
      font-weight: 600;
      color: #333;
      transition: background 0.15s ease, border-color 0.15s ease;
    }

    .oauth-btn.google-btn {
      min-height: 44px;
    }

    .google-icon {
      width: 18px;
      height: 18px;
      display: inline-block;
      object-fit: contain;
    }

    .oauth-btn:hover {
      border-color: #c8d2df;
      background: #f8fafc;
    }

    .register-link-row {
      text-align: center;
      font-size: 0.88rem;
      color: #6e7782;
      margin-top: 4px;
    }

    .register-link-row a {
      color: #4a87db;
      text-decoration: none;
      font-weight: 600;
      cursor: pointer;
    }

    .register-link-row a:hover { text-decoration: underline; }

    .hint {
      margin: 0;
      color: #5d6774;
      font-size: 0.9rem;
    }

    .rating-row {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .rating-stars {
      display: inline-flex;
      gap: 2px;
      color: #d4a24d;
      font-size: 1rem;
      line-height: 1;
      letter-spacing: 1px;
    }

    .rating-value {
      color: #5d6774;
      font-size: 0.88rem;
    }

    .toast {
      position: fixed;
      right: 14px;
      bottom: 14px;
      display: none;
      background: #11254b;
      color: #fff;
      padding: 10px 12px;
      border-radius: 8px;
      z-index: 40;
    }

    .toast.show { display: block; }

    @media (max-width: 980px) {
      .home-grid,
      .services-grid,
      .info-grid {
        grid-template-columns: 1fr;
      }

      .hero-card,
      .image-card {
        min-height: 420px;
      }
    }

    .hero-video-section {
      position: relative;
      width: 100vw;
      height: 600px;
      margin: 0;
      margin-left: calc(-50vw + 50%);
      border-radius: 0;
      overflow: hidden;
      box-shadow: none;
    }

    .hero-video-section video {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .hero-video-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.35);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 2;
    }

    .hero-video-content {
      text-align: center;
      color: #fff;
      padding: 40px 20px;
      max-width: 700px;
    }

    .hero-video-content h2 {
      font-family: Georgia, "Times New Roman", serif;
      font-size: clamp(2.5rem, 5vw, 4rem);
      line-height: 1.1;
      margin: 0 0 20px 0;
      font-weight: 700;
    }

    .hero-video-content p {
      font-size: 1.1rem;
      line-height: 1.6;
      color: rgba(255, 255, 255, 0.95);
      margin: 0 0 30px 0;
    }

    @media (max-width: 768px) {
      .hero-video-section {
        height: 400px;
      }

      .hero-video-content h2 {
        font-size: 1.8rem;
      }

      .hero-video-content p {
        font-size: 0.95rem;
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
      <button id="btnOpenLoginTop" class="btn btn-hero btn-outline-hero" type="button">Login</button>
      <button id="btnOpenRegisterTop" class="btn btn-hero btn-gold-hero" type="button">Create Account</button>
    </div>
  </header>

  <main>
    <section class="hero-video-section">
      <video autoplay muted loop playsinline>
        <source src="../img/vid.mp4" type="video/mp4">
        Your browser does not support the video tag.
      </video>
      <div class="hero-video-overlay">
        <div class="hero-video-content">
          <h2 id="homeHeroTitle">Spend Your Best Holiday at Our Hotel</h2>
          <p id="homeHeroBody">Experience comfort, exceptional dining, and world-class amenities. Discover the perfect blend of luxury and warmth at Imelda's Garden.</p>
          <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <button id="btnBookNow" class="btn btn-hero btn-gold-hero" type="button">BOOK A RESERVATION</button>
            <button id="btnExplore" class="btn btn-hero btn-outline-hero" type="button" style="background: rgba(255,255,255,0.15); border-color: rgba(255,255,255,0.45);">EXPLORE</button>
          </div>
        </div>
      </div>
    </section>

    <div class="home-shell">

    <section class="services-section">
      <h3>Featured Services</h3>
      <div class="services-grid" id="featuredServicesGrid">
        <article class="service-card">
          <img src="../img/single.jpg" alt="Luxury Bedrooms">
          <div class="body">
            <h4>Luxury Bedrooms</h4>
            <p>Comfort-focused rooms with premium bedding, smart controls, and scenic views.</p>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/de%20luxe.jpg" alt="Drinks and Beverages">
          <div class="body">
            <h4>Drinks and Beverages</h4>
            <p>Fresh juices, coffee specialties, cocktails, and signature beverages served daily.</p>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/family.jpg" alt="Restaurant Dining">
          <div class="body">
            <h4>Restaurant Dining</h4>
            <p>All-day menu service, signature dishes, and breakfast included with selected stays.</p>
          </div>
        </article>
      </div>
    </section>

    <section class="services-section">
      <h3 id="homeAnnouncementTitle">Announcements</h3>
      <div class="info-card" id="homeAnnouncementCard">
        <h4 id="homeAnnouncementHeader">Stay Updated</h4>
        <ul class="info-list">
          <li><strong>Summer Special:</strong> Book 3 nights, get 15% off on F&B.</li>
          <li><strong>New Restaurant Hours:</strong> Now open until 11 PM on weekends.</li>
          <li><strong>Maintenance Notice:</strong> Pool maintenance scheduled May 15-17.</li>
        </ul>
      </div>
    </section>

    <section class="services-section">
      <h3 id="featuredRoomsTitle">Featured Rooms</h3>
      <div class="services-grid" id="featuredRoomsGrid">
        <article class="service-card">
          <img src="../img/de%20luxe.jpg" alt="De Luxe Room">
          <div class="body">
            <h4>De Luxe Room</h4>
            <p>Premium comfort with king bed, ocean view, and modern amenities.</p>
            <div class="price-line">₱2,500 / night</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">2 pax</span>
              <span class="pill muted">Air-conditioned</span>
            </div>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/dormitory.jpg" alt="Dormitory">
          <div class="body">
            <h4>Dormitory</h4>
            <p>Budget-friendly shared accommodation perfect for travelers and groups.</p>
            <div class="price-line">₱800 / night</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">4-6 pax</span>
              <span class="pill muted">Fan room</span>
            </div>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/executive%20suite.jpg" alt="Executive Suite">
          <div class="body">
            <h4>Executive Suite</h4>
            <p>Luxury suites with separate living area and premium furnishings.</p>
            <div class="price-line">₱3,800 / night</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">4 pax</span>
              <span class="pill success">Breakfast Included</span>
            </div>
          </div>
        </article>
      </div>
    </section>

    <section class="services-section">
      <h3 id="featuredMenuTitle">Featured Menu</h3>
      <div class="services-grid" id="featuredMenuGrid">
        <article class="service-card">
          <img src="../img/family.jpg" alt="Breakfast Buffet">
          <div class="body">
            <h4>Breakfast Buffet</h4>
            <p>All-day breakfast with fresh pastries, fruits, and local specialties.</p>
            <div class="price-line">₱450 per person</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">Breakfast</span>
            </div>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/de%20luxe.jpg" alt="Signature Cocktails">
          <div class="body">
            <h4>Signature Cocktails</h4>
            <p>Handcrafted tropical drinks and premium beverages mixed fresh daily.</p>
            <div class="price-line">₱280 - ₱380</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">Drinks & Beverages</span>
            </div>
          </div>
        </article>
        <article class="service-card">
          <img src="../img/single.jpg" alt="Grilled Specialties">
          <div class="body">
            <h4>Grilled Specialties</h4>
            <p>Fresh seafood and premium meats grilled to perfection with house sauce.</p>
            <div class="price-line">₱650 - ₱1,200</div>
            <div class="meta-row">
              <span class="pill success">Available</span>
              <span class="pill muted">Main Course</span>
            </div>
          </div>
        </article>
      </div>
    </section>

    <section class="info-grid">
      <article class="info-card">
        <h4>Feedback Snapshot</h4>
        <p class="hint" id="feedbackSummaryText">Loading feedback summary...</p>
        <ul class="info-list" id="feedbackList">
          <li>
            <div><strong>*******s</strong>: Wonderful stay, very comfortable!</div>
            <div class="rating-row">
              <span class="rating-stars" aria-label="5 out of 5 stars">★★★★★</span>
              <span class="rating-value">5.0 / 5</span>
            </div>
          </li>
          <li>
            <div><strong>*****a</strong>: Friendly staff and great breakfast.</div>
            <div class="rating-row">
              <span class="rating-stars" aria-label="4 out of 5 stars">★★★★☆</span>
              <span class="rating-value">4.0 / 5</span>
            </div>
          </li>
          <li>
            <div><strong>***n</strong>: Clean rooms, would return.</div>
            <div class="rating-row">
              <span class="rating-stars" aria-label="4 out of 5 stars">★★★★☆</span>
              <span class="rating-value">4.0 / 5</span>
            </div>
          </li>
        </ul>
      </article>
    </section>
    </div>
  </main>

  <div id="registerModal" class="modal">
    <div class="modal-card">
      <div class="modal-card-header">
        <h3>Create Guest Account</h3>
        <button type="button" class="modal-close-btn" onclick="closeModal('registerModal')">✕</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label for="regName">Full name</label>
          <input id="regName" type="text" placeholder="Full Name">
        </div>
        <div class="form-group">
          <label for="regEmail">Email</label>
          <input id="regEmail" type="email" placeholder="Email">
        </div>
        <div class="form-group">
          <label for="regPassword">Password</label>
          <input id="regPassword" type="password" placeholder="Password (min 8 chars)">
        </div>
        <div class="form-group">
          <label for="regContact">Contact number (optional)</label>
          <input id="regContact" type="text" placeholder="Contact Number (optional)">
        </div>
        <div class="form-group">
          <label for="regAddress">Address (optional)</label>
          <textarea id="regAddress" placeholder="Address (optional)"></textarea>
        </div>

        <button id="btnRegister" class="sign-in-btn" type="button">Create Account</button>

        <div style="display:flex; justify-content:center; gap:8px; margin-top:10px;">
          <div class="register-link-row">Already have an account? <a onclick="closeModal('registerModal'); openModal('loginModal');">Sign in</a></div>
        </div>
      </div>
    </div>
  </div>

  <div id="feedbackModal" class="modal">
    <div class="modal-card">
      <div class="modal-card-header">
        <h3>Leave Feedback</h3>
        <button type="button" class="modal-close-btn" onclick="closeModal('feedbackModal')">✕</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Rate us</label>
          <div id="feedbackStarRating" style="display:flex; gap:6px; font-size:2.2rem; color:#d4aa6a; margin:10px 0;">
            <span class="feedback-star" data-rating="1" style="cursor:pointer;">★</span>
            <span class="feedback-star" data-rating="2" style="cursor:pointer;">★</span>
            <span class="feedback-star" data-rating="3" style="cursor:pointer;">★</span>
            <span class="feedback-star" data-rating="4" style="cursor:pointer;">★</span>
            <span class="feedback-star" data-rating="5" style="cursor:pointer;">★</span>
          </div>
          <input id="feedbackRating" type="hidden" value="5">
        </div>
        <div class="form-group">
          <label for="feedbackComment">Share your experience (optional)</label>
          <textarea id="feedbackComment" placeholder="Tell us about your experience..."></textarea>
        </div>
        <button id="btnSubmitFeedback" class="sign-in-btn" type="button">Submit Feedback</button>
        <button id="btnCloseFeedback" class="btn btn-hero btn-outline-hero" type="button" style="margin-top:8px;">Close</button>
      </div>
    </div>
  </div>

  <div id="loginModal" class="modal">
    <div class="modal-card">
      <div class="modal-card-header">
        <h3>Welcome Back!</h3>
        <button type="button" class="modal-close-btn" onclick="closeModal('loginModal')">✕</button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label for="loginEmail">Email address</label>
          <input id="loginEmail" type="email" placeholder="name@example.com">
        </div>
        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input id="loginPassword" type="password" placeholder="Enter your password">
        </div>
        <div class="checkbox-row">
          <label><input id="rememberMe" type="checkbox"> Remember me</label>
          <a class="forgot-link" onclick="toast('Password reset feature coming soon');">Forgot password?</a>
        </div>
        <button id="btnLogin" class="sign-in-btn" type="button">Sign In</button>
        <div class="oauth-buttons">
          <button id="btnOAuthGoogle" type="button" class="oauth-btn google-btn">
            <img class="google-icon" src="https://www.google.com/images/branding/googleg/1x/googleg_standard_color_128dp.png" alt="" aria-hidden="true">
            <span>Continue with Google</span>
          </button>
        </div>
        <div class="register-link-row">
          Don't have an account? <a onclick="closeModal('loginModal'); openModal('registerModal');">Register now</a>
        </div>
      </div>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    const el = (id) => document.getElementById(id);

    function toast(message) {
      const t = el('toast');
      t.textContent = message;
      t.classList.add('show');
      setTimeout(() => t.classList.remove('show'), 2400);
    }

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

function routeForRole(role) {
      const key = String(role || '').toLowerCase();
      if (key === 'admin') return 'admin.php';
      if (key === 'staff' || key === 'front_desk') return 'cashier.php';
      if (key === 'kitchen' || key === 'kitchen_staff') return 'kitchen.php';
      return 'guest.php';
    }

    function roleLabel(role) {
      const key = String(role || '').toLowerCase();
      if (key === 'admin') return 'Admin';
      if (key === 'staff' || key === 'front_desk') return 'Front Desk';
      if (key === 'kitchen' || key === 'kitchen_staff') return 'Kitchen';
      return 'Guest';
    }

    function openModal(id) { el(id).classList.add('open'); }
    function closeModal(id) { el(id).classList.remove('open'); }

    function statusClass(value) {
      const key = String(value || '').toLowerCase();
      if (key === 'available' || key === 'approved') return 'success';
      if (key === 'limited' || key === 'pending') return 'warn';
      return 'muted';
    }

    function escapeSvgText(value) {
      return String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
    }

    function placeholderImage(title, subtitle, fromColor, toColor) {
      const safeTitle = escapeSvgText(title || 'InnSync');
      const safeSubtitle = escapeSvgText(subtitle || 'Featured item');
      const svg = `
        <svg xmlns="http://www.w3.org/2000/svg" width="800" height="520" viewBox="0 0 800 520" fill="none">
          <defs>
            <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="${fromColor}" />
              <stop offset="100%" stop-color="${toColor}" />
            </linearGradient>
          </defs>
          <rect width="800" height="520" rx="32" fill="url(#bg)" />
          <rect x="38" y="38" width="724" height="444" rx="26" fill="rgba(255,255,255,0.12)" stroke="rgba(255,255,255,0.22)" />
          <text x="66" y="215" fill="#ffffff" font-family="Segoe UI, Arial, sans-serif" font-size="48" font-weight="700">${safeTitle}</text>
          <text x="66" y="275" fill="rgba(255,255,255,0.9)" font-family="Segoe UI, Arial, sans-serif" font-size="24" font-weight="500">${safeSubtitle}</text>
        </svg>`;
      return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg.trim())}`;
    }

    function assetUrl(p) {
      if (!p) return '';
      const s = String(p || '');
      if (/^https?:\/\//i.test(s) || s.startsWith('/')) return s;
      return '/InnSync/' + s.replace(/^\/+/, '');
    }

    function normalizeAssetUrl(u) {
      if (!u) return '';
      const s = String(u || '');
      if (/^https?:\/\//i.test(s)) return s;
      if (s.startsWith('/InnSync/')) return '..' + s.replace('/InnSync', '');
      if (s.startsWith('/img/')) return '..' + s;
      if (s.startsWith('../') || s.startsWith('./') || s.startsWith('/')) return s;
      return '../' + s.replace(/^\/+/, '');
    }

    function isBadImage(url) {
      if (!url) return false;
      const s = String(url || '').toLowerCase();
      // Only treat images as 'bad' when they both live under the shared /img/ path
      // AND contain room-specific keywords (e.g., 'bed', 'suite'). This avoids
      // overriding legitimate service/menu images that happen to be stored in /img/.
      const looksLikeSharedImg = s.includes('/img/') || s.includes('/innsync/img/');
      const badKeywords = ['single', 'de luxe', 'de%20luxe', 'family', 'executive', 'dormitory', 'bed', 'suite'];
      const hasRoomKeyword = badKeywords.some((k) => s.includes(k));
      return looksLikeSharedImg && hasRoomKeyword;
    }

    function roomImageFor(row) {
      if (row.image_url) return normalizeAssetUrl(row.image_url);
      const type = String(row.room_type || row.category_name || '').toLowerCase();
      if (type.includes('suite')) return '../img/executive%20suite.jpg';
      if (type.includes('family')) return '../img/family.jpg';
      if (type.includes('deluxe')) return '../img/de%20luxe.jpg';
      if (type.includes('dorm')) return '../img/dormitory.jpg';
      return '../img/single.jpg';
    }

    function menuImageFor(row) {
      // Prefer an uploaded image if present and it doesn't look like a shared room photo
      if (row && row.image_url && !isBadImage(row.image_url)) return normalizeAssetUrl(row.image_url);

      const name = String(row.name || row.menu_id || '').toLowerCase();
      // Explicit overrides for known menu entries so images match the label
      if (name.includes('breakfast') || name.includes('buffet')) {
        return placeholderImage(row.name || 'Breakfast Buffet', 'All-day breakfast and local specialties', '#f2c56a', '#d46f93');
      }
      if (name.includes('cocktail') || name.includes('signature cocktails') || name.includes('drinks & beverages') || name.includes('beverage')) {
        return placeholderImage(row.name || 'Signature Cocktails', 'Handcrafted tropical drinks', '#173f95', '#2f7f74');
      }
      if (name.includes('grill') || name.includes('grilled') || name.includes('specialti')) {
        return placeholderImage(row.name || 'Grilled Specialties', 'Fresh seafood and grilled meats', '#8a5b2b', '#c89247');
      }

      const category = String(row.category_name || row.name || '').toLowerCase();
      if (category.includes('drink') || category.includes('beverage') || category.includes('coffee') || category.includes('tea') || category.includes('juice') || category.includes('matcha') || category.includes('frappe')) {
        return placeholderImage(row.name || 'Drinks & Beverages', 'Fresh pours and signature drinks', '#173f95', '#2f7f74');
      }
      if (category.includes('breakfast')) {
        return placeholderImage(row.name || 'Breakfast', 'Morning favorites and fresh plates', '#8a5b2b', '#c89247');
      }
      if (category.includes('dessert') || category.includes('cake') || category.includes('pastry')) {
        return placeholderImage(row.name || 'Desserts', 'Sweet treats and snacks', '#8b3b5f', '#d46f93');
      }
      return placeholderImage(row.name || 'Featured Menu', 'Chef prepared favorites', '#214c6d', '#2a6a83');
    }

    function serviceImageFor(service) {
      // Prefer an uploaded image if present and it doesn't look like a shared room photo
      if (service && service.image_url && !isBadImage(service.image_url)) return normalizeAssetUrl(service.image_url);
      const title = String(service.title || service.name || '').toLowerCase();
      if (title.includes('room') || title.includes('bed') || title.includes('suite')) {
        return placeholderImage(service.title || 'Room Service', 'Comfort in every stay', '#214c6d', '#2a6a83');
      }
      if (title.includes('drink') || title.includes('beverage') || title.includes('cocktail') || title.includes('bar')) {
        return placeholderImage(service.title || 'Drinks', 'Fresh pours and mixes', '#173f95', '#2f7f74');
      }
      if (title.includes('dining') || title.includes('restaurant') || title.includes('menu') || title.includes('buffet')) {
        return placeholderImage(service.title || 'Dining', 'Signature dishes served daily', '#8a5b2b', '#c89247');
      }
      return placeholderImage(service.title || 'Service', 'Guest services and amenities', '#173f95', '#2f7f74');
    }

    function renderStars(rating) {
      const value = Math.max(0, Math.min(5, Number(rating || 0)));
      const full = Math.round(value);
      return '★★★★★'.slice(0, full).padEnd(5, '☆');
    }

    function renderRoomCards(rows) {
      const grid = el('featuredRoomsGrid');
      if (!grid) return;
      if (!rows.length) {
        grid.innerHTML = '<div class="empty-state">No room records were returned from the database.</div>';
        return;
      }
      grid.innerHTML = rows.map((row) => `
        <article class="service-card">
          <img src="${roomImageFor(row)}" alt="Room ${row.room_number}">
          <div class="body">
            <h4>${row.category_name || row.room_type || 'Room'} ${row.room_number}</h4>
            <p>${row.room_description || row.inclusions || row.room_type || 'Room details available.'}</p>
            <div class="price-line">${Number(row.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}</div>
            <div class="meta-row">
              <span class="pill ${statusClass(row.status)}">${String(row.status || 'available').toUpperCase()}</span>
              <span class="pill muted">${row.capacity || 1} pax</span>
              <span class="pill">${row.category_name || row.room_type || 'Room'}</span>
              ${row.stay_time_label ? `<span class="pill muted">${row.stay_time_label}</span>` : ''}
              <span class="pill muted">${Number(row.is_air_conditioned || 0) === 1 ? 'Air-conditioned' : 'Fan room'}</span>
              ${Number(row.includes_breakfast || 0) === 1 ? '<span class="pill success">Breakfast Included</span>' : ''}
              ${row.additional_hour_rate ? `<span class="pill warn">+${Number(row.additional_hour_rate).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}/hr</span>` : ''}
            </div>
          </div>
        </article>
      `).join('');
    }

    function renderMenuCards(rows) {
      const grid = el('featuredMenuGrid');
      if (!grid) return;
      if (!rows.length) {
        grid.innerHTML = '<div class="empty-state">No menu records were returned from the database.</div>';
        return;
      }
      grid.innerHTML = rows.map((row) => `
        <article class="service-card">
          <img src="${menuImageFor(row)}" alt="Menu ${row.name}">
          <div class="body">
            <h4>${row.name}</h4>
            <p>${row.description || 'Menu item pulled live from the restaurant inventory.'}</p>
            <div class="price-line">${Number(row.price || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}</div>
            <div class="meta-row">
              <span class="pill ${statusClass(row.availability)}">${String(row.availability || 'available').toUpperCase()}</span>
              <span class="pill muted">${row.category_name || 'Menu'}</span>
            </div>
          </div>
        </article>
      `).join('');
    }

    function renderServiceCards(services) {
      const grid = el('featuredServicesGrid');
      if (!grid) return;
      
      const defaults = [
        { title: 'Room Service', description: 'Prompt in-room service and guest assistance throughout your stay.' },
        { title: 'Dining & Drinks', description: 'Fresh dishes, beverages, and daily specialties served on site.' },
        { title: 'Guest Amenities', description: 'Comfort, convenience, and personalized hotel services for every visit.' },
      ];
      
      const toRender = services.length ? services : defaults;
      grid.innerHTML = toRender.slice(0, 3).map((service) => `
        <article class="service-card">
          <img src="${escapeHtml(serviceImageFor(service))}" alt="${escapeHtml(service.title)}">
          <div class="body">
            <h4>${escapeHtml(service.title || 'Service')}</h4>
            <p>${escapeHtml(service.description || 'Service details available.')}</p>
          </div>
        </article>
      `).join('');
    }

    async function loadPublicHomepage() {
      const [homepageRes, roomsRes, menuRes] = await Promise.allSettled([
        api('/InnSync/api/public.php?action=homepage'),
        api('/InnSync/api/public.php?action=rooms'),
        api('/InnSync/api/public.php?action=menu'),
      ]);

      const homepagePayload = homepageRes.status === 'fulfilled' ? (homepageRes.value.data || {}) : {};
      const settings = homepagePayload.settings || {};
      const liveRooms = roomsRes.status === 'fulfilled' ? (roomsRes.value.data.rows || []) : [];
      const liveMenu = menuRes.status === 'fulfilled' ? (menuRes.value.data.rows || []) : [];

      el('homeHeroTitle').textContent = settings.banner_title || 'Stay, Dine, Relax';
      el('homeHeroBody').textContent = settings.announcement_text || settings.banner_subtitle || 'Welcome to InnSync.';
      el('homeAnnouncementTitle').textContent = settings.banner_subtitle || 'Announcements';
      el('homeAnnouncementHeader').textContent = settings.banner_title || 'Stay, Dine, Relax';
      el('homeAnnouncementBody').textContent = settings.announcement_text || settings.banner_subtitle || 'Welcome to InnSync.';

      // Set hero video URL
      const videoSource = document.querySelector('.hero-video-section video source');
      if (videoSource) {
        videoSource.src = settings.video_url || '../img/vid.mp4';
        videoSource.closest('video').load();
      }

      // Set button text
      const bookButton = el('btnBookNow');
      if (bookButton) {
        bookButton.textContent = settings.button_text || 'BOOK A RESERVATION';
      }

      if (settings.banner_image_url) {
        const img = document.querySelector('.image-card img');
        if (img) img.src = settings.banner_image_url;
      }

      renderServiceCards(Array.isArray(settings.featured_services_json) ? settings.featured_services_json : []);
      renderRoomCards(liveRooms.length ? liveRooms.slice(0, 6) : (homepagePayload.featuredRooms || []).slice(0, 6));
      renderMenuCards(liveMenu.length ? liveMenu.slice(0, 6) : (homepagePayload.featuredMenu || []).slice(0, 6));

      const summary = homepagePayload.feedbackSummary || {};
      el('feedbackSummaryText').textContent = `${summary.feedback_count || 0} reviews · ${Number(summary.average_rating || 0).toFixed(2)} average rating`;
      const list = el('feedbackList');
      list.innerHTML = (homepagePayload.feedbackRows || []).map((row) => `
        <li>
          <div><strong>${row.guest_name || 'Anonymous'}</strong>: ${row.title || 'Feedback'}</div>
          <div class="rating-row">
            <span class="rating-stars" aria-label="${Number(row.rating || 0).toFixed(0)} out of 5 stars">${renderStars(row.rating)}</span>
            <span class="rating-value">${Number(row.rating || 0).toFixed(1)} / 5</span>
          </div>
        </li>
      `).join('') || '<li>No feedback yet.</li>';
    }

    async function login() {
      const payload = {
        email: el('loginEmail').value.trim(),
        password: el('loginPassword').value,
      };
      const data = await api('/InnSync/api/auth.php?action=login', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      window.location.href = routeForRole(data.data.user.role);
    }

    async function registerGuest() {
      const payload = {
        name: el('regName').value.trim(),
        email: el('regEmail').value.trim(),
        password: el('regPassword').value,
        contactNumber: el('regContact').value.trim(),
        address: el('regAddress').value.trim(),
      };
      const data = await api('/InnSync/api/auth.php?action=register_guest', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      toast(data.message || 'Guest account created.');
      closeModal('registerModal');
      openModal('loginModal');
    }

    const loginModalButton = el('btnOpenLogin');
    const loginTopButton = el('btnOpenLoginTop');
    const closeLoginButton = el('btnCloseLogin');
    const createAccountButton = el('btnCreateAccount');
    const signInButton = el('btnLogin');
    const openRegisterButton = el('btnOpenRegister');
    const openRegisterTopButton = el('btnOpenRegisterTop');
    const closeRegisterButton = el('btnCloseRegister');
    const registerButton = el('btnRegister');
    const bookNowButton = el('btnBookNow');
    const heroGoogleButton = el('btnOpenGoogleLogin');
    const modalGoogleButton = el('btnOAuthGoogle');
    const openFeedbackButton = el('btnOpenFeedback');
    const closeFeedbackButton = el('btnCloseFeedback');
    const submitFeedbackButton = el('btnSubmitFeedback');

    if (loginModalButton) loginModalButton.addEventListener('click', () => openModal('loginModal'));
    if (loginTopButton) loginTopButton.addEventListener('click', () => openModal('loginModal'));
    if (closeLoginButton) closeLoginButton.addEventListener('click', () => closeModal('loginModal'));
    if (createAccountButton) {
      createAccountButton.addEventListener('click', () => {
        closeModal('loginModal');
        openModal('registerModal');
      });
    }
    if (signInButton) signInButton.addEventListener('click', () => login().catch((err) => toast(err.message)));

    if (openRegisterButton) openRegisterButton.addEventListener('click', () => openModal('registerModal'));
    if (openRegisterTopButton) openRegisterTopButton.addEventListener('click', () => openModal('registerModal'));
    if (closeRegisterButton) closeRegisterButton.addEventListener('click', () => closeModal('registerModal'));
    if (registerButton) registerButton.addEventListener('click', () => registerGuest().catch((err) => toast(err.message)));

    if (bookNowButton) bookNowButton.addEventListener('click', () => openModal('loginModal'));
    
    const exploreButton = el('btnExplore');
    if (exploreButton) exploreButton.addEventListener('click', () => {
      window.location.href = 'explore.php';
    });

    const startGoogleLogin = async () => {
      try {
        const res = await api('/InnSync/api/auth.php?action=google.start');
        window.location.href = res.data.authUrl;
      } catch (err) {
        if (String(err.message).toLowerCase().includes('not configured')) {
          toast('Google OAuth is not configured yet. Set GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI in .env.');
          return;
        }
        toast(err.message);
      }
    };

    if (heroGoogleButton) heroGoogleButton.addEventListener('click', startGoogleLogin);
    if (modalGoogleButton) modalGoogleButton.addEventListener('click', startGoogleLogin);

    if (openFeedbackButton) openFeedbackButton.addEventListener('click', () => {
      el('feedbackRating').value = 5;
      document.querySelectorAll('.feedback-star').forEach((star) => {
        star.style.opacity = star.dataset.rating <= 5 ? '1' : '0.3';
      });
      openModal('feedbackModal');
    });
    if (closeFeedbackButton) closeFeedbackButton.addEventListener('click', () => closeModal('feedbackModal'));
    
    // Handle star rating clicks
    document.querySelectorAll('.feedback-star').forEach((star) => {
      star.addEventListener('click', () => {
        const rating = Number(star.dataset.rating);
        el('feedbackRating').value = rating;
        document.querySelectorAll('.feedback-star').forEach((s) => {
          s.style.opacity = Number(s.dataset.rating) <= rating ? '1' : '0.3';
        });
      });
      star.addEventListener('mouseover', () => {
        const rating = Number(star.dataset.rating);
        document.querySelectorAll('.feedback-star').forEach((s) => {
          s.style.opacity = Number(s.dataset.rating) <= rating ? '1' : '0.3';
        });
      });
    });
    const feedbackStarRatingEl = document.getElementById('feedbackStarRating');
    if (feedbackStarRatingEl) {
      feedbackStarRatingEl.addEventListener('mouseleave', () => {
        const rating = Number(el('feedbackRating').value || 5);
        document.querySelectorAll('.feedback-star').forEach((s) => {
          s.style.opacity = Number(s.dataset.rating) <= rating ? '1' : '0.3';
        });
      });
    }
    
    if (submitFeedbackButton) submitFeedbackButton.addEventListener('click', async () => {
      try {
        const payload = {
          rating: Number(el('feedbackRating').value || 5),
          comment: el('feedbackComment').value.trim(),
        };
        const res = await api('/InnSync/api/public.php?action=feedback.submit', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
        toast(res.message || 'Feedback submitted.');
        closeModal('feedbackModal');
        el('feedbackComment').value = '';
      } catch (err) {
        toast(err.message);
      }
    });

    if (el('btnContinue')) {
      el('btnContinue').addEventListener('click', async () => {
        const me = await api('/InnSync/api/auth.php?action=me');
        window.location.href = routeForRole(me.data.user.role);
      });
    }

    (async () => {
      try {
        await loadPublicHomepage();
        const me = await api('/InnSync/api/auth.php?action=me');
        const role = routeForRole(me.data.user.role);
        el('btnContinue').style.display = 'inline-flex';
        el('btnContinue').textContent = `Continue to ${roleLabel(me.data.user.role)} Portal`;
        el('btnContinue').onclick = () => { window.location.href = role; };
      } catch (_e) {
      }
    })();
  </script>
</body>
</html>
