[![github-follow](https://img.shields.io/github/followers/Prajwal100?label=Follow&logoColor=purple&style=social)](https://github.com/Prajwal100)
[![GitHub stars](https://img.shields.io/github/stars/Prajwal100/Complete-Ecommerce-in-laravel-10.svg?style=social)](https://github.com/Prajwal100/Complete-Ecommerce-in-laravel-10/stargazers)
[![GitHub forks](https://img.shields.io/github/forks/Prajwal100/Complete-Ecommerce-in-laravel-10.svg)](https://github.com/Prajwal100/Complete-Ecommerce-in-laravel-10/network)
[![Tests](https://github.com/Prajwal100/Complete-Ecommerce-in-laravel-10/actions/workflows/tests.yml/badge.svg)](https://github.com/Prajwal100/Complete-Ecommerce-in-laravel-10/actions/workflows/tests.yml)
[![license](https://img.shields.io/badge/License-MIT-brightgreen.svg)](https://choosealicense.com/licenses/mit/)
[![Buy Me A Coffee](https://img.shields.io/badge/Support-Buy%20Me%20A%20Coffee-yellow?style=flat-square&logo=buy-me-a-coffee)](https://buymeacoffee.com/prajwalrai/support-my-work-complete-laravel-e-commerce-project)

# Complete E-commerce Website in Laravel

A free, open-source online shop built with Laravel 13: a clean storefront, cart, coupons, PayPal and cash on delivery checkout, a blog, and an admin panel with sales charts. Clone it, run one install command, and you have a working shop with demo products to try.

![The shop's home page](docs/screenshots/shop-home.jpg)

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/admin-dashboard.jpg" alt="Admin dashboard with sales chart and order status"></td>
    <td width="50%"><img src="docs/screenshots/shop-product.jpg" alt="Product page with sizes, price and add to cart"></td>
  </tr>
  <tr>
    <td align="center"><b>Admin dashboard</b></td>
    <td align="center"><b>Product page</b></td>
  </tr>
</table>

**Contents:** [Features](#features) · [Quick start](#quick-start) · [Demo data](#demo-data) · [Screenshots](#screenshots) · [Changing the look](#changing-the-look) · [Listen button](#optional-listen-to-this-product-nepvox-ai) · [Tests](#tests) · [Upgrading](#upgrading-an-existing-shop)

> **Sponsored by [Nepvox AI](https://nepvox.com/).** Nepvox turns text into natural speech in many languages and accents ([Text to Speech](https://nepvox.com/text-to-speech)), transcribes audio and video from an upload, a recording or a link ([Speech to Text](https://nepvox.com/speech-to-text)), makes multi-speaker audio, and offers all of it through an [API](https://nepvox.com/api-docs). This template has an optional "Listen to this product" button that uses it (see below). It is off by default.

> **Security notice (December 2026).** Versions before this update had serious security problems, including a way for any customer to make themselves an admin. If you run a shop built from this template, read [docs/SECURITY-ADVISORY.md](docs/SECURITY-ADVISORY.md) and update.

## Built with

Laravel 13 · PHP 8.3 · MySQL or MariaDB · Tailwind CSS 4 · Alpine.js · Vite · Chart.js · Trix editor · PayPal · Laravel Socialite

## Features

**Storefront**
- Clean, responsive design built with Tailwind CSS and Alpine.js (no jQuery), fast on phones
- Product search, filters (brand, price), sorting, grid and list views, categories and pagination
- Product sizes that the customer picks before adding to the cart
- Cart, wishlist, coupons with expiry dates and usage limits
- Checkout with cash on delivery or PayPal (prices and totals are always worked out on the server)
- Order tracking and PDF invoices
- Social login (Google, Facebook, GitHub)
- Product reviews and blog comments
- Optional "Listen to this product" audio, powered by Nepvox AI

**Admin panel**
- Clean, responsive design (same look as the shop) that also works on a phone
- Dashboard with sales for the last 12 months, orders by status, recent orders and low stock
- Search and filters on every list
- Products, categories, brands, banners, shipping methods and coupons
- Orders, with notifications for new ones
- Users, reviews, comments and messages
- Blog posts, categories and tags
- File manager for images (admins only)
- Shop settings, including the footer credit and the listen button

**Customer dashboard**
- Order history and status
- Own reviews and comments
- Profile and password

## Quick start

### Requirements

- PHP 8.3 or newer, with the `exif`, `gd`, `mbstring`, `pdo_mysql` and `fileinfo` extensions
- Composer 2
- MySQL 8 / MariaDB 10.6 or newer
- Node.js 20.19+ only if you change the storefront's look (the built CSS and JS are already in `public/build`)


### 1. Get the code

```sh
git clone https://github.com/Prajwal100/Complete-Ecommerce-in-laravel-10.git
cd Complete-Ecommerce-in-laravel-10
composer install
```

### 2. Configure

```sh
cp .env.example .env
```

Edit `.env`:

- `APP_URL`: the address of your shop.
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: create an empty database first.
- Keep `APP_ENV=production` and `APP_DEBUG=false` on a live server. Set `APP_DEBUG=true` only on your own computer.
- PayPal (optional): `PAYPAL_MODE`, `PAYPAL_SANDBOX_CLIENT_ID` and `PAYPAL_SANDBOX_CLIENT_SECRET` (or the `LIVE` ones), and `PAYPAL_CURRENCY`. Without them, checkout offers cash on delivery only.
- Social login (optional): the `GOOGLE_*`, `FACEBOOK_*` and `GITHUB_*` client id and secret.

### 3. Install

```sh
php artisan shop:install --demo
```

This one command:

- generates the app key if it is missing
- creates the tables
- asks for the first admin's email and a password (at least 12 characters)
- loads demo products, categories, banners, blog posts and two demo coupons (leave out `--demo` for an empty shop)
- links `storage/` so uploaded images are served

There is **no default admin account**. For a non-interactive install (Docker, CI), set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in the environment, or pass `--email` and `--password`, and add `--no-interaction`.

### 4. Run

```sh
php artisan serve
```

Open http://localhost:8000. The admin panel is at http://localhost:8000/admin.

On a real server, point the web root at `public/` and make `storage/` and `bootstrap/cache/` writable by the web server.

## Demo data

`--demo` fills the shop with a small clothing store so you can see every page working:

- 23 products in 5 brands, with photos, sizes, discounts and some items low on stock
- Men, Women and Knitwear categories with sub-categories
- 3 home-page banners, 3 shipping methods and 5 blog posts
- Two coupons to try in the cart: `WELCOME10` (10% off) and `SAVE5` ($5 off)

To also fill the admin with a year of sample activity (orders, customers, reviews, comments, contact messages and notifications), run:

```sh
php artisan db:seed --class=DemoActivitySeeder
```

The dashboard chart, order lists and reports then have something to show. The sample customers use `@example.com` addresses and random passwords, so nobody can sign in as them. Both seeders skip what is already there, so running them twice does not create duplicates. Use them on a test database, not a live shop.

## Optional: "Listen to this product" (Nepvox AI)

Shop owners can add a button to each product page that reads the product's title and description aloud. It uses the [Nepvox AI Text to Speech API](https://nepvox.com/api-docs) with **your own** Nepvox account. It stays off and hidden until you turn it on and add a key.

1. [Create a Nepvox account](https://nepvox.com/register), then go to **Settings → API keys** and create a key.
2. In your shop, open **Admin → Settings**.
3. Tick **Show the "Listen to this product" button**, paste the API key, and enter a voice name such as `en-US-AndrewNeural`. You can see the available voices for a language at `https://nepvox.com/api/voices?language=English`.
4. Save. The button appears on product pages.

How it works:

- The key is stored encrypted in the database and is never sent to the browser.
- When a visitor presses the button, your server sends the product text (up to 1,500 characters) to Nepvox and gets back an audio link.
- The link is cached for 7 days per product and voice, so each description is converted once rather than on every click. Editing the description creates new audio.
- The button is rate limited per visitor.
- Usage counts against your Nepvox plan. See [nepvox.com/pricing](https://nepvox.com/pricing) for plans.

To turn it off, untick the box or remove the key.

## Footer credit

The shop footer shows a small, visible line: "Free shop template sponsored by Nepvox AI" (or "Product audio powered by Nepvox AI" when the listen button is on). The link has `rel="sponsored nofollow"`. You can remove it any time in **Admin → Settings**: untick *Show the small "sponsored by Nepvox AI" credit in the shop footer*. Nothing else changes when you turn it off.

Earlier versions of this template had a hidden link to nepvox.com in the footer. It has been removed; the maintainer did not intend shops to carry hidden links. If your shop still has it, delete the `display:none` link from `resources/views/frontend/layouts/footer.blade.php` or update.

## Changing the look

The storefront uses [Tailwind CSS](https://tailwindcss.com) and [Alpine.js](https://alpinejs.dev), built with Vite. Templates are in `resources/views/frontend`, shared pieces in `resources/views/components`, and colours, fonts and button styles in `resources/css/theme.css` (change the `--color-brand-*` values to use your own accent colour; the shop and the admin both use it).

```sh
npm install
npm run dev     # while you work: reloads the page when you save
npm run build   # when you are done: writes public/build
```

The admin panel is built the same way: its pages are in `resources/views/backend`, its building blocks (form fields, tables, badges) in `resources/views/components/admin`, and its styles in `resources/css/admin.css`.

Commit `public/build` so the shop works on servers without Node.js.

## Tests

```sh
php artisan test
```

The tests use an in-memory SQLite database and cover the security fixes, cart and checkout totals, coupons, PayPal (with a mocked PayPal API), catalog pages, every admin page, the demo data and the Nepvox button (with a faked Nepvox API). GitHub Actions runs them, plus `composer audit`, on every push and pull request and once a week.

## Screenshots

All screenshots use the demo data.

### Storefront

| | |
|---|---|
| ![Home page with banner](docs/screenshots/shop-home.jpg) | ![Shop page with filters](docs/screenshots/shop-listing.jpg) |
| **Home**: banners, categories, new arrivals and featured products | **Shop**: filter by category, brand and price; sort; grid or list |
| ![Product page](docs/screenshots/shop-product.jpg) | ![Cart with a coupon applied](docs/screenshots/shop-cart.jpg) |
| **Product**: photo gallery, sizes, reviews and related products | **Cart**: change quantities and apply a coupon |
| ![Blog](docs/screenshots/shop-blog.jpg) | ![Product page on a phone](docs/screenshots/mobile-product.jpg) |
| **Blog**: posts, categories, tags and comments | **On a phone**: every page works on small screens |

### Admin panel

| | |
|---|---|
| ![Dashboard](docs/screenshots/admin-dashboard.jpg) | ![Orders list](docs/screenshots/admin-orders.jpg) |
| **Dashboard**: sales, orders, stock and customers at a glance | **Orders**: search by number, name or email; filter by status and payment |
| ![Order details](docs/screenshots/admin-order.jpg) | ![Products list](docs/screenshots/admin-products.jpg) |
| **Order details**: items, totals, customer, status and PDF invoice | **Products**: search, filter by category, status and low stock |
| ![Product form](docs/screenshots/admin-product-edit.jpg) | ![Admin dashboard on a phone](docs/screenshots/mobile-admin.jpg) |
| **Product form**: rich-text description, photos, sizes and categories | **On a phone**: the admin works on small screens too |

## Upgrading an existing shop

1. Back up your database and files.
2. Update the code and run `composer install`.
3. Run `php artisan migrate`. This changes money columns to decimals and adds sizes to cart rows, coupon limits and the new settings.
4. If you used the old default admin (`admin@gmail.com`), change its password or create a new admin with `php artisan shop:install` and remove the old one.
5. Read [docs/SECURITY-ADVISORY.md](docs/SECURITY-ADVISORY.md) for what changed and how to check your shop.

## Contact

Need a full-stack Laravel developer? Let's work together.

- Email: Prajwal.iar@gmail.com
- WhatsApp: +977-9818441226
- [Hire me on Upwork](https://www.upwork.com/freelancers/~01210bb2575a8c05a9)

If this project helps you, you can [buy me a coffee](https://buymeacoffee.com/prajwalrai/support-my-work-complete-laravel-e-commerce-project).

## Contributing

Pull requests are welcome. Please run `php artisan test` before sending one. To report a security problem, email the address above instead of opening a public issue.

1. Fork the repository
2. Create a branch (`git checkout -b feature/my-change`)
3. Commit your changes
4. Push the branch and open a pull request

## License

MIT. Use it and change it freely.

If you find this project helpful, please give it a star.
