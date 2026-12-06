```mermaid
%%{init: {"theme": "neutral"}}%%
erDiagram
    direction LR
    users ||--o{ attendance_records : has

    users ||--o{ stamp_correction_requests : submits
    attendance_records ||--o{ breaks : has
    attendance_records ||--o{ stamp_correction_requests : has
    stamp_correction_requests ||--o{ stamp_correction_request_breaks : has
    breaks |o--o{ stamp_correction_request_breaks : references

    users {
        bigint_unsigned id PK
        varchar(255) name
        varchar(255) email UK
        timestamp email_verified_at
        varchar(255) password
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
        varchar(100) remember_token
        timestamp created_at
        timestamp updated_at
        tinyint(1) admin_status
    }

    attendance_records {
        bigint_unsigned id PK
        bigint_unsigned user_id FK "複合UNIQUE: user_id + date"
        date date "複合UNIQUE: user_id + date"
        time clock_in
        time clock_out
        varchar(255) comment
        timestamp created_at
        timestamp updated_at
    }

    breaks {
        bigint_unsigned id PK
        bigint_unsigned attendance_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }

    stamp_correction_requests {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        bigint_unsigned attendance_id FK
        time requested_clock_in
        time requested_clock_out
        varchar(255) remarks
        varchar(255) status
        timestamp created_at
        timestamp updated_at
    }

    stamp_correction_request_breaks {
        bigint_unsigned id PK
        bigint_unsigned stamp_correction_request_id FK
        bigint_unsigned break_id FK "NULL可"
        time requested_break_start
        time requested_break_end
        timestamp created_at
        timestamp updated_at
    }

    personal_access_tokens {
        bigint_unsigned id PK
        varchar(255) tokenable_type
        bigint_unsigned tokenable_id
        varchar(255) name
        varchar(64) token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }

    password_reset_tokens {
        varchar(255) email PK
        varchar(255) token
        timestamp created_at
    }

    failed_jobs {
        bigint_unsigned id PK
        varchar(255) uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        timestamp failed_at
    }

    migrations {
        int_unsigned id PK
        varchar(255) migration
        int batch
    }
```
