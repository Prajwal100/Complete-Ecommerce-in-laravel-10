# Security advisory: privilege escalation, data exposure and payment bypass in Complete-Ecommerce-in-laravel-10

**Affected:** every version of this template before the December 2026 security update, including all copies and forks made from it.
**Fixed in:** the December 2026 security update (Laravel 13, PHP 8.3+).
**Severity:** Critical.

## Summary

Shops built from this template had several serious security problems. The worst let any registered customer make themselves an administrator, let anyone on the internet download customers' invoices, and let a customer mark an order as paid without paying the full price. Shop owners should update, then follow the checks below.

## Critical

1. **Any customer could become an admin or take over other accounts.** The profile form saved every submitted field to the user id in the URL, and `role`, `status` and `password` could be set that way.
   *Fixed:* a user can only update their own profile, only the name and photo can be changed there, and the role and status cannot be mass-assigned.
2. **Invoices and revenue were public.** Anyone, without logging in, could download any order's PDF invoice (customer name, address, phone, email) by trying order numbers, and `/income` showed the shop's revenue.
   *Fixed:* invoices are only available to the order's owner and to admins, and the income data is admin-only.
3. **Review and comment management was open to guests.** Anyone could list, edit or delete product reviews and blog comments.
   *Fixed:* these pages are admin-only. Customers can only post reviews and comments, and only edit or delete their own.
4. **PayPal payments were not tied to the order.** The return from PayPal did not check the PayPal order, amount, currency or reference, so a small payment could mark an expensive order as paid.
   *Fixed:* each order is linked to its PayPal order. Before and after the capture the shop checks the reference, currency and amount, and the return is idempotent.
5. **The file manager accepted dangerous uploads from any customer.** It was open to all logged-in users, had type and size checks turned off, allowed SVG files, and used unisharp/laravel-filemanager 2.6.0, which has a known upload flaw that can lead to code execution (CVE-2024-21546).
   *Fixed:* admin-only, upgraded to 2.15, type and size checks on, only common image types and PDF allowed, no SVG, HTML, scripts or PHP.

## High

6. **Other users' cart and wishlist rows could be changed or deleted**, without logging in and through simple links.
   *Fixed:* login required, rows are scoped to the owner, deletes need a POST/DELETE request with a CSRF token.
7. **Customers could view or delete other customers' orders, reviews and comments.**
   *Fixed:* every customer page checks ownership. Orders that are being processed, delivered or paid can no longer be deleted by the customer.
8. **Quantities like 0.01 changed the price paid**, and the discounted price was not used for the cart amount.
   *Fixed:* quantities must be whole numbers from 1 to 1,000, stock is checked, and all prices and totals are worked out on the server from the database.
9. **Coupons could push an order total below zero**, and had no expiry or usage limit.
   *Fixed:* discounts are capped at the subtotal (percentages at 100%), coupons can have an expiry date and a maximum number of uses, and the coupon is checked again at checkout.
10. **Default admin account.** The seeder, README and SQL dump created `admin@gmail.com` with the password `1111`.
    *Fixed:* there is no default admin. `php artisan shop:install` asks for an admin email and a password of at least 12 characters. The SQL dump was removed.
11. **Anyone could run cache-clear and storage-link** through public GET URLs.
    *Fixed:* admin-only POST actions.
12. **Unsupported framework.** The template ran Laravel 10.3, which no longer gets security fixes and is affected by known advisories such as CVE-2024-52301 and CVE-2025-27515.
    *Fixed:* upgraded to Laravel 13 and current versions of all packages; `composer audit` reports no known advisories, and CI now runs it weekly.

## Also fixed

- Login attempts are rate limited (5 per minute per email and IP), and logout needs a POST.
- Social login no longer attaches to an existing account just because the email matches, and can never sign in as an admin.
- New sign-ups are properly logged in (they used to get an error when adding to the cart).
- TLS certificate checks for Pusher are back on.
- `.env.example` now ships with `APP_DEBUG=false`.
- Orders are saved in a database transaction, money is stored as decimals, and order emails/notifications no longer fail when Pusher is not configured.
- Sign-up, password reset, contact and newsletter forms are rate limited.

## What to do

1. **Back up** your database and files.
2. **Update** to the December 2026 security update (or apply the same changes to your copy), then run:
   ```sh
   composer install
   php artisan migrate
   ```
3. **Check your admin accounts.** In the `users` table, look for accounts with `role = 'admin'` that you do not recognise and set them to `user` or delete them. If `admin@gmail.com` exists, change its password or remove it.
4. **Check paid orders.** Compare orders marked as paid by PayPal against the payments in your PayPal account.
5. **Check uploaded files.** Look in `public/storage`, `storage/app/public` and any file-manager folders for files that are not images or PDFs, especially `.php`, `.phtml`, `.phar`, `.svg` and `.html` files. If you find any, assume the server may be compromised: take it offline, rebuild it from clean code, and change all passwords and keys (database, `APP_KEY`, PayPal, social login, mail).
6. **Rotate secrets** if you are not sure: `php artisan key:generate` (this logs everyone out), and new PayPal and social login keys.
7. **Turn off debug mode** on live servers: `APP_DEBUG=false`.

## If you cannot update straight away

At the very least, until you can update:

- Move the `/profile-update`, `/order/pdf`, `/income`, `review`, `comment`, `cache-clear`, `storage-link` and `laravel-filemanager` routes behind the `auth` and `admin` middleware in `routes/web.php`.
- Remove `role` and `status` from `$fillable` in `app/Models/User.php`.
- Turn off PayPal at checkout and use cash on delivery only.
- Change the password of `admin@gmail.com` or delete that account.

These steps reduce the risk but do not fix everything above.

## Credit and contact

Found through a code review of the template in December 2026. To report a security problem, email the maintainer (address in the README) instead of opening a public issue.
