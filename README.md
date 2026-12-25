# LeadTech Cloud

A hosting and domain store connected to the ResellersPanel API. Customers search for a domain, choose a hosting plan, and pay through ResellersPanel's billing.

Built with Laravel 13. Needs PHP 8.3 or newer and Composer. There is no JavaScript build step.

## Run it

```sh
composer run setup
php artisan serve
```

It starts in demo mode, with sample products and no login needed.

## Connect your ResellersPanel store

Edit `.env` on the server. Never commit it or paste the password into a chat.

| Setting | Value |
| --- | --- |
| `RESELLERSPANEL_DEMO` | `false` |
| `RESELLERSPANEL_STORE_NAME` | Your store name |
| `RESELLERSPANEL_PASSWORD` | Your ResellersPanel password, in single quotes if it has `#` or spaces |
| `RESELLERSPANEL_STORE_ID` | Your store ID, if you have it |
| `STORE_CURRENCY` | `USD`, `EUR`, `GBP`, `AUD` or `CAD` |
| `CUSTOMER_PANEL_URL` | Where customers log in to manage their hosting |

Then check the connection. This places no orders:

```sh
php artisan resellerspanel:check
```

## Upload to Hepsia

No SSH or Composer is needed on the server. Run `bin/package` on your computer to build `dist/leadtechcloud-hepsia.zip`, then:

1. In Hepsia, set PHP to 8.3 or newer.
2. Upload and extract the zip somewhere outside your website folder.
3. Put `leadtechcloud-app` **next to** your domain's folder, never inside it. It holds your password.
4. Move everything inside `website-files`, including the hidden `.htaccess`, into your domain's folder. Remove any default `index.html`.
5. Open your domain. If something is missing, the page says what.
6. Edit `leadtechcloud-app/.env` with the settings above. Set `APP_URL` to `https://your-domain` once SSL works.

The zip contains a private key, so don't share it. For later versions run `bin/package --update`, which leaves out your `.env`, orders database and logs. If an update adds a database migration, run `php artisan migrate --force` in `leadtechcloud-app`.

## Go live

1. Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL=https://your-domain`. The domain must be the one registered in your ResellersPanel API settings.
2. If you did not use the Hepsia package, point the web server at the `public/` folder and run `php artisan migrate --force`.
3. Place an order with `RESELLERSPANEL_TEST_MODE=true`. It should reach the 2Checkout demo page.
4. Set `RESELLERSPANEL_TEST_MODE=false`, check that the expected payment methods appear at checkout, and place one real order.
5. If the site sits behind a proxy such as Cloudflare, configure Laravel's trusted proxies in `bootstrap/app.php`. ResellersPanel receives each customer's IP address for fraud checks.

If you run `php artisan config:cache`, run it again after every `.env` change.

## How it fits together

- `app/ResellersPanel`: the API client, plus `DemoApi` with the sample data.
- `app/Store/Catalog.php`: plans, prices and domain rules, read from the API.
- `app/Store/Cart.php`: the basket. Prices are looked up again on every page.
- `app/Store/PlaceOrder.php`: sends the order and gets the payment page.

Things to know:

- The `orders` table records orders sent to payment. The API sends no payment confirmation, so `returned` means the customer came back, **not** that they paid. Use the Reseller Control Panel for paid orders.
- Only the payment methods in `config/resellerspanel.php` are offered. Never add `Wallet` (it spends your balance) or `Trial` (it opens accounts without payment).
- ResellersPanel's API terms require its company details, terms and refund policy on order pages that use its billing. Keep `partials/company.blade.php` on the checkout pages.
- Payment methods and contact rules use commands from ResellersPanel's official order form that are missing from its PDF documentation.

## Test

```sh
php artisan test
```
