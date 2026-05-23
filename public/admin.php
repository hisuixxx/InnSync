<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$bootstrapCandidates = [
  __DIR__ . '/../api/bootstrap.php',
  __DIR__ . '/api/bootstrap.php',
  __DIR__ . '/../../api/bootstrap.php',
  __DIR__ . '/../app/api/bootstrap.php',
  __DIR__ . '/../../app/api/bootstrap.php',
];

$bootstrapLoaded = false;
$tried = [];
foreach ($bootstrapCandidates as $candidate) {
  $tried[] = $candidate;
  if (file_exists($candidate)) {
    try {
      require_once $candidate;
      $bootstrapLoaded = true;
      break;
    } catch (Throwable $e) {
      http_response_code(500);
      echo "<h2>Server error while loading bootstrap</h2>";
      echo "<pre>" . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getFile()) . ":" . $e->getLine() . "</pre>";
      if (function_exists('log_error')) { try { log_error('BOOTSTRAP_LOAD_FAILED: ' . $e->getMessage()); } catch (Throwable $_) {} }
      exit;
    }
  }
}

if (! $bootstrapLoaded) {
  http_response_code(500);
  echo "<h2>Server error while loading bootstrap</h2>";
  echo "<p>Could not locate <strong>api/bootstrap.php</strong>. I checked these locations:</p><ul>";
  foreach ($tried as $t) { echo "<li>" . htmlspecialchars($t) . "</li>"; }
  echo "</ul>";
  echo "<p>Ensure your deployment includes the <strong>api</strong> folder and that the file <strong>bootstrap.php</strong> exists. If your project root differs, update the require path in <strong>public/admin.php</strong>.</p>";
  exit;
}

$sessionUser = current_user();
if ($sessionUser === null) {
  header('Location: index.php');
  exit;
}
if ($sessionUser !== null && strtolower((string)($sessionUser['role'] ?? '')) === 'guest') {
  header('Location: guest.php');
  exit;
}
if ($sessionUser !== null && strtolower((string)($sessionUser['role'] ?? '')) === 'staff') {
  header('Location: cashier.php');
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>InnSync HMS + RMS</title>
  <link rel="stylesheet" href="assets/styles.css">
  <style>
    :root {
      --admin-bg: #eef2f8;
      --admin-panel: #ffffff;
      --admin-ink: #1c2533;
      --admin-muted: #607084;
      --admin-line: #d9e0ea;
      --admin-brand: #173f95;
      --admin-brand-dark: #0a1f44;
      --admin-accent: #2f7f74;
      --admin-accent-soft: #e6f4f1;
      --admin-shadow: 0 16px 34px rgba(10, 31, 68, 0.12);
      --admin-shadow-soft: 0 10px 22px rgba(23, 63, 149, 0.08);
      --admin-radius: 18px;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: "Segoe UI Variable", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.45;
      color: var(--admin-ink);
      background:
        radial-gradient(circle at top left, rgba(23, 63, 149, 0.08), transparent 28%),
        radial-gradient(circle at top right, rgba(47, 127, 116, 0.07), transparent 22%),
        linear-gradient(160deg, #f8faff 0%, var(--admin-bg) 100%);
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    :root { --admin-header-height: 76px; }

    .app-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: var(--admin-header-height);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      z-index: 40;
      padding: 16px 20px;
      background: linear-gradient(180deg, rgba(13, 34, 78, 0.97) 0%, rgba(23, 63, 149, 0.95) 100%);
      color: #fff;
      box-shadow: 0 14px 32px rgba(10, 31, 68, 0.16);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(12px);
    }

    .brand-block {
      display: grid;
      gap: 4px;
      min-width: 0;
    }

    .brand-block h1 {
      margin: 0;
      font-size: clamp(1.65rem, 2.2vw, 2.15rem);
      line-height: 1.04;
      letter-spacing: -0.02em;
      font-weight: 750;
      color: #fff;
    }

    .brand-block p {
      margin: 0;
      font-size: 0.92rem;
      color: rgba(255, 255, 255, 0.78);
    }

    .user-block {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      justify-content: flex-end;
    }

    .layout {
      display: grid;
      grid-template-columns: 260px minmax(0, 1fr);
      margin-top: var(--admin-header-height);
      min-height: calc(100vh - var(--admin-header-height));
    }

    .side-panel {
      padding: 16px;
      background: linear-gradient(180deg, #11244f 0%, #0a1835 100%);
      display: flex;
      flex-direction: column;
      gap: 8px;
      border-right: 1px solid rgba(255, 255, 255, 0.08);
      box-shadow: inset -1px 0 0 rgba(255, 255, 255, 0.04);
      position: fixed;
      top: var(--admin-header-height);
      left: 0;
      bottom: 0;
      width: 260px;
      overflow: auto;
    }

    .tab-btn {
      width: 100%;
      min-height: 52px;
      border: 1px solid rgba(255, 255, 255, 0.16);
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
      transition: transform 140ms ease, background 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
    }

    .tab-btn:hover {
      transform: translateY(-1px);
      background: rgba(255, 255, 255, 0.12);
      border-color: rgba(255, 255, 255, 0.28);
    }

    .tab-btn.active {
      background: linear-gradient(120deg, #2f7f74, #4b9a8f);
      color: #fff;
      border-color: rgba(255, 255, 255, 0.12);
      box-shadow: 0 10px 22px rgba(47, 127, 116, 0.24);
      transform: translateY(-1px);
    }

    .content {
      padding: 22px;
      display: grid;
      gap: 18px;
      min-width: 0;
      max-width: 1600px;
      margin-left: 260px;
      height: calc(100vh - var(--admin-header-height));
      overflow: auto;
    }

    .tab-view {
      display: none;
      min-width: 0;
    }

    .tab-view.active {
      display: block;
    }

    .panel,
    .adminx-card,
    .homepage-preview-frame,
    .cashier-live-frame {
      background: var(--admin-panel);
      border: 1px solid rgba(23, 63, 149, 0.12);
      border-radius: 22px;
      box-shadow: var(--admin-shadow-soft);
    }

    .panel {
      padding: 22px;
    }

    .actions-row {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }

    .btn {
      border: none;
      border-radius: 12px;
      padding: 0.78rem 1rem;
      min-height: 42px;
      font-weight: 700;
      font-size: 0.92rem;
      cursor: pointer;
      transition: transform 160ms ease, box-shadow 160ms ease, background 160ms ease, border-color 160ms ease, opacity 160ms ease;
      box-shadow: 0 10px 22px rgba(15, 23, 42, 0.1);
    }

    .btn:hover {
      transform: translateY(-1px);
    }

    .btn.primary {
      background: linear-gradient(120deg, #173f95, #2f7f74);
      color: #fff;
    }

    .btn.gold {
      background: linear-gradient(120deg, #e0bb7c, #c89247);
      color: #1a1207;
    }

    .btn.teal {
      background: linear-gradient(120deg, #2f7f74, #4b9a8f);
      color: #fff;
    }

    .btn.danger {
      background: linear-gradient(120deg, #ef4444, #c43b3b);
      color: #fff;
    }

    .btn.full {
      width: 100%;
    }

    .status {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 0.45rem 0.75rem;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 800;
      background: #e0f2fe;
      color: #0c4a6e;
    }

    .status.pending {
      background: #fff7dd;
      color: #8a5b00;
    }

    .adminx-shell {
      display: grid;
      gap: 16px;
    }

    .adminx-main {
      display: grid;
      gap: 16px;
      min-width: 0;
    }

    .adminx-status-row {
      margin: 0;
    }

    .adminx-top-strip {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }

    .adminx-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .adminx-card {
      position: relative;
      padding: 16px;
      overflow: hidden;
      min-width: 0;
    }

    .adminx-card-lg {
      grid-column: 1 / -1;
    }

    .adminx-card::before {
      content: "";
      position: absolute;
      inset: 0 0 auto 0;
      height: 4px;
      background: linear-gradient(90deg, #173f95, #2f7f74, #c89247);
    }

    .adminx-card-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 10px;
    }

    .adminx-card-head h2 {
      margin: 0;
      font-size: 1.05rem;
      color: #1d3557;
    }

    .adminx-pill {
      display: inline-flex;
      align-items: center;
      min-height: 28px;
      padding: 0.35rem 0.7rem;
      border-radius: 999px;
      background: #eef4ff;
      color: #1d4ed8;
      font-size: 0.78rem;
      font-weight: 800;
      white-space: nowrap;
    }

    .homepage-preview-grid {
      display: grid;
      grid-template-columns: 1.25fr 0.95fr;
      gap: 16px;
      align-items: start;
    }

    .homepage-preview-frame {
      min-height: 920px;
      background: linear-gradient(180deg, #f8fbff 0%, #eef4fb 100%);
      padding: 18px;
    }

    .homepage-preview-shell {
      min-height: 884px;
      border-radius: 22px;
      overflow: hidden;
      background: #fff;
      border: 1px solid #d9e0ea;
    }

    .homepage-editor-grid,
    .cards-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .card {
      background: #fff;
      border: 1px solid #d9e0ea;
      border-radius: 14px;
      box-shadow: var(--admin-shadow-soft);
      padding: 14px;
      min-width: 0;
    }

    .card h4 {
      margin: 0 0 10px;
      font-size: 0.92rem;
      color: #1d3557;
    }

    .hint {
      color: var(--admin-muted);
      font-size: 0.84rem;
    }

    input,
    select,
    textarea {
      font: inherit;
      border: 1px solid #c8d2df;
      border-radius: 10px;
      padding: 10px 12px;
      background: #fff;
      width: 100%;
      box-sizing: border-box;
      color: var(--admin-ink);
    }

    input:focus,
    select:focus,
    textarea:focus {
      outline: none;
      border-color: #88a8ea;
      box-shadow: 0 0 0 4px rgba(34, 89, 197, 0.12);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border: 1px solid #d9e0ea;
      border-radius: 14px;
      overflow: hidden;
    }

    thead th {
      text-align: left;
      background: #f7faff;
      color: #1d3557;
      font-weight: 800;
      transition: transform 140ms ease, background 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
      backdrop-filter: blur(8px);
    }

    th,
    td {
      padding: 11px 10px;
      border-bottom: 1px solid #e5ebf5;
      vertical-align: top;
    }

    tbody tr:hover {
      background: #fbfdff;
    }

    .mini-chart {
      position: relative;
      overflow: hidden;
      border: 1px solid #d9e0ea;
      border-radius: 20px;
      padding: 16px 16px 18px;
      background:
        radial-gradient(circle at top right, rgba(37, 99, 235, 0.08), transparent 28%),
        linear-gradient(180deg, #ffffff, #f7f9fe);
      box-shadow: 0 16px 32px rgba(23, 63, 149, 0.08);
      min-height: 340px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .mini-chart-head h3 {
      margin: 0;
      font-size: 1rem;
      font-weight: 800;
      color: #1d3557;
    }

    .mini-chart-head p {
      margin: 4px 0 0;
      font-size: 0.84rem;
      color: #6a7483;
    }

    .mini-chart-chip {
      flex: 0 0 auto;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 999px;
      padding: 7px 10px;
      background: rgba(37, 99, 235, 0.1);
      color: #1d4ed8;
      font-weight: 800;
      font-size: 0.78rem;
      border: 1px solid rgba(37, 99, 235, 0.12);
      white-space: nowrap;
    }

    .sales-chart {
      position: relative;
      z-index: 1;
      min-height: 250px;
      flex: 1;
    }

    .sales-chart-empty {
      min-height: 250px;
      display: grid;
      place-items: center;
      border: 1px dashed #d4ddeb;
      border-radius: 16px;
      background: linear-gradient(180deg, #fff, #f8fbff);
      color: #6a7483;
      font-size: 0.92rem;
      text-align: center;
      padding: 20px;
    }

    .sales-chart-footer {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      color: #6a7483;
      font-size: 0.82rem;
      z-index: 1;
    }

    .sales-chart-footer strong {
      color: #1d3557;
    }

    .sales-donut-layout {
      display: grid;
      grid-template-columns: minmax(220px, 1.1fr) minmax(160px, 0.9fr);
      gap: 14px;
      align-items: center;
    }

    .sales-donut-legend {
      display: grid;
      gap: 8px;
      align-self: stretch;
    }

    .sales-donut-legend-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 9px 10px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.86);
      border: 1px solid #e5ebf5;
      box-shadow: 0 8px 16px rgba(23, 63, 149, 0.05);
      font-size: 0.84rem;
    }

    .sales-donut-legend-item strong {
      color: #1d3557;
      font-size: 0.9rem;
    }

    .sales-donut-legend-left {
      display: flex;
      align-items: center;
      gap: 8px;
      min-width: 0;
    }

    .sales-donut-legend-swatch {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      flex: 0 0 auto;
      box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.8);
    }

    .sales-donut-center-label {
      font-size: 0.82rem;
      fill: #6a7483;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .sales-donut-center-value {
      font-size: 1.5rem;
      fill: #173f95;
      font-weight: 800;
    }

    .sales-donut-center-subtitle {
      font-size: 0.72rem;
      fill: #7b8597;
    }

    .sales-chart-footer,
    .homepage-preview-note,
    .hint,
    .homepage-preview-muted {
      color: var(--admin-muted);
    }

    .cashier-live-shell {
      display: grid;
      gap: 12px;
      min-height: 78vh;
    }

    .cashier-live-frame {
      width: 100%;
      min-height: 78vh;
      overflow: hidden;
    }

    .modal {
      position: fixed;
      inset: 0;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(5, 10, 18, 0.58);
      z-index: 1040;
    }

    .modal.open {
      display: flex;
    }

    .modal-card {
      width: min(620px, 100%);
      background: #fff;
      border-radius: 20px;
      padding: 20px;
      display: grid;
      gap: 12px;
      box-shadow: 0 24px 70px rgba(2, 6, 23, 0.3);
    }

    #serviceModal {
      align-items: flex-start;
      justify-content: center;
      overflow-y: auto;
      padding-top: 24px;
      padding-bottom: 24px;
    }

    #serviceModal .modal-card {
      margin: 0 auto;
      width: min(660px, calc(100vw - 32px));
      max-height: calc(100vh - 48px);
      overflow: auto;
    }

    #serviceModal .service-upload-row {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
      align-items: start;
      padding: 14px;
      border: 1px solid #d9e0ea;
      border-radius: 16px;
      background: linear-gradient(180deg, #f9fbff, #f4f7fb);
    }

    #serviceModal .service-upload-row .service-file-tools {
      display: flex;
      gap: 8px;
      align-items: center;
      flex-wrap: wrap;
    }

    #serviceModal .service-upload-row input[type="file"] {
      width: min(100%, 260px);
      max-width: 100%;
      padding: 9px 10px;
      border-radius: 10px;
      border: 1px dashed #b9c6da;
      background: #fff;
    }

    #serviceModal .service-upload-row .hint {
      grid-column: 1 / -1;
    }

    #serviceModal .service-actions {
      display: flex;
      gap: 8px;
      margin-top: 12px;
      flex-wrap: wrap;
      justify-content: flex-end;
    }

    #serviceModal .service-actions .btn,
    #serviceModal .service-file-tools .btn {
      min-width: 108px;
    }

    #serviceModal .service-file-tools label {
      min-height: 42px;
      display: inline-flex;
      align-items: center;
      white-space: nowrap;
    }

    .modal-card h3 {
      margin: 0;
      color: #1f3652;
    }

    .modal-card .full {
      width: 100%;
    }

    .print-header {
      display: none;
      text-align: center;
      margin-bottom: 16px;
      border-bottom: 2px solid #173f95;
      padding-bottom: 10px;
    }

    .print-header h2 {
      margin: 0;
      color: #173f95;
      font-size: 1.3rem;
    }

    .print-header p {
      margin: 4px 0 0;
      color: #6b7280;
      font-size: 0.85rem;
    }

    .homepage-preview-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 18px;
      align-items: start;
    }

    .cashier-live-shell {
      display: grid;
      gap: 12px;
      min-height: 78vh;
    }

    .cashier-live-frame {
      width: 100%;
      min-height: 78vh;
      border: 1px solid #d9e0ea;
      border-radius: 18px;
      background: #fff;
      box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
      overflow: hidden;
    }

    .homepage-preview-hero {
      position: relative;
      min-height: 520px;
      overflow: hidden;
      background: #0f274f;
    }

    .homepage-preview-video {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      filter: saturate(0.95);
    }

    .homepage-preview-overlay {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(0, 0, 0, 0.32);
      padding: 24px;
    }

    .homepage-preview-copy {
      padding: 24px 26px;
      color: #fff;
      text-align: center;
      max-width: 760px;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }

    .homepage-preview-eyebrow {
      margin: 0 0 10px;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-size: 0.8rem;
      color: #f3d9ab;
      font-weight: 700;
    }

    .homepage-preview-copy h3 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      font-size: clamp(2.6rem, 5vw, 4.3rem);
      line-height: 0.94;
      text-transform: uppercase;
      letter-spacing: 1px;
      max-width: 9ch;
    }

    .homepage-preview-copy p {
      max-width: 44ch;
      margin: 16px auto 0;
      font-size: 1rem;
      line-height: 1.6;
      color: rgba(255, 255, 255, 0.92);
    }

    .homepage-preview-actions {
      margin-top: 22px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: center;
    }

    .homepage-preview-pill {
      min-height: 42px;
      padding: 0 16px;
      border-radius: 999px;
      border: 1px solid rgba(255, 255, 255, 0.25);
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
      display: inline-flex;
      align-items: center;
      font-size: 0.9rem;
      font-weight: 700;
    }

    .homepage-preview-visual-label {
      max-width: 18ch;
      text-align: center;
      color: #2e3136;
      font-weight: 800;
      letter-spacing: 0.02em;
      text-transform: uppercase;
      line-height: 1.35;
      background: rgba(255, 255, 255, 0.32);
      border: 1px solid rgba(255, 255, 255, 0.35);
      border-radius: 18px;
      padding: 16px 18px;
      backdrop-filter: blur(2px);
    }

    .homepage-preview-bottom {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
      padding: 18px;
      background: #f8fbff;
      border-top: 1px solid #e3eaf2;
    }

    .homepage-preview-panel {
      border: 1px solid #dbe4ef;
      border-radius: 16px;
      background: #fff;
      padding: 14px;
    }

    .homepage-preview-panel h4 {
      margin: 0 0 10px;
      font-size: 0.95rem;
      color: #1d3557;
    }

    .homepage-preview-list {
      display: grid;
      gap: 10px;
    }

    .homepage-preview-card {
      border-radius: 14px;
      border: 1px solid #dbe4ef;
      background: #f7fafc;
      padding: 10px 12px;
      font-size: 0.88rem;
      color: #2b3b4f;
    }

    .homepage-preview-muted {
      color: #6a7483;
      font-size: 0.88rem;
    }

    .homepage-preview-note {
      margin: 10px 0 0;
      font-size: 0.9rem;
      color: #5b6472;
    }

    .homepage-edit-actions {
      align-content: start;
    }

    .homepage-edit-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .homepage-edit-card h4 {
      margin-bottom: 6px;
    }

    .homepage-edit-card .hint {
      margin: 0;
    }

    .modal-wide {
      width: min(920px, calc(100vw - 32px));
      max-width: 920px;
    }

    .modal-wide .modal-body {
      max-height: min(72vh, 760px);
      overflow: auto;
    }

  
    .chart-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
      margin-top: 14px;
    }

    .mini-chart-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
      z-index: 1;
    }

    .mini-chart-head h3 {
      margin: 0;
      font-size: 1rem;
      font-weight: 800;
      color: #1d3557;
    }

    .mini-chart-head p {
      margin: 4px 0 0;
      font-size: 0.84rem;
      color: #6a7483;
    }

    .mini-chart-chip {
      flex: 0 0 auto;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border-radius: 999px;
      padding: 7px 10px;
      background: rgba(37, 99, 235, 0.1);
      color: #1d4ed8;
      font-weight: 800;
      font-size: 0.78rem;
      border: 1px solid rgba(37, 99, 235, 0.12);
      white-space: nowrap;
    }

    .sales-chart,
    .sales-chart svg {
      position: relative;
      z-index: 1;
      min-height: 250px;
      flex: 1;
      width: 100%;
      display: block;
      overflow: visible;
    }

    .sales-chart-empty,
    .mini-chart-bar span {
      color: #5b6472;
    }

    .featured-services-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 14px;
    }

    .featured-service-editor {
      border: 1px solid #d9e0ea;
      border-radius: 14px;
      padding: 14px;
      background: #f8fafc;
      display: grid;
      gap: 10px;
    }

    .featured-service-editor h5 {
      margin: 0;
      font-size: 0.95rem;
      color: #1d3557;
      font-weight: 700;
    }

    .featured-service-editor input,
    .featured-service-editor textarea {
      font: inherit;
      border: 1px solid #c8d2df;
      border-radius: 8px;
      padding: 8px 10px;
      background: #fff;
      width: 100%;
      box-sizing: border-box;
      font-size: 0.9rem;
    }

    .featured-service-editor textarea {
      min-height: 60px;
      resize: vertical;
    }

    .menu-thumb,
    .room-thumb {
      width: 56px;
      height: 56px;
      object-fit: cover;
      border-radius: 12px;
      border: 1px solid #d9e0ea;
      background: #fff;
      display: block;
    }

    /* ── Print styles ── */
    @media print {
      body * { visibility: hidden; }
      #reportsPrintArea, #reportsPrintArea * { visibility: visible; }
      #reportsPrintArea {
        position: fixed;
        inset: 0;
        padding: 24px;
        background: #fff;
        font-size: 12px;
      }
      #reportsPrintArea table { width: 100%; border-collapse: collapse; }
      #reportsPrintArea th,
      #reportsPrintArea td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
      #reportsPrintArea th { background: #f0f4ff; color: #173f95; font-weight: 700; }
      .print-header { display: block !important; }
    }

    .print-header {
      display: none;
      text-align: center;
      margin-bottom: 16px;
      border-bottom: 2px solid #173f95;
      padding-bottom: 10px;
    }

    .print-header h2 { margin: 0; color: #173f95; font-size: 1.3rem; }
    .print-header p  { margin: 4px 0 0; color: #6b7280; font-size: 0.85rem; }

    @media (max-width: 1180px) {
      .adminx-top-strip,
      .chart-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .homepage-preview-grid,
      .sales-donut-layout {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 900px) {
      .layout {
        grid-template-columns: 1fr;
      }

      .side-panel {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 8px;
      }

      .tab-btn {
        width: calc(50% - 4px);
      }

      .adminx-grid,
      .homepage-editor-grid,
      .cards-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 640px) {
      .app-header {
        padding: 14px 16px;
        flex-direction: column;
        align-items: flex-start;
      }

      .user-block {
        width: 100%;
        justify-content: flex-start;
      }

      .content {
        padding: 14px;
      }

      .adminx-top-strip,
      .chart-grid {
        grid-template-columns: 1fr;
      }

      .tab-btn {
        width: 100%;
      }
    }

  </style>
</head>
<body>
  <header class="app-header">
    <div class="brand-block">
      <h1>InnSync </h1>
      <p>Imelda's Garden Hotel and Restaurant</p>
      <div style="margin-top: 10px; display: flex; gap: 10px; font-size: 0.9em;">
        <a href="admin.php" style="color: white; text-decoration: none; background: #0A1F44; padding: 5px 10px; border-radius: 4px; display: inline-block;">Admin Dashboard</a>
      </div>
    </div>
    <div class="user-block">
      <span id="sessionUser"><?php echo htmlspecialchars($sessionUser['name'] ?? 'InnSync Admin', ENT_QUOTES, 'UTF-8'); ?> (Admin)</span>
      <button id="btnLogout" class="btn danger">Logout</button>
    </div>
  </header>

  <main class="layout">
    <aside class="side-panel">
      <button class="tab-btn active" data-tab="dashboard">Dashboard</button>
      <button class="tab-btn" data-tab="homepage">Homepage</button>
      <button class="tab-btn" data-tab="restaurant">Restaurant Menu</button>
      <button class="tab-btn" data-tab="rooms">Room Management</button>
      <button class="tab-btn" data-tab="services">Services</button>
      <button class="tab-btn" data-tab="cashier">Front Desk Live</button>
      <button class="tab-btn" data-tab="hotel">Reservations</button>
      <button class="tab-btn" data-tab="reports">Reports</button>
      <button class="tab-btn" data-tab="logs">Audit Logs</button>
      <button class="tab-btn" data-tab="users">Users</button>
      <button class="tab-btn" data-tab="feedback">Feedback</button>

    </aside>

    <section class="content">
      <section id="view-dashboard" class="tab-view active">
        <div class="adminx-shell">
          <div class="adminx-main">
            <div class="actions-row adminx-status-row">
              <span id="liveStatus" class="status pending">Live: Connecting</span>
            </div>

            <div class="adminx-top-strip" id="dashboardCards"></div>

            <section class="adminx-card" style="grid-column: 1 / -1; margin-bottom: 14px;">
                <div class="adminx-card-head">
                  <h2>Figures &amp; Charts</h2>
                  <span class="adminx-pill">Visual summary</span>
                </div>
                <div style="display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 14px; margin-top: 12px;">
                  <div class="mini-chart">
                    <div class="mini-chart-head">
                      <div>
                        <h3>Restaurant Sales - Daily</h3>
                        <p>Last 30 days trend</p>
                      </div>
                      <span class="mini-chart-chip" id="dashboardSalesDailyMeta">Loading...</span>
                    </div>
                    <div id="dashboardSalesDailyChart" class="sales-chart"></div>
                    <div class="sales-chart-footer">
                      <span>Best viewed as a trend line</span>
                      <strong id="dashboardSalesDailyBest">--</strong>
                    </div>
                  </div>
                  <div class="mini-chart">
                    <div class="mini-chart-head">
                      <div>
                        <h3>Restaurant Sales - Monthly</h3>
                        <p>Year-to-date revenue bars</p>
                      </div>
                      <span class="mini-chart-chip" id="dashboardSalesMonthlyMeta">Loading...</span>
                    </div>
                    <div id="dashboardSalesMonthlyChart" class="sales-chart"></div>
                    <div class="sales-chart-footer">
                      <span>Compare monthly momentum</span>
                      <strong id="dashboardSalesMonthlyBest">--</strong>
                    </div>
                  </div>
                  <div class="mini-chart">
                    <div class="mini-chart-head">
                      <div>
                        <h3>Restaurant Sales - Yearly</h3>
                        <p>Revenue split by year</p>
                      </div>
                      <span class="mini-chart-chip" id="dashboardSalesYearlyMeta">Loading...</span>
                    </div>
                    <div id="dashboardSalesYearlyChart" class="sales-chart"></div>
                    <div class="sales-chart-footer">
                      <span>Best for long-term performance</span>
                      <strong id="dashboardSalesYearlyBest">--</strong>
                    </div>
                  </div>
                </div>
              </section>

            <div class="adminx-grid">

              <!-- Market Opportunities — horizontal confidence bar chart -->
              <section class="adminx-card adminx-card-lg">
                <div class="adminx-card-head">
                  <h2>Market Opportunities</h2>
                  <span class="adminx-pill" id="dashboardSignalCount">0 signals</span>
                </div>
                <div id="dashboardInsightsChart" style="display:grid;gap:10px;margin-top:8px;"></div>
              </section>

              <!-- Top Selling Menu — horizontal bar chart -->
              <section class="adminx-card">
                <div class="adminx-card-head">
                  <h2>Top Selling Menu</h2>
                  <span class="adminx-pill">Menu movers</span>
                </div>
                <div id="dashboardTopMenuChart" style="display:grid;gap:8px;margin-top:8px;"></div>
              </section>

              <!-- Sales by Payment Method — donut chart -->
              <section class="adminx-card">
                <div class="adminx-card-head">
                  <h2>Payment Method Mix</h2>
                  <span class="adminx-pill">Mix</span>
                </div>
                <div id="dashboardMethodChart" style="display:flex;flex-direction:column;align-items:center;gap:12px;margin-top:8px;"></div>
              </section>

              <!-- Hourly Sales Curve — bar chart -->
              <section class="adminx-card">
                <div class="adminx-card-head">
                  <h2>Hourly Sales Curve</h2>
                  <span class="adminx-pill">Current window</span>
                </div>
                <div id="dashboardHourlyChart" style="margin-top:8px;"></div>
              </section>

              <!-- Performance Split — gauge + KPI cards -->
              <section class="adminx-card">
                <div class="adminx-card-head">
                  <h2>Performance Split</h2>
                  <span class="adminx-pill">Efficiency</span>
                </div>
                <div style="display:grid;gap:10px;margin-top:8px;">
                  <div style="text-align:center;">
                    <svg id="dashboardGaugeSvg" viewBox="0 0 120 70" width="100%" style="max-width:180px;display:block;margin:0 auto;">
                      <path d="M10,60 A50,50 0 0,1 110,60" fill="none" stroke="#e6edf7" stroke-width="12" stroke-linecap="round"/>
                      <path id="dashboardGaugeArc" d="M10,60 A50,50 0 0,1 110,60" fill="none" stroke="url(#gaugeGrad)" stroke-width="12" stroke-linecap="round" stroke-dasharray="157" stroke-dashoffset="157"/>
                      <defs>
                        <linearGradient id="gaugeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                          <stop offset="0%" stop-color="#10b981"/>
                          <stop offset="100%" stop-color="#1d4ed8"/>
                        </linearGradient>
                      </defs>
                      <text x="60" y="58" text-anchor="middle" font-size="14" font-weight="800" fill="#173f95" id="dashboardGaugeLabel">0%</text>
                      <text x="60" y="68" text-anchor="middle" font-size="6" fill="#6a7483">Processed</text>
                    </svg>
                  </div>
                  <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <div style="background:#f7faff;border:1px solid #dbe5f2;border-radius:12px;padding:10px;text-align:center;">
                      <div style="font-size:0.72rem;color:#173f95;font-weight:700;text-transform:uppercase;letter-spacing:0.4px;">Avg Order</div>
                      <div style="font-size:1.1rem;font-weight:800;color:#173f95;margin-top:4px;" id="dashboardAvgOrder">₱0.00</div>
                    </div>
                    <div style="background:#f7faff;border:1px solid #dbe5f2;border-radius:12px;padding:10px;text-align:center;">
                      <div style="font-size:0.72rem;color:#173f95;font-weight:700;text-transform:uppercase;letter-spacing:0.4px;">Revenue</div>
                      <div style="font-size:1.1rem;font-weight:800;color:#173f95;margin-top:4px;" id="dashboardRevenue">₱0.00</div>
                    </div>
                  </div>
                </div>
              </section>

            </div><!-- /.adminx-grid -->
          </div><!-- /.adminx-main -->
        </div><!-- /.adminx-shell -->
      </section><!-- /#view-dashboard -->

      <section id="view-homepage" class="tab-view">
        <div class="panel">
          <h2>Homepage Editor</h2>
          <div class="actions-row">
            <button id="btnRefreshHomepage" class="btn primary" type="button">Refresh Homepage</button>
           </div>
          <div class="homepage-preview-grid">
            <div>
              <div class="homepage-preview-frame">
                <div id="homepagePreview" class="homepage-preview-shell" aria-live="polite"></div>
              </div>
              <p class="homepage-preview-note">Use the edit buttons on the right to change each homepage section in a modal.</p>
            </div>
            <div class="cards-grid homepage-editor-grid homepage-edit-actions">
              <div class="card homepage-edit-card">
                <div>
                  <h4>Hero & Announcement</h4>
                  <p class="hint">Title, subtitle, video, button text, and hero description.</p>
                </div>
                <button id="btnEditHomepageHero" class="btn gold" type="button">Edit</button>
              </div>
              <div class="card homepage-edit-card">
                <div>
                  <h4>Featured Services</h4>
                  <p class="hint">Edit the three service cards shown on the homepage.</p>
                </div>
                <button id="btnEditHomepageServices" class="btn gold" type="button">Edit</button>
              </div>
              <div class="card homepage-edit-card">
                <div>
                  <h4>Featured Menu</h4>
                  <p class="hint">Choose which food and drink items appear.</p>
                </div>
                <button id="btnEditHomepageMenu" class="btn gold" type="button">Edit</button>
              </div>
              <div class="card homepage-edit-card">
                <div>
                  <h4>Featured Rooms</h4>
                  <p class="hint">Choose which rooms appear.</p>
                </div>
                <button id="btnEditHomepageRooms" class="btn gold" type="button">Edit</button>
              </div>
            </div>
          </div>
          <p class="hint" id="homepageStatus">Load the current homepage content or edit sections in their modals.</p>
        </div>
      </section>

      <div id="homepageHeroModal" class="modal" onclick="closeModal('homepageHeroModal')">
        <div class="modal-card" onclick="event.stopPropagation()">
          <div class="modal-header">
            <h3>Edit Hero & Announcement</h3>
            <button class="modal-close" type="button" onclick="closeModal('homepageHeroModal')">×</button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="homepageBannerTitle">Hero Title</label>
              <input id="homepageBannerTitle" type="text" placeholder="Banner title">
            </div>
            <div class="form-group">
              <label for="homepageBannerSubtitle">Hero Subtitle</label>
              <input id="homepageBannerSubtitle" type="text" placeholder="Banner subtitle">
            </div>
            <div class="form-group">
              <label for="homepageVideoUrl">Hero Video URL</label>
              <input id="homepageVideoUrl" type="text" placeholder="Video URL (e.g., ../img/vid.mp4)">
            </div>
            <div class="form-group">
              <label for="homepageButtonText">Hero Button Text</label>
              <input id="homepageButtonText" type="text" placeholder="Button text" value="BOOK A RESERVATION">
            </div>
            <div class="form-group">
              <label for="homepageAnnouncementText">Hero Description</label>
              <textarea id="homepageAnnouncementText" rows="8" placeholder="Hero description"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeModal('homepageHeroModal')">Cancel</button>
            <button id="btnSaveHomepageHero" class="btn gold" type="button">Save Hero</button>
          </div>
        </div>
      </div>

      <div id="homepageServicesModal" class="modal" onclick="closeModal('homepageServicesModal')">
        <div class="modal-card modal-wide" onclick="event.stopPropagation()">
          <div class="modal-header">
            <h3>Edit Featured Services</h3>
            <button class="modal-close" type="button" onclick="closeModal('homepageServicesModal')">×</button>
          </div>
          <div class="modal-body">
            <div id="homepageFeaturedServices" class="featured-services-grid"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeModal('homepageServicesModal')">Cancel</button>
            <button id="btnSaveHomepageServices" class="btn gold" type="button">Save Services</button>
          </div>
        </div>
      </div>

      <div id="homepageMenuModal" class="modal" onclick="closeModal('homepageMenuModal')">
        <div class="modal-card modal-wide" onclick="event.stopPropagation()">
          <div class="modal-header">
            <h3>Edit Featured Menu</h3>
            <button class="modal-close" type="button" onclick="closeModal('homepageMenuModal')">×</button>
          </div>
          <div class="modal-body">
            <div id="homepageFeaturedMenus" class="multi-checkbox-grid"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeModal('homepageMenuModal')">Cancel</button>
            <button id="btnSaveHomepageMenu" class="btn gold" type="button">Save Menu</button>
          </div>
        </div>
      </div>

      <div id="homepageRoomsModal" class="modal" onclick="closeModal('homepageRoomsModal')">
        <div class="modal-card modal-wide" onclick="event.stopPropagation()">
          <div class="modal-header">
            <h3>Edit Featured Rooms</h3>
            <button class="modal-close" type="button" onclick="closeModal('homepageRoomsModal')">×</button>
          </div>
          <div class="modal-body">
            <div id="homepageFeaturedRooms" class="multi-checkbox-grid"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" onclick="closeModal('homepageRoomsModal')">Cancel</button>
            <button id="btnSaveHomepageRooms" class="btn gold" type="button">Save Rooms</button>
          </div>
        </div>
      </div>

      <section id="view-archives" class="tab-view">
        <div class="actions-row">
          <input id="archiveSearch" type="search" placeholder="Search archives" style="margin-left:8px;">
        </div>
        <div class="panel">
          <h2>Archived Reservations</h2>
          <table id="archivedReservationsTable">
            <thead><tr><th>Code</th><th>Guest</th><th>Stay</th><th>Room</th><th>Status</th><th>Archived At</th></tr></thead>
            <tbody id="archivedReservationsBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-restaurant" class="tab-view">
        <div class="panel">
          <h2>Restaurant Menu Management</h2>
          <div class="actions-row">
            <button id="btnAddMenuItem" class="btn primary">Add New Menu Item</button>
            <input id="menuSearch" type="search" placeholder="Search menu items">
          </div>
          <input id="menuCategoryFilter" type="hidden" value="">
          <div id="menuCategoryChips" class="category-chip-wrap" aria-label="Menu categories"></div>
          <table id="menuTable">
            <thead><tr><th>Menu ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Availability</th><th>Actions</th></tr></thead>
            <tbody id="menuBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-rooms" class="tab-view">
        <div class="panel">
          <h2>Room Management</h2>
          <div class="actions-row">
            <button id="btnAddRoom" class="btn primary">Add New Room</button>
            <input id="roomSearch" type="search" placeholder="Search rooms">
            <select id="roomStatusFilter">
              <option value="">All Status</option>
              <option value="available">Available</option>
              <option value="occupied">Occupied</option>
              <option value="maintenance">Maintenance</option>
            </select>
          </div>
          <input id="roomCategoryFilter" type="hidden" value="">
          <input id="roomTypeFilter" type="hidden" value="">
          <div id="roomCategoryChips" class="category-chip-wrap" aria-label="Room categories"></div>
          <table id="roomTable">
            <thead><tr><th>Room #</th><th>Image</th><th>Type</th><th>Capacity</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="roomBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-feedback" class="tab-view">
        <div class="panel">
          <h2>Feedback</h2>
          <div class="actions-row">
            <button id="btnRefreshFeedback" class="btn primary" type="button">Refresh Feedback</button>
          </div>
          <table id="feedbackAdminTable">
            <thead><tr><th>Guest</th><th>Rating</th><th>Comment</th><th>Status</th></tr></thead>
            <tbody id="feedbackAdminBody"></tbody>
          </table>
          <p class="hint">Feedback is anonymous and auto-published. No approval step is required.</p>
        </div>
      </section>

      <section id="view-users" class="tab-view">
        <div class="panel">
          <h2>Users</h2>
          <div class="actions-row">
            <button id="btnRefreshUsers" class="btn primary" type="button">Refresh Users</button>
            <input id="userSearch" type="search" placeholder="Search name, email, phone, or position">
            <select id="userRoleFilter">
              <option value="">All Roles</option>
              <option value="admin">Admin</option>
              <option value="staff">Front Desk</option>
              <option value="kitchen">Kitchen</option>
              <option value="guest">Guest</option>
            </select>
            <select id="userStatusFilter">
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="locked">Locked</option>
              <option value="disabled">Disabled</option>
            </select>
          </div>
          <table id="usersTable">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Profile Info</th><th>Joined</th><th>Last Login</th></tr></thead>
            <tbody id="usersBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-hotel" class="tab-view">
        <div class="actions-row">
          <button id="btnReservationModal" class="btn primary">Room Booking</button>
          <button id="btnArchiveAll" class="btn danger">Archive All</button>
          <button id="btnViewArchives" class="btn" style="margin-left:8px;">Archives</button>
          <input id="reservationSearch" type="search" placeholder="Search reservation or guest">
          <select id="reservationStatusFilter">
            <option value="">All Status</option>
            <option>Pending</option>
            <option>Confirmed</option>
            <option>Checked_In</option>
            <option>Checked_Out</option>
            <option>Cancelled</option>
          </select>
        </div>
        <div class="panel">
          <h2>Reservation Details</h2>
          <table id="reservationsTable">
            <thead><tr><th>Code</th><th>Guest</th><th>Stay</th><th>Room</th><th>Source</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="reservationsBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-services" class="tab-view">
        <div class="actions-row">
          <button id="btnAddService" class="btn primary">Add Service</button>
          <input id="serviceSearch" type="search" placeholder="Search services" style="margin-left:8px;">
        </div>
        <div class="panel">
          <h2>Services Catalog</h2>
          <table id="servicesTable">
            <thead><tr><th>Name</th><th>Image</th><th>Description</th><th>Price</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody id="servicesBody"></tbody>
          </table>
        </div>

        <div class="panel" style="margin-top:12px;">
          <h2>Service Requests</h2>
          <table id="adminServiceRequestsTable">
            <thead><tr><th>Time</th><th>Guest</th><th>Service</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="adminServiceRequestsBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-reports" class="tab-view">
        <div class="actions-row" style="flex-wrap:wrap;gap:8px;">
          <button class="btn primary" id="btnPrintReport" type="button">🖨 Print Report</button>
          <button class="btn teal" id="btnExportPdf" type="button">📄 Export PDF</button>
        </div>
        <div id="reportsPrintArea" class="panel">
          <div class="print-header">
            <h2>InnSync — Revenue Trends Report</h2>
            <p>Imelda's Garden Hotel and Restaurant &nbsp;·&nbsp; <span id="printDate"></span></p>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
            <h2 style="margin:0;">Revenue Trends</h2>
            <span id="reportGeneratedAt" style="font-size:0.82rem;color:#6b7280;"></span>
          </div>
          <table id="revenueTable">
            <thead><tr><th>Date</th><th>Total</th><th>Hotel</th><th>Restaurant</th></tr></thead>
            <tbody id="revenueBody"></tbody>
          </table>
        </div>
      </section>

      <section id="view-logs" class="tab-view">
        <div class="actions-row">
          <button id="btnRefreshLogs" class="btn primary">Refresh Logs</button>
        </div>
        <div class="panel">
          <h2>Audit Activity Log</h2>
          <table id="auditLogsTable">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Module</th><th>Entity</th></tr></thead>
            <tbody id="auditLogsBody"></tbody>
          </table>
        </div>
</section>

      <section id="view-cashier" class="tab-view">
        <div class="cashier-live-shell">
          <iframe
            class="cashier-live-frame"
            src="cashier.php"
            title="Cashier Live"
            loading="lazy"
          ></iframe>
        </div>
      </section>

    </section>
  </main>

  <div id="loginModal" class="modal open">
    <div class="modal-card">
      <h3>Admin Double Verification</h3>
      <input id="adminVerifyPassword" type="password" placeholder="Enter admin verification password">
      <button id="btnAdminVerify" class="btn primary full">Verify Access</button>
      <p class="hint">Admin dashboard requires a second password verification.</p>
      <p id="adminVerifyDebug" class="hint" style="display:none;color:#b91c1c;font-weight:700;"></p>
    </div>
  </div>

  <div id="reservationModal" class="modal">
    <div class="modal-card" style="width:min(96vw, 1280px);max-width:1280px;min-height:calc(100vh - 48px);padding:0;overflow:hidden;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid #e6edf7;background:#f8fbff;">
        <div>
          <h3 style="margin:0;">Front Desk Room Booking</h3>
          <p class="hint" style="margin:4px 0 0;">Reuse the front desk booking flow directly inside admin.</p>
        </div>
        <button id="btnCloseReservationModal" type="button" class="btn" onclick="closeModal('reservationModal')">Close</button>
      </div>
      <iframe
        id="reservationBookingFrame"
        title="Front Desk Room Booking"
        src="cashier.php?view=booking&embedded=1"
        style="width:100%;flex:1;border:0;min-height:calc(100vh - 160px);background:#fff;"
      ></iframe>
    </div>
  </div>
  
  <div id="reservationDetailsModal" class="modal">
    <div class="modal-card" style="max-width:640px;">
      <h3>Reservation Details</h3>
      <div id="reservationDetailsBody" style="display:grid;gap:8px;">
        <div><strong>Reservation:</strong> <span id="rdReservationCode">-</span></div>
        <div><strong>Status:</strong> <span id="rdStatus">-</span></div>
        <div><strong>Check-in / Check-out:</strong> <span id="rdCheckIn">-</span> to <span id="rdCheckOut">-</span></div>
        <div><strong>Guest:</strong> <span id="rdGuestName">-</span> &middot; <span id="rdGuestEmail">-</span> &middot; <span id="rdGuestPhone">-</span></div>
        <div><strong>Rooms:</strong> <span id="rdRooms">-</span></div>
        <div><strong>Source:</strong> <span id="rdSource">-</span></div>
        <div><strong>Booked by:</strong> <span id="rdCreatedBy">-</span></div>
        <div><strong>Booked at:</strong> <span id="rdCreatedAt">-</span></div>
        <div><strong>Guest count:</strong> <span id="rdGuestCount">-</span></div>
        <div><strong>Total amount:</strong> <span id="rdTotalAmount">-</span></div>
        <section class="adminx-card" style="grid-column: 1 / -1; margin-top: 8px;">
          <div class="adminx-card-head">
            <h2>Front Desk Transaction</h2>
            <span class="adminx-pill" id="frontDeskSummaryMeta">Reservation linked</span>
          </div>
          <div id="rdTransactionBody" style="display:grid;gap:8px;margin-top:12px;"></div>
        </section>
        <div><strong>Special requests:</strong><div id="rdRequests" style="padding:8px;border:1px solid #e6e9ef;border-radius:6px;background:#fff"></div></div>
        <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;"><button id="rdCloseBtn" class="btn">Close</button></div>
      </div>
    </div>
  </div>

  <div id="menuItemModal" class="modal">
    <div class="modal-card">
      <h3 id="menuModalTitle">Add Menu Item</h3>
      <input id="menuItemId" type="hidden">
      <div class="form-field-wrapper">
        <input id="menuItemName" type="text" placeholder="Item Name">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="menuItemDescription" type="text" placeholder="Description">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="menuItemPrice" type="number" placeholder="Price" step="0.01">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <select id="menuItemCategory">
          <option value="">Select Category</option>
        </select>
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="menuItemImageUrl" type="text" placeholder="Image URL (optional)">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper" style="display:flex;align-items:center;gap:8px;">
        <input id="menuItemImageFile" type="file" accept="image/*">
        <button id="btnUploadMenuImage" class="btn">Upload</button>
        <div id="menuItemImagePreview" style="min-width:48px;min-height:36px;"></div>
      </div>
      <div class="form-field-wrapper">
        <select id="menuItemAvailability">
          <option value="available">Available</option>
          <option value="unavailable">Unavailable</option>
          <option value="archived">Archived</option>
        </select>
        <div class="form-error-message"></div>
      </div>
      <button id="btnSaveMenuItem" class="btn primary full">Save Item</button>
      <button id="btnDeleteMenuItem" class="btn danger full" style="display:none;">Delete Item</button>
    </div>
  </div>

  
  <div id="serviceModal" class="modal">
    <div class="modal-card">
      <h3 id="serviceModalTitle">Add Service</h3>
      <input id="serviceId" type="hidden">

      <div class="form-field-wrapper">
        <input id="serviceName" type="text" placeholder="Service Name">
        <div class="form-error-message"></div>
      </div>

      <div class="form-field-wrapper">
        <textarea id="serviceDescription" placeholder="Description"></textarea>
        <div class="form-error-message"></div>
      </div>

      <div class="form-field-wrapper">
        <input id="servicePrice" type="number" step="0.01" placeholder="Price">
        <div class="form-error-message"></div>
      </div>

      <div class="form-field-wrapper">
        <input id="serviceImage" type="text" placeholder="Image URL (optional)">
        <div class="form-error-message"></div>
      </div>

      <div class="form-field-wrapper service-upload-row">
        <div class="service-file-tools">
          <label for="serviceImageFile" id="serviceImageFileLabel" style="cursor:pointer;padding:8px 10px;border:1px solid #c8d2df;border-radius:8px;background:#fff;color:#20365f;">Choose image…</label>
          <input id="serviceImageFile" type="file" accept="image/*" aria-labelledby="serviceImageFileLabel" aria-describedby="serviceImageFileHelp" style="min-width:0;">
          <button id="btnUploadServiceImage" class="btn" type="button">Upload</button>
        </div>
        <div id="serviceImagePreview" style="min-width:48px;min-height:36px;"></div>
        <div id="serviceImageFileHelp" class="hint" style="font-size:0.82rem;color:#6b7280;">Accepted formats: JPEG, PNG, GIF, WEBP. Max size 5MB. Use the <strong>Choose image…</strong> label or press Enter/Space while focused to open file dialog.</div>
      </div>

      <label style="display:flex;align-items:center;gap:8px;"><input id="serviceActive" type="checkbox" checked> Active</label>

      <div class="service-actions">
        <button id="btnSaveService" class="btn primary" type="button">Save</button>
        <button id="btnCancelService" class="btn" type="button" onclick="closeModal('serviceModal')">Cancel</button>
      </div>
    </div>
  </div>
  
  
  <div id="roomModal" class="modal">
    <div class="modal-card">
      <h3 id="roomModalTitle">Add Room</h3>
      <input id="roomId" type="hidden">
      <div class="form-field-wrapper">
        <input id="roomNumber" type="text" placeholder="Room Number">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <select id="roomCategoryId">
          <option value="">Select Category</option>
        </select>
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomType" type="text" placeholder="Room Type">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomRateLabel" type="text" placeholder="Rate Label (e.g. Regular, Transient, Short Time)">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomStayTimeLabel" type="text" placeholder="Stay Time (e.g. 3 hours or Check-in 12PM / Check-out 12PM)">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomCapacity" type="number" placeholder="Capacity" min="1">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomPrice" type="number" placeholder="Price" step="0.01">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomAdditionalHourRate" type="number" placeholder="Additional Hour Rate" step="0.01">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <label class="hint" style="display:flex;align-items:center;gap:8px;"><input id="roomAirConditioned" type="checkbox" checked> Air Conditioned</label>
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <label class="hint" style="display:flex;align-items:center;gap:8px;"><input id="roomIncludesBreakfast" type="checkbox"> Includes Breakfast</label>
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomInclusions" type="text" placeholder="Inclusions (e.g. Breakfast + Free coffee/soup)">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <textarea id="roomDescription" placeholder="Room Description"></textarea>
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <input id="roomImageUrl" type="text" placeholder="Image URL (optional)">
        <div class="form-error-message"></div>
      </div>
      <div class="form-field-wrapper">
        <select id="roomStatus">
          <option value="available">Available</option>
          <option value="occupied">Occupied</option>
          <option value="maintenance">Maintenance</option>
        </select>
        <div class="form-error-message"></div>
      </div>
      <button id="btnSaveRoom" class="btn primary full">Save Room</button>
      <button id="btnDeleteRoom" class="btn danger full" style="display:none;">Delete Room</button>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script src="assets/app.js"></script>
</body>
</html>

