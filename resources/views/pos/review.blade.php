@extends('layouts.app')
@section('title', 'POS Review')

@section('content')
<style>
    .pr-wrap { max-width: 1120px; margin: 0 auto; }
    .pr-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .pr-title { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    .pr-sub { font-size: .86rem; color: #64748b; margin: 0; }
    .pr-tabs { display: flex; gap: 8px; }
    .pr-tab { padding: 8px 16px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #fff; color: #475569; font-weight: 700; font-size: .82rem; cursor: pointer; font-family: 'Outfit', sans-serif; }
    .pr-tab.active { background: linear-gradient(135deg, #F7DF79, #c9a800); border-color: #c9a800; color: #18181b; }
    .pr-filters { background: #fff; border: 1.5px solid #e9e0c0; border-radius: 16px; padding: 14px 16px; display: grid; grid-template-columns: 1.5fr 1fr 1fr 1fr auto; gap: 10px; align-items: end; margin-bottom: 18px; }
    @media(max-width: 860px) { .pr-filters { grid-template-columns: 1fr 1fr; } }
    .pr-f-label { display: block; font-size: .72rem; font-weight: 700; color: #64748b; margin-bottom: 4px; text-transform: uppercase; }
    .pr-input, .pr-select { width: 100%; padding: 9px 11px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-family: 'Outfit', sans-serif; font-size: .84rem; background: #fff; box-sizing: border-box; }
    .pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; }
    .pr-card { background: #fff; border: 1.5px solid #e9e0c0; border-radius: 16px; padding: 16px; box-shadow: 0 2px 10px rgba(199, 168, 0, .08); display: flex; flex-direction: column; gap: 10px; transition: .18s; text-decoration: none; color: inherit; }
    .pr-card.clickable:hover { border-color: #c9a800; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(199, 168, 0, .16); }
    .pr-card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
    .pr-code { font-size: .74rem; font-weight: 800; color: #a07800; background: #FBEFBC; padding: 2px 9px; border-radius: 99px; }
    .pr-status-pending { font-size: .72rem; font-weight: 800; color: #b45309; background: #fef3c7; padding: 3px 9px; border-radius: 99px; }
    .pr-status-paid { font-size: .72rem; font-weight: 800; color: #15803d; background: #dcfce7; padding: 3px 9px; border-radius: 99px; }
    .pr-cust-name { font-size: 1rem; font-weight: 800; color: #0f172a; margin-top: 4px; }
    .pr-services { border-top: 1px dashed #f0e8b0; border-bottom: 1px dashed #f0e8b0; padding: 8px 0; display: flex; flex-direction: column; gap: 4px; font-size: .82rem; color: #334155; }
    .pr-service-row { display: flex; justify-content: space-between; gap: 8px; }
    .pr-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; font-size: .76rem; color: #64748b; }
    .pr-meta strong { color: #1e293b; }
    .pr-foot { display: flex; align-items: center; justify-content: space-between; padding-top: 4px; }
    .pr-total { font-size: 1.05rem; font-weight: 800; color: #0f172a; }
    .pr-cta { font-size: .8rem; font-weight: 800; color: #a07800; }
    .pr-empty { grid-column: 1 / -1; background: #fff; border: 1.5px dashed #e2e8f0; border-radius: 16px; padding: 48px 20px; text-align: center; color: #94a3b8; font-size: .9rem; }
</style>

<div class="pr-wrap">
    <div class="pr-head">
        <div>
            <h1 class="pr-title">POS Review</h1>
            <p class="pr-sub">Click a pending entry to open Payment with customer &amp; services pre-filled. Auto-updates every 5s.</p>
        </div>
        <div class="pr-tabs">
            <button type="button" class="pr-tab active" data-status="pending_payment">Pending Payment</button>
            <button type="button" class="pr-tab" data-status="paid">Paid History</button>
        </div>
    </div>

    <div class="pr-filters">
        <div>
            <label class="pr-f-label" for="pr-search">Customer Code / Name</label>
            <input type="text" id="pr-search" class="pr-input" placeholder="Search #code, customer, employee...">
        </div>
        <div>
            <label class="pr-f-label" for="pr-date">Date</label>
            <input type="date" id="pr-date" class="pr-input">
        </div>
        <div>
            <label class="pr-f-label" for="pr-employee">Employee</label>
            <select id="pr-employee" class="pr-select">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="pr-f-label" for="pr-place">Place</label>
            <select id="pr-place" class="pr-select">
                <option value="">All Places</option>
                @foreach($places as $pl)
                    <option value="{{ $pl->id }}">{{ $pl->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" id="pr-clear-filters" class="pr-tab" style="height:39px;">Reset</button>
    </div>

    <div id="pr-cards-grid" class="pr-grid">
        @forelse($orders as $order)
            <a href="{{ $order['status'] === 'pending_payment' ? $order['payment_url'] : 'javascript:void(0)' }}"
               class="pr-card {{ $order['status'] === 'pending_payment' ? 'clickable' : '' }}">
                <div class="pr-card-top">
                    <div>
                        <span class="pr-code">{{ $order['customer_code'] }}</span>
                        <div class="pr-cust-name">{{ $order['customer_name'] }}</div>
                    </div>
                    <span class="{{ $order['status'] === 'paid' ? 'pr-status-paid' : 'pr-status-pending' }}">
                        {{ $order['status'] === 'paid' ? 'Paid' : 'Pending Payment' }}
                    </span>
                </div>
                <div class="pr-services">
                    @foreach($order['items'] as $item)
                        <div class="pr-service-row">
                            <span>{{ $item['name'] }} &times; {{ $item['qty'] }}</span>
                            <span>PKR {{ number_format($item['sub'], 0) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="pr-meta">
                    <div>Place: <strong>{{ $order['place_name'] }}</strong></div>
                    <div>By: <strong>{{ $order['employee_name'] }}</strong></div>
                    <div>Time: <strong>{{ $order['time_label'] }}</strong></div>
                    <div>Date: <strong>{{ $order['date_label'] }}</strong></div>
                </div>
                <div class="pr-foot">
                    <span class="pr-total">PKR {{ number_format($order['total_amount'], 0) }}</span>
                    @if($order['status'] === 'pending_payment')
                        <span class="pr-cta">Take Payment &rarr;</span>
                    @else
                        <span style="font-size:.75rem;color:#15803d;font-weight:700;">{{ $order['invoice_no'] ?? 'Paid' }}</span>
                    @endif
                </div>
            </a>
        @empty
            <div class="pr-empty">No pending POS entries right now.</div>
        @endforelse
    </div>
</div>

<script>
(function () {
    const grid = document.getElementById('pr-cards-grid');
    const searchEl = document.getElementById('pr-search');
    const dateEl = document.getElementById('pr-date');
    const empEl = document.getElementById('pr-employee');
    const placeEl = document.getElementById('pr-place');
    const resetBtn = document.getElementById('pr-clear-filters');
    const tabs = document.querySelectorAll('.pr-tab[data-status]');
    let currentStatus = 'pending_payment';

    function renderCards(orders) {
        if (!orders || orders.length === 0) {
            grid.innerHTML = `<div class="pr-empty">${currentStatus === 'paid' ? 'No paid entries found.' : 'No pending POS entries right now.'}</div>`;
            return;
        }
        grid.replaceChildren();
        orders.forEach(function (order) {
            const isPending = order.status === 'pending_payment';
            const card = document.createElement(isPending ? 'a' : 'div');
            if (isPending) card.href = order.payment_url;
            card.className = 'pr-card' + (isPending ? ' clickable' : '');

            const top = document.createElement('div');
            top.className = 'pr-card-top';
            const left = document.createElement('div');
            const code = document.createElement('span');
            code.className = 'pr-code';
            code.textContent = order.customer_code;
            const cust = document.createElement('div');
            cust.className = 'pr-cust-name';
            cust.textContent = order.customer_name;
            left.appendChild(code);
            left.appendChild(cust);

            const badge = document.createElement('span');
            badge.className = isPending ? 'pr-status-pending' : 'pr-status-paid';
            badge.textContent = isPending ? 'Pending Payment' : 'Paid';
            top.appendChild(left);
            top.appendChild(badge);

            const services = document.createElement('div');
            services.className = 'pr-services';
            (order.items || []).forEach(function (it) {
                const row = document.createElement('div');
                row.className = 'pr-service-row';
                const n = document.createElement('span');
                n.textContent = `${it.name} × ${it.qty}`;
                const s = document.createElement('span');
                s.textContent = `PKR ${Number(it.sub || 0).toLocaleString()}`;
                row.appendChild(n);
                row.appendChild(s);
                services.appendChild(row);
            });

            const meta = document.createElement('div');
            meta.className = 'pr-meta';
            meta.innerHTML =
                `<div>Place: <strong></strong></div>` +
                `<div>By: <strong></strong></div>` +
                `<div>Time: <strong></strong></div>` +
                `<div>Date: <strong></strong></div>`;
            const strongs = meta.querySelectorAll('strong');
            strongs[0].textContent = order.place_name || '—';
            strongs[1].textContent = order.employee_name || '—';
            strongs[2].textContent = order.time_label || '—';
            strongs[3].textContent = order.date_label || '—';

            const foot = document.createElement('div');
            foot.className = 'pr-foot';
            const total = document.createElement('span');
            total.className = 'pr-total';
            total.textContent = `PKR ${Number(order.total_amount || 0).toLocaleString()}`;
            const cta = document.createElement('span');
            if (isPending) {
                cta.className = 'pr-cta';
                cta.textContent = 'Take Payment →';
            } else {
                cta.style.cssText = 'font-size:.75rem;color:#15803d;font-weight:700;';
                cta.textContent = order.invoice_no || 'Paid';
            }
            foot.appendChild(total);
            foot.appendChild(cta);

            card.appendChild(top);
            card.appendChild(services);
            card.appendChild(meta);
            card.appendChild(foot);
            grid.appendChild(card);
        });
    }

    async function fetchFeed() {
        const params = new URLSearchParams({
            status: currentStatus,
            q: searchEl.value.trim(),
            date: dateEl.value,
            staff_id: empEl.value,
            place_id: placeEl.value,
        });

        try {
            const res = await fetch(`{{ route('pos-review.feed') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                renderCards(data.orders);
            }
        } catch (e) {}
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            currentStatus = this.dataset.status;
            fetchFeed();
        });
    });

    [searchEl, dateEl, empEl, placeEl].forEach(el => {
        el.addEventListener('input', fetchFeed);
        el.addEventListener('change', fetchFeed);
    });

    resetBtn.addEventListener('click', function () {
        searchEl.value = '';
        dateEl.value = '';
        empEl.value = '';
        placeEl.value = '';
        fetchFeed();
    });

    setInterval(fetchFeed, 5000);
})();
</script>
@endsection
