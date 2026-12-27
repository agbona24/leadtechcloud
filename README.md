# Lead Tech Cloud

A hosting and domain store connected to the ResellersPanel API. Customers search for a domain, choose a hosting plan or a server, and pay through ResellersPanel's billing. It replaces the ready-made ResellersPanel store, with the same plans, prices, free trial and server locations.

Built with Laravel 13. Needs PHP 8.3 or newer and Composer. There is no JavaScript build step.

## Run it

```sh
composer run setup
php artisan serve
```

It starts in demo mode, with a December 2026 copy of the store's plans and some of its domains. No login is needed. Once connected, everything comes live from ResellersPanel.

## Connect your ResellersPanel store

Edit `.env` on the server. Never commit it or paste the password into a chat.

| Setting | Value |
| --- | --- |
| `RESELLERSPANEL_DEMO` | `false` |
| `RESELLERSPANEL_STORE_NAME` | `leadtechcloud` |
| `RESELLERSPANEL_PASSWORD` | Your ResellersPanel password, in single quotes if it has `#` or spaces |
| `RESELLERSPANEL_STORE_ID` | `294407` |
| `STORE_CURRENCY` | `USD`, `EUR`, `GBP`, `AUD` or `CAD` |
| `CUSTOMER_PANEL_URL` | Where customers log in to manage their hosting |
| `ORIGINAL_STORE_URL` | The old store, still used for its contact form. Leave empty to hide the link |

Then check the connection. This places no orders:

```sh
php artisan resellerspanel:check
```

## Upload to Hepsia

No SSH or Composer is needed on the server. Run `bin/package` on your computer to build `dist/leadtechcloud-hepsia.zip`, then:

1. In Hepsia, set PHP to 8.3 or newer.
2. Upload and extract the zip somewhere outside your website folder.
3. Put `leadtechcloud-app` **next to** your domain's folder, never inside it. It holds your password. If the site then says the folder was not found, your host limits PHP to the website folder: move it inside, and check that `https://your-domain/leadtechcloud-app/composer.json` is refused before adding your password.
4. Move everything inside `website-files`, including the hidden `.htaccess`, into your domain's folder. Remove any default `index.html`.
5. Open your domain. If something is missing, the page says what.
6. Edit `leadtechcloud-app/.env` with the settings above. Set `APP_URL` to `https://your-domain` once SSL works.

The zip contains a private key, so don't share it. For later versions run `bin/package --update`, which leaves out your `.env`, orders database and logs. If an update adds a database migration, run `php artisan migrate --force` in `leadtechcloud-app`.

## Go live

1. Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL=https://your-domain`. The domain must be the one registered in your ResellersPanel API settings.
2. If you did not use the Hepsia package, point the web server at the `public/` folder and run `php artisan migrate --force`.
3. Place an order with `RESELLERSPANEL_TEST_MODE=true`. It should reach the 2Checkout demo page.
   Repeat it with a VPS and a dedicated server.
4. Set `RESELLERSPANEL_TEST_MODE=false`, then order one free trial and one domain yourself. Check both in the Reseller Control Panel.
5. If the site sits behind a proxy such as Cloudflare, configure Laravel's trusted proxies in `bootstrap/app.php`. ResellersPanel receives each customer's IP address for fraud checks.

If you run `php artisan config:cache`, run it again after every `.env` change.

## Change what the home page says

`config/store.php` holds the plan names, the recommended plan, the extensions shown first, the "What are you building?" cards and customer reviews. Prices and limits always come from ResellersPanel.

- **Plan names** are only for this site. ResellersPanel's emails and control panel keep the names set there, so rename the plans in the Reseller Control Panel too if you can.
- **Extensions** such as `.ng` and `.com.ng` are already listed first. They appear by themselves once ResellersPanel sells them to you.
- **Reviews** stay hidden until you add one. Add only real ones, with a link to where each was posted.

## How it fits together

- `app/ResellersPanel`: the API client, plus `DemoApi` with the sample data.
- `app/Store/Catalog.php`: plans, prices and domain rules, read from the API.
- `app/Store/Cart.php`: the basket. Prices are looked up again on every page.
- `app/Store/PlaceOrder.php`: sends the order and gets the next page.
- `public/film` and `public/tour`: the two films on the home page as still frames, for the `day` and `night` themes, wide (`d`) and phone (`m`). `public/js/store.js` plays them as the visitor scrolls. The number of frames is set in `data-frames` in `home.blade.php`. The 3D scenes they were rendered from are in `design/film`; `pack.py` turns rendered frames into the site's files.
- Brand colours are the variables at the top of `public/css/store.css` and match harzotech.com: `--brand` is the blue and `--spark` the small red accent. The films and plan pictures have their colours rendered in; after changing them, raise the `?v=` number on the picture addresses.
- `resources/views/pages`: about, control panel, data centers, website migration, support and contact. The guarantee seals are drawn in `resources/views/components/seal.blade.php`.

Things to know:

- The `orders` table records orders accepted by ResellersPanel. The API sends no payment confirmation, so `returned` means the customer came back, **not** that they paid. Use the Reseller Control Panel for paid orders.
- Orders use ResellersPanel's `Trial` sign-up, the default in its own order form. Hosting starts as a free trial and domains are paid for after the order. Never use `Wallet`: it pays for customers' orders from your balance.
- An order holds one plan. VPS and dedicated servers have no trial, so they are paid for in full. Semi-dedicated plans start with a trial.
- A server's password is asked for on the last page, sent to ResellersPanel and never stored here.
- Dedicated servers are listed only where ResellersPanel has them in stock. Extra IP addresses and disk upgrades are not offered.
- The free trial length comes from each plan in ResellersPanel.
- ResellersPanel's API terms require its company details, terms and refund policy on order pages that use its billing. Keep `partials/company.blade.php` on the checkout pages.
- Contact rules use a command from ResellersPanel's official order form that is missing from its PDF documentation.

## Test

```sh
php artisan test
```
