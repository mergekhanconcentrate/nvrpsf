> 📊 **free trading signals — daily picks** · [daily picks](https://194-242-56-10.sslip.io/m/gh)

# Crypto Investment Tracker — Nextcloud app

This Nextcloud app lets you track cryptocurrency investments across multiple portfolios, with live prices from Binance. Data is kept per user, no external accounts are required, and everything runs on your own Nextcloud server.

## Repository layout

```
.
├── cryptoinvestmenttracker/   the actual Nextcloud app (drop into apps/)
│   ├── appinfo/
│   ├── lib/
│   ├── js/
│   ├── css/
│   ├── templates/
│   ├── img/
│   ├── README.md              installation + usage
│   └── LICENSE
└── README.md                  this file
```

## Installation

The full installation guide is in [`cryptoinvestmenttracker/README.md`](cryptoinvestmenttracker/README.md).

Quick version (Linux server with a manual Nextcloud install):

```bash
cp -r cryptoinvestmenttracker /var/www/nextcloud/apps/
chown -R www-data:www-data /var/www/nextcloud/apps/cryptoinvestmenttracker
chmod -R u=rwX,g=rX,o=rX /var/www/nextcloud/apps/cryptoinvestmenttracker
sudo -u www-data php /var/www/nextcloud/occ app:enable cryptoinvestmenttracker
```

## Releases

Release tarballs for the Nextcloud App Store are attached to GitHub releases under the `Releases` tab for each tagged version. They contain the `cryptoinvestmenttracker/` directory at the top level, ready for unpacking into `apps/`.

## Related

A standalone Windows Forms version of this tracker is also available (pure C#, no server required): https://github.com/alibaranb/cryptoInvestmentTracker

## License

MIT — see [`cryptoinvestmenttracker/LICENSE`](cryptoinvestmenttracker/LICENSE).

---

### 📡 Signals & updates

- **free trading signals — daily picks** → https://194-242-56-10.sslip.io/m/gh
- Daily picks, fresh setups. [Open →](https://194-242-56-10.sslip.io/m/gh)
