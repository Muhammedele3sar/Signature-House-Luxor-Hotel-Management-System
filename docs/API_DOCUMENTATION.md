# API DOCUMENTATION — SIGNATURE HOUSE LUXOR PMS

Base URL: `http://localhost:8000/api/v1`  
Timezone: `Africa/Cairo`  
Currency: `EGP`

---

## 1. Authentication
Protected routes require Bearer token authorization:
```http
Authorization: Bearer <sanctum_or_jwt_token>
```

---

## 2. Public Channel Endpoints (Official Website)

### Check Room Availability
`GET /api/v1/public/availability`
- **Query Parameters:**
  - `check_in` (YYYY-MM-DD, Required)
  - `check_out` (YYYY-MM-DD, Required)
  - `floor` (1 | 2 | 3, Optional)
- **Response (200 OK):**
```json
{
  "status": "success",
  "data": {
    "total_units": 25,
    "available_units": 21,
    "rooms": [
      {
        "id": "r_101",
        "room_number": "101",
        "floor": 1,
        "type": "Single Bed",
        "beds": "120 cm",
        "nightly_rate_egp": 850
      }
    ]
  }
}
```

### Submit Online Reservation
`POST /api/v1/public/reservations`
- **Header:** `X-Channel-Key: shl_live_sec_...`
- **Payload:**
```json
{
  "room_id": "r_102",
  "guest_name": "Tariq Nour",
  "guest_phone": "+20 100 123 4567",
  "guest_email": "tariq@example.com",
  "check_in": "2026-12-01",
  "check_out": "2026-12-04",
  "guests_count": 2,
  "remarks": "Late arrival requested"
}
```
- **Responses:**
  - `201 Created`: Reservation recorded atomically.
  - `409 Conflict`: Room is already booked for overlapping dates. Double-booking prevented.

---

## 3. Operations & Front Desk Endpoints (Staff Protected)
- `GET /api/v1/rooms` — All 25 physical rooms and operational statuses.
- `PATCH /api/v1/rooms/{id}` — Update housekeeping or maintenance status.
- `GET /api/v1/reservations` — Master reservations list with filter by floor, date, and source.
- `POST /api/v1/reservations/{id}/check-in` — Complete check-in, mark in-house.
- `POST /api/v1/reservations/{id}/check-out` — Complete check-out, release unit.
- `POST /api/v1/payments` — Record payment transaction against a reservation.
- `GET /api/v1/reports/daily-chart?date=YYYY-MM-DD` — Digital sheet data for 25 units.
