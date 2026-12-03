# OFFICIAL WEBSITE INTEGRATION GUIDE

## 1. Context & Architecture
Signature House Luxor operates an official public-facing website built with standard **HTML, CSS, and Vanilla JavaScript**.

To integrate online bookings seamlessly without disrupting or rewriting the existing site:
1. The PMS exposes dedicated, rate-limited public REST API endpoints.
2. An embeddable lightweight JavaScript booking widget connects the website forms to the PMS.
3. Every direct website booking is validated with atomic database locks and immediately appears on the PMS Dashboard, Calendar, and Front Desk console.

---

## 2. Drop-In Vanilla JavaScript Snippet
Add this snippet into the existing website's booking form page:

```html
<!-- Signature House Luxor Direct Booking Script -->
<script>
const PMS_API_BASE = 'https://api.signaturehouseluxor.com/api/v1/public';
const CHANNEL_KEY = 'shl_live_sec_99a8b712c4d5e6f7a8b9';

async function checkAvailability(checkIn, checkOut) {
  const res = await fetch(`${PMS_API_BASE}/availability?check_in=${checkIn}&check_out=${checkOut}`, {
    headers: { 'X-Channel-Key': CHANNEL_KEY }
  });
  return await res.json();
}

async function submitReservation(bookingData) {
  const res = await fetch(`${PMS_API_BASE}/reservations`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Channel-Key': CHANNEL_KEY
    },
    body: JSON.stringify(bookingData)
  });
  
  if (res.status === 409) {
    alert('This room has just been reserved. Please select alternative dates.');
    return null;
  }
  
  return await res.json();
}
</script>
```

When the client supplies the website source archive, this will be wired directly into their existing reservation form without altering the visual design.
