# BuySphere 🛒
A full-stack PHP + MySQL e-commerce web app built from scratch.

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| ⚙️ Backend | PHP 8.0+, MySQLi, Sessions, Cookies |
| 🗄️ Database | MySQL 5.7+ / MariaDB |
| 🌐 Server | Apache via XAMPP |
| 🎨 Frontend | HTML5, Vanilla CSS, Vanilla JS |

---

## ✨ Features

**👤 Customer**
- 🔍 Live product search
- 🛒 Session-based cart with badge counter
- 📦 Product detail page with quantity & price
- 💳 Checkout with delivery address & payment mode
- 🔐 Register / Login / Logout

**🔧 Admin**
- 📊 Dashboard with store overview
- ➕ Add, edit, delete products
- 👥 View and delete customer accounts

---

## ⚙️ Setup

**Requirements:** XAMPP (Apache + MySQL + PHP 8.0+)

```bash
# 1. Clone the repo
git clone https://github.com/Maynk20/buysphere.git

# 2. Move to XAMPP web root
C:\xampp\htdocs\shopping\

# 3. Start Apache and MySQL from XAMPP Control Panel
```

**🗄️ Database Setup & Migration**

1. Create the database in `http://localhost/phpmyadmin`:
```sql
CREATE DATABASE IF NOT EXISTS shopping CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Run automated migration script (creates all tables, indexes, initial categories, and securely migrates passwords):
```bash
php config/migrate.php
```
Or import `config/migrate.sql` directly inside phpMyAdmin or MySQL CLI.

**🔌 Configure DB** — verify `config/db.php`:
```php
$db_server = "localhost";
$db_user   = "root";
$db_pass   = "";         // blank for XAMPP default
$db_name   = "shopping";
```

**🧑‍💼 Register Admin** → `http://localhost/shopping/admin/regadmin.php`

**🚀 Launch Store** → `http://localhost/shopping/`

---

## 🗂️ Project Structure

```
shopping/
├── index.php              # Store front
├── customerreg.php        # Customer registration
│
├── admin/                 # Admin panel
│   ├── index.php          # Dashboard
│   ├── loginadmin.php     # Admin login
│   ├── itemreg.php        # Add product
│   ├── irecord.php        # Product list
│   ├── update.php         # Edit product
│   ├── delete.php         # Delete product
│   ├── customer_records.php
│   └── delete_user.php
│
├── auth/                  # Customer auth
│   ├── login.php
│   └── logout.php
│
├── items/
│   ├── buy.php            # Product detail
│   └── cart.php           # Cart & checkout
│
├── config/
│   └── db.php             # DB connection
│
├── includes/              # Shared partials
│   ├── header.php
│   └── footer.php
│
└── assets/
    ├── styles.css
    └── script.js
```

---

## 🔐 Roles

| Role | Access | Login |
|---|---|---|
| 👤 Customer | Browse, Cart, Checkout | `/auth/login.php` |
| 🔧 Admin | Full product & user management | `/admin/loginadmin.php` |

---

## 📄 License

MIT © 2026 [Mayank Thakkar](https://github.com/Maynk20)