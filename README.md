# Membership App

A Laravel membership application that manages member registration, profile administration, address records, a referral system with hierarchical tree display, and an automated reward promotion engine.

## Tech Stack

- **Backend:** Laravel 13 / PHP 8.3
- **Database:** MySQL (SQLite for tests)
- **Frontend:** Blade templates, Bootstrap 5, DataTables
- **Architecture:** Repository Design Pattern
- **Exports:** maatwebsite/excel (CSV/Excel)

## Features

- Member registration with referral code system
- Admin member management (CRUD, status changes, soft delete)
- Member list with referral count display and advanced search (name, email, referral code, status, date range)
- Collapsible "Advanced Search" panel for status and date filters
- Multi-level referral tree display (3+ levels deep)
- Address management with proof-of-address document uploads
- Polymorphic document handling (profile images + proof-of-address)
- Promotion management with configurable reward tiers
  - One-time tiers: award once when threshold is reached
  - Repeating tiers: configurable increment step (e.g., every 10 referrals beyond threshold)
- Automated daily reward calculation (Artisan scheduler)
- Reward report with date/member/promotion filters, incremental vs one-time indicators, referral counts, and export
- CSV export for member list and reward reports (respects active filters)

## Requirements

- PHP 8.3+
- Composer
- MySQL 8.0+ (or compatible)
- Node.js (optional, for asset compilation)

## Installation

```bash
# Clone the repository
git clone <repository-url>
cd membership-app

# Install dependencies
composer install

# Copy environment file and configure
cp .env.example .env
php artisan key:generate

# Configure your database in .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=membership_db
# DB_USERNAME=root
# DB_PASSWORD=

# Run migrations and seed
php artisan migrate:fresh --seed

# Create the storage symlink (required for file uploads)
php artisan storage:link

# Start the development server
php artisan serve
```

## Seeded Data

The seeders create:

- **Address Types:** Residential Address, Correspondence Address
- **Promotion:** "Launch Promotion" (current year) with 4 reward tiers:
  - Tier 1: 10 referrals → $100 (one-time)
  - Tier 2: 50 referrals → $500 (one-time)
  - Tier 3: 100 referrals → $1,000 (one-time)
  - Tier 4: Every 10 referrals beyond 100 → $150 each (repeating)
- **Sample Members:** 6 top referrers with multi-level referral trees (3 levels deep)
- **Reward Records:** Automatically awarded based on referral counts

### Referral Tree Structure

```
Alice (L0) → 15 direct (L1) → 15 sub-referrals (L2) → 6 sub-sub (L3)
Edward (L0) → 150 direct (L1) → 20 sub-referrals (L2)
Frank (L0) → 200 direct (L1) → 40 sub-referrals (L2)
Bob (L0) → 10 direct (L1) → 8 sub-referrals (L2)
Charlie (L0) → 6 direct (L1)
Diana (L0) → 3 direct (L1)
```

### Reward Calculation

Run the reward calculation manually:
```bash
php artisan rewards:calculate
```

This processes all active promotions and awards:
- One-time rewards when a member's total referral count meets a tier threshold
- Repeating rewards for every N referrals beyond the threshold (configurable per tier)

## Routes

| Method | URI | Description |
|--------|-----|-------------|
| GET | `/register` | Member registration form |
| POST | `/register` | Store new member |
| GET | `/members` | Member list (paginated, searchable, with referral counts) |
| GET | `/members/export/csv` | Export member list as CSV |
| GET | `/members/{id}` | Member detail (profile, addresses, referral tree) |
| GET | `/members/{id}/edit` | Edit member form |
| PUT | `/members/{id}` | Update member |
| DELETE | `/members/{id}` | Soft-delete member |
| PATCH | `/members/{id}/status` | Change member status |
| GET | `/members/{id}/addresses/create` | Add address form |
| POST | `/members/{id}/addresses` | Store address |
| GET | `/members/{id}/addresses/{addr}/edit` | Edit address form |
| PUT | `/members/{id}/addresses/{addr}` | Update address |
| DELETE | `/members/{id}/addresses/{addr}` | Delete address |
| GET | `/promotions` | Promotion list |
| GET | `/promotions/create` | Create promotion form (with reward tier management) |
| POST | `/promotions` | Store promotion with tiers |
| GET | `/promotions/{id}/edit` | Edit promotion form (with reward tier management) |
| PUT | `/promotions/{id}` | Update promotion with tiers |
| GET | `/rewards` | Reward report (filtered, paginated, with tier type indicators) |
| GET | `/rewards/export` | Export reward report |

## Artisan Commands

```bash
# Calculate daily rewards (runs automatically at 00:00 via scheduler)
php artisan rewards:calculate

# Run the scheduler locally
php artisan schedule:work
```

## Testing

```bash
# Run all tests
php artisan test

# Run specific test suites
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

Tests use SQLite in-memory database (configured in `phpunit.xml`).

## Reward Tier Types

### One-time Tiers
Award a single reward when a member's referral count reaches the threshold. Example: "At 10 referrals, award $100."

### Repeating Tiers
Award repeatedly — once for every N referrals beyond the threshold. The increment step is configurable per tier.

Example: Threshold=100, Step=10, Amount=$150
- At 110 referrals → Repeating #1 ($150)
- At 120 referrals → Repeating #2 ($150)
- At 130 referrals → Repeating #3 ($150)
- ...and so on

## Project Structure

```
app/
├── Console/Commands/       # Artisan commands (CalculateDailyRewards)
├── Exports/                # Excel/CSV export classes
├── Helpers/                # Utility classes (ReferralCodeGenerator)
├── Http/
│   ├── Controllers/        # Route controllers
│   └── Requests/           # Form request validation
├── Models/                 # Eloquent models
├── Providers/              # Service providers
└── Repositories/           # Repository pattern implementation
    └── Interfaces/         # Repository contracts

database/
├── migrations/             # Database schema
└── seeders/                # Data seeders (with multi-level referral trees)

resources/views/
├── layouts/                # Master layout (Bootstrap 5)
├── partials/               # Reusable partials (nav, flash, referral tree)
├── members/                # Member CRUD views
├── addresses/              # Address CRUD views
├── promotions/             # Promotion CRUD views (with tier management)
└── rewards/                # Reward report view
```

## License

This project is proprietary software for Black Well Global Services.
