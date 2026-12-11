@extends('layouts.app')
@section('title', 'POS Review')

@section('content')
<style>
    .pr-wrap { max-width: 780px; margin: 0 auto; }
    .pr-header { margin-bottom: 24px; }
    .pr-title { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    .pr-sub { font-size: .88rem; color: #64748b; margin: 0; }
    .pr-card { background: #fff; border: 1.5px solid #e9e0c0; border-radius: 18px; padding: 22px; box-shadow: 0 2px 12px rgba(199, 168, 0, .08); margin-bottom: 18px; }
    .pr-search-row { display: flex; gap: 10px; align-items: center; }
    .pr-input { flex: 1; padding: 12px 15px; border: 1.5px solid #e2e8f0; border-radius: 11px; font-family: 'Outfit', sans-serif; font-size: .95rem; outline: none; }
    .pr-input:focus { border-color: #c9a800; box-shadow: 0 0 0 3px rgba(199, 168, 0, .14); }
    .pr-btn { padding: 12px 22px; background: linear-gradient(135deg, #F7DF79, #c9a800); border: none; border-radius: 11px; color: #18181b; font-weight: 700; cursor: pointer; font-family: 'Outfit', sans-serif; font-size: .9rem; }
    .pr-list { display: flex; flex-direction: column; gap: 10px; margin-top: 16px; }
    .pr-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border: 1.5px solid #f0e8b0; border-radius: 12px; background: #fffdf5; text-decoration: none; color: inherit; transition: .18s; }
    .pr-item:hover { border-color: #c9a800; background: #fef9db; transform: translateY(-1px); }
    .pr-code { font-size: .78rem; font-weight: 800; color: #a07800; background: #FBEFBC; padding: 3px 9px; border-radius: 99px; }
    .pr-name { font-size: .96rem; font-weight: 700; color: #0f172a; }
    .pr-meta { font-size: .78rem; color: #64748b; }
    .pr-empty { text-align: center; padding: 28px; color: #94a3b8; font-size: .88rem; }
</style>

<div class="pr-wrap">
    <div class="pr-header">
        <h1 class="pr-title">POS Review</h1>
        <p class="pr-sub">Enter a customer code (or name/phone) and click the customer to open their payment page.</p>
    </div>

    <div class="pr-card">
        <div class="pr-search-row">
            <input type="text" id="posReviewCodeInput" class="pr-input" placeholder="Enter customer code (e.g. 12) or name..." autofocus>
            <button type="button" id="posReviewSearchBtn" class="pr-btn">Search</button>
        </div>

        <div id="posReviewResults" class="pr-list">
            @forelse($recentCustomers as $cust)
                <a href="{{ route('pos-review.payment', $cust->id) }}" class="pr-item">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span class="pr-code">#{{ $cust->id }}</span>
                        <div>
                            <div class="pr-name">{{ $cust->name }}</div>
                            <div class="pr-meta">{{ $cust->phone ?: 'No phone' }}</div>
                        </div>
                    </div>
                    <span style="font-size:.82rem;font-weight:700;color:#a07800;">Open Payment &rarr;</span>
                </a>
            @empty
                <div class="pr-empty">No eligible customers found.</div>
            @endforelse
        </div>
    </div>
</div>

<script>
(function () {
    const input = document.getElementById('posReviewCodeInput');
    const btn = document.getElementById('posReviewSearchBtn');
    const resultsEl = document.getElementById('posReviewResults');
    if (!input || !btn || !resultsEl) return;

    const initialHtml = resultsEl.innerHTML;
    let debounceTimer = null;

    function renderResults(customers) {
        if (!customers || customers.length === 0) {
            resultsEl.innerHTML = '<div class="pr-empty">No matching customer found.</div>';
            return;
        }
        resultsEl.replaceChildren();
        customers.forEach(function (cust) {
            const link = document.createElement('a');
            link.href = cust.payment_url;
            link.className = 'pr-item';

            const left = document.createElement('div');
            left.style.cssText = 'display:flex;align-items:center;gap:12px;';

            const codeBadge = document.createElement('span');
            codeBadge.className = 'pr-code';
            codeBadge.textContent = cust.code || ('#' + cust.id);

            const info = document.createElement('div');
            const nameEl = document.createElement('div');
            nameEl.className = 'pr-name';
            nameEl.textContent = cust.name || 'Customer';
            const metaEl = document.createElement('div');
            metaEl.className = 'pr-meta';
            metaEl.textContent = cust.phone || 'No phone';
            info.appendChild(nameEl);
            info.appendChild(metaEl);

            left.appendChild(codeBadge);
            left.appendChild(info);

            const action = document.createElement('span');
            action.style.cssText = 'font-size:.82rem;font-weight:700;color:#a07800;';
            action.textContent = 'Open Payment →';

            link.appendChild(left);
            link.appendChild(action);
            resultsEl.appendChild(link);
        });
    }

    async function runSearch() {
        const query = input.value.trim();
        if (!query) {
            resultsEl.innerHTML = initialHtml;
            return;
        }

        try {
            const res = await fetch(`{{ route('pos-review.search') }}?code=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                renderResults(data.customers);
            }
        } catch (e) {
            resultsEl.innerHTML = '<div class="pr-empty">Error searching customers.</div>';
        }
    }

    btn.addEventListener('click', runSearch);
    input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runSearch, 250);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            runSearch();
        }
    });
})();
</script>
@endsection

