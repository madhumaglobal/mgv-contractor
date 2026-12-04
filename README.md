# MGV Contractor

MGV Contractor is a self-hosted application for contractors who quote, invoice, and track costs by client and site. You run it on your own server, keep client and site records in one place, and follow GST on quotations, invoices, payments, and expenses.

The current release is **1.0.0**. It is built with PHP 8.1 and [CodeIgniter 3](https://codeigniter.com/).

## What you can do

- Keep clients and the sites you work on for them, with a budget and a project type for each site.
- Write quotations with line items, a discount, and GST, then convert an accepted quotation into an invoice.
- Issue tax invoices. GST is split into CGST and SGST when the client is in your state, and charged as IGST otherwise.
- Record payments against an invoice and see the balance due.
- Record site expenses, including a receipt, and see profit as money received minus expenses.
- Keep day-labour records: profiles, bank or UPI accounts, monthly site work, and payments.
- Filter reports by date, client, and site, and export them as CSV. Reports cover profit and loss, outstanding balances, invoice aging, expenses, GST, and quotation conversion.
- Print quotations, invoices, and labour statements, or download them as PDF.
- See when a newer release is available, then install it from the admin panel. A backup is saved first and restored if the update does not finish.

Administrators manage company settings, users, project types, and updates. Staff can do the day-to-day work on clients, sites, documents, payments, and expenses.

## Requirements

- PHP **8.1.0** or newer
- MySQL 5.7+ or MariaDB 10.3+, with an **empty database** created before setup
- Apache with `mod_rewrite` enabled, or another web server that can use `public/` as the document root
- These PHP extensions: `mysqli`, `mbstring`, `json`, `curl`, `openssl`, `fileinfo`, `zip`
- [Composer](https://getcomposer.org/) dependencies installed, so PDF download can use Dompdf

The database user needs permission to create tables in that empty database.

The site folder, and `writable/` with its `cache`, `logs`, `sessions`, `uploads`, `updates`, and `backups` directories, must be writable by PHP.

## Install

1. Download the release and upload it to your server.
2. From the project folder, install the PDF library:

   ```bash
   composer install --no-dev
   ```

3. Create an empty MySQL database and a database user that can access it.
4. Point the site at the `public` folder, using the layout below.
5. Open the site in a browser. The setup screen appears when `.env` does not exist yet.
6. Enter the database details, the company name, the public site URL (including `https://`), and the administrator name, email, and password. The password needs at least 10 characters.
7. Submit the form. Setup creates the tables, writes `.env`, and signs the installation as complete.

When setup finishes, the page links to sign-in. The company name you entered is used on documents. You can change it later under Settings.

Setup will not run again after `.env` and `writable/installed.lock` exist. If setup fails halfway, empty the database, delete `.env` if it was created, and start again.

### Where to put the files

Set the domain’s document root to the `public` folder. Application code, `.env`, uploads, and backups stay outside the public web root.

Use the full public URL during setup, for example `https://contractor.example.com/`.

If every page except the home page returns 404, pretty URLs are not enabled. Set `APP_INDEX_PAGE=index.php` in `.env`.

## After installation

Work through these before you use the site for a live job:

1. **Settings.** Confirm the company name, address, state, GSTIN, PAN, logo, bank or UPI details, invoice terms, and number prefixes.
2. **Users.** Add a staff login for anyone who should work in the app without changing settings.
3. **Project types.** Review the default site types and add any your work needs.
4. **Expense categories.** Rename or add categories so site costs are grouped the way you report them.

Keep `.env` private. It holds the database password and the application key. Do not commit it, and do not replace it when you install an update.

Issued invoices and sent quotations keep a copy of the client, site, and company details from the moment they were issued. Later changes in Settings do not rewrite those documents. To correct an issued invoice, an administrator cancels it with a reason and the document is re-issued from Duplicate.

## Update an existing site

Open **Updates** in the admin menu. When a newer release exists, a notice stays on admin pages until that release is installed.

Choose **Update now**. MGV Contractor saves a backup of the site files and the database, installs the release, and applies the database updates. The existing `.env` file and `writable/uploads/` stay as they are. Logos and receipts are in that folder. If the update does not finish, the previous release is restored from the backup.

The backup remains in `writable/backups/` after a successful update. That folder is not available on the public site.

Leave the page open until the update finishes. It can take a few minutes.

Do not open the setup screen again on a site that is already installed.

## Run it on your own computer

You need PHP 8.1, Composer, and MySQL.

```bash
composer install
cp .env.example .env
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Put that value in `.env` as `APP_KEY`, then set `APP_URL` and the database settings. Create that empty database, then run:

```bash
php public/index.php cli migrate
php public/index.php cli seed nodemo
php -S 127.0.0.1:8080 -t public server.php
```

`cli seed nodemo` prints the administrator password once. `cli seed demo` also loads sample clients, sites, and documents marked as demo data. Open `http://127.0.0.1:8080/login`.

For a normal installation, the browser setup above is enough and does not need these commands.

Other command-line tasks, available only from the server and not from the browser:

```bash
php public/index.php cli create_admin you@company.com "Your Name"
php public/index.php cli reset_password you%40company.com
php public/index.php cli daily
```

`reset_password` expects the email with `@` written as `%40`. `daily` marks overdue invoices and expires quotations whose validity date has passed. A daily cron job keeps those statuses current when nobody signs in:

```bash
15 0 * * * /usr/bin/php /path/to/mgv-contractor/public/index.php cli daily >> /path/to/mgv-contractor/writable/logs/cron.log 2>&1
```

## Project layout

| Path | Purpose |
| --- | --- |
| `application/` | Application code, views, and database migrations |
| `public/` | The public web root, including `index.php` |
| `install/` | The first-run setup screen |
| `system/` | CodeIgniter 3 |
| `vendor/` | Composer packages, including Dompdf. Not included in git |
| `writable/` | Cache, logs, sessions, uploads, and update backups. This directory must stay writable |
| `.env.example` | A template for `.env`. The real `.env` is created by setup and is not committed |

## Limits

- One company, and amounts in Indian rupees.
- No e-invoicing, e-way bills, TDS, or GST return filing. The GST report is a summary for your accountant, not a return.
- No email delivery of quotations or invoices. Download the PDF and send it yourself.
- No credit notes. An administrator removes payments, cancels the invoice with a reason, and it is re-issued from Duplicate.
- Document numbers follow the calendar year, not the Indian financial year.
- A discount is one amount for the whole document. There is no per-line discount and no round-off line.

## License

MGV Contractor is published by [Madhuma Global](https://madhumaglobal.com/open-source/mgv-contractor).
