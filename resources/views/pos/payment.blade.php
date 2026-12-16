@extends('layouts.app')
@section('title', 'Payment')
@section('content')
  <style>
    /* ─── Flexible layout — expands downward as needed ─── */
    .pay-wrap {
      display: flex;
      gap: 18px;
      min-height: calc(85vh - 100px);
      margin-top: 0;
      padding-bottom: 40px;
    }

    /* LEFT */
    .pay-left {
      flex: 1;
      display: flex;
      flex-direction: column;
      background: #fff;
      border-radius: 18px;
      border: 1.5px solid #f0e8a0;
      box-shadow: 0 4px 20px rgba(0, 0, 0, .04);
      min-height: 680px;
    }

    .pay-left-hd {
      padding: 11px 16px;
      border-bottom: 1px solid #f4f4f5;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-shrink: 0;
    }

    .pay-left-title {
      font-size: .85rem;
      font-weight: 800;
      color: #18181b;
      display: flex;
      align-items: center;
      gap: 7px;
    }

    .cust-pill {
      background: #fffdf0;
      color: #a07800;
      padding: 3px 10px;
      border-radius: 99px;
      font-size: .68rem;
      font-weight: 700;
      border: 1px solid #F7DF79;
    }

    .items-list {
      flex: 1;
      overflow-y: auto;
      padding: 15px 20px;
      min-height: 0;
    }

    .pay-item {
      display: flex;
      align-items: center;
      gap: 15px;
      padding: 15px 20px;
      border-radius: 18px;
      border: 1.5px solid #f1f5f9;
      background: #fff;
      margin-bottom: 12px;
      transition: .2s;
      box-shadow: 0 2px 5px rgba(0, 0, 0, .02);
    }

    .pay-item:hover {
      border-color: #F7DF79;
      background: #fffdf0;
      transform: scale(1.01);
    }

    .pay-iicon {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .pay-iicon.svc {
      background: #fffdf0;
      color: #c9a800;
    }

    .pay-iicon.pkg {
      background: #eef2ff;
      color: #6366f1;
    }

    .pay-iicon.prd {
      background: #fefce8;
      color: #ca8a04;
    }

    .pay-iinfo {
      flex: 1;
      min-width: 0;
    }

    .pay-iname {
      font-size: .95rem;
      font-weight: 800;
      color: #18181b;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .pay-imeta {
      font-size: .78rem;
      color: #94a3b8;
      margin-top: 3px;
    }

    .qty-ctrl {
      display: flex;
      align-items: center;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      overflow: hidden;
      flex-shrink: 0;
      background: #f8fafc;
    }

    .qty-btn {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: none;
      border: none;
      cursor: pointer;
      font-size: 1.2rem;
      color: #64748b;
      transition: .2s;
      font-weight: 700;
    }

    .qty-btn:hover {
      background: #F7DF79;
      color: #18181b;
    }

    .qty-num {
      width: 36px;
      text-align: center;
      font-size: .95rem;
      font-weight: 800;
      color: #18181b;
    }

    .pay-iprice {
      font-size: 1.1rem;
      font-weight: 900;
      color: #c9a800;
      min-width: 100px;
      text-align: right;
      flex-shrink: 0;
    }

    .pay-item.pkg-item .pay-iprice {
      color: #6366f1;
    }

    .totals-strip {
      border-top: 1px solid #f4f4f5;
      padding: 10px 16px;
      background: #fff;
      flex-shrink: 0;
    }

    .t-row {
      display: flex;
      justify-content: space-between;
      font-size: .75rem;
      color: #71717a;
      margin-bottom: 4px;
    }

    .t-row .v {
      font-weight: 600;
      color: #3f3f46;
    }

    .t-total {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #fffdf0;
      border: 1.5px solid #F7DF79;
      border-radius: 10px;
      padding: 9px 13px;
      margin-top: 6px;
    }

    .t-total-lbl {
      font-size: .82rem;
      font-weight: 700;
      color: #18181b;
    }

    .t-total-val {
      font-size: 1.3rem;
      font-weight: 800;
      color: #c9a800;
    }

    /* RIGHT */
    .pay-right {
      width: 420px;
      min-width: 420px;
      background: #fff;
      border-radius: 18px;
      border: 1.5px solid #f0e8a0;
      box-shadow: 0 4px 20px rgba(0, 0, 0, .04);
      display: flex;
      flex-direction: column;
      min-height: 680px;
    }

    .pay-right-hd {
      padding: 11px 16px;
      border-bottom: 1px solid #f4f4f5;
      flex-shrink: 0;
    }

    .pay-right-title {
      font-size: .85rem;
      font-weight: 800;
      color: #18181b;
      display: flex;
      align-items: center;
      gap: 7px;
    }

    .pay-right-body {
      flex: 1;
      overflow-y: auto;
      padding: 12px;
      min-height: 0;
    }

    .f-lbl {
      font-size: .7rem;
      font-weight: 800;
      color: #94a3b8;
      text-transform: uppercase;
      letter-spacing: .12em;
      margin-bottom: 8px;
      display: block;
    }

    .f-grp {
      margin-bottom: 18px;
    }

    .f-prewrap {
      position: relative;
    }

    .f-pre {
      position: absolute;
      left: 10px;
      top: 50%;
      transform: translateY(-50%);
      font-weight: 700;
      color: #a1a1aa;
      font-size: .82rem;
      pointer-events: none;
      white-space: nowrap;
    }

    .f-input {
      width: 100%;
      padding: 12px 16px;
      border-radius: 12px;
      border: 1.5px solid #e2e8f0;
      font-size: .95rem;
      font-weight: 600;
      font-family: inherit;
      color: #18181b;
      background: #fafafa;
      outline: none;
      transition: .2s;
    }

    .f-input:focus {
      border-color: #F7DF79;
      background: #fff;
      box-shadow: 0 0 0 4px rgba(247, 223, 121, .15);
    }

    .f-input.pl {
      padding-left: 54px;
    }

    /* Method grid — single row, 3 buttons */
    .method-grid {
      display: flex;
      gap: 8px;
      margin-bottom: 15px;
    }

    .method-btn {
      flex: 1;
      padding: 12px 6px;
      border-radius: 14px;
      border: 1.5px solid #e2e8f0;
      background: #fff;
      font-size: .75rem;
      font-weight: 800;
      cursor: pointer;
      font-family: inherit;
      color: #64748b;
      transition: .25s;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, .02);
    }

    .method-btn svg {
      width: 18px;
      height: 18px;
      opacity: .6;
    }

    .method-btn:hover {
      border-color: #F7DF79;
      background: #fffdf0;
      color: #c9a800;
      transform: translateY(-2px);
    }

    .method-btn:hover svg {
      opacity: 1;
    }

    .method-btn.active {
      background: #FBEFBC;
      border-color: #c9a800;
      color: #7a5c00;
      box-shadow: 0 4px 12px rgba(201, 168, 0, .15);
    }

    .method-btn.active svg {
      opacity: 1;
    }

    .method-btn.split-btn.active {
      background: #eef2ff;
      border-color: #6366f1;
      color: #4338ca;
      box-shadow: 0 4px 12px rgba(99, 102, 241, .15);
    }

    /* Split panel */
    .split-panel {
      background: #f5f3ff;
      border: 1.5px solid #e0e7ff;
      border-radius: 10px;
      padding: 10px;
      margin-bottom: 10px;
      display: none;
    }

    .split-panel.show {
      display: block;
    }

    .split-row {
      display: flex;
      align-items: center;
      gap: 7px;
      margin-bottom: 7px;
    }

    .split-lbl {
      width: 38px;
      font-size: .72rem;
      font-weight: 700;
      color: #374151;
      flex-shrink: 0;
    }

    .split-inp {
      flex: 1;
      padding: 7px 10px;
      border: 1.5px solid #e0e7ff;
      border-radius: 7px;
      font-size: .82rem;
      font-family: inherit;
      color: #18181b;
      background: #fff;
      outline: none;
      transition: .2s;
    }

    .split-inp:focus {
      border-color: #6366f1;
      box-shadow: 0 0 0 3px rgba(99, 102, 241, .1);
    }

    .split-rem {
      font-size: .7rem;
      font-weight: 700;
      text-align: right;
      margin-top: 3px;
    }

    .split-rem.ok {
      color: #c9a800;
    }

    .split-rem.warn {
      color: #ef4444;
    }

    /* Change box */
    .chg-box {
      margin-top: 7px;
      padding: 9px 12px;
      background: #fffdf0;
      border: 1.5px dashed #F7DF79;
      border-radius: 9px;
      display: none;
      align-items: center;
      justify-content: space-between;
    }

    .chg-box.show {
      display: flex;
    }

    .chg-lbl {
      font-size: .65rem;
      font-weight: 700;
      color: #c9a800;
      text-transform: uppercase;
      letter-spacing: .06em;
    }

    .chg-val {
      font-size: 1rem;
      font-weight: 800;
      color: #a07800;
    }

    /* Footer */
    .pay-foot {
      padding: 10px 12px;
      border-top: 1px solid #f4f4f5;
      flex-shrink: 0;
      display: flex;
      gap: 8px;
    }

    .btn-back {
      background: #f4f4f5;
      color: #52525b;
      padding: 9px 14px;
      border-radius: 9px;
      text-decoration: none;
      font-weight: 700;
      border: none;
      cursor: pointer;
      transition: .2s;
      font-family: inherit;
      font-size: .8rem;
      display: flex;
      align-items: center;
      gap: 5px;
      white-space: nowrap;
    }

    .btn-back:hover {
      background: #e4e4e7;
      color: #18181b;
    }

    .btn-confirm {
      flex: 1;
      background: linear-gradient(135deg, #F7DF79, #c9a800);
      color: #18181b;
      padding: 12px;
      border-radius: 12px;
      font-weight: 900;
      font-size: .95rem;
      border: none;
      cursor: pointer;
      transition: .25s;
      font-family: inherit;
      box-shadow: 0 6px 20px rgba(201, 168, 0, .3);
      text-transform: uppercase;
      letter-spacing: .02em;
    }

    .btn-confirm:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 30px rgba(201, 168, 0, .45);
    }

    .btn-confirm:active {
      transform: translateY(0);
    }

    .btn-confirm:disabled {
      opacity: .5;
      cursor: not-allowed;
      transform: none;
      box-shadow: none;
    }

    /* Modal */
    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .45);
      backdrop-filter: blur(4px);
      z-index: 300;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .modal-box {
      background: #fff;
      border-radius: 18px;
      padding: 28px 24px;
      max-width: 380px;
      width: 100%;
      text-align: center;
      box-shadow: 0 20px 60px rgba(0, 0, 0, .15);
    }

    .modal-icon {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      background: #FBEFBC;
      color: #c9a800;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 14px;
    }

    .modal-title {
      font-size: 1.2rem;
      font-weight: 800;
      color: #18181b;
      margin-bottom: 4px;
    }

    .modal-sub {
      font-size: .82rem;
      color: #71717a;
      margin-bottom: 18px;
    }

    .modal-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      padding: 11px 16px;
      border-radius: 10px;
      font-size: .85rem;
      font-weight: 700;
      cursor: pointer;
      border: none;
      font-family: inherit;
      transition: .2s;
      width: 100%;
      margin-bottom: 7px;
    }

    .modal-btn-print {
      background: #fffdf0;
      color: #c9a800;
      border: 1.5px solid #F7DF79 !important;
    }

    .modal-btn-print:hover {
      background: #FBEFBC;
    }

    .modal-done {
      background: none;
      border: none;
      font-size: .68rem;
      font-weight: 700;
      color: #a1a1aa;
      text-transform: uppercase;
      letter-spacing: .08em;
      cursor: pointer;
      font-family: inherit;
    }

    .modal-done:hover {
      color: #71717a;
    }
  </style>

  <div class="pay-wrap">

    {{-- LEFT: Items --}}
    <div class="pay-left">
      <div class="pay-left-hd">
        <div class="pay-left-title">
          <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2" />
            <rect x="9" y="3" width="6" height="4" rx="1" />
          </svg>
          Order Summary
        </div>
        <span class="cust-pill" id="cust-pill">Walk-in Customer</span>
      </div>

      <div class="items-list" id="items-list">
        <p style="text-align:center;color:#94a3b8;padding:30px 0;font-size:.85rem;">Loading order...</p>
      </div>

      <div class="totals-strip">
        <div class="t-row"><span>Original Total (Services)</span><span class="v" id="t-sub">PKR 0.00</span></div>
        {{-- Tax row hidden - No GST --}}
        <div class="t-row" id="t-disc-row" style="display:none;"><span style="color:#22c55e; font-weight:700;">🏷 Package Savings / Discount</span><span class="v"
            style="color:#22c55e;" id="t-disc">-PKR 0.00</span></div>
        <div class="t-row" id="t-prev-bal-row" style="display:none;">
          <span style="color:#ef4444; font-weight:700;">⚠ Previous Balance</span>
          <span class="v" style="color:#ef4444; font-weight:700;" id="t-prev-bal">+PKR 0.00</span>
        </div>
        <!-- its things is in payment , tickets and in pos lastly in, index, PosController, Invoice, HIstory, 2026_10_29 also history -->
        <!-- @if($supportsPearlCityFee)
        <div class="t-row" id="pearl-city-fee-row" style="color:#92400e;font-weight:700;">
          <span>Pearl City cash service fee</span><span class="v" id="pearl-city-fee-value">PKR {{ number_format($pearlCityFeeAmount, 2) }}</span>
        </div>
        @endif -->
        <div class="t-total">
          <span class="t-total-lbl">Total Payable</span>
          <span class="t-total-val" id="t-total">PKR 0.00</span>
        </div>
      </div>
    </div>

    {{-- RIGHT: Payment --}}
    <div class="pay-right">
      <div class="pay-right-hd">
        <div class="pay-right-title">Payment Details</div>
      </div>

      <div class="pay-right-body">
        <div id="pos-error-alert"
          style="display:none; background: #fee2e2; border: 1px solid #ef4444; color: #b91c1c; padding: 12px; border-radius: 12px; margin-bottom: 15px; font-weight: 600; font-size: 0.85rem; align-items: center; gap: 10px;">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
          <span id="pos-error-text"></span>
        </div>

        <div class="f-grp" id="staff-section">
          <span class="f-lbl">Performed By (Staff) <span style="color:#ef4444; font-size:0.7rem; font-weight:800;">* Select staff or Other</span></span>
          <div style="background:#fafafa; border:1.5px solid #e2e8f0; border-radius:12px; padding:10px; max-height: 200px; overflow-y: auto;">
            @foreach($staff as $s)
              <div class="staff-allocation-row" style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; padding-bottom:8px; border-bottom:1px solid #f1f5f9;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:.9rem; font-weight:600; color:#334155; flex:1;">
                  <input type="checkbox" class="staff-checkbox" value="{{ $s->id }}" style="width:16px; height:16px; accent-color:#c9a800;">
                  {{ $s->name }}
                </label>
                <div class="staff-amt-wrap" style="display:none; width:130px;">
                  <div class="f-prewrap">
                    <span class="f-pre" style="font-size:0.7rem;">PKR</span>
                    <input type="number" class="f-input pl staff-amt-input" data-id="{{ $s->id }}" placeholder="0" min="0" step="0.01" style="padding:6px 10px 6px 38px; font-size:0.85rem;">
                  </div>
                </div>
              </div>
            @endforeach
          </div>
          <div style="display:flex; align-items:center; gap:10px; margin-top:8px;">
            <button type="button" id="other-performer-btn" aria-pressed="false" style="padding:8px 12px; border:1.5px solid #cbd5e1; border-radius:8px; background:#fff; color:#475569; font-size:.85rem; font-weight:600; cursor:pointer;">
              Other / No listed staff
            </button>
            <div id="other-performer-amount-wrap" style="display:none; width:130px;">
              <div class="f-prewrap">
                <span class="f-pre" style="font-size:0.7rem;">PKR</span>
                <input type="number" id="other-performer-amount" class="f-input pl" placeholder="0" min="0" step="0.01" style="padding:6px 10px 6px 38px; font-size:0.85rem;">
              </div>
            </div>
          </div>
        </div>

        <div class="f-grp">
          <span class="f-lbl">Customer Rating</span>
          <div
            style="display:flex; gap:10px; padding:10px; background:#fffdf8; border:1.5px solid #F7DF79; border-radius:10px; justify-content:center;">
            @for($i = 1; $i <= 5; $i++)
              <label style="cursor:pointer; display:flex; flex-direction:column; align-items:center;">
                <input type="radio" name="pay-rating" value="{{ $i }}" {{ $i == 5 ? 'checked' : '' }}
                  style="margin-bottom:4px;">
                <span style="font-size:0.8rem; font-weight:700; color:#c9a800;">{{ $i }}★</span>
              </label>
            @endfor
          </div>
        </div>

        <div class="f-grp">
          <span class="f-lbl">Discount Amount (PKR) <span id="pkg-disc-badge" style="display:none; background:#dcfce7; color:#15803d; padding:2px 7px; border-radius:99px; font-size:0.6rem; font-weight:800; text-transform:uppercase;">Auto from Package</span></span>
          <div class="f-prewrap">
            <span class="f-pre">PKR</span>
            <input type="number" id="pay-disc" class="f-input pl" placeholder="0.00" min="0" step="1">
          </div>
        </div>

        <div class="f-grp">
          <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:1rem; font-weight:700; color:#334155; padding:15px; background:#f8fafc; border:2px solid #e2e8f0; border-radius:12px;">
            <input type="checkbox" id="cb-credit-bill" style="width:20px; height:20px; accent-color:#ef4444;">
            Credit Bill (Pay Later)
          </label>
        </div>

        <div class="f-grp" id="payment-method-container">
          <span class="f-lbl">Payment Method</span>
          <div class="method-grid">
            <button class="method-btn active" data-method="cash">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="1" y="4" width="22" height="16" rx="2" />
                <line x1="1" y1="10" x2="23" y2="10" />
              </svg>
              Cash
            </button>
            <button class="method-btn" data-method="card">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="1" y="4" width="22" height="16" rx="2" />
                <line x1="1" y1="10" x2="23" y2="10" />
              </svg>
              Card
            </button>
            <button class="method-btn" data-method="bank">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <path d="M8 10h8M8 14h4" />
              </svg>
              Bank
            </button>
            <button class="method-btn split-btn" data-method="split">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M16 3h5v5M4 20L21 3M21 16v5h-5" />
              </svg>
              Split
            </button>
          </div>
        </div>

        {{-- Cash group --}}
        <div class="f-grp" id="cash-group">
          <span class="f-lbl">Cash Given by Customer</span>
          <div class="f-prewrap">
            <span class="f-pre">PKR</span>
            <input type="number" id="pay-cash" class="f-input pl" placeholder="0.00" step="0.01">
          </div>
          @if($supportsExtraAmount)
          <div style="margin-top:10px;">
            <span class="f-lbl">Extra Amount / Tip</span>
            <div class="f-prewrap"><span class="f-pre">PKR</span><input type="number" id="extra-amount" class="f-input pl" placeholder="0.00" min="0" step="0.01"></div>
          </div>
          @endif
          <div class="chg-box" id="chg-box">
            <span class="chg-lbl">Change to Return</span>
            <span class="chg-val" id="chg-val">PKR 0.00</span>
          </div>
        </div>

        {{-- Card group --}}
        <div class="f-grp" id="card-group" style="display:none;">
          <span class="f-lbl">Amount Received via Card</span>
          <div class="f-prewrap">
            <span class="f-pre">PKR</span>
            <input type="number" id="pay-card-amount" class="f-input pl" placeholder="0.00" step="0.01">
          </div>
          <div class="chg-box" id="card-chg-box">
            <span class="chg-lbl">Change to Return</span>
            <span class="chg-val" id="card-chg-val">PKR 0.00</span>
          </div>
          @if($supportsExtraAmount)
          <div style="margin-top:10px;">
            <span class="f-lbl">Extra Amount / Tip (PKR)</span>
            <div class="f-prewrap"><span class="f-pre">PKR</span><input type="number" id="card-extra-amount" class="f-input pl" placeholder="0.00" min="0" step="0.01"></div>
          </div>
          @endif
        </div>

        {{-- Bank group --}}
        <div class="f-grp" id="bank-group" style="display:none;">
          <span class="f-lbl">Amount Received via Bank</span>
          <div class="f-prewrap" style="margin-bottom:10px;">
            <span class="f-pre">PKR</span>
            <input type="number" id="pay-bank-amount" class="f-input pl" placeholder="0.00" step="0.01">
          </div>
          <span class="f-lbl">Bank Name</span>
          <input type="text" id="pay-bank-name" class="f-input" placeholder="e.g. Meezan Bank">
          <div class="chg-box" id="bank-chg-box" style="margin-top:8px;">
            <span class="chg-lbl">Cash Change to Return</span>
            <span class="chg-val" id="bank-chg-val">PKR 0.00</span>
          </div>
          @if($supportsExtraAmount)
          <div style="margin-top:10px;">
            <span class="f-lbl">Extra Amount / Tip (PKR)</span>
            <div class="f-prewrap"><span class="f-pre">PKR</span><input type="number" id="bank-extra-amount" class="f-input pl" placeholder="0.00" min="0" step="0.01"></div>
          </div>
          @endif
        </div>

        {{-- Credit group --}}
        <div class="f-grp" id="credit-group" style="display:none; padding:15px; background:#fef2f2; border-radius:12px; border:1.5px solid #fca5a5; margin-bottom:15px;">
          <div style="font-size:0.85rem; color:#b91c1c; font-weight:600; margin-bottom:15px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            Credit Bill Active. Payment methods below represent the upfront paid amount.
          </div>
          <div id="credit-customer-info" style="display:none; margin-bottom:15px;">
            <span class="f-lbl">Customer Name (Required)</span>
            <input type="text" id="credit-cust-name" class="f-input" placeholder="Enter Customer Name" style="margin-bottom:10px;">
            <span class="f-lbl">Customer Phone (Required)</span>
            <input type="text" id="credit-cust-phone" class="f-input" placeholder="Enter Phone Number">
          </div>
          <div class="chg-box show" style="background:#fff1f2; border:1px solid #fecdd3; padding:12px; border-radius:8px;">
            <span class="chg-lbl" style="color:#e11d48; font-weight:700;">Pending Balance</span>
            <span class="chg-val" id="credit-pending" style="color:#e11d48; font-size:1.1rem;">PKR 0.00</span>
          </div>
        </div>

        {{-- Split group --}}
        <div class="split-panel" id="split-panel">
          <div
            style="font-size:.7rem;font-weight:700;color:#6366f1;text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">
            Split Payment</div>
          <div class="split-row">
            <span class="split-lbl">Cash</span>
            <input type="number" id="split-cash" class="split-inp" placeholder="0.00" min="0" step="0.01">
          </div>
          <div class="split-row">
            <span class="split-lbl">Card</span>
            <input type="number" id="split-card" class="split-inp" placeholder="0.00" min="0" step="0.01">
          </div>
          <div class="split-row">
            <span class="split-lbl">Bank</span>
            <input type="number" id="split-bank" class="split-inp" placeholder="0.00" min="0" step="0.01">
          </div>
          <div class="split-row" id="split-bank-name-row" style="display:none; flex-direction:column; align-items:flex-start; margin-top:-5px; padding-bottom:10px;">
            <span class="split-lbl" style="width:auto; font-size:0.75rem; color:#64748b;">Bank Name</span>
            <input type="text" id="split-bank-name" class="f-input" placeholder="e.g. Meezan Bank" style="height:32px; font-size:0.8rem; margin-top:5px; border-radius:6px; background:#fff;">
          </div>
          <div class="split-rem" id="split-rem"></div>
          <div class="chg-box" id="split-chg-box" style="margin-top:7px;">
            <span class="chg-lbl">Change to Return</span>
            <span class="chg-val" id="split-chg-val">PKR 0.00</span>
          </div>
          @if($supportsExtraAmount)
          <div style="margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;">
            <span class="f-lbl">Extra Amount / Tip</span>
            <div class="f-prewrap"><span class="f-pre">PKR</span><input type="number" id="split-extra-amount" class="f-input pl" placeholder="0.00" min="0" step="0.01"></div>
            <small style="display:block;color:#64748b;margin-top:5px;">Allocate the extra to the payment methods used.</small>
            <div class="split-row"><span class="split-lbl">Extra Cash</span><input type="number" id="extra-cash-amount" class="split-inp" value="0" min="0" step="0.01"></div>
            <div class="split-row"><span class="split-lbl">Extra Card</span><input type="number" id="extra-card-amount" class="split-inp" value="0" min="0" step="0.01"></div>
            <div class="split-row"><span class="split-lbl">Extra Bank</span><input type="number" id="extra-bank-amount" class="split-inp" value="0" min="0" step="0.01"></div>
          </div>
          @endif
        </div>

      </div>

      <div class="pay-foot">
        <a href="{{ route('pos.index') }}" class="btn-back">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path d="M19 12H5M12 5l-7 7 7 7" />
          </svg>
          Back
        </a>
        <button class="btn-confirm" id="btn-confirm">Complete Payment</button>
      </div>
    </div>

  </div>

  {{-- Success Modal --}}
  <div class="modal-overlay" id="invoice-modal">
    <div class="modal-box">
      <div class="modal-icon">
        <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <polyline points="20 6 9 17 4 12" />
        </svg>
      </div>
      <div class="modal-title">Payment Complete!</div>
      <div class="modal-sub" id="modal-inv-no">Invoice #-</div>
      {{-- USER DEMAND: "no recept" - Removing print receipt trigger --}}
      <button class="modal-done" id="close-modal" style="margin-top:20px;">Done &amp; New Order</button>
    </div>
  </div>

@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {

      // Prevent mouse scroll wheel from changing number input values
      document.addEventListener('wheel', function (e) {
        if (e.target.tagName === 'INPUT' && e.target.type === 'number') {
          e.target.blur();
        }
      });

      var raw = localStorage.getItem('pos_checkout_session');
      var reviewCustomer = @json($reviewCustomerPayload ?? null);
      var reviewOrder = @json($reviewOrderPayload ?? null);
      var isPosReview = @json($isPosReview ?? false);
      var session = raw ? JSON.parse(raw) : null;

      if (reviewOrder) {
        session = {
          pos_order_id: reviewOrder.pos_order_id,
          customer_id: reviewOrder.customer_id,
          customerName: reviewOrder.customerName,
          customerPhone: reviewOrder.customerPhone,
          pending_balance: reviewOrder.pending_balance || 0,
          place_id: reviewOrder.place_id,
          place_name: reviewOrder.place_name,
          staff_id: reviewOrder.staff_id,
          cart: reviewOrder.cart || [],
          discount: reviewOrder.discount || 0
        };
        localStorage.setItem('pos_checkout_session', JSON.stringify(session));
      } else if (reviewCustomer) {
        if (!session || Number(session.customer_id) !== Number(reviewCustomer.id)) {
          session = {
            customer_id: reviewCustomer.id,
            customerName: reviewCustomer.name,
            customerPhone: reviewCustomer.phone,
            pending_balance: reviewCustomer.pending_balance || 0,
            cart: [],
            discount: 0
          };
        } else {
          session.customer_id = reviewCustomer.id;
          session.customerName = reviewCustomer.name;
          session.customerPhone = reviewCustomer.phone;
          session.pending_balance = reviewCustomer.pending_balance || 0;
        }
        localStorage.setItem('pos_checkout_session', JSON.stringify(session));
      } else if (!session) {
        alert('No active order session. Returning to POS...');
        window.location.href = "{{ auth()->user()->hasPermission('pos', 'access') ? route('pos.index') : route('pos-review.index') }}";
        return;
      }

      var cart = session.cart || [];
      // Package discount is auto-calculated from bundle savings, plus any manual discount
      var packageDiscount = parseFloat(session.discount || 0); // auto-calculated in index.blade
      var currentDiscount = packageDiscount;                   // can be increased manually
      var currentMethod = 'cash';
      var previousBalance = parseFloat(session.pending_balance || 0);
      var supportsExtraAmount = @json($supportsExtraAmount);
      var pearlCityFeeAmount = @json($pearlCityFeeAmount);
      function getPearlCityFee() {
        return @json($supportsPearlCityFee) && currentMethod === 'cash' ? pearlCityFeeAmount : 0;
      }

      // Customer
      document.getElementById('cust-pill').textContent = session.customerName || 'Walk-in Customer';
      // Pre-fill discount input with auto package discount (locked as minimum)
      if (currentDiscount > 0) {
        document.getElementById('pay-disc').value = currentDiscount.toFixed(2);
        document.getElementById('pay-disc').setAttribute('min', currentDiscount.toFixed(2));
        document.getElementById('pay-disc').setAttribute('title', 'Minimum ' + currentDiscount.toFixed(2) + ' PKR (auto from package savings)');
        var badge = document.getElementById('pkg-disc-badge');
        if (badge) badge.style.display = 'inline';
      }

      // Show previous balance alert banner
      if (previousBalance > 0) {
        var banner = document.createElement('div');
        banner.style.cssText = 'background:#fef2f2;border:1.5px solid #fca5a5;border-radius:12px;padding:12px 16px;margin-bottom:12px;display:flex;align-items:center;gap:10px;font-size:.85rem;color:#b91c1c;font-weight:700;';
        banner.innerHTML = '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>' +
          '<span>Previous Outstanding Balance: <strong>PKR ' + previousBalance.toFixed(2) + '</strong> — This will be added to total.</span>';
        document.getElementById('items-list').parentNode.insertBefore(banner, document.getElementById('items-list'));
      }

      // ─── Helpers ───────────────────────────────────────────
      function getSubtotal() {
        // Subtotal is the ORIGINAL price sum (what services are worth) — shown for reference
        return cart.reduce(function (s, i) {
          return s + (i.origSub || i.sub);
        }, 0);
      }

      function getActualSubtotal() {
        // What the client actually pays before discount
        return cart.reduce(function (s, i) { return s + i.sub; }, 0);
      }

      function getPayable() {
        var origSub = getSubtotal();         // original full-price total (e.g. 6400) — display only
        var actualSub = getActualSubtotal();  // package-price total (e.g. 5000) — already discounted
        var tax = 0; // No GST

        // The packageDiscount (1400) is already baked into the package price (5000).
        // So we must NOT subtract it again from actualSub.
        // Only subtract any EXTRA manual discount the cashier adds beyond the auto package discount.
        var extraManualDiscount = currentDiscount - packageDiscount;
        if (extraManualDiscount < 0) extraManualDiscount = 0;

        var appliedPearlCityFee = getPearlCityFee();
        var pay = actualSub - extraManualDiscount + previousBalance + appliedPearlCityFee;
        if (pay < 0) pay = 0;
        return { sub: origSub, actualSub: actualSub, tax: tax, pay: pay };
      }

      function updateTotals() {
        var r = getPayable();
        // Show original subtotal (full service prices)
        document.getElementById('t-sub').textContent = 'PKR ' + r.sub.toFixed(2);
        document.getElementById('t-total').textContent = 'PKR ' + r.pay.toFixed(2);
        var pearlFeeRow = document.getElementById('pearl-city-fee-row');
        if (pearlFeeRow) {
          pearlFeeRow.style.display = getPearlCityFee() > 0 ? 'flex' : 'none';
          document.getElementById('pearl-city-fee-value').textContent = 'PKR ' + getPearlCityFee().toFixed(2);
        }

        if (currentDiscount > 0) {
          document.getElementById('t-disc-row').style.display = 'flex';
          document.getElementById('t-disc').textContent = '-PKR ' + currentDiscount.toFixed(2);
        } else {
          document.getElementById('t-disc-row').style.display = 'none';
        }

        if (previousBalance > 0) {
          document.getElementById('t-prev-bal-row').style.display = 'flex';
          document.getElementById('t-prev-bal').textContent = '+PKR ' + previousBalance.toFixed(2);
        } else {
          document.getElementById('t-prev-bal-row').style.display = 'none';
        }

        if (currentMethod === 'cash') {
          var given = parseFloat(document.getElementById('pay-cash').value) || 0;
          var box = document.getElementById('chg-box');
          var cashTip = supportsExtraAmount ? (parseFloat(document.getElementById('extra-amount')?.value) || 0) : 0;
          if (given >= r.pay + cashTip && given > 0) {
            box.classList.add('show');
            document.getElementById('chg-val').textContent = 'PKR ' + Math.max(0, given - r.pay - cashTip).toFixed(2);
          } else {
            box.classList.remove('show');
          }
        }

        if (currentMethod === 'card') {
          var given = parseFloat(document.getElementById('pay-card-amount').value) || 0;
          var cardTip = supportsExtraAmount ? (parseFloat(document.getElementById('card-extra-amount')?.value) || 0) : 0;
          var box = document.getElementById('card-chg-box');
          if (given >= r.pay + cardTip && given > 0) {
            box.classList.add('show');
            document.getElementById('card-chg-val').textContent = 'PKR ' + Math.max(0, given - r.pay - cardTip).toFixed(2);
          } else {
            box.classList.remove('show');
          }
        }

        if (currentMethod === 'bank') {
          var given = parseFloat(document.getElementById('pay-bank-amount').value) || 0;
          var bankTip = supportsExtraAmount ? (parseFloat(document.getElementById('bank-extra-amount')?.value) || 0) : 0;
          document.getElementById('chg-box').classList.remove('show');
          document.getElementById('card-chg-box').classList.remove('show');
          var bankBox = document.getElementById('bank-chg-box');
          if (given >= r.pay + bankTip && given > 0) {
            bankBox.classList.add('show');
            document.getElementById('bank-chg-val').textContent = 'PKR ' + Math.max(0, given - r.pay - bankTip).toFixed(2);
          } else {
            bankBox.classList.remove('show');
          }
        }

        var isCredit = document.getElementById('cb-credit-bill').checked;
        if (isCredit) {
            var paid = 0;
            if (currentMethod === 'cash') paid = parseFloat(document.getElementById('pay-cash').value) || 0;
            if (currentMethod === 'card') paid = parseFloat(document.getElementById('pay-card-amount').value) || 0;
            if (currentMethod === 'bank') paid = parseFloat(document.getElementById('pay-bank-amount').value) || 0;
            if (currentMethod === 'split') {
                var sc = parseFloat(document.getElementById('split-cash').value) || 0;
                var sk = parseFloat(document.getElementById('split-card').value) || 0;
                var sb = parseFloat(document.getElementById('split-bank').value) || 0;
                paid = sc + sk + sb;
            }
            var pending = r.pay - paid;
            document.getElementById('credit-pending').textContent = 'PKR ' + Math.max(0, pending).toFixed(2);
        }

        if (currentMethod === 'split') {
          var cash2 = parseFloat(document.getElementById('split-cash').value) || 0;
          var card2 = parseFloat(document.getElementById('split-card').value) || 0;
          var bank2 = parseFloat(document.getElementById('split-bank').value) || 0;
          var rem = r.pay - cash2 - card2 - bank2;
          var remEl = document.getElementById('split-rem');
          var sBox = document.getElementById('split-chg-box');
          if (rem <= 0.001 || isCredit) {
            remEl.textContent = isCredit ? 'Upfront specified.' : 'Fully covered!';
            remEl.className = 'split-rem ok';
            if (rem < -0.001 && !isCredit) {
              sBox.classList.add('show');
              document.getElementById('split-chg-val').textContent = 'PKR ' + Math.abs(rem).toFixed(2);
            } else {
              sBox.classList.remove('show');
            }
          } else {
            remEl.textContent = 'Remaining: PKR ' + rem.toFixed(2);
            remEl.className = 'split-rem warn';
            sBox.classList.remove('show');
          }
          document.getElementById('split-bank-name-row').style.display = bank2 > 0 ? 'flex' : 'none';
        }
      }

      // ─── Render items ───────────────────────────────────────
      function svgFor(type) {
        if (type === 'package') return '<svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>';
        if (type === 'service') return '<svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>';
        return '<svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="15" rx="2"/><path d="M16 7V5a2 2 0 00-4 0v2M8 7V5a2 2 0 00-4 0v2"/></svg>';
      }

      function renderItems() {
        var list = document.getElementById('items-list');
        list.innerHTML = '';
        if (!cart.length) {
          list.innerHTML = '<p style="text-align:center;color:#94a3b8;padding:30px 0;font-size:.85rem;">No items in order.</p>';
          updateTotals(); return;
        }

        cart.forEach(function (item, idx) {
          var typeLabel = item.type === 'package' ? 'Package' : item.type === 'service' ? 'Service' : 'Product';
          var iconCls = item.type === 'package' ? 'pkg' : item.type === 'service' ? 'svc' : 'prd';
          var row = document.createElement('div');
          row.className = 'pay-item' + (item.type === 'package' ? ' pkg-item' : '');
          row.innerHTML =
            '<div class="pay-iicon ' + iconCls + '">' + svgFor(item.type) + '</div>' +
            '<div class="pay-iinfo">' +
            '<div class="pay-iname">' + item.name + '</div>' +
            '<div class="pay-imeta">' + typeLabel + ' &bull; PKR ' + item.price.toFixed(2) + ' each</div>' +
            '</div>' +
            '<div class="qty-ctrl">' +
            '<button class="qty-btn" data-action="dec" data-idx="' + idx + '">&#8722;</button>' +
            '<span class="qty-num" id="q-' + idx + '">' + item.qty + '</span>' +
            '<button class="qty-btn" data-action="inc" data-idx="' + idx + '">&#43;</button>' +
            '</div>' +
            '<div class="pay-iprice" id="p-' + idx + '">PKR ' + item.sub.toFixed(2) + '</div>';
          list.appendChild(row);
        });

        list.querySelectorAll('.qty-btn').forEach(function (btn) {
          btn.onclick = function () {
            var idx = parseInt(btn.getAttribute('data-idx'));
            var action = btn.getAttribute('data-action');
            if (action === 'inc') {
              cart[idx].qty++;
            } else {
              if (cart[idx].qty > 1) { cart[idx].qty--; }
              else { cart.splice(idx, 1); renderItems(); return; }
            }
            cart[idx].sub = cart[idx].qty * cart[idx].price;
            if (cart[idx].origPrice) cart[idx].origSub = cart[idx].qty * cart[idx].origPrice;
            document.getElementById('q-' + idx).textContent = cart[idx].qty;
            document.getElementById('p-' + idx).textContent = 'PKR ' + cart[idx].sub.toFixed(2);
            // Recalculate auto package discount
            packageDiscount = cart.reduce(function(s, i) {
              if (i.type === 'package' && i.origPrice && i.origPrice > i.price) return s + ((i.origPrice - i.price) * i.qty);
              return s;
            }, 0);
            if (currentDiscount < packageDiscount) currentDiscount = packageDiscount;
            document.getElementById('pay-disc').value = packageDiscount > 0 ? packageDiscount.toFixed(2) : (currentDiscount > 0 ? currentDiscount.toFixed(2) : '');
            document.getElementById('p-' + idx).textContent = 'PKR ' + cart[idx].sub.toFixed(2);
            updateTotals();
          };
        });

        updateTotals();
      }

      renderItems();

      // ─── Discount ───────────────────────────────────────────
      document.getElementById('pay-disc').addEventListener('input', function (e) {
        var typed = parseFloat(e.target.value) || 0;
        // Never allow discount below the auto package savings
        if (typed < packageDiscount) {
          typed = packageDiscount;
          e.target.value = packageDiscount.toFixed(2);
        }
        currentDiscount = typed;
        updateTotals();
        if (typeof autoBalanceAllocations === 'function') {
            autoBalanceAllocations(null);
        }
      });

      // ─── Payment method ─────────────────────────────────────
      document.getElementById('cb-credit-bill').addEventListener('change', function() {
          var isCredit = this.checked;
          document.getElementById('credit-group').style.display = isCredit ? 'block' : 'none';
          
          if (isCredit) {
              if (!session.customer_id && (!session.customerPhone || session.customerName === 'Walk-in Customer')) {
                  document.getElementById('credit-customer-info').style.display = 'block';
              } else {
                  document.getElementById('credit-customer-info').style.display = 'none';
              }
          }
          updateTotals();
      });

      document.getElementById('pay-bank-amount').addEventListener('input', updateTotals);
      document.getElementById('split-bank').addEventListener('input', updateTotals);

      document.querySelectorAll('.method-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.querySelectorAll('.method-btn').forEach(function (b) { b.classList.remove('active'); });
          btn.classList.add('active');
          currentMethod = btn.getAttribute('data-method');
          document.getElementById('cash-group').style.display = (currentMethod === 'cash') ? 'block' : 'none';
          document.getElementById('card-group').style.display = (currentMethod === 'card') ? 'block' : 'none';
          document.getElementById('bank-group').style.display = (currentMethod === 'bank') ? 'block' : 'none';
          document.getElementById('split-panel').classList.toggle('show', currentMethod === 'split');

          if (currentMethod !== 'cash') document.getElementById('chg-box').classList.remove('show');
          if (currentMethod !== 'card') document.getElementById('card-chg-box').classList.remove('show');
          if (currentMethod !== 'bank') document.getElementById('bank-chg-box').classList.remove('show');
          updateTotals();
        });
      });

      document.getElementById('pay-cash').addEventListener('input', updateTotals);
      document.getElementById('extra-amount')?.addEventListener('input', updateTotals);
      document.getElementById('split-extra-amount')?.addEventListener('input', function() {
          var tip = parseFloat(this.value) || 0;
          document.getElementById('extra-cash-amount').value = tip.toFixed(2);
          document.getElementById('extra-card-amount').value = '0';
          document.getElementById('extra-bank-amount').value = '0';
      });
      document.getElementById('pay-card-amount').addEventListener('input', updateTotals);
      document.getElementById('card-extra-amount')?.addEventListener('input', updateTotals);
      document.getElementById('bank-extra-amount')?.addEventListener('input', updateTotals);
      document.getElementById('split-cash').addEventListener('input', updateTotals);
      document.getElementById('split-card').addEventListener('input', updateTotals);

      // ─── Staff Allocations ────────────────────────────────────
      function getAvailableCommissionPool() {
          // Commission is ALWAYS based on original full service prices (not discounted package price)
          return cart.filter(function(i) { return i.type === 'service' || i.type === 'package'; })
                     .reduce(function(s, i) { return s + (i.origSub || i.sub); }, 0);
      }

      function autoBalanceAllocations(changedInput) {
          var pool = getAvailableCommissionPool();
          var inputs = Array.from(document.querySelectorAll('.staff-checkbox:checked')).map(function(cb) {
              return cb.closest('.staff-allocation-row').querySelector('.staff-amt-input');
          });
          if (otherPerformerButton.getAttribute('aria-pressed') === 'true') {
              inputs.push(otherPerformerAmount);
          }
          
          if (inputs.length === 0) return;

          if (changedInput) {
              var currentVal = parseFloat(changedInput.value) || 0;
              if (currentVal < 0) { currentVal = 0; changedInput.value = '0.00'; }
              if (currentVal > pool) { currentVal = pool; changedInput.value = pool.toFixed(2); }

              var otherInputs = inputs.filter(function(inp) { return inp !== changedInput; });
              
              if (otherInputs.length > 0) {
                  var otherSum = 0;
                  otherInputs.forEach(function(inp) { otherSum += (parseFloat(inp.value)||0); });
                  
                  if (currentVal + otherSum > pool) {
                      var excess = (currentVal + otherSum) - pool;
                      for (var i = 0; i < otherInputs.length; i++) {
                          var ov = parseFloat(otherInputs[i].value) || 0;
                          if (ov > 0) {
                              var reduction = Math.min(ov, excess);
                              otherInputs[i].value = (ov - reduction).toFixed(2);
                              excess -= reduction;
                              if (excess <= 0) break;
                          }
                      }
                  }
              }
          } else {
              // Discount changed (pool shrunk), scale everyone down if sum > pool
              var sum = 0;
              inputs.forEach(function(inp) { sum += (parseFloat(inp.value)||0); });
              if (sum > pool && sum > 0) {
                  var ratio = pool / sum;
                  inputs.forEach(function(inp) { 
                      inp.value = ((parseFloat(inp.value)||0) * ratio).toFixed(2);
                  });
              }
          }
      }

      var otherPerformerButton = document.getElementById('other-performer-btn');
      var otherPerformerAmount = document.getElementById('other-performer-amount');
      var otherPerformerAmountWrap = document.getElementById('other-performer-amount-wrap');
      function setOtherPerformerSelected(selected) {
          otherPerformerButton.setAttribute('aria-pressed', selected ? 'true' : 'false');
          otherPerformerButton.style.background = selected ? '#fef3c7' : '#fff';
          otherPerformerButton.style.borderColor = selected ? '#c9a800' : '#cbd5e1';
          otherPerformerButton.style.color = selected ? '#854d0e' : '#475569';
      }

      otherPerformerButton.addEventListener('click', function() {
          var selected = this.getAttribute('aria-pressed') !== 'true';
          setOtherPerformerSelected(selected);
          otherPerformerAmountWrap.style.display = selected ? 'block' : 'none';
          if (selected) {
              document.querySelectorAll('.staff-checkbox:checked').forEach(function(cb) {
                  cb.checked = false;
                  cb.dispatchEvent(new Event('change'));
              });
              var allocatedToStaff = Array.from(document.querySelectorAll('.staff-checkbox:checked')).reduce(function(total, cb) {
                  return total + (parseFloat(cb.closest('.staff-allocation-row').querySelector('.staff-amt-input').value) || 0);
              }, 0);
              var remaining = getAvailableCommissionPool() - allocatedToStaff;
              otherPerformerAmount.value = remaining > 0 ? remaining.toFixed(2) : '0.00';
          } else {
              otherPerformerAmount.value = '';
          }
      });

      otherPerformerAmount.addEventListener('input', function() {
          autoBalanceAllocations(this);
      });

      document.querySelectorAll('.staff-checkbox').forEach(function(cb) {
          cb.addEventListener('change', function() {
              var wrap = this.closest('.staff-allocation-row').querySelector('.staff-amt-wrap');
              var inp = wrap.querySelector('.staff-amt-input');
              
              if (this.checked) {
                  setOtherPerformerSelected(false);
                  otherPerformerAmountWrap.style.display = 'none';
                  otherPerformerAmount.value = '';
                  wrap.style.display = 'block';
                  
                  var pool = getAvailableCommissionPool();
                  var currentAllocated = 0;
                  document.querySelectorAll('.staff-checkbox:checked').forEach(function(otherCb) {
                      if (otherCb !== cb) {
                          var otherInp = otherCb.closest('.staff-allocation-row').querySelector('.staff-amt-input');
                          currentAllocated += parseFloat(otherInp.value) || 0;
                      }
                  });
                  var remaining = pool - currentAllocated;
                  inp.value = remaining > 0 ? remaining.toFixed(2) : '0.00';
              } else {
                  wrap.style.display = 'none';
                  inp.value = '';
              }
          });
      });

      document.querySelectorAll('.staff-amt-input').forEach(function(inp) {
          inp.addEventListener('input', function() {
              autoBalanceAllocations(this);
          });
      });

      // ─── Confirm ────────────────────────────────────────────
      document.getElementById('btn-confirm').addEventListener('click', async function () {
        var r = getPayable();

        // ── MANDATORY: At least one employee must be selected ──
        var checkedStaff = document.querySelectorAll('.staff-checkbox:checked');
        var otherPerformerSelected = otherPerformerButton.getAttribute('aria-pressed') === 'true';
        if (checkedStaff.length === 0 && !otherPerformerSelected) {
            showPosError('⚠️ Please select staff or Other (Performed By) before completing the payment!');
            document.getElementById('staff-section').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        var isCredit = document.getElementById('cb-credit-bill').checked;
        
        var custName = session.customerName || 'Walk-in Customer';
        var custPhone = session.customerPhone || '';
        
        if (isCredit) {
            if (!session.customer_id && (!session.customerPhone || session.customerName === 'Walk-in Customer')) {
                var newName = document.getElementById('credit-cust-name').value.trim();
                var newPhone = document.getElementById('credit-cust-phone').value.trim();
                if (!newName || !newPhone) {
                    alert('For Credit Bills, you MUST provide Customer Name and Phone Number!'); return;
                }
                custName = newName;
                custPhone = newPhone;
            }
            
            var paid = 0;
            if (currentMethod === 'cash') paid = parseFloat(document.getElementById('pay-cash').value) || 0;
            if (currentMethod === 'card') paid = parseFloat(document.getElementById('pay-card-amount').value) || 0;
            if (currentMethod === 'bank') {
                paid = parseFloat(document.getElementById('pay-bank-amount').value) || 0;
                var bName = document.getElementById('pay-bank-name').value.trim();
                if (paid > 0 && !bName) { alert('Please enter Bank Name!'); return; }
            }
            if (currentMethod === 'split') {
                var sc = parseFloat(document.getElementById('split-cash').value) || 0;
                var sk = parseFloat(document.getElementById('split-card').value) || 0;
                var sb = parseFloat(document.getElementById('split-bank').value) || 0;
                var sbName = document.getElementById('split-bank-name').value.trim();
                paid = sc + sk + sb;
                if (sb > 0 && !sbName) { alert('Please enter Bank Name for Split Payment!'); return; }
            }
            if (paid > r.pay) { alert('Paid amount cannot exceed total for credit bills.'); return; }
            
        } else {
            if (currentMethod === 'cash') {
              var given = parseFloat(document.getElementById('pay-cash').value) || 0;
              var cashTip = supportsExtraAmount ? (parseFloat(document.getElementById('extra-amount')?.value) || 0) : 0;
              if (given < r.pay + cashTip) { alert('Cash received must cover the bill and extra amount.'); return; }
            }
            if (currentMethod === 'card') {
              var cardAmt = parseFloat(document.getElementById('pay-card-amount').value) || 0;
              var cardTip = supportsExtraAmount ? (parseFloat(document.getElementById('card-extra-amount')?.value) || 0) : 0;
              if (cardAmt < r.pay + cardTip - 0.01) { alert('Card amount does not cover the bill and extra amount!'); return; }
            }
            if (currentMethod === 'bank') {
              var bankAmt = parseFloat(document.getElementById('pay-bank-amount').value) || 0;
              var bName = document.getElementById('pay-bank-name').value.trim();
              var bankTip = supportsExtraAmount ? (parseFloat(document.getElementById('bank-extra-amount')?.value) || 0) : 0;
              if (bankAmt < r.pay + bankTip - 0.01) { alert('Bank amount does not cover the bill and extra amount!'); return; }
              if (!bName) { alert('Please enter Bank Name!'); return; }
            }
            if (currentMethod === 'split') {
              var sc = parseFloat(document.getElementById('split-cash').value) || 0;
              var sk = parseFloat(document.getElementById('split-card').value) || 0;
              var sb = parseFloat(document.getElementById('split-bank').value) || 0;
              var sbName = document.getElementById('split-bank-name').value.trim();
              var splitTip = supportsExtraAmount ? (parseFloat(document.getElementById('split-extra-amount')?.value) || 0) : 0;
              var tipCash = supportsExtraAmount ? (parseFloat(document.getElementById('extra-cash-amount')?.value) || 0) : 0;
              var tipCard = supportsExtraAmount ? (parseFloat(document.getElementById('extra-card-amount')?.value) || 0) : 0;
              var tipBank = supportsExtraAmount ? (parseFloat(document.getElementById('extra-bank-amount')?.value) || 0) : 0;
              if (Math.abs(tipCash + tipCard + tipBank - splitTip) > 0.01) { alert('Extra cash/card/bank must add up to the extra amount.'); return; }
              if (sc + sk + sb < r.pay - 0.01) { alert('Split amounts do not cover the full total!'); return; }
              if ((sb > 0 || tipBank > 0) && !sbName) { alert('Please enter Bank Name for Split Payment!'); return; }
            }
        }

        var btn = document.getElementById('btn-confirm');
        btn.disabled = true; btn.textContent = 'Processing...';

        var staffAllocations = [];
        document.querySelectorAll('.staff-checkbox:checked').forEach(function(cb) {
            var inp = cb.closest('.staff-allocation-row').querySelector('.staff-amt-input');
            staffAllocations.push({
                id: cb.value,
                amount: parseFloat(inp.value) || 0
            });
        });

        var payload = {
          items: cart.map(function (i) { return { id: i.id, type: i.type, name: i.name, price: i.price, quantity: i.qty, subtotal: i.sub }; }),
          payment_method: currentMethod, // Keep standard method even for credit
          is_credit_bill: isCredit,
          total_amount: r.sub,
          tax: r.tax,
          discount: currentDiscount,
          // Send the normal bill separately; the server adds the validated Pearl City fee once.
          payable_amount: r.pay - getPearlCityFee(),
          pearl_city_fee_amount: getPearlCityFee(),
          previous_balance: previousBalance,
          customer_name: custName,
          customer_phone: custPhone,
          staff_allocations: staffAllocations, // Sent as array of {id, amount}
          other_performer_selected: otherPerformerSelected,
          other_performer_amount: otherPerformerSelected ? (parseFloat(otherPerformerAmount.value) || 0) : null,
          rating: (document.querySelector('input[name="pay-rating"]:checked') || { value: 5 }).value
        };
        if (session.customer_id) payload.customer_id = session.customer_id;
        if (session.pos_order_id) payload.pos_order_id = session.pos_order_id;
        if (session.place_id) payload.place_id = session.place_id;
        if (session.place_name) payload.place_name = session.place_name;
        
        if (currentMethod === 'cash') {
          payload.cash_received = parseFloat(document.getElementById('pay-cash').value) || 0;
          payload.extra_amount = supportsExtraAmount ? (parseFloat(document.getElementById('extra-amount')?.value) || 0) : 0;
          payload.extra_cash_amount = payload.extra_amount;
          payload.change_returned = payload.cash_received - r.pay - payload.extra_amount;
        } else if (currentMethod === 'card') {
          payload.cash_received = parseFloat(document.getElementById('pay-card-amount').value) || 0;
          payload.extra_amount = supportsExtraAmount ? (parseFloat(document.getElementById('card-extra-amount')?.value) || 0) : 0;
          payload.extra_card_amount = payload.extra_amount;
          payload.change_returned = payload.cash_received - r.pay - payload.extra_amount;
        } else if (currentMethod === 'bank') {
          payload.cash_received = parseFloat(document.getElementById('pay-bank-amount').value) || 0;
          payload.bank_name = document.getElementById('pay-bank-name').value.trim();
          payload.extra_amount = supportsExtraAmount ? (parseFloat(document.getElementById('bank-extra-amount')?.value) || 0) : 0;
          payload.extra_bank_amount = payload.extra_amount;
          payload.change_returned = payload.cash_received - r.pay - payload.extra_amount;
        } else if (currentMethod === 'split') {
          payload.split_cash = parseFloat(document.getElementById('split-cash').value) || 0;
          payload.split_card = parseFloat(document.getElementById('split-card').value) || 0;
          payload.split_bank = parseFloat(document.getElementById('split-bank').value) || 0;
          payload.bank_name = document.getElementById('split-bank-name').value.trim();
          payload.extra_amount = supportsExtraAmount ? (parseFloat(document.getElementById('split-extra-amount')?.value) || 0) : 0;
          payload.extra_cash_amount = supportsExtraAmount ? (parseFloat(document.getElementById('extra-cash-amount')?.value) || 0) : 0;
          payload.extra_card_amount = supportsExtraAmount ? (parseFloat(document.getElementById('extra-card-amount')?.value) || 0) : 0;
          payload.extra_bank_amount = supportsExtraAmount ? (parseFloat(document.getElementById('extra-bank-amount')?.value) || 0) : 0;
          payload.cash_received = payload.split_cash + payload.split_card + payload.split_bank + payload.extra_amount;
          payload.change_returned = Math.max(0, payload.split_cash + payload.split_card + payload.split_bank - r.pay);
        }

        if (isCredit) {
            payload.extra_amount = 0;
            payload.extra_cash_amount = 0;
            payload.extra_card_amount = 0;
            payload.extra_bank_amount = 0;
        }

        if (isCredit) {
            payload.change_returned = 0; // Credit bills don't return change
        }

        if (payload.change_returned < 0) payload.change_returned = 0;

        try {
          // Hide error alert before starting
          document.getElementById('pos-error-alert').style.display = 'none';

          var res = await fetch("{{ route('pos.store') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(payload)
          });
          var data = await res.json();
          if (data.success) {
            document.getElementById('modal-inv-no').textContent = 'Invoice #' + data.invoice.invoice_no;
            document.getElementById('invoice-modal').style.display = 'flex';
          } else {
            showPosError(data.message || 'Payment failed. Please check the amounts.');
            btn.disabled = false; btn.textContent = 'Complete Payment';
          }
        } catch (e) {
          console.error('Network/Logic Error:', e);
          showPosError('An unexpected error occurred. If you entered an extremely large number, please try a smaller one.');
          btn.disabled = false; btn.textContent = 'Complete Payment';
        }
      });

      function showPosError(msg) {
        const errDiv = document.getElementById('pos-error-alert');
        const errText = document.getElementById('pos-error-text');
        errText.textContent = msg;
        errDiv.style.display = 'flex';
        errDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

      document.getElementById('close-modal').onclick = function () {
        localStorage.removeItem('pos_checkout_session');
        window.location.href = isPosReview
          ? "{{ route('pos-review.index') }}"
          : "{{ auth()->user()->hasPermission('pos', 'access') ? route('pos.index') : route('pos.payment') }}";
      };

      // Pre-select the employee who gave the service when opened from POS Review
      if (session.staff_id) {
        var preCb = document.querySelector('.staff-checkbox[value="' + session.staff_id + '"]');
        if (preCb && !preCb.checked) {
          preCb.checked = true;
          preCb.dispatchEvent(new Event('change'));
        }
      }

    });
  </script>
@endpush
