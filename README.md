# XGAMERtechnologies Website

E-commerce catalog, PC Builder, Workshop Services, and Checkout for XGAMERtechnologies (Shop 501, 5th Floor, Veteran House, Moi Avenue, Nairobi).

## Requirements & Running Locally

- PHP 8.2+ (no database or Composer packages required).
- Start the local server from the project root:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000` in your browser.

## Key Files

- `includes/config.php`: Shop coordinates, address, hours, delivery zone fees, and payment settings.
- `includes/payment.php`: `PaymentMethodInterface` and implementations (`MpesaPaymentMethod`, `PayOnDeliveryPaymentMethod`, `BankTransferPaymentMethod`).
- `includes/data.php`: Navigation items, categories, and product catalog (`PRODUCTS`).
- `includes/services-data.php`: Workshop services, workflow steps, and FAQs.
- `includes/map-embed.php`: Lazy-loaded OpenStreetMap embed with directions and Google Maps links.
- `services.php`: Services directory, FAQ disclosures, and booking request form.
- `checkout.php`: Distraction-free multi-step checkout, server-side price verification, and print-friendly order confirmation.
- `storage/`: Stores form submissions, service bookings, orders, and rate-limit state (blocked from direct web access via `storage/.htaccess`).

## Adding a Live Payment Gateway (e.g., M-Pesa Daraja STK Push)

Checkout payment options are decoupled behind `PaymentMethodInterface` in `includes/payment.php`. To integrate M-Pesa Daraja STK Push or another gateway:
1. Implement `PaymentMethodInterface` (or extend it with a `processPayment(array $orderRecord): array` step) in `includes/payment.php`.
2. Register the new method in `get_payment_methods()` and add its API credentials via environment variables (never commit secrets).
3. Trigger the STK push in `checkout.php` after server-side price calculation and order persistence.
