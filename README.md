# Backlink SaaS Platform

A comprehensive SaaS platform for managing and selling backlinks with automatic injection, verification, and billing.

## Features

- 🔗 **Automatic Backlink Injection**: JavaScript, PHP, and WordPress plugin support
- 💰 **Balance System**: Credit/debit transactions with prorated refunds
- 📊 **Auto Verification**: Sites ping every request, marked passive after 2 days of inactivity
- 🔄 **Auto Renewal**: Monthly subscriptions with automatic renewal option
- 👥 **Role-Based Access**: Admin and user roles
- 📈 **Transaction History**: Complete audit trail of all balance changes
- ⏰ **Scheduled Tasks**: Automatic site verification and backlink renewals

## Tech Stack

- **Backend**: Laravel 11
- **Frontend**: Vue.js 3 + Inertia.js
- **Styling**: Tailwind CSS
- **Authentication**: Laravel Breeze with Sanctum
- **Database**: MySQL

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0+

### Setup Steps

1. **Clone the repository**
```bash
git clone <repository-url>
cd backlink
```

2. **Install PHP dependencies**
```bash
composer install
```

3. **Install Node dependencies**
```bash
npm install --legacy-peer-deps
```

4. **Environment configuration**
```bash
cp .env.example .env
php artisan key:generate
```

5. **Configure database in .env**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=backlink_saas
DB_USERNAME=root
DB_PASSWORD=your_password
```

6. **Run migrations**
```bash
php artisan migrate
```

7. **Create default settings**
```bash
php artisan tinker
```
Then run:
```php
App\Models\Setting::set('backlink_price', '10.00');
```

8. **Build frontend assets**
```bash
npm run build
```

9. **Start the development server**
```bash
php artisan serve
```

10. **Start the scheduler (in production)**
```bash
php artisan schedule:work
```

Or add to crontab:
```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

## API Endpoints

### Public Endpoints

#### Ping Endpoint
```
GET /api/ping/{base64_encoded_domain}
```
Used by injection codes to register sites and fetch active backlinks.

**Response:**
```json
{
  "success": true,
  "site": {
    "domain": "example.com",
    "status": "active"
  },
  "backlinks": [
    {
      "id": 1,
      "target_url": "https://user-site.com",
      "anchor_text": "Visit Site"
    }
  ]
}
```

### Authenticated Endpoints (require Sanctum token)

#### Get User Backlinks
```
GET /api/backlinks
```

#### Create Backlink
```
POST /api/backlinks
```
**Body:**
```json
{
  "site_id": 1,
  "target_url": "https://example.com",
  "anchor_text": "Example Site",
  "auto_renew": true
}
```

#### Remove Backlink (with prorated refund)
```
DELETE /api/backlinks/{id}
```

#### Get Available Sites
```
GET /api/sites
```

#### Get Transactions
```
GET /api/transactions
```

## Injection Codes

### JavaScript Injection

Add to your site's HTML `<head>` or before `</body>`:

```html
<script src="https://your-domain.com/injections/backlink-inject.js"></script>
```

Update the API_URL in the file to your domain.

### PHP Injection

Include in your PHP template:

```php
<?php include 'path/to/backlink-inject.php'; ?>
```

Update the `$apiUrl` variable in the file.

### WordPress Plugin

1. Download `backlink-saas-plugin.php` from `/public/injections/`
2. Upload to `/wp-content/plugins/`
3. Activate through WordPress admin panel
4. Configure API URL in Settings > Backlink SaaS

## Database Schema

### Users Table
- id, name, email, password
- **role**: admin/user
- **balance**: decimal(10,2)
- timestamps

### Sites Table
- id, domain (unique)
- **status**: active/passive
- **last_ping_at**: timestamp
- timestamps

### Backlinks Table
- id, user_id, site_id
- target_url, anchor_text
- **status**: active/passive/pending
- **price**: monthly price
- **started_at**, **expires_at**
- **auto_renew**: boolean
- timestamps

### Transactions Table
- id, user_id, backlink_id
- **type**: credit/debit
- **amount**, **description**
- timestamps

### Settings Table
- id, key (unique), value
- timestamps

## Business Logic

### Backlink Lifecycle

1. **Creation**: User creates backlink → Balance deducted → Status: active → Expires in 30 days
2. **Active**: Site pings show backlink → Visible on site
3. **Removal**: User removes → Prorated refund calculated → Balance credited → Status: passive
4. **Expiration**:
   - With auto-renew: Balance deducted → New 30-day period
   - Without auto-renew: Status → passive

### Prorated Refunds

Formula: `(Total Days - Days Used) × Daily Price`

Example:
- Monthly price: $10
- Days used: 10 days
- Daily price: $10 / 30 = $0.333
- Refund: 20 days × $0.333 = $6.66

### Site Verification

- Sites must ping `/api/ping/{domain}` on each page load
- Last ping timestamp recorded
- Sites inactive for 2+ days → marked passive
- Associated backlinks → marked passive
- Checked hourly via scheduled task

### Auto-Renewal

- Runs daily at midnight
- Checks backlinks with:
  - `status = active`
  - `auto_renew = true`
  - `expires_at <= now()`
- If sufficient balance:
  - Deduct balance
  - Create transaction
  - Extend expires_at by 30 days
- If insufficient balance:
  - Mark passive
  - Send notification (future feature)

## Scheduled Tasks

Configure in `routes/console.php`:

```php
Schedule::command('backlink:check-inactive-sites')->hourly();
Schedule::command('backlink:renew-backlinks')->dailyAt('00:00');
```

### Check Inactive Sites
```bash
php artisan backlink:check-inactive-sites
```
Marks sites as passive if no ping in 2+ days.

### Renew Backlinks
```bash
php artisan backlink:renew-backlinks
```
Processes auto-renewals for expired backlinks.

## User Roles

### Admin
- View all sites, backlinks, users
- Manage settings (prices, etc.)
- Add balance to user accounts
- View all transactions

### User
- Purchase backlinks
- View own backlinks
- Remove backlinks (get refund)
- View own transactions
- Manage balance

## Development

### Running Tests
```bash
php artisan test
```

### Code Style
```bash
./vendor/bin/pint
```

### Frontend Development
```bash
npm run dev
```

## Security Considerations

1. **API Rate Limiting**: Implement rate limiting on ping endpoint
2. **Domain Validation**: Verify domain ownership before first backlink
3. **XSS Protection**: All anchor text is escaped in injection codes
4. **SQL Injection**: Using Eloquent ORM with parameter binding
5. **Balance Manipulation**: Transactions wrapped in database transactions
6. **Authentication**: Sanctum tokens with proper middleware

## Future Enhancements

- [ ] Email notifications for renewals and low balance
- [ ] Payment gateway integration (Stripe, PayPal)
- [ ] Backlink quality metrics (DA, PA, traffic)
- [ ] Site approval workflow
- [ ] API rate limiting
- [ ] Referral system
- [ ] Admin analytics dashboard
- [ ] Webhook support for external integrations

## Support

For issues and questions, please open an issue on GitHub.

## License

MIT License
