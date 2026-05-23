<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>InnSync</title>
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

      .room-guide {
        display: grid;
        gap: 16px;
        margin-bottom: 10px;
        padding-right: 8px;
        min-width: 0;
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

      .menu-card { border: 1px solid rgba(23, 63, 149, 0.14); border-radius: 16px; background: #fff; padding: 14px; display: grid; grid-template-rows: auto auto auto; gap: 8px; cursor: pointer; min-height: 228px; }

      .menu-thumb { height: 108px; border-radius: 12px; overflow: hidden; background: linear-gradient(140deg, #f6eadb, #ecf4ff); border: 1px solid rgba(23, 63, 149, 0.1); }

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
          <h1>InnSync </h1>
          <p>Welcome to Imelda's Garden Hotel and Restaurant</p>
        </div>
        <div class="user-block">
          <span id="whoami" class="hint"></span>
          <button class="btn btn-link" id="btnLogout" type="button">Logout</button>
        </div>
      </header>

      <main class="layout">
        <aside class="side-panel">
          <button class="tab-btn active" data-view="pos" type="button">Restaurant</button>
          <button class="tab-btn" data-view="booking" type="button">Room Booking</button>
          <button class="tab-btn" data-view="transactions" type="button">Transactions</button>
          <button class="tab-btn" data-view="feedback" type="button">Feedback</button>
          <button class="tab-btn" data-view="profile" type="button">Profile</button>
        </aside>

        <section class="content">
          <section id="guest-view-pos" class="view active">
            <div class="hero-grid">
              <div class="promo-card">
                <h2 id="posModeTitle" class="section-title" style="margin:0;">Restaurant Offers (Food & Beverages)</h2>
                <div class="search-bar">
                  <input id="menuSearch" type="search" placeholder="Search food and beverage offers..." />
                  <button id="btnRefreshPos">Refresh</button>
                </div>
                <div class="category-tabs" id="categoryTabs"></div>
                <div class="menu-grid" id="menuGrid"></div>

              </div>

              <div class="order-card">
                <div>
                  <h2 id="posCartTitle" class="section-title" style="margin:0;">My Restaurant Cart</h2>
                  <p id="posCartHint" class="hint" style="margin:4px 0 8px;">Send your food and beverage order to cashier.</p>
                </div>

                

                <div class="order-lines" id="orderLines">
                  <p style="color:#8e8e8e; margin:0;">No item in cart yet.</p>
                </div>

                <div class="checkout-box">
                  <div class="summary">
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
          </section>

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
              </div>

              <div class="booking-block">
                <h3 style="margin:0 0 8px">Room Selection</h3>
                <div id="roomCategoryTabs" class="room-category-tabs"></div>
                <div id="roomGuide" class="room-guide"></div>
                <p id="selectedRoomHint" class="hint" style="margin:4px 0 8px">Selected room: none</p>
                <div class="room-guide-note">
                  Short time rates: Single Room - PHP 500 for 3 hours, Deluxe Room - PHP 600 for 3 hours, additional hours - PHP 100/hour.
                </div>
              </div>

              <div id="bookingStatus" class="status"></div>
            </div>
          </section>

          <section id="guest-view-transactions" class="view">
            <div class="panel" style="margin-bottom:12px">
              <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                <div>
                  <h2 class="section-title" style="margin:0;">Recent Transactions</h2>
                  <p class="hint" style="margin:2px 0 0;">The latest room and restaurant activity for your account.</p>
                </div>
                <!-- Compact filter bar -->
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                  <input id="txnStartDate" type="date"
                    style="border:1px solid #dfe4ee;border-radius:8px;padding:5px 8px;font:inherit;font-size:0.8rem;min-height:32px;width:130px;color:#334155;">
                  <span class="hint" style="font-size:0.78rem;">→</span>
                  <input id="txnEndDate" type="date"
                    style="border:1px solid #dfe4ee;border-radius:8px;padding:5px 8px;font:inherit;font-size:0.8rem;min-height:32px;width:130px;color:#334155;">
                  <select id="txnStatus"
                    style="border:1px solid #dfe4ee;border-radius:8px;padding:5px 8px;font:inherit;font-size:0.8rem;min-height:32px;color:#334155;">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="processed">Processed</option>
                    <option value="confirmed">Confirmed</option>
                  </select>
                  <select id="txnLimit"
                    style="border:1px solid #dfe4ee;border-radius:8px;padding:5px 8px;font:inherit;font-size:0.8rem;min-height:32px;width:70px;color:#334155;">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                  </select>
                  <button id="txnPrevPage" class="btn btn-link" type="button"
                    style="min-height:32px;padding:4px 10px;font-size:0.8rem;">‹ Prev</button>
                  <span id="txnPageIndicator" class="hint" style="font-size:0.78rem;white-space:nowrap;">Page 1</span>
                  <button id="txnNextPage" class="btn btn-link" type="button"
                    style="min-height:32px;padding:4px 10px;font-size:0.8rem;">Next ›</button>
                </div>
              </div>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Time</th><th>Details</th><th>Total</th><th>Status</th></tr></thead>
                  <tbody id="recentTxnBody"></tbody>
                </table>
              </div>
            </div>

            <div class="panel" style="margin-bottom:12px">
              <h2 class="section-title">Past Transactions</h2>
              <p class="hint" style="margin-top:0">Older guest activity and completed requests.</p>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Time</th><th>Details</th><th>Total</th><th>Status</th></tr></thead>
                  <tbody id="pastTxnBody"></tbody>
                </table>
              </div>
            </div>

            <div class="panel" style="margin-bottom:12px">
              <h2 class="section-title">POS Transaction History</h2>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Time</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                  <tbody id="guestTxnBody"></tbody>
                </table>
              </div>
            </div>

            <div class="panel">
              <h2 class="section-title">Payment & Billing History</h2>
              <div class="table-wrap">
                <table>
                  <thead><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
                  <tbody id="historyBillingBody"></tbody>
                </table>
              </div>
            </div>
          </section>

          <section id="guest-view-feedback" class="view">
            <div class="panel">
              <h2 class="section-title">Share Your Feedback</h2>
              <p class="hint">Help us improve! Your feedback is anonymous and published immediately.</p>
              <div id="feedbackRequirementBlock" style="display:none;background:#fff3cd;border:1px solid #ffc107;border-radius:4px;padding:12px;margin:16px 0;color:#856404">
                <strong>Feedback Requirement:</strong> You must complete a room booking to leave feedback.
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

    <!-- ── Confirm Booking Modal ── -->
    <div id="bookingModal" class="confirm-modal" aria-hidden="true" style="z-index:130;">
      <div class="confirm-card" role="dialog" aria-modal="true" aria-labelledby="bookingModalTitle"
           style="width:min(600px,100%); max-height:90vh; overflow-y:auto; display:grid; gap:0; padding:0; border-radius:18px;">

        <!-- Header -->
        <div style="background:linear-gradient(120deg,#173f95,#2f7f74); color:#fff; padding:18px 20px; border-radius:18px 18px 0 0; display:flex; justify-content:space-between; align-items:center;">
          <div>
            <h3 id="bookingModalTitle" style="margin:0; font-size:1.15rem;">Confirm Booking</h3>
            <p id="bookingModalRoomLabel" style="margin:4px 0 0; opacity:0.85; font-size:0.85rem;"></p>
          </div>
          <button id="btnBookingModalClose" type="button"
                  style="background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.3); color:#fff; border-radius:8px; width:32px; height:32px; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center;">✕</button>
        </div>

        <div style="padding:18px 20px; display:grid; gap:14px;">

          <!-- Additional Requests -->
          <div>
            <h4 style="margin:0 0 8px; color:#173f95; font-size:0.95rem;">Additional Requests</h4>
            <textarea id="bookSpecialRequests" placeholder="e.g. non-smoking room, early check-in"
                      style="width:100%; min-height:80px; border:1px solid #dfe4ee; border-radius:10px; padding:10px; font:inherit; resize:vertical;"></textarea>
            <div style="display:grid; grid-template-columns:1fr auto; gap:8px; margin-top:8px;">
              <select id="bookRequestPreset" style="border:1px solid #dfe4ee; border-radius:8px; padding:8px; font:inherit;">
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

          <!-- Booking Summary -->
          <div style="background:#f7faff; border:1px solid #dbe5f2; border-radius:12px; padding:14px;">
            <h4 style="margin:0 0 12px; color:#173f95; font-size:0.95rem;">Booking Summary</h4>
            <div style="display:grid; gap:8px;">
              <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                <span style="color:#475569;">Nights</span>
                <strong id="bookNightsLabel" style="color:#1d2430;">—</strong>
              </div>
              <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                <span style="color:#475569;">Room Rate</span>
                <strong id="bookRoomRate" style="color:#1d2430;">PHP 0.00</strong>
              </div>
              <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                <span style="color:#475569;">Taxes &amp; Fees (10%)</span>
                <strong id="bookTaxes" style="color:#1d2430;">PHP 0.00</strong>
              </div>
              <div style="display:flex; justify-content:space-between; font-size:1rem; font-weight:800; color:#173f95; border-top:1px dashed #cfd8e3; padding-top:8px; margin-top:4px;">
                <span>Total Amount</span>
                <strong id="bookTotal">PHP 0.00</strong>
              </div>
            </div>
          </div>

          <!-- Payment Method -->
          <div>
            <label style="font-size:0.82rem; color:#64748b; display:block; margin-bottom:6px;">Mode of Payment</label>
            <select id="bookPaymentMethod" style="width:100%; border:1px solid #dfe4ee; border-radius:10px; padding:10px; font:inherit;">
              <option value="pay_at_property">Pay at Property</option>
              <option value="gcash">GCash</option>
            </select>
          </div>

          <!-- GCash block -->
          <div id="gcashPaymentBlock" style="display:none; background:#fff8f1; border:1px solid #f0ddbf; border-radius:12px; padding:14px;">
            <h4 style="margin:0 0 10px; color:#9b4a18; font-size:0.95rem;">GCash Payment</h4>
            <div style="display:grid; gap:10px;">
              <div>
                <label style="font-size:0.82rem; color:#64748b; display:block; margin-bottom:6px;">Payment Option</label>
                <select id="bookGcashSplit" style="width:100%; border:1px solid #f0ddbf; border-radius:8px; padding:8px; font:inherit;">
                  <option value="50">50% payment</option>
                  <option value="100">Full payment</option>
                </select>
              </div>
              <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                <div>
                  <div style="font-weight:800; color:#9b4a18; margin-bottom:4px;">Imelda's Garden</div>
                  <div style="font-size:0.82rem; color:#64748b;">Scan the QR code to pay via GCash.</div>
                </div>
                <div id="gcashQrBox" class="gcash-qr"></div>
              </div>
            </div>
          </div>

          <!-- Pay at Property Agreement -->
          <div id="payAtPropertyBlock" style="background:#fff8f1; border-left:4px solid #c97d3d; border-radius:0 10px 10px 0; padding:14px;">
            <h4 style="margin:0 0 8px; color:#9b4a18; font-size:0.95rem;">Pay at Property Agreement</h4>
            <p style="margin:0; color:#9a3412; font-size:0.85rem; line-height:1.7;">
              By choosing Pay at Property, you agree to notify the hotel if you need to cancel or change your reservation.
              Failure to arrive on the exact reserved dates or failure to notify the property may result in consequences,
              including denial of future bookings or banning from the hotel.
            </p>
            <label style="display:flex; gap:8px; align-items:flex-start; margin-top:10px; font-size:0.88rem; line-height:1.5; cursor:pointer;">
              <input id="bookAgreementAccepted" type="checkbox" style="margin-top:3px; width:auto; min-height:auto; cursor:pointer;">
              <span>I understand and agree to the Pay at Property terms.</span>
            </label>
          </div>

          <!-- Status -->
          <div id="bookingStatus" class="status"></div>

          <!-- Actions -->
          <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:4px;">
            <button id="btnCancelBooking" class="btn btn-link" type="button">Cancel</button>
            <button id="btnConfirmBooking" class="btn btn-success" type="button"
                    style="min-width:140px; min-height:44px; font-size:0.95rem;">Confirm Booking</button>
          </div>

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
        view: "pos",
        category: "Meals",
        roomCategory: "all",
        search: "",
        cart: {},
        profile: null,
        roomCatalogRows: [],
        availableRooms: [],
        selectedRoomId: null,
        pendingRoomId: null,
        billingRows: [],
        guestTransactions: [],
        txnPage: 1,
        paymentMethods: [
          { id: 1, label: "Visa *** 1234", expiry: "12/25", method: "card" },
          { id: 2, label: "Mastercard *** 5678", expiry: "06/26", method: "card" },
        ],
        hasConfirmedBooking: false,
      };

      function guestRoomImageFor(room) {
        if (room.image_url) return room.image_url;
        const type = String(room.room_type || room.category_name || "").toLowerCase();
        if (type.includes("suite")) return "../img/executive%20suite.jpg";
        if (type.includes("family")) return "../img/family.jpg";
        if (type.includes("deluxe")) return "../img/de%20luxe.jpg";
        if (type.includes("dorm")) return "../img/dormitory.jpg";
        return "../img/single.jpg";
      }

      function menuImageFor(item) {
        if (item.image_url) return item.image_url;
        const id = String(item.id || "").toLowerCase();
        if (id.includes("pizza")) return "../img/family.jpg";
        if (id.includes("burger")) return "../img/de%20luxe.jpg";
        if (id.includes("fries") || id.includes("nachos")) return "../img/single.jpg";
        if (id.includes("coffee") || id.includes("frappe") || id.includes("milk") || id.includes("matcha")) return "../img/de%20luxe.jpg";
        if (item.category && item.category.toLowerCase().includes("beverage")) return "../img/de%20luxe.jpg";
        return "../img/single.jpg";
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
        orderLines: document.getElementById("orderLines"),
        itemsCount: document.getElementById("itemsCount"),
        subtotal: document.getElementById("subtotal"),
        orderTotal: document.getElementById("orderTotal"),
        reservationId: document.getElementById("reservationId"),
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
        bookAgreementAccepted: document.getElementById("bookAgreementAccepted"),
        gcashQrBox: document.getElementById("gcashQrBox"),
        btnCancelBooking: document.getElementById("btnCancelBooking"),
        btnConfirmBooking: document.getElementById("btnConfirmBooking"),
        bookingStatus: document.getElementById("bookingStatus"),
        roomConfirmModal: document.getElementById("roomConfirmModal"),
        bookingModal: document.getElementById("bookingModal"),
        btnBookingModalClose: document.getElementById("btnBookingModalClose"),
        roomConfirmText: document.getElementById("roomConfirmText"),
        btnRoomConfirmNo: document.getElementById("btnRoomConfirmNo"),
        btnRoomConfirmYes: document.getElementById("btnRoomConfirmYes"),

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
        // After confirming room selection, open the booking modal
        if (confirmSelection) {
          openBookingModal();
        }
      }

      function openBookingModal() {
        renderBookingSummary();
        updateBookingPaymentUi();
        clearStatus(refs.bookingStatus);
        if (refs.bookingModal) {
          refs.bookingModal.classList.add("open");
          refs.bookingModal.setAttribute("aria-hidden", "false");
          document.body.style.overflow = "hidden";
          // scroll modal back to top each time it opens
          refs.bookingModal.querySelector(".confirm-card").scrollTop = 0;
        }
      }

      function closeBookingModal() {
        if (refs.bookingModal) {
          refs.bookingModal.classList.remove("open");
          refs.bookingModal.setAttribute("aria-hidden", "true");
        }
        document.body.style.overflow = "";
      }

      function gcashQrMarkup() {
        const data = encodeURIComponent("Imelda's Garden GCash");
        const src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=${data}`;
        return `<img src="${src}" alt="GCash QR code for Imelda's Garden">`;
      }

      function updateBookingPaymentUi() {
        const mode = String(refs.bookPaymentMethod?.value || "gcash");
        const isGcash = mode === "gcash";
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
        // Show restaurant only when guest has a confirmed booking
        if (state.hasConfirmedBooking) {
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

      function menuGroupForItem(item) {
        const id = String(item?.id || "").toLowerCase();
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
        return item?.category === "Beverage" ? "Drinks" : "Meals";
      }

      function categories() {
        const preferred = ["Meals", "Pizza", "Burgers", "Fries", "Pasta", "Drinks", "Coffee", "Frappe", "Milk Series", "Matcha"];
        const present = new Set(CATALOG.map((item) => menuGroupForItem(item)));
        const ordered = preferred.filter((name) => present.has(name));
        return ["All", ...ordered];
      }

      function filteredItems() {
        const q = state.search.trim().toLowerCase();
        return CATALOG.filter((item) => {
          const group = menuGroupForItem(item);
          if (state.category !== "All" && group !== state.category) return false;
          if (!q) return true;
          return item.name.toLowerCase().includes(q) || group.toLowerCase().includes(q);
        });
      }

      function cartLines() {
        return Object.entries(state.cart)
          .map(([id, quantity]) => {
            const item = CATALOG.find((x) => x.id === id);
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
      }

      function renderChips() {
        refs.categoryTabs.innerHTML = "";
        categories().forEach((cat) => {
          const chip = document.createElement("button");
          chip.type = "button";
          chip.className = "cat-pill" + (state.category === cat ? " active" : "");
          chip.textContent = cat;
          chip.addEventListener("click", () => {
            state.category = cat;
            renderChips();
            renderItems();
          });
          refs.categoryTabs.appendChild(chip);
        });
      }

      function renderItems() {
        const items = filteredItems();
        refs.menuGrid.innerHTML = items
          .map((item) => {
            const qty = state.cart[item.id] || 0;
            const group = menuGroupForItem(item);
            const thumb = menuImageFor(item);
            return `
              <article class="item" data-item-id="${item.id}">
                <div class="item-thumb"><img src="${thumb}" alt="${item.name}"></div>
                <strong>${item.name}</strong>
                <div class="menu-meta">
                  <span>${money(item.unitPrice)}</span>
                </div>
                <div class="item-row">
                  <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
                    <div class="hint" style="font-size:0.86rem;color:#6b7280">${group}</div>
                    <div class="qty">
                      <button type="button" data-item-id="${item.id}" data-op="dec">-</button>
                      <span>${qty}</span>
                      <button type="button" data-item-id="${item.id}" data-op="inc">+</button>
                    </div>
                  </div>
                </div>
              </article>
            `;
          })
          .join("") || '<p class="hint">No offers matched your search.</p>';
      }

      function renderCart() {
        const lines = cartLines();
        let count = 0;
        let total = 0;

        refs.orderLines.innerHTML = lines
          .map((line) => {
            count += line.quantity;
            total += line.lineTotal;
            return `
              <div class="cart-item">
                <div class="item-row"><strong>${line.name}</strong><strong>${money(line.lineTotal)}</strong></div>
                <div class="item-row">
                  <small class="hint">${line.category} · ${money(line.unitPrice)} each</small>
                  <div class="qty">
                    <button type="button" data-item-id="${line.id}" data-op="dec">-</button>
                    <span>${line.quantity}</span>
                    <button type="button" data-item-id="${line.id}" data-op="inc">+</button>
                  </div>
                </div>
              </div>
            `;
          })
          .join("") || '<p class="hint">No item in cart yet.</p>';

        refs.itemsCount.textContent = String(count);
        refs.subtotal.textContent = money(total);
        refs.orderTotal.textContent = money(total);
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
        const a = new Date(checkIn + "T00:00:00");
        const b = new Date(checkOut + "T00:00:00");
        const diff = Math.round((b - a) / 86400000);
        return Math.max(0, diff);
      }

      function renderRoomGuide() {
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

        refs.roomGuide.innerHTML = visibleRooms.map((room) => {
          const active = Number(state.selectedRoomId) === Number(room.room_id);
          const unavailable = hasAvailability && !availableSet.has(Number(room.room_id));
          const pending = Number(state.pendingRoomId) === Number(room.room_id);
          const isConfirming = state.pendingRoomId !== null;
          const hasSelection = state.selectedRoomId !== null;
          const muted = (isConfirming && !pending) || (hasSelection && Number(state.selectedRoomId) !== Number(room.room_id) && !isConfirming && !active);
          return `
            <article class="room-guide-card ${active ? "active" : ""} ${pending ? "pending" : ""} ${muted ? "muted" : ""} ${unavailable ? "unavailable" : ""}" data-room-card-id="${room.room_id}" data-room-disabled="${unavailable ? "1" : "0"}">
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
        const nights = bookingNights();
        // Use at least 1 night so the price is always visible even before dates are chosen
        const effectiveNights = Math.max(1, nights);
        const pricePerNight = room ? parseFloat(room.price || room.room_price || 0) : 0;
        const roomRate = pricePerNight * effectiveNights;
        const tax = roomRate * 0.1;

        if (refs.bookRoomRate) refs.bookRoomRate.textContent = money(roomRate);
        if (refs.bookTaxes)    refs.bookTaxes.textContent    = money(tax);
        if (refs.bookTotal)    refs.bookTotal.textContent    = money(roomRate + tax);

        // Update nights label if it exists
        const nightsLabel = document.getElementById("bookNightsLabel");
        if (nightsLabel) nightsLabel.textContent = nights > 0 ? `${nights} night${nights !== 1 ? "s" : ""}` : "1 night (min)";

        // Update modal header label
        const modalLabel = document.getElementById("bookingModalRoomLabel");
        if (modalLabel && room) {
          const nightsText = nights > 0 ? ` · ${nights} night${nights !== 1 ? "s" : ""}` : "";
          modalLabel.textContent = `Room ${room.room_number} · ${room.room_type || ""}${nightsText} · ${money(pricePerNight)}/night`;
        }

        if (refs.selectedRoomHint) {
          refs.selectedRoomHint.textContent = room
            ? `Selected: Room ${room.room_number} (${room.room_type}) — ${money(pricePerNight)}/night`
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
        state.guestTransactions = data.data.rows || [];
        renderGuestTransactions();
        // update page indicator
        if (refs.txnPageIndicator) refs.txnPageIndicator.textContent = `Page ${state.txnPage || 1}`;
      }

      // Billing history loading removed (billing tab deleted)

      async function loadRoomCatalog() {
        const data = await api("/InnSync/api/public.php?action=rooms&status=available", { method: "GET" });
        state.roomCatalogRows = data.data.rows || [];
        renderRoomGuide();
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
        const agreementAccepted = !!refs.bookAgreementAccepted?.checked;

        if (!fullName || !email) {
          setStatus(refs.bookingStatus, "err", "Guest name and email are required.");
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
          roomPrice: Number(room.price || 0),
          roomCapacity: Number(room.capacity || 1),
          adultCount: Number(refs.bookTotalPersons?.value ? refs.bookTotalPersons.value : 1),
          childCount: 0,
          specialRequests: refs.bookSpecialRequests.value.trim(),
          paymentMethod,
          paymentPlan: paymentMethod === "gcash" ? gcashSplit : "pay_at_property",
          paymentAgreementAccepted: agreementAccepted,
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
        // Mark local confirmed booking flag so guest can access restaurant
        state.hasConfirmedBooking = true;
        updateFeedbackUI();
        updateRestaurantTabVisibility();
        state.availableRooms = [];
        state.selectedRoomId = null;
        closeBookingModal();
        renderRoomGuide();
        renderBookingSummary();
      }

      async function submitCheckout() {
        clearStatus(refs.posCartHint);
        const lines = cartLines();
        if (!lines.length) {
          setStatus(refs.posCartHint, "err", "Add at least one food or beverage item.");
          return;
        }

        const items = lines.map((l) => ({
          name: l.name,
          category: l.category,
          quantity: l.quantity,
          unitPrice: l.unitPrice,
        }));

        const total = lines.reduce((sum, l) => sum + l.lineTotal, 0);
        const reservationRaw = refs.reservationId.value.trim();

        const payload = {
          guestName: state.profile?.name || state.user?.name || "Guest Customer",
          guestEmail: state.profile?.email || state.user?.email || "",
          reservationLabel: reservationRaw ? `Reservation #${reservationRaw}` : "Walk-in",
          items,
          total,
          notes: refs.posNotes.value.trim(),
        };
        if (reservationRaw) {
          payload.reservationId = Number(reservationRaw);
        }

        const data = await api("/InnSync/api/hms.php?action=guest.checkout", {
          method: "POST",
          body: JSON.stringify(payload),
        });

        setStatus(refs.posCartHint, "ok", "Order submitted. Reference #" + data.data.requestId);
        state.cart = {};
        refs.posNotes.value = "";
        renderItems();
        renderCart();
        await loadGuestTransactions();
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
        try {
          await api("/InnSync/api/auth.php?action=logout", { method: "POST", body: "{}" });
        } catch (_e) {
        }
        window.location.href = "index.php";
      }

      async function bootstrapPortal() {
        try {
          // Minimal session check first
          const me = await api("/InnSync/api/auth.php?action=me", { method: "GET" });
          const u = me.data?.user;
          if (!u || String(u.role || "").toLowerCase() !== "guest") {
            window.location.replace("index.php");
            return;
          }

          // Set user and show portal immediately to avoid blocking UI
          state.user = u;
          refs.whoami.textContent = `${u.name} (${u.email})`;
          refs.portal.style.display = "block";
          fillBookingGuestInfoFromUser();

          // Render UI from local/static data so guest sees the interface right away
          renderChips();
          renderItems();
          renderCart();
          renderRoomGuide();
          renderBookingSummary();

          // gate restaurant view until booking exists/confirmed
          updateRestaurantTabVisibility();

          // Load non-critical or larger datasets in background (do not await)
          loadProfile().catch(() => {});
          loadGuestTransactions().catch(() => {});
          loadRoomCatalog().catch(() => {});
        } catch (err) {
          // On error (invalid session) redirect to public index
          window.location.replace("index.php");
        }
      }

      refs.btnLogout.addEventListener("click", logout);
      refs.navTabs.forEach((btn) => btn.addEventListener("click", () => switchView(btn.dataset.view)));

      refs.menuSearch.addEventListener("input", (e) => {
        state.search = e.target.value;
        renderItems();
      });

      refs.btnRefreshPos.addEventListener("click", () => {
        state.search = "";
        refs.menuSearch.value = "";
        renderItems();
      });

      refs.btnClearOrder.addEventListener("click", () => {
        state.cart = {};
        renderItems();
        renderCart();
      });
      refs.btnCheckout.addEventListener("click", () => submitCheckout().catch((e) => setStatus(refs.posCartHint, "err", e.message)));

      refs.btnConfirmBooking.addEventListener("click", () => submitBooking().catch((e) => setStatus(refs.bookingStatus, "err", e.message)));

      if (refs.btnCancelBooking) refs.btnCancelBooking.addEventListener("click", () => closeBookingModal());
      if (refs.btnBookingModalClose) refs.btnBookingModalClose.addEventListener("click", () => closeBookingModal());
      refs.btnCancelBooking.addEventListener("click", () => {
        state.availableRooms = [];
        state.selectedRoomId = null;
        refs.bookSpecialRequests.value = "";
        refs.bookPaymentMethod.value = "gcash";
        if (refs.bookGcashSplit) refs.bookGcashSplit.value = "50";
        if (refs.bookAgreementAccepted) refs.bookAgreementAccepted.checked = false;
        renderRoomGuide();
        renderBookingSummary();
        clearStatus(refs.bookingStatus);
      });

      refs.bookCheckIn.addEventListener("change", () => {
        renderBookingSummary();
        checkAvailability().catch((e) => setStatus(refs.bookingStatus, "err", e.message));
      });
      refs.bookCheckOut.addEventListener("change", () => {
        renderBookingSummary();
        checkAvailability().catch((e) => setStatus(refs.bookingStatus, "err", e.message));
      });

      refs.bookPaymentMethod.addEventListener("change", () => {
        updateBookingPaymentUi();
      });

      refs.bookGcashSplit.addEventListener("change", () => {
        updateBookingPaymentUi();
      });

      // add payment method UI removed

      refs.btnProfileSave.addEventListener("click", () => saveProfile().catch((e) => setStatus(refs.profileStatus, "err", e.message)));
      refs.btnProfileReset.addEventListener("click", fillProfileForm);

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
      
      // Show/hide feedback form based on booking status
      function updateFeedbackUI() {
        const hasBooking = state.hasConfirmedBooking;
        if (refs.feedbackRequirementBlock) refs.feedbackRequirementBlock.style.display = hasBooking ? "none" : "block";
        if (refs.feedbackFormBlock) refs.feedbackFormBlock.style.display = hasBooking ? "flex" : "none";
        if (refs.btnSubmitGuestFeedback) refs.btnSubmitGuestFeedback.disabled = !hasBooking;
      }

      // Modal and request preset handlers
      if (refs.btnAddRequestPreset) refs.btnAddRequestPreset.addEventListener("click", appendRequestPreset);
      if (refs.btnRoomConfirmYes) refs.btnRoomConfirmYes.addEventListener("click", () => closeRoomConfirmation(true));
      if (refs.btnRoomConfirmNo) refs.btnRoomConfirmNo.addEventListener("click", () => closeRoomConfirmation(false));

      document.addEventListener("click", (ev) => {
        const qtyBtn = ev.target.closest("button[data-item-id][data-op]");
        if (qtyBtn) {
          adjustQty(qtyBtn.getAttribute("data-item-id"), qtyBtn.getAttribute("data-op") === "inc" ? 1 : -1);
          return;
        }

        const roomCard = ev.target.closest("[data-room-card-id]");
        if (roomCard) {
          if (roomCard.getAttribute("data-room-disabled") === "1") {
            setStatus(refs.bookingStatus, "err", "This room is unavailable for the selected dates.");
            return;
          }
          clearStatus(refs.bookingStatus);
          showRoomConfirmation(Number(roomCard.getAttribute("data-room-card-id")));
          renderRoomGuide();
          return;
        }

        const roomCategoryButton = ev.target.closest("button[data-room-category]");
        if (roomCategoryButton) {
          state.roomCategory = String(roomCategoryButton.getAttribute("data-room-category") || "all");
          renderRoomGuide();
          return;
        }

        // billing/pay handlers removed
      });

      async function init() {
        switchView("pos");
        renderChips();
        renderItems();
        renderCart();
        renderRoomGuide();
        renderBookingSummary();
        fillBookingGuestInfoFromUser();
        updateFeedbackUI();
        // Check authentication and show portal or redirect to homepage
        // Do not await bootstrapPortal to avoid blocking initial render; it will reveal portal when ready
        bootstrapPortal().catch(() => { window.location.replace("index.php"); });
      }

      init();
    </script>
    <div id="guestToast" class="guest-toast" aria-live="polite"></div>
  </body>
</html>
