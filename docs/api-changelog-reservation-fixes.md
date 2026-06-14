# API Changelog — Reservation Double-Booking Fixes

## 1. GET /api/v1/activities/{activity}/slots?date=YYYY-MM-DD

### Breaking change: `date` now defaults to today

When `date` query param is omitted and an `{activity}` is provided, the server now defaults to **today's date**. Previously, omitting `date` returned all sessions unfiltered (including reserved ones).

**Flutter action:** You can still pass `?date=2026-06-15` as before. If you were omitting `date` intentionally for a global view (e.g., a weekly calendar), you must now compute and pass each date explicitly.

### New field: `is_reserved` (boolean)

Each session object now includes an `is_reserved` field **when a date is provided**:

```json
{
  "id": 1,
  "day_of_week": 1,
  "start_time": "10:00:00",
  "end_time": "11:00:00",
  "duration_minutes": 60,
  "capacity": null,
  "status": "setted",
  "is_reserved": false
}
```

- `is_reserved: true` → someone already has a non-cancelled reservation for this session+date
- `is_reserved: false` → slot is available
- Field is **absent** when `date` is not provided

**Flutter action:** Use `is_reserved` to disable/grey out reserved slots in your UI. Only allow tapping on slots where `is_reserved === false`.

---

## 2. NEW: GET /api/v1/reservations/check-availability

Lightweight pre-flight check before attempting a reservation.

**Auth:** Requires `auth:sanctum`

### Request

```
GET /api/v1/reservations/check-availability?activity_session_id=1&date=2026-06-15
```

| Param | Type | Required |
|-------|------|----------|
| `activity_session_id` | integer | Yes |
| `date` | string (Y-m-d) | Yes, must be today or later |

### Response (200 — slot available)

```json
{
  "success": true,
  "message": "Slot is available",
  "data": { "available": true }
}
```

### Response (200 — slot reserved)

```json
{
  "success": true,
  "message": "Slot is already reserved",
  "data": { "available": false }
}
```

### Response (422 — validation)

```json
{
  "success": false,
  "message": "The activity session id field is required.",
  "code": "VALIDATION_FAILED",
  "errors": { ... }
}
```

---

## 3. POST /api/v1/reservations — New validation errors

The store endpoint now returns **three additional validation scenarios** instead of silently cancelling old reservations.

### Scenario A: "You already have a confirmed booking"

**Trigger:** The authenticated user already has a **confirmed + paid** reservation for this exact session+date.

```json
{
  "success": false,
  "message": "You already have a confirmed booking for this session.",
  "code": "VALIDATION_FAILED",
  "errors": {
    "activity_session_id": ["You already have a confirmed booking for this session."]
  }
}
```

**Flutter action:** Show a message like "You already have a confirmed booking for this slot." Do NOT retry.

### Scenario B: "You have a pending reservation"

**Trigger:** The user has a pending reservation with an **active (non-stale) payment** for this session+date.

```json
{
  "success": false,
  "message": "You have a pending reservation for this session. Please complete payment first.",
  "code": "VALIDATION_FAILED",
  "errors": {
    "activity_session_id": ["You have a pending reservation for this session. Please complete payment first."]
  }
}
```

**Flutter action:** Redirect the user to complete the existing payment instead of creating a new one. Show "You have a pending payment for this slot."

### Scenario C: Stale reservation silently replaced (no change)

If the user has a pending reservation where the payment has **timed out** (default: 30 min inactivity), the old reservation is cancelled and a new one is created — same behavior as before. Returns `201` with the new reservation.

---

## 4. Old behaviour that is now forbidden

**Previously:** Calling `POST /api/v1/reservations` with the same session+date as an existing reservation would:
- Cancel the old reservation (even if paid!)
- Create a new reservation
- Charge the user again

**Now:** The server rejects duplicate bookings and preserves paid reservations.
