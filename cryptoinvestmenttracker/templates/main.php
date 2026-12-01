<?php
/** @var \OCP\IURLGenerator $urlGenerator */
?>
<div id="cit-app">
    <header class="cit-header">
        <h1>Crypto Investment Tracker</h1>
    </header>

    <section class="cit-totals-grid">
        <div class="cit-totals-card">
            <h2>This portfolio</h2>
            <div class="cit-totals">
                <div><span class="cit-label">Invested</span><span id="cit-total-invested">$0.00</span></div>
                <div><span class="cit-label">Current Value</span><span id="cit-total-value">$0.00</span></div>
                <div><span class="cit-label">Profit/Loss</span><span id="cit-total-pl">$0.00</span></div>
            </div>
        </div>
        <div class="cit-totals-card cit-totals-all">
            <h2>All time (every portfolio)</h2>
            <div class="cit-totals">
                <div><span class="cit-label">Invested</span><span id="cit-all-invested">$0.00</span></div>
                <div><span class="cit-label">Current Value</span><span id="cit-all-value">$0.00</span></div>
                <div><span class="cit-label">Profit/Loss</span><span id="cit-all-pl">$0.00</span></div>
            </div>
        </div>
    </section>

    <nav class="cit-tabs" id="cit-tabs" aria-label="Portfolios"></nav>

    <section class="cit-actions">
        <button id="cit-add-tab" type="button">Add Tab</button>
        <button id="cit-delete-tab" type="button">Delete Tab</button>
        <button id="cit-refresh" type="button">Update Prices</button>
        <button id="cit-import" type="button" title="Import a Binance Spot Order History CSV. Trades are grouped into monthly portfolios (YYYY-MM).">Import Binance CSV</button>
        <input type="file" id="cit-import-file" accept=".csv,text/csv" style="display:none" />
        <span id="cit-status" class="cit-status"></span>
    </section>

    <section class="cit-table-wrap">
        <table class="cit-table" id="cit-table">
            <thead>
                <tr>
                    <th>Coin</th>
                    <th>Invested ($)</th>
                    <th>Buy Price ($)</th>
                    <th>Amount</th>
                    <th>Current Price ($)</th>
                    <th>Current Value ($)</th>
                    <th>Profit/Loss (%)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="cit-tbody"></tbody>
            <tfoot>
                <tr class="cit-new-row">
                    <td data-label="Coin"><input type="text" id="cit-new-coin" placeholder="BTC" /></td>
                    <td data-label="Invested ($)"><input type="number" id="cit-new-invested" step="0.01" min="0" placeholder="0.00" /></td>
                    <td data-label="Buy Price ($)"><input type="number" id="cit-new-buyprice" step="0.0001" min="0" placeholder="0.0000" /></td>
                    <td colspan="4"></td>
                    <td data-label=""><button id="cit-add-row" type="button">Add</button></td>
                </tr>
            </tfoot>
        </table>
    </section>
</div>
