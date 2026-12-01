# Crypto Investment Tracker (Nextcloud app)

A Nextcloud port of the standalone WinForms crypto tracker. Track your crypto
investments across multiple portfolios with live prices from Binance, scoped
per Nextcloud user.

## Features

- Multiple portfolios (tabs) — e.g. by month, strategy, or account
- Add coins with invested amount + buy price; the app calculates amount,
  current value, and profit/loss
- Live prices from Binance USDT pairs, refreshed every 30 seconds
- Per-user data stored in Nextcloud's database (each user only sees their own
  portfolios)
- Prices fetched server-side and cached (so all users share the cache and the
  Binance API isn't hit for every page poll)

## Installation

This app is not published on the Nextcloud App Store. Install it manually:

1. Copy the `cryptoinvestmenttracker/` folder into your Nextcloud `apps/`
   directory (or, on most installs, `apps-custom/`):

   ```
   /var/www/nextcloud/apps/cryptoinvestmenttracker/
   ```

2. Make sure the folder is owned by your web server user (commonly
   `www-data`):

   ```
   chown -R www-data:www-data /var/www/nextcloud/apps/cryptoinvestmenttracker
   ```

3. Enable the app:

   - In the web UI: **Apps → Disabled apps → Crypto Investment Tracker → Enable**, or
   - From the CLI:
     ```
     sudo -u www-data php /var/www/nextcloud/occ app:enable cryptoinvestmenttracker
     ```

4. The migration creates two tables on first enable:
   `oc_cit_portfolios`, `oc_cit_holdings`.

5. Open the app from the top navigation bar (it has a crypto-coin icon).

## Usage

- Click **Add Tab** to create a portfolio (e.g. "August 2026")
- Type a coin symbol (e.g. `BTC`, `ETH`, `SOL`), the dollar amount you
  invested, and the buy price, then click **Add**
- Coin symbols must match Binance USDT pairs — use `BTC`, not `Bitcoin`
- Prices auto-refresh every 30s; click **Update Prices** to refresh
  immediately
- Edit any value inline and tab/enter to save
- Click **Remove** on a row to delete it; **Delete Tab** to remove a whole
  portfolio

## Requirements

- Nextcloud 28–33
- PHP 8.1+
- Outbound HTTPS access to `api.binance.com` from the Nextcloud server

## Data model

```
cit_portfolios (id, user_id, name, created_at)
cit_holdings   (id, portfolio_id, coin, invested, buy_price)
```

Calculated fields (amount, current price, current value, profit/loss) are
derived in the frontend from the latest price snapshot — they are not stored.

## Privacy

- Portfolio data lives in your Nextcloud database — nothing leaves your
  server except the price request to `api.binance.com`
- The price request is only the list of symbols the active user is tracking;
  no user identifier is sent
- Binance responses are cached on the Nextcloud server for 20 seconds, so
  many tabs/users share a single upstream call

## Project layout

```
appinfo/
  info.xml       app manifest (id, navigation, version range)
  routes.php     route definitions
lib/
  AppInfo/Application.php
  Controller/   PageController, PortfolioController, HoldingController, PriceController
  Db/           Portfolio, PortfolioMapper, Holding, HoldingMapper
  Migration/    Version1000Date20260606000000.php
  Service/      BinanceService.php
templates/main.php   page shell
js/main.js           vanilla JS frontend (no build step required)
css/main.css         styles
img/app.svg          navigation icon
```

No `npm` / `webpack` toolchain — drop into `apps/` and enable.
