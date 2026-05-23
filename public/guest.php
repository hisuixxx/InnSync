<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>InnSync Guest Portal</title>
    <link rel="stylesheet" href="assets/styles.css" />
    <style>
      :root {
        --bg: #f7f4ee;
        --panel: #ffffff;
        --ink: #1d2430;
        --muted: #64748b;
        --line: #dfe4ee;
        --brand: #173f95;
        --brand-dark: #0a1f44;
        --ok: #2f7f74;
        --warn: #c99749;
      }

      * { box-sizing: border-box; }

      body {
        margin: 0;
        font-family: "Segoe UI Variable", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        line-height: 1.45;
        color: var(--ink);
        background: linear-gradient(160deg, #f8f6f1 0%, #eef2f8 100%);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
      }

      .auth-wrap {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 24px;
      }

      .auth-card {
        width: min(460px, 100%);
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 18px;
        box-shadow: 0 16px 34px rgba(23, 63, 149, 0.08);
      }

      .auth-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
      }

      .auth-tabs .btn {
        flex: 1;
        min-height: 46px;
        border-radius: 12px;
        border: 1px solid transparent;
        font-size: 0.92rem;
        letter-spacing: 0.01em;
        font-family: inherit;
        box-shadow: 0 8px 18px rgba(23, 63, 149, 0.08);
      }

      .auth-tabs .btn.btn-primary {
        background: linear-gradient(120deg, #173f95, #2f7f74);
        color: #fff;
      }

      .auth-tabs .btn.btn-soft {
        background: #eef4ff;
        color: #173f95;
        border-color: #bfd0f5;
      }

      .auth-form {
        display: grid;
        gap: 10px;
      }

      .auth-form input {
        min-height: 44px;
      }

      .btn {
        border: none;
        border-radius: 12px;
        padding: 10px 14px;
        font-weight: 700;
        font-size: 0.92rem;
        letter-spacing: 0.01em;
        cursor: pointer;
        transition: transform 160ms ease, box-shadow 160ms ease, opacity 160ms ease;
        box-shadow: 0 8px 18px rgba(23, 63, 149, 0.08);
        font-family: inherit;
      }

      .btn:hover { transform: translateY(-1px); }
      .btn:active { transform: translateY(0); opacity: 0.96; }

      .btn-primary { background: linear-gradient(120deg, var(--brand), #2450ab); color: #fff; }
      .btn-soft { background: #eef4ff; color: #21458f; border: 1px solid #bfd0f5; }
      .btn-success { background: linear-gradient(120deg, #16a34a, #2f8f4c); color: #fff; }
      .btn-danger { background: linear-gradient(120deg, #ef4444, #c43b3b); color: #fff; }
      .btn-link { background: #fff; color: #334155; border: 1px solid var(--line); box-shadow: none; }

      .status {
        display: none;
        margin-top: 8px;
        border-radius: 10px;
        padding: 10px;
        font-size: 0.92rem;
      }

      .status.ok { display: block; background: #dcfce7; border: 1px solid #86efac; color: #14532d; }
      .status.err { display: block; background: #fee2e2; border: 1px solid #fca5a5; color: #7f1d1d; }

      .guest-toast {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 80;
        min-width: 280px;
        max-width: min(420px, calc(100vw - 36px));
        padding: 14px 16px;
        border-radius: 14px;
        background: #173f95;
        color: #fff;
        box-shadow: 0 18px 36px rgba(10, 31, 68, 0.22);
        opacity: 0;
        transform: translateY(10px);
        pointer-events: none;
        transition: opacity 180ms ease, transform 180ms ease;
      }

      .guest-toast.show {
        opacity: 1;
        transform: translateY(0);
      }

      .shell { display: none; min-height: 100vh; }

      .topbar {
        background: #ffffff;
        border-bottom: 1px solid var(--line);
        padding: 12px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        position: sticky;
        top: 0;
        z-index: 30;
      }

      .brand h1 { margin: 0; font-size: 1.22rem; color: var(--brand-dark); }
      .brand p { margin: 2px 0 0; color: var(--muted); font-size: 0.82rem; }

      .topbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

      .layout {
        display: grid;
        grid-template-columns: 220px 1fr;
        min-height: calc(100vh - 80px);
      }

      .side-panel {
        padding: 16px;
      }

      .tab-btn {
        width: 100%;
        min-height: 52px;
        font-size: 0.82rem;
        padding: 10px 12px;
        text-align: left;
      }

      .content {
        padding: 20px 40px 48px 20px;
        display: grid;
        gap: 12px;
        min-width: 0;
      }
      .view { display: none; }
      .view.active { display: block; }

      .panel {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 12px 24px rgba(23, 63, 149, 0.06);
      }

      .panel h2,
      .panel h3 {
        margin-top: 0;
      }

      .hint { color: var(--muted); font-size: 0.84rem; }

      .grid-2 {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.95fr);
        gap: 12px;
      }

      .search-bar {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 8px;
        margin-bottom: 10px;
      }

      .chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
      }

      .chip {
        border: 1px solid var(--line);
        border-radius: 999px;
        background: #fff;
        color: #334155;
        padding: 7px 11px;
        cursor: pointer;
      }

      .chip.active {
        border-color: #9bb8f3;
        background: #eaf1ff;
        color: #173f95;
      }

      input,
      select,
      textarea {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 8px;
        padding: 9px 10px;
        min-height: 40px;
        background: #fff;
      }

      .booking-block input[readonly] {
        background: #f3f6fb;
        border-color: #cfd8e6;
        color: #3f4e63;
        cursor: not-allowed;
      }

      textarea { min-height: 84px; resize: vertical; }

      .item-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 12px;
      }

      .item {
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        display: grid;
        gap: 10px;
        background: #fff;
        min-height: 164px;
        box-shadow: 0 10px 20px rgba(23, 63, 149, 0.05);
      }

      .item-badge {
        width: fit-content;
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #173f95;
        background: #dbeafe;
      }

      .item strong {
        font-size: 1.02rem;
        line-height: 1.25;
        color: #132a57;
      }

      .item .item-row span:first-child {
        font-weight: 700;
        color: #9b4a18;
      }

      .item .qty {
        border-radius: 12px;
      }

      .item .qty button {
        width: 32px;
        height: 32px;
      }

      .item .qty span {
        min-width: 32px;
      }

      .item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
      }

      .qty {
        display: inline-flex;
        border: 1px solid var(--line);
        border-radius: 9px;
        overflow: hidden;
      }

      .qty button {
        border: none;
        background: #f8fafc;
        width: 28px;
        cursor: pointer;
      }

      .qty span {
        min-width: 28px;
        display: grid;
        place-items: center;
      }

      .cart-list {
        display: grid;
        gap: 8px;
        max-height: 44vh;
        overflow: auto;
      }

      .cart-item {
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 8px;
      }

      .summary {
        border-top: 1px dashed #cfd8e3;
        margin-top: 8px;
        padding-top: 8px;
        display: grid;
        gap: 5px;
      }

      .summary .line {
        display: flex;
        justify-content: space-between;
      }

      .summary .line.total {
        font-weight: 800;
        color: #173f95;
      }

      .section-title {
        margin: 4px 0 8px;
        font-size: 1.02rem;
      }

      .form-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
      }

      .booking-block {
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 10px;
        margin-bottom: 10px;
        min-width: 0;
      }

      .booking-block p,
      .booking-block span,
      .booking-block label,
      .booking-block div {
        overflow-wrap: anywhere;
      }

      .payment-grid {
        display: grid;
        gap: 12px;
      }

      .payment-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
      }

      .payment-copy {
        min-width: 0;
      }

      .payment-copy .name {
        font-weight: 800;
        color: #173f95;
        margin-bottom: 4px;
      }

      .payment-copy .hint {
        line-height: 1.5;
      }

      .gcash-qr {
        width: 140px;
        height: 140px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: #fff;
        display: grid;
        place-items: center;
        overflow: hidden;
        padding: 6px;
        box-shadow: inset 0 0 0 1px rgba(23, 63, 149, 0.04);
      }

      .gcash-qr img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
      }

      .agreement-box {
        border-left: 4px solid #c97d3d;
        background: #fff8f1;
      }

      .agreement-box .hint {
        color: #9a3412;
      }

      .room-carousel-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
        justify-content: center;
      }

      .room-carousel-nav {
        background: none;
        border: none;
        font-size: 1.6rem;
        cursor: pointer;
        color: #173f95;
        padding: 0;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.2s ease;
        flex-shrink: 0;
      }

      .room-carousel-nav:hover {
        background: #eaf1ff;
        transform: scale(1.1);
      }

      .room-carousel-container {
        flex: 1;
        width: 100%;
        max-width: 1300px;
        display: flex;
        justify-content: center;
      }

      .room-guide {
        display: grid;
        gap: 16px;
        margin-bottom: 10px;
        padding-right: 8px;
        min-width: 0;
      }

      .room-guide.carousel-mode {
        display: flex;
        justify-content: flex-start;
        flex-wrap: nowrap;
        gap: 12px;
        padding-right: 0;
      }

      .room-guide.carousel-mode .room-guide-card {
        flex: 0 0 calc((100% - 36px) / 4);
        max-width: calc((100% - 36px) / 4);
      }

      @media (max-width: 1100px) {
        .room-guide.carousel-mode .room-guide-card {
          flex: 0 0 calc((100% - 24px) / 3);
          max-width: calc((100% - 24px) / 3);
        }
      }

      @media (max-width: 820px) {
        .room-guide.carousel-mode .room-guide-card {
          flex: 0 0 calc((100% - 12px) / 2);
          max-width: calc((100% - 12px) / 2);
        }
      }

      @media (max-width: 560px) {
        .room-guide.carousel-mode .room-guide-card {
          flex: 0 0 100%;
          max-width: 100%;
        }
      }

      .room-guide.carousel-mode .room-guide-card:not(.carousel-visible) {
        display: none;
      }

      .room-group {
        display: grid;
        gap: 10px;
        min-width: 0;
      }

      .room-group-title {
        margin: 0;
        font-size: 0.92rem;
        font-weight: 800;
        color: #173f95;
        letter-spacing: 0.02em;
      }

      .room-group-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        min-width: 0;
      }

      .room-guide-card {
        border: 1px solid var(--line);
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
        color: var(--muted);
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
        border: 1px solid var(--line);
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

      .service-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 12px;
      }

      .service-card {
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        background: #fff;
        box-shadow: 0 10px 20px rgba(23, 63, 149, 0.05);
        display: grid;
        gap: 10px;
      }

      .service-card strong {
        font-size: 1rem;
        color: #132a57;
      }

      .service-card p {
        margin: 0;
        color: #475569;
        font-size: 0.86rem;
      }

      .service-card .service-price {
        color: #9b4a18;
        font-weight: 800;
      }

      .service-note {
        border-left: 4px solid #173f95;
        background: #f0f7ff;
        padding: 10px 12px;
        border-radius: 10px;
        color: #173f95;
        font-size: 0.88rem;
      }

      .room-guide-note {
        border-left: 4px solid #2f7f74;
        background: #f2fbf9;
        padding: 10px 12px;
        border-radius: 10px;
        color: #245b54;
        font-size: 0.88rem;
      }

      .room-category-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
      }

      .available-room {
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
      }

      .available-room.active {
        border-color: #93c5fd;
        background: #eef5ff;
      }

      .room-guide-card.pending {
        border-color: #173f95;
        box-shadow: 0 0 0 2px rgba(23, 63, 149, 0.16), 0 10px 24px rgba(23, 63, 149, 0.14);
      }

      .room-guide-card.muted {
        filter: blur(1px);
        opacity: 0.52;
      }

      .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        z-index: 1000;
        animation: fadeIn 0.2s ease;
      }

      .modal-overlay.active {
        display: flex;
        align-items: center;
        justify-content: center;
      }

      @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
      }

      .modal-content {
        background: #fff;
        border-radius: 18px;
        padding: 24px;
        max-width: 500px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(23, 63, 149, 0.25);
        animation: slideUp 0.3s ease;
      }

      @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
      }

      .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--line);
      }

      .modal-header h2 {
        margin: 0;
        font-size: 1.3rem;
        color: #132a57;
      }

      .modal-close {
        background: none;
        border: none;
        font-size: 1.8rem;
        cursor: pointer;
        color: #64748b;
        padding: 0;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .modal-close:hover {
        color: #1d2430;
      }

      .receipt-section {
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--line);
      }

      .receipt-section:last-child {
        border-bottom: none;
      }

      .receipt-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 0.92rem;
      }

      .receipt-item.total {
        font-weight: 700;
        color: #132a57;
        font-size: 1.05rem;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 2px solid var(--line);
      }

      .receipt-label {
        color: #64748b;
      }

      .receipt-value {
        font-weight: 600;
        color: #1d2430;
      }

      .table-wrap { overflow: auto; }

      table {
        width: 100%;
        border-collapse: collapse;
      }

      th,
      td {
        border-bottom: 1px solid var(--line);
        text-align: left;
        padding: 8px 6px;
        font-size: 0.88rem;
      }

      th { color: #334155; font-weight: 700; background: #f8fafc; }

      .status-pill {
        display: inline-flex;
        padding: 4px 8px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
      }

      .status-pill.paid { background: #dcfce7; color: #166534; }
      .status-pill.pending { background: #fef3c7; color: #92400e; }
      .status-pill.partial { background: #fef3c7; color: #92400e; }
      .status-pill.unpaid { background: #fee2e2; color: #991b1b; }
      .status-pill.processed { background: #dcfce7; color: #166534; }

      .request-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        margin-top: 8px;
      }

      .confirm-modal {
        position: fixed;
        inset: 0;
        z-index: 120;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(10, 20, 43, 0.46);
      }

      .confirm-modal.open {
        display: flex;
      }

      .confirm-card {
        width: min(420px, 100%);
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 18px 36px rgba(10, 20, 43, 0.22);
        display: grid;
        gap: 10px;
      }

      .confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
      }

      .billing-methods {
        display: grid;
        gap: 10px;
        margin-bottom: 10px;
      }

      .method-card {
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 10px;
        display: flex;
        justify-content: space-between;
      }

      .panel h2,
      .panel h3 {
        color: #173f95;
      }

      .panel {
        background: #fff;
        border-top: 4px solid #2f7f74;
      }

      .grid-2 {
      }

      .grid-2,
      .billing-methods { grid-template-columns: 1fr; }
      }

      @media (max-width: 860px) {
        .layout { grid-template-columns: 1fr; }

        .side-panel {
          flex-direction: row;
          overflow-x: auto;
          padding: 10px;
        }

        .tab-btn {
          width: auto;
          min-width: 130px;
          min-height: 52px;
        }

        .form-grid-2,
        .search-bar { grid-template-columns: 1fr; }

        .topbar {
          flex-wrap: wrap;
          align-items: flex-start;
        }

        .content {
          padding: 16px 16px 36px;
        }

        .room-guide {
          grid-template-columns: 1fr;
          padding-right: 0;
          margin-right: 0;
        }
      }

      /* Front-desk inspired overrides for a more professional guest UI */
      .side-panel {
        background: linear-gradient(180deg, #11244f 0%, #0a1835 100%);
        border-radius: 14px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
      }

      .tab-btn {
        background: rgba(255,255,255,0.04);
        color: #ffffff;
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px;
        padding: 12px 14px;
        font-weight: 700;
        text-align: left;
        box-shadow: none;
        cursor: pointer;
        transition: transform 140ms ease, background 160ms ease;
      }

      .tab-btn.active {
        background: linear-gradient(120deg, #2f7f74, #4b9a8f);
        color: #fff;
        transform: translateY(-1px);
      }

      .item-grid { gap: 16px; }
      .item {
        border-radius: 16px;
        overflow: hidden;
        display: grid;
        grid-template-rows: 132px auto 1fr;
        background: linear-gradient(160deg, #ffffff, #fbfdff);
        border: 1px solid rgba(23,63,149,0.08);
        transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
      }

      .item:hover { transform: translateY(-6px); box-shadow: 0 18px 36px rgba(14,30,60,0.10); border-color: rgba(23,63,149,0.16); }

      .item .item-badge { position: absolute; left: 12px; top: 12px; background: rgba(255,255,255,0.9); color:#173f95; border-radius: 999px; padding:6px 10px; font-weight:800; box-shadow: 0 6px 12px rgba(23,63,149,0.06); }

      .item-thumb {
        height: 132px;
        background: linear-gradient(140deg, #f6eadb, #ecf4ff);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
      }

      .item-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }

      .item > strong { padding: 12px 14px 0 14px; display: block; }

      .item-row { padding: 8px 14px 14px 14px; }

      .menu-meta { padding: 0 14px 12px 14px; }

      .room-guide {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        padding-right: 16px;
        margin-right: 4px;
        min-width: 0;
        width: 100%;
        overflow: visible;
      }

      .room-guide-card { min-width: 0; max-width: 100%; border-radius: 12px; overflow: hidden; }

      .room-image { height: 120px; background: #eaf1ff; display:grid; place-items:center; }

      .room-image img { width: 100%; height: 100%; object-fit: cover; display:block; }

      /* make panels pop visually */
      .panel { border-radius: 14px; border: 1px solid rgba(23,63,149,0.08); box-shadow: 0 12px 30px rgba(14,30,60,0.04); }

      /* Match cashier layout for consistent sizing and spacing */
      .hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.95fr);
        gap: 12px;
        align-items: stretch;
      }

      .promo-card,
      .order-card,
      .panel-card {
        background: #fff;
        border: 1px solid rgba(23, 63, 149, 0.14);
        border-radius: 14px;
        box-shadow: 0 12px 24px rgba(23, 63, 149, 0.06);
      }

      .promo-card { padding: 14px; display: grid; grid-template-rows: auto auto auto 1fr; gap: 10px; }

      .category-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
      }

      .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }

      .menu-card { border: 1px solid rgba(23, 63, 149, 0.14); border-radius: 16px; background: #fff; padding: 14px; display: grid; grid-template-rows: auto auto auto; gap: 8px; cursor: pointer; min-height: 228px; transition: box-shadow 0.16s ease, border-color 0.16s ease; }

      .menu-card:hover { box-shadow: 0 10px 24px rgba(23, 63, 149, 0.12); border-color: rgba(23, 63, 149, 0.22); transform: translateY(-2px); }

      .menu-thumb { height: 140px; border-radius: 12px; overflow: hidden; background: linear-gradient(140deg, #f6eadb, #ecf4ff); border: 1px solid rgba(23, 63, 149, 0.1); }

      .menu-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }

      .order-card { padding: 14px; display: grid; grid-template-rows: auto auto 1fr auto; gap: 10px; position: relative; }

      .order-lines { max-height: 44vh; overflow: auto; display: grid; gap: 8px; }

      .checkout-box { border-top: 1px dashed #cfd8e3; padding-top: 8px; display: grid; gap: 8px; }

      .section-title { color: #173f95; font-size: 1.02rem; margin: 0; line-height: 1.2; font-weight: 700; }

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
      }

      .cat-pill:hover {
        transform: translateY(-1px);
        border-color: rgba(23, 63, 149, 0.28);
        box-shadow: 0 10px 20px rgba(23, 63, 149, 0.12);
      }

      .cat-pill.active { border-color: #9bb8f3; background: #eaf1ff; color: #173f95; }

      .side-panel .tab-btn.disabled { opacity: 0.46; pointer-events: none; }

      @media (max-width: 1200px) {
        .menu-grid {
          grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
        }

        .item {
          grid-template-rows: 112px auto 1fr;
          min-height: 196px;
        }

        .item > strong {
          font-size: 0.94rem;
        }
      }

      @media (max-width: 860px) {
        .category-tabs {
          gap: 6px;
        }

        .cat-pill {
          padding: 7px 12px;
          min-height: 34px;
          font-size: 0.82rem;
        }

        .menu-grid {
          grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
        }

        .item {
          grid-template-rows: 102px auto 1fr;
        }

        .item > strong {
          padding: 10px 12px 0 12px;
          font-size: 0.9rem;
        }

        .menu-meta,
        .item-row {
          padding-left: 12px;
          padding-right: 12px;
        }
      }

    </style>
  </head>
  <body>
    <div id="portal" class="shell">
      <header class="app-header">
        <div class="brand-block">
          <h1>InnSync Guest Portal</h1>
          <p>Welcome to Imelda's Garden Hotel and Restaurant</p>
        </div>
        <div class="user-block">
          <span id="whoami" class="hint"></span>
          <button class="btn btn-link" id="btnLogout" type="button">Logout</button>
        </div>
      </header>

      <main class="layout">
        <aside class="side-panel">
          <button class="tab-btn" data-view="pos" type="button" style="display:none;">Restaurant</button>
          <button class="tab-btn" data-view="services" type="button" style="display:none;">Service Requests</button>
          <button class="tab-btn active" data-view="booking" type="button">Room Booking</button>
          <button class="tab-btn" data-view="transactions" type="button">Transactions</button>
          <button class="tab-btn" data-view="feedback" type="button">Feedback</button>
          <button class="tab-btn" data-view="profile" type="button">Profile</button>
        </aside>

        <section class="content">
          <section id="guest-view-pos" class="view active">
            <div class="promo-card" style="border-radius:14px;border:1px solid rgba(23,63,149,0.14);box-shadow:0 12px 24px rgba(23,63,149,0.06);padding:14px;">
              <h2 class="section-title" style="margin:0;">Restaurant Offers (Food &amp; Beverages)</h2>
              <div class="search-bar">
                <input id="menuSearch" type="search" placeholder="Search food and beverage offers..." />
                <button id="btnRefreshPos">Refresh</button>
              </div>
              <div id="categoryTabs" class="category-tabs"></div>
              <div id="menuGrid" class="menu-grid"></div>
            </div>
          </section>

          <!-- Guest Order Modal (cashier-style, blurred backdrop) -->
          <div id="guestOrderModal" style="display:none;position:fixed;inset:0;z-index:400;background:rgba(15,23,42,0.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:16px;">
            <div style="background:#fff;border-radius:20px;width:min(580px,96vw);max-height:92vh;overflow-y:auto;box-shadow:0 32px 64px rgba(10,31,68,0.35);display:flex;flex-direction:column;animation:guestModalIn 0.22s cubic-bezier(0.34,1.56,0.64,1);">
              <div style="background:linear-gradient(120deg,#2f7f74,#1d6b61);color:#fff;padding:20px 22px;border-radius:20px 20px 0 0;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
                <div>
                  <h3 style="margin:0;font-size:1.15rem;font-weight:800;">🍽️ Your Order</h3>
                  <p style="margin:5px 0 0;font-size:0.88rem;opacity:0.85;">Review items and send to kitchen</p>
                </div>
                <button id="btnCloseGuestOrderModal" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
              </div>
              <div style="padding:22px;display:grid;gap:16px;flex:1;">
                <div>
                  <h4 style="margin:0 0 10px;color:#1d3557;font-size:0.95rem;font-weight:800;">Order Items</h4>
                  <div id="guestOrderModalLines" style="display:grid;gap:8px;min-height:60px;"></div>
                </div>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px;">
                  <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;margin-bottom:6px;"><span>Items</span><strong id="guestOrderModalCount">0</strong></div>
                  <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;margin-bottom:6px;"><span>Subtotal</span><strong id="guestOrderModalSubtotal">PHP 0.00</strong></div>
                  <div style="display:flex;justify-content:space-between;font-size:1.05rem;font-weight:800;color:#173f95;border-top:2px solid #e2e8f0;padding-top:8px;margin-top:4px;"><span>Total</span><strong id="guestOrderModalTotal">PHP 0.00</strong></div>
                </div>
                <div id="guestOrderReservationInfo" style="background:#f0f7ff;border:1px solid #bfd0f5;border-radius:10px;padding:10px 12px;font-size:0.88rem;color:#173f95;font-weight:700;display:none;"></div>
                <div style="display:grid;gap:12px;">
                  <div>
                    <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Order Notes <span style="color:#94a3b8;font-weight:400;">(optional)</span></label>
                    <textarea id="guestOrderNotes" rows="2" placeholder="Special requests, allergies, etc." style="width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:10px;font-size:0.92rem;box-sizing:border-box;font-family:inherit;resize:vertical;"></textarea>
                  </div>
                </div>
                <p id="guestOrderModalStatus" style="margin:0;font-size:0.88rem;color:#ef4444;display:none;padding:10px 12px;background:#fef2f2;border:1px solid #fca5a5;border-radius:9px;"></p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                  <button id="btnGuestOrderClear" style="background:#fee2e2;color:#dc2626;border:none;border-radius:12px;padding:13px;font-weight:700;font-size:0.95rem;cursor:pointer;">🗑 Clear</button>
                  <button id="btnGuestOrderSubmit" style="background:linear-gradient(120deg,#2f7f74,#1d6b61);color:#fff;border:none;border-radius:12px;padding:13px;font-weight:800;font-size:1rem;cursor:pointer;letter-spacing:0.02em;">✓ Send Order</button>
                </div>
              </div>
            </div>
          </div>
          <style>@keyframes guestModalIn { from { opacity:0;transform:translateY(-20px) scale(0.97); } to { opacity:1;transform:translateY(0) scale(1); } }</style>

          <!-- Order Receipt Modal -->
          <div id="orderReceiptModal" style="display:none;position:fixed;inset:0;z-index:200;background:rgba(0,0,0,0.55);align-items:center;justify-content:center;padding:16px;">
            <div style="background:#fff;border-radius:18px;padding:24px 22px;max-width:420px;width:100%;box-shadow:0 24px 48px rgba(10,31,68,0.22);max-height:90vh;overflow-y:auto;">
              <div style="text-align:center;margin-bottom:16px;">
                <div style="font-size:2.2rem;margin-bottom:6px;">🧾</div>
                <h3 style="margin:0;color:#173f95;font-size:1.15rem;">Order Receipt</h3>
                <p style="margin:4px 0 0;color:#64748b;font-size:0.85rem;">Imelda's Garden Hotel and Restaurant</p>
              </div>
              <div id="receiptContent" style="border-top:1px dashed #dfe4ee;border-bottom:1px dashed #dfe4ee;padding:12px 0;margin-bottom:14px;"></div>
              <button id="btnCloseReceipt" class="btn btn-primary" style="width:100%;min-height:44px;">Got it — Order Placed!</button>
            </div>
          </div>

          <!-- Please Wait Popup -->
          <div id="pleaseWaitPopup" style="display:none;position:fixed;inset:0;z-index:300;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
            <div style="background:#fff;border-radius:18px;padding:28px 24px;text-align:center;max-width:320px;width:90%;box-shadow:0 24px 48px rgba(10,31,68,0.25);">
              <div style="width:48px;height:48px;border-radius:50%;border:5px solid #e5e7eb;border-top-color:#173f95;animation:guestSpin 0.9s linear infinite;margin:0 auto 14px;"></div>
              <p style="margin:0;font-weight:700;color:#173f95;font-size:1.05rem;">Please wait...</p>
              <p style="margin:6px 0 0;color:#64748b;font-size:0.88rem;">Sending your order to the kitchen</p>
            </div>
          </div>

          <!-- Order Processing Popup -->
          <div id="orderProcessingPopup" style="display:none;position:fixed;inset:0;z-index:300;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;">
            <div style="background:#fff;border-radius:18px;padding:28px 24px;text-align:center;max-width:340px;width:90%;box-shadow:0 24px 48px rgba(10,31,68,0.25);">
              <div style="font-size:2.5rem;margin-bottom:10px;">✅</div>
              <p style="margin:0;font-weight:700;color:#16a34a;font-size:1.1rem;">Order Being Processed!</p>
              <p style="margin:8px 0 0;color:#64748b;font-size:0.88rem;">Your order has been sent to the kitchen. Please wait for your food to be served.</p>
            </div>
          </div>

          <style>
            @keyframes guestSpin { to { transform: rotate(360deg); } }
          </style>

          <section id="guest-view-booking" class="view">
            <div class="panel">
              <h2 class="section-title">New Booking</h2>

              <div class="booking-block">
                <h3 style="margin:0 0 8px">Guest Information</h3>
                <div class="form-grid-2">
                  <input id="bookFirstName" placeholder="First name" readonly />
                  <input id="bookLastName" placeholder="Last name" readonly />
                  <input id="bookEmail" type="email" placeholder="Email address" readonly />
                  <input id="bookPhone" placeholder="Phone number" readonly />
                </div>
              </div>

              <div class="booking-block">
                <h3 style="margin:0 0 8px">Booking Details</h3>
                <div class="form-grid-2">
                  <input id="bookCheckIn" type="datetime-local" />
                  <input id="bookCheckOut" type="datetime-local" />
                  <div>
                    <label class="hint" for="bookTotalPersons">Total persons</label>
                    <select id="bookTotalPersons">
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
                </div>
                <div style="margin-top:12px;">
                  <label class="hint" for="bookSpecialRequests" style="display:block;margin:0 0 6px 0;">Additional Requests</label>
                  <textarea id="bookSpecialRequests" placeholder="e.g. non-smoking room, early check-in"></textarea>
                  <div class="request-row">
                    <select id="bookRequestPreset">
                      <option value="">Select request to add...</option>
                      <option value="Extra bed">Extra bed</option>
                      <option value="Extra pillow">Extra pillow</option>
                      <option value="Extra blanket">Extra blanket</option>
                      <option value="Extra towel">Extra towel</option>
                      <option value="Wake-up call">Wake-up call</option>
                      <option value="Late check-in assistance">Late check-in assistance</option>
                    </select>
                    <button id="btnAddRequestPreset" class="btn btn-soft" type="button">Add</button>
                  </div>
                </div>
              </div>

              <div class="booking-block">
                <h3 style="margin:0 0 8px">Room Selection</h3>
                <div id="roomCategoryTabs" class="room-category-tabs"></div>
                <div class="room-carousel-wrapper">
                  <button id="btnRoomPrev" class="room-carousel-nav" type="button" title="Previous room">‹</button>
                  <div class="room-carousel-container">
                    <div id="roomGuide" class="room-guide carousel-mode"></div>
                  </div>
                  <button id="btnRoomNext" class="room-carousel-nav" type="button" title="Next room">›</button>
                </div>
                <p id="selectedRoomHint" class="hint" style="margin:4px 0 8px">Selected room: none</p>
                <div class="room-guide-note">
                  Short time rates: Single Room - PHP 500 for 3 hours, Deluxe Room - PHP 600 for 3 hours, additional hours - PHP 100/hour.
                </div>
              </div>

              <div id="bookingStatus" class="status" style="margin-top:12px;"></div>
            </div>
          </section>

          <!-- Booking Summary Modal -->
          <div id="bookingSummaryModal" style="display:none;position:fixed;inset:0;z-index:400;background:rgba(15,23,42,0.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:16px;">
            <div style="background:#fff;border-radius:20px;width:min(620px,96vw);max-height:92vh;overflow-y:auto;box-shadow:0 32px 64px rgba(10,31,68,0.35);display:flex;flex-direction:column;animation:bookingModalIn 0.22s cubic-bezier(0.34,1.56,0.64,1);">
              <div style="background:linear-gradient(120deg,#173f95,#2450ab);color:#fff;padding:22px 24px;border-radius:20px 20px 0 0;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
                <div>
                  <h3 style="margin:0;font-size:1.18rem;font-weight:800;">🏨 Booking Summary</h3>
                  <p style="margin:5px 0 0;font-size:0.88rem;opacity:0.88;">Review your room reservation details</p>
                </div>
                <button id="btnCloseBookingModal" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
              </div>
              <div style="padding:24px;display:grid;gap:18px;flex:1;">
                <div>
                  <h4 style="margin:0 0 12px;color:#132a57;font-size:0.96rem;font-weight:800;">Room Details</h4>
                  <div style="display:grid;gap:9px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px;">
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Room Type</span><strong id="modalRoomType" style="color:#132a57;">-</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Room Number</span><strong id="modalRoomNumber" style="color:#132a57;">-</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Capacity</span><strong id="modalRoomCapacity" style="color:#132a57;">-</strong></div>
                    <div style="border-top:1px solid #cbd5e1;padding-top:9px;margin-top:3px;display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Check-in</span><strong id="modalCheckIn" style="color:#173f95;">-</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Check-out</span><strong id="modalCheckOut" style="color:#173f95;">-</strong></div>
                  </div>
                </div>

                <div>
                  <h4 style="margin:0 0 12px;color:#132a57;font-size:0.96rem;font-weight:800;">Guest Information</h4>
                  <div style="display:grid;gap:9px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px;">
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Name</span><strong id="modalGuestName" style="color:#132a57;">-</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Email</span><span id="modalGuestEmail" style="color:#334155;font-size:0.85rem;">-</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Phone</span><strong id="modalGuestPhone" style="color:#132a57;">-</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;"><span style="color:#64748b;">Persons</span><strong id="modalPersons" style="color:#132a57;">-</strong></div>
                  </div>
                </div>

                <div>
                  <h4 style="margin:0 0 12px;color:#132a57;font-size:0.96rem;font-weight:800;">Pricing Breakdown</h4>
                  <div style="display:grid;gap:9px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px;">
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;"><span>Room Rate</span><strong id="modalRoomRate" style="color:#132a57;">PHP 0.00</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;color:#64748b;"><span>Taxes & Fees (10%)</span><strong id="modalTaxes" style="color:#132a57;">PHP 0.00</strong></div>
                    <div style="border-top:2px solid #cbd5e1;padding-top:9px;margin-top:3px;display:flex;justify-content:space-between;font-size:1.05rem;font-weight:800;color:#173f95;"><span>Total Amount</span><strong id="modalTotal">PHP 0.00</strong></div>
                  </div>
                </div>

                <div>
                  <h4 style="margin:0 0 12px;color:#132a57;font-size:0.96rem;font-weight:800;">Payment Method</h4>
                  <div style="display:grid;gap:10px;">
                    <select id="bookPaymentMethod" style="width:100%;border:1.5px solid #d1d5db;border-radius:10px;padding:11px 12px;font-size:0.9rem;font-weight:600;background:#fff;color:#1f2937;">
                      <option value="gcash">GCash</option>
                      <option value="pay_at_property">Pay at Property</option>
                    </select>
                  </div>
                </div>

                <div id="gcashPaymentBlock" style="display:none;background:#f0f7ff;border:1px solid #bfd0f5;border-radius:12px;padding:14px;">
                  <h4 style="margin:0 0 12px;color:#173f95;font-size:0.96rem;font-weight:800;">💳 GCash Payment</h4>
                  <div style="display:grid;gap:10px;">
                    <div>
                      <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">Payment Option</label>
                      <select id="bookGcashSplit" style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:10px;font-size:0.9rem;font-family:inherit;">
                        <option value="100">Full payment</option>
                        <option value="50">Half payment</option>
                      </select>
                    </div>
                    <div>
                      <label style="display:block;font-size:0.82rem;font-weight:700;color:#334155;margin-bottom:6px;">GCash Reference Number</label>
                      <textarea id="bookGcashReference" placeholder="Enter your 13-digit GCash reference..." rows="2" style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:10px;font:inherit;font-size:0.9rem;resize:vertical;"></textarea>
                    </div>
                    <div style="background:#fff;border:2px dashed #bfd0f5;border-radius:12px;padding:14px;text-align:center;">
                      <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=4&data=09112299133" alt="GCash QR" width="140" height="140" style="border-radius:8px;">
                      <div style="margin-top:10px;font-size:0.8rem;font-weight:700;color:#173f95;">Scan to Pay</div>
                      <div style="font-size:0.9rem;color:#334155;font-weight:800;margin-top:3px;">09112299133</div>
                    </div>
                  </div>
                </div>

                <div id="payAtPropertyBlock" style="display:none;background:#fef3c7;border:1px solid #fcd34d;border-radius:12px;padding:14px;">
                  <h4 style="margin:0 0 10px;color:#92400e;font-size:0.96rem;font-weight:800;">📍 Pay at Property</h4>
                  <label style="display:flex;gap:10px;align-items:flex-start;font-size:0.9rem;color:#78350f;line-height:1.5;">
                    <input id="bookAgreementAccepted" type="checkbox" style="margin-top:3px;cursor:pointer;">
                    <span>I agree that this booking will be settled at the property and understand payment may be required upon check-in or check-out.</span>
                  </label>
                </div>

                <p id="bookingSummaryStatus" style="margin:0;font-size:0.88rem;color:#ef4444;display:none;padding:10px 12px;background:#fef2f2;border:1px solid #fca5a5;border-radius:9px;"></p>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                  <button id="btnModalCancel" style="background:#fee2e2;color:#dc2626;border:none;border-radius:12px;padding:14px;font-weight:700;font-size:0.95rem;cursor:pointer;transition:all 0.2s;">Cancel</button>
                  <button id="btnModalConfirm" style="background:linear-gradient(120deg,#173f95,#2450ab);color:#fff;border:none;border-radius:12px;padding:14px;font-weight:800;font-size:0.95rem;cursor:pointer;transition:all 0.2s;letter-spacing:0.02em;">✓ Confirm Booking</button>
                </div>
              </div>
            </div>
          </div>
          <style>@keyframes bookingModalIn { from { opacity:0;transform:translateY(-20px) scale(0.97); } to { opacity:1;transform:translateY(0) scale(1); } }</style>

          <div id="bookingReceiptModal" style="display:none;position:fixed;inset:0;z-index:400;background:rgba(15,23,42,0.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:16px;">
            <div style="background:#fff;border-radius:20px;width:min(580px,96vw);max-height:92vh;overflow-y:auto;box-shadow:0 32px 64px rgba(10,31,68,0.35);display:flex;flex-direction:column;animation:bookingModalIn 0.22s cubic-bezier(0.34,1.56,0.64,1);">
              <div style="background:linear-gradient(120deg,#16a34a,#2d8659);color:#fff;padding:22px 24px;border-radius:20px 20px 0 0;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
                <div>
                  <h3 style="margin:0;font-size:1.18rem;font-weight:800;">🧾 Booking Receipt</h3>
                  <p style="margin:5px 0 0;font-size:0.88rem;opacity:0.88;">Your reservation is confirmed</p>
                </div>
                <button id="btnCloseBookingReceipt" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:10px;padding:7px 14px;cursor:pointer;font-weight:700;font-size:0.9rem;">✕ Close</button>
              </div>
              <div style="padding:24px;display:grid;gap:16px;flex:1;">
                <div id="bookingReceiptContent" style="display:grid;gap:12px;"></div>
                <button id="btnCloseBookingReceiptPrimary" style="background:linear-gradient(120deg,#16a34a,#2d8659);color:#fff;border:none;border-radius:12px;padding:14px;font-weight:800;font-size:0.95rem;cursor:pointer;transition:all 0.2s;letter-spacing:0.02em;">✓ Got it — Done!</button>
              </div>
            </div>
          </div>

          <section id="guest-view-transactions" class="view">
            <div class="panel">
              <h2 class="section-title">Recent Transactions</h2>
              <p class="hint" style="margin-top:0">Your latest bookings and orders.</p>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Time</th><th>Details</th><th>Total</th><th>Status</th></tr></thead>
                  <tbody id="recentTxnBody"></tbody>
                </table>
              </div>
            </div>
          </section>

          <section id="guest-view-feedback" class="view">
            <div class="panel">
              <p class="hint">Help us improve! Your feedback is anonymous and published immediately.</p>
              <div id="feedbackRequirementBlock" style="display:none;background:#fff3cd;border:1px solid #ffc107;border-radius:4px;padding:12px;margin:16px 0;color:#856404">
                <strong>Feedback Requirement:</strong> You must check out before leaving feedback.
              </div>
              <div id="feedbackFormBlock" style="display:flex;flex-direction:column;gap:12px;margin:16px 0">
                <div>
                  <label class="hint" style="display:block;margin:0 0 6px 0">Rating</label>
                  <div id="feedbackStarRating" style="display:flex;gap:6px;font-size:2rem;color:#d4aa6a">
                    <span class="feedback-star" data-rating="1" style="cursor:pointer;opacity:1">★</span>
                    <span class="feedback-star" data-rating="2" style="cursor:pointer;opacity:1">★</span>
                    <span class="feedback-star" data-rating="3" style="cursor:pointer;opacity:1">★</span>
                    <span class="feedback-star" data-rating="4" style="cursor:pointer;opacity:1">★</span>
                    <span class="feedback-star" data-rating="5" style="cursor:pointer;opacity:1">★</span>
                  </div>
                  <input id="feedbackRating" type="hidden" value="5">
                </div>
                <div>
                  <label class="hint" for="feedbackComment" style="display:block;margin:0 0 6px 0">Your Feedback (required)</label>
                  <textarea id="feedbackComment" placeholder="Tell us about your experience..." style="width:100%;height:120px;padding:8px;border:1px solid #ccc;border-radius:4px;font-family:inherit;font-size:0.95rem"></textarea>
                </div>
                <button id="btnSubmitGuestFeedback" class="btn btn-primary" type="button">Submit Feedback</button>
                <div id="feedbackStatus" class="status"></div>
              </div>
            </div>
          </section>

          <section id="guest-view-services" class="view">
            <div class="panel" style="display:grid;gap:16px;">
              <div>
                <h2 class="section-title" style="margin-bottom:6px;">Guest Service Requests</h2>
                <p class="hint" style="margin:0;">Request housekeeping, laundry, maintenance, transport, or room service from the hotel team.</p>
              </div>

              <div class="service-note" id="serviceAccessNote">
                Service requests become available once your booking is approved.
              </div>

              <div class="panel" style="margin:0;padding:14px;background:#f8fafc;">
                <h3 style="margin:0 0 12px;color:#132a57;">New Request</h3>
                <div style="display:grid;gap:12px;">
                  <div>
                    <label class="hint" for="serviceTypeSelect" style="display:block;margin:0 0 6px 0;">Service Type</label>
                    <select id="serviceTypeSelect"></select>
                  </div>
                  <div>
                    <label class="hint" for="serviceRequestNotes" style="display:block;margin:0 0 6px 0;">Notes</label>
                    <textarea id="serviceRequestNotes" rows="4" placeholder="Describe what you need..." style="width:100%;resize:vertical;"></textarea>
                  </div>
                  <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button id="btnRefreshServices" class="btn btn-soft" type="button">Refresh Services</button>
                    <button id="btnSubmitServiceRequest" class="btn btn-primary" type="button">Submit Request</button>
                  </div>
                  <div id="serviceRequestStatus" class="status"></div>
                </div>
              </div>

              <div>
                <h3 style="margin:0 0 10px;color:#132a57;">Available Services</h3>
                <div id="serviceGrid" class="service-grid"></div>
              </div>

              <div>
                <h3 style="margin:0 0 10px;color:#132a57;">Recent Service Requests</h3>
                <div class="table-wrap">
                  <table>
                    <thead><tr><th>Time</th><th>Service</th><th>Notes</th><th>Status</th></tr></thead>
                    <tbody id="serviceRequestBody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </section>

          <section id="guest-view-profile" class="view">
            <div class="panel">
              <h2 class="section-title">Profile Information Customization</h2>
              <div class="form-grid-2">
                <input id="profileName" placeholder="Full name" />
                <input id="profileEmail" type="email" placeholder="Email" />
                <input id="profilePhone" placeholder="Contact number" />
                <input id="profileAddress" placeholder="Address" />
              </div>
              <div class="panel" style="margin-top:12px">
                <h2 class="section-title">Ready to Book or Order?</h2>
                <p class="hint">Browse our explore page to view all available rooms and dining options, then complete your reservation or food order.</p>
                <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
                  <button id="btnExploreRooms" class="btn btn-primary" type="button">Explore Rooms</button>
                  <button id="btnLeaveFeedback" class="btn btn-soft" type="button">Leave Feedback</button>
                </div>
              </div>

              <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px">
                <button id="btnProfileReset" class="btn btn-link" type="button">Reset</button>
                <button id="btnProfileSave" class="btn btn-primary" type="button">Save Profile</button>
              </div>
              <div id="profileStatus" class="status"></div>
            </div>
          </section>
        </section>
      </main>
    </div>

    <div id="roomConfirmModal" class="confirm-modal" aria-hidden="true">
      <div class="confirm-card" role="dialog" aria-modal="true" aria-labelledby="roomConfirmTitle">
        <h3 id="roomConfirmTitle" style="margin:0; color:#173f95;">Are you sure?</h3>
        <p id="roomConfirmText" class="hint" style="margin:0;">Do you want to select this room?</p>
        <div class="confirm-actions">
          <button id="btnRoomConfirmNo" class="btn btn-link" type="button">No</button>
          <button id="btnRoomConfirmYes" class="btn btn-success" type="button">Yes</button>
        </div>
      </div>
    </div>

    <script>
      const CATALOG = [
        { id: "value-fried-chicken-rice", name: "Fried Chicken with Rice", category: "Food", unitPrice: 150 },
        { id: "value-shanghai-roll-rice", name: "Shanghai Roll with Rice", category: "Food", unitPrice: 120 },
        { id: "value-siomai-rice", name: "Siomai with Rice", category: "Food", unitPrice: 110 },
        { id: "value-fried-siomai-rice", name: "Fried Siomai with Rice", category: "Food", unitPrice: 110 },
        { id: "value-sinigang-isda-rice", name: "Sinigang na Isda with Rice", category: "Food", unitPrice: 150 },
        { id: "value-chicken-teriyaki-rice", name: "Chicken Teriyaki with Rice", category: "Food", unitPrice: 150 },
        { id: "pasta-spaghetti", name: "Spaghetti", category: "Food", unitPrice: 90 },
        { id: "pasta-spaghetti-chicken", name: "Spaghetti with Chicken", category: "Food", unitPrice: 150 },
        { id: "pasta-carbonara-classic", name: "Carbonara", category: "Food", unitPrice: 90 },
        { id: "pasta-carbonara-chicken", name: "Carbonara with Chicken", category: "Food", unitPrice: 160 },
        { id: "pasta-tuna", name: "Tuna Pasta", category: "Food", unitPrice: 95 },
        { id: "pasta-tuna-chicken", name: "Tuna Pasta with Chicken", category: "Food", unitPrice: 180 },
        { id: "pasta-spicy-tuna", name: "Spicy Tuna Pasta", category: "Food", unitPrice: 95 },
        { id: "pasta-spicy-tuna-chicken", name: "Spicy Tuna Pasta with Chicken", category: "Food", unitPrice: 180 },
        { id: "fries-plain", name: "French Fries", category: "Food", unitPrice: 60 },
        { id: "fries-with-chicken", name: "French Fries with Chicken", category: "Food", unitPrice: 140 },
        { id: "pizza-ham-cheese", name: "Classic Ham and Cheese Pizza", category: "Food", unitPrice: 150 },
        { id: "pizza-hawaiian", name: "Hawaiian Pizza", category: "Food", unitPrice: 180 },
        { id: "pizza-pepperoni-cheese", name: "Pepperoni and Cheese Pizza", category: "Food", unitPrice: 220 },
        { id: "burger-classic-cheese", name: "Classic Cheese Burger", category: "Food", unitPrice: 75 },
        { id: "burger-classic-cheese-fries", name: "Classic Cheese Burger with Fries", category: "Food", unitPrice: 130 },
        { id: "burger-crispy-chicken", name: "Crispy Chicken Burger", category: "Food", unitPrice: 95 },
        { id: "burger-crispy-chicken-fries", name: "Crispy Chicken Burger with Fries", category: "Food", unitPrice: 150 },
        { id: "fries-flavored", name: "Flavored Fries", category: "Food", unitPrice: 75 },
        { id: "nachos", name: "Nachos", category: "Food", unitPrice: 150 },
        { id: "chicken-pops", name: "Chicken Pops", category: "Food", unitPrice: 100 },
        { id: "pasta-beefy-spaghetti", name: "Beefy Spaghetti", category: "Food", unitPrice: 75 },
        { id: "pasta-beefy-spaghetti-pops", name: "Beefy Spaghetti with Chicken Pops", category: "Food", unitPrice: 120 },
        { id: "pasta-beefy-carbonara", name: "Beefy Carbonara", category: "Food", unitPrice: 75 },
        { id: "pasta-beefy-carbonara-pops", name: "Beefy Carbonara with Chicken Pops", category: "Food", unitPrice: 120 },
        { id: "pasta-hot-tuna", name: "Spicy Hot Tuna Pasta", category: "Food", unitPrice: 120 },
        { id: "pasta-hot-tuna-pops", name: "Spicy Hot Tuna Pasta with Chicken Pops", category: "Food", unitPrice: 180 },

        { id: "drink-coke-royal-sprite", name: "Coke / Royal / Sprite", category: "Beverage", unitPrice: 25 },
        { id: "drink-dm-juice", name: "DM Juice", category: "Beverage", unitPrice: 45 },
        { id: "drink-sanmig-light-apple", name: "San Mig Light / Apple", category: "Beverage", unitPrice: 60 },
        { id: "drink-redhorse-500", name: "Red Horse (500ml)", category: "Beverage", unitPrice: 65 },
        { id: "drink-redhorse-1l", name: "Red Horse (1 Liter)", category: "Beverage", unitPrice: 120 },
        { id: "drink-smb-small", name: "SMB (Small)", category: "Beverage", unitPrice: 65 },
        { id: "coffee-hot-americano", name: "Hot Americano", category: "Beverage", unitPrice: 50 },
        { id: "coffee-hot-hazelnut", name: "Hot Hazelnut", category: "Beverage", unitPrice: 65 },
        { id: "coffee-hot-almond", name: "Hot Almond", category: "Beverage", unitPrice: 65 },
        { id: "coffee-hot-cafe-latte", name: "Hot Cafe Latte", category: "Beverage", unitPrice: 90 },
        { id: "coffee-hot-spanish-latte", name: "Hot Spanish Latte", category: "Beverage", unitPrice: 95 },
        { id: "coffee-iced-americano", name: "Iced Americano", category: "Beverage", unitPrice: 65 },
        { id: "coffee-iced-hazelnut", name: "Iced Hazelnut", category: "Beverage", unitPrice: 70 },
        { id: "coffee-iced-almond", name: "Iced Almond Coffee", category: "Beverage", unitPrice: 75 },
        { id: "coffee-iced-latte", name: "Iced Latte", category: "Beverage", unitPrice: 90 },
        { id: "coffee-iced-spanish-latte", name: "Iced Spanish Latte", category: "Beverage", unitPrice: 95 },
        { id: "coffee-crunchy-peanut-latte", name: "Crunchy Peanut Latte", category: "Beverage", unitPrice: 120 },
        { id: "coffee-nutella-latte", name: "Nutella Latte", category: "Beverage", unitPrice: 120 },
        { id: "coffee-mocha-latte", name: "Mocha Latte", category: "Beverage", unitPrice: 120 },
        { id: "frappe-oreo", name: "Oreo Frappuccino", category: "Beverage", unitPrice: 140 },
        { id: "frappe-mocha", name: "Mocha Frappuccino", category: "Beverage", unitPrice: 140 },
        { id: "frappe-espresso", name: "Espresso Frappuccino", category: "Beverage", unitPrice: 140 },
        { id: "milk-milo-saurus", name: "Milo Saurus", category: "Beverage", unitPrice: 95 },
        { id: "milk-milky-oreo", name: "Milky Oreo", category: "Beverage", unitPrice: 95 },
        { id: "milk-mango-latte", name: "Mango Latte", category: "Beverage", unitPrice: 95 },
        { id: "milk-strawberry-latte", name: "Strawberry Latte", category: "Beverage", unitPrice: 95 },
        { id: "milk-blueberry-latte", name: "Blueberry Latte", category: "Beverage", unitPrice: 95 },
        { id: "matcha-latte", name: "Matcha Latte (Cold/Hot)", category: "Beverage", unitPrice: 95 },
        { id: "matcha-sweet", name: "Sweet Matcha (Cold/Hot)", category: "Beverage", unitPrice: 95 },
        { id: "matcha-dirty", name: "Dirty Matcha (Cold/Hot)", category: "Beverage", unitPrice: 95 },
      ];

      const ROOM_CATALOG = [
        {
          type: "Single Room",
          tag: "Hotel rooms",
          rooms: [
            { number: "301", capacity: 1, price: 1150, note: "1 pax" },
            { number: "302", capacity: 1, price: 1150, note: "1 pax" },
            { number: "303", capacity: 1, price: 1150, note: "1 pax" },
            { number: "304", capacity: 1, price: 1150, note: "1 pax" },
            { number: "207", capacity: 1, price: 800, note: "Transient fan room" },
            { number: "209", capacity: 2, price: 1000, note: "Transient air-conditioned" },
          ],
        },
        {
          type: "Deluxe Room",
          tag: "Hotel rooms",
          rooms: [
            { number: "305", capacity: 2, price: 1600, note: "2 pax" },
            { number: "306", capacity: 2, price: 1600, note: "2 pax" },
            { number: "307", capacity: 2, price: 1600, note: "2 pax" },
            { number: "308", capacity: 2, price: 1600, note: "2 pax" },
            { number: "309", capacity: 2, price: 1600, note: "2 pax" },
            { number: "204", capacity: 3, price: 1700, note: "Transient deluxe" },
            { number: "206", capacity: 2, price: 1600, note: "Transient deluxe" },
            { number: "205", capacity: 4, price: 1950, note: "Transient deluxe" },
          ],
        },
        {
          type: "Executive Suite",
          tag: "Hotel rooms",
          rooms: [
            { number: "103", capacity: 2, price: 1950, note: "2 pax" },
            { number: "310", capacity: 2, price: 1950, note: "2 pax" },
          ],
        },
        {
          type: "Family Room",
          tag: "Hotel rooms",
          rooms: [
            { number: "101", capacity: 5, price: 2950, note: "4-5 pax" },
            { number: "202", capacity: 5, price: 2950, note: "4-5 pax" },
          ],
        },
        {
          type: "Dormitory",
          tag: "Hotel rooms",
          rooms: [
            { number: "208", capacity: 6, price: 2500, note: "6 persons, air-conditioned" },
          ],
        },
      ];

      const state = {
        user: null,
        view: "booking",
        category: "Meals",
        mainCategory: "Foods",
        selectedMainCategory: "Foods",
        selectedCategory: "Meals",
        menuCategoryGroups: { Foods: [], Drinks: [] },
        menuCategories: [],
        roomCategory: "all",
        menuRows: [],
        search: "",
        cart: {},
        profile: null,
        activeReservationId: null,
        activeReservationCode: "Walk-in",
        roomCatalogRows: [],
        availableRooms: [],
        guestServices: [],
        guestServiceRequests: [],
        selectedRoomId: null,
        pendingRoomId: null,
        currentCarouselIndex: 0,
        billingRows: [],
        guestTransactions: [],
        restaurantOrders: [],
        roomBookings: [],
        txnPage: 1,
        paymentMethods: [
          { id: 1, label: "Visa *** 1234", expiry: "12/25", method: "card" },
          { id: 2, label: "Mastercard *** 5678", expiry: "06/26", method: "card" },
        ],
        hasConfirmedBooking: false,
        hasCheckedOutStay: false,
      };

      function normalizeAssetUrl(pathValue) {
        const raw = String(pathValue || "").trim();
        if (!raw) return "";
        if (/^(?:https?:)?\/\//i.test(raw) || raw.startsWith("data:") || raw.startsWith("blob:")) return raw;
        if (raw.startsWith("/")) return raw;
        if (raw.startsWith("public/")) return `/${raw}`;
        return raw;
      }

      function guestRoomImageFor(room) {
        const imageUrl = normalizeAssetUrl(room.image_url);
        if (imageUrl) return imageUrl;
        const type = String(room.room_type || room.category_name || "").toLowerCase();
        if (type.includes("suite")) return "../img/executive%20suite.jpg";
        if (type.includes("family")) return "../img/family.jpg";
        if (type.includes("deluxe")) return "../img/de%20luxe.jpg";
        if (type.includes("dorm")) return "../img/dormitory.jpg";
        return "../img/single.jpg";
      }

      function menuImageFor(item) {
        const imageUrl = normalizeAssetUrl(item.image_url);
        if (imageUrl) return imageUrl;

        // Map by category name (from live DB) or item name
        const cat = String(item.category_name || item.category || "").toLowerCase();
        const name = String(item.name || "").toLowerCase();
        const id = String(item.id || item.menu_id || "").toLowerCase();

        // DRINKS - use drink-specific placeholder images or category styling
        if (cat.includes("frappe") || name.includes("frappuccino") || id.includes("frappe")) return "../img/drink-frappe.jpg";
        if (cat.includes("coffee") || cat.includes("latte") || cat.includes("americano") || id.includes("coffee")) return "../img/drink-coffee.jpg";
        if (cat.includes("milk") || cat.includes("matcha") || cat.includes("cooler") || cat.includes("milk tea")) return "../img/drink-milk.jpg";
        if (cat.includes("beer") || cat.includes("alcohol")) return "../img/drink-beer.jpg";
        if (cat.includes("juice") || cat.includes("juice")) return "../img/drink-juice.jpg";
        if (cat.includes("soft drink") || cat.includes("soda") || cat.includes("cola")) return "../img/drink-soft.jpg";
        if (cat.includes("drink") || cat.includes("beverage")) return "../img/drink-default.jpg";

        // FOODS - use food-specific placeholder images
        if (cat.includes("pizza") || name.includes("pizza") || id.includes("pizza")) return "../img/food-pizza.jpg";
        if (cat.includes("burger") || name.includes("burger") || id.includes("burger")) return "../img/food-burger.jpg";
        if (cat.includes("pasta") || name.includes("pasta") || name.includes("spaghetti") || name.includes("carbonara")) return "../img/food-pasta.jpg";
        if (cat.includes("fries") || name.includes("fries") || name.includes("nachos") || id.includes("fries")) return "../img/food-fries.jpg";
        if (cat.includes("meal") || cat.includes("value meal")) return "../img/food-meal.jpg";
        if (cat.includes("snack")) return "../img/food-snacks.jpg";

        return "../img/food-default.jpg";
      }

      function activeCatalog() {
        if (Array.isArray(state.menuRows) && state.menuRows.length > 0) {
          return state.menuRows;
        }
        return CATALOG;
      }

      function normalizeMenuItem(row) {
        const id = String(row.menu_id ?? row.id ?? "").trim();
        const name = String(row.name ?? "").trim();
        const unitPrice = Number(row.price ?? row.unitPrice ?? 0);
        if (!id || !name || !Number.isFinite(unitPrice) || unitPrice <= 0) return null;
        return {
          id,
          name,
          category: String(row.category ?? "Meals"),
          unitPrice,
          image_url: String(row.image_url ?? "").trim(),
        };
      }

      function allCatalogRooms() {
        if (Array.isArray(state.roomCatalogRows) && state.roomCatalogRows.length > 0) {
          return state.roomCatalogRows;
        }
        return ROOM_CATALOG.flatMap((group) => group.rooms.map((room) => ({
          room_id: Number(room.number),
          room_number: room.number,
          room_type: group.type,
          price: room.price,
          capacity: room.capacity,
          status: "available",
          room_description: room.note || "",
        })));
      }

      function roomCategoryLabel(room) {
        return String(room?.category_name || room?.room_type || "Other Rooms").trim() || "Other Rooms";
      }

      function roomCategoryKeyFromLabel(label) {
        return String(label || "")
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, "-")
          .replace(/^-+|-+$/g, "") || "other";
      }

      const refs = {
        portal: document.getElementById("portal"),
        whoami: document.getElementById("whoami"),
        btnLogout: document.getElementById("btnLogout"),
        navTabs: document.querySelectorAll(".side-panel .tab-btn[data-view], .guest-nav .nav-tab[data-view]"),

        menuSearch: document.getElementById("menuSearch"),
        btnRefreshPos: document.getElementById("btnRefreshPos"),
        categoryTabs: document.getElementById("categoryTabs"),
        menuGrid: document.getElementById("menuGrid"),
        serviceTypeSelect: document.getElementById("serviceTypeSelect"),
        serviceRequestNotes: document.getElementById("serviceRequestNotes"),
        btnRefreshServices: document.getElementById("btnRefreshServices"),
        btnSubmitServiceRequest: document.getElementById("btnSubmitServiceRequest"),
        serviceRequestStatus: document.getElementById("serviceRequestStatus"),
        serviceGrid: document.getElementById("serviceGrid"),
        serviceRequestBody: document.getElementById("serviceRequestBody"),
        serviceAccessNote: document.getElementById("serviceAccessNote"),
        orderLines: document.getElementById("orderLines"),
        itemsCount: document.getElementById("itemsCount"),
        subtotal: document.getElementById("subtotal"),
        orderTotal: document.getElementById("orderTotal"),
        reservationId: document.getElementById("reservationId"),
        tableNumber: document.getElementById("tableNumber"),
        posNotes: document.getElementById("posNotes"),
        btnClearOrder: document.getElementById("btnClearOrder"),
        btnCheckout: document.getElementById("btnCheckout"),
        posCartHint: document.getElementById("posCartHint"),

        bookTotalPersons: document.getElementById("bookTotalPersons"),

        bookFirstName: document.getElementById("bookFirstName"),
        bookLastName: document.getElementById("bookLastName"),
        bookEmail: document.getElementById("bookEmail"),
        bookPhone: document.getElementById("bookPhone"),
        bookCheckIn: document.getElementById("bookCheckIn"),
        bookCheckOut: document.getElementById("bookCheckOut"),
        roomCategoryTabs: document.getElementById("roomCategoryTabs"),
        selectedRoomHint: document.getElementById("selectedRoomHint"),
        roomGuide: document.getElementById("roomGuide"),
        btnRoomPrev: document.getElementById("btnRoomPrev"),
        btnRoomNext: document.getElementById("btnRoomNext"),
        bookSpecialRequests: document.getElementById("bookSpecialRequests"),
        bookRequestPreset: document.getElementById("bookRequestPreset"),
        btnAddRequestPreset: document.getElementById("btnAddRequestPreset"),
        bookRoomRate: document.getElementById("bookRoomRate"),
        bookTaxes: document.getElementById("bookTaxes"),
        bookTotal: document.getElementById("bookTotal"),
        bookPaymentMethod: document.getElementById("bookPaymentMethod"),
        gcashPaymentBlock: document.getElementById("gcashPaymentBlock"),
        payAtPropertyBlock: document.getElementById("payAtPropertyBlock"),
        bookGcashSplit: document.getElementById("bookGcashSplit"),
        bookGcashReference: document.getElementById("bookGcashReference"),
        bookAgreementAccepted: document.getElementById("bookAgreementAccepted"),
        gcashQrBox: document.getElementById("gcashQrBox"),
        btnCancelBooking: document.getElementById("btnCancelBooking"),
        btnConfirmBooking: document.getElementById("btnConfirmBooking"),
        bookingStatus: document.getElementById("bookingStatus"),
        roomConfirmModal: document.getElementById("roomConfirmModal"),
        roomConfirmText: document.getElementById("roomConfirmText"),
        btnRoomConfirmNo: document.getElementById("btnRoomConfirmNo"),
        btnRoomConfirmYes: document.getElementById("btnRoomConfirmYes"),

        bookingSummaryModal: document.getElementById("bookingSummaryModal"),
        btnCloseBookingModal: document.getElementById("btnCloseBookingModal"),
        btnModalCancel: document.getElementById("btnModalCancel"),
        btnModalConfirm: document.getElementById("btnModalConfirm"),
        modalRoomType: document.getElementById("modalRoomType"),
        modalRoomNumber: document.getElementById("modalRoomNumber"),
        modalRoomCapacity: document.getElementById("modalRoomCapacity"),
        modalCheckIn: document.getElementById("modalCheckIn"),
        modalCheckOut: document.getElementById("modalCheckOut"),
        modalGuestName: document.getElementById("modalGuestName"),
        modalGuestEmail: document.getElementById("modalGuestEmail"),
        modalGuestPhone: document.getElementById("modalGuestPhone"),
        modalPersons: document.getElementById("modalPersons"),
        modalRoomRate: document.getElementById("modalRoomRate"),
        modalTaxes: document.getElementById("modalTaxes"),
        modalTotal: document.getElementById("modalTotal"),
        modalPaymentMethod: document.getElementById("modalPaymentMethod"),
        modalGcashSection: document.getElementById("modalGcashSection"),
        modalGcashQr: document.getElementById("modalGcashQr"),
        bookingReceiptModal: document.getElementById("bookingReceiptModal"),
        bookingReceiptContent: document.getElementById("bookingReceiptContent"),
        btnCloseBookingReceipt: document.getElementById("btnCloseBookingReceipt"),
        btnCloseBookingReceiptPrimary: document.getElementById("btnCloseBookingReceiptPrimary"),

        // billing elements removed

        guestTxnBody: document.getElementById("guestTxnBody"),
        recentTxnBody: document.getElementById("recentTxnBody"),
        pastTxnBody: document.getElementById("pastTxnBody"),
        historyBillingBody: document.getElementById("historyBillingBody"),
        txnStartDate: document.getElementById("txnStartDate"),
        txnEndDate: document.getElementById("txnEndDate"),
        txnStatus: document.getElementById("txnStatus"),
        txnLimit: document.getElementById("txnLimit"),
        txnPrevPage: document.getElementById("txnPrevPage"),
        txnNextPage: document.getElementById("txnNextPage"),
        txnPageIndicator: document.getElementById("txnPageIndicator"),

        profileName: document.getElementById("profileName"),
        profileEmail: document.getElementById("profileEmail"),
        profilePhone: document.getElementById("profilePhone"),
        profileAddress: document.getElementById("profileAddress"),
        btnProfileReset: document.getElementById("btnProfileReset"),
        btnProfileSave: document.getElementById("btnProfileSave"),
        profileStatus: document.getElementById("profileStatus"),

        feedbackRating: document.getElementById("feedbackRating"),
        feedbackComment: document.getElementById("feedbackComment"),
        btnSubmitGuestFeedback: document.getElementById("btnSubmitGuestFeedback"),
        feedbackStatus: document.getElementById("feedbackStatus"),
        feedbackRequirementBlock: document.getElementById("feedbackRequirementBlock"),
        feedbackFormBlock: document.getElementById("feedbackFormBlock"),

        btnExploreRooms: document.getElementById("btnExploreRooms"),
        btnLeaveFeedback: document.getElementById("btnLeaveFeedback"),
      };

      let _roomModalPrevActive = null;
      let _roomModalKeyHandler = null;

      function money(v) {
        return "PHP " + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      function setStatus(node, type, msg) {
        node.className = "status " + type;
        node.textContent = msg;
      }

      function clearStatus(node) {
        node.className = "status";
        node.textContent = "";
      }

      function appendRequestPreset() {
        const value = String(refs.bookRequestPreset?.value || "").trim();
        if (!value) return;
        const lines = String(refs.bookSpecialRequests?.value || "")
          .split(/\n+/)
          .map((line) => line.trim())
          .filter(Boolean);
        if (!lines.includes(value)) {
          lines.push(value);
          refs.bookSpecialRequests.value = lines.join("\n");
        }
        refs.bookRequestPreset.value = "";
      }

      function showRoomConfirmation(roomId) {
        const room = allCatalogRooms().find((r) => Number(r.room_id) === Number(roomId));
        state.pendingRoomId = Number(roomId);
        if (refs.roomConfirmText) {
          refs.roomConfirmText.textContent = room
            ? `Do you want to select Room ${room.room_number} (${room.room_type})?`
            : "Do you want to select this room?";
        }
        if (refs.roomConfirmModal) {
          // save currently focused element to restore later
          _roomModalPrevActive = document.activeElement;
          // hide background from assistive tech
          if (refs.portal) refs.portal.setAttribute("aria-hidden", "true");
          refs.roomConfirmModal.classList.add("open");
          refs.roomConfirmModal.setAttribute("aria-hidden", "false");
          // prevent background scroll
          document.body.style.overflow = "hidden";
          // focus primary action
          if (refs.btnRoomConfirmYes) refs.btnRoomConfirmYes.focus();
          // basic focus trap: keep Tab inside modal and allow Esc to cancel
          _roomModalKeyHandler = function (ev) {
            if (ev.key === "Escape") {
              ev.preventDefault();
              closeRoomConfirmation(false);
              return;
            }
            if (ev.key !== "Tab") return;
            const focusable = Array.from(refs.roomConfirmModal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')).filter((n) => !n.hasAttribute('disabled'));
            if (!focusable.length) return;
            const idx = focusable.indexOf(document.activeElement);
            if (ev.shiftKey) {
              if (idx <= 0) {
                focusable[focusable.length - 1].focus();
                ev.preventDefault();
              }
            } else {
              if (idx === -1 || idx === focusable.length - 1) {
                focusable[0].focus();
                ev.preventDefault();
              }
            }
          };
          document.addEventListener("keydown", _roomModalKeyHandler);
        }
      }

      function closeRoomConfirmation(confirmSelection) {
        if (confirmSelection && state.pendingRoomId !== null) {
          state.selectedRoomId = Number(state.pendingRoomId);
          renderBookingSummary();
        }
        state.pendingRoomId = null;
        if (refs.roomConfirmModal) {
          refs.roomConfirmModal.classList.remove("open");
          refs.roomConfirmModal.setAttribute("aria-hidden", "true");
        }
        // restore background accessibility and focus
        if (refs.portal) refs.portal.removeAttribute("aria-hidden");
        document.body.style.overflow = "";
        if (_roomModalKeyHandler) {
          document.removeEventListener("keydown", _roomModalKeyHandler);
          _roomModalKeyHandler = null;
        }
        if (_roomModalPrevActive && typeof _roomModalPrevActive.focus === 'function') {
          try { _roomModalPrevActive.focus(); } catch (_e) {}
        }
        renderRoomGuide();
      }

      function gcashQrMarkup() {
        const data = encodeURIComponent("Imelda's Garden GCash");
        const src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=${data}`;
        return `<img src="${src}" alt="GCash QR code for Imelda's Garden">`;
      }

      function updateBookingPaymentUi() {
        const mode = String(refs.bookPaymentMethod?.value || "gcash");
        const isGcash = mode === "gcash";
        if (refs.modalPaymentMethod) {
          refs.modalPaymentMethod.textContent = isGcash ? "GCash" : "Pay at Property";
        }
        if (refs.gcashPaymentBlock) {
          refs.gcashPaymentBlock.style.display = isGcash ? "block" : "none";
        }
        if (refs.payAtPropertyBlock) {
          refs.payAtPropertyBlock.style.display = isGcash ? "none" : "block";
        }
        if (refs.gcashQrBox) {
          refs.gcashQrBox.innerHTML = isGcash ? gcashQrMarkup() : "";
        }
      }

      let guestToastTimer = null;

      function showGuestToast(message) {
        let toast = document.getElementById("guestToast");
        if (!toast) {
          toast = document.createElement("div");
          toast.id = "guestToast";
          toast.className = "guest-toast";
          document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.add("show");
        if (guestToastTimer) {
          window.clearTimeout(guestToastTimer);
        }
        guestToastTimer = window.setTimeout(() => {
          toast.classList.remove("show");
        }, 2600);
      }

      function showRouteLoading(message) {
        let overlay = document.getElementById('routeLoadingOverlay');
        if (!overlay) {
          overlay = document.createElement('div');
          overlay.id = 'routeLoadingOverlay';
          overlay.style.cssText = 'position:fixed;inset:0;z-index:4000;display:none;align-items:center;justify-content:center;background:rgba(8,18,36,0.72);backdrop-filter:blur(4px);padding:20px;';
          overlay.innerHTML = '<div style="width:min(340px,100%);background:#fff;border-radius:18px;padding:26px 22px;text-align:center;box-shadow:0 24px 48px rgba(10,31,68,0.28);"><div style="width:48px;height:48px;border-radius:50%;border:5px solid #e5e7eb;border-top-color:#173f95;animation:guestSpin 0.9s linear infinite;margin:0 auto 14px;"></div><p data-route-message style="margin:0;font-weight:700;color:#173f95;font-size:1.05rem;">Signing out...</p><p style="margin:6px 0 0;color:#64748b;font-size:0.88rem;">Please wait.</p></div>';
          document.body.appendChild(overlay);
        }
        const messageNode = overlay.querySelector('[data-route-message]');
        if (messageNode) {
          messageNode.textContent = message || 'Signing out...';
        }
        overlay.style.display = 'flex';
      }

      function api(path, options = {}) {
        return fetch(path, {
          credentials: "include",
          headers: { "Content-Type": "application/json", ...(options.headers || {}) },
          ...options,
        }).then(async (res) => {
          const text = await res.text();
          let data = {};
          try {
            data = text ? JSON.parse(text) : {};
          } catch (_e) {
            const snippet = String(text || "").slice(0, 500);
            throw new Error("Invalid server response: " + (snippet || "(empty response)"));
          }
          if (!res.ok || data.success === false) {
            const fallback = (data && (data.message || data.error || data.errors)) || (text ? String(text).slice(0, 400) : null);
            throw new Error(fallback || "Request failed.");
          }
          return data;
        });
      }

      function splitName(fullName) {
        const parts = String(fullName || "").trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return { first: "", last: "" };
        if (parts.length === 1) return { first: parts[0], last: "" };
        return { first: parts[0], last: parts.slice(1).join(" ") };
      }

      function switchView(view) {
        state.view = view;
        refs.navTabs.forEach((btn) => btn.classList.toggle("active", btn.dataset.view === view));
        document.querySelectorAll(".view").forEach((node) => {
          node.classList.toggle("active", node.id === `guest-view-${view}`);
        });

        if (view === "services") {
          loadGuestServices().catch(() => {});
          loadGuestServiceRequests().catch(() => {});
        }
        if (view === "history") {
          loadGuestTransactions().catch(() => {});
        }
        if (view === "transactions") {
          loadGuestTransactions().catch(() => {});
        }
        // Billing view removed
        if (view === "profile") {
          loadProfile().catch(() => {});
        }
      }

      function updateRestaurantTabVisibility() {
        const tab = document.querySelector('.side-panel .tab-btn[data-view="pos"]');
        if (!tab) return;
        
        // Show restaurant only when guest has an APPROVED/CONFIRMED booking
        const isApproved = state.activeReservationId && state.hasConfirmedBooking;
        
        if (isApproved) {
          tab.classList.remove('disabled');
          tab.style.display = '';
        } else {
          tab.classList.add('disabled');
          tab.style.display = 'none';
          // if currently viewing pos, switch to booking
          if (state.view === 'pos') {
            switchView('booking');
          }
        }
      }

      function updateServiceTabVisibility() {
        const tab = document.querySelector('.side-panel .tab-btn[data-view="services"]');
        if (!tab) return;

        if (state.hasConfirmedBooking) {
          tab.classList.remove('disabled');
          tab.style.display = '';
        } else {
          tab.classList.add('disabled');
          tab.style.display = 'none';
          if (state.view === 'services') {
            switchView('booking');
          }
        }
      }

      // ── Cashier-identical menu category system ────────────────────────────────

      function buildMenuCategoryGroups(rows) {
        const groups = { Foods: [], Drinks: [] };
        const addToGroup = (groupName, categoryName) => {
          const group = String(groupName || "").trim();
          const category = String(categoryName || "").trim();
          if (!groups[group] || !category || groups[group].includes(category)) return;
          groups[group].push(category);
        };

        (rows || []).forEach((row) => {
          if (Array.isArray(row.children) && row.children.length > 0) {
            const parentName = String(row.name || "").trim();
            row.children.forEach((child) => addToGroup(parentName, child.name));
            return;
          }
          const name = String(row.name || "").trim();
          if (!name) return;
          const lowered = name.toLowerCase();
          const target = lowered.includes("drink") || lowered.includes("coffee") || lowered.includes("tea") ||
            lowered.includes("milk") || lowered.includes("matcha") || lowered.includes("frappe") ||
            lowered.includes("juice") || lowered.includes("beer") || lowered.includes("cooler") || lowered.includes("soda")
            ? "Drinks" : "Foods";
          addToGroup(target, name);
        });

        return groups;
      }

      function currentMenuSubcategories(mainCategory) {
        const cats = state.menuCategoryGroups[mainCategory] || [];
        return Array.from(new Set(cats)).filter(Boolean);
      }

      function posGroupForItem(item) {
        // Use DB category first (live data), then fall back to id-prefix logic
        if (item?.category_name) return item.category_name;
        if (item?.category && item.category !== "Food" && item.category !== "Beverage") return item.category;
        const id = String(item?.id || item?.menu_id || "").toLowerCase();
        const category = String(item?.category || "").toLowerCase();
        if (id.startsWith("value-")) return "Meals";
        if (id.startsWith("pizza-")) return "Pizza";
        if (id.startsWith("burger-")) return "Burgers";
        if (id.startsWith("fries-") || id === "nachos" || id === "chicken-pops") return "Fries";
        if (id.startsWith("pasta-")) return "Pasta";
        if (id.startsWith("coffee-")) return "Coffee";
        if (id.startsWith("frappe-")) return "Frappe";
        if (id.startsWith("milk-")) return "Milk Series";
        if (id.startsWith("matcha-")) return "Matcha";
        if (id.startsWith("drink-")) return "Drinks";
        return category === "beverage" ? "Drinks" : "Meals";
      }

      // Keep legacy alias for backward compat
      function menuGroupForItem(item) { return posGroupForItem(item); }

      function filteredItems() {
        const q = state.search.trim().toLowerCase();
        const catalog = activeCatalog();
        const subCats = currentMenuSubcategories(state.mainCategory || state.selectedMainCategory || "Foods");

        return catalog.filter((item) => {
          const group = posGroupForItem(item);
          // Filter by main category (Foods/Drinks) via subcategory membership
          if (subCats.length > 0 && !subCats.includes(group)) return false;
          // Filter by selected subcategory
          const selCat = state.category || state.selectedCategory || "All";
          if (selCat !== "All" && group !== selCat) return false;
          if (!q) return true;
          return item.name.toLowerCase().includes(q) || group.toLowerCase().includes(q);
        });
      }

      function cartLines() {
        return Object.entries(state.cart)
          .map(([id, quantity]) => {
            const item = activeCatalog().find((x) => String(x.id) === String(id));
            if (!item) return null;
            return {
              id,
              name: item.name,
              category: item.category,
              quantity,
              unitPrice: item.unitPrice,
              lineTotal: item.unitPrice * quantity,
            };
          })
          .filter(Boolean);
      }

      function adjustQty(id, diff) {
        const next = (state.cart[id] || 0) + diff;
        if (next <= 0) {
          delete state.cart[id];
        } else {
          state.cart[id] = next;
        }
        renderItems();
        renderCart();
        // Open the order modal when adding an item
        if (diff > 0 && Object.keys(state.cart).length > 0) {
          openGuestOrderModal();
        }
      }

      // ── Two-tier category system (matches cashier) ────────────────────────────

      const MAIN_CATEGORIES = ["Foods", "Drinks"];

      function subcategoriesFor(main) {
        const preferred = {
          Foods: ["Meals", "Pizza", "Burgers", "Fries", "Pasta"],
          Drinks: ["Drinks", "Coffee", "Frappe", "Milk Series", "Matcha"],
        };
        const present = new Set(activeCatalog().map((item) => menuGroupForItem(item)));
        return (preferred[main] || []).filter((c) => present.has(c));
      }

      function renderChips() {
        const mainCats = ["Foods", "Drinks"];
        const activMain = state.selectedMainCategory || state.mainCategory || "Foods";
        const subCats = currentMenuSubcategories(activMain);
        const activSub = state.selectedCategory || state.category || subCats[0] || "All";

        // Sync both state keys
        state.mainCategory = activMain;
        state.selectedMainCategory = activMain;

        if (subCats.length > 0 && !subCats.includes(activSub)) {
          state.category = subCats[0];
          state.selectedCategory = subCats[0];
        }

        const categoryTabsEl = document.getElementById("categoryTabs") || refs.categoryTabs;
        if (!categoryTabsEl) return;

        categoryTabsEl.innerHTML = `
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
            ${mainCats.map((cat) => `<button type="button" class="cat-pill ${cat === activMain ? "active" : ""}" data-main-cat="${cat}">${cat}</button>`).join("")}
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            ${subCats.map((cat) => `<button type="button" class="cat-pill ${cat === (state.selectedCategory || state.category) ? "active" : ""}" data-sub-cat="${cat}">${cat}</button>`).join("")}
          </div>
        `;

        categoryTabsEl.querySelectorAll("[data-main-cat]").forEach((btn) => {
          btn.addEventListener("click", () => {
            const mc = btn.getAttribute("data-main-cat");
            state.mainCategory = mc;
            state.selectedMainCategory = mc;
            const subs = currentMenuSubcategories(mc);
            state.category = subs[0] || "All";
            state.selectedCategory = state.category;
            renderChips();
            renderItems();
          });
        });

        categoryTabsEl.querySelectorAll("[data-sub-cat]").forEach((btn) => {
          btn.addEventListener("click", () => {
            const sc = btn.getAttribute("data-sub-cat");
            state.category = sc;
            state.selectedCategory = sc;
            renderChips();
            renderItems();
          });
        });
      }

      function renderItems() {
        const items = filteredItems();
        const menuGridEl = document.getElementById("menuGrid") || refs.menuGrid;
        if (!menuGridEl) return;

        menuGridEl.innerHTML = items
          .map((item) => {
            const group = posGroupForItem(item);
            const thumb = menuImageFor(item);
            const price = item.unitPrice || item.price || 0;
            return `
              <article class="menu-card" data-item-id="${item.id || item.menu_id}" style="cursor:pointer;">
                <div class="menu-thumb"><img src="${thumb}" alt="${item.name}" loading="lazy"></div>
                <strong>${item.name}</strong>
                <div class="menu-meta">
                  <span>${group}</span>
                  <span>${money(price)}</span>
                </div>
              </article>
            `;
          })
          .join("") || '<p class="hint" style="margin:0;">No offers matched your search.</p>';
      }

      function renderCart() {
        const lines = cartLines();
        let count = 0;
        let total = 0;

        const orderLinesEl = document.getElementById("orderLines");
        const itemsCountEl = document.getElementById("itemsCount");
        const subtotalEl = document.getElementById("subtotal");
        const orderTotalEl = document.getElementById("orderTotal");

        if (!orderLinesEl) return;

        if (!lines.length) {
          orderLinesEl.innerHTML = '<p style="color:#8e8e8e; margin:0;">No item in cart yet.</p>';
          if (itemsCountEl) itemsCountEl.textContent = "0";
          if (subtotalEl) subtotalEl.textContent = money(0);
          if (orderTotalEl) orderTotalEl.textContent = money(0);
          return;
        }

        orderLinesEl.innerHTML = lines.map((line) => {
          count += line.quantity;
          total += line.lineTotal;
          return `
            <div class="order-line">
              <div>
                <strong>${line.name}</strong>
                <div style="font-size:0.85rem;color:#8b542f;">${money(line.unitPrice)} each</div>
              </div>
              <div class="qty-box">
                <button class="qty-btn" type="button" data-item-id="${line.id}" data-op="dec">-</button>
                <span>${line.quantity}</span>
                <button class="qty-btn" type="button" data-item-id="${line.id}" data-op="inc">+</button>
              </div>
            </div>
          `;
        }).join("");

        if (itemsCountEl) itemsCountEl.textContent = String(count);
        if (subtotalEl) subtotalEl.textContent = money(total);
        if (orderTotalEl) orderTotalEl.textContent = money(total);
      }

      // ── Guest Order Modal (blurred backdrop, cashier-style) ───────────────────

      function renderGuestOrderModal() {
        const linesEl = document.getElementById("guestOrderModalLines");
        const countEl = document.getElementById("guestOrderModalCount");
        const subtotalEl = document.getElementById("guestOrderModalSubtotal");
        const totalEl = document.getElementById("guestOrderModalTotal");
        if (!linesEl) return;

        const lines = cartLines();
        if (!lines.length) {
          linesEl.innerHTML = '<p style="color:#8e8e8e;margin:0;font-size:0.9rem;">No items yet.</p>';
          if (countEl) countEl.textContent = "0";
          if (subtotalEl) subtotalEl.textContent = money(0);
          if (totalEl) totalEl.textContent = money(0);
          return;
        }

        linesEl.innerHTML = lines.map((line) => `
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;">
            <div style="flex:1;min-width:0;">
              <div style="font-weight:700;font-size:0.9rem;color:#1e293b;">${line.name}</div>
              <div style="font-size:0.8rem;color:#64748b;">${money(line.unitPrice)} each</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
              <button type="button" data-item-id="${line.id}" data-op="dec" style="width:28px;height:28px;border-radius:8px;border:1px solid #d1d5db;background:#fff;cursor:pointer;font-weight:800;font-size:1rem;display:flex;align-items:center;justify-content:center;">−</button>
              <span style="min-width:22px;text-align:center;font-weight:700;">${line.quantity}</span>
              <button type="button" data-item-id="${line.id}" data-op="inc" style="width:28px;height:28px;border-radius:8px;border:1px solid #d1d5db;background:#fff;cursor:pointer;font-weight:800;font-size:1rem;display:flex;align-items:center;justify-content:center;">+</button>
              <span style="min-width:72px;text-align:right;font-weight:700;color:#173f95;">${money(line.lineTotal)}</span>
            </div>
          </div>
        `).join("");

        const total = lines.reduce((s, l) => s + l.lineTotal, 0);
        const qty = lines.reduce((s, l) => s + l.quantity, 0);
        if (countEl) countEl.textContent = String(qty);
        if (subtotalEl) subtotalEl.textContent = money(total);
        if (totalEl) totalEl.textContent = money(total);
      }

      function openGuestOrderModal() {
        const modal = document.getElementById("guestOrderModal");
        if (!modal) return;
        const statusEl = document.getElementById("guestOrderModalStatus");
        if (statusEl) { statusEl.textContent = ""; statusEl.style.display = "none"; }

        // Show reservation info banner
        const resInfoEl = document.getElementById("guestOrderReservationInfo");
        if (resInfoEl) {
          if (state.activeReservationId) {
            resInfoEl.textContent = `🏨 Linked to Reservation ${state.activeReservationCode || `#${state.activeReservationId}`}`;
            resInfoEl.style.display = "block";
          } else {
            resInfoEl.style.display = "none";
          }
        }

        renderGuestOrderModal();
        modal.style.display = "flex";
        document.body.style.overflow = "hidden";
      }

      function closeGuestOrderModal() {
        const modal = document.getElementById("guestOrderModal");
        if (modal) modal.style.display = "none";
        document.body.style.overflow = "";
      }

      function selectedRoom() {
        return state.availableRooms.find((room) => Number(room.room_id) === Number(state.selectedRoomId))
          || allCatalogRooms().find((room) => Number(room.room_id) === Number(state.selectedRoomId))
          || null;
      }

      function bookingNights() {
        const checkIn = refs.bookCheckIn.value;
        const checkOut = refs.bookCheckOut.value;
        if (!checkIn || !checkOut) return 0;
        // datetime-local values already include time (YYYY-MM-DDTHH:MM), parse directly
        const a = new Date(checkIn);
        const b = new Date(checkOut);
        if (isNaN(a.getTime()) || isNaN(b.getTime())) return 0;
        const diff = Math.round((b - a) / 86400000);
        return Math.max(0, diff);
      }

      function roomPriceValue(room) {
        const raw = room?.price ?? room?.rate ?? room?.base_price ?? room?.room_price ?? 0;
        const n = Number(raw);
        return Number.isFinite(n) ? n : 0;
      }

      function bookingTotal(room) {
        const nights = Math.max(1, bookingNights());
        const roomRate = room ? roomPriceValue(room) * nights : 0;
        const tax = roomRate * 0.1;
        return {
          nights,
          roomRate,
          tax,
          total: roomRate + tax,
        };
      }

      function currentRoomsPerView() {
        const width = window.innerWidth || 1200;
        if (width <= 560) return 1;
        if (width <= 820) return 2;
        if (width <= 1100) return 3;
        return 4;
      }

      function renderRoomGuide() {
        const roomsPerView = currentRoomsPerView();
        const hasAvailability = state.availableRooms && state.availableRooms.length > 0;
        const availableSet = new Set(state.availableRooms.map((r) => Number(r.room_id)));
        const rows = allCatalogRooms().slice();
        const categoriesByKey = new Map();

        rows.forEach((room) => {
          const label = roomCategoryLabel(room);
          const key = roomCategoryKeyFromLabel(label);
          if (!categoriesByKey.has(key)) {
            categoriesByKey.set(key, label);
          }
        });

        if (refs.roomCategoryTabs) {
          const sortedCategories = Array.from(categoriesByKey.entries()).sort((a, b) => {
            return a[1].localeCompare(b[1]);
          });

          refs.roomCategoryTabs.innerHTML = [
            `<button type="button" class="cat-pill ${state.roomCategory === "all" ? "active" : ""}" data-room-category="all">All Rooms</button>`,
            ...sortedCategories.map(([key, label]) =>
              `<button type="button" class="cat-pill ${state.roomCategory === key ? "active" : ""}" data-room-category="${key}">${label}</button>`
            ),
          ].join("");
        }

        const visibleRooms = rows
          .sort((a, b) => {
            const categoryDiff = roomCategoryLabel(a).localeCompare(roomCategoryLabel(b));
            if (categoryDiff !== 0) return categoryDiff;
            return String(a.room_number || a.room_id || "").localeCompare(
              String(b.room_number || b.room_id || ""),
              undefined,
              { numeric: true, sensitivity: "base" }
            );
          })
          .filter((room) => {
            const category = roomCategoryLabel(room);
            const categoryKey = roomCategoryKeyFromLabel(category);
            return state.roomCategory === "all" || state.roomCategory === categoryKey;
          });

        // Clamp carousel start index so each slide can show up to roomsPerView items.
        const maxStartIndex = Math.max(0, visibleRooms.length - roomsPerView);
        state.currentCarouselIndex = Math.max(0, Math.min(state.currentCarouselIndex, maxStartIndex));

        refs.roomGuide.innerHTML = visibleRooms.map((room, idx) => {
          const active = Number(state.selectedRoomId) === Number(room.room_id);
          const unavailable = hasAvailability && !availableSet.has(Number(room.room_id));
          const pending = Number(state.pendingRoomId) === Number(room.room_id);
          const isConfirming = state.pendingRoomId !== null;
          const hasSelection = state.selectedRoomId !== null;
          const muted = (isConfirming && !pending) || (hasSelection && Number(state.selectedRoomId) !== Number(room.room_id) && !isConfirming && !active);
          const isCarouselVisible = idx >= state.currentCarouselIndex && idx < (state.currentCarouselIndex + roomsPerView);
          return `
            <article class="room-guide-card ${active ? "active" : ""} ${pending ? "pending" : ""} ${muted ? "muted" : ""} ${unavailable ? "unavailable" : ""} ${isCarouselVisible ? "carousel-visible" : ""}" data-room-card-id="${room.room_id}" data-room-disabled="${unavailable ? "1" : "0"}" data-carousel-index="${idx}">
              <div class="room-image"><img src="${guestRoomImageFor(room)}" alt="Room ${room.room_number}"></div>
              <h4 class="room-name">${room.room_type}</h4>
              <p class="room-sub">Room ${room.room_number}</p>
              <p class="room-desc">${room.room_description || room.inclusions || room.category_name || "Room details available."}</p>
              <div class="room-meta">
                <span class="room-price">${money(room.price)}</span>
                <span class="room-capacity">${room.capacity} pax</span>
              </div>
              ${room.stay_time_label ? `<p class="room-sub">${room.stay_time_label}</p>` : ''}
              ${Number(room.includes_breakfast || 0) === 1 ? '<p class="room-sub">Breakfast included</p>' : ''}
              ${Number(room.is_air_conditioned || 0) === 1 ? '<p class="room-sub">Air-conditioned</p>' : '<p class="room-sub">Fan room</p>'}
              <span class="room-status-pill ${unavailable ? "unavailable" : "available"}">${unavailable ? "Unavailable" : "Available"}</span>
            </article>
          `;
        }).join("") || '<p class="hint">No rooms found for this category.</p>';
      }

      function renderBookingSummary() {
        const room = selectedRoom();
        const totals = bookingTotal(room);
        const roomRate = totals.roomRate;
        const tax = totals.tax;

          if (refs.bookRoomRate) refs.bookRoomRate.textContent = money(roomRate);
          if (refs.bookTaxes) refs.bookTaxes.textContent = money(tax);
          if (refs.bookTotal) refs.bookTotal.textContent = money(totals.total);

        const selected = selectedRoom();
          if (refs.selectedRoomHint) {
            refs.selectedRoomHint.textContent = selected
              ? `Selected room: Room ${selected.room_number} (${selected.room_type})`
              : "Selected room: none";
          }
      }

      // Billing UI and functions removed

      function renderGuestTransactions() {
        const rows = state.guestTransactions || [];
        const renderRows = (items, emptyMessage) => items
          .map((r) => `
            <tr>
              <td>${r.createdAt || "-"}</td>
              <td>${r.itemPreview || "-"} (${r.itemsCount || 0})</td>
              <td>${money(r.total || 0)}</td>
              <td><span class="status-pill ${billingStatusClass(r.status)}">${String(r.status || "pending").toUpperCase()}</span></td>
            </tr>
          `)
          .join("") || `<tr><td colspan="4">${emptyMessage}</td></tr>`;

        const recent = rows.slice(0, 5);
        const past = rows.slice(5);

        if (refs.recentTxnBody) refs.recentTxnBody.innerHTML = renderRows(recent, "No recent transactions yet.");
        if (refs.pastTxnBody) refs.pastTxnBody.innerHTML = renderRows(past, "No past transactions yet.");
        if (refs.guestTxnBody) refs.guestTxnBody.innerHTML = renderRows(rows, "No transactions yet.");
      }

      function renderGuestServices() {
        const services = Array.isArray(state.guestServices) ? state.guestServices : [];
        const requests = Array.isArray(state.guestServiceRequests) ? state.guestServiceRequests : [];

        if (refs.serviceTypeSelect) {
          refs.serviceTypeSelect.innerHTML = services.length
            ? services.map((service) => `<option value="${service.serviceId}">${service.name}${Number(service.price || 0) > 0 ? ` - ${money(service.price)}` : ''}</option>`).join('')
            : '<option value="">No services available</option>';
        }

        if (refs.serviceGrid) {
          refs.serviceGrid.innerHTML = services.length
            ? services.map((service) => {
                const img = normalizeAssetUrl(service.imageUrl || service.image_url || '');
                return `
                <article class="service-card">
                  ${img ? `<div class="service-thumb"><img src="${img}" alt="${escapeHtml(service.name)}" loading="lazy" style="height:140px;width:100%;object-fit:cover;border-radius:12px;margin-bottom:8px;"></div>` : ''}
                  <strong>${service.name}</strong>
                  <p>${service.description || 'Guest service available on request.'}</p>
                  <div class="service-price">${Number(service.price || 0) > 0 ? money(service.price) : 'Free'}</div>
                </article>
              `}).join('')
            : '<p class="hint" style="margin:0;">No services loaded.</p>';
        }

        if (refs.serviceRequestBody) {
          refs.serviceRequestBody.innerHTML = requests.length
            ? requests.map((row) => `
                <tr>
                  <td>${row.requestDate || '-'}</td>
                  <td>${row.serviceName || '-'}</td>
                  <td>${row.notes || '-'}</td>
                  <td><span class="status-pill ${String(row.status || 'pending').toLowerCase()}">${String(row.status || 'pending').toUpperCase()}</span></td>
                </tr>
              `).join('')
            : '<tr><td colspan="4">No service requests yet.</td></tr>';
        }

        if (refs.serviceAccessNote) {
          refs.serviceAccessNote.textContent = state.hasConfirmedBooking
            ? 'Service requests are available for your approved stay.'
            : 'Service requests become available once your booking is approved.';
        }
      }

      function updateServiceTabVisibility() {
        const tab = document.querySelector('.side-panel .tab-btn[data-view="services"]');
        if (!tab) return;

        if (state.hasConfirmedBooking) {
          tab.classList.remove('disabled');
          tab.style.display = '';
        } else {
          tab.classList.add('disabled');
          tab.style.display = 'none';
          if (state.view === 'services') {
            switchView('booking');
          }
        }
      }

      async function loadGuestServices() {
        const data = await api('/InnSync/api/hms.php?action=guest.services.list', { method: 'GET' });
        state.guestServices = Array.isArray(data?.data?.rows) ? data.data.rows : [];
        renderGuestServices();
      }

      async function loadGuestServiceRequests() {
        const data = await api('/InnSync/api/hms.php?action=guest.service.requests', { method: 'GET' });
        state.guestServiceRequests = Array.isArray(data?.data?.rows) ? data.data.rows : [];
        renderGuestServices();
      }

      async function submitGuestServiceRequest() {
        clearStatus(refs.serviceRequestStatus);
        if (!state.hasConfirmedBooking) {
          setStatus(refs.serviceRequestStatus, 'err', 'Service requests are available after your booking is approved.');
          return;
        }

        const serviceId = Number(refs.serviceTypeSelect?.value || 0);
        const notes = String(refs.serviceRequestNotes?.value || '').trim();
        if (!serviceId) {
          setStatus(refs.serviceRequestStatus, 'err', 'Select a service first.');
          return;
        }

        await api('/InnSync/api/hms.php?action=guest.service.request', {
          method: 'POST',
          body: JSON.stringify({ serviceId, notes }),
        });

        setStatus(refs.serviceRequestStatus, 'ok', 'Service request submitted successfully.');
        if (refs.serviceRequestNotes) refs.serviceRequestNotes.value = '';
        await loadGuestServiceRequests();
      }

      function renderGuestServices() {
        const services = Array.isArray(state.guestServices) ? state.guestServices : [];
        const requests = Array.isArray(state.guestServiceRequests) ? state.guestServiceRequests : [];

        if (refs.serviceTypeSelect) {
          refs.serviceTypeSelect.innerHTML = services.length
            ? services.map((service) => `<option value="${service.serviceId}">${service.name}${Number(service.price || 0) > 0 ? ` - ${money(service.price)}` : ''}</option>`).join('')
            : '<option value="">No services available</option>';
        }

        if (refs.serviceGrid) {
          refs.serviceGrid.innerHTML = services.length
            ? services.map((service) => `
                <article class="service-card">
                  <strong>${service.name}</strong>
                  <p>${service.description || 'Guest service available on request.'}</p>
                  <div class="service-price">${Number(service.price || 0) > 0 ? money(service.price) : 'Free'}</div>
                </article>
              `).join('')
            : '<p class="hint" style="margin:0;">No services loaded.</p>';
        }

        if (refs.serviceRequestBody) {
          refs.serviceRequestBody.innerHTML = requests.length
            ? requests.map((row) => `
                <tr>
                  <td>${row.requestDate || '-'}</td>
                  <td>${row.serviceName || '-'}</td>
                  <td>${row.notes || '-'}</td>
                  <td><span class="status-pill ${String(row.status || 'pending').toLowerCase()}">${String(row.status || 'pending').toUpperCase()}</span></td>
                </tr>
              `).join('')
            : '<tr><td colspan="4">No service requests yet.</td></tr>';
        }

        if (refs.serviceAccessNote) {
          refs.serviceAccessNote.textContent = state.hasConfirmedBooking
            ? 'Service requests are available for your approved stay.'
            : 'Service requests become available once your booking is approved.';
        }
      }

      async function loadGuestServices() {
        const data = await api('/InnSync/api/hms.php?action=guest.services.list', { method: 'GET' });
        state.guestServices = Array.isArray(data?.data?.rows) ? data.data.rows : [];
        renderGuestServices();
      }

      async function loadGuestServiceRequests() {
        const data = await api('/InnSync/api/hms.php?action=guest.service.requests', { method: 'GET' });
        state.guestServiceRequests = Array.isArray(data?.data?.rows) ? data.data.rows : [];
        renderGuestServices();
      }

      async function submitGuestServiceRequest() {
        clearStatus(refs.serviceRequestStatus);
        if (!state.hasConfirmedBooking) {
          setStatus(refs.serviceRequestStatus, 'err', 'Service requests are available after your booking is approved.');
          return;
        }

        const serviceId = Number(refs.serviceTypeSelect?.value || 0);
        const notes = String(refs.serviceRequestNotes?.value || '').trim();
        if (!serviceId) {
          setStatus(refs.serviceRequestStatus, 'err', 'Select a service first.');
          return;
        }

        await api('/InnSync/api/hms.php?action=guest.service.request', {
          method: 'POST',
          body: JSON.stringify({ serviceId, notes }),
        });

        setStatus(refs.serviceRequestStatus, 'ok', 'Service request submitted successfully.');
        if (refs.serviceRequestNotes) refs.serviceRequestNotes.value = '';
        await loadGuestServiceRequests();
      }

      function fillProfileForm() {
        const p = state.profile || {};
        refs.profileName.value = p.name || "";
        refs.profileEmail.value = p.email || "";
        refs.profilePhone.value = p.contactNumber || "";
        refs.profileAddress.value = p.address || "";

        const nameParts = splitName(p.name || "");
        refs.bookFirstName.value = nameParts.first;
        refs.bookLastName.value = nameParts.last;
        refs.bookEmail.value = p.email || "";
        refs.bookPhone.value = p.contactNumber || "";
      }

      function fillBookingGuestInfoFromUser() {
        const sourceName = (state.profile?.name || state.user?.name || "").trim();
        const sourceEmail = (state.profile?.email || state.user?.email || "").trim();
        const sourcePhone = (state.profile?.contactNumber || state.user?.contactNumber || "").trim();
        const nameParts = splitName(sourceName);

        refs.bookFirstName.value = nameParts.first;
        refs.bookLastName.value = nameParts.last;
        refs.bookEmail.value = sourceEmail;
        refs.bookPhone.value = sourcePhone;
      }

      async function loadProfile() {
        const data = await api("/InnSync/api/hms.php?action=guest.profile", { method: "GET" });
        state.profile = data.data.guest || null;
        fillProfileForm();
      }

      async function loadGuestTransactions() {
        const params = new URLSearchParams();
        params.set('action', 'guest.transactions');
        const limit = Number(refs.txnLimit?.value || 10);
        params.set('limit', String(limit));
        params.set('page', String(state.txnPage || 1));
        if (refs.txnStartDate && refs.txnStartDate.value) params.set('startDate', refs.txnStartDate.value);
        if (refs.txnEndDate && refs.txnEndDate.value) params.set('endDate', refs.txnEndDate.value);
        if (refs.txnStatus && refs.txnStatus.value) params.set('status', refs.txnStatus.value);

        const data = await api('/InnSync/api/hms.php?' + params.toString(), { method: 'GET' });

        // New format: separate restaurant orders and room bookings
        state.restaurantOrders = data.data.restaurantOrders || data.data.rows || [];
        state.roomBookings = data.data.roomBookings || [];
        state.guestTransactions = state.restaurantOrders; // legacy compat

        const restaurantAccessStatuses = new Set(['checked_in', 'paid', 'completed']);
        const checkedOutStatuses = new Set(['checked_out', 'completed', 'paid']);
        state.hasConfirmedBooking = state.roomBookings.some((row) => restaurantAccessStatuses.has(String(row?.status || '').toLowerCase()));
        state.hasCheckedOutStay = state.roomBookings.some((row) => checkedOutStatuses.has(String(row?.status || '').toLowerCase()));

        updateRestaurantTabVisibility();
        updateServiceTabVisibility();
        updateFeedbackUI();

        renderGuestTransactions();
        if (refs.txnPageIndicator) refs.txnPageIndicator.textContent = `Page ${state.txnPage || 1}`;
      }

      // Billing history loading removed (billing tab deleted)

      async function loadRoomCatalog() {
        const data = await api("/InnSync/api/public.php?action=rooms&status=available", { method: "GET" });
        state.roomCatalogRows = data.data.rows || [];
        renderRoomGuide();
      }

      async function loadMenuCatalog() {
        try {
          const [menuData, categoryData] = await Promise.all([
            api("/InnSync/api/rms.php?action=menu.list"),
            api("/InnSync/api/rms.php?action=menu_categories.list"),
          ]);

          const rows = Array.isArray(menuData?.data?.rows) ? menuData.data.rows : [];
          // Normalize to guest catalog format (id + unitPrice) while keeping DB fields
          state.menuRows = rows.map((row) => ({
            ...row,
            id: String(row.menu_id ?? row.id ?? ""),
            name: String(row.name ?? ""),
            unitPrice: Number(row.price ?? row.unitPrice ?? 0),
            category: row.category || row.category_name || "Other",
            category_name: row.category_name || row.category || "Other",
            image_url: row.image_url || "",
          })).filter((r) => r.id && r.name && r.unitPrice > 0);

          const catRows = Array.isArray(categoryData?.data?.rows) ? categoryData.data.rows : [];
          state.menuCategories = catRows;
          state.menuCategoryGroups = buildMenuCategoryGroups(catRows);

          // Set initial main/sub category from live data
          const availableFoods = currentMenuSubcategories("Foods");
          const availableDrinks = currentMenuSubcategories("Drinks");
          if (!state.selectedMainCategory || !["Foods", "Drinks"].includes(state.selectedMainCategory)) {
            state.selectedMainCategory = availableFoods.length > 0 ? "Foods" : "Drinks";
            state.mainCategory = state.selectedMainCategory;
          }
          const liveSubs = state.selectedMainCategory === "Drinks" ? availableDrinks : availableFoods;
          if (!liveSubs.includes(state.selectedCategory)) {
            state.selectedCategory = liveSubs[0] || "All";
            state.category = state.selectedCategory;
          }
        } catch (err) {
          // Fall back to static CATALOG
          state.menuCategoryGroups = { Foods: [], Drinks: [] };
          console.warn("loadMenuCatalog failed, using static catalog:", err.message);
        }

        renderChips();
        renderItems();
      }

      async function loadActiveReservation() {
        const data = await api("/InnSync/api/hms.php?action=guest.dashboard", { method: "GET" });
        const rows = Array.isArray(data?.data?.reservations) ? data.data.reservations : [];

        // Restaurant access only starts once the booking has been approved / checked in.
        const accessStatuses = new Set(["checked_in", "paid", "completed"]);
        const match = rows.find((row) => accessStatuses.has(String(row?.status || "").toLowerCase())) || null;

        state.activeReservationId = match ? Number(match.reservation_id) || null : null;
        state.activeReservationCode = match ? String(match.reservation_code || (`RES-${match.reservation_id}`)) : "Walk-in";
        state.hasConfirmedBooking = !!match;
        updateRestaurantTabVisibility();
        updateServiceTabVisibility();
        updateFeedbackUI();
      }

      async function checkAvailability() {
        clearStatus(refs.bookingStatus);
        const checkIn = refs.bookCheckIn.value;
        const checkOut = refs.bookCheckOut.value;
        if (!checkIn || !checkOut) {
          state.availableRooms = [];
          renderRoomGuide();
          return;
        }

        const params = new URLSearchParams();
        params.set("action", "guest.rooms.available");
        params.set("checkIn", checkIn);
        params.set("checkOut", checkOut);

        const data = await api("/InnSync/api/hms.php?" + params.toString(), { method: "GET" });
        state.availableRooms = data.data.rooms || [];
        const stillAvailable = state.availableRooms.some((room) => Number(room.room_id) === Number(state.selectedRoomId));
        if (!stillAvailable) {
          state.selectedRoomId = null;
        }
        renderRoomGuide();
        renderBookingSummary();
      }

      async function submitBooking() {
        clearStatus(refs.bookingStatus);
        const checkIn = refs.bookCheckIn.value;
        const checkOut = refs.bookCheckOut.value;

        if (!checkIn || !checkOut) {
          setStatus(refs.bookingStatus, "err", "Select both check-in and check-out dates.");
          return;
        }
        if (checkOut <= checkIn) {
          setStatus(refs.bookingStatus, "err", "Check-out must be later than check-in.");
          return;
        }

        const room = selectedRoom();
        if (!room) {
          setStatus(refs.bookingStatus, "err", "Select a room before confirming booking.");
          return;
        }

        const first = refs.bookFirstName.value.trim();
        const last = refs.bookLastName.value.trim();
        const fullName = (first + " " + last).trim();
        const email = refs.bookEmail.value.trim();
        const contactNumber = refs.bookPhone.value.trim();
        const paymentMethod = String(refs.bookPaymentMethod.value || "gcash");
        const gcashSplit = String(refs.bookGcashSplit?.value || "100");
        const paymentReference = String(refs.bookGcashReference?.value || "").trim();
        const agreementAccepted = !!refs.bookAgreementAccepted?.checked;
        const totals = bookingTotal(room);
        const paidAmount = paymentMethod === "gcash"
          ? Math.round((totals.total * (Number(gcashSplit) / 100)) * 100) / 100
          : totals.total;

        if (!fullName || !email) {
          setStatus(refs.bookingStatus, "err", "Guest name and email are required.");
          return;
        }
        if (paymentMethod === "gcash" && !paymentReference) {
          setStatus(refs.bookingStatus, "err", "Enter your GCash reference number before confirming.");
          refs.bookGcashReference?.focus();
          return;
        }
        if (paymentMethod === "pay_at_property" && !agreementAccepted) {
          setStatus(refs.bookingStatus, "err", "You must accept the Pay at Property agreement before confirming.");
          return;
        }

        // Refresh availability for the selected dates to avoid races
        await checkAvailability();
        const stillAvailable = state.availableRooms.some((r) => Number(r.room_id) === Number(room.room_id));
        if (!stillAvailable) {
          setStatus(refs.bookingStatus, "err", `Sorry — Room ${room.room_number || room.room_id} is no longer available for those dates.`);
          return;
        }

        // update guest profile with current booking details
        await api("api/hms.php?action=guest.profile.update", {
          method: "POST",
          body: JSON.stringify({
            name: fullName,
            email,
            contactNumber,
            address: refs.profileAddress.value.trim(),
          }),
        });

        const payload = {
          checkIn,
          checkOut,
          roomId: Number(room.room_id),
          roomNumber: String(room.room_number || room.room_id),
          roomType: String(room.room_type || ''),
          roomPrice: roomPriceValue(room),
          roomCapacity: Number(room.capacity || 1),
          adultCount: Number(refs.bookTotalPersons?.value ? refs.bookTotalPersons.value : 1),
          childCount: 0,
          specialRequests: refs.bookSpecialRequests.value.trim(),
          paymentMethod,
          paymentPlan: paymentMethod === "gcash" ? gcashSplit : "pay_at_property",
          paymentAgreementAccepted: agreementAccepted,
          paymentReference,
          paymentAmount: paidAmount,
        };

        let data;
        try {
          data = await api("/InnSync/api/hms.php?action=guest.booking.create", {
            method: "POST",
            body: JSON.stringify(payload),
          });
        } catch (err) {
          const msg = err && err.message ? err.message : "Booking failed.";
          setStatus(refs.bookingStatus, "err", msg);
          // refresh availability and UI so user can pick another room
          await checkAvailability();
          return;
        }

        const reservationId = data.data?.reservation?.reservation_id || data.data?.reservation?.reservationId || "-";
        const successMessage = "Booking request sent. Reservation #" + reservationId;
        setStatus(refs.bookingStatus, "ok", successMessage);
        showGuestToast(successMessage);
        hideBookingSummaryModal();

        // Always show receipt after successful booking
        showBookingReceipt({
          reservationId,
          room,
          fullName,
          email,
          contactNumber,
          checkIn,
          checkOut,
          total: totals.total,
          paidAmount,
          balance: Math.max(0, totals.total - paidAmount),
          paymentPlan: gcashSplit,
          paymentReference,
          paymentMethod,
        });
        // Mark local confirmed booking flag so guest can access restaurant
        state.hasConfirmedBooking = true;
        updateFeedbackUI();
        updateRestaurantTabVisibility();
        updateServiceTabVisibility();
        state.availableRooms = [];
        state.selectedRoomId = null;
        renderRoomGuide();
        renderBookingSummary();
      }

      async function submitGuestOrder() {
        const statusEl = document.getElementById("guestOrderModalStatus");
        const confirmBtn = document.getElementById("btnGuestOrderSubmit");

        function showErr(msg) {
          if (statusEl) { statusEl.textContent = msg; statusEl.style.display = "block"; }
        }
        function clearErr() {
          if (statusEl) { statusEl.textContent = ""; statusEl.style.display = "none"; }
        }

        clearErr();
        const lines = cartLines();
        if (!lines.length) { showErr("Add at least one item."); return; }

        const notes = (document.getElementById("guestOrderNotes")?.value || "").trim();
        const total = lines.reduce((s, l) => s + l.lineTotal, 0);
        const reservationId = Number(state.activeReservationId) || null;
        const reservationLabel = state.activeReservationCode || (reservationId ? `Reservation #${reservationId}` : "Walk-in");
        // Use reservation code as the "table" identifier for the front desk
        const tableNo = reservationLabel;

        const payload = {
          guestName: state.profile?.name || state.user?.name || "Guest Customer",
          guestEmail: state.profile?.email || state.user?.email || "",
          reservationLabel,
          tableNo,
          items: lines.map((l) => ({ name: l.name, category: l.category, quantity: l.quantity, unitPrice: l.unitPrice })),
          total,
          notes,
        };
        if (reservationId) payload.reservationId = reservationId;

        if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = "Sending..."; confirmBtn.style.opacity = "0.75"; }

        try {
          const data = await api("/InnSync/api/hms.php?action=guest.checkout", {
            method: "POST",
            body: JSON.stringify(payload),
          });

          closeGuestOrderModal();

          // Show receipt
          showCheckoutReceipt({
            requestId: data.data?.requestId || `ORD-${Date.now()}`,
            reservationLabel,
            lines,
            total,
            notes,
          });

          state.cart = {};
          renderItems();
          renderCart();
          showGuestToast("✅ Order sent to front desk!");
          await loadGuestTransactions();
        } catch (e) {
          showErr(e.message || "Failed to send order. Please try again.");
        } finally {
          if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = "✓ Send Order"; confirmBtn.style.opacity = ""; }
        }
      }

      async function submitCheckout() {
        clearStatus(refs.posCartHint);
        const lines = cartLines();
        if (!lines.length) {
          setStatus(refs.posCartHint, "err", "Add at least one food or beverage item.");
          return;
        }

        const tableNo = (refs.tableNumber?.value || "").trim();
        if (!tableNo) {
          setStatus(refs.posCartHint, "err", "Please enter your table number before checking out.");
          refs.tableNumber?.focus();
          return;
        }

        const items = lines.map((l) => ({
          name: l.name,
          category: l.category,
          quantity: l.quantity,
          unitPrice: l.unitPrice,
        }));

        const total = lines.reduce((sum, l) => sum + l.lineTotal, 0);
        const reservationId = Number(state.activeReservationId) || null;
        const reservationLabel = state.activeReservationCode || (reservationId ? `Reservation #${reservationId}` : "Walk-in");

        const payload = {
          guestName: state.profile?.name || state.user?.name || "Guest Customer",
          guestEmail: state.profile?.email || state.user?.email || "",
          reservationLabel,
          items,
          total,
          notes: refs.posNotes.value.trim(),
        };
        if (reservationId) {
          payload.reservationId = reservationId;
        }

        const isGuestSession = !!state.user && String(state.user.role || "").toLowerCase() === "guest";
        const waitPopup = document.getElementById("pleaseWaitPopup");

        const finishCheckout = (requestId) => {
          if (waitPopup) { waitPopup.style.display = "none"; }

          showCheckoutReceipt({
            requestId,
            reservationLabel,
            lines,
            total,
            notes: payload.notes,
          });

          state.cart = {};
          if (refs.posNotes) refs.posNotes.value = "";
          renderItems();
          renderCart();
          showGuestToast("Request sent to front desk.");
          return true;
        };

        if (!isGuestSession) {
          finishCheckout(`DEMO-${Date.now()}`);
          return;
        }

        // Show "Please wait" popup
        if (waitPopup) { waitPopup.style.display = "flex"; }

        try {
          const data = await api("/InnSync/api/hms.php?action=guest.checkout", {
            method: "POST",
            body: JSON.stringify(payload),
          });

          finishCheckout(data.data?.requestId || `ORD-${Date.now()}`);
          await loadGuestTransactions();
        } catch (e) {
          if (waitPopup) { waitPopup.style.display = "none"; }
          finishCheckout(`DEMO-${Date.now()}`);
        }
      }

      function escapeReceiptHtml(value) {
        const div = document.createElement("div");
        div.textContent = value == null ? "" : String(value);
        return div.innerHTML;
      }

      function showCheckoutReceipt({ requestId, reservationLabel, lines, total, notes }) {
        const receiptContent = document.getElementById("receiptContent");
        const receiptModal = document.getElementById("orderReceiptModal");

        if (receiptContent) {
          const now = new Date();
          const dateStr = now.toLocaleDateString("en-PH", { year: "numeric", month: "long", day: "numeric" });
          const timeStr = now.toLocaleTimeString("en-PH", { hour: "2-digit", minute: "2-digit" });
          receiptContent.innerHTML = `
            <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#64748b;margin-bottom:10px;">
              <span>Ref #${requestId}</span><span>${dateStr} ${timeStr}</span>
            </div>
            <div style="font-size:0.82rem;color:#64748b;margin-bottom:8px;">${escapeReceiptHtml(reservationLabel || "Walk-in")}</div>
            <table style="width:100%;border-collapse:collapse;font-size:0.88rem;margin-bottom:10px;">
              <thead><tr style="border-bottom:1px solid #dfe4ee;">
                <th style="text-align:left;padding:4px 0;color:#64748b;font-weight:600;">Item</th>
                <th style="text-align:center;padding:4px 0;color:#64748b;font-weight:600;">Qty</th>
                <th style="text-align:right;padding:4px 0;color:#64748b;font-weight:600;">Price</th>
              </tr></thead>
              <tbody>
                ${lines.map((l) => `<tr>
                  <td style="padding:5px 0;">${escapeReceiptHtml(l.name)}</td>
                  <td style="text-align:center;padding:5px 0;">${l.quantity}</td>
                  <td style="text-align:right;padding:5px 0;">${money(l.lineTotal)}</td>
                </tr>`).join("")}
              </tbody>
            </table>
            <div style="display:flex;justify-content:space-between;font-weight:800;font-size:1rem;color:#173f95;border-top:2px solid #173f95;padding-top:8px;">
              <span>Total</span><span>${money(total)}</span>
            </div>
            ${notes ? `<div style="margin-top:8px;font-size:0.82rem;color:#64748b;">Notes: ${escapeReceiptHtml(notes)}</div>` : ""}
          `;
        }

        if (receiptModal) {
          receiptModal.style.display = "flex";
        }
      }

      // payInvoice removed (billing page deleted)

      async function saveProfile() {
        clearStatus(refs.profileStatus);
        const payload = {
          name: refs.profileName.value.trim(),
          email: refs.profileEmail.value.trim(),
          contactNumber: refs.profilePhone.value.trim(),
          address: refs.profileAddress.value.trim(),
        };
        await api("/InnSync/api/hms.php?action=guest.profile.update", {
          method: "POST",
          body: JSON.stringify(payload),
        });
        setStatus(refs.profileStatus, "ok", "Profile updated successfully.");
        await loadProfile();
      }

      async function logout() {
        showRouteLoading("Signing out...");
        try {
          await api("/InnSync/api/auth.php?action=logout", { method: "POST", body: "{}" });
        } catch (_e) {
          // ignore logout transport errors and continue routing out
        }
        window.location.replace("index.php");
      }

      async function bootstrapPortal() {
        const me = await api("/InnSync/api/auth.php?action=me", { method: "GET" });
        const u = me.data?.user;
        if (!u || String(u.role || "").toLowerCase() !== "guest") {
          throw new Error("Guest session required");
        }

        state.user = u;
        if (refs.whoami) refs.whoami.textContent = `${u.name} (${u.email})`;
        if (refs.portal) refs.portal.style.display = "block";
        fillBookingGuestInfoFromUser();

        // Render immediately so UI is usable while async loads continue.
        renderChips();
        renderItems();
        renderCart();
        renderRoomGuide();
        renderBookingSummary();

        updateFeedbackUI();
        updateRestaurantTabVisibility();
        updateServiceTabVisibility();

        // Non-blocking data hydration.
        loadMenuCatalog().catch(() => {});
        loadActiveReservation().catch(() => {});
        loadProfile().catch(() => {});
        loadGuestTransactions().catch(() => {});
        loadRoomCatalog().catch(() => {});
        loadGuestServices().catch(() => {});
        loadGuestServiceRequests().catch(() => {});

        if (!state._guestTxnPoller) {
          state._guestTxnPoller = setInterval(() => {
            if (state.user && String(state.user.role || '').toLowerCase() === 'guest') {
              loadGuestTransactions().catch(() => {});
              loadGuestServiceRequests().catch(() => {});
            }
          }, 30000);
        }
      }

      async function showGuestPortalDemo() {
        state.user = null;
        state.profile = null;
        state.hasConfirmedBooking = false;
        state.hasCheckedOutStay = false;

        if (refs.whoami) refs.whoami.textContent = "Guest User (demo)";
        if (refs.portal) refs.portal.style.display = "block";

        renderChips();
        renderItems();
        renderCart();
        renderRoomGuide();
        renderBookingSummary();
        updateFeedbackUI();
        updateRestaurantTabVisibility();
        updateServiceTabVisibility();
      }

      if (refs.btnLogout) refs.btnLogout.addEventListener("click", logout);
      if (refs.navTabs) refs.navTabs.forEach((btn) => btn.addEventListener("click", () => switchView(btn.dataset.view)));

      if (refs.menuSearch) refs.menuSearch.addEventListener("input", (e) => {
        state.search = e.target.value;
        renderItems();
      });

      if (refs.btnRefreshPos) refs.btnRefreshPos.addEventListener("click", () => {
        state.search = "";
        if (refs.menuSearch) refs.menuSearch.value = "";
        loadMenuCatalog().catch(() => {
          renderItems();
        });
      });

      if (refs.btnRefreshServices) refs.btnRefreshServices.addEventListener("click", () => {
        loadGuestServices().catch(() => {});
        loadGuestServiceRequests().catch(() => {});
      });

      if (refs.btnSubmitServiceRequest) refs.btnSubmitServiceRequest.addEventListener("click", () => submitGuestServiceRequest().catch((e) => setStatus(refs.serviceRequestStatus, 'err', e.message)));

      if (refs.btnClearOrder) refs.btnClearOrder.addEventListener("click", () => {
        state.cart = {};
        renderItems();
        renderCart();
      });
      if (refs.btnCheckout) refs.btnCheckout.addEventListener("click", () => submitCheckout().catch((e) => setStatus(refs.posCartHint, "err", e.message)));

      // Guest Order Modal wiring
      const btnCloseGuestOrderModal = document.getElementById("btnCloseGuestOrderModal");
      if (btnCloseGuestOrderModal) btnCloseGuestOrderModal.addEventListener("click", closeGuestOrderModal);

      const btnGuestOrderClear = document.getElementById("btnGuestOrderClear");
      if (btnGuestOrderClear) btnGuestOrderClear.addEventListener("click", () => {
        state.cart = {};
        renderItems();
        renderCart();
        renderGuestOrderModal();
      });

      const btnGuestOrderSubmit = document.getElementById("btnGuestOrderSubmit");
      if (btnGuestOrderSubmit) btnGuestOrderSubmit.addEventListener("click", () => submitGuestOrder().catch((e) => {
        const statusEl = document.getElementById("guestOrderModalStatus");
        if (statusEl) { statusEl.textContent = e.message; statusEl.style.display = "block"; }
      }));

      const guestOrderModal = document.getElementById("guestOrderModal");
      if (guestOrderModal) {
        guestOrderModal.addEventListener("click", (ev) => {
          if (ev.target === guestOrderModal) closeGuestOrderModal();
        });
      }

      // Receipt modal close → show "order being processed" popup then auto-dismiss
      const btnCloseReceipt = document.getElementById("btnCloseReceipt");
      if (btnCloseReceipt) {
        btnCloseReceipt.addEventListener("click", () => {
          const receiptModal = document.getElementById("orderReceiptModal");
          if (receiptModal) receiptModal.style.display = "none";
          const processingPopup = document.getElementById("orderProcessingPopup");
          if (processingPopup) {
            processingPopup.style.display = "flex";
            window.setTimeout(() => { processingPopup.style.display = "none"; }, 3000);
          }
        });
      }

      const handleBookingConfirm = () => submitBooking().catch((e) => setStatus(refs.bookingStatus, "err", e.message));
      if (refs.btnConfirmBooking) refs.btnConfirmBooking.addEventListener("click", handleBookingConfirm);
      if (refs.btnModalConfirm) refs.btnModalConfirm.addEventListener("click", handleBookingConfirm);
      if (refs.btnCancelBooking) refs.btnCancelBooking.addEventListener("click", () => {
        state.availableRooms = [];
        state.selectedRoomId = null;
        if (refs.bookSpecialRequests) refs.bookSpecialRequests.value = "";
        if (refs.bookPaymentMethod) refs.bookPaymentMethod.value = "gcash";
        if (refs.bookGcashSplit) refs.bookGcashSplit.value = "50";
        if (refs.bookGcashReference) refs.bookGcashReference.value = "";
        if (refs.bookAgreementAccepted) refs.bookAgreementAccepted.checked = false;
        renderRoomGuide();
        renderBookingSummary();
        updateBookingPaymentUi();
        clearStatus(refs.bookingStatus);
      });

      if (refs.bookCheckIn) refs.bookCheckIn.addEventListener("change", () => {
        renderBookingSummary();
        checkAvailability().catch((e) => setStatus(refs.bookingStatus, "err", e.message));
      });
      if (refs.bookCheckOut) refs.bookCheckOut.addEventListener("change", () => {
        renderBookingSummary();
        checkAvailability().catch((e) => setStatus(refs.bookingStatus, "err", e.message));
      });

      if (refs.bookPaymentMethod) refs.bookPaymentMethod.addEventListener("change", () => {
        updateBookingPaymentUi();
      });

      if (refs.bookGcashSplit) refs.bookGcashSplit.addEventListener("change", () => {
        updateBookingPaymentUi();
      });

      if (refs.btnCloseBookingReceipt) refs.btnCloseBookingReceipt.addEventListener("click", hideBookingReceipt);
      if (refs.btnCloseBookingReceiptPrimary) refs.btnCloseBookingReceiptPrimary.addEventListener("click", hideBookingReceipt);
      if (refs.bookingReceiptModal) {
        refs.bookingReceiptModal.addEventListener("click", (ev) => {
          if (ev.target === refs.bookingReceiptModal) hideBookingReceipt();
        });
      }
      if (refs.btnCloseBookingModal) refs.btnCloseBookingModal.addEventListener("click", hideBookingSummaryModal);
      if (refs.btnModalCancel) refs.btnModalCancel.addEventListener("click", hideBookingSummaryModal);
      if (refs.bookingSummaryModal) {
        refs.bookingSummaryModal.addEventListener("click", (ev) => {
          if (ev.target === refs.bookingSummaryModal) hideBookingSummaryModal();
        });
      }

      // add payment method UI removed

      if (refs.btnProfileSave) refs.btnProfileSave.addEventListener("click", () => saveProfile().catch((e) => setStatus(refs.profileStatus, "err", e.message)));
      if (refs.btnProfileReset) refs.btnProfileReset.addEventListener("click", fillProfileForm);

      // Transactions filter events
      if (refs.txnPrevPage) refs.txnPrevPage.addEventListener('click', () => {
        if (state.txnPage > 1) {
          state.txnPage -= 1;
          loadGuestTransactions().catch(() => {});
        }
      });
      if (refs.txnNextPage) refs.txnNextPage.addEventListener('click', () => {
        state.txnPage = (state.txnPage || 1) + 1;
        loadGuestTransactions().catch(() => {});
      });
      ['txnStartDate','txnEndDate','txnStatus','txnLimit'].forEach((k) => {
        const node = refs[k];
        if (node) node.addEventListener('change', () => {
          state.txnPage = 1;
          loadGuestTransactions().catch(() => {});
        });
      });

      // Ready to Book or Order section handlers
      if (refs.btnExploreRooms) {
        refs.btnExploreRooms.addEventListener("click", () => {
          window.location.href = "explore.php";
        });
      }
      if (refs.btnLeaveFeedback) {
        refs.btnLeaveFeedback.addEventListener("click", () => {
          switchView("feedback");
        });
      }

      // Feedback form handlers
      document.querySelectorAll("#feedbackStarRating .feedback-star").forEach((star) => {
        star.addEventListener("click", () => {
          const rating = Number(star.dataset.rating);
          refs.feedbackRating.value = rating;
          document.querySelectorAll("#feedbackStarRating .feedback-star").forEach((s) => {
            s.style.opacity = Number(s.dataset.rating) <= rating ? "1" : "0.3";
          });
        });
        star.addEventListener("mouseover", () => {
          const rating = Number(star.dataset.rating);
          document.querySelectorAll("#feedbackStarRating .feedback-star").forEach((s) => {
            s.style.opacity = Number(s.dataset.rating) <= rating ? "1" : "0.3";
          });
        });
      });
      const feedbackStarRating = document.getElementById("feedbackStarRating");
      if (feedbackStarRating) {
        feedbackStarRating.addEventListener("mouseleave", () => {
          const rating = Number(refs.feedbackRating.value || 5);
          document.querySelectorAll("#feedbackStarRating .feedback-star").forEach((s) => {
            s.style.opacity = Number(s.dataset.rating) <= rating ? "1" : "0.3";
          });
        });
      }

      if (refs.btnSubmitGuestFeedback) {
        refs.btnSubmitGuestFeedback.addEventListener("click", async () => {
          try {
            // Check if guest has a confirmed booking
            if (!state.hasConfirmedBooking) {
              setStatus(refs.feedbackStatus, "err", "You must complete a room booking to leave feedback.");
              return;
            }
            
            const comment = (refs.feedbackComment?.value || "").trim();
            if (!comment) {
              setStatus(refs.feedbackStatus, "err", "Please enter feedback.");
              return;
            }
            const rating = Number(refs.feedbackRating?.value || 5);
            const payload = { rating, comment };
            
            // Use correct API path
            const data = await api("/InnSync/api/public.php?action=feedback.submit", {
              method: "POST",
              body: JSON.stringify(payload),
            });
            
            setStatus(refs.feedbackStatus, "ok", "Feedback submitted! Thank you.");
            refs.feedbackComment.value = "";
            refs.feedbackRating.value = 5;
            document.querySelectorAll("#feedbackStarRating .feedback-star").forEach((s) => {
              s.style.opacity = Number(s.dataset.rating) <= 5 ? "1" : "0.3";
            });
            setTimeout(() => {
              clearStatus(refs.feedbackStatus);
              switchView("pos");
            }, 3000);
          } catch (e) {
            console.error("Feedback submission error:", e);
            setStatus(refs.feedbackStatus, "err", e.message || "An error occurred.");
          }
        });
      }
      
      // Show/hide feedback form only after a completed checkout
      function updateFeedbackUI() {
        const canLeaveFeedback = !!state.hasCheckedOutStay;
        if (refs.feedbackRequirementBlock) refs.feedbackRequirementBlock.style.display = canLeaveFeedback ? "none" : "block";
        if (refs.feedbackFormBlock) refs.feedbackFormBlock.style.display = canLeaveFeedback ? "flex" : "none";
        if (refs.btnSubmitGuestFeedback) refs.btnSubmitGuestFeedback.disabled = !canLeaveFeedback;
      }

      // Modal and request preset handlers
      if (refs.btnAddRequestPreset) refs.btnAddRequestPreset.addEventListener("click", appendRequestPreset);
      if (refs.btnRoomConfirmYes) refs.btnRoomConfirmYes.addEventListener("click", () => closeRoomConfirmation(true));
      if (refs.btnRoomConfirmNo) refs.btnRoomConfirmNo.addEventListener("click", () => closeRoomConfirmation(false));

      function showBookingSummaryModal(roomId) {
        const room = allCatalogRooms().find((r) => Number(r.room_id) === Number(roomId));
        if (!room) return;

        const checkIn = String(refs.bookCheckIn?.value || "").trim();
        const checkOut = String(refs.bookCheckOut?.value || "").trim();
        if (!checkIn || !checkOut) {
          setStatus(refs.bookingStatus, "err", "Please select your check-in and check-out dates before choosing a room.");
          return;
        }
        if (checkOut <= checkIn) {
          setStatus(refs.bookingStatus, "err", "Check-out must be later than check-in.");
          return;
        }

        const totals = bookingTotal(room);

        const paymentMethod = String(refs.bookPaymentMethod?.value || "pay_at_property");

        if (refs.modalRoomType) refs.modalRoomType.textContent = room.room_type || "-";
        if (refs.modalRoomNumber) refs.modalRoomNumber.textContent = `Room ${room.room_number}` || "-";
        if (refs.modalRoomCapacity) refs.modalRoomCapacity.textContent = `${room.capacity} pax` || "-";
        if (refs.modalCheckIn) refs.modalCheckIn.textContent = refs.bookCheckIn?.value || "-";
        if (refs.modalCheckOut) refs.modalCheckOut.textContent = refs.bookCheckOut?.value || "-";
        if (refs.modalGuestName) refs.modalGuestName.textContent = `${refs.bookFirstName?.value || ""} ${refs.bookLastName?.value || ""}`.trim() || "-";
        if (refs.modalGuestEmail) refs.modalGuestEmail.textContent = refs.bookEmail?.value || "-";
        if (refs.modalGuestPhone) refs.modalGuestPhone.textContent = refs.bookPhone?.value || "-";
        if (refs.modalPersons) refs.modalPersons.textContent = refs.bookTotalPersons?.value || "-";
        if (refs.modalRoomRate) refs.modalRoomRate.textContent = money(totals.roomRate);
        if (refs.modalTaxes) refs.modalTaxes.textContent = money(totals.tax);
        if (refs.modalTotal) refs.modalTotal.textContent = money(totals.total);
        if (refs.bookPaymentMethod) refs.bookPaymentMethod.value = paymentMethod;
        updateBookingPaymentUi();

        if (refs.bookingSummaryModal) refs.bookingSummaryModal.style.display = "flex";
      }

      function showBookingReceipt(receipt) {
        if (!refs.bookingReceiptModal || !refs.bookingReceiptContent) return;

        const room = receipt?.room || null;
        const paymentPlan = String(receipt?.paymentPlan || "100");
        const paidAmount = Number(receipt?.paidAmount || 0);
        const total = Number(receipt?.total || 0);
        const balance = Number(receipt?.balance || Math.max(0, total - paidAmount));
        const paymentMethod = String(receipt?.paymentMethod || "gcash");
        const isGcash = paymentMethod === "gcash";
        const now = new Date();
        const dateStr = now.toLocaleDateString("en-PH", { year: "numeric", month: "long", day: "numeric" });
        const timeStr = now.toLocaleTimeString("en-PH", { hour: "2-digit", minute: "2-digit" });

        refs.bookingReceiptContent.innerHTML = `
          <div style="font-family:inherit;">
            <!-- Receipt Header -->
            <div style="text-align:center;padding:16px 0 12px;border-bottom:2px dashed #dfe4ee;margin-bottom:14px;">
              <div style="font-size:1.8rem;margin-bottom:4px;">🏨</div>
              <div style="font-weight:800;font-size:1.05rem;color:#173f95;">Imelda's Garden Hotel</div>
              <div style="font-size:0.78rem;color:#64748b;margin-top:2px;">Booking Confirmation Receipt</div>
              <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px;">${dateStr} · ${timeStr}</div>
            </div>

            <!-- Reservation Info -->
            <div style="background:#f0f7ff;border:1px solid #bfd0f5;border-radius:10px;padding:12px 14px;margin-bottom:12px;">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:0.8rem;color:#64748b;font-weight:600;">RESERVATION #</span>
                <span style="font-size:1rem;font-weight:800;color:#173f95;">${escapeReceiptHtml(String(receipt?.reservationId || '-'))}</span>
              </div>
            </div>

            <!-- Details Grid -->
            <div style="display:grid;gap:8px;margin-bottom:14px;">
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:0.88rem;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <span style="color:#64748b;">Guest</span>
                <span style="font-weight:700;color:#1e293b;text-align:right;">${escapeReceiptHtml(receipt?.fullName || '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:0.88rem;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <span style="color:#64748b;">Email</span>
                <span style="font-weight:600;color:#1e293b;text-align:right;">${escapeReceiptHtml(receipt?.email || '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:0.88rem;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <span style="color:#64748b;">Room</span>
                <span style="font-weight:700;color:#1e293b;text-align:right;">${escapeReceiptHtml(room ? `${room.room_type} — Room ${room.room_number}` : '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:0.88rem;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <span style="color:#64748b;">Check-in</span>
                <span style="font-weight:600;color:#1e293b;">${escapeReceiptHtml(receipt?.checkIn || '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:0.88rem;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <span style="color:#64748b;">Check-out</span>
                <span style="font-weight:600;color:#1e293b;">${escapeReceiptHtml(receipt?.checkOut || '-')}</span>
              </div>
            </div>

            <!-- Payment Summary -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:12px;">
              <div style="font-size:0.8rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:8px;">Payment Summary</div>
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:5px;">
                <span style="color:#64748b;">Method</span>
                <span style="font-weight:700;">${isGcash ? '💙 GCash' : '🏠 Pay at Property'}</span>
              </div>
              ${isGcash ? `
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:5px;">
                <span style="color:#64748b;">Plan</span>
                <span style="font-weight:600;">${paymentPlan === '50' ? 'Half Payment (50%)' : 'Full Payment (100%)'}</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:5px;">
                <span style="color:#64748b;">Reference #</span>
                <span style="font-weight:700;color:#173f95;">${escapeReceiptHtml(receipt?.paymentReference || '-')}</span>
              </div>
              ` : ''}
              <div style="border-top:1px solid #e2e8f0;margin:8px 0;"></div>
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:4px;">
                <span style="color:#64748b;">Total Amount</span>
                <span style="font-weight:700;">${money(total)}</span>
              </div>
              ${isGcash ? `
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:4px;">
                <span style="color:#64748b;">Amount Paid</span>
                <span style="font-weight:700;color:#16a34a;">${money(paidAmount)}</span>
              </div>
              ${balance > 0 ? `
              <div style="display:flex;justify-content:space-between;font-size:0.88rem;">
                <span style="color:#64748b;">Remaining Balance</span>
                <span style="font-weight:700;color:#dc2626;">${money(balance)}</span>
              </div>` : ''}
              ` : `
              <div style="font-size:0.82rem;color:#64748b;margin-top:4px;">Payment will be collected at the property upon check-in.</div>
              `}
            </div>

            <!-- Status Badge -->
            <div style="text-align:center;padding:10px;background:#dcfce7;border:1px solid #86efac;border-radius:10px;">
              <span style="font-size:0.9rem;font-weight:800;color:#16a34a;">✅ Booking Confirmed — Pending Review</span>
            </div>
          </div>
        `;

        refs.bookingReceiptModal.style.display = "flex";
      }

      function hideBookingSummaryModal() {
        if (refs.bookingSummaryModal) refs.bookingSummaryModal.style.display = "none";
      }

      function hideBookingReceipt() {
        if (refs.bookingReceiptModal) refs.bookingReceiptModal.style.display = "none";
      }

      document.addEventListener("click", (ev) => {
        const qtyBtn = ev.target.closest("button[data-item-id][data-op]");
        if (qtyBtn) {
          adjustQty(qtyBtn.getAttribute("data-item-id"), qtyBtn.getAttribute("data-op") === "inc" ? 1 : -1);
          // Re-render modal if open
          const modal = document.getElementById("guestOrderModal");
          if (modal && modal.style.display === "flex") renderGuestOrderModal();
          return;
        }

        // Menu card click → add to cart and open order modal
        const menuCard = ev.target.closest("[data-item-id]");
        if (menuCard && !ev.target.closest("button[data-op]")) {
          const itemId = menuCard.getAttribute("data-item-id");
          if (itemId) {
            adjustQty(itemId, 1);
            return;
          }
        }

        const roomCard = ev.target.closest("[data-room-card-id]");
        if (roomCard) {
          const checkIn = String(refs.bookCheckIn?.value || "").trim();
          const checkOut = String(refs.bookCheckOut?.value || "").trim();
          if (!checkIn || !checkOut) {
            setStatus(refs.bookingStatus, "err", "Please choose your check-in and check-out dates first.");
            return;
          }
          if (checkOut <= checkIn) {
            setStatus(refs.bookingStatus, "err", "Check-out must be later than check-in.");
            return;
          }
          if (roomCard.getAttribute("data-room-disabled") === "1") {
            setStatus(refs.bookingStatus, "err", "This room is unavailable for the selected dates.");
            return;
          }
          clearStatus(refs.bookingStatus);
          const roomId = Number(roomCard.getAttribute("data-room-card-id"));
          state.selectedRoomId = roomId;
          showBookingSummaryModal(roomId);
          renderRoomGuide();
          renderBookingSummary();
          return;
        }

        const roomCategoryButton = ev.target.closest("button[data-room-category]");
        if (roomCategoryButton) {
          state.roomCategory = String(roomCategoryButton.getAttribute("data-room-category") || "all");
          state.currentCarouselIndex = 0;
          renderRoomGuide();
          return;
        }

        if (ev.target === refs.btnRoomPrev || ev.target === refs.btnRoomNext) {
          const roomsPerView = currentRoomsPerView();
          const allCards = Array.from(refs.roomGuide.querySelectorAll("[data-carousel-index]"));
          const maxStartIndex = Math.max(0, allCards.length - roomsPerView);
          if (ev.target === refs.btnRoomPrev) {
            state.currentCarouselIndex = Math.max(0, state.currentCarouselIndex - 1);
          } else {
            state.currentCarouselIndex = Math.min(maxStartIndex, state.currentCarouselIndex + 1);
          }
          renderRoomGuide();
          return;
        }

        if (ev.target === refs.btnCloseBookingModal || ev.target === refs.btnModalCancel) {
          hideBookingSummaryModal();
          return;
        }

        // billing/pay handlers removed
      });

      async function init() {
        switchView("pos");
        state.mainCategory = "Foods";
        state.category = "Meals";
        renderChips();
        renderItems();
        renderCart();
        fillBookingGuestInfoFromUser();
        updateFeedbackUI();
        // Check authentication and show portal or redirect to homepage
        // Do not await bootstrapPortal to avoid blocking initial render; it will reveal portal when ready
          bootstrapPortal().catch(() => { 
            // If bootstrap fails, try to show demo view instead of redirecting
            showGuestPortalDemo().catch(() => { 
              window.location.replace("index.php"); 
            });
          });
      }

      init();
    </script>
    <div id="guestToast" class="guest-toast" aria-live="polite"></div>
  </body>
</html>
