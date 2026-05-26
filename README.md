# Payodhara Ecommerce - Deployment Guide

PHP/MySQL ecommerce site for Hostinger shared hosting with WhatsApp OTP customer login (Twilio) and SMTP email notifications. No Composer, no shell access required.

## What You Just Configured

| Setting | Value |
|---|---|
| DB Name | `u770423744_payodharafoods` |
| DB User | `u770423744_payodharafoods` |
| Twilio | WhatsApp Sandbox (ContentSid template) |
| Order Email | `sharma.manish53@gmail.com` |
| From Email | `orders@payodharafoods.com` |

Your credentials are already in `includes/config.php`. SMTP fields are blank by default and use PHP `mail()` until you fill them in.

## 30-Minute Setup

### 1. Run Migration SQL
After importing `database.sql`, run `migration-customer-auth.sql` via phpMyAdmin (creates `customers`, `whatsapp_otp` tables, adds `customer_id` to `orders`).

### 2. Upload Files
Upload everything in this folder to your Hostinger `public_html/` via File Manager or FTP. Keep the folder structure intact.

### 3. Folder Permissions
- `assets/uploads/` -> 755 (writable)
- All other folders -> 755
- All `.php` files -> 644

### 4. Twilio WhatsApp Sandbox

Before users can receive OTPs in sandbox mode, **they must join your sandbox first**:

| Step | What |
|---|---|
| 1 | Open WhatsApp on the user's phone |
| 2 | Send the join code to `+1 415 523 8886` (e.g. `join <your-sandbox-keyword>`) |
| 3 | They receive confirmation, can now get OTPs |

Sandbox is for testing only. For production:
- Apply for WhatsApp Business API approval in Twilio Console
- Get a verified WhatsApp sender number
- Update `TWILIO_WA_FROM` in `config.php`

### 5. SMTP for Order Emails

Two ways:

**Option A: Admin panel** (recommended)
- Sign in to `/admin/`
- Go to Settings
- Fill in SMTP Host, Port, Username, Password, Encryption
- Click Save, then Send Test Email

**Option B: config.php**
Edit `includes/config.php`:
```php
define('SMTP_HOST',       'smtp.hostinger.com');
define('SMTP_PORT',       587);
define('SMTP_USER',       'orders@payodharafoods.com');
define('SMTP_PASS',       'mailbox-password');
define('SMTP_ENCRYPTION', 'tls');
```

config.php constants take precedence over admin settings.

### 6. Razorpay (Optional)
1. Sign up at https://dashboard.razorpay.com/signup
2. Get keys from Dashboard -> Settings -> API Keys
3. Edit `includes/config.php`:
   ```php
   define('RAZORPAY_KEY_ID', 'rzp_test_...');
   define('RAZORPAY_KEY_SECRET', 'your_secret');
   define('RAZORPAY_ENABLED', true);
   ```

## Customer Flow

| Step | URL | What happens |
|---|---|---|
| 1 | Add to cart, click Checkout | Redirect to `/login.php` (login required) |
| 2 | Enter WhatsApp number + name | OTP sent via Twilio template |
| 3 | Enter 6-digit OTP | Customer record created or matched, session set |
| 4 | Back to `/checkout.php` | Address fields prefilled from profile |
| 5 | Enter email + shipping address | Email saved to customer profile |
| 6 | Choose payment (COD or Razorpay) | Order created, emails sent |
| 7 | `/thank-you.php?order=...` | Confirmation page |

## Email Flow

| Trigger | Recipient | Source |
|---|---|---|
| Order placed (COD) | Admin (`ORDER_EMAIL`) | `api/checkout.php` |
| Order placed (COD) | Customer email | `api/checkout.php` |
| Razorpay payment verified | Admin | `api/razorpay-verify.php` |
| Razorpay payment verified | Customer email | `api/razorpay-verify.php` |
| Order status changed | Customer email | `admin/order-detail.php` |
| Contact form submitted | Admin | `api/contact.php` |

All emails route through `smtp_send()` which uses SMTP if `SMTP_HOST` is set, otherwise falls back to PHP `mail()`.

## File Structure

| Path | Purpose |
|---|---|
| `index.php` | Homepage |
| `shop.php` | Listing with filters, swatches |
| `product.php?slug=` | Product detail |
| `cart.php` | Cart |
| `checkout.php` | 3-step checkout (login required) |
| `thank-you.php?order=` | Confirmation |
| `track-order.php` | Order tracking |
| `login.php` | WhatsApp OTP login |
| `account.php` | Customer dashboard, profile, orders |
| `logout.php` | Customer logout |
| `about.php`, `contact.php`, `page.php` | Static pages |
| `admin/` | Admin CMS |
| `api/` | AJAX endpoints |
| `includes/` | Shared code |
| `assets/uploads/` | Product images |

## Admin Panel

URL: `/admin/login.php`
Default: `admin` / `admin123` (change immediately)

| Page | Purpose |
|---|---|
| Dashboard | Stats, recent orders, low stock |
| Orders | List, filter, status update |
| Order Detail | Full order, status change, customer email |
| Products | List, bulk actions |
| Product Edit | Full editor with variants, gallery |
| Categories | Manage categories |
| Customers | View, search, CSV export |
| Messages | Contact form inbox |
| Subscribers | Newsletter list, CSV |
| Settings | Site config, payments, SMTP |
| Users | Admin user management |

## Critical Files Reference

| File | Notes |
|---|---|
| `includes/config.php` | All credentials and constants |
| `includes/whatsapp.php` | Twilio OTP send/verify |
| `includes/mailer.php` | SMTP + mail() fallback |
| `includes/functions.php` | Helpers, customer auth, cart |
| `migration-customer-auth.sql` | Run AFTER database.sql |

## Security Checklist

- [ ] Changed default admin password (`admin123`)
- [ ] Set `DEBUG_MODE` to `false` in production
- [ ] Changed `APP_SECRET` to a long random string
- [ ] HTTPS enabled in Hostinger hPanel
- [ ] Move Twilio token + DB password out of version control
- [ ] Apply for Twilio WhatsApp business approval before scaling
- [ ] Production Razorpay keys (rzp_live_*) only on live site

## Troubleshooting

| Symptom | Fix |
|---|---|
| OTP not received | Recipient must join Twilio sandbox first (send join keyword) |
| OTP "Could not send" | Check Twilio console logs, verify ContentSid template approved |
| Test email fails | Try port 465 + ssl, or 587 + tls; check SMTP_USER credentials |
| Blank pages | Set `DEBUG_MODE` to `true`, check error |
| DB connect error | Verify credentials in `includes/config.php` |
| Image upload fails | Check `assets/uploads/` is 755 and writable |
| Checkout redirects to login | Working as designed - login is required |

## Twilio Content Template

The OTP message uses content template `HX229f5a04fd0510ce1b071852155d3e75` with one variable. Twilio sends the variable as JSON: `{"1": "<otp_code>"}`.

If you change templates, update `TWILIO_WA_CONTENT_SID` in `config.php` and make sure the new template also has a single OTP variable.

## Tech Stack

- PHP 8.0+ (works on Hostinger default)
- MySQL 5.7+ via PDO
- Pure JS, no build step
- Pure CSS, no compilation
- Twilio REST API (curl, no SDK)
- Raw socket SMTP (no PHPMailer/Composer)

## Default Credentials

| System | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` (change!) |
| Razorpay test card | `4111 1111 1111 1111` | OTP `1234` |
