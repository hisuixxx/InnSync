  <?php
  $bootstrapCandidates = [
    __DIR__ . '/../api/bootstrap.php',
    __DIR__ . '/../app/api/bootstrap.php',
    __DIR__ . '/api/bootstrap.php',
  ];

  $bootstrapFile = null;
  foreach ($bootstrapCandidates as $candidate) {
    if (is_file($candidate)) {
      $bootstrapFile = $candidate;
      break;
    }
  }

  if ($bootstrapFile === null) {
    $currentDir = __DIR__;
    for ($i = 0; $i < 5 && $bootstrapFile === null; $i++) {
      $currentDir = dirname($currentDir);
      $candidate = $currentDir . '/api/bootstrap.php';
      if (is_file($candidate)) {
        $bootstrapFile = $candidate;
        break;
      }
    }
  }

  if ($bootstrapFile === null) {
    http_response_code(500);
    echo 'Could not locate api/bootstrap.php. Tried: ' . implode(', ', $bootstrapCandidates);
    exit;
  }

  require_once $bootstrapFile;

$embeddedBooking = isset($_GET['embedded']) && (string)$_GET['embedded'] === '1';

$sessionUser = current_user();
if ($sessionUser !== null) {
  $role = strtolower((string)($sessionUser['role'] ?? ''));
  if ($role === 'guest') {
    header('Location: guest.php');
    exit;
  }
  if ($role !== 'staff' && $role !== 'front_desk' && $role !== 'admin') {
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
  <title>InnSync Front Desk Console</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    .cashier-shell {
      min-height: calc(100vh - 84px);
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 0;
      background: linear-gradient(160deg, #f8f6f1 0%, #eef2f8 100%);
    }

    .cashier-nav {
      background: linear-gradient(180deg, #11244f 0%, #0a1835 100%);
      border-right: none;
      padding: 16px;
      display: flex;
      flex-direction: column;
      align-items: stretch;
      gap: 8px;
    }

    .nav-tab {
      width: 100%;
      min-height: 54px;
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.08);
      color: #fff;
      font-weight: 700;
      font-size: 0.82rem;
      line-height: 1.2;
      text-align: left;
      padding: 10px 12px;
      cursor: pointer;
      box-shadow: none;
    }

    .nav-tab.active {
      background: linear-gradient(120deg, #2f7f74, #4b9a8f);
      color: #fff;
      transform: translateY(-1px);
    }

    .cashier-content {
      padding: 18px;
      display: grid;
      gap: 16px;
    }

    .panel-view { display: none; }
    .panel-view.active { display: block; }

    .hero-grid {
      display: grid;
      grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.95fr);
      gap: 12px;
      align-items: stretch;
      margin-bottom: 12px;
    }

    .hero-grid.booking-fullwidth {
      grid-template-columns: 1fr;
    }

    .hero-grid.booking-fullwidth .order-card {
      display: none;
    }

    .hero-grid.orders-fullwidth {
      grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.95fr);
    }

    .hero-grid.orders-fullwidth .order-card {
      display: block;
    }

    #roomBookingModal,
    #restaurantOrderModal {
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
    }

    #roomBookingModal .modal-inner,
    #restaurantOrderModal .modal-inner {
      animation: modalSlideIn 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    @keyframes modalSlideIn {
      from { opacity: 0; transform: translateY(-24px) scale(0.97); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .promo-card,
    .order-card,
    .panel-card {
      background: #fff;
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 14px;
      box-shadow: 0 12px 24px rgba(23, 63, 149, 0.06);
    }

    .promo-card {
      padding: 14px;
      display: grid;
      grid-template-rows: auto auto auto auto 1fr;
      gap: 10px;
      min-height: 0;
    }

    .search-bar {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 8px;
      margin-bottom: 10px;
    }

    .search-bar input {
      border-radius: 8px;
      border: 1px solid rgba(23, 63, 149, 0.14);
      background: #fff;
      padding: 9px 10px;
      min-height: 40px;
    }

    .search-bar button {
      border-radius: 8px;
      border: none;
      padding: 10px 12px;
      background: linear-gradient(120deg, #173f95, #2f7f74);
      color: #fff;
      font-weight: 700;
      cursor: pointer;
    }

    .room-strip {
      display: flex;
      gap: 8px;
      overflow-x: auto;
      padding-bottom: 2px;
    }

    .room-pill {
      border: 1px solid #cfd8ee;
      background: #fff;
      border-radius: 999px;
      padding: 8px 12px;
      font-size: 0.85rem;
      white-space: nowrap;
      cursor: pointer;
      color: #6b3214;
    }

    .room-pill.active {
      background: linear-gradient(120deg, #173f95, #2f7f74);
      border-color: #173f95;
      color: #fff;
    }

    .category-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
    }

    .cat-pill {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 999px;
      background: #fff;
      color: #334155;
      padding: 7px 11px;
      font-weight: 600;
      cursor: pointer;
    }

    .cat-pill:hover {
      transform: translateY(-1px);
      border-color: rgba(23, 63, 149, 0.28);
      box-shadow: 0 10px 20px rgba(23, 63, 149, 0.12);
    }

    .cat-pill.active {
      border-color: #9bb8f3;
      background: #eaf1ff;
      color: #173f95;
    }

    .menu-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 12px;
    }

    .menu-card {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 16px;
      background: #fff;
      padding: 14px;
      display: grid;
      grid-template-rows: auto auto auto;
      align-content: start;
      gap: 8px;
      cursor: pointer;
      transition: box-shadow 0.16s ease, border-color 0.16s ease;
      min-height: 228px;
      box-shadow: 0 10px 20px rgba(23, 63, 149, 0.05);
    }

    .menu-card:hover {
      box-shadow: 0 10px 24px rgba(23, 63, 149, 0.12);
      border-color: rgba(23, 63, 149, 0.22);
    }

    .menu-thumb {
      height: 108px;
      border-radius: 12px;
      overflow: hidden;
      background: linear-gradient(140deg, #f6eadb, #ecf4ff);
      border: 1px solid rgba(23, 63, 149, 0.1);
    }

    .menu-thumb img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .menu-card strong {
      font-size: 1.02rem;
      line-height: 1.25;
      color: #132a57;
    }

    .menu-meta {
      display: flex;
      justify-content: space-between;
      font-size: 0.84rem;
      color: #4b5563;
      align-items: center;
    }

    .menu-meta span:first-child {
      font-weight: 700;
      color: #9b4a18;
    }

    /* Room guide styling */
    .room-guide {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
      gap: 12px;
      margin-bottom: 10px;
      min-width: 0;
    }

    .room-guide-card {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 16px;
      padding: 10px;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      gap: 10px;
      cursor: pointer;
      transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
      min-width: 0;
    }

    .room-guide-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 24px rgba(23, 63, 149, 0.14);
      border-color: #9bb8f3;
    }

    .room-guide-card.active {
      border-color: #173f95;
      box-shadow: 0 0 0 2px rgba(23, 63, 149, 0.12);
    }

    .room-guide-card.unavailable {
      opacity: 0.58;
      cursor: not-allowed;
    }

    .room-image {
      height: 104px;
      border-radius: 14px;
      background: linear-gradient(140deg, #6d7a47, #4e6136);
      color: #fff;
      display: grid;
      place-items: center;
      font-weight: 700;
      letter-spacing: 0.04em;
      font-size: 1.02rem;
    }

    .room-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 14px;
      display: block;
    }

    .room-name {
      margin: 0;
      font-size: 1.05rem;
      color: #142b60;
      overflow-wrap: anywhere;
    }

    .room-sub {
      margin: 2px 0 0;
      color: #64748b;
      overflow-wrap: anywhere;
      font-size: 0.84rem;
    }

    .room-desc {
      margin: 0;
      color: #475569;
      font-size: 0.84rem;
      line-height: 1.45;
      overflow-wrap: anywhere;
    }

    .room-meta {
      display: flex;
      justify-content: flex-start;
      gap: 12px;
      align-items: center;
      flex-wrap: wrap;
    }

    .room-price {
      color: #9b4a18;
      font-weight: 800;
      font-size: 1.06rem;
    }

    .room-capacity {
      border: 1px solid rgba(23, 63, 149, 0.14);
      background: #f8fafc;
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 0.79rem;
      color: #334155;
    }

    .room-status-pill {
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 700;
      width: fit-content;
    }

    .room-status-pill.available {
      color: #14532d;
      background: #dcfce7;
    }

    .room-status-pill.unavailable {
      color: #7f1d1d;
      background: #fee2e2;
    }

    .room-category-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
    }

    .cat-pill {
      min-height: 38px;
      padding: 8px 14px;
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 999px;
      background: #fff;
      color: #334155;
      cursor: pointer;
      transition: all 0.16s ease;
      font-weight: 600;
      font-size: 0.92rem;
      white-space: nowrap;
      box-shadow: 0 4px 12px rgba(23, 63, 149, 0.08);
    }

    .cat-pill:hover {
      border-color: #9bb8f3;
      background: #eaf1ff;
      transform: translateY(-1px);
    }

    .cat-pill.active {
      border-color: #173f95;
      background: linear-gradient(120deg, #173f95, #2450ab);
      color: #fff;
    }

    .order-card {
      padding: 14px;
      display: grid;
      grid-template-rows: auto auto 1fr auto;
      gap: 10px;
    }

    .order-lines {
      max-height: 44vh;
      overflow: auto;
      display: grid;
      gap: 8px;
    }

    .order-line {
      border: 1px solid #d8e4f7;
      border-radius: 10px;
      padding: 8px;
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 8px;
      align-items: center;
      background: #fffdfa;
    }

    .qty-box {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .qty-btn {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      border: none;
      background: #173f95;
      color: #fff;
      font-weight: 700;
      cursor: pointer;
    }

    .checkout-box {
      border-top: 1px dashed #cfd8e3;
      padding-top: 8px;
      display: grid;
      gap: 8px;
    }

    .section-title {
      color: #173f95;
      font-size: 1.02rem;
      margin: 0;
      line-height: 1.2;
      font-weight: 700;
    }

    .booking-block {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 10px;
      background: #fff;
      padding: 10px;
      margin-bottom: 10px;
    }

    .booking-block h3 {
      margin: 0 0 8px;
      font-size: 0.9rem;
      font-weight: 700;
      color: #173f95;
    }

    #bookingInfoBlock {
      display: none;
      grid-template-columns: 1fr;
      grid-auto-rows: max-content;
      gap: 12px;
      min-height: 0;
      overflow-y: auto;
    }

    #bookingInfoBlock.visible {
      display: grid;
    }

    .form-grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .summary {
      display: grid;
      gap: 5px;
      border-top: 1px dashed #cfd8e3;
      margin-top: 8px;
      padding-top: 8px;
    }

    .summary .line {
      display: flex;
      justify-content: space-between;
      font-size: 0.9rem;
    }

    .summary .line.total {
      font-weight: 800;
      color: #173f95;
      font-size: 1rem;
    }

    .metric-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(160px, 1fr));
      gap: 10px;
      margin-bottom: 12px;
    }

    .metric {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 14px;
      padding: 10px;
    }

    .metric h4 {
      margin: 0;
      color: #173f95;
      font-size: 0.82rem;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    .metric p {
      margin: 8px 0 0;
      color: #173f95;
      font-size: 1.42rem;
      font-weight: 700;
    }

    .panel-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 12px;
      align-items: start;
    }

    #view-frontdesk {
      max-height: calc(100vh - 152px);
      overflow-y: auto;
      overflow-x: hidden;
      padding-right: 4px;
      scrollbar-gutter: stable both-edges;
    }

    #view-frontdesk .panel-card {
      min-width: 0;
    }

    #view-frontdesk .panel-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #view-frontdesk .table-scroll {
      max-height: clamp(220px, 34vh, 360px);
      overflow: auto;
    }

    .panel-card {
      padding: 12px;
    }

    #toast {
      position: fixed;
      top: 88px;
      right: 18px;
      left: auto;
      bottom: auto;
      z-index: 2200;
      max-width: min(380px, calc(100vw - 36px));
    }

    .receipt-modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 18px;
      background: rgba(9, 22, 46, 0.55);
      backdrop-filter: blur(6px);
      z-index: 2000;
    }

    .receipt-modal.open {
      display: flex;
    }

    .receipt-modal .panel-card {
      width: min(420px, 100%);
      max-height: 90vh;
      overflow: auto;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
    }

    .processing-modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 18px;
      background: rgba(9, 22, 46, 0.5);
      backdrop-filter: blur(4px);
      z-index: 2050;
    }

    .processing-modal.open {
      display: flex;
    }

    .processing-card {
      width: min(380px, 100%);
      background: linear-gradient(180deg, #ffffff 0%, #f7f9fc 100%);
      border-radius: 18px;
      border: 1px solid rgba(23, 63, 149, 0.12);
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.22);
      padding: 22px 20px;
      text-align: center;
    }

    .processing-card h3 {
      margin: 0 0 8px;
      color: #11244f;
      font-size: 1.05rem;
    }

    .processing-card p {
      margin: 0;
      color: #4b5563;
      line-height: 1.5;
    }

    .processing-spinner {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      margin: 0 auto 14px;
      border: 4px solid rgba(17, 36, 79, 0.12);
      border-top-color: #173f95;
      animation: spin 0.9s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .receipt-header {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .receipt-sheet {
      display: grid;
      gap: 8px;
      background: #fff;
      border-radius: 8px;
      padding: 12px;
      font-family: "Courier New", Consolas, monospace;
      color: #1f1f1f;
    }

    .receipt-top {
      display: grid;
      gap: 4px;
      text-align: center;
    }

    .receipt-brand h2 {
      margin: 0;
      font-size: 1.05rem;
      letter-spacing: 0.3px;
    }

    .receipt-brand p {
      margin: 6px 0 0;
      color: #3d3d3d;
      line-height: 1.3;
      font-size: 0.8rem;
    }

    .receipt-title {
      text-align: center;
      font-size: 1rem;
      font-weight: 800;
      letter-spacing: 0.6px;
      margin: 0;
    }

    .receipt-meta-grid {
      display: grid;
      gap: 6px;
    }

    .receipt-info-grid {
      display: grid;
      gap: 6px;
    }

    .receipt-block h4 {
      margin: 0 0 8px;
      font-size: 0.82rem;
      letter-spacing: 0.2px;
    }

    .receipt-block p {
      margin: 0;
      line-height: 1.3;
      white-space: pre-line;
      color: #202020;
      font-size: 0.8rem;
    }

    .receipt-value-grid {
      display: grid;
      gap: 4px;
    }

    .receipt-value-row {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      font-size: 0.8rem;
    }

    .receipt-total-banner {
      border-top: 1px dashed #111;
      border-bottom: 1px dashed #111;
      padding: 6px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 14px;
    }

    .receipt-total-banner h3 {
      margin: 0;
      font-size: 0.95rem;
    }

    .receipt-total-banner .amount {
      font-size: 1rem;
      font-weight: 800;
    }

    .receipt-table th,
    .receipt-table td {
      padding: 4px 2px;
      border-bottom: 1px dotted #bbb;
      font-size: 0.79rem;
    }

    .receipt-table th {
      text-align: left;
      color: #1d1d1d;
      font-weight: 800;
      letter-spacing: 0;
    }

    .receipt-table td:nth-child(1),
    .receipt-table td:nth-child(3),
    .receipt-table td:nth-child(4),
    .receipt-table td:nth-child(5) {
      text-align: center;
    }

    .receipt-footer-grid {
      display: grid;
      gap: 6px;
    }

    .receipt-section-title {
      margin: 0 0 10px;
      font-size: 0.82rem;
      font-weight: 800;
    }

    .receipt-terms {
      display: grid;
      gap: 6px;
    }

    .receipt-seal {
      justify-self: center;
      width: 100%;
      height: auto;
      border: 0;
      border-radius: 0;
      display: grid;
      place-items: center;
      font-weight: 800;
      letter-spacing: 1px;
      color: #222;
      background: transparent;
      font-size: 0.82rem;
      margin-top: 4px;
    }

    .receipt-actions .btn {
      padding: 6px 10px;
      font-size: 0.78rem;
    }

    .receipt-compact-row {
      display: flex;
      justify-content: space-between;
      font-size: 0.8rem;
      gap: 8px;
    }

    .receipt-sep {
      border-top: 1px dashed #111;
      margin: 4px 0;
    }

    .receipt-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .panel-card h3 {
      margin: 2px 0 10px;
    }

    .billing-hero {
      display: grid;
      gap: 12px;
    }

    .billing-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
    }

    .billing-kpi {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 16px;
      padding: 12px;
      box-shadow: 0 10px 22px rgba(23, 63, 149, 0.08);
      display: grid;
      gap: 6px;
    }

    .billing-kpi span {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #173f95;
      font-weight: 700;
    }

    .billing-kpi strong {
      font-size: 1.35rem;
      color: #173f95;
    }

    .billing-kpi small {
      color: #7c6758;
      font-size: 0.8rem;
    }

    .billing-layout {
      display: grid;
      grid-template-columns: 1fr 1.1fr;
      gap: 12px;
    }

    .billing-card {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 20px;
      padding: 14px;
      box-shadow: 0 14px 34px rgba(23, 63, 149, 0.08);
      display: grid;
      gap: 12px;
      align-content: start;
    }

    .billing-card-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .billing-card-head p {
      margin: 0;
      font-size: 0.82rem;
      color: #5b6472;
    }

    .invoice-picker {
      display: grid;
      grid-template-columns: 1fr auto auto;
      gap: 8px;
    }

    .invoice-picker input,
    .invoice-picker button,
    .billing-actions input,
    .billing-actions select {
      border-radius: 12px;
      min-height: 42px;
    }

    .detail-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
    }

    .detail-item {
      background: #f8fbff;
      border: 1px solid #d8e4f7;
      border-radius: 14px;
      padding: 10px 12px;
      display: grid;
      gap: 4px;
    }

    .detail-item span {
      font-size: 0.76rem;
      color: #173f95;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      font-weight: 700;
    }

    .detail-item strong {
      color: #173158;
      font-size: 0.98rem;
      line-height: 1.3;
      word-break: break-word;
    }

    .summary-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 8px;
    }

    .summary-item {
      background: #ffffff;
      border: 1px solid #d8e4f7;
      border-radius: 14px;
      padding: 10px 12px;
      display: grid;
      gap: 2px;
    }

    .summary-item strong {
      display: block;
      font-size: 0.76rem;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      color: #173f95;
      margin-bottom: 4px;
    }

    .billing-actions {
      display: grid;
      gap: 10px;
    }

    .billing-actions .actions-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .billing-actions .actions-row.three {
      grid-template-columns: 1fr 1fr 1fr;
    }

    .payment-grid {
      display: grid;
      gap: 10px;
    }

    .payment-line {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 700;
      background: #eaf1ff;
      color: #173f95;
    }

    .status-pill.paid { background: #dcfce7; color: #166534; }
    .status-pill.partial { background: #fef3c7; color: #92400e; }
    .status-pill.unpaid { background: #fee2e2; color: #991b1b; }
    .status-pill.pending { background: #ffe7dd; color: #9c2f08; }
    .status-pill.processed { background: #dff6ea; color: #0f6a4f; }

    .invoice-table th,
    .invoice-table td,
    .payment-table th,
    .payment-table td {
      padding: 8px 6px;
      border-bottom: 1px solid #d8e4f7;
      font-size: 0.86rem;
    }

    .payment-table th,
    .invoice-table th {
      text-align: left;
      color: #173f95;
      font-weight: 800;
    }

    .invoice-table td:last-child,
    .payment-table td:last-child {
      font-weight: 700;
    }

    .ops-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 12px;
      margin-bottom: 12px;
      align-items: start;
    }

    .ops-card {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(160, 90, 35, 0.2);
      border-radius: 16px;
      padding: 12px;
      display: grid;
      gap: 8px;
      box-shadow: 0 10px 24px rgba(77, 35, 10, 0.08);
      min-width: 0;
      overflow: hidden;
      align-content: start;
    }

    .ops-card h3 {
      margin: 0;
      font-size: 1.02rem;
    }

    .ops-card p {
      margin: 0;
      color: #85543a;
      font-size: 0.82rem;
    }

    .ops-card input,
    .ops-card select {
      min-height: 40px;
      width: 100%;
      min-width: 0;
      border-radius: 10px;
      border: 1px solid #efcdb7;
      background: #fffaf7;
      padding: 8px 10px;
    }

    .ops-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .ops-actions .btn {
      min-width: 0;
    }

    .restaurant-shell {
      display: grid;
      gap: 12px;
    }

    .restaurant-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
    }

    .restaurant-grid {
      display: grid;
      grid-template-columns: 1.3fr 1fr;
      gap: 12px;
    }

    .restaurant-list {
      display: grid;
      gap: 8px;
      max-height: 360px;
      overflow: auto;
    }

    .restaurant-item {
      background: #fffaf7;
      border: 1px solid #f3d8c7;
      border-radius: 12px;
      padding: 10px;
      display: grid;
      gap: 4px;
    }

    .restaurant-item-head {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      align-items: center;
      font-size: 0.9rem;
    }

    .restaurant-item-meta {
      font-size: 0.82rem;
      color: #784d34;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .pill-status {
      padding: 4px 8px;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 700;
    }

    .pill-status.paid { background: #d9f8ee; color: #0b684f; }
    .pill-status.partial { background: #fff4d1; color: #8a6200; }
    .pill-status.pending { background: #ffe2d8; color: #8a2600; }

    .table-scroll {
      overflow-x: auto;
    }

    .reservation-card {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 14px;
      padding: 16px;
      background: #ffffff;
      display: grid;
      gap: 12px;
      box-shadow: 0 4px 12px rgba(23, 63, 149, 0.08);
      transition: border-color 0.2s ease;
    }

    .reservation-card:hover {
      border-color: #9bb8f3;
    }

    .reservation-header {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 12px;
      align-items: start;
      padding-bottom: 10px;
      border-bottom: 1px dashed #cfd8e3;
    }

    .reservation-code {
      font-weight: 800;
      color: #173f95;
      font-size: 1.02rem;
    }

    .reservation-guest {
      display: grid;
      gap: 4px;
      margin-top: 4px;
    }

    .reservation-guest-name {
      font-size: 0.95rem;
      color: #142b60;
      font-weight: 600;
    }

    .reservation-guest-contact {
      font-size: 0.82rem;
      color: #6b7280;
    }

    .reservation-details {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 12px;
      padding: 12px 0;
    }

    .detail-item {
      display: grid;
      gap: 3px;
    }

    .detail-label {
      font-size: 0.75rem;
      letter-spacing: 0.02em;
      color: #8196b1;
      font-weight: 700;
      text-transform: uppercase;
    }

    .detail-value {
      font-size: 0.92rem;
      color: #142b60;
      font-weight: 600;
    }

    .reservation-requests {
      color: #475569;
      font-size: 0.85rem;
      line-height: 1.4;
      padding: 10px;
      background: #f1f5f9;
      border-left: 3px solid #fbbf24;
      border-radius: 4px;
    }

    .reservation-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      padding-top: 12px;
      border-top: 1px dashed #cfd8e3;
    }

    .approval-section {
      display: grid;
      gap: 8px;
    }

    .approval-label {
      font-size: 0.82rem;
      color: #6b7280;
      font-weight: 600;
    }

    .approval-input {
      font-size: 0.85rem;
      padding: 8px 10px;
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 8px;
      font-family: inherit;
      resize: vertical;
      min-height: 64px;
    }

    .approval-input:focus {
      outline: none;
      border-color: #9bb8f3;
      box-shadow: 0 0 0 2px rgba(23, 63, 149, 0.08);
    }

    .reservation-status {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.01em;
    }

    .reservation-status.pending {
      background: #ffe2d8;
      color: #8a2600;
      border: 1px solid #ffccb3;
    }

    @media (max-width: 1060px) {
      .hero-grid,
      .panel-grid {
        grid-template-columns: 1fr;
      }

      .metric-grid {
        grid-template-columns: 1fr;
      }

      .billing-kpis,
      .billing-layout {
        grid-template-columns: 1fr;
      }

      .restaurant-kpis,
      .restaurant-grid {
        grid-template-columns: 1fr 1fr;
      }

      .ops-grid {
        grid-template-columns: 1fr;
      }

      .invoice-picker,
      .billing-actions .actions-row.three,
      .detail-grid {
        grid-template-columns: 1fr 1fr;
      }

      .billing-actions .actions-row.three > *:last-child {
        grid-column: 1 / -1;
      }

      .cashier-shell {
        grid-template-columns: 220px 1fr;
      }

      .nav-tab {
        width: 100%;
        min-height: 50px;
      }
    }

    @media (max-width: 820px) {
      .app-header {
        padding: 12px 14px;
        gap: 12px;
        flex-wrap: wrap;
        align-items: flex-start;
      }

      .user-block {
        width: 100%;
        justify-content: space-between;
      }

      .cashier-shell {
        grid-template-columns: 1fr;
      }

      .cashier-nav {
        position: sticky;
        top: 0;
        z-index: 25;
        flex-direction: row;
        justify-content: flex-start;
        align-items: stretch;
        overflow-x: auto;
        padding: 10px;
        border-right: none;
        border-bottom: 1px solid rgba(160, 90, 35, 0.18);
      }

      .nav-tab {
        flex: 0 0 auto;
        width: auto;
        min-width: 72px;
        height: 52px;
        padding: 8px 10px;
      }

      .cashier-content {
        padding: 14px;
      }

      #view-frontdesk {
        max-height: none;
        overflow: visible;
        padding-right: 0;
      }

      .hero-grid,
      .billing-layout,
      .billing-kpis,
      .panel-grid,
      .ops-grid,
      .restaurant-kpis,
      .restaurant-grid {
        grid-template-columns: 1fr;
      }

      .invoice-picker,
      .detail-grid,
      .billing-actions .actions-row,
      .billing-actions .actions-row.three,
      .payment-line {
        grid-template-columns: 1fr;
      }

      .menu-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
      }

      .metric-grid {
        grid-template-columns: 1fr;
      }

      .receipt-modal {
        padding: 10px;
      }

      .receipt-modal .panel-card {
        width: min(100%, 100%);
        max-height: 92vh;
      }

      .receipt-sheet {
        padding: 10px;
      }

      .billing-card,
      .promo-card,
      .order-card,
      .panel-card {
        border-radius: 16px;
      }
    }

    @media (max-width: 560px) {
      .app-header h1 {
        font-size: 1.1rem;
      }

      .app-header p {
        font-size: 0.82rem;
      }

      .cashier-nav {
        gap: 8px;
        padding: 8px;
      }

      .nav-tab {
        min-width: 64px;
        height: 48px;
        font-size: 0.68rem;
      }

      .cashier-content {
        padding: 10px;
        gap: 12px;
      }

      #view-frontdesk {
        max-height: none;
        overflow: visible;
      }

      .promo-card,
      .order-card,
      .panel-card,
      .billing-card {
        padding: 10px;
        border-radius: 14px;
      }

      #toast {
        position: fixed;
        top: 88px;
        right: 18px;
        left: auto;
        bottom: auto;
        z-index: 2200;
        max-width: min(380px, calc(100vw - 36px));
      }

      .menu-grid {
        grid-template-columns: 1fr 1fr;
      }

      .menu-card,
      .billing-kpi,
      .detail-item,
      .summary-item {
        padding: 9px 10px;
      }

      .metric p,
      .billing-kpi strong {
        font-size: 1.15rem;
      }

      .search-bar {
        grid-template-columns: 1fr;
      }

      .search-bar button {
        width: 100%;
      }

      .room-strip,
      .category-tabs {
        gap: 6px;
      }

      .room-pill,
      .cat-pill {
      border: 1px solid rgba(23, 63, 149, 0.16);
      border-radius: 999px;
      background: #fff;
      color: #334155;
      padding: 8px 14px;
      min-height: 38px;
      font-weight: 700;
      letter-spacing: 0.01em;
      cursor: pointer;
      box-shadow: 0 8px 18px rgba(23, 63, 149, 0.08);
      transition: transform 140ms ease, box-shadow 140ms ease, border-color 140ms ease;

      .order-line {
        grid-template-columns: 1fr;
      }

      .qty-box {
        justify-content: flex-start;
      }

      .receipt-modal .panel-card {
        border-radius: 14px;
      }

      .receipt-table th,
      .receipt-table td,
      .invoice-table th,
      .invoice-table td,
      .payment-table th,
      .payment-table td {
        font-size: 0.76rem;
        padding: 6px 4px;
      }

      .billing-card-head {
        align-items: flex-start;
      }

      .actions-row.three,
      .billing-actions .actions-row.three {
        grid-template-columns: 1fr;
      }

      .ops-actions {
        grid-template-columns: 1fr;
      }

      .billing-actions .actions-row.three > *:last-child {
        grid-column: auto;
      }
    }

    .room-guide {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 16px;
      margin-bottom: 10px;
      max-height: 75vh;
      overflow-y: auto;
      padding-right: 8px;
      min-width: 0;
      padding-bottom: 12px;
    }

    .room-photo-strip {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 10px;
      margin-bottom: 12px;
    }

    .room-photo-item {
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid rgba(23, 63, 149, 0.12);
      background: #fff;
      box-shadow: 0 6px 16px rgba(23, 63, 149, 0.08);
    }

    .room-photo-item img {
      width: 100%;
      height: 108px;
      object-fit: cover;
      display: block;
    }

    .room-photo-item span {
      display: block;
      padding: 6px 8px;
      font-size: 0.78rem;
      font-weight: 700;
      color: #173f95;
      background: #f8fbff;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .room-guide-card {
      border: 1px solid rgba(23, 63, 149, 0.14);
      border-radius: 16px;
      padding: 10px;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      gap: 10px;
      cursor: pointer;
      transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
      min-width: 0;
    }

    .room-guide-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 24px rgba(23, 63, 149, 0.14);
      border-color: #9bb8f3;
    }

    .room-guide-card.active {
      border-color: #173f95;
      box-shadow: 0 0 0 2px rgba(23, 63, 149, 0.12);
    }

    .room-guide-card.unavailable {
      opacity: 0.58;
      cursor: not-allowed;
    }

    .room-image {
      height: 104px;
      border-radius: 14px;
      background: linear-gradient(140deg, #6d7a47, #4e6136);
      color: #fff;
      display: grid;
      place-items: center;
      font-weight: 700;
      letter-spacing: 0.04em;
      font-size: 1.02rem;
      overflow: hidden;
    }

    .room-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .room-name {
      margin: 0;
      font-size: 1.05rem;
      color: #142b60;
      font-weight: 700;
      overflow-wrap: anywhere;
    }

    .room-sub {
      margin: 2px 0 0;
      color: #6b7280;
      font-size: 0.9rem;
      overflow-wrap: anywhere;
    }

    .room-desc {
      margin: 0;
      color: #475569;
      font-size: 0.84rem;
      line-height: 1.45;
      overflow-wrap: anywhere;
    }

    .room-meta {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      align-items: center;
    }

    .room-price {
      color: #9b4a18;
      font-weight: 800;
      font-size: 1.06rem;
    }

    .room-capacity {
      border: 1px solid rgba(23, 63, 149, 0.14);
      background: #f8fafc;
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 0.79rem;
      color: #334155;
    }

    .room-status-pill {
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 0.75rem;
      font-weight: 700;
      width: fit-content;
    }

    .room-status-pill.available {
      color: #14532d;
      background: #dcfce7;
    }

    .room-status-pill.occupied {
      color: #5b2c1f;
      background: #fed8b1;
    }

    .room-guide-note {
      border-left: 4px solid #2f7f74;
      background: #f2fbf9;
      padding: 10px 12px;
      border-radius: 10px;
      color: #245b54;
      font-size: 0.88rem;
    }
  </style>
  <?php if ($embeddedBooking): ?>
  <style>
    body.embedded-booking { overflow: hidden; }
    body.embedded-booking .app-header,
    body.embedded-booking .cashier-nav { display: none !important; }
    body.embedded-booking .cashier-shell { display: block !important; min-height: auto !important; }
    body.embedded-booking .cashier-content { display: block !important; padding: 0 !important; }
    body.embedded-booking .panel-view { display: none !important; }
    body.embedded-booking #view-pos { display: block !important; margin: 0 !important; padding: 0 !important; }
    body.embedded-booking #view-pos .hero-grid { margin: 0 !important; }
  </style>
  <?php endif; ?>
</head>
<body<?php echo $embeddedBooking ? ' class="embedded-booking"' : ''; ?>>
  <header class="app-header">
    <div class="brand-block">
      <h1>InnSync</h1>
      <p>Front Desk Transactions and Operations</p>
    </div>
    <div class="user-block">
      <span id="sessionUser">Front Desk</span>
      <button id="btnLogout" class="btn danger">Logout</button>
    </div>
  </header>

  <main class="cashier-shell">
<aside class="cashier-nav side-panel">
      <button class="tab-btn nav-tab active" data-view="reservations">Reservations</button>
      <button class="tab-btn nav-tab" data-view="frontdesk">Check-In / Out</button>
      <button class="tab-btn nav-tab" data-view="booking">Room Booking</button>
      <button class="tab-btn nav-tab" data-view="orders">Restaurant</button>
      <button class="tab-btn nav-tab" data-view="history">Transaction History</button>
    </aside>

    <section class="cashier-content">
      <section id="view-pos" class="panel-view">
        <div class="hero-grid" id="heroGrid">
          <div class="promo-card">
            <h2 id="posModeTitle" class="section-title" style="margin:0;">Restaurant Offers (Food &amp; Beverages)</h2>
            <div class="search-bar">
              <input id="menuSearch" type="search" placeholder="Search food and beverage offers...">
              <button id="btnRefreshPos">Refresh</button>
            </div>
            <div id="menuSection" style="display:contents;">
              <div class="category-tabs" id="categoryTabs"></div>
              <div class="menu-grid" id="menuGrid"></div>
            </div>
            <div id="roomSection" style="display:none;">
              <div id="roomCategoryTabs" class="room-category-tabs"></div>
              <div id="roomGuide" class="room-guide"></div>
              <p id="selectedRoomHint" class="hint" style="margin:4px 0 8px;">Selected room: none</p>
            </div>
          </div>

          <div class="order-card">
            <div>
              <h2 id="posCartTitle" class="section-title" style="margin:0;">My Restaurant Cart</h2>
              <p id="posCartHint" class="hint" style="margin:4px 0 8px;">Send your food and beverage order to cashier.</p>
            </div>

            <div style="display:flex; justify-content:space-between; gap:8px; align-items:center;">
              <button id="btnWalkIn" class="btn teal" type="button">Walk-in: ON</button>
              <div id="selectedContext" class="hint" style="margin:0; text-align:right;">Walk-in customer</div>
            </div>

            <div id="tableNumberRow">
              <label class="hint" for="tableNumber">Table Number</label>
              <input id="tableNumber" type="text" placeholder="e.g. T12" autocomplete="off">
            </div>

            <div class="order-lines" id="orderLines">
              <p style="color:#8e8e8e; margin:0;">No item in cart yet.</p>
            </div>

            <div class="checkout-box">
              <div id="bookingDetailsSection" style="display:none; gap:10px; padding-bottom:12px; border-bottom:1px dashed #cfd8e3; margin-bottom:12px;">
                <div style="display:grid; gap:10px;">
                  <div>
                    <label class="hint" style="display:block; margin-bottom:6px;">Guest Full Name</label>
                    <input id="bookFirstName" type="text" placeholder="First and last name" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                  </div>
                  <div>
                    <label class="hint" style="display:block; margin-bottom:6px;">Email Address</label>
                    <input id="bookEmail" type="email" placeholder="Email address" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                  </div>
                  <div>
                    <label class="hint" style="display:block; margin-bottom:6px;">Phone Number</label>
                    <input id="bookPhone" type="tel" placeholder="Phone number" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                  </div>
                  <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                    <div>
                      <label class="hint" style="display:block; margin-bottom:6px;">Check-in</label>
                      <input id="bookCheckIn" type="datetime-local" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                    </div>
                    <div>
                      <label class="hint" style="display:block; margin-bottom:6px;">Check-out</label>
                      <input id="bookCheckOut" type="datetime-local" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                    </div>
                  </div>
                  <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                    <div>
                      <label class="hint" style="display:block; margin-bottom:6px;">Adults</label>
                      <select id="bookTotalPersons" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                        <option value="1">1 person</option>
                        <option value="2">2 persons</option>
                        <option value="3">3 persons</option>
                        <option value="4">4 persons</option>
                        <option value="5">5 persons</option>
                        <option value="6">6 persons</option>
                        <option value="7">7 persons</option>
                        <option value="8">8 persons</option>
                      </select>
                    </div>
                    <div>
                      <label class="hint" style="display:block; margin-bottom:6px;">Service</label>
                      <select id="bookingServiceType" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px;">
                        <option value="none">None</option>
                        <option value="extra_bed">Extra bed</option>
                        <option value="extra_pillow">Extra pillow</option>
                        <option value="extra_blanket">Extra blanket</option>
                        <option value="extra_towel">Extra towel</option>
                        <option value="wake_up_call">Wake-up call</option>
                      </select>
                    </div>
                  </div>
                  <div>
                    <label class="hint" style="display:block; margin-bottom:6px;">Additional Requests</label>
                    <textarea id="bookingAdditionalRequests" rows="3" placeholder="e.g. non-smoking room, early check-in" style="width:100%; padding:8px 10px; border:1px solid rgba(23,63,149,0.14); border-radius:8px; resize:vertical;"></textarea>
                  </div>
                </div>
                <p id="selectedRoomHintCart" class="hint" style="margin:8px 0 0;font-weight:700;color:#173f95;">Selected room: none</p>
              </div>

              <div class="summary" id="bookingCartSummary">
                <div class="line"><span>Items</span><strong id="itemsCount">0</strong></div>
                <div class="line"><span>Subtotal</span><strong id="subtotal">PHP 0.00</strong></div>
                <div class="line total"><span>Total</span><strong id="orderTotal">PHP 0.00</strong></div>
              </div>

              <div id="customerFields" style="display:none; gap:8px;">
                <input id="customerName" type="text" placeholder="Customer full name">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                  <input id="customerEmail" type="email" placeholder="Customer email (optional)">
                  <input id="customerPhone" type="text" placeholder="Customer contact (optional)">
                </div>
              </div>

              <div>
                <label class="hint" for="reservationId">Reservation ID (optional)</label>
                <input id="reservationId" type="number" placeholder="e.g. 101">
              </div>

              <div>
                <label class="hint" for="posNotes">Order notes</label>
                <textarea id="posNotes" rows="2" placeholder="Special request for this order"></textarea>
              </div>

              <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <button id="btnClearOrder" class="btn danger full">Clear</button>
                <button id="btnCheckout" class="btn primary full">Checkout</button>
              </div>
            </div>
          </div>
        </div>

        <div class="receipt-modal" id="receiptPanel" aria-hidden="true">
          <div class="panel-card">
            <div class="receipt-sheet">
              <div class="receipt-header">
                <div class="receipt-actions">
                  <button id="btnPrintReceiptNow" class="btn gold">Print Receipt PDF</button>
                  <button id="btnExportReceiptCsv" class="btn teal">Export Receipt CSV</button>
                  <button id="btnCloseReceipt" class="btn danger">Close</button>
                </div>
              </div>

              <div class="receipt-top">
                <div class="receipt-brand">
                  <h2>InnSync</h2>
                  <p>Imelda's Garden Hotel and Restaurant<br>Nautical Highway, Poblacion, Bansud<br>Oriental MIndoro, Philippines</p>
                </div>
                <h1 class="receipt-title">CASH RECEIPT</h1>
              </div>

              <div class="receipt-sep"></div>

              <div class="receipt-info-grid">
                <div class="receipt-block">
                  <h4>CUSTOMER</h4>
                  <p id="receiptBillTo"></p>
                </div>
                <div class="receipt-block">
                  <h4>REFERENCE</h4>
                  <p id="receiptShipTo"></p>
                </div>
                <div class="receipt-block">
                  <h4>RECEIPT DETAILS</h4>
                  <div class="receipt-value-grid" id="receiptInfoValues"></div>
                </div>
              </div>

              <div class="receipt-total-banner">
                <h3>Receipt Total</h3>
                <div class="amount" id="receiptBigTotal">PHP 0.00</div>
              </div>

              <div class="table-scroll">
                <table id="receiptTable" class="receipt-table">
                  <thead><tr><th>QTY</th><th>DESCRIPTION</th><th>UNIT PRICE</th><th>AMOUNT</th></tr></thead>
                  <tbody id="receiptBody"></tbody>
                </table>
              </div>

              <div id="receiptTotals" class="receipt-meta-grid"></div>

              <div class="receipt-footer-grid">
                <div class="receipt-terms">
                  <div>
                    <h4 class="receipt-section-title">PAYMENT INSTRUCTION</h4>
                    <p id="receiptPaymentInstructions"></p>
                  </div>
                </div>
                <div class="receipt-seal">|||| ||| || ||||| ||| |||| ||||</div>
                <div style="text-align:center; font-weight:800; letter-spacing:1px;">THANK YOU</div>
              </div>
            </div>
          </div>
        </div>

        <div class="processing-modal" id="processingPanel" aria-hidden="true">
          <div class="processing-card" role="status" aria-live="polite">
            <div class="processing-spinner"></div>
            <h3>Please wait</h3>
            <p>We are sending the order to the cashier and kitchen now.</p>
          </div>
        </div>
      </section>

      <!-- Room Booking Checkout Modal -->
      <div id="roomBookingModal" style="display:none;position:fixed;inset:0;z-index:400;background:rgba(15,23,42,0.6);align-items:center;justify-content:center;padding:16px;">
        <div class="modal-inner" style="background:#fff;border-radius:20px;width:min(580px,96vw);max-height:90vh;overflow-y:auto;box-shadow:0 32px 64px rgba(10,31,68,0.35);">
          <div style="background:linear-gradient(120deg,#11244f,#1d3f8a);color:#fff;padding:20px 22px;border-radius:20px 20px 0 0;display:flex;justify-content:space-between;align-items:center;">
            <div>
              <h3 style="margin:0;font-size:1.15rem;font-weight:800;">🏨 Room Booking Checkout</h3>
              <p id="modalRoomLabel" style="margin:5px 0 0;font-size:0.88rem;opacity:0.85;">Select a room first</p>
            </div>
            <button id="btnCloseRoomModal" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
          </div>
          <div style="padding:22px;display:grid;gap:16px;">
            <div id="modalRoomSummaryBox" style="background:linear-gradient(120deg,#f0f7ff,#e8f0fe);border:1px solid #bfd0f5;border-radius:14px;padding:14px 16px;display:grid;grid-template-columns:auto 1fr;gap:12px;align-items:center;">
              <div id="modalRoomImg" style="width:72px;height:56px;border-radius:10px;overflow:hidden;background:#dbe4f0;flex-shrink:0;">
                <img id="modalRoomImgEl" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
              </div>
              <div>
                <div id="modalRoomSummary" style="font-size:1rem;color:#173f95;font-weight:800;">No room selected</div>
                <div id="modalRoomDetails" style="font-size:0.82rem;color:#64748b;margin-top:3px;"></div>
              </div>
            </div>
            <div style="display:grid;gap:12px;">
              <div>
                <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Guest Full Name <span style="color:#ef4444;">*</span></label>
                <input id="modalBookFirstName" type="text" placeholder="First and last name" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Email</label>
                  <input id="modalBookEmail" type="email" placeholder="Email address" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                </div>
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Phone</label>
                  <input id="modalBookPhone" type="tel" placeholder="Phone number" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                </div>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Check-in <span style="color:#ef4444;">*</span></label>
                  <input id="modalBookCheckIn" type="datetime-local" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                </div>
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Check-out <span style="color:#ef4444;">*</span></label>
                  <input id="modalBookCheckOut" type="datetime-local" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                </div>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Adults</label>
                  <select id="modalBookPersons" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                    <option value="1">1 person</option>
                    <option value="2">2 persons</option>
                    <option value="3">3 persons</option>
                    <option value="4">4 persons</option>
                    <option value="5">5 persons</option>
                    <option value="6">6 persons</option>
                  </select>
                </div>
                <div>
                  <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Service</label>
                  <select id="modalBookService" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                    <option value="none">None</option>
                    <option value="extra_bed">Extra bed</option>
                    <option value="extra_pillow">Extra pillow</option>
                    <option value="extra_blanket">Extra blanket</option>
                    <option value="extra_towel">Extra towel</option>
                    <option value="wake_up_call">Wake-up call</option>
                  </select>
                </div>
              </div>
            </div>
            <p id="modalBookStatus" style="margin:0;font-size:0.88rem;color:#ef4444;display:none;padding:10px 12px;background:#fef2f2;border:1px solid #fca5a5;border-radius:9px;"></p>
            <button id="btnModalBookingConfirm" style="background:linear-gradient(120deg,#11244f,#1d3f8a);color:#fff;border:none;border-radius:12px;padding:14px;font-weight:800;font-size:1rem;cursor:pointer;width:100%;letter-spacing:0.02em;transition:opacity 160ms;">Confirm Booking</button>
          </div>
        </div>
      </div>

      <div id="roomUnavailableModal" style="display:none;position:fixed;inset:0;z-index:450;background:rgba(15,23,42,0.68);align-items:center;justify-content:center;padding:16px;">
        <div role="alertdialog" aria-modal="true" aria-labelledby="roomUnavailableTitle" style="background:#fff;border-radius:18px;width:min(480px,96vw);box-shadow:0 32px 64px rgba(10,31,68,0.35);overflow:hidden;">
          <div style="background:linear-gradient(120deg,#8d3a23,#c24d31);color:#fff;padding:18px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
            <div>
              <h3 id="roomUnavailableTitle" style="margin:0;font-size:1.05rem;font-weight:800;">Room not available</h3>
              <p style="margin:4px 0 0;font-size:0.88rem;opacity:0.9;">The selected room is already reserved for those dates.</p>
            </div>
            <button id="btnCloseRoomUnavailable" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
          </div>
          <div style="padding:20px;display:grid;gap:14px;">
            <div style="background:#fff4f1;border:1px solid #f5c2b7;border-radius:14px;padding:14px 16px;color:#8d3a23;font-weight:700;line-height:1.5;">
              <div id="roomUnavailableMessage">This room cannot be selected because it is reserved on the chosen date.</div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
              <button id="btnRoomUnavailableOk" style="background:linear-gradient(120deg,#11244f,#1d3f8a);color:#fff;border:none;border-radius:10px;padding:10px 16px;font-weight:800;cursor:pointer;">Okay</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Restaurant Order Modal -->
      <div id="restaurantOrderModal" style="display:none;position:fixed;inset:0;z-index:400;background:rgba(15,23,42,0.6);align-items:center;justify-content:center;padding:16px;">
        <div class="modal-inner" style="background:#fff;border-radius:20px;width:min(620px,96vw);max-height:92vh;overflow-y:auto;box-shadow:0 32px 64px rgba(10,31,68,0.35);display:flex;flex-direction:column;">
          <!-- Modal Header -->
          <div style="background:linear-gradient(120deg,#2f7f74,#1d6b61);color:#fff;padding:20px 22px;border-radius:20px 20px 0 0;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
            <div>
              <h3 style="margin:0;font-size:1.15rem;font-weight:800;">🍽️ Restaurant Order</h3>
              <p style="margin:5px 0 0;font-size:0.88rem;opacity:0.85;">Review your order and complete checkout</p>
            </div>
            <button id="btnCloseRestaurantModal" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
          </div>

          <div style="padding:22px;display:grid;gap:16px;flex:1;">
            <!-- Cart Items -->
            <div>
              <h4 style="margin:0 0 10px;color:#1d3557;font-size:0.95rem;font-weight:800;">Order Items</h4>
              <div id="restModalOrderLines" style="display:grid;gap:8px;min-height:60px;">
                <p style="color:#8e8e8e;margin:0;font-size:0.9rem;">No items yet.</p>
              </div>
            </div>

            <!-- Order Summary -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px;">
              <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;margin-bottom:6px;"><span>Items</span><strong id="restModalItemsCount">0</strong></div>
              <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;margin-bottom:6px;"><span>Subtotal</span><strong id="restModalSubtotal">PHP 0.00</strong></div>
              <div style="display:flex;justify-content:space-between;font-size:1.05rem;font-weight:800;color:#173f95;border-top:2px solid #e2e8f0;padding-top:8px;margin-top:4px;"><span>Total</span><strong id="restModalTotal">PHP 0.00</strong></div>
            </div>

            <!-- Order Details -->
            <div style="display:grid;gap:12px;">
              <div>
                <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Table Number <span style="color:#ef4444;">*</span></label>
                <input id="restModalTableNumber" type="text" placeholder="e.g. T1, Table 5" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
              </div>
              <div>
                <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Customer Name</label>
                <input id="restModalCustomerName" type="text" placeholder="Walk-in Customer (optional)" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
              </div>
              <div>
                <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Reservation ID <span style="color:#94a3b8;font-weight:400;">(optional)</span></label>
                <input id="restModalReservationId" type="number" placeholder="e.g. 101" style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
              </div>
              <div>
                <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Order Notes <span style="color:#94a3b8;font-weight:400;">(optional)</span></label>
                <textarea id="restModalNotes" rows="2" placeholder="Special requests, allergies, etc." style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;resize:vertical;"></textarea>
              </div>
            </div>

            <p id="restModalStatus" style="margin:0;font-size:0.88rem;color:#ef4444;display:none;padding:10px 12px;background:#fef2f2;border:1px solid #fca5a5;border-radius:9px;"></p>

            <!-- Action Buttons -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
              <button id="btnRestModalClear" style="background:#fee2e2;color:#dc2626;border:none;border-radius:12px;padding:13px;font-weight:700;font-size:0.95rem;cursor:pointer;">🗑 Clear Order</button>
              <button id="btnRestModalCheckout" style="background:linear-gradient(120deg,#2f7f74,#1d6b61);color:#fff;border:none;border-radius:12px;padding:13px;font-weight:800;font-size:1rem;cursor:pointer;letter-spacing:0.02em;transition:opacity 160ms;">✓ Place Order</button>
            </div>
          </div>
        </div>
      </div>

      <section id="view-history" class="panel-view">
        <div class="panel-card" style="padding:18px;display:grid;gap:16px;">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
            <div>
              <h3 style="margin:0;color:#173f95;">Transaction History</h3>
              <p class="hint" style="margin:6px 0 0;">Search by guest, reservation, invoice, room, or date. Sort both histories by date.</p>
            </div>
            <button id="btnPrintHistory" class="btn primary" style="min-width:160px;">Print Summary</button>
          </div>

          <div style="display:grid;grid-template-columns:2fr 160px 160px;gap:12px;align-items:end;">
            <div>
              <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Search</label>
              <input id="historySearch" type="search" placeholder="Search transactions by guest, room, invoice, or reservation..." style="width:100%;padding:11px 12px;border:1.5px solid #d1d5db;border-radius:12px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
            </div>
            <div>
              <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Sort by date</label>
              <select id="historySort" style="width:100%;padding:11px 12px;border:1.5px solid #d1d5db;border-radius:12px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                <option value="desc">Newest first</option>
                <option value="asc">Oldest first</option>
              </select>
            </div>
            <div>
              <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Page size</label>
              <select id="historyPageSize" style="width:100%;padding:11px 12px;border:1.5px solid #d1d5db;border-radius:12px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;">
                <option value="5">5 rows</option>
                <option value="10">10 rows</option>
                <option value="20">20 rows</option>
              </select>
            </div>
          </div>

          <div class="panel-grid" style="grid-template-columns:1fr;gap:14px;">
            <div class="panel-card" style="border:1px solid rgba(47,127,116,0.16);box-shadow:0 10px 24px rgba(47,127,116,0.08);">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;border-bottom:2px solid #2f7f74;padding-bottom:10px;margin-bottom:12px;">
                <div>
                  <h3 style="margin:0;color:#2f7f74;">🍽️ Restaurant Order Transactions</h3>
                  <p class="hint" style="margin:6px 0 0;">Restaurant activity with its own summary card and paging.</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                  <div style="min-width:120px;padding:10px 12px;border:1px solid rgba(47,127,116,0.16);border-radius:12px;background:#f7fffc;">
                    <div style="font-size:0.72rem;font-weight:800;color:#7aa89f;text-transform:uppercase;letter-spacing:0.03em;">Orders</div>
                    <div id="restaurantHistoryCount" style="font-size:1.2rem;font-weight:800;color:#2f7f74;">0</div>
                  </div>
                  <div style="min-width:140px;padding:10px 12px;border:1px solid rgba(47,127,116,0.16);border-radius:12px;background:#f7fffc;">
                    <div style="font-size:0.72rem;font-weight:800;color:#7aa89f;text-transform:uppercase;letter-spacing:0.03em;">Cashflow</div>
                    <div id="restaurantHistoryCashflow" style="font-size:1.2rem;font-weight:800;color:#2f7f74;">PHP 0.00</div>
                  </div>
                </div>
              </div>
              <div class="table-scroll">
                <table id="restTxnTable">
                  <thead><tr><th>Time</th><th>Guest</th><th>Invoice</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                  <tbody id="restTxnBody"></tbody>
                </table>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px;">
                <span id="restaurantHistoryPageInfo" style="font-size:0.88rem;color:#64748b;">Page 1</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button id="restaurantHistoryPrev" class="btn" style="background:#fff;border:1px solid rgba(47,127,116,0.16);color:#2f7f74;">Previous</button>
                  <button id="restaurantHistoryNext" class="btn" style="background:#fff;border:1px solid rgba(47,127,116,0.16);color:#2f7f74;">Next</button>
                </div>
              </div>
            </div>

            <div class="panel-card" style="border:1px solid rgba(23,63,149,0.16);box-shadow:0 10px 24px rgba(23,63,149,0.08);">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;border-bottom:2px solid #173f95;padding-bottom:10px;margin-bottom:12px;">
                <div>
                  <h3 style="margin:0;color:#173f95;">🏨 Room Booking Transactions</h3>
                  <p class="hint" style="margin:6px 0 0;">Room bookings separated from restaurant activity with their own paging.</p>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                  <div style="min-width:120px;padding:10px 12px;border:1px solid rgba(23,63,149,0.16);border-radius:12px;background:#f8fbff;">
                    <div style="font-size:0.72rem;font-weight:800;color:#7f93be;text-transform:uppercase;letter-spacing:0.03em;">Bookings</div>
                    <div id="roomHistoryCount" style="font-size:1.2rem;font-weight:800;color:#173f95;">0</div>
                  </div>
                  <div style="min-width:140px;padding:10px 12px;border:1px solid rgba(23,63,149,0.16);border-radius:12px;background:#f8fbff;">
                    <div style="font-size:0.72rem;font-weight:800;color:#7f93be;text-transform:uppercase;letter-spacing:0.03em;">Cashflow</div>
                    <div id="roomHistoryCashflow" style="font-size:1.2rem;font-weight:800;color:#173f95;">PHP 0.00</div>
                  </div>
                </div>
              </div>
              <div class="table-scroll">
                <table id="roomTxnTable">
                  <thead><tr><th>Time</th><th>Guest</th><th>Reservation</th><th>Rooms</th><th>Amount</th><th>Status</th></tr></thead>
                  <tbody id="roomTxnBody"></tbody>
                </table>
              </div>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px;">
                <span id="roomHistoryPageInfo" style="font-size:0.88rem;color:#64748b;">Page 1</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button id="roomHistoryPrev" class="btn" style="background:#fff;border:1px solid rgba(23,63,149,0.16);color:#173f95;">Previous</button>
                  <button id="roomHistoryNext" class="btn" style="background:#fff;border:1px solid rgba(23,63,149,0.16);color:#173f95;">Next</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section id="view-reservations" class="panel-view active">
        <div class="metric-grid">
          <div class="metric"><h4>Pending Reservations</h4><p id="metricPendingReservations">0</p></div>
        </div>

        <div class="panel-grid">
          <div class="panel-card">
            <h3>Pending Reservation Requests</h3>
            <p class="hint" style="margin-bottom: 12px;">Review and approve or reject pending reservations. Guests will be notified of your decision.</p>
            <div id="reservationsContainer" style="display: grid; gap: 16px; max-height: 70vh; overflow-y: auto; padding-right: 8px;">
              <div style="text-align: center; color: #999; padding: 40px 20px;">No pending reservations</div>
            </div>
          </div>
        </div>
      </section>

      <section id="view-frontdesk" class="panel-view">
        <div class="ops-grid">
          <div class="ops-card">
            <h3>Check-in / Check-out</h3>
            <p>Select a reservation and process room status.</p>
            <select id="frontdeskReservationSelect"></select>
            <div class="ops-actions">
              <button id="btnFrontdeskCheckin" class="btn primary">Check-in</button>
              <button id="btnFrontdeskCheckout" class="btn danger">Check-out</button>
            </div>
          </div>

          <div class="ops-card">
            <h3>Room Status</h3>
            <p>Update the cleaning/occupancy state of a room.</p>
            <select id="frontdeskRoomSelect"></select>
            <select id="frontdeskRoomStatusSelect">
              <option value="available">Available</option>
              <option value="occupied">Occupied</option>
              <option value="vacant_clean">Vacant & Clean</option>
              <option value="dirty">Dirty</option>
              <option value="maintenance">Maintenance</option>
            </select>
            <button id="btnFrontdeskRoomUpdate" class="btn primary">Update Status</button>
          </div>

          <div class="ops-card">
            <h3>Guest Services</h3>
            <p>Send service requests for a room to operations.</p>
            <input id="frontdeskServiceRoom" type="text" placeholder="Room number">
            <select id="frontdeskServiceType">
              <option value="housekeeping">Housekeeping</option>
              <option value="laundry">Laundry</option>
              <option value="maintenance">Maintenance</option>
              <option value="restaurant">Restaurant Follow-up</option>
            </select>
            <button id="btnFrontdeskServiceRequest" class="btn teal">Request Service</button>
          </div>
          <div class="ops-card" style="min-width:320px;">
            <h3>Service Requests Queue</h3>
            <p>Approve, start, or complete service requests from guests.</p>
            <div class="table-scroll" style="max-height:240px;overflow:auto;">
              <table id="frontdeskServiceRequestsTable">
                <thead><tr><th>Time</th><th>Guest</th><th>Service</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="frontdeskServiceRequestsBody"><tr><td colspan="6" style="text-align:center;color:#999;padding:12px;">No service requests</td></tr></tbody>
              </table>
            </div>
            <div style="margin-top:8px;"><button id="btnRefreshServiceRequests" class="btn">Refresh</button></div>
          </div>
        </div>

        <div class="metric-grid">
          <div class="metric"><h4>Active Reservations</h4><p id="metricReservations">0</p></div>
        </div>

        <div class="panel-grid">
          <div class="panel-card">
            <h3>Active Reservations / Rooms</h3>
            <div class="table-scroll">
              <table id="frontdeskResTable">
                <thead><tr><th>Code</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th></tr></thead>
                <tbody id="frontdeskResBody"></tbody>
              </table>
            </div>
          </div>

          <div class="panel-card">
              <h3>Shared POS Feed (Guest + Front Desk)</h3>
            <div class="table-scroll">
              <table id="cashierPosFeedTable">
                <thead><tr><th>Time</th><th>Source</th><th>Actor</th><th>Reservation</th><th>Items</th><th>Total</th></tr></thead>
                <tbody id="cashierPosFeedBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
    </section>
  </main>

  <div id="loginModal" class="modal">
    <div class="modal-card">
      <h3>Front Desk Login</h3>
      <input id="loginEmail" type="email" placeholder="Email">
      <input id="loginPassword" type="password" placeholder="Password">
      <button id="btnLogin" class="btn primary full">Sign In</button>
      <p class="hint">Front desk access only.</p>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    const embeddedBooking = new URLSearchParams(window.location.search).get('embedded') === '1';

    if (embeddedBooking) {
      document.documentElement.classList.add('embedded-booking');
      document.body.classList.add('embedded-booking');
    }

    const noopStyle = new Proxy({}, {
      get: () => undefined,
      set: () => true,
    });

    const noopList = {
      add() {},
      remove() {},
      toggle() { return false; },
      contains() { return false; },
    };

    const noopElement = new Proxy({}, {
      get(target, prop) {
        if (prop === 'classList') return noopList;
        if (prop === 'style') return noopStyle;
        if (prop === 'dataset') return {};
        if (prop === 'value' || prop === 'textContent' || prop === 'innerHTML' || prop === 'innerText') return '';
        if (prop === 'checked') return false;
        if (prop === 'disabled') return false;
        if (prop === 'length') return 0;
        if (prop === Symbol.toPrimitive) return () => '';
        return () => {};
      },
      set() {
        return true;
      },
    });

    const el = (id) => document.getElementById(id) || noopElement;
    const state = {
      user: null,
      menu: [],
      menuCategories: [],
      menuCategoryGroups: {},
      categories: [],
      posMode: 'booking',
      walkInActive: true,
      selectedMainCategory: 'Foods',
      selectedCategory: 'Meals',
      selectedRoomId: null,
      selectedReservation: null,
      reservations: [],
      frontdeskReservations: [],
      rooms: [],
      restaurantPanel: null,
      cart: [],
      posFeed: [],
      lastReceipt: null,
      currentInvoiceId: null,
      currentInvoice: null,
      lastTransactionId: null,
      historySearch: '',
      historySort: 'desc',
      historyPageSize: 5,
      historyRestaurantPage: 1,
      historyRoomPage: 1,
      historyRestaurantRows: [],
      historyRoomRows: [],
    };

    const ROOM_CATALOG = [
      { room_id: 1, room_number: 101, room_type: 'Family Room', price: 2950, capacity: 5, available: true },
      { room_id: 2, room_number: 103, room_type: 'Executive Suite', price: 1950, capacity: 2, available: true },
      { room_id: 3, room_number: 202, room_type: 'Family Room', price: 2950, capacity: 5, available: true },
      { room_id: 4, room_number: 204, room_type: 'Deluxe Room', price: 1700, capacity: 3, available: true },
      { room_id: 5, room_number: 205, room_type: 'Deluxe Room', price: 1950, capacity: 4, available: true },
      { room_id: 6, room_number: 206, room_type: 'Deluxe Room', price: 1600, capacity: 2, available: true },
      { room_id: 7, room_number: 207, room_type: 'Single Room', price: 800, capacity: 1, available: true },
      { room_id: 8, room_number: 208, room_type: 'Dormitory', price: 2500, capacity: 6, available: true },
      { room_id: 9, room_number: 209, room_type: 'Single Room', price: 1000, capacity: 2, available: true },
      { room_id: 10, room_number: 301, room_type: 'Single Room', price: 1150, capacity: 1, available: true },
    ];

    const POS_CATALOG = [
      { menu_id: 'room-deluxe', name: 'Deluxe Room', category: 'Room', price: 2899 },
      { menu_id: 'room-family', name: 'Family Room', category: 'Room', price: 4199 },
      { menu_id: 'room-suite', name: 'Suite Room', category: 'Room', price: 5499 },

      { menu_id: 'value-fried-chicken-rice', name: 'Fried Chicken with Rice', category: 'Food', price: 150 },
      { menu_id: 'value-shanghai-roll-rice', name: 'Shanghai Roll with Rice', category: 'Food', price: 120 },
      { menu_id: 'value-siomai-rice', name: 'Siomai with Rice', category: 'Food', price: 110 },
      { menu_id: 'value-fried-siomai-rice', name: 'Fried Siomai with Rice', category: 'Food', price: 110 },
      { menu_id: 'value-sinigang-isda-rice', name: 'Sinigang na Isda with Rice', category: 'Food', price: 150 },
      { menu_id: 'value-chicken-teriyaki-rice', name: 'Chicken Teriyaki with Rice', category: 'Food', price: 150 },
      { menu_id: 'pasta-spaghetti', name: 'Spaghetti', category: 'Food', price: 90 },
      { menu_id: 'pasta-spaghetti-chicken', name: 'Spaghetti with Chicken', category: 'Food', price: 150 },
      { menu_id: 'pasta-carbonara-classic', name: 'Carbonara', category: 'Food', price: 90 },
      { menu_id: 'pasta-carbonara-chicken', name: 'Carbonara with Chicken', category: 'Food', price: 160 },
      { menu_id: 'pasta-tuna', name: 'Tuna Pasta', category: 'Food', price: 95 },
      { menu_id: 'pasta-tuna-chicken', name: 'Tuna Pasta with Chicken', category: 'Food', price: 180 },
      { menu_id: 'pasta-spicy-tuna', name: 'Spicy Tuna Pasta', category: 'Food', price: 95 },
      { menu_id: 'pasta-spicy-tuna-chicken', name: 'Spicy Tuna Pasta with Chicken', category: 'Food', price: 180 },
      { menu_id: 'fries-plain', name: 'French Fries', category: 'Food', price: 60 },
      { menu_id: 'fries-with-chicken', name: 'French Fries with Chicken', category: 'Food', price: 140 },
      { menu_id: 'pizza-ham-cheese', name: 'Classic Ham and Cheese Pizza', category: 'Food', price: 150 },
      { menu_id: 'pizza-hawaiian', name: 'Hawaiian Pizza', category: 'Food', price: 180 },
      { menu_id: 'pizza-pepperoni-cheese', name: 'Pepperoni and Cheese Pizza', category: 'Food', price: 220 },
      { menu_id: 'burger-classic-cheese', name: 'Classic Cheese Burger', category: 'Food', price: 75 },
      { menu_id: 'burger-classic-cheese-fries', name: 'Classic Cheese Burger with Fries', category: 'Food', price: 130 },
      { menu_id: 'burger-crispy-chicken', name: 'Crispy Chicken Burger', category: 'Food', price: 95 },
      { menu_id: 'burger-crispy-chicken-fries', name: 'Crispy Chicken Burger with Fries', category: 'Food', price: 150 },
      { menu_id: 'fries-flavored', name: 'Flavored Fries', category: 'Food', price: 75 },
      { menu_id: 'nachos', name: 'Nachos', category: 'Food', price: 150 },
      { menu_id: 'chicken-pops', name: 'Chicken Pops', category: 'Food', price: 100 },
      { menu_id: 'pasta-beefy-spaghetti', name: 'Beefy Spaghetti', category: 'Food', price: 75 },
      { menu_id: 'pasta-beefy-spaghetti-pops', name: 'Beefy Spaghetti with Chicken Pops', category: 'Food', price: 120 },
      { menu_id: 'pasta-beefy-carbonara', name: 'Beefy Carbonara', category: 'Food', price: 75 },
      { menu_id: 'pasta-beefy-carbonara-pops', name: 'Beefy Carbonara with Chicken Pops', category: 'Food', price: 120 },
      { menu_id: 'pasta-hot-tuna', name: 'Spicy Hot Tuna Pasta', category: 'Food', price: 120 },
      { menu_id: 'pasta-hot-tuna-pops', name: 'Spicy Hot Tuna Pasta with Chicken Pops', category: 'Food', price: 180 },

      { menu_id: 'drink-coke-royal-sprite', name: 'Coke / Royal / Sprite', category: 'Drink', price: 25 },
      { menu_id: 'drink-dm-juice', name: 'DM Juice', category: 'Drink', price: 45 },
      { menu_id: 'drink-sanmig-light-apple', name: 'San Mig Light / Apple', category: 'Drink', price: 60 },
      { menu_id: 'drink-redhorse-500', name: 'Red Horse (500ml)', category: 'Drink', price: 65 },
      { menu_id: 'drink-redhorse-1l', name: 'Red Horse (1 Liter)', category: 'Drink', price: 120 },
      { menu_id: 'drink-smb-small', name: 'SMB (Small)', category: 'Drink', price: 65 },
      { menu_id: 'coffee-hot-americano', name: 'Hot Americano', category: 'Drink', price: 50 },
      { menu_id: 'coffee-hot-hazelnut', name: 'Hot Hazelnut', category: 'Drink', price: 65 },
      { menu_id: 'coffee-hot-almond', name: 'Hot Almond', category: 'Drink', price: 65 },
      { menu_id: 'coffee-hot-cafe-latte', name: 'Hot Cafe Latte', category: 'Drink', price: 90 },
      { menu_id: 'coffee-hot-spanish-latte', name: 'Hot Spanish Latte', category: 'Drink', price: 95 },
      { menu_id: 'coffee-iced-americano', name: 'Iced Americano', category: 'Drink', price: 65 },
      { menu_id: 'coffee-iced-hazelnut', name: 'Iced Hazelnut', category: 'Drink', price: 70 },
      { menu_id: 'coffee-iced-almond', name: 'Iced Almond Coffee', category: 'Drink', price: 75 },
      { menu_id: 'coffee-iced-latte', name: 'Iced Latte', category: 'Drink', price: 90 },
      { menu_id: 'coffee-iced-spanish-latte', name: 'Iced Spanish Latte', category: 'Drink', price: 95 },
      { menu_id: 'coffee-crunchy-peanut-latte', name: 'Crunchy Peanut Latte', category: 'Drink', price: 120 },
      { menu_id: 'coffee-nutella-latte', name: 'Nutella Latte', category: 'Drink', price: 120 },
      { menu_id: 'coffee-mocha-latte', name: 'Mocha Latte', category: 'Drink', price: 120 },
      { menu_id: 'frappe-oreo', name: 'Oreo Frappuccino', category: 'Drink', price: 140 },
      { menu_id: 'frappe-mocha', name: 'Mocha Frappuccino', category: 'Drink', price: 140 },
      { menu_id: 'frappe-espresso', name: 'Espresso Frappuccino', category: 'Drink', price: 140 },
      { menu_id: 'milk-milo-saurus', name: 'Milo Saurus', category: 'Drink', price: 95 },
      { menu_id: 'milk-milky-oreo', name: 'Milky Oreo', category: 'Drink', price: 95 },
      { menu_id: 'milk-mango-latte', name: 'Mango Latte', category: 'Drink', price: 95 },
      { menu_id: 'milk-strawberry-latte', name: 'Strawberry Latte', category: 'Drink', price: 95 },
      { menu_id: 'milk-blueberry-latte', name: 'Blueberry Latte', category: 'Drink', price: 95 },
      { menu_id: 'matcha-latte', name: 'Matcha Latte (Cold/Hot)', category: 'Drink', price: 95 },
      { menu_id: 'matcha-sweet', name: 'Sweet Matcha (Cold/Hot)', category: 'Drink', price: 95 },
      { menu_id: 'matcha-dirty', name: 'Dirty Matcha (Cold/Hot)', category: 'Drink', price: 95 },

      { menu_id: 'svc-housekeeping', name: 'Housekeeping', category: 'Service', price: 0 },
      { menu_id: 'svc-laundry', name: 'Laundry Service', category: 'Service', price: 120 },
      { menu_id: 'svc-airport', name: 'Airport Transfer', category: 'Service', price: 850 },
      { menu_id: 'svc-spa', name: 'In-room Spa', category: 'Service', price: 1299 },
    ];

    function fallbackMenuRows() {
      return POS_CATALOG.filter((item) => {
        const category = String(item.category || '').toLowerCase();
        return category === 'food' || category === 'drink';
      }).map((item) => ({
        ...item,
        category: item.category === 'Drink' ? 'Drink' : 'Food',
        category_name: item.category === 'Drink' ? 'Drink' : 'Food',
      }));
    }

    function fallbackRoomRows() {
      return ROOM_CATALOG.map((room) => ({
        ...room,
        status: room.status || 'available',
        is_available: 1,
        category_name: room.room_type,
      }));
    }

    function toast(msg) {
      el('toast').textContent = msg;
      el('toast').classList.add('show');
      setTimeout(() => el('toast').classList.remove('show'), 2400);
    }

    function money(v) {
      return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(v || 0));
    }

    function flattenMenuCategoryNames(rows) {
      const names = [];
      const addName = (value) => {
        const name = String(value || '').trim();
        if (name && !names.includes(name)) {
          names.push(name);
        }
      };

      (rows || []).forEach((row) => {
        if (Array.isArray(row.children) && row.children.length > 0) {
          row.children.forEach((child) => addName(child.name));
          return;
        }
        addName(row.name);
      });

      return names;
    }

    function buildMenuCategoryGroups(rows) {
      const groups = { Foods: [], Drinks: [] };
      const addToGroup = (groupName, categoryName) => {
        const group = String(groupName || '').trim();
        const category = String(categoryName || '').trim();
        if (!groups[group] || !category || groups[group].includes(category)) {
          return;
        }
        groups[group].push(category);
      };

      (rows || []).forEach((row) => {
        if (Array.isArray(row.children) && row.children.length > 0) {
          const parentName = String(row.name || '').trim();
          row.children.forEach((child) => addToGroup(parentName, child.name));
          return;
        }

        const name = String(row.name || '').trim();
        if (!name) {
          return;
        }

        const lowered = name.toLowerCase();
        const target = lowered.includes('drink') || lowered.includes('coffee') || lowered.includes('tea') || lowered.includes('milk') || lowered.includes('matcha') || lowered.includes('frappe') || lowered.includes('juice') || lowered.includes('beer')
          ? 'Drinks'
          : 'Foods';
        addToGroup(target, name);
      });

      return groups;
    }

    function currentMenuSubcategories(mainCategory) {
      const categories = state.menuCategoryGroups[mainCategory] || [];
      return Array.from(new Set(categories)).filter(Boolean);
    }

    function posGroupForItem(item) {
      const id = String(item?.menu_id || '').toLowerCase();
      const category = String(item?.category || item?.category_name || '').toLowerCase();
      if (item?.category || item?.category_name) return item.category || item.category_name;
      if (category === 'room') return 'Room';
      if (category === 'service') return 'Service';
      if (id.startsWith('value-')) return 'Meals';
      if (id.startsWith('pizza-')) return 'Pizza';
      if (id.startsWith('burger-')) return 'Burgers';
      if (id.startsWith('fries-') || id === 'nachos' || id === 'chicken-pops') return 'Fries';
      if (id.startsWith('pasta-')) return 'Pasta';
      if (id.startsWith('coffee-')) return 'Coffee';
      if (id.startsWith('frappe-')) return 'Frappe';
      if (id.startsWith('milk-')) return 'Milk Series';
      if (id.startsWith('matcha-')) return 'Matcha';
      if (id.startsWith('drink-')) return 'Drinks';
      if (category === 'drink') return 'Drinks';
      return category === 'food' ? 'Meals' : 'Other';
    }

    function menuImageFor(item) {
      if (item.image_url) return item.image_url;
      const group = String(posGroupForItem(item)).toLowerCase();
      if (group === 'pizza') return '/img/family.jpg';
      if (group === 'burgers') return '/img/de%20luxe.jpg';
      if (group === 'drinks' || group === 'coffee' || group === 'frappe' || group === 'milk series' || group === 'matcha') {
        return '/img/de%20luxe.jpg';
      }
      if (group === 'fries') return '/img/single.jpg';
      if (group === 'pasta') return '/img/family.jpg';
      return '/img/single.jpg';
    }

    function roomImageFor(room) {
      if (room.image_url) return room.image_url;
      const type = String(room.category_name || room.room_type || '').toLowerCase();
      if (type.includes('suite')) return '/img/executive%20suite.jpg';
      if (type.includes('family')) return '/img/family.jpg';
      if (type.includes('deluxe')) return '/img/de%20luxe.jpg';
      if (type.includes('dorm')) return '/img/dormitory.jpg';
      return '/img/single.jpg';
    }

    async function api(path, opts = {}) {
      const res = await fetch(path, {
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        ...opts,
      });

      const data = await res.json().catch(() => ({ success: false, message: 'Invalid response.' }));
      if (!res.ok || data.success === false) throw new Error(data.message || 'Request failed.');
      return data;
    }

    function showRouteLoading(message) {
      let overlay = document.getElementById('routeLoadingOverlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'routeLoadingOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:5000;display:none;align-items:center;justify-content:center;background:rgba(9,22,46,0.68);backdrop-filter:blur(4px);padding:20px;';
        overlay.innerHTML = '<div style="width:min(360px,100%);background:#fff;border-radius:18px;padding:26px 22px;text-align:center;box-shadow:0 24px 48px rgba(0,0,0,0.28);"><div style="width:48px;height:48px;border-radius:50%;border:5px solid #e5e7eb;border-top-color:#173f95;animation:spin 0.9s linear infinite;margin:0 auto 14px;"></div><p data-route-message style="margin:0;font-weight:700;color:#173f95;font-size:1.05rem;">Signing out...</p><p style="margin:6px 0 0;color:#64748b;font-size:0.88rem;">Please wait.</p></div>';
        document.body.appendChild(overlay);
      }
      const messageNode = overlay.querySelector('[data-route-message]');
      if (messageNode) {
        messageNode.textContent = message || 'Signing out...';
      }
      overlay.style.display = 'flex';
    }

// Get unique room categories from catalog
    function getRoomCategories() {
      const categories = new Set(ROOM_CATALOG.map(r => r.room_type));
      return Array.from(categories).sort();
    }

    // Current selected room category filter
    let selectedRoomCategory = 'All';

    function renderRoomGuide() {
      const search = String(el('menuSearch').value || '').toLowerCase();
      // Use all rooms from API; fall back to ROOM_CATALOG if API hasn't loaded yet
      const allRooms = (state.rooms && state.rooms.length > 0)
        ? state.rooms
        : ROOM_CATALOG.map(r => ({ ...r, status: 'available', is_available: 1, category_name: r.room_type }));

      // Collect unique categories from all rooms (not just available)
      const allCategories = [...new Set(allRooms.map(r => r.category_name || r.room_type || 'Other'))].sort((a, b) => String(a).localeCompare(String(b)));

      // Build category tabs
      let categoryTabsHtml = `<button class="cat-pill ${selectedRoomCategory === 'All' ? 'active' : ''}" data-room-cat="All">All</button>`;
      allCategories.forEach(cat => {
        categoryTabsHtml += `<button class="cat-pill ${selectedRoomCategory === cat ? 'active' : ''}" data-room-cat="${cat}">${cat}</button>`;
      });
      el('roomCategoryTabs').innerHTML = categoryTabsHtml;

      // Filter rooms by selected category and search
      const cards = allRooms
        .filter(room => selectedRoomCategory === 'All' || (room.category_name || room.room_type || 'Other') === selectedRoomCategory)
        .filter((room) => {
          if (!search) return true;
          const type = String(room.category_name || room.room_type || '').toLowerCase();
          const number = String(room.room_number || '').toLowerCase();
          const desc = String(room.room_description || room.inclusions || '').toLowerCase();
          return type.includes(search) || number.includes(search) || desc.includes(search);
        })
        .sort((a, b) => {
          const na = String(a.room_number || '').padStart(6, '0');
          const nb = String(b.room_number || '').padStart(6, '0');
          return na.localeCompare(nb);
        });

      if (!cards.length) {
        el('roomGuide').innerHTML = '<p class="hint" style="margin:12px 0;">No rooms found.</p>';
        el('selectedRoomHint').textContent = 'Selected room: none';
        return;
      }

      el('roomGuide').innerHTML = cards.map((room) => {
        const active = Number(state.selectedRoomId) === Number(room.room_id);
        const isAvailable = room.status === 'available' || room.is_available === 1 || room.is_available === true;
        const statusText = isAvailable ? 'Available' : (room.status || 'Occupied');
        const price = room.price || 0;
        const capacity = room.capacity || room.pax || 1;
        const roomLabel = room.category_name || room.room_type || 'Room';
        return `
          <article class="room-guide-card ${active ? 'active' : ''}" data-room-id="${room.room_id}" style="${!isAvailable ? 'opacity:0.65;' : ''}">
            <div class="room-image"><img src="${roomImageFor(room)}" alt="Room ${room.room_number}"></div>
            <h4 class="room-name">${roomLabel}</h4>
            <p class="room-sub">Room ${room.room_number}</p>
            <p class="room-desc">${room.room_description || room.inclusions || room.stay_time_label || 'Room details available.'}</p>
            <div class="room-meta">
              <span class="room-price">${money(price)}</span>
              <span class="room-capacity">${capacity} pax</span>
            </div>
            <span class="room-status-pill ${isAvailable ? 'available' : 'unavailable'}">${statusText}</span>
          </article>
        `;
      }).join('');

      const selected = state.rooms.find((r) => Number(r.room_id) === Number(state.selectedRoomId)) || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));
      const hintText = selected
        ? `Selected room: Room ${selected.room_number} (${selected.category_name || selected.room_type})`
        : 'Selected room: none';
      el('selectedRoomHint').textContent = hintText;
      // Also update the right-panel hint if it exists
      const hintCart = el('selectedRoomHintCart');
      if (hintCart && !selected) {
        hintCart.textContent = 'No room selected yet. Click a room on the left.';
      }
    }

    // Handle category tab clicks for rooms - add to existing event listener
    function handleRoomCategoryClick(cat) {
      selectedRoomCategory = cat;
      renderRoomGuide();
    }

    function applyPosMode(mode) {
      state.posMode = mode === 'orders' ? 'orders' : 'booking';

      if (state.posMode === 'booking') {
        if (state.selectedCategory !== 'Room') {
          state.selectedCategory = 'Room';
        }
      } else {
        if (!state.categories.includes(state.selectedCategory) || state.selectedCategory === 'All') {
          state.selectedCategory = state.categories.find((cat) => cat !== 'All') || 'All';
        }
        state.selectedReservation = null;
      }

      const titleEl = el('posModeTitle');
      const cartTitleEl = el('posCartTitle');
      const cartHintEl = el('posCartHint');
      const bookingInfoEl = el('bookingInfoBlock');
      const searchEl = el('menuSearch');
      const menuSection = el('menuSection');
      const roomSection = el('roomSection');
      
      if (titleEl) {
        titleEl.textContent = state.posMode === 'booking' ? 'Room Booking' : 'Restaurant Offers (Food & Beverages)';
      }
      if (cartTitleEl) {
        cartTitleEl.textContent = state.posMode === 'booking' ? 'My Booking Cart' : 'My Restaurant Cart';
      }
      if (cartHintEl) {
        cartHintEl.textContent = state.posMode === 'booking'
          ? 'Finalize room booking details before checkout.'
          : 'Send your food and beverage order to cashier.';
      }
      if (bookingInfoEl) {
        if (state.posMode === 'booking') {
          bookingInfoEl.classList.add('visible');
        } else {
          bookingInfoEl.classList.remove('visible');
        }
      }
      
      const bookingDetailsSection = el('bookingDetailsSection');
      if (bookingDetailsSection) {
        bookingDetailsSection.style.display = state.posMode === 'booking' ? 'grid' : 'none';
      }

      const bookingCartSummary = el('bookingCartSummary');
      if (bookingCartSummary) {
        bookingCartSummary.style.display = state.posMode === 'booking' ? 'none' : 'grid';
      }

      // Hide table number row in booking mode (not needed for room bookings)
      const tableNumberRow = el('tableNumberRow');
      if (tableNumberRow) {
        tableNumberRow.style.display = state.posMode === 'booking' ? 'none' : 'block';
      }
      
      const customerFields = el('customerFields');
      if (customerFields) {
        customerFields.style.display = state.walkInActive && state.posMode === 'orders' ? 'grid' : 'none';
      }
      if (searchEl) {
        searchEl.placeholder = state.posMode === 'booking' ? 'Search room offers...' : 'Search food and beverage offers...';
      }

      // Show/hide menu and room sections
      if (menuSection) {
        menuSection.style.display = state.posMode === 'booking' ? 'none' : 'contents';
      }
      if (roomSection) {
        roomSection.style.display = state.posMode === 'booking' ? 'block' : 'none';
      }

      // Make room booking full-width by toggling the hero-grid class
      const heroGrid = el('heroGrid');
      if (heroGrid) {
        if (state.posMode === 'booking') {
          heroGrid.classList.add('booking-fullwidth');
          heroGrid.classList.remove('orders-fullwidth');
        } else {
          heroGrid.classList.remove('booking-fullwidth');
          heroGrid.classList.remove('orders-fullwidth');
        }
      }

      if (state.posMode === 'booking') {
        renderRoomGuide();
      } else {
        renderCategoryTabs();
        renderMenuGrid();
      }
      renderSelectedContext();
      updateWalkInUi();
    }

    function toggleWalkIn() {
      state.walkInActive = !state.walkInActive;
      updateWalkInUi();
    }

    function updateWalkInUi() {
      const button = el('btnWalkIn');
      const customerFields = el('customerFields');

      if (button) {
        button.textContent = `Walk-in: ${state.walkInActive ? 'ON' : 'OFF'}`;
        button.className = state.walkInActive ? 'btn teal' : 'btn primary';
      }

      if (customerFields) {
        customerFields.style.display = state.walkInActive ? 'none' : 'grid';
      }

      renderSelectedContext();
    }

    function switchView(name) {
      const targetView = (name === 'booking' || name === 'orders') ? 'pos' : name;
      document.querySelectorAll('.nav-tab').forEach((btn) => btn.classList.toggle('active', btn.dataset.view === name));
      document.querySelectorAll('.panel-view').forEach((view) => view.classList.toggle('active', view.id === `view-${targetView}`));

      if (name === 'booking' || name === 'orders') {
        applyPosMode(name);
      }

      if (name === 'history') {
        loadRecentTransactions().catch(() => {});
      }

      if (name === 'reservations' || name === null) {
        loadPendingReservations().catch(() => {});
      }
    }

    function applyEmbeddedBookingLayout() {
      if (!embeddedBooking) return;

      const header = document.querySelector('.app-header');
      const nav = document.querySelector('.cashier-nav');
      const content = document.querySelector('.cashier-content');
      const shell = document.querySelector('.cashier-shell');
      const panels = document.querySelectorAll('.panel-view');

      if (header) header.style.display = 'none';
      if (nav) nav.style.display = 'none';
      if (shell) {
        shell.style.display = 'block';
        shell.style.minHeight = 'auto';
        shell.style.padding = '0';
        shell.style.margin = '0';
      }
      if (content) {
        content.style.width = '100%';
        content.style.gridColumn = '1 / -1';
        content.style.padding = '0';
      }

      panels.forEach((panel) => {
        if (panel.id !== 'view-pos') {
          panel.style.display = 'none';
        }
      });

      const posView = document.getElementById('view-pos');
      if (posView) {
        posView.style.display = 'block';
        posView.style.margin = '0';
        posView.style.padding = '0';
      }

      const heroGrid = document.getElementById('heroGrid');
      if (heroGrid) {
        heroGrid.style.margin = '0';
        heroGrid.style.padding = '0';
      }

      document.body.style.overflow = 'hidden';
      switchView('booking');
    }

    async function login() {
      try {
        const payload = {
          email: el('loginEmail').value.trim(),
          password: el('loginPassword').value,
        };

        const data = await api('/api/auth.php?action=login', {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        state.user = data.data.user;
        const role = String(state.user.role || '').toLowerCase();
if (role === 'guest') {
          window.location.href = 'guest.php';
          return;
        }
        if (role !== 'staff' && role !== 'front_desk' && role !== 'admin') {
          window.location.href = 'admin.php';
          return;
        }

        el('sessionUser').textContent = `${state.user.name} (${state.user.role})`;
        el('loginModal').classList.remove('open');
        el('loginEmail').value = '';
        el('loginPassword').value = '';
        await bootstrapCashier();
      } catch (err) {
        throw err;
      }
    }

async function checkSession() {
      try {
        const data = await api('/api/auth.php?action=me');
        state.user = data.data.user;
        const role = String(state.user.role || '').toLowerCase();
        if (role === 'guest') {
          window.location.href = 'guest.php';
          return;
        }
        if (role !== 'staff' && role !== 'front_desk' && role !== 'admin') {
          window.location.href = 'admin.php';
          return;
        }

        el('sessionUser').textContent = `${state.user.name} (${state.user.role})`;
        el('loginModal').classList.remove('open');
        await bootstrapCashier();
      } catch {
        el('loginModal').classList.add('open');
      }
    }

    async function bootstrapCashier() {
      try {
        await Promise.all([
          loadMenu(),
          loadReservations(),
          loadFrontdeskReservations(),
          loadRoomStatuses(),
          loadRecentTransactions(),
          loadPosFeed(),
          loadRestaurantPanel(),
          loadPendingReservations(),
        ]);
      } catch (err) {
        console.warn('Some data failed to load:', err);
      }
      try {
        await loadLatestInvoice();
      } catch {
        // Billing not critical
      }
    }

    async function loadMenu() {
      try {
        const [menuData, categoryData] = await Promise.all([
          api('/api/rms.php?action=menu.list'),
          api('/api/rms.php?action=menu_categories.list'),
        ]);

        const rows = Array.isArray(menuData.data.rows) && menuData.data.rows.length > 0
          ? menuData.data.rows
          : fallbackMenuRows();
        state.menu = rows.map((row) => ({
          ...row,
          category: row.category || row.category_name || 'Other',
        }));
        state.menuCategories = Array.isArray(categoryData.data.rows) && categoryData.data.rows.length > 0
          ? categoryData.data.rows
          : [];
        state.menuCategoryGroups = buildMenuCategoryGroups(state.menuCategories);

        const availableFoods = currentMenuSubcategories('Foods');
        const availableDrinks = currentMenuSubcategories('Drinks');
        state.categories = ['Foods', 'Drinks'];

        if (!state.selectedMainCategory || !state.categories.includes(state.selectedMainCategory)) {
          state.selectedMainCategory = availableFoods.length > 0 ? 'Foods' : 'Drinks';
        }

        const liveSubcategories = state.selectedMainCategory === 'Drinks' ? availableDrinks : availableFoods;
        if (!liveSubcategories.includes(state.selectedCategory)) {
          state.selectedCategory = liveSubcategories[0] || 'All';
        }
      } catch (err) {
        state.menu = fallbackMenuRows();
        state.menuCategories = [];
        state.menuCategoryGroups = { Foods: [], Drinks: [] };
        state.categories = ['Foods', 'Drinks'];
        state.selectedMainCategory = 'Foods';
        state.selectedCategory = 'All';
        toast('Loaded local restaurant menu catalog.');
      }
      applyPosMode(state.posMode);
    }

    async function loadReservations() {
      const data = await api('/api/hms.php?action=cashier.reservations&status=checked_in&limit=200');
      state.reservations = data.data.rows || [];
      renderRoomStrip();
    }

async function loadFrontdeskReservations() {
      const data = await api('/api/hms.php?action=cashier.reservations&frontdesk=1&limit=300');
      state.frontdeskReservations = data.data.rows || [];
      renderFrontdeskReservations();
    }

    async function loadRoomStatuses() {
      try {
        const data = await api('/api/hms.php?action=room.statuses');
        state.rooms = Array.isArray(data.data.rows) && data.data.rows.length > 0
          ? data.data.rows
          : fallbackRoomRows();
      } catch (err) {
        state.rooms = fallbackRoomRows();
        console.warn('Using local room catalog because room statuses could not be loaded:', err);
      }
      renderRoomStatusOptions();
    }

    async function loadRestaurantPanel() {
      const data = await api('/api/hms.php?action=restaurant.panel&limit=120');
      state.restaurantPanel = data.data || {};
      renderRestaurantPanel();
    }

    async function loadRecentTransactions() {
      const data = await api('/api/billing.php?action=recent.transactions&limit=100');
      const rows = data.data.rows || [];
      state.historyRestaurantRows = rows;
      // Also load room bookings separately for the dedicated card
      await loadRoomBookings();
      renderHistoryTransactions();
    }

    async function loadPosFeed() {
      const data = await api('/api/reports.php?action=pos.feed&limit=60');
      state.posFeed = data.data.rows || [];
      el('cashierPosFeedBody').innerHTML = state.posFeed.map((r) => `
        <tr>
          <td>${r.created_at || '-'}</td>
          <td>${String(r.source || '-').toUpperCase()}</td>
          <td>${r.actor_name || '-'} (${r.actor_email || '-'})</td>
          <td>${r.reservation_id || '-'}</td>
          <td>${r.items_count || 0}</td>
          <td>${money(r.total || 0)}</td>
        </tr>
      `).join('') || '<tr><td colspan="6">No POS activity yet.</td></tr>';
    }

    async function loadPendingReservations() {
      try {
        const data = await api('/api/hms.php?action=frontdesk.pending.reservations&limit=50');
        const reservations = data.data.reservations || [];
        el('metricPendingReservations').textContent = String(reservations.length);
        renderPendingReservations(reservations);
      } catch (err) {
        toast('Failed to load pending reservations');
        console.error(err);
      }
    }

    function renderPendingReservations(reservations) {
      if (reservations.length === 0) {
        el('reservationsContainer').innerHTML = '<div style="text-align: center; color: #999; padding: 40px 20px;">No pending reservations</div>';
        return;
      }

      el('reservationsContainer').innerHTML = reservations.map((res) => `
        <div class="reservation-card">
          <div class="reservation-header">
            <div>
              <div class="reservation-code">${res.code}</div>
              <div class="reservation-guest">
                <div class="reservation-guest-name">${res.guest.firstName} ${res.guest.lastName}</div>
                <div class="reservation-guest-contact">${res.guest.email}</div>
                <div class="reservation-guest-contact">${res.guest.contactNumber}</div>
              </div>
            </div>
            <span class="reservation-status pending">Pending</span>
          </div>

          <div class="reservation-details">
            <div class="detail-item">
              <div class="detail-label">Check-in</div>
              <div class="detail-value">${res.checkIn}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Check-out</div>
              <div class="detail-value">${res.checkOut}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Rooms</div>
              <div class="detail-value">${res.roomNumbers || 'To be assigned'}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Guests</div>
              <div class="detail-value">${res.adultCount + res.childCount} (${res.adultCount}a, ${res.childCount}c)</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Total Amount</div>
              <div class="detail-value">${money(res.totalAmount)}</div>
            </div>
          </div>

          ${res.specialRequests ? `<div class="reservation-requests"><strong>Special Requests:</strong> ${res.specialRequests}</div>` : ''}

          <div class="reservation-actions">
            <div class="approval-section">
              <label class="approval-label">✓ Approve</label>
              <textarea class="approval-input" data-action="approve" data-res-id="${res.reservationId}" placeholder="Optional note to send to guest..."></textarea>
              <button class="btn primary" data-action="approve-submit" data-res-id="${res.reservationId}">Approve Reservation</button>
            </div>
            <div class="approval-section">
              <label class="approval-label">✗ Decline</label>
              <textarea class="approval-input" data-action="reject" data-res-id="${res.reservationId}" placeholder="Reason for declining (required)..." required></textarea>
              <button class="btn danger" data-action="reject-submit" data-res-id="${res.reservationId}">Reject Reservation</button>
            </div>
          </div>
        </div>
      `).join('');

      // Attach event listeners
      document.querySelectorAll('[data-action="approve-submit"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const resId = Number(btn.dataset.resId || 0);
          const noteArea = document.querySelector(`[data-action="approve"][data-res-id="${resId}"]`);
          const notes = (noteArea?.value || '').trim();

          if (!resId) return;

          try {
            await api('/api/hms.php?action=reservation.approve', {
              method: 'POST',
              body: JSON.stringify({ reservationId: resId, notes }),
            });
            toast('Reservation approved & checked in! Ready for checkout.');
            switchView('frontdesk');

            // Refresh pending + frontdesk + active lists so dropdown/table updates immediately
            await Promise.all([
              loadPendingReservations(),
              loadFrontdeskReservations(),
              loadReservations(),
              loadRoomStatuses(),
            ]);

            // Refresh room dropdown as well (frontdesk UI)
            await loadRoomStatuses();

            // Auto-scroll to and highlight the newly approved reservation
            setTimeout(() => {
              const newResRow = document.querySelector(`#frontdeskResBody tr[data-res-id="${resId}"]`) ||
                Array.from(document.querySelectorAll('#frontdeskResBody tr')).find(tr => String(tr.innerText).includes(String(resId)));

              if (newResRow) {
                newResRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                newResRow.style.backgroundColor = '#d4edda';
                newResRow.style.transition = 'background-color 2s ease-out';
                setTimeout(() => {
                  newResRow.style.backgroundColor = '';
                }, 3000);
              }
            }, 500);
          } catch (err) {
            toast('Failed to approve reservation');
            console.error(err);
          }
        });
      });

      document.querySelectorAll('[data-action="reject-submit"]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const resId = Number(btn.dataset.resId || 0);
          const reasonArea = document.querySelector(`[data-action="reject"][data-res-id="${resId}"]`);
          const reason = (reasonArea?.value || '').trim();

          if (!resId) {
            toast('Reservation ID missing');
            return;
          }
          if (!reason) {
            toast('Please provide a reason for declining');
            return;
          }

          try {
            await api('/api/hms.php?action=reservation.reject', {
              method: 'POST',
              body: JSON.stringify({ reservationId: resId, reason }),
            });
            toast('Reservation declined. Guest notified with reason.');
            await loadPendingReservations();
          } catch (err) {
            toast('Failed to reject reservation');
            console.error(err);
          }
        });
      });
    }

    async function processFrontdeskCheckin() {
      const reservationId = Number(el('frontdeskReservationSelect').value || 0);
      if (!reservationId) {
        toast('Select a reservation first.');
        return;
      }

      await api('/api/hms.php?action=frontdesk.checkin', {
        method: 'POST',
        body: JSON.stringify({ reservationId }),
      });
      toast(`Reservation #${reservationId} checked in.`);
      await Promise.all([loadReservations(), loadFrontdeskReservations(), loadRoomStatuses()]);
    }

    async function processFrontdeskCheckout() {
      const reservationId = Number(el('frontdeskReservationSelect').value || 0);
      if (!reservationId) {
        toast('Select a reservation first.');
        return;
      }

      const selectedReservation = (state.frontdeskReservations || []).find((row) => Number(row.reservation_id) === reservationId) || null;
      const selectedStatus = String(selectedReservation?.status || '').toLowerCase();
      if (selectedStatus !== 'checked_in') {
        toast('Select a checked-in reservation for checkout.');
        return;
      }

      const data = await api('/api/hms.php?action=frontdesk.checkout', {
        method: 'POST',
        body: JSON.stringify({ reservationId }),
      });

      if (data?.data?.invoice && data.data.invoice.invoiceId) {
        state.currentInvoiceId = Number(data.data.invoice.invoiceId);
        el('invoiceIdInput').value = String(state.currentInvoiceId);
        await loadInvoice(state.currentInvoiceId).catch(() => {});
      }
      if (data?.data?.invoice && data.data.invoice.transactionId) {
        state.lastTransactionId = Number(data.data.invoice.transactionId);
      }

      toast(`Reservation #${reservationId} checked out.`);
      await Promise.all([loadReservations(), loadFrontdeskReservations(), loadRoomStatuses(), loadRecentTransactions(), loadRestaurantPanel()]);
    }

    async function updateFrontdeskRoomStatus() {
      const roomId = Number(el('frontdeskRoomSelect').value || 0);
      const status = String(el('frontdeskRoomStatusSelect').value || '').trim();
      if (!roomId || !status) {
        toast('Select room and status.');
        return;
      }

      await api('/api/hms.php?action=room.status.update', {
        method: 'POST',
        body: JSON.stringify({ roomId, status }),
      });
      toast('Room status updated.');
      await loadRoomStatuses();
    }

    async function createFrontdeskServiceRequest() {
      const roomNumber = String(el('frontdeskServiceRoom').value || '').trim();
      const serviceType = String(el('frontdeskServiceType').value || '').trim();
      if (!roomNumber) {
        toast('Enter a room number.');
        return;
      }

      await api('/api/hms.php?action=frontdesk.service.request', {
        method: 'POST',
        body: JSON.stringify({ roomNumber, serviceType }),
      });

      toast(`Service request sent for room ${roomNumber}.`);
      el('frontdeskServiceRoom').value = '';
    }

    // --- Booking service prices UI wiring ---
    (function attachServicePrices() {
      const servicePrices = {
        none: 0.00,
        extra_bed: 250.00,
        extra_pillow: 50.00,
        extra_blanket: 50.00,
        extra_towel: 25.00,
        wake_up_call: 0.00,
        late_checkin_assistance: 100.00
      };

      const sel = document.getElementById('bookingServiceType');
      if (!sel) return;

      // Append price text to options
      Array.from(sel.options).forEach(o => {
        const p = servicePrices[o.value];
        if (p !== undefined) {
          o.textContent = `${o.textContent.trim()} — ₱${p.toFixed(2)}`;
        }
      });

      // Optionally show selected price somewhere (toast on change)
      const helper = document.getElementById('bookingServicePrice');
      const syncHelper = () => {
        const p = servicePrices[sel.value];
        if (helper) helper.textContent = `Price: ₱${Number(p || 0).toFixed(2)}`;
      };

      syncHelper();
      sel.addEventListener('change', () => {
        syncHelper();
      });
    })();

    function renderCategoryTabs() {
      if (state.posMode !== 'orders') {
        el('categoryTabs').innerHTML = '<button class="cat-pill active">Room</button>';
        return;
      }

      const mainCategories = ['Foods', 'Drinks'];
      const subcategories = currentMenuSubcategories(state.selectedMainCategory);
      const safeSubcategories = subcategories.length > 0 ? subcategories : ['All'];

      el('categoryTabs').innerHTML = `
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
          ${mainCategories.map((cat) => `<button class="cat-pill ${cat === state.selectedMainCategory ? 'active' : ''}" data-main-cat="${cat}">${cat}</button>`).join('')}
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
          ${safeSubcategories.map((cat) => `<button class="cat-pill ${cat === state.selectedCategory ? 'active' : ''}" data-cat="${cat}">${cat}</button>`).join('')}
        </div>
      `;
    }

    function handleMainCategoryClick(mainCategory) {
      if (!mainCategory) {
        return;
      }

      state.selectedMainCategory = mainCategory;
      const subcategories = currentMenuSubcategories(mainCategory);
      state.selectedCategory = subcategories[0] || 'All';
      renderCategoryTabs();
      renderMenuGrid();
    }

    function renderMenuGrid() {
      const search = String(el('menuSearch').value || '').toLowerCase();
      const subcategories = currentMenuSubcategories(state.selectedMainCategory);
      const filtered = state.menu.filter((m) => {
        const group = posGroupForItem(m);
        const inMain = subcategories.length === 0 || subcategories.includes(group);
        const inCategory = state.selectedCategory === 'All' || group === state.selectedCategory;
        const inSearch = search === '' || String(m.name).toLowerCase().includes(search) || group.toLowerCase().includes(search);
        return inMain && inCategory && inSearch;
      });

      el('menuGrid').innerHTML = filtered.map((m) => `
        <article class="menu-card" data-menu-id="${m.menu_id}">
          <div class="menu-thumb"><img src="${menuImageFor(m)}" alt="${m.name}"></div>
          <strong>${m.name}</strong>
          <div class="menu-meta"><span>${posGroupForItem(m)}</span><span>${money(m.price)}</span></div>
        </article>
      `).join('') || '<p style="margin:0;color:#8b8b8b;">No menu items found.</p>';
    }

    function renderRoomStrip() {
      const pills = ['<button class="room-pill ' + (state.selectedReservation === null ? 'active' : '') + '" data-room-mode="walkin">Walk-in</button>'];
      state.reservations.forEach((r) => {
        const active = state.selectedReservation && Number(state.selectedReservation.reservation_id) === Number(r.reservation_id);
        pills.push(`<button class="room-pill ${active ? 'active' : ''}" data-res-id="${r.reservation_id}">${r.room_numbers || 'Room'} - ${r.guest_name}</button>`);
      });
      el('roomStrip').innerHTML = pills.join('');
      renderSelectedContext();
    }

    function renderSelectedContext() {
      if (state.walkInActive) {
        el('selectedContext').textContent = state.posMode === 'booking' ? 'Walk-in booking' : 'Walk-in restaurant order';
        return;
      }

      if (state.posMode === 'booking') {
        const selected = state.rooms.find((r) => Number(r.room_id) === Number(state.selectedRoomId)) || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));
        el('selectedContext').textContent = selected ? `Room ${selected.room_number} (${selected.room_type})` : 'No room selected';
        return;
      }

      if (state.posMode === 'orders') {
        el('selectedContext').textContent = 'Named restaurant order';
        return;
      }

      el('selectedContext').textContent = 'Walk-in customer';
    }

    function syncBookingCartFromSelectedRoom() {
      if (state.posMode !== 'booking') {
        return;
      }

      const selected = state.rooms.find((r) => Number(r.room_id) === Number(state.selectedRoomId)) || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));
      if (!selected) {
        return;
      }

      state.cart = [{
        menu_id: `room-${selected.room_id}`,
        name: `${selected.category_name || selected.room_type} (Room ${selected.room_number})`,
        category: 'Room',
        price: Number(selected.price || 0),
        quantity: 1,
      }];

      // Update the right-panel selected room hint
      const hintCart = el('selectedRoomHintCart');
      if (hintCart) {
        hintCart.textContent = `Selected: Room ${selected.room_number} — ${selected.category_name || selected.room_type} · ${money(selected.price || 0)}`;
      }

      renderCart();
    }

    function renderRoomStatusOptions() {
      el('frontdeskRoomSelect').innerHTML = state.rooms.map((room) => {
        const roomNumber = room.room_number || `Room #${room.room_id}`;
        const roomType = room.room_type || 'Room';
        const currentStatus = String(room.status || 'unknown').toUpperCase();
        return `<option value="${room.room_id}">${roomNumber} (${roomType}) - ${currentStatus}</option>`;
      }).join('') || '<option value="">No rooms available</option>';
    }

    function renderRestaurantPanel() {
      const panel = state.restaurantPanel || {};
      const summary = panel.summary || {};
      const rows = Array.isArray(panel.rows) ? panel.rows : [];
      const topItems = Array.isArray(panel.topItems) ? panel.topItems : [];

      el('restMetricOrders').textContent = String(summary.totalOrders || 0);
      el('restMetricSales').textContent = money(summary.totalSales || 0);
      el('restMetricAvg').textContent = money(summary.averageTicket || 0);
      el('restMetricPending').textContent = String(summary.pendingOrders || 0);

      el('restaurantOrderList').innerHTML = rows.map((row) => `
        <article class="restaurant-item">
          <div class="restaurant-item-head">
            <strong>${row.guestName || 'Walk-in'}</strong>
            <span class="status-pill ${String(row.status || 'pending').toLowerCase()}">${String(row.status || 'pending').toUpperCase()}</span>
          </div>
          <div class="restaurant-item-meta">
            <span>#${row.requestId || '-'}</span>
            <span>${row.createdAt || '-'}</span>
            <span>${row.reservationLabel || 'Walk-in'}</span>
          </div>
          <div class="restaurant-item-meta">
            <span>${row.itemsCount || 0} items</span>
            <span>${money(row.total || 0)}</span>
            <span>${row.itemPreview || '-'}</span>
          </div>
        </article>
      `).join('') || '<p style="margin:0;color:#8b8b8b;">No restaurant orders yet.</p>';

      el('restaurantTopItemsBody').innerHTML = topItems.map((item) => `
        <tr>
          <td>${item.name || '-'}</td>
          <td>${item.quantity || 0}</td>
        </tr>
      `).join('') || '<tr><td colspan="2">No top-selling items yet.</td></tr>';
    }

    function openFoodPos() {
      state.selectedCategory = state.categories.find((cat) => cat !== 'All') || 'Meals';
      switchView('orders');
    }

    function addToCart(menuId) {
      const menuItem = state.menu.find((m) => String(m.menu_id) === String(menuId));
      if (!menuItem) return;

      const existing = state.cart.find((c) => String(c.menu_id) === String(menuId));
      if (existing) {
        existing.quantity += 1;
      } else {
        state.cart.push({
          menu_id: String(menuItem.menu_id),
          name: menuItem.name,
          category: menuItem.category || 'Other',
          price: Number(menuItem.price || 0),
          quantity: 1,
        });
      }

      renderCart();
    }

    function updateQty(menuId, diff) {
      const item = state.cart.find((c) => String(c.menu_id) === String(menuId));
      if (!item) return;
      item.quantity = Math.max(0, item.quantity + diff);
      if (item.quantity === 0) {
        state.cart = state.cart.filter((c) => String(c.menu_id) !== String(menuId));
      }
      renderCart();
    }

    function renderCart() {
      if (state.cart.length === 0) {
        el('orderLines').innerHTML = '<p style="color:#8e8e8e; margin:0;">No item in cart yet.</p>';
        el('itemsCount').textContent = '0';
        el('subtotal').textContent = money(0);
        el('orderTotal').textContent = money(0);
        return;
      }

      el('orderLines').innerHTML = state.cart.map((item) => `
        <div class="order-line">
          <div>
            <strong>${item.name}</strong>
            <div style="font-size:0.85rem;color:#8b542f;">${money(item.price)} each</div>
          </div>
          <div class="qty-box">
            <button class="qty-btn" data-qty="-1" data-menu-id="${item.menu_id}">-</button>
            <span>${item.quantity}</span>
            <button class="qty-btn" data-qty="1" data-menu-id="${item.menu_id}">+</button>
          </div>
        </div>
      `).join('');

      const total = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const qty = state.cart.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
      el('itemsCount').textContent = String(qty);
      el('subtotal').textContent = money(total);
      el('orderTotal').textContent = money(total);
    }

    function renderBillingInvoice(inv) {
      state.currentInvoice = inv;
      if (!inv) {
        state.currentInvoiceId = null;
        el('billingMetricInvoiceNo').textContent = '--';
        el('billingMetricInvoiceLabel').textContent = 'Waiting for invoice';
        el('billingMetricDue').textContent = money(0);
        el('billingMetricGuest').textContent = 'Guest not loaded';
        el('billingMetricBalance').textContent = money(0);
        el('billingMetricPaid').textContent = `Paid ${money(0)}`;
        el('billingMetricStatus').textContent = 'UNPAID';
        el('billingMetricUpdated').textContent = 'Latest invoice not loaded';
        el('billingAutoLabel').textContent = 'Auto load ready';
        el('billingAutoLabel').className = 'status-pill unpaid';
        el('billingGuestName').textContent = '--';
        el('billingReservation').textContent = '--';
        el('billingInvoiceNo').textContent = '--';
        el('billingInvoiceDate').textContent = '--';
        el('billingStay').textContent = '--';
        el('billingStatus').textContent = 'UNPAID';
        el('billingBalanceBadge').textContent = `${money(0)} balance`;
        el('billingBalanceBadge').className = 'status-pill unpaid';
        el('invoiceSummary').innerHTML = '';
        el('invoiceItemsBody').innerHTML = '<tr><td colspan="5">No invoice selected.</td></tr>';
        el('invoicePaymentsBody').innerHTML = '<tr><td colspan="5">No payment history.</td></tr>';
        if (el('payAmount')) {
          el('payAmount').value = '';
        }
        return;
      }

      const breakdown = inv.breakdown || {};
      const grandTotal = Number(breakdown.grandTotal || 0);
      const paidTotal = Number(breakdown.paidTotal || 0);
      const balance = Number(breakdown.balance ?? Math.max(0, grandTotal - paidTotal));
      const status = String(inv.status || 'unpaid').toLowerCase();

      el('billingMetricInvoiceNo').textContent = inv.invoiceNo || `#${inv.invoiceId}`;
      el('billingMetricInvoiceLabel').textContent = `Invoice #${inv.invoiceId}`;
      el('billingMetricDue').textContent = money(grandTotal);
      el('billingMetricGuest').textContent = inv.guestName || 'Walk-in';
      el('billingMetricBalance').textContent = money(balance);
      el('billingMetricPaid').textContent = `Paid ${money(paidTotal)}`;
      el('billingMetricStatus').textContent = status.toUpperCase();
      el('billingMetricUpdated').textContent = `Loaded ${new Date().toLocaleString()}`;
      el('billingAutoLabel').textContent = status === 'paid' ? 'Paid invoice' : balance > 0 ? 'Open balance' : 'Invoice loaded';
      el('billingAutoLabel').className = `status-pill ${status === 'paid' ? 'paid' : balance > 0 ? 'partial' : 'unpaid'}`;

      el('billingGuestName').textContent = inv.guestName || 'Walk-in';
      el('billingReservation').textContent = inv.reservationCode || inv.reservationId || '--';
      el('billingInvoiceNo').textContent = inv.invoiceNo || `#${inv.invoiceId}`;
      el('billingInvoiceDate').textContent = inv.invoiceDate || new Date().toLocaleString();
      el('billingStay').textContent = inv.roomNumbers || inv.reservationLabel || 'Walk-in';
      el('billingStatus').textContent = status.toUpperCase();

      el('billingBalanceBadge').textContent = `${money(balance)} balance`;
      el('billingBalanceBadge').className = `status-pill ${status === 'paid' ? 'paid' : balance > 0 ? 'partial' : 'unpaid'}`;

      const summaryRows = [
        ['Subtotal', money(breakdown.subtotal || 0)],
        ['Tax', money(breakdown.tax || 0)],
        ['Service Charge', money(breakdown.serviceCharge || 0)],
        ['Discount', money(breakdown.discount || 0)],
        ['Paid Total', money(paidTotal)],
        ['Grand Total', money(grandTotal)],
      ];
      el('invoiceSummary').innerHTML = summaryRows.map(([label, value]) => `<div class="summary-item"><strong>${label}</strong>${value}</div>`).join('');

      const items = Array.isArray(inv.items) ? inv.items : [];
      el('invoiceItemsBody').innerHTML = items.map((it) => `
        <tr>
          <td>${it.line_type || '-'}</td>
          <td>${it.description || '-'}</td>
          <td>${it.quantity || 0}</td>
          <td>${money(it.unit_price || 0)}</td>
          <td>${money(it.line_total || 0)}</td>
        </tr>
      `).join('') || '<tr><td colspan="5">No invoice items.</td></tr>';

      const payments = Array.isArray(inv.payments) ? inv.payments : [];
      el('invoicePaymentsBody').innerHTML = payments.map((payment) => `
        <tr>
          <td>${payment.paid_at || '-'}</td>
          <td>${String(payment.payment_method || '-').toUpperCase()}</td>
          <td>${payment.provider_reference || '-'}</td>
          <td>${money(payment.amount || 0)}</td>
          <td><span class="status-pill ${String(payment.status || 'pending').toLowerCase()}">${String(payment.status || 'pending').toUpperCase()}</span></td>
        </tr>
      `).join('') || '<tr><td colspan="5">No payment history.</td></tr>';

      if (el('payAmount')) {
        el('payAmount').value = String(balance > 0 ? balance.toFixed(2) : grandTotal.toFixed(2));
      }
      if (el('payReference')) {
        el('payReference').value = inv.invoiceNo || '';
      }
    }

    function renderReceipt(receipt) {
      if (!receipt) {
        el('receiptPanel').classList.remove('open');
        el('receiptPanel').setAttribute('aria-hidden', 'true');
        return;
      }

      el('receiptPanel').classList.add('open');
      el('receiptPanel').setAttribute('aria-hidden', 'false');
      const guestName = receipt.guestName || (state.selectedReservation ? state.selectedReservation.guest_name : 'Walk-in Customer');
      const guestEmail = receipt.guestEmail || '';
      const guestPhone = receipt.guestPhone || '';
      const reservationText = receipt.reservationId || (state.selectedReservation ? state.selectedReservation.reservation_code : 'Walk-in');
      const tableNumber = receipt.tableNumber || String(el('tableNumber').value || '').trim() || 'Walk-in';
      const receiptDate = receipt.createdAt || new Date().toLocaleString();

      let customerBlock = guestName;
      if (guestEmail) customerBlock += `\n${guestEmail}`;
      if (guestPhone) customerBlock += `\n${guestPhone}`;
      el('receiptBillTo').textContent = customerBlock;
      el('receiptShipTo').textContent = state.selectedReservation
        ? `${state.selectedReservation.room_numbers || 'Room'}\n${state.selectedReservation.reservation_code}`
        : `Table ${tableNumber}`;

      el('receiptInfoValues').innerHTML = `
        <div class="receipt-value-row"><strong>No.</strong><span>${receipt.requestId}</span></div>
        <div class="receipt-value-row"><strong>Date</strong><span>${receiptDate}</span></div>
        <div class="receipt-value-row"><strong>Ref</strong><span>${reservationText}</span></div>
        <div class="receipt-value-row"><strong>Table</strong><span>${tableNumber}</span></div>
        <div class="receipt-value-row"><strong>Type</strong><span>${state.selectedReservation ? 'Room Service' : 'Restaurant'}</span></div>
      `;

      el('receiptBody').innerHTML = receipt.items.map((item) => `
        <tr>
          <td>${item.quantity}</td>
          <td>${item.name}</td>
          <td>${money(item.unitPrice)}</td>
          <td>${money(item.quantity * item.unitPrice)}</td>
        </tr>
      `).join('');

      const subtotal = receipt.items.reduce((sum, item) => sum + (Number(item.unitPrice) * Number(item.quantity)), 0);
      const tax = receipt.tax || Number((subtotal * 0.0625).toFixed(2));
      const total = Number(receipt.total || subtotal + tax);

      el('receiptBigTotal').textContent = money(total);
      el('receiptTotals').innerHTML = `
        <div class="receipt-value-row"><strong>Items</strong><span>${receipt.items.length}</span></div>
        <div class="receipt-value-row"><strong>Subtotal</strong><span>${money(subtotal)}</span></div>
        <div class="receipt-value-row"><strong>Sales Tax</strong><span>${money(tax)}</span></div>
        <div class="receipt-value-row"><strong>Total</strong><span>${money(total)}</span></div>
        <div class="receipt-value-row"><strong>Balance</strong><span>${money(total)}</span></div>
      `;

      el('receiptPaymentInstructions').textContent = receipt.notes
        ? `Note: ${receipt.notes}`
        : 'Payment settled at cashier counter.';
    }

    function openProcessingModal(message) {
      el('processingPanel').classList.add('open');
      el('processingPanel').setAttribute('aria-hidden', 'false');
      const card = el('processingPanel').querySelector('.processing-card p');
      if (card) {
        card.textContent = message;
      }
    }

    function closeProcessingModal() {
      el('processingPanel').classList.remove('open');
      el('processingPanel').setAttribute('aria-hidden', 'true');
    }

    function openReceiptPdf(receipt) {
      if (!receipt) return;
      const params = new URLSearchParams();
      params.set('action', 'pos.receipt.pdf');
      params.set('requestId', String(receipt.requestId));
      window.open(`/api/print.php?${params.toString()}`, '_blank', 'noopener');
    }

    function exportReceiptCsv(receipt) {
      if (!receipt) return;
      const rows = [
        ['Receipt No', `POS-${receipt.requestId}`],
        ['Created At', receipt.createdAt || ''],
        ['Reservation', receipt.reservationId || 'Walk-in'],
        ['Notes', receipt.notes || ''],
        ['Item', 'Category', 'Qty', 'Unit Price', 'Line Total'],
        ...receipt.items.map((item) => [item.name, item.category || '', item.quantity, item.unitPrice, item.quantity * item.unitPrice]),
        ['', '', '', 'Total', receipt.total || 0],
      ];

      const csv = rows.map((row) => row.map((value) => `"${String(value).replace(/"/g, '""')}"`).join(',')).join('\r\n');
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `receipt_${receipt.requestId}.csv`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    }

    async function checkout() {
      if (state.cart.length === 0) {
        toast('Select at least one item.');
        return;
      }

      const hasRoomItem = state.cart.some((item) => String(item.category || '').toLowerCase() === 'room' || String(item.menu_id || '').startsWith('room-'));
      const isRoomBookingCheckout = state.posMode === 'booking' && hasRoomItem;

      if (isRoomBookingCheckout && !state.selectedRoomId) {
        toast('Select a room before checkout.');
        return;
      }

      const reservationRaw = String(el('reservationId').value || '').trim();
      const tableNumber = String(el('tableNumber').value || '').trim();
      const manualName = String(el('customerName').value || '').trim();
      const bookingName = `${String(el('bookFirstName').value || '').trim()} ${String(el('bookLastName').value || '').trim()}`.trim();
      const customerName = state.walkInActive ? 'Walk-in Customer' : (manualName || bookingName);
      const customerEmail = String(el('customerEmail').value || el('bookEmail').value || '').trim();
      const customerPhone = String(el('customerPhone').value || el('bookPhone').value || '').trim();

      if (!customerName) {
        toast('Enter customer name before checkout.');
        el('customerName').focus();
        return;
      }

      if (state.posMode !== 'booking' && !tableNumber) {
        toast('Enter the table number for this restaurant order.');
        el('tableNumber').focus();
        return;
      }

      const total = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const selectedRoom = state.rooms.find((r) => Number(r.room_id) === Number(state.selectedRoomId)) || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));
      const payload = {
        reservationId: reservationRaw ? Number(reservationRaw) : null,
        guestName: customerName,
        guestEmail: customerEmail,
        guestPhone: customerPhone,
        tableNumber,
        reservationLabel: reservationRaw
          ? `Reservation #${reservationRaw}`
          : (isRoomBookingCheckout && selectedRoom ? `Room ${selectedRoom.room_number}` : (state.walkInActive ? 'Walk-in' : 'Named booking/order')),
        notes: el('posNotes').value.trim(),
        total,
        items: state.cart.map((item) => ({
          name: item.name,
          category: item.category,
          quantity: item.quantity,
          unitPrice: item.price,
        })),
      };

      if (state.posMode === 'booking') {
        // Front-desk booking: create reservation instead of normal cashier checkout
        const selectedRoom = state.rooms.find((r) => Number(r.room_id) === Number(state.selectedRoomId)) || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));
        const bookingPayload = {
          checkIn: String(el('bookCheckIn').value || ''),
          checkOut: String(el('bookCheckOut').value || ''),
          roomId: selectedRoom ? Number(selectedRoom.room_id) : null,
          roomNumber: selectedRoom ? String(selectedRoom.room_number) : '',
          roomType: selectedRoom ? String(selectedRoom.room_type) : '',
          roomPrice: selectedRoom ? Number(selectedRoom.price) : 0,
          roomCapacity: selectedRoom ? Number(selectedRoom.capacity) : 1,
          adultCount: Number(el('bookTotalPersons').value || 1),
          childCount: 0,
          serviceType: String(el('bookingServiceType').value || '').trim(),
          notes: String(el('bookingAdditionalRequests').value || '').trim(),
          guestFirstName: String(el('bookFirstName').value || '').trim(),
          guestLastName: String(el('bookLastName').value || '').trim(),
          guestEmail: String(el('bookEmail').value || '').trim(),
          guestPhone: String(el('bookPhone').value || '').trim(),
        };

        if (!bookingPayload.checkIn || !bookingPayload.checkOut || !bookingPayload.roomId || !bookingPayload.guestFirstName) {
          toast('Select a room, enter check-in/check-out dates, and add the guest first name.');
          return;
        }

        const data = await api('/api/hms.php?action=frontdesk.booking.create', {
          method: 'POST',
          body: JSON.stringify(bookingPayload),
        });

        // refresh frontdesk reservations and UI
        await Promise.all([loadReservations(), loadFrontdeskReservations(), loadRoomStatuses()]);
        toast('Booking sent.');
        // clear booking inputs
        state.cart = [];
        state.selectedRoomId = null;
        renderCart();
        renderRoomGuide();
        el('bookFirstName').value = '';
        el('bookLastName').value = '';
        el('bookEmail').value = '';
        el('bookPhone').value = '';
        el('bookCheckIn').value = '';
        el('bookCheckOut').value = '';
        el('bookTotalPersons').value = '1';
        if (el('bookingServiceType')) {
          el('bookingServiceType').value = 'none';
          el('bookingServiceType').dispatchEvent(new Event('change'));
        }
        return;
      }

      openProcessingModal('Please wait. Sending your order to the cashier and kitchen.');

      let data;
      try {
        data = await api('/api/hms.php?action=cashier.checkout', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
      } finally {
        closeProcessingModal();
      }

      state.lastReceipt = {
        requestId: data.data.requestId,
        reservationId: data.data.reservationId,
        guestName: customerName,
        guestEmail: customerEmail,
        guestPhone: customerPhone,
        tableNumber,
        reservationLabel: payload.reservationLabel,
        total: data.data.total,
        notes: data.data.notes || '',
        items: data.data.items || payload.items,
        createdAt: new Date().toLocaleString(),
      };

      state.cart = [];
      renderCart();
      el('posNotes').value = '';
      el('reservationId').value = '';
      el('customerName').value = '';
      el('customerEmail').value = '';
      el('customerPhone').value = '';
      el('bookFirstName').value = '';
      el('bookLastName').value = '';
      el('bookEmail').value = '';
      el('bookPhone').value = '';
      if (data.data.invoice && data.data.invoice.invoiceId) {
        state.currentInvoiceId = Number(data.data.invoice.invoiceId);
        el('invoiceIdInput').value = String(state.currentInvoiceId);
        await loadInvoice(state.currentInvoiceId).catch(() => {});
      }
      if (data.data.transactionId) {
        state.lastTransactionId = Number(data.data.transactionId);
      }
      toast('Order is being processed in the kitchen.');
      renderReceipt(state.lastReceipt);
      await Promise.all([loadPosFeed(), loadRecentTransactions(), loadRestaurantPanel()]);
    }

    async function loadInvoice(invoiceId = null) {
      const targetInvoiceId = invoiceId !== null ? Number(invoiceId) : Number(el('invoiceIdInput').value || 0);
      const path = targetInvoiceId
        ? `/api/billing.php?action=invoice&invoiceId=${targetInvoiceId}`
        : '/api/billing.php?action=latest.invoice';

      const data = await api(path);
      const inv = data.data.invoice;
      if (!inv) {
        state.currentInvoiceId = null;
        el('invoiceIdInput').value = '';
        renderBillingInvoice(null);
        return null;
      }
      state.currentInvoiceId = Number(inv.invoiceId);
      el('invoiceIdInput').value = String(inv.invoiceId);
      renderBillingInvoice({
        ...inv,
        reservationCode: inv.reservationCode || inv.reservationId || '',
        invoiceDate: inv.invoiceDate || inv.invoice_date || '',
      });
      return inv;
    }

    async function loadLatestInvoice() {
      try {
        await loadInvoice(null);
      } catch (error) {
        renderBillingInvoice(null);
        throw error;
      }
    }

    async function recordPayment() {
      if (!state.currentInvoiceId) {
        toast('Load an invoice first.');
        return;
      }

      const payload = {
        invoiceId: state.currentInvoiceId,
        amount: Number(el('payAmount').value || 0),
        method: el('billPayMethod').value,
        reference: String(el('payReference').value || '').trim(),
      };

      const data = await api('/api/billing.php?action=payment.record', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      state.lastTransactionId = Number(data.data.transactionId || 0);
      toast(`Payment recorded. Remaining balance: ${money(data.data.balance)}`);
      await loadInvoice();
      await loadRecentTransactions();
    }

    function openPrint(path) {
      window.open(path, '_blank', 'noopener');
    }

    async function loadRoomBookings() {
      try {
        const data = await api('/api/hms.php?action=room.bookings.recent&limit=100');
        const rows = data.data.rows || [];
        state.historyRoomRows = rows;
      } catch (e) {
        // silently fail
      }
    }

    function historyQuery() {
      return String(state.historySearch || '').trim().toLowerCase();
    }

    function historyTimestamp(row, kind) {
      const raw = kind === 'restaurant'
        ? (row.paid_at || row.created_at || row.invoice_date || '')
        : (row.created_at || row.paid_at || row.invoice_date || '');
      const parsed = Date.parse(String(raw).replace(' ', 'T'));
      return Number.isFinite(parsed) ? parsed : 0;
    }

    function historyMatches(row, kind, query) {
      if (!query) return true;
      const haystack = [
        historyTimestamp(row, kind) ? new Date(historyTimestamp(row, kind)).toISOString() : '',
        row.guest_name,
        row.reservation_code,
        row.reservation_id,
        row.room_numbers,
        row.invoice_no,
        row.invoice_id,
        row.payment_method,
        row.status,
        row.amount,
        row.total_amount,
        row.transaction_type,
      ].map((value) => String(value || '').toLowerCase()).join(' ');
      return haystack.includes(query);
    }

    function historyFilteredRows(rows, kind) {
      const query = historyQuery();
      const direction = String(state.historySort || 'desc').toLowerCase() === 'asc' ? 1 : -1;
      return (rows || [])
        .filter((row) => historyMatches(row, kind, query))
        .sort((a, b) => {
          const diff = historyTimestamp(a, kind) - historyTimestamp(b, kind);
          if (diff !== 0) return diff * direction;
          return direction * String(a.guest_name || '').localeCompare(String(b.guest_name || ''));
        });
    }

    function historyPaginateRows(rows, page, pageSize) {
      const safePageSize = Math.max(1, Number(pageSize || 5));
      const totalPages = Math.max(1, Math.ceil(rows.length / safePageSize));
      const safePage = Math.max(1, Math.min(Number(page || 1), totalPages));
      const start = (safePage - 1) * safePageSize;
      return {
        rows: rows.slice(start, start + safePageSize),
        page: safePage,
        totalPages,
        totalRows: rows.length,
      };
    }

    function renderHistoryPagination(prefix, page, totalPages, totalRows) {
      const prevBtn = el(`${prefix}Prev`);
      const nextBtn = el(`${prefix}Next`);
      const info = el(`${prefix}PageInfo`);

      if (info) {
        info.textContent = totalRows > 0 ? `Page ${page} of ${totalPages} · ${totalRows} rows` : 'No rows found';
      }
      if (prevBtn) {
        prevBtn.disabled = page <= 1 || totalRows === 0;
      }
      if (nextBtn) {
        nextBtn.disabled = page >= totalPages || totalRows === 0;
      }
    }

    function renderHistoryTransactions() {
      const pageSize = Math.max(1, Number(el('historyPageSize')?.value || state.historyPageSize || 5));
      state.historyPageSize = pageSize;
      state.historySort = String(el('historySort')?.value || state.historySort || 'desc');
      state.historySearch = String(el('historySearch')?.value || state.historySearch || '');

      const restaurantRows = historyFilteredRows((state.historyRestaurantRows || []).filter((r) => !r.reservation_id || String(r.transaction_type || '') === 'restaurant'), 'restaurant');
      const roomRows = historyFilteredRows(state.historyRoomRows || [], 'room');

      const restaurantPage = historyPaginateRows(restaurantRows, state.historyRestaurantPage, pageSize);
      const roomPage = historyPaginateRows(roomRows, state.historyRoomPage, pageSize);

      state.historyRestaurantPage = restaurantPage.page;
      state.historyRoomPage = roomPage.page;

      el('restTxnBody').innerHTML = restaurantPage.rows.map((r) => `
        <tr>
          <td>${r.paid_at || r.created_at || '-'}</td>
          <td>${r.guest_name || 'Walk-in'}</td>
          <td>${r.invoice_no || r.invoice_id || '-'}</td>
          <td>${r.payment_method || '-'}</td>
          <td>${money(r.amount || 0)}</td>
          <td><span class="pill-status ${String(r.status || 'pending').toLowerCase()}">${r.status || 'pending'}</span></td>
        </tr>
      `).join('') || '<tr><td colspan="6">No restaurant transactions found.</td></tr>';

      el('roomTxnBody').innerHTML = roomPage.rows.map((r) => `
        <tr>
          <td>${r.created_at || r.paid_at || '-'}</td>
          <td>${String(r.guest_name || 'Walk-in').trim() || 'Walk-in'}</td>
          <td>${r.reservation_code || r.reservation_id || '-'}</td>
          <td>${r.room_numbers || '-'}</td>
          <td>${money(r.total_amount || r.amount || 0)}</td>
          <td><span class="pill-status ${String(r.status || 'pending').toLowerCase()}">${r.status || 'pending'}</span></td>
        </tr>
      `).join('') || '<tr><td colspan="6">No room bookings found.</td></tr>';

      el('restaurantHistoryCount').textContent = String(restaurantRows.length);
      el('restaurantHistoryCashflow').textContent = money(restaurantRows.reduce((sum, r) => sum + Number(r.amount || 0), 0));
      el('roomHistoryCount').textContent = String(roomRows.length);
      el('roomHistoryCashflow').textContent = money(roomRows.reduce((sum, r) => sum + Number(r.total_amount || r.amount || 0), 0));

      renderHistoryPagination('restaurantHistory', restaurantPage.page, restaurantPage.totalPages, restaurantPage.totalRows);
      renderHistoryPagination('roomHistory', roomPage.page, roomPage.totalPages, roomPage.totalRows);
    }

    function renderFrontdeskReservations() {
      const rows = state.frontdeskReservations || [];
      el('frontdeskResBody').innerHTML = rows.map((r) => `
        <tr>
          <td>${r.reservation_code || r.reservation_id}</td>
          <td>${r.guest_name}</td>
          <td>${r.room_numbers || '-'}</td>
          <td>${r.check_in} to ${r.check_out}</td>
          <td>${r.status}</td>
        </tr>
      `).join('') || '<tr><td colspan="5">No active reservations.</td></tr>';
      el('metricReservations').textContent = String(rows.length);

      const actionable = rows.filter((r) => ['pending', 'confirmed', 'checked_in'].includes(String(r.status || '').toLowerCase()));
      el('frontdeskReservationSelect').innerHTML = actionable.map((r) => {
        const code = r.reservation_code || `RES-${r.reservation_id}`;
        const room = r.room_numbers || 'Room';
        const guest = r.guest_name || 'Guest';
        const status = String(r.status || '').toUpperCase();
        return `<option value="${r.reservation_id}">${code} | ${guest} | ${room} | ${status}</option>`;
      }).join('') || '<option value="">No reservation available</option>';
    }

    // ── Restaurant Order Modal ─────────────────────────────────────────────────

    function renderRestaurantModal() {
      const linesEl = el('restModalOrderLines');
      const itemsCountEl = el('restModalItemsCount');
      const subtotalEl = el('restModalSubtotal');
      const totalEl = el('restModalTotal');
      if (!linesEl) return;

      if (!state.cart.length) {
        linesEl.innerHTML = '<p style="color:#8e8e8e;margin:0;font-size:0.9rem;">No items in order.</p>';
        if (itemsCountEl) itemsCountEl.textContent = '0';
        if (subtotalEl) subtotalEl.textContent = money(0);
        if (totalEl) totalEl.textContent = money(0);
        return;
      }

      linesEl.innerHTML = state.cart.map((item) => `
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;">
          <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:0.9rem;color:#1e293b;">${item.name}</div>
            <div style="font-size:0.8rem;color:#64748b;">${money(item.price)} each</div>
          </div>
          <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
            <button data-qty="-1" data-menu-id="${item.menu_id}" style="width:28px;height:28px;border-radius:8px;border:1px solid #d1d5db;background:#fff;cursor:pointer;font-weight:800;font-size:1rem;display:flex;align-items:center;justify-content:center;">−</button>
            <span style="min-width:22px;text-align:center;font-weight:700;">${item.quantity}</span>
            <button data-qty="1" data-menu-id="${item.menu_id}" style="width:28px;height:28px;border-radius:8px;border:1px solid #d1d5db;background:#fff;cursor:pointer;font-weight:800;font-size:1rem;display:flex;align-items:center;justify-content:center;">+</button>
            <span style="min-width:72px;text-align:right;font-weight:700;color:#173f95;">${money(item.price * item.quantity)}</span>
          </div>
        </div>
      `).join('');

      const total = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const qty = state.cart.reduce((sum, item) => sum + item.quantity, 0);
      if (itemsCountEl) itemsCountEl.textContent = String(qty);
      if (subtotalEl) subtotalEl.textContent = money(total);
      if (totalEl) totalEl.textContent = money(total);
    }

    function openRestaurantOrderModal() {
      const modal = el('restaurantOrderModal');
      if (!modal) return;

      // Clear status
      const statusEl = el('restModalStatus');
      if (statusEl) { statusEl.textContent = ''; statusEl.style.display = 'none'; }

      renderRestaurantModal();
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';

      // Focus table number
      window.setTimeout(() => {
        const tableInput = el('restModalTableNumber');
        if (tableInput && !tableInput.value) tableInput.focus();
      }, 80);
    }

    function closeRestaurantOrderModal() {
      const modal = el('restaurantOrderModal');
      if (modal) modal.style.display = 'none';
      document.body.style.overflow = '';
    }

    async function checkoutFromModal() {
      const confirmBtn = el('btnRestModalCheckout');
      const statusEl = el('restModalStatus');

      function showErr(msg) {
        if (statusEl) { statusEl.textContent = msg; statusEl.style.display = 'block'; }
      }
      function clearErr() {
        if (statusEl) { statusEl.textContent = ''; statusEl.style.display = 'none'; }
      }

      clearErr();

      if (!state.cart.length) { showErr('Add at least one item to the order.'); return; }

      const tableNumber = String(el('restModalTableNumber')?.value || '').trim();
      if (!tableNumber) { showErr('Table number is required.'); el('restModalTableNumber')?.focus(); return; }

      const customerName = String(el('restModalCustomerName')?.value || '').trim() || 'Walk-in Customer';
      const reservationRaw = String(el('restModalReservationId')?.value || '').trim();
      const notes = String(el('restModalNotes')?.value || '').trim();
      const total = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

      const payload = {
        guestName: customerName,
        guestEmail: '',
        guestPhone: '',
        tableNumber,
        reservationId: reservationRaw ? Number(reservationRaw) : null,
        reservationLabel: reservationRaw ? `Reservation #${reservationRaw}` : 'Walk-in',
        notes,
        total,
        items: state.cart.map((item) => ({
          name: item.name,
          category: item.category,
          quantity: item.quantity,
          unitPrice: item.price,
        })),
      };

      if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = 'Processing...'; confirmBtn.style.opacity = '0.75'; }

      try {
        const data = await api('/api/hms.php?action=cashier.checkout', {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        closeRestaurantOrderModal();

        state.lastReceipt = {
          requestId: data.data.requestId,
          reservationId: data.data.reservationId,
          guestName: customerName,
          guestEmail: '',
          guestPhone: '',
          tableNumber,
          reservationLabel: payload.reservationLabel,
          total: data.data.total,
          notes: data.data.notes || '',
          items: data.data.items || payload.items,
          createdAt: new Date().toLocaleString(),
        };

        state.cart = [];
        renderCart();

        if (data.data.invoice && data.data.invoice.invoiceId) {
          state.currentInvoiceId = Number(data.data.invoice.invoiceId);
          el('invoiceIdInput').value = String(state.currentInvoiceId);
          await loadInvoice(state.currentInvoiceId).catch(() => {});
        }
        if (data.data.transactionId) {
          state.lastTransactionId = Number(data.data.transactionId);
        }

        toast('✅ Order placed! Sent to kitchen.');
        renderReceipt(state.lastReceipt);
        await Promise.all([loadPosFeed(), loadRecentTransactions(), loadRestaurantPanel()]);
      } catch (e) {
        showErr(e.message || 'Checkout failed. Please try again.');
      } finally {
        if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = '✓ Place Order'; confirmBtn.style.opacity = ''; }
      }
    }

    // ── Room Booking Modal ─────────────────────────────────────────────────────

    function openRoomBookingModal(room) {
      const modal = el('roomBookingModal');
      if (!modal) return;

      const roomLabel = room.category_name || room.room_type || 'Room';
      const roomNumber = room.room_number || room.room_id || '-';
      const price = Number(room.price || 0);
      const capacity = room.capacity || room.pax || 1;
      const desc = room.room_description || room.inclusions || room.stay_time_label || '';

      // Update modal header label
      const labelEl = el('modalRoomLabel');
      if (labelEl) labelEl.textContent = `${roomLabel} — Room ${roomNumber} · ${money(price)}`;

      // Update room summary box
      const summaryEl = el('modalRoomSummary');
      if (summaryEl) summaryEl.textContent = `${roomLabel} (Room ${roomNumber})`;

      const detailsEl = el('modalRoomDetails');
      if (detailsEl) detailsEl.textContent = `${money(price)} · ${capacity} pax${desc ? ' · ' + desc : ''}`;

      // Update room image
      const imgEl = el('modalRoomImgEl');
      if (imgEl) {
        imgEl.src = roomImageFor(room);
        imgEl.alt = `Room ${roomNumber}`;
        imgEl.style.display = 'block';
      }

      // Clear status message
      const statusEl = el('modalBookStatus');
      if (statusEl) { statusEl.textContent = ''; statusEl.style.display = 'none'; }

      // Clear form fields
      ['modalBookFirstName', 'modalBookEmail', 'modalBookPhone', 'modalBookCheckIn', 'modalBookCheckOut'].forEach((id) => {
        const input = el(id);
        if (input) input.value = '';
      });
      const personsEl = el('modalBookPersons');
      if (personsEl) personsEl.value = '1';
      const serviceEl = el('modalBookService');
      if (serviceEl) serviceEl.value = 'none';

      // Show modal
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';

      // Focus first input
      window.setTimeout(() => {
        const firstInput = el('modalBookFirstName');
        if (firstInput) firstInput.focus();
      }, 80);
    }

    function showRoomUnavailablePopup(room) {
      const modal = el('roomUnavailableModal');
      const messageEl = el('roomUnavailableMessage');
      if (!modal) return;

      const roomLabel = room?.category_name || room?.room_type || 'Room';
      const roomNumber = room?.room_number || room?.room_id || '-';
      const checkIn = String(el('modalBookCheckIn')?.value || '').trim();
      const checkOut = String(el('modalBookCheckOut')?.value || '').trim();
      const dateRange = checkIn && checkOut ? ` for ${checkIn} to ${checkOut}` : '';

      if (messageEl) {
        messageEl.textContent = `${roomLabel} (Room ${roomNumber}) is not available${dateRange} because it is already reserved.`;
      }

      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      window.setTimeout(() => {
        const closeBtn = el('btnRoomUnavailableOk');
        if (closeBtn) closeBtn.focus();
      }, 40);
    }

    function closeRoomUnavailablePopup() {
      const modal = el('roomUnavailableModal');
      if (modal) modal.style.display = 'none';
      document.body.style.overflow = '';
    }

    function closeRoomBookingModal() {
      const modal = el('roomBookingModal');
      if (modal) modal.style.display = 'none';
      document.body.style.overflow = '';
    }

    async function confirmRoomBooking() {
      const confirmBtn = el('btnModalBookingConfirm');
      const statusEl = el('modalBookStatus');

      function showModalError(msg) {
        if (statusEl) { statusEl.textContent = msg; statusEl.style.display = 'block'; }
      }
      function clearModalError() {
        if (statusEl) { statusEl.textContent = ''; statusEl.style.display = 'none'; }
      }

      clearModalError();

      const selectedRoom = (state.rooms || []).find((r) => Number(r.room_id) === Number(state.selectedRoomId))
        || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(state.selectedRoomId));

      if (!selectedRoom) {
        showModalError('No room selected. Please go back and select a room.');
        return;
      }

      const guestFirstName = String(el('modalBookFirstName')?.value || '').trim();
      const guestEmail = String(el('modalBookEmail')?.value || '').trim();
      const guestPhone = String(el('modalBookPhone')?.value || '').trim();
      const checkIn = String(el('modalBookCheckIn')?.value || '').trim();
      const checkOut = String(el('modalBookCheckOut')?.value || '').trim();
      const adultCount = Number(el('modalBookPersons')?.value || 1);
      const serviceType = String(el('modalBookService')?.value || 'none').trim();

      if (!guestFirstName) { showModalError('Guest full name is required.'); el('modalBookFirstName')?.focus(); return; }
      if (!checkIn) { showModalError('Check-in date and time is required.'); el('modalBookCheckIn')?.focus(); return; }
      if (!checkOut) { showModalError('Check-out date and time is required.'); el('modalBookCheckOut')?.focus(); return; }
      if (checkOut <= checkIn) { showModalError('Check-out must be later than check-in.'); el('modalBookCheckOut')?.focus(); return; }

      const bookingPayload = {
        checkIn,
        checkOut,
        roomId: Number(selectedRoom.room_id),
        roomNumber: String(selectedRoom.room_number || selectedRoom.room_id),
        roomType: String(selectedRoom.category_name || selectedRoom.room_type || ''),
        roomPrice: Number(selectedRoom.price || 0),
        roomCapacity: Number(selectedRoom.capacity || selectedRoom.pax || 1),
        adultCount,
        childCount: 0,
        serviceType,
        guestFirstName,
        guestLastName: '',
        guestEmail,
        guestPhone,
      };

      if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = 'Processing...'; confirmBtn.style.opacity = '0.75'; }

      try {
        const data = await api('/api/hms.php?action=frontdesk.booking.create', {
          method: 'POST',
          body: JSON.stringify(bookingPayload),
        });

        closeRoomBookingModal();
        state.selectedRoomId = null;
        renderRoomGuide();

        const resCode = data.data?.reservation?.reservation_code || data.data?.reservation?.reservation_id || '-';
        toast(`✅ Booking confirmed! Reservation ${resCode}`);

        await Promise.all([
          loadReservations().catch(() => {}),
          loadFrontdeskReservations().catch(() => {}),
          loadRoomStatuses().catch(() => {}),
        ]);

        if (window.parent && window.parent !== window) {
          window.parent.postMessage({
            type: 'innsync:reservation-created',
            reservationId: data.data?.reservation?.reservation_id || null,
            reservationCode: data.data?.reservation?.reservation_code || null,
          }, window.location.origin);
        }
      } catch (e) {
        showModalError(e.message || 'Booking failed. Please try again.');
      } finally {
        if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm Booking'; confirmBtn.style.opacity = ''; }
      }
    }

    function wireEvents() {
      document.querySelectorAll('.nav-tab').forEach((btn) => {
        btn.addEventListener('click', () => switchView(btn.dataset.view));
      });

      el('btnLogin').addEventListener('click', async () => {
        try {
          await login();
        } catch (e) {
          toast(e.message || 'Login failed. Please try again.');
          el('loginModal').classList.add('open');
        }
      });
      el('btnLogout').addEventListener('click', async () => {
        showRouteLoading('Signing out...');
        try {
          await api('/api/auth.php?action=logout', { method: 'POST' });
        } catch (e) {
          // Redirect to homepage even if session is already gone.
        }
        window.location.href = 'index.php';
      });

      el('btnRefreshPos').addEventListener('click', () => loadMenu().catch((e) => toast(e.message)));
      el('menuSearch').addEventListener('input', () => {
        if (state.posMode === 'booking') {
          renderRoomGuide();
          return;
        }
        renderMenuGrid();
      });

      document.addEventListener('click', (ev) => {
        const roomId = ev.target.closest('[data-room-id]')?.getAttribute('data-room-id');
        if (roomId && state.posMode === 'booking') {
          // Look up room in API data first, then fall back to ROOM_CATALOG
          const selectedRoom = (state.rooms || []).find((r) => Number(r.room_id) === Number(roomId))
            || ROOM_CATALOG.find((r) => Number(r.room_id) === Number(roomId));

          // If room not found in state at all, trust the UI (card showed Available) and allow
          if (selectedRoom) {
            const isAvailable =
              selectedRoom.status === 'available' ||
              selectedRoom.is_available === 1 ||
              selectedRoom.is_available === true ||
              selectedRoom.is_available === '1' ||
              String(selectedRoom.status || '').toLowerCase() === 'available' ||
              selectedRoom.available === true;

            if (!isAvailable) {
              showRoomUnavailablePopup(selectedRoom);
              return;
            }
          }

          // Set selected room and open the booking modal
          state.selectedRoomId = Number(roomId);
          renderRoomGuide();
          openRoomBookingModal(selectedRoom || { room_id: Number(roomId) });
          return;
        }
        const mainCat = ev.target.getAttribute('data-main-cat');
        if (mainCat) {
          handleMainCategoryClick(mainCat);
          return;
        }

        const cat = ev.target.getAttribute('data-cat');
        if (cat) {
          state.selectedCategory = cat;
          renderCategoryTabs();
          renderMenuGrid();
          return;
        }

        // Handle room category filter clicks
        const roomCat = ev.target.getAttribute('data-room-cat');
        if (roomCat) {
          handleRoomCategoryClick(roomCat);
          return;
        }

        const roomMode = ev.target.getAttribute('data-room-mode');
        if (roomMode === 'walkin') {
          state.selectedReservation = null;
          renderRoomStrip();
          return;
        }

        const resId = ev.target.getAttribute('data-res-id');
        if (resId) {
          state.selectedReservation = state.reservations.find((r) => Number(r.reservation_id) === Number(resId)) || null;
          renderRoomStrip();
          return;
        }

        const menuId = ev.target.closest('[data-menu-id]')?.getAttribute('data-menu-id');
        if (menuId) {
          addToCart(menuId);
          // Item added to cart and visible in right panel
          toast('Added to cart');
          return;
        }

        const qty = ev.target.getAttribute('data-qty');
        const qtyMenu = ev.target.getAttribute('data-menu-id');
        if (qty && qtyMenu) {
          updateQty(qtyMenu, Number(qty));
          return;
        }
      });

      el('btnClearOrder').addEventListener('click', () => {
        state.cart = [];
        renderCart();
      });
      el('btnWalkIn').addEventListener('click', toggleWalkIn);
      el('btnCheckout').addEventListener('click', () => {
        if (state.cart.length === 0) {
          toast('Select at least one item.');
          return;
        }
        // Open the order summary modal so user can review before final checkout
        openRestaurantOrderModal();
      });
      el('btnPrintReceiptNow').addEventListener('click', () => openReceiptPdf(state.lastReceipt));
      el('btnExportReceiptCsv').addEventListener('click', () => exportReceiptCsv(state.lastReceipt));
      el('btnCloseReceipt').addEventListener('click', () => renderReceipt(null));

      window.printHistorySummary = function printHistorySummary() {
        const container = el('view-history');
        if (!container) {
          toast('Transaction history section not found.');
          return;
        }

        const frame = document.createElement('iframe');
        frame.style.position = 'fixed';
        frame.style.right = '0';
        frame.style.bottom = '0';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        frame.setAttribute('aria-hidden', 'true');

        const clone = container.cloneNode(true);
        clone.querySelectorAll('button, input, select').forEach((node) => node.remove());

        const styles = Array.from(document.querySelectorAll('link[rel="stylesheet"]'))
          .map((link) => `<link rel="stylesheet" href="${link.href}">`).join('\n');

        frame.srcdoc = `<!doctype html>
          <html>
            <head>
              <meta charset="utf-8">
              <title>Transaction Summary</title>
              ${styles}
              <style>
                body{margin:0;padding:24px;background:#fff;color:#0f172a;font-family:Inter,Arial,sans-serif}
                h1{margin:0 0 8px;font-size:22px}
                .panel-card{box-shadow:none !important;border:0 !important}
                table{width:100%;border-collapse:collapse;margin-top:8px}
                th,td{border:1px solid #e5e7eb;padding:8px;text-align:left;vertical-align:top}
                th{background:#f8fafc}
                .hint{color:#64748b}
              </style>
            </head>
            <body>
              <h1>Transaction Summary</h1>
              <div class="hint">Printed on ${new Date().toLocaleString()}</div>
              ${clone.innerHTML}
            </body>
          </html>`;

        frame.onload = () => {
          try {
            const win = frame.contentWindow;
            if (!win) {
              throw new Error('Print window unavailable.');
            }
            win.focus();
            win.print();
          } finally {
            setTimeout(() => frame.remove(), 1000);
          }
        };

        document.body.appendChild(frame);
      };

      const historySearch = el('historySearch');
      const historySort = el('historySort');
      const historyPageSize = el('historyPageSize');
      const archiveButton = el('btnPrintHistory');
      if (historySearch) {
        historySearch.value = state.historySearch;
        historySearch.addEventListener('input', () => {
          state.historySearch = historySearch.value;
          state.historyRestaurantPage = 1;
          state.historyRoomPage = 1;
          renderHistoryTransactions();
        });
      }
      if (historySort) {
        historySort.value = state.historySort;
        historySort.addEventListener('change', () => {
          state.historySort = historySort.value;
          state.historyRestaurantPage = 1;
          state.historyRoomPage = 1;
          renderHistoryTransactions();
        });
      }
      if (historyPageSize) {
        historyPageSize.value = String(state.historyPageSize);
        historyPageSize.addEventListener('change', () => {
          state.historyPageSize = Number(historyPageSize.value || 5);
          state.historyRestaurantPage = 1;
          state.historyRoomPage = 1;
          renderHistoryTransactions();
        });
      }
      if (archiveButton) {
        archiveButton.addEventListener('click', () => {
          if (typeof window.printHistorySummary === 'function') {
            window.printHistorySummary();
          } else {
            toast('Print summary is not ready yet.');
          }
        });
      }

      el('restaurantHistoryPrev').addEventListener('click', () => {
        state.historyRestaurantPage = Math.max(1, state.historyRestaurantPage - 1);
        renderHistoryTransactions();
      });
      el('restaurantHistoryNext').addEventListener('click', () => {
        state.historyRestaurantPage += 1;
        renderHistoryTransactions();
      });
      el('roomHistoryPrev').addEventListener('click', () => {
        state.historyRoomPage = Math.max(1, state.historyRoomPage - 1);
        renderHistoryTransactions();
      });
      el('roomHistoryNext').addEventListener('click', () => {
        state.historyRoomPage += 1;
        renderHistoryTransactions();
      });

      // Room booking modal
      el('btnCloseRoomModal').addEventListener('click', closeRoomBookingModal);
      el('btnModalBookingConfirm').addEventListener('click', () => confirmRoomBooking().catch((e) => toast(e.message)));
      // Close modal when clicking the backdrop
      el('roomBookingModal').addEventListener('click', (ev) => {
        if (ev.target === el('roomBookingModal')) closeRoomBookingModal();
      });
      el('btnCloseRoomUnavailable').addEventListener('click', closeRoomUnavailablePopup);
      el('btnRoomUnavailableOk').addEventListener('click', closeRoomUnavailablePopup);
      el('roomUnavailableModal').addEventListener('click', (ev) => {
        if (ev.target === el('roomUnavailableModal')) closeRoomUnavailablePopup();
      });
      // Close modal on Escape key
      document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && el('roomBookingModal').style.display === 'flex') {
          closeRoomBookingModal();
        }
        if (ev.key === 'Escape' && el('roomUnavailableModal').style.display === 'flex') {
          closeRoomUnavailablePopup();
        }
        if (ev.key === 'Escape' && el('restaurantOrderModal').style.display === 'flex') {
          closeRestaurantOrderModal();
        }
      });

      // Restaurant order modal
      el('btnCloseRestaurantModal').addEventListener('click', closeRestaurantOrderModal);
      el('btnRestModalCheckout').addEventListener('click', () => checkoutFromModal().catch((e) => toast(e.message)));
      el('btnRestModalClear').addEventListener('click', () => {
        state.cart = [];
        renderCart();
        renderRestaurantModal();
      });
      el('restaurantOrderModal').addEventListener('click', (ev) => {
        if (ev.target === el('restaurantOrderModal')) closeRestaurantOrderModal();
      });
      // Qty +/- buttons inside the restaurant modal
      el('restaurantOrderModal').addEventListener('click', (ev) => {
        const qty = ev.target.getAttribute('data-qty');
        const qtyMenu = ev.target.getAttribute('data-menu-id');
        if (qty && qtyMenu) {
          updateQty(qtyMenu, Number(qty));
          renderRestaurantModal();
        }
      });

      el('btnLoadInvoice').addEventListener('click', () => loadInvoice().catch((e) => toast(e.message)));
      el('btnLoadLatestInvoice').addEventListener('click', () => loadLatestInvoice().catch((e) => toast(e.message)));
      el('btnRecordPayment').addEventListener('click', () => recordPayment().catch((e) => toast(e.message)));
      el('btnPrintInvoice').addEventListener('click', () => {
        if (!state.currentInvoiceId) {
          toast('Load an invoice first.');
          return;
        }
        openPrint(`/api/print.php?action=invoice.pdf&invoiceId=${encodeURIComponent(state.currentInvoiceId)}`);
      });
      el('btnPrintReceipt').addEventListener('click', () => {
        if (!state.lastTransactionId) {
          toast('Record a payment first.');
          return;
        }
        openPrint(`/api/print.php?action=receipt.pdf&transactionId=${encodeURIComponent(state.lastTransactionId)}`);
      });

      el('btnFrontdeskCheckin').addEventListener('click', () => processFrontdeskCheckin().catch((e) => toast(e.message)));
      el('btnFrontdeskCheckout').addEventListener('click', () => processFrontdeskCheckout().catch((e) => toast(e.message)));
      el('btnFrontdeskRoomUpdate').addEventListener('click', () => updateFrontdeskRoomStatus().catch((e) => toast(e.message)));
      el('btnFrontdeskServiceRequest').addEventListener('click', () => createFrontdeskServiceRequest().catch((e) => toast(e.message)));

      el('btnRefreshRestaurant').addEventListener('click', () => loadRestaurantPanel().catch((e) => toast(e.message)));
      el('btnGoFoodPos').addEventListener('click', openFoodPos);
    }

    wireEvents();
    applyEmbeddedBookingLayout();
    const pageParams = new URLSearchParams(window.location.search);
    const initialView = String(pageParams.get('view') || '').trim();
    if (initialView) {
      switchView(initialView);
    }
    setInterval(() => {
      if (!state.user) {
        return;
      }

      Promise.all([
        loadReservations(),
        loadFrontdeskReservations(),
        loadRoomStatuses(),
        loadRestaurantPanel(),
        loadRecentTransactions(),
      ]).catch(() => {});
    }, 30000);
    checkSession();
  </script>
</body>
</html>


