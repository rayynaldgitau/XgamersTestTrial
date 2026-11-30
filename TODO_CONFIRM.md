# Items to Confirm Before Launch

1. **M-Pesa Till / Paybill (`includes/config.php` -> `PAYMENT_CONFIG['mpesa']`)**
   - Currently set to `CONFIRM_TILL_NUMBER` (`Till Number (Buy Goods)`). Replace with your live Till or Paybill number.

2. **Bank Transfer (`includes/config.php` -> `PAYMENT_CONFIG['bank_transfer']`)**
   - Currently enabled with `CONFIRM_BANK_NAME` and `CONFIRM_ACCOUNT_NUMBER`. Replace with your business bank details, or set `'enabled' => false` if you do not accept bank transfers.

3. **Delivery Zone Fees (`includes/config.php` -> `DELIVERY_CONFIG`)**
   - Nairobi CBD: Free above Ksh 15,000, Ksh 300 below Ksh 15,000.
   - Nairobi Suburbs: Ksh 500.
   - Outside Nairobi (Nationwide Courier): Ksh 800.
   - Confirm or adjust these fees and areas.

4. **Service Turnarounds & Pricing (`includes/services-data.php`)**
   - All 9 services currently show `Quote after diagnosis`:
     - PC & Laptop Repairs
     - Hardware Upgrades
     - Custom PC Assembly
     - Hardware Trade-Ins
     - Operating System & Software Installation
     - Virus Removal & Cleaning
     - Diagnostics
     - Data Backup & Recovery
     - Console Repairs
   - Confirm typical turnaround times or any fixed base prices you want shown.

5. **Promo / Member Codes**
   - The checkout promo/member code field is omitted because no codes config exists yet.

6. **Map Pin Coordinates (`includes/config.php` -> `SHOP_LOCATION`)**
   - Set to `-1.282333, 36.822361` (Moi Avenue, Nairobi CBD). Confirm the pin sits directly on Veteran House.
