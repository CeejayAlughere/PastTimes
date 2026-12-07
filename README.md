# PastTimes

PastTimes is a second-hand clothing and sneaker store built with PHP and MySQL. Shoppers can browse the catalogue, save items to a wishlist, and place orders. Store admins have a separate dashboard for managing products and reviewing orders.

![PastTimes storefront with the shop navigation and welcome banner](docs/screenshots/storefront.webp)

## What you can do

| Shoppers | Store admins |
| --- | --- |
| Search for products by name and view product photos, descriptions, and prices in rand | Add, edit, and remove products and upload product photos |
| Save favourites, change cart quantities, and place an order | Review orders and update their payment status |
| View past orders and their payment status | View customer accounts and messages from the contact form |
| Sign in with a PastTimes password or use Google when configured | Track products, orders, and customer accounts from the dashboard |

Checkout records orders and the selected payment method for manual processing.

## Screenshots

| Catalogue | Product details | Admin dashboard |
| --- | --- | --- |
| [![Catalogue with clothing, sneakers, and prices in rand](docs/screenshots/catalogue.webp)](docs/screenshots/catalogue.webp) | [![Product page with photos, pricing, and wishlist and cart buttons](docs/screenshots/product-detail.webp)](docs/screenshots/product-detail.webp) | [![Admin dashboard showing orders, products, users, and messages with demo data](docs/screenshots/admin-dashboard.webp)](docs/screenshots/admin-dashboard.webp) |

## Google sign-in

Customers can sign in with Google or link Google from their existing PastTimes profile. Linking keeps the original PastTimes account, so the customer keeps their wishlist, cart, and order history.

The database migration adds a unique Google account identifier to the existing users table. Password and Google sign-in use the same session setup, which regenerates the PHP session ID after authentication.

## Tech stack

PHP 8.2+, MySQL or MariaDB, HTML, CSS, JavaScript, and Composer for the Google API PHP Client. The local setup below uses XAMPP and phpMyAdmin.

## Run locally

1. Clone the repository into your XAMPP `htdocs` folder. Run this command from inside `htdocs`.

   ```bash
   git clone https://github.com/CeejayAlughere/PastTimes.git
   ```

2. Start **Apache** and **MySQL** in XAMPP.
3. In [phpMyAdmin](http://localhost/phpmyadmin/), create a database named `shop_db`. Select it and import [DB/shop_db.sql](DB/shop_db.sql), then import [DB/migrations/001-google-sign-in.sql](DB/migrations/001-google-sign-in.sql) once. For an existing database, back it up and resolve duplicate user emails before applying the migration.
4. If your local database settings differ from the XAMPP defaults, update [components/connect.php](components/connect.php) to match.
5. Open the [storefront](http://localhost/PastTimes/home.php). Create a local test account, add an item to your cart, place an order, and open **Orders** to see the saved record. The [admin login](http://localhost/PastTimes/admin/admin_login.php) uses a separate administrator account.

### Enable Google sign-in on XAMPP for macOS

1. From the PastTimes folder, run `composer install` using PHP 8.2 or newer.
2. Create a **Web application** OAuth client in [Google Auth Platform](https://console.cloud.google.com/auth/clients). Register `http://localhost/PastTimes/google_callback.php` as the authorised redirect URI. If the OAuth app is in testing, add the Google account you plan to use as a test user.
3. Run the command below from the PastTimes folder to copy the example config outside `htdocs`. Fill in your OAuth client ID and secret in the private copy. On other installations, set the Apache environment variable `PASTTIMES_GOOGLE_CONFIG` to the absolute path of that file.

   ```bash
   cp components/google_config.example.php ../../pasttimes-google-config.php
   ```

4. Open [customer login](http://localhost/PastTimes/user_login.php) and select **Continue with Google**. To link an existing account, sign in with its PastTimes password, open **Update Profile**, and select **Link Google account**.

## Team

Built by **Bongani Shikwambana** and **Ceejay Alughere** for the WEDE6021 web development module.
