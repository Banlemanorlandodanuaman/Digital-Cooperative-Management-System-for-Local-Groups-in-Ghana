# 🚀 Deploy Susu Connect to InfinityFree

This guide will get your Susu Connect system online with a real link
you can send to your supervisor — for FREE.

---

## STEP 1 — Create InfinityFree Account

1. Open https://infinityfree.com
2. Click **Sign Up** (top right)
3. Enter your email and create a password
4. Verify your email from your inbox

---

## STEP 2 — Create Your Website

1. After login, click **Create Account** (the orange button)
2. Choose a subdomain like: `susuconnect`
3. Choose domain: `epizy.com` (or any free option)
4. Your link will be: `https://susuconnect.epizy.com`
5. Click **Create Account**
6. Wait 2-5 minutes for setup to finish

---

## STEP 3 — Get Your Database Credentials

1. Click **Manage** on your new website
2. Find **MySQL Databases** section
3. Click **Create Database**
4. Name: `susu_group`
5. **WRITE DOWN these 4 values** (you will need them):
   - Database name (looks like: `epiz_12345678_susu_group`)
   - Username (looks like: `epiz_12345678`)
   - Password (you choose this)
   - MySQL Hostname (looks like: `sql123.epizy.com`)

---

## STEP 4 — Update Your config/db.php

Open `config/db.php` and find this section:

```php
} else {
    // ➤ PRODUCTION HOST — change these 4 lines after creating database
    define('DB_HOST', 'sql123.epizy.com');
    define('DB_NAME', 'epiz_12345_susu_group');
    define('DB_USER', 'epiz_12345');
    define('DB_PASS', 'your-database-password');
}
```

Replace the values with what you wrote down in Step 3. Save the file.

---

## STEP 5 — Upload Files via File Manager

1. In your InfinityFree dashboard, click **File Manager**
2. Open the `htdocs` folder
3. Click **Upload** at the top
4. Upload your entire `susu_php` folder as a ZIP
5. After upload, right-click the ZIP and choose **Extract**
6. Delete the ZIP file after extraction

---

## STEP 6 — Import Database Tables

1. Back in dashboard, click **phpMyAdmin** under MySQL Databases
2. Login with your database credentials
3. Click your database name in the left sidebar
4. Click **Import** at the top
5. Click **Choose File** and select:
   - First: `sql/new_features.sql`
   - Then: `sql/trust_features.sql`
6. Click **Go** for each one

You also need to import your original tables. If you have a backup
from your local phpMyAdmin, export it from local first and import here.

---

## STEP 7 — Test It!

Open your link:
```
https://susuconnect.epizy.com/susu_php
```

You should see the login page. ✅

---

## Send to Supervisor

Once it works, send this message:

> Dear Dr. Afriyie,
> Please find below the link to my Digital Cooperative (Susu) Management System:
> https://susuconnect.epizy.com/susu_php
>
> Test credentials:
> Phone: 0244123456
> Password: yourpassword
>
> Best regards,
> Banleman Orlando Danuaman

---

## Troubleshooting

**Page shows blank or error?**
- Check `config/db.php` has correct database values
- Make sure all SQL files imported successfully

**"Connection refused" error?**
- The DB_HOST should be the MySQL Hostname from InfinityFree (not localhost)
- It looks like `sql123.epizy.com` or similar

**"Database not found"?**
- The DB_NAME must match exactly (with the epiz_xxxxx prefix)

---

If you get stuck on any step, take a screenshot and ask for help.
