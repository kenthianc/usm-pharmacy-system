# Development Setup

Clone-to-running instructions for the **USM Hospital Pharmacy Management System**.

---

## Prerequisites

| Requirement | Minimum Version | Notes |
|---|---|---|
| PHP | 8.3 | Extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` |
| Composer | Latest stable | [getcomposer.org](https://getcomposer.org/) |
| Node.js & npm | Node 18+ | Required for Vite + Tailwind CSS v3 asset compilation |
| MySQL | 8.0+ / MariaDB 10.4+ | InnoDB engine required for `lockForUpdate()` transactions |

> **Windows / Laragon Users:** PHP 8.3, Composer, Node.js, and MySQL are bundled with Laragon.

---

## Step-by-Step Installation

### 1. Clone & Install PHP Dependencies
```bash
git clone <repository-url>
cd usm-pharmacy-system
composer install
```

### 2. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=usm_pharmacy_system
DB_USERNAME=root
DB_PASSWORD=
```

*(Optional)* Configure Gemini AI for the Virtual Health Assistant:
```env
GEMINI_API_KEY=your_api_key_here
GEMINI_MODEL=gemini-1.5-flash
```
*(If omitted, the chatbot automatically uses its deterministic local formulary engine.)*

### 3. Database Migration & Synthetic Seeding
```sql
CREATE DATABASE usm_pharmacy_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
```bash
php artisan migrate --seed
```

### 4. Frontend Assets (Tailwind CSS v3 + Vite)
```bash
npm install
npm run build
```
For active development with hot-reload:
```bash
npm run dev
```

### 5. Run Local Server & Scheduled Risk Engine
```bash
php artisan serve
```
To manually trigger the Dual-Risk Prediction Engine recalculation:
```bash
php artisan pharmacy:predict-risk
```
*(Scheduled daily automatically via `Schedule::command('pharmacy:predict-risk')->daily()` in `routes/console.php`.)*
