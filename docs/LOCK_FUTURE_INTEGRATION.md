# LOCK — QR-BASED ROOM ACCESS CONTROL (FUTURE ROADMAP)

## 1. Feature Definition
LOCK is a future hardware integration module designed to automate digital room key generation.

## 2. Intended Operational Lifecycle
1. When a reservation is marked `confirmed` or `checked_in`, the system generates an encrypted time-bound QR access token.
2. Token validity strictly matches `[check_in_date 14:00, check_out_date 11:00]`.
3. If a reservation is cancelled or the stay expires, the QR key is instantly revoked.
4. Access events are logged to the security audit table.

## 3. Hardware Status & Implementation Notice
- **Physical Property Equipment:** Electronic RFID cards are currently used at Signature House Luxor.
- **Hardware Specifications:** The manufacturer, communication protocols (Zigbee, BLE, Wi-Fi), and firmware capabilities of the existing door units have not yet undergone on-site technical inspection.
- **Implementation Boundary:** This feature is explicitly designated as **Coming Later**. No simulated door unlocking or fabricated hardware credentials are implemented in the current production deliverable.
