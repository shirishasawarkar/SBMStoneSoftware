# API Standards — SBM Stone ERP

All backend endpoints follow RESTful JSON conventions under versioned prefix `/v1`.

---

## 1. Base URLs (Local Development)

- Standard Apache Alias URL: `http://localhost/sbm-stone/backend/public/v1`
- Direct XAMPP `htdocs\SBM` URL: `http://localhost/SBM/backend/public/v1` (or `/SBM/api/v1` compatibility shim)
- Astro Frontend Dev Proxy (optional): `/api/v1` proxied by Vite/Astro to configured backend target

> **Rule:** Never hardcode `localhost` URLs inside frontend components or backend business services; always read from environment configuration (`PUBLIC_API_BASE_URL`, `APP_URL`).

---

## 2. Standard JSON Response Envelopes

### Success (Single Resource or Action)
```json
{
  "success": true,
  "data": {
    "id": 42,
    "status": "ACTIVE"
  },
  "meta": {
    "request_id": "req_01J...",
    "timestamp": "2026-12-03T08:15:00+05:30"
  }
}
```

### Success (Paginated Collection)
```json
{
  "success": true,
  "data": [],
  "meta": {
    "request_id": "req_01J...",
    "timestamp": "2026-12-03T08:15:00+05:30",
    "pagination": {
      "page": 1,
      "per_page": 25,
      "total_items": 140,
      "total_pages": 6
    }
  }
}
```

### Error Envelope
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Gross weight must be greater than or equal to tare weight.",
    "details": {
      "gross_weight_kg": ["Must be >= tare_weight_kg (12500)."]
    }
  },
  "meta": {
    "request_id": "req_01J...",
    "timestamp": "2026-12-03T08:15:00+05:30"
  }
}
```

---

## 3. Standard HTTP Status Codes & Error Codes

| HTTP Status | `error.code` | Usage |
| --- | --- | --- |
| `200 OK` | — | Read, update, or action completed |
| `201 Created` | — | Resource created |
| `400 Bad Request` | `BAD_REQUEST` | Malformed JSON or unsupported request format |
| `401 Unauthorized` | `UNAUTHENTICATED` | Missing/expired session |
| `403 Forbidden` | `FORBIDDEN` / `CSRF_INVALID` / `TENANT_ACCESS_DENIED` | Insufficient RBAC permission, CSRF failure, or cross-company/plant access |
| `404 Not Found` | `NOT_FOUND` | Resource missing or outside active company scope |
| `409 Conflict` | `CONFLICT` / `DUPLICATE_IDEMPOTENCY_KEY` / `OVER_DISPATCH` / `NEGATIVE_STOCK` | Business invariant violation or duplicate financial submission |
| `422 Unprocessable Entity` | `VALIDATION_ERROR` | Field-level validation failure |
| `429 Too Many Requests` | `RATE_LIMITED` | Excessive login or mutation attempts |
| `500 Internal Server Error` | `INTERNAL_ERROR` | Unhandled server exception (logged, no secrets returned) |

---

## 4. Data Format Conventions

- **Dates & Timestamps:** ISO-8601 (`YYYY-MM-DD` for dates, `YYYY-MM-DDTHH:MM:SS+05:30` for timestamps; stored consistently in MariaDB/MySQL `DATETIME`).
- **Money:** Integer paise (`*_paise`, e.g., `unit_rate_paise`, `total_amount_paise`, `balance_paise`) in JSON payloads and database columns. Never transmit or store floats for currency.
- **Weights & Quantities:** Integer kilograms (`*_kg`) for weighbridge entries, or fixed-precision decimal strings (`"12.500"`) for metric tons (`MT`) / cubic meters (`CFT`/`CUM`) with explicit `unit_code`.
- **Idempotency:** Financial and stock-mutating `POST` endpoints (`payments`, `advances`, `invoices/{id}/finalize`, `dispatches`, `stock-adjustments`) require an `Idempotency-Key` header stored per `company_id` to prevent duplicate submissions.

---

## 5. Endpoint Naming & Scoping Conventions

- Use plural nouns under `/v1`: `/v1/customers`, `/v1/bookings`, `/v1/weighbridge-entries`, `/v1/dispatches`, `/v1/invoices`.
- Company & plant context: Derived from authenticated session context + validated `X-Company-Id` / `X-Plant-Id` headers (verified server-side against user memberships—never trusted blindly).
- State transitions use explicit action endpoints rather than silent status overrides:
  - `POST /v1/invoices/{id}/finalize`
  - `POST /v1/invoices/{id}/credit-notes`
  - `POST /v1/bookings/{id}/cancel`
  - `POST /v1/stock-adjustments/{id}/approve`
