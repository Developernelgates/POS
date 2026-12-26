# Hotel POS

A restaurant POS made with Laravel 13, Livewire 4 and plain CSS.

| Screen | Who | What it does |
|---|---|---|
| Tables, Take order | Waiter | Free and busy tables, menu, notes, send to kitchen, mark as served |
| Kitchen | Kitchen | Live orders with sound: Accept, Start cooking, Ready |
| Cashier | Cashier | Discount, GST bill, cash/UPI/card, split payment, 80 mm print |
| Dashboard, Reports, Menu, Floor, Staff, Settings, History | Super admin | Everything, plus all screens above |

## Run it on your computer

1. Install **Laravel Herd** from https://herd.laravel.com (it includes PHP and Composer).
2. Unzip this folder and open a terminal inside it.
3. First time only:

       composer run setup

4. Every time:

       php artisan serve

5. Open http://127.0.0.1:8000 and log in. The password for all of these is `demo1234`:
   `admin`, `waiter`, `kitchen`, `cashier`

Open two browsers (for example Chrome and Edge) to be the waiter and the kitchen together.

**Use phones on the same Wi-Fi:** run `php artisan serve --host 0.0.0.0`, then open
`http://YOUR-COMPUTER-IP:8000` on the phone.

**Start again with fresh sample data (erases everything):** `php artisan migrate:fresh --seed`

**Run the tests:** `php artisan test`

## Update from an older version

Extract the new files over the old folder and replace all. Your `.env`, database and photos are not touched. Then run:

       composer run upgrade

## Food photos

Admin > Menu > Edit > Photo. JPG, PNG or WebP, up to 4 MB. Wide photos look best.
They are saved in `public/uploads/menu`. Include that folder in your backups.

## Where things are

| Folder | What is inside |
|---|---|
| `routes/web.php` | Every page address and who may open it. Start reading here |
| `database/migrations` | The database tables |
| `app/Models` | One class for each database table |
| `app/Actions` | The business rules: PlaceOrder, AdvanceTicket, CancelItem, CreateBill, TakePayment, VoidBill |
| `app/Support/BillTotals.php` | GST, discount and rounding |
| `app/Livewire` | The logic behind each screen |
| `resources/views` | The HTML of each screen |
| `resources/views/components` | Small shared parts: icons, food pictures, table drawing |
| `public/css/app.css` | Colours (at the top) and layout |
| `tests` | Automatic checks. Run them after every change |

Follow one order through the code: `take-order.blade.php` (button) -> `TakeOrder.php` (`send`) ->
`PlaceOrder.php` (rules) -> `order_items` (database).

## Rules built in

- Menu prices are before GST. GST is split into CGST and SGST, and the total is rounded to the nearest rupee.
- Changing a menu price never changes an order already sent.
- A waiter can cancel an item until the kitchen accepts it. After that, only the admin can.
- Cancelling and discounts need a reason. Both appear in History.
- Bill numbers look like `INV/2627/00001` and restart on 1 April.
- Admin can cancel an unpaid bill. Its number stays on record.

## Not included yet

Refunds after payment, online payment collection, printing without the print window, customer QR ordering,
stock, several branches. Screens refresh every few seconds, so there is no extra live server to run.

## Publish it

You need a server with PHP 8.3 or newer and PostgreSQL. Cheap shared hosting is not recommended.

1. Put the code on the server. The website folder must point to `public`, never to the main folder.
2. Copy `.env.example` to `.env` and set:

       APP_ENV=production
       APP_DEBUG=false
       APP_URL=https://your-domain.com
       SESSION_SECURE_COOKIE=true
       DB_CONNECTION=pgsql     (and the other DB_ lines)

3. Run:

       composer install --no-dev --optimize-autoloader
       php artisan key:generate
       php artisan migrate --force
       php artisan optimize
       php artisan pos:admin owner
       php artisan pos:sample      (optional: sample tables and menu)

   `pos:admin` creates your own admin, here with the username `owner`. Never load the sample data on a live server, its password is public.
4. Turn on HTTPS and daily database backups. Restore one backup as a test.

### Laravel Cloud

- Build command: `composer install --no-dev --optimize-autoloader && php artisan optimize`. Remove every `npm` line, this project does not use it.
- Deploy command: `php artisan migrate --force`
- Add a Serverless Postgres database in the same region. Its settings are filled in for you.
- After the first deploy, run `php artisan pos:sample` and `php artisan pos:admin owner` in the Commands tab.
- Uploaded food photos may disappear after a new deploy, because they are saved on the app server.

For later updates: `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize`.

Before real use, ask an accountant to check the GST bill and an experienced Laravel developer to check the server.
