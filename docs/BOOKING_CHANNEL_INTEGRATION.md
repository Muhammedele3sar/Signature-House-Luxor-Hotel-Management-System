# BOOKING.COM CHANNEL INTEGRATION ARCHITECTURE

## 1. Architectural Blueprint
```
+-----------------------------------+
|            Booking.com            |
+-----------------------------------+
                  | (Push Webhook / Pull OTA)
                  v
+-----------------------------------+
|      BookingDotComAdapter.php     |
|   - Hash-based duplicate guard    |
|   - Idempotency event logging     |
+-----------------------------------+
                  |
                  v
+-----------------------------------+
|      AvailabilityService.php      |
|   - [check_in, check_out) interval|
|   - Atomic row-level transaction  |
+-----------------------------------+
                  |
                  v
+-----------------------------------+
|       Signature House DB          |
|   - 25 Units Inventory            |
|   - Audit Log Trail               |
+-----------------------------------+
```

## 2. Status & Provider Policy
- **Connector Interface:** Fully architected in `backend/app/Channels/BookingDotComAdapter.php`.
- **Current Operational Status:** `Pending Configuration`.
- **Reason:** Requires registered Booking.com Connectivity Partner credentials or a certified channel manager aggregator.
- **Security Rule:** Scraping or simulated browser automation is strictly prohibited. The system remains clean and ready for credential configuration.
