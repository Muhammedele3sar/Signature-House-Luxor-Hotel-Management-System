# API Integration Design & Database Ownership Matrix

### 1. Data Ownership Rules
- **PMS Authoritative Entities (Source of Truth):**
  - Room physical inventory (25 units).
  - Real-time availability calculation (`isDateRangeAvailable`).
  - Active guest stays, checked-in folios, and checked-out ledger.
  - Financial records, cash drawers, payments, and multi-currency rates.
- **Website CMS Authoritative Entities (Marketing & Presentation):**
  - Public apartment marketing listings (6 accommodation types).
  - High-res photography, image galleries, and hero banners.
  - Published tourist blog posts, FAQs, and property services.
  - Public contact settings, social channel deep-links, and brand color palette.
  - Maintenance mode status.

---

### 2. Secure Server-to-Server API Contract
All communication between PMS and Website occurs over HTTPS via secure Bearer Token authentication (`X-PMS-API-KEY`).

#### Endpoints Implemented in Website API (`/api/v1/`):
1. `GET /api/v1/content/overview`: Returns KPI counts and latest activity.
2. `GET /api/v1/content/apartments`: Returns public apartments and gallery images.
3. `POST /api/v1/content/apartments`: Creates or updates apartment listings.
4. `DELETE /api/v1/content/apartments/{id}`: Deletes or archives an apartment listing.
5. `GET /api/v1/content/services`: Returns property and apartment services.
6. `POST /api/v1/content/services`: Adds or updates service items.
7. `GET /api/v1/content/gallery`: Returns media gallery items.
8. `POST /api/v1/content/gallery`: Uploads and publishes gallery photos.
9. `DELETE /api/v1/content/gallery/{id}`: Safely removes gallery photos.
10. `GET /api/v1/content/blog`: Returns blog articles with SEO metadata.
11. `POST /api/v1/content/blog`: Creates or edits blog articles.
12. `GET /api/v1/content/faq`: Returns structured FAQs.
13. `POST /api/v1/content/faq`: Updates FAQ questions and answers.
14. `GET /api/v1/content/settings`: Returns site settings, appearance, and maintenance mode status.
15. `POST /api/v1/content/settings`: Saves updated site configuration.
16. `GET /api/v1/messages`: Fetches guest contact inquiries.
17. `POST /api/v1/messages/{id}/status`: Updates message status (read/replied).
18. `POST /api/v1/reservations/sync`: Bridges confirmed website booking into PMS pipeline.
