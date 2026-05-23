<?php
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$bootstrapCandidates = [
  __DIR__ . '/../api/bootstrap.php',
  __DIR__ . '/../../api/bootstrap.php',
  __DIR__ . '/../../../api/bootstrap.php',
];

$bootstrapFound = false;
foreach ($bootstrapCandidates as $bp) {
  if (file_exists($bp)) {
    require_once $bp;
    $bootstrapFound = true;
    break;
  }
}

if (!$bootstrapFound) {
  // Try walking up directories in case hosting layout differs
  $dir = __DIR__;
  for ($i = 0; $i < 5 && !$bootstrapFound; $i++) {
    $try = $dir . '/api/bootstrap.php';
    if (file_exists($try)) {
      require_once $try;
      $bootstrapFound = true;
      break;
    }
    $dir = dirname($dir);
  }
}

if (!$bootstrapFound) {
  http_response_code(500);
  echo 'Fatal error: Could not locate api/bootstrap.php. Tried: ' . implode(', ', $bootstrapCandidates);
  exit;
}

$sessionUser = current_user();

$sessionUser = current_user();
if ($sessionUser !== null) {
  $role = strtolower((string)($sessionUser['role'] ?? ''));
  $kitchenRoles = ['kitchen', 'kitchen_staff'];
  if (in_array($role, $kitchenRoles)) {
    // Allow kitchen roles to access this page
  } elseif ($role === 'guest') {
    header('Location: guest.php');
    exit;
  } elseif ($role === 'staff' || $role === 'front_desk') {
    header('Location: cashier.php');
    exit;
  } elseif ($role === 'admin') {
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
  <title>InnSync Kitchen Dashboard</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    :root {
      --brand: #11244f;
      --brand-light: #1d3f8a;
      --ok: #16a34a;
      --warn: #d97706;
      --danger: #dc2626;
      --muted: #64748b;
      --line: #e2e8f0;
      --bg: #f1f5f9;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      font-family: "Segoe UI Variable", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background: var(--bg);
      color: #1e293b;
    }

    .kitchen-header {
      background: linear-gradient(135deg, #11244f 0%, #1d3f8a 100%);
      color: #fff;
      padding: 14px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      position: sticky;
      top: 0;
      z-index: 50;
      box-shadow: 0 4px 16px rgba(17,36,79,0.25);
    }

    .kitchen-header h1 {
      margin: 0;
      font-size: 1.25rem;
      font-weight: 800;
      letter-spacing: 0.01em;
    }

    .kitchen-header p {
      margin: 2px 0 0;
      font-size: 0.8rem;
      opacity: 0.75;
    }

    .header-right {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .live-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255,255,255,0.12);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 999px;
      padding: 5px 12px;
      font-size: 0.8rem;
      font-weight: 700;
    }

    .live-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #4ade80;
      animation: pulse 1.6s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.5; transform: scale(0.8); }
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .btn-header {
      background: rgba(255,255,255,0.15);
      border: 1px solid rgba(255,255,255,0.25);
      color: #fff;
      border-radius: 10px;
      padding: 8px 14px;
      font-weight: 700;
      font-size: 0.85rem;
      cursor: pointer;
      transition: background 160ms;
    }

    .btn-header:hover { background: rgba(255,255,255,0.25); }

    .btn-logout {
      background: rgba(220,38,38,0.2);
      border: 1px solid rgba(220,38,38,0.4);
    }

    .btn-logout:hover { background: rgba(220,38,38,0.35); }

    /* Stats bar */
    .stats-bar {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 10px;
      padding: 14px 20px 0;
    }

    .stat-card {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 12px 14px;
      display: flex;
      flex-direction: column;
      gap: 2px;
      box-shadow: 0 2px 8px rgba(17,36,79,0.06);
    }

    .stat-card .stat-label {
      font-size: 0.75rem;
      color: var(--muted);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .stat-card .stat-value {
      font-size: 1.6rem;
      font-weight: 800;
      color: var(--brand);
      line-height: 1.1;
    }

    .stat-card.pending .stat-value { color: var(--warn); }
    .stat-card.served .stat-value { color: var(--ok); }

    /* Dashboard columns */
    .dashboard {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      padding: 14px 20px 32px;
    }

    @media (max-width: 900px) {
      .dashboard { grid-template-columns: 1fr; }
    }

    .column-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 10px;
    }

    .column-title {
      font-size: 0.95rem;
      font-weight: 800;
      color: var(--brand);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .column-count {
      background: var(--brand);
      color: #fff;
      border-radius: 999px;
      padding: 2px 9px;
      font-size: 0.75rem;
      font-weight: 800;
    }

    .column-count.pending { background: var(--warn); }
    .column-count.served { background: var(--ok); }

    /* Order cards */
    .order-card {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 14px;
      margin-bottom: 10px;
      box-shadow: 0 4px 12px rgba(17,36,79,0.06);
      transition: box-shadow 160ms, transform 160ms;
    }

    .order-card:hover {
      box-shadow: 0 8px 20px rgba(17,36,79,0.12);
      transform: translateY(-1px);
    }

    .order-card.pending { border-left: 4px solid var(--warn); }
    .order-card.preparing { border-left: 4px solid #2563eb; }
    .order-card.served { border-left: 4px solid var(--ok); opacity: 0.82; }

    .order-card.served .order-head {
      align-items: center;
    }

    .served-banner {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 10px;
      padding: 8px 12px;
      border-radius: 999px;
      background: linear-gradient(120deg, rgba(22,163,74,0.12), rgba(34,197,94,0.16));
      color: #166534;
      font-size: 0.8rem;
      font-weight: 800;
      border: 1px solid rgba(22,163,74,0.2);
    }

    .order-actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 12px;
      flex-wrap: wrap;
    }

    .btn-action {
      border: none;
      border-radius: 12px;
      padding: 10px 14px;
      font-weight: 800;
      font-size: 0.84rem;
      cursor: pointer;
      transition: transform 140ms ease, box-shadow 140ms ease, opacity 140ms ease;
      box-shadow: 0 8px 18px rgba(17,36,79,0.12);
    }

    .btn-action:hover {
      transform: translateY(-1px);
      box-shadow: 0 12px 24px rgba(17,36,79,0.16);
    }

    .btn-served {
      background: linear-gradient(120deg, #16a34a, #22c55e);
      color: #fff;
    }

    .btn-served:disabled {
      cursor: default;
      opacity: 0.7;
      transform: none;
      box-shadow: none;
    }

    .btn-served-done {
      background: #e2fbe8;
      color: #166534;
      border: 1px solid rgba(22,163,74,0.18);
    }

    .order-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 10px;
    }

    .table-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      background: linear-gradient(120deg, #11244f, #1d3f8a);
      color: #fff;
      border-radius: 10px;
      padding: 5px 11px;
      font-size: 0.88rem;
      font-weight: 800;
      letter-spacing: 0.02em;
      white-space: nowrap;
    }

    .status-pill {
      display: inline-block;
      border-radius: 999px;
      padding: 3px 10px;
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .status-pill.pending { background: #fef3c7; color: #92400e; }
    .status-pill.preparing { background: #dbeafe; color: #1d4ed8; }
    .status-pill.served { background: #dcfce7; color: #166534; }
    .status-pill.queued { background: #fef3c7; color: #92400e; }

    .order-meta {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      margin-bottom: 10px;
    }

    .meta-item {
      background: #f8fafc;
      border: 1px solid #e8edf5;
      border-radius: 10px;
      padding: 7px 9px;
      font-size: 0.8rem;
    }

    .meta-item .meta-label {
      color: var(--muted);
      font-size: 0.72rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .meta-item .meta-value {
      color: #1e293b;
      font-weight: 700;
      margin-top: 1px;
    }

    .order-items {
      background: #f8fafc;
      border: 1px solid #e8edf5;
      border-radius: 10px;
      padding: 9px 10px;
      font-size: 0.83rem;
      color: #334155;
      line-height: 1.55;
      margin-bottom: 10px;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .empty-col {
      text-align: center;
      padding: 28px 16px;
      color: var(--muted);
      font-size: 0.88rem;
      background: #fff;
      border: 1px dashed var(--line);
      border-radius: 14px;
    }

    .empty-col .empty-icon { font-size: 2rem; margin-bottom: 8px; }

    /* Toast */
    .kitchen-toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 999;
      background: #11244f;
      color: #fff;
      padding: 12px 18px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 0.9rem;
      box-shadow: 0 8px 24px rgba(17,36,79,0.3);
      opacity: 0;
      transform: translateY(8px);
      transition: opacity 200ms, transform 200ms;
      pointer-events: none;
    }

    .kitchen-toast.show { opacity: 1; transform: translateY(0); }

    .time-ago {
      font-size: 0.75rem;
      color: var(--muted);
      margin-top: 2px;
    }
  </style>
</head>
<body>

  <header class="kitchen-header">
    <div>
      <h1>Innsync</h1>
      <p>Imelda's Garden Hotel and Restaurant</p>
    </div>
    <div class="header-right">
      <span class="live-badge"><span class="live-dot"></span>Live</span>
      <span id="sessionUser" style="font-size:0.85rem;opacity:0.85;">Kitchen Staff</span>
      <button id="btnRefresh" class="btn-header" type="button">↻ Refresh</button>
      <button id="btnLogout" class="btn-header btn-logout" type="button">Logout</button>
    </div>
  </header>

  <section class="stats-bar" aria-label="Kitchen summary">
    <div class="stat-card">
      <span class="stat-label">All Orders</span>
      <strong class="stat-value" id="statTotal">0</strong>
    </div>
    <div class="stat-card pending">
      <span class="stat-label">Pending</span>
      <strong class="stat-value" id="statPending">0</strong>
    </div>
    <div class="stat-card served">
      <span class="stat-label">Served</span>
      <strong class="stat-value" id="statServed">0</strong>
    </div>
  </section>

  <!-- Dashboard columns -->
  <div class="dashboard">
    <!-- All Orders -->
    <div>
      <div class="column-header">
        <span class="column-title">
          All Orders <span class="column-count" id="countAll">0</span>
        </span>
      </div>
      <div id="colAll"></div>
    </div>

    <!-- Pending -->
    <div>
      <div class="column-header">
        <span class="column-title">
          Pending <span class="column-count pending" id="countPending">0</span>
        </span>
      </div>
      <div id="colPending"></div>
    </div>

    <!-- Served -->
    <div>
      <div class="column-header">
        <span class="column-title">
          Served <span class="column-count served" id="countServed">0</span>
        </span>
      </div>
      <div id="colServed"></div>
    </div>
  </div>

  <div id="kitchenToast" class="kitchen-toast"></div>

  <div id="serveConfirmModal" style="display:none;position:fixed;inset:0;z-index:6000;background:rgba(9,22,46,0.64);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:20px;">
    <div role="dialog" aria-modal="true" aria-labelledby="serveConfirmTitle" style="width:min(420px,100%);background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 28px 56px rgba(0,0,0,0.28);">
      <div style="background:linear-gradient(135deg,#11244f,#1d3f8a);color:#fff;padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
        <div>
          <div id="serveConfirmTitle" style="font-size:1rem;font-weight:800;">Mark order as served?</div>
          <div id="serveConfirmSubtitle" style="margin-top:4px;font-size:0.86rem;opacity:0.82;">This will move the ticket to the served column.</div>
        </div>
        <button id="btnCloseServeModal" class="btn-header" type="button" style="padding:6px 10px;">✕</button>
      </div>
      <div style="padding:18px 20px;display:grid;gap:14px;">
        <div id="serveConfirmText" style="color:#334155;line-height:1.55;">Confirm that this order has been completed and delivered to the guest.</div>
        <div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;">
          <button id="btnCancelServe" type="button" style="border:1px solid #dbe3ef;background:#fff;color:#334155;border-radius:12px;padding:10px 14px;font-weight:800;cursor:pointer;">Cancel</button>
          <button id="btnConfirmServe" type="button" class="btn-action btn-served">Yes, mark served</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const el = (id) => document.getElementById(id);
    let allOrders = [];

    // ── Utilities ──────────────────────────────────────────────────────────────

    function toast(message, duration = 2800) {
      const t = el('kitchenToast');
      if (!t) {
        console.warn(message);
        return;
      }
      t.textContent = message;
      t.classList.add('show');
      window.setTimeout(() => t.classList.remove('show'), duration);
    }

    function setText(id, value) {
      const node = el(id);
      if (node) {
        node.textContent = value == null ? '' : String(value);
      }
    }

    function money(value) {
      return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(value || 0));
    }

    function timeAgo(dateStr) {
      if (!dateStr) return '';
      const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
      if (diff < 60) return `${diff}s ago`;
      if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
      if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
      return new Date(dateStr).toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
    }

    async function api(path, opts = {}) {
      const res = await fetch(path, {
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', ...(opts.headers || {}) },
        ...opts,
      });
      const data = await res.json().catch(() => ({ success: false, message: 'Invalid JSON response.' }));
      if (!res.ok || data.success === false) {
        throw new Error(data.message || 'Request failed.');
      }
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

    function showBoardLoading(message) {
      let overlay = document.getElementById('boardLoadingOverlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'boardLoadingOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:5100;display:none;align-items:center;justify-content:center;background:rgba(9,22,46,0.58);backdrop-filter:blur(5px);padding:20px;';
        overlay.innerHTML = '<div style="width:min(380px,100%);background:#fff;border-radius:20px;padding:28px 24px;text-align:center;box-shadow:0 28px 56px rgba(0,0,0,0.3);"><div style="width:52px;height:52px;border-radius:50%;border:5px solid #dbe4f3;border-top-color:#173f95;animation:spin 0.9s linear infinite;margin:0 auto 16px;"></div><p data-board-message style="margin:0;font-weight:800;color:#173f95;font-size:1.06rem;">Refreshing kitchen board...</p><p style="margin:8px 0 0;color:#64748b;font-size:0.9rem;">Please wait.</p></div>';
        document.body.appendChild(overlay);
      }
      const messageNode = overlay.querySelector('[data-board-message]');
      if (messageNode) {
        messageNode.textContent = message || 'Refreshing kitchen board...';
      }
      overlay.style.display = 'flex';
    }

    function hideBoardLoading() {
      const overlay = document.getElementById('boardLoadingOverlay');
      if (overlay) {
        overlay.style.display = 'none';
      }
    }

    // ── Render ─────────────────────────────────────────────────────────────────

    function statusPill(status) {
      const s = String(status || 'pending').toLowerCase();
      return `<span class="status-pill ${s}">${s}</span>`;
    }

    function servedBadgeHtml(order) {
      const servedAt = order.served_at || order.ready_at || order.updated_at || '';
      return `<div class="served-banner">✅ Served${servedAt ? ` · ${timeAgo(servedAt)}` : ''}</div>`;
    }

    let pendingServeTicketId = null;
    let pendingServeOrder = null;

    function openServeConfirmModal(order) {
      pendingServeOrder = order || null;
      pendingServeTicketId = Number(order?.ticket_id || order?.ticketId || 0) || null;
      const modal = el('serveConfirmModal');
      const text = el('serveConfirmText');
      const subtitle = el('serveConfirmSubtitle');
      const title = el('serveConfirmTitle');
      const tableNo = order?.tableNo || order?.table_no || '-';
      const guestName = order?.guestName || order?.guest_name || 'Walk-in';
      const orderId = order?.orderId || order?.order_id || order?.ticket_id || '-';
      const ticketNo = order?.ticketNo || order?.ticket_no || order?.ticketNumber || '';

      if (title) {
        title.textContent = 'Mark order as served?';
      }
      if (subtitle) {
        subtitle.textContent = `${ticketNo ? `${ticketNo} · ` : ''}Table ${tableNo} · ${guestName}`;
      }
      if (text) {
        text.textContent = `${ticketNo ? `Ticket ${ticketNo}` : `Order #${orderId}`} will be moved to the served column and marked complete.`;
      }
      if (modal) {
        modal.style.display = 'flex';
      }
    }

    function closeServeConfirmModal() {
      pendingServeTicketId = null;
      pendingServeOrder = null;
      const modal = el('serveConfirmModal');
      if (modal) {
        modal.style.display = 'none';
      }
    }

    async function markOrderServed(orderOrTicketId) {
      const order = typeof orderOrTicketId === 'object' && orderOrTicketId !== null
        ? orderOrTicketId
        : allOrders.find((item) => Number(item.ticket_id || item.ticketId || 0) === Number(orderOrTicketId))
          || allOrders.find((item) => String(item.ticket_no || item.ticketNo || '') === String(orderOrTicketId))
          || null;

      const numericTicketId = Number(order?.ticket_id || order?.ticketId || pendingServeTicketId || 0);
      const ticketNo = String(order?.ticket_no || order?.ticketNo || '').trim();

      if (!numericTicketId && !ticketNo) {
        toast('Missing ticket number.');
        return;
      }

      const confirmBtn = el('btnConfirmServe');
      if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Updating...';
      }

      closeServeConfirmModal();
      showBoardLoading('Marking ticket served and refreshing kitchen board...');

      try {
        await api('/api/rms.php?action=kitchen.ticket.update', {
          method: 'POST',
          body: JSON.stringify({
            ticketId: numericTicketId || undefined,
            ticketNo: ticketNo || undefined,
            status: 'served',
          }),
        });

        toast('Order marked as served.');
        await loadOrders();
      } finally {
        hideBoardLoading();
        if (confirmBtn) {
          confirmBtn.disabled = false;
          confirmBtn.textContent = 'Yes, mark served';
        }
      }
    }

    function orderCardHtml(order) {
      const status = String(order.status || order.ticket_status || 'pending').toLowerCase();
      const tableNo = order.tableNo || order.table_no || '-';
      const guestName = order.guestName || order.guest_name || 'Walk-in';
      const orderId = order.orderId || order.order_id || order.ticket_id || '-';
      const ticketId = Number(order.ticket_id || order.ticketId || 0) || '';
      const ticketNo = String(order.ticket_no || order.ticketNo || '').trim();
      const itemPreview = order.itemPreview || order.item_preview || 'No items';
      const itemsCount = order.itemsCount || order.items_count || 0;
      const total = order.total || order.order_total || 0;
      const createdAt = order.createdAt || order.sent_at || order.order_date || '';
      const isServed = status === 'served';

      return `
        <article class="order-card ${status}">
          <div class="order-head">
            <div>
              <div class="table-badge">🪑 ${escHtml(tableNo)}</div>
              <div class="time-ago">${timeAgo(createdAt)}</div>
            </div>
            ${statusPill(status)}
          </div>
          <div class="order-meta">
            <div class="meta-item">
              <div class="meta-label">Order #</div>
              <div class="meta-value">${escHtml(String(orderId))}</div>
            </div>
            <div class="meta-item">
              <div class="meta-label">Guest</div>
              <div class="meta-value">${escHtml(guestName)}</div>
            </div>
            <div class="meta-item">
              <div class="meta-label">Ticket</div>
              <div class="meta-value">${escHtml(ticketNo || orderId)}</div>
            </div>
            <div class="meta-item">
              <div class="meta-label">Items</div>
              <div class="meta-value">${itemsCount}</div>
            </div>
            <div class="meta-item">
              <div class="meta-label">Total</div>
              <div class="meta-value">${money(total)}</div>
            </div>
          </div>
          <div class="order-items">${escHtml(itemPreview)}</div>
          ${isServed ? servedBadgeHtml(order) : `<div class="order-actions"><button class="btn-action btn-served" type="button" data-mark-served-id="${escHtml(String(ticketId))}" data-mark-served-no="${escHtml(ticketNo)}">Mark Served</button></div>`}
        </article>
      `;
    }

    function escHtml(value) {
      const d = document.createElement('div');
      d.textContent = value == null ? '' : String(value);
      return d.innerHTML;
    }

    function renderDashboard(orders) {
      allOrders = orders;

      const all = orders;
      const pending = orders.filter((o) => {
        const s = String(o.status || o.ticket_status || '').toLowerCase();
        return s === 'pending' || s === 'queued';
      });
      const served = orders.filter((o) => String(o.status || o.ticket_status || '').toLowerCase() === 'served');

      // Stats
      setText('statTotal', all.length);
      setText('statPending', pending.length);
      setText('statServed', served.length);
      setText('countAll', all.length);
      setText('countPending', pending.length);
      setText('countServed', served.length);

      // Columns
      el('colAll').innerHTML = all.length
        ? all.map(orderCardHtml).join('')
        : '<div class="empty-col"><div class="empty-icon">📭</div>No orders yet.</div>';

      el('colPending').innerHTML = pending.length
        ? pending.map(orderCardHtml).join('')
        : '<div class="empty-col"><div class="empty-icon">✨</div>No pending orders.</div>';

      el('colServed').innerHTML = served.length
        ? served.map(orderCardHtml).join('')
        : '<div class="empty-col"><div class="empty-icon">🎉</div>No served orders yet.</div>';
    }

    // ── Data loading ───────────────────────────────────────────────────────────

    async function loadOrders() {
      const [kitchenRes] = await Promise.allSettled([
        api('/api/rms.php?action=kitchen.tickets&limit=100'),
      ]);

      const kitchenOrders = (kitchenRes.status === 'fulfilled' ? (kitchenRes.value.data.rows || []) : [])
        .map((o) => ({ ...o, _source: 'kitchen' }));

      if (kitchenRes.status === 'rejected') {
        toast(kitchenRes.reason?.message || 'Unable to load kitchen tickets.');
      }

      // Merge and sort by creation time descending
      const merged = [...kitchenOrders].sort((a, b) => {
        const ta = new Date(a.createdAt || a.sent_at || a.order_date || 0).getTime();
        const tb = new Date(b.createdAt || b.sent_at || b.order_date || 0).getTime();
        return tb - ta;
      });

      renderDashboard(merged);
    }

    // ── Session ────────────────────────────────────────────────────────────────

    async function checkSession() {
      const me = await api('/api/auth.php?action=me');
      const role = String(me.data.user.role || '').toLowerCase();
      const allowed = ['kitchen', 'kitchen_staff', 'admin'];
      const staffRoles = ['staff', 'front_desk', 'cashier'];
      if (allowed.includes(role)) {
        setText('sessionUser', `${me.data.user.name} (${me.data.user.role})`);
      } else if (staffRoles.includes(role)) {
        window.location.href = 'cashier.php';
      } else {
        window.location.href = 'index.php';
      }
    }

    // ── Event wiring ───────────────────────────────────────────────────────────

    el('btnRefresh').addEventListener('click', () => loadOrders().catch((e) => toast(e.message)));

    document.addEventListener('click', (ev) => {
      const markBtn = ev.target.closest('[data-mark-served-id]');
      if (markBtn) {
        const ticketId = Number(markBtn.getAttribute('data-mark-served-id') || 0);
        const ticketNo = String(markBtn.getAttribute('data-mark-served-no') || '').trim();
        const order = allOrders.find((item) => Number(item.ticket_id || item.ticketId || 0) === ticketId)
          || allOrders.find((item) => String(item.ticket_no || item.ticketNo || '') === ticketNo)
          || allOrders.find((item) => String(item.order_id || '') === String(ticketId))
          || allOrders.find((item) => String(item.order_id || '') === String(ticketNo))
          || null;
        if (order) {
          openServeConfirmModal(order);
        } else {
          toast('Unable to find this ticket.');
        }
      }
    });

    el('btnConfirmServe').addEventListener('click', () => {
      markOrderServed(pendingServeOrder || pendingServeTicketId).catch((e) => toast(e.message || 'Unable to update ticket.'));
    });

    el('btnCancelServe').addEventListener('click', closeServeConfirmModal);
    el('btnCloseServeModal').addEventListener('click', closeServeConfirmModal);
    el('serveConfirmModal').addEventListener('click', (ev) => {
      if (ev.target === el('serveConfirmModal')) closeServeConfirmModal();
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && el('serveConfirmModal').style.display === 'flex') {
        closeServeConfirmModal();
      }
    });

    el('btnLogout').addEventListener('click', async () => {
      showRouteLoading('Signing out...');
      try { await api('/api/auth.php?action=logout', { method: 'POST', body: '{}' }); } catch (_e) {}
      window.location.href = 'index.php';
    });

    // ── Boot ───────────────────────────────────────────────────────────────────

    checkSession()
      .then(() => loadOrders())
      .catch((e) => {
        toast(e.message);
        window.location.href = 'index.php';
      });

    // Auto-refresh every 15 seconds
    window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        loadOrders().catch(() => {});
      }
    }, 15000);
  </script>
</body>
</html>


