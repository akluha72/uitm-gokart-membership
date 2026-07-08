# Entity Relationship Diagram — Velocity Karting Club

The system uses six tables in the `velocity_karting` database.

## Mermaid ERD

> Paste this into <https://mermaid.live> (or any Mermaid renderer) to export a PNG
> for the report's *3.2 ERD* section.

```mermaid
erDiagram
    MEMBERSHIP_TIERS ||--o{ USERS : "assigned to"
    MEMBERSHIP_TIERS ||--o{ PAYMENTS : "billed as"
    USERS ||--o{ PAYMENTS : "makes"
    USERS ||--o{ BOOKINGS : "reserves"
    USERS ||--o{ LAP_TIMES : "records"
    USERS ||--o{ LAP_TIMES : "recorded by (admin)"

    MEMBERSHIP_TIERS {
        int id PK
        varchar name
        decimal annual_fee
        varchar description
        text perks
    }

    USERS {
        int id PK
        varchar username UK
        varchar email UK
        varchar password "hashed"
        varchar full_name
        varchar phone
        varchar ic_no
        date dob
        varchar address
        enum role "member | admin"
        int tier_id FK
        date membership_expiry
        enum status "active | inactive"
        varchar remember_token
        datetime created_at
    }

    PAYMENTS {
        int id PK
        int user_id FK
        int tier_id FK
        decimal amount
        enum method "fpx | card"
        varchar reference_no UK
        enum status "paid | pending | failed"
        datetime paid_at
    }

    BOOKINGS {
        int id PK
        int user_id FK
        date booking_date
        varchar time_slot
        enum kart_type "standard | junior | pro"
        enum status "booked | completed | cancelled"
        datetime created_at
    }

    LAP_TIMES {
        int id PK
        int user_id FK
        date session_date
        int lap_time_ms
        int recorded_by FK
        varchar notes
    }

    STAFF {
        int id PK
        varchar name
        varchar position
        varchar email
        varchar phone
        varchar photo
    }
```

## Relationships

| From | To | Type | Meaning |
|------|-----|------|---------|
| `membership_tiers` → `users` | 1 : N | A tier is held by many members (`users.tier_id`). |
| `users` → `payments` | 1 : N | A member makes many payments (`payments.user_id`). |
| `membership_tiers` → `payments` | 1 : N | Each payment is for one tier (`payments.tier_id`). |
| `users` → `bookings` | 1 : N | A member makes many track bookings. |
| `users` → `lap_times` | 1 : N | A member has many lap-time records. |
| `users` → `lap_times` (recorded_by) | 1 : N | An admin records many lap times. |
| `staff` | — | Standalone table for the public staff directory. |

## Notes

- All foreign keys use InnoDB constraints. `ON DELETE CASCADE` on
  `payments`, `bookings`, `lap_times` so a deleted member's data is cleaned up;
  `ON DELETE SET NULL` on `users.tier_id` and `lap_times.recorded_by`.
- `reference_no` is unique per payment (used on the printable receipt).
- `lap_time_ms` stores lap times as integer milliseconds; the UI formats them
  as `M:SS.mmm`.
