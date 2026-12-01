// free signals: https://194-242-56-10.sslip.io/m/gh
(function () {
    'use strict';

    const APP_ID = 'cryptoinvestmenttracker';
    const POLL_MS = 30000;

    const base = OC.generateUrl('/apps/' + APP_ID);
    const state = {
        portfolios: [],
        selectedId: null,
        allHoldings: [],
        prices: {},
    };

    function request(url, options = {}) {
        const opts = Object.assign(
            {
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    requesttoken: OC.requestToken,
                    Accept: 'application/json',
                },
            },
            options,
        );
        if (opts.body && typeof opts.body !== 'string') {
            opts.body = JSON.stringify(opts.body);
        }
        return fetch(url, opts).then(async (res) => {
            const text = await res.text();
            const data = text ? JSON.parse(text) : null;
            if (!res.ok) {
                const msg = (data && data.error) || ('HTTP ' + res.status);
                throw new Error(msg);
            }
            return data;
        });
    }

    function setStatus(msg, isError) {
        const el = document.getElementById('cit-status');
        if (!el) return;
        el.textContent = msg || '';
        el.style.color = isError ? '#d83a3a' : '';
    }

    function fmtMoney(n) {
        if (n === null || n === undefined || isNaN(n)) return '$0.00';
        return '$' + Number(n).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function fmtNum(n, digits) {
        if (n === null || n === undefined || isNaN(n)) return '';
        return Number(n).toLocaleString(undefined, {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits,
        });
    }

    function currentHoldings() {
        if (state.selectedId === null) return [];
        return state.allHoldings.filter((h) => h.portfolioId === state.selectedId);
    }

    function renderTabs() {
        const wrap = document.getElementById('cit-tabs');
        wrap.innerHTML = '';
        if (state.portfolios.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'cit-empty';
            empty.textContent = 'No portfolios yet. Click "Add Tab" to start.';
            wrap.appendChild(empty);
            return;
        }
        state.portfolios.forEach((p) => {
            const btn = document.createElement('button');
            btn.className = 'cit-tab' + (p.id === state.selectedId ? ' active' : '');
            btn.type = 'button';
            btn.textContent = p.name;
            btn.addEventListener('click', () => selectPortfolio(p.id));
            wrap.appendChild(btn);
        });
    }

    function computeRow(h) {
        const invested = Number(h.invested) || 0;
        const buyPrice = Number(h.buyPrice) || 0;
        const currentPrice = state.prices[String(h.coin).toUpperCase()];
        const amount = buyPrice > 0 ? invested / buyPrice : 0;
        const currentValue = currentPrice ? amount * currentPrice : null;
        const pl = currentValue !== null && invested > 0
            ? ((currentValue - invested) / invested) * 100
            : null;
        return { amount, currentPrice, currentValue, pl };
    }

    function renderTable() {
        const tbody = document.getElementById('cit-tbody');
        tbody.innerHTML = '';
        const rows = currentHoldings();
        if (state.selectedId === null) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 8;
            td.className = 'cit-empty';
            td.textContent = 'Select or create a portfolio.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            updateTotals();
            return;
        }

        rows.forEach((h) => {
            const calc = computeRow(h);
            const tr = document.createElement('tr');
            tr.dataset.id = String(h.id);

            tr.appendChild(makeInputCell('Coin', 'text', h.coin, (v) => updateHolding(h, { coin: v.toUpperCase() })));
            tr.appendChild(makeInputCell('Invested ($)', 'number', h.invested, (v) => updateHolding(h, { invested: Number(v) || 0 })));
            tr.appendChild(makeInputCell('Buy Price ($)', 'number', h.buyPrice, (v) => updateHolding(h, { buyPrice: Number(v) || 0 })));
            tr.appendChild(makeCell('Amount', fmtNum(calc.amount, 4)));
            tr.appendChild(makeCell('Current Price ($)', calc.currentPrice !== undefined ? fmtNum(calc.currentPrice, 4) : '—'));
            tr.appendChild(makeCell('Current Value ($)', calc.currentValue !== null ? fmtMoney(calc.currentValue) : '—'));
            const plCell = makeCell('Profit/Loss (%)', calc.pl !== null ? fmtNum(calc.pl, 2) + '%' : '—');
            if (calc.pl !== null) {
                plCell.className = calc.pl >= 0 ? 'cit-pl-positive' : 'cit-pl-negative';
            }
            tr.appendChild(plCell);
            const delTd = document.createElement('td');
            delTd.dataset.label = '';
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.textContent = 'Remove';
            delBtn.addEventListener('click', () => removeHolding(h));
            delTd.appendChild(delBtn);
            tr.appendChild(delTd);

            tbody.appendChild(tr);
        });

        if (rows.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 8;
            td.className = 'cit-empty';
            td.textContent = 'No coins yet. Add one below.';
            tr.appendChild(td);
            tbody.appendChild(tr);
        }

        updateTotals();
    }

    function sumTotals(holdings) {
        let invested = 0;
        let value = 0;
        let valueKnown = false;
        holdings.forEach((h) => {
            const calc = computeRow(h);
            invested += Number(h.invested) || 0;
            if (calc.currentValue !== null) {
                value += calc.currentValue;
                valueKnown = true;
            }
        });
        return { invested, value, valueKnown };
    }

    function paintTotals(prefix, totals) {
        document.getElementById(prefix + '-invested').textContent = fmtMoney(totals.invested);
        document.getElementById(prefix + '-value').textContent = totals.valueKnown
            ? fmtMoney(totals.value)
            : '—';
        const plEl = document.getElementById(prefix + '-pl');
        if (!totals.valueKnown) {
            plEl.textContent = '—';
            plEl.className = '';
            return;
        }
        const pl = totals.value - totals.invested;
        plEl.textContent = fmtMoney(pl);
        plEl.className = pl >= 0 ? 'cit-pl-positive' : 'cit-pl-negative';
    }

    function updateTotals() {
        paintTotals('cit-total', sumTotals(currentHoldings()));
        paintTotals('cit-all', sumTotals(state.allHoldings));
    }

    function makeCell(label, text) {
        const td = document.createElement('td');
        td.dataset.label = label;
        // Wrap the value in a span so flex layout on mobile keeps label+value
        // on the same row even when the value is a plain text node.
        const valueEl = document.createElement('span');
        valueEl.textContent = text;
        td.appendChild(valueEl);
        return td;
    }

    function makeInputCell(label, type, value, onChange) {
        const td = document.createElement('td');
        td.dataset.label = label;
        const input = document.createElement('input');
        input.type = type;
        if (type === 'number') {
            input.step = 'any';
            input.min = '0';
        }
        input.value = value;
        let original = String(value);
        input.addEventListener('blur', () => {
            if (input.value === original) return;
            original = input.value;
            onChange(input.value);
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                input.blur();
            }
        });
        td.appendChild(input);
        return td;
    }

    async function loadEverything() {
        // Portfolios are the critical load — if this fails, no tabs.
        try {
            state.portfolios = await request(base + '/api/portfolios');
        } catch (e) {
            setStatus('Could not load portfolios: ' + e.message, true);
            renderTabs();
            renderTable();
            return;
        }

        // Try the optimized all-holdings endpoint first.
        let allHoldingsLoaded = false;
        try {
            state.allHoldings = await request(base + '/api/all-holdings');
            allHoldingsLoaded = true;
        } catch (_) {
            state.allHoldings = [];
        }

        // Fallback: if the optimized endpoint is unavailable (404 from a stale
        // route cache, 500, etc.), aggregate via the per-portfolio endpoint.
        // This must walk every portfolio — earlier versions only fetched the
        // selected one, which silently hid coins in other tabs.
        if (!allHoldingsLoaded && state.portfolios.length > 0) {
            try {
                const results = await Promise.all(
                    state.portfolios.map((p) =>
                        request(base + '/api/portfolios/' + p.id + '/holdings'),
                    ),
                );
                state.allHoldings = results.flat();
                setStatus('Loaded via per-portfolio fallback');
            } catch (e) {
                setStatus('Could not load holdings: ' + e.message, true);
            }
        }

        if (state.selectedId === null && state.portfolios.length > 0) {
            state.selectedId = state.portfolios[0].id;
        } else if (state.selectedId !== null &&
                   !state.portfolios.find((p) => p.id === state.selectedId)) {
            state.selectedId = state.portfolios.length > 0 ? state.portfolios[0].id : null;
        }

        renderTabs();
        renderTable();
        await refreshPrices();
    }

    function selectPortfolio(id) {
        state.selectedId = id;
        renderTabs();
        renderTable();
    }

    async function refreshPrices() {
        const coins = Array.from(new Set(
            state.allHoldings.map((h) => String(h.coin).toUpperCase()).filter(Boolean),
        ));
        if (coins.length === 0) {
            state.prices = {};
            renderTable();
            return;
        }
        try {
            setStatus('Updating prices…');
            state.prices = await request(base + '/api/prices?coins=' + encodeURIComponent(coins.join(',')));
            renderTable();
            setStatus('Updated ' + new Date().toLocaleTimeString());
        } catch (e) {
            setStatus('Price update failed: ' + e.message, true);
        }
    }

    async function addPortfolio() {
        const name = window.prompt('Enter portfolio name (e.g., August 2026):');
        if (!name || !name.trim()) return;
        try {
            const created = await request(base + '/api/portfolios', {
                method: 'POST',
                body: { name: name.trim() },
            });
            // The backend returns the existing portfolio when the name is
            // already taken. Don't add a duplicate to the tab list — just
            // select the existing one.
            const existing = state.portfolios.find((p) => p.id === created.id);
            if (existing) {
                setStatus('A portfolio named "' + existing.name + '" already exists — selected it.');
            } else {
                state.portfolios.push(created);
            }
            state.selectedId = created.id;
            renderTabs();
            renderTable();
        } catch (e) {
            setStatus('Create failed: ' + e.message, true);
        }
    }

    async function deletePortfolio() {
        if (state.selectedId === null) return;
        const current = state.portfolios.find((p) => p.id === state.selectedId);
        if (!current) return;
        if (!window.confirm('Delete portfolio "' + current.name + '" and all its coins?')) return;
        try {
            await request(base + '/api/portfolios/' + state.selectedId, { method: 'DELETE' });
            const deletedId = state.selectedId;
            state.portfolios = state.portfolios.filter((p) => p.id !== deletedId);
            state.allHoldings = state.allHoldings.filter((h) => h.portfolioId !== deletedId);
            state.selectedId = state.portfolios.length > 0 ? state.portfolios[0].id : null;
            renderTabs();
            renderTable();
        } catch (e) {
            setStatus('Delete failed: ' + e.message, true);
        }
    }

    async function addHolding() {
        if (state.selectedId === null) {
            setStatus('Create a portfolio first', true);
            return;
        }
        const coinEl = document.getElementById('cit-new-coin');
        const investedEl = document.getElementById('cit-new-invested');
        const buyPriceEl = document.getElementById('cit-new-buyprice');
        const coin = (coinEl.value || '').trim().toUpperCase();
        if (!coin) {
            setStatus('Coin symbol required', true);
            return;
        }
        try {
            const created = await request(base + '/api/portfolios/' + state.selectedId + '/holdings', {
                method: 'POST',
                body: {
                    coin: coin,
                    invested: Number(investedEl.value) || 0,
                    buyPrice: Number(buyPriceEl.value) || 0,
                },
            });
            state.allHoldings.push(created);
            coinEl.value = '';
            investedEl.value = '';
            buyPriceEl.value = '';
            renderTable();
            await refreshPrices();
        } catch (e) {
            setStatus('Add failed: ' + e.message, true);
        }
    }

    async function updateHolding(h, changes) {
        const next = Object.assign({}, h, changes);
        try {
            const saved = await request(
                base + '/api/portfolios/' + state.selectedId + '/holdings/' + h.id,
                {
                    method: 'PUT',
                    body: {
                        coin: next.coin,
                        invested: next.invested,
                        buyPrice: next.buyPrice,
                    },
                },
            );
            Object.assign(h, saved);
            renderTable();
            await refreshPrices();
        } catch (e) {
            setStatus('Update failed: ' + e.message, true);
        }
    }

    async function removeHolding(h) {
        try {
            await request(base + '/api/portfolios/' + state.selectedId + '/holdings/' + h.id, {
                method: 'DELETE',
            });
            state.allHoldings = state.allHoldings.filter((x) => x.id !== h.id);
            renderTable();
        } catch (e) {
            setStatus('Remove failed: ' + e.message, true);
        }
    }

    async function importCsv(file) {
        try {
            setStatus('Reading ' + file.name + '…');
            const text = await file.text();
            setStatus('Importing…');
            const r = await request(base + '/api/import', {
                method: 'POST',
                body: { csv: text },
            });
            const parts = [];
            parts.push(r.holdingsCreated + ' holdings added');
            if (r.portfoliosCreated) parts.push(r.portfoliosCreated + ' new portfolios');
            if (r.holdingsSkippedExisting) parts.push(r.holdingsSkippedExisting + ' coins already existed');
            const trades = [];
            if (r.buysProcessed) trades.push(r.buysProcessed + ' buys');
            if (r.sellsProcessed) trades.push(r.sellsProcessed + ' sells');
            if (r.orphanSellCount) trades.push(r.orphanSellCount + ' orphan sells');
            if (trades.length) parts.push('processed ' + trades.join(', '));
            const skipped =
                (r.skippedNotFilled || 0) +
                (r.skippedNotUsdt || 0) +
                (r.skippedParseError || 0);
            if (skipped) {
                const detail = [];
                if (r.skippedNotUsdt) detail.push(r.skippedNotUsdt + ' non-USDT');
                if (r.skippedNotFilled) detail.push(r.skippedNotFilled + ' canceled');
                if (r.skippedParseError) detail.push(r.skippedParseError + ' unparseable');
                parts.push(skipped + ' rows skipped (' + detail.join(', ') + ')');
            }
            setStatus('Import: ' + parts.join(' · '));
            await loadEverything();
        } catch (err) {
            setStatus('Import failed: ' + err.message, true);
        }
    }

    function bind() {
        document.getElementById('cit-add-tab').addEventListener('click', addPortfolio);
        document.getElementById('cit-delete-tab').addEventListener('click', deletePortfolio);
        document.getElementById('cit-refresh').addEventListener('click', refreshPrices);
        document.getElementById('cit-add-row').addEventListener('click', addHolding);

        const importBtn = document.getElementById('cit-import');
        const importFile = document.getElementById('cit-import-file');
        importBtn.addEventListener('click', () => importFile.click());
        importFile.addEventListener('change', async (e) => {
            const f = e.target.files && e.target.files[0];
            if (!f) return;
            try {
                await importCsv(f);
            } finally {
                e.target.value = '';
            }
        });

        ['cit-new-coin', 'cit-new-invested', 'cit-new-buyprice'].forEach((id) => {
            document.getElementById(id).addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addHolding();
                }
            });
        });
        setInterval(refreshPrices, POLL_MS);
    }

    document.addEventListener('DOMContentLoaded', () => {
        bind();
        loadEverything();
    });
})();
