# Website CMS Feature Mapping Matrix
## Preservation of Legacy Capabilities & PMS Integration Targets

This matrix maps all 12 modules from the legacy website administration (`public_html/dashboard/`) to their new native home inside the PMS **Website Management** suite.

| Legacy Module | Legacy File(s) | Verified Capabilities | New Target in PMS Navigation | Status |
|---|---|---|---|---|
| **1. Dashboard Overview** | `dashboard/index.php` | Total apartments, bookings, inquiries, blog posts, latest 6 booking requests with customer details. | `Website Management → Overview` | Planned (Phase 3) |
| **2. Apartments** | `apartments.php`, `apartment-images.php` | 6 apartments, pricing, adult/child/infant capacity, extra pricing, TinyMCE description, image gallery, sort order, SEO meta. | `Website Management → Content → Apartments & Accommodations` | Planned (Phase 5) |
| **3. Services** | `services.php` | 46 service records, icons (FontAwesome), property vs unit-specific flags, descriptions. | `Website Management → Content → Services & Amenities` | Planned (Phase 5) |
| **4. Gallery** | `gallery.php` | 15 categorized images, sort order, public visibility toggle, image upload/deletion. | `Website Management → Content → Media & Gallery` | Planned (Phase 5) |
| **5. Blog Posts** | `blog.php`, `blog-form.php` | 4 articles, slug generation, categories, views count, featured image, SEO tags. | `Website Management → Marketing & SEO → Blog Articles` | Planned (Phase 5) |
| **6. FAQ Center** | `faq.php` | 5 guest FAQs, categorization, sorting, instant answer management. | `Website Management → Marketing & SEO → FAQ Management` | Planned (Phase 5) |
| **7. Bookings Engine** | `bookings.php`, `booking-common.php` | Booking search, status filter (`pending`, `confirmed`, `rejected`, `cancelled`), history logging, price calculations. | `Website Management → Reservations → Website Bookings` (Integrated with PMS Reservations) | Planned (Phase 5 & 9) |
| **8. Booking Calendar** | `calendar.php` | Visual monthly grid, occupancy heatmap per unit, date range calculations. | `Website Management → Reservations → Website Calendar` | Planned (Phase 5 & 9) |
| **9. Guest Inquiries** | `messages.php`, `contact_messages` | Contact submissions, unread/read/replied status, direct email responses. | `Website Management → Reservations → Inquiries & Messages` | Planned (Phase 5) |
| **10. Admin Users** | `users.php`, `admin_users` | Granular JSON permissions (view, add, edit, delete), Bcrypt password hashing. | Integrated into `PMS → Users & Permissions` via extended `ModuleKey` | Planned (Phase 4) |
| **11. Site Settings** | `settings.php`, `site_settings` | 46 keys: Contact details, 11 social channels, theme colors, typography, Cloudflare Turnstile, login security rules. | `Website Management → Configuration → General Settings & Appearance` | Planned (Phase 5) |
| **12. Maintenance Mode** | `under-construction.php` | Toggle switch, custom browser title, badge, heading, contact phone, bypass rules. | `Website Management → Configuration → Maintenance & Publishing` | Planned (Phase 5) |
