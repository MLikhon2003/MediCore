# Connect Your Database: MySQL 8.0 InnoDB Architecture

**Client Choice:** Laravel Eloquent ORM + PHP `PDO_MySQL` (`InnoDB` engine) — native to Laravel 11 with built-in `DB::transaction()` pessimistic row locking (`lockForUpdate()`), zero extra abstraction overhead, and seamless compatibility with local MySQL and free cloud MySQL hosts.

---

## 1. Environment Variables (`.env.example`)

Never commit real credentials. Include these keys in `.env.example` for both local development and Render Free Web Service deployment (connecting to Aiven Free MySQL 8.0 or TiDB Cloud Free Tier):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_hms
DB_USERNAME=root
DB_PASSWORD=
MYSQL_ATTR_SSL_CA=
DB_PERSISTENT=false
```

- **Cloud Free-Tier Note:** On Render Free Web Service, set `DB_PERSISTENT=false` to avoid exhausting connection limits on free external MySQL tiers (Aiven/TiDB typically cap free connections at 15–20), and set `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` when SSL is required by the cloud DB provider.

---

## 2. Schema, Relations & Hot-Query Indexes

All 19 tables use `InnoDB`, `utf8mb4_unicode_ci`, and strict foreign key constraints (`restrictOnDelete()` on clinical/financial records; `cascadeOnDelete()` only on `invoice_items`).

### Hot-Query Indexes Required for Sub-50ms Performance
- `doctor_shift_counters`: `UNIQUE(doctor_id, doctor_shift_id, shift_date)` — primary lock target for `lockForUpdate()`.
- `appointments`: `UNIQUE(shift_counter_id, serial_number)`, composite `INDEX(doctor_id, appointment_date, status, queue_order)` for live Doctor/Receptionist queues, `INDEX(patient_id, appointment_date)` for Patient portal history.
- `patients`: `UNIQUE(patient_code)`, `INDEX(phone)` for fast walk-in reception lookup.
- `beds`: `UNIQUE(ward_id, bed_number)`, `INDEX(status)` for real-time available bed board counts.
- `invoices`: `UNIQUE(invoice_number)`, `INDEX(patient_id, status)` for unpaid balance lookups.
- `audit_logs`: `INDEX(auditable_type, auditable_id)` and `INDEX(created_at)`.

---

## 3. Migration Execution & Exact Rollback Sequence

Migrations are strictly ordered by foreign-key dependency:
1. `000001_create_users_table`
2. `000002_create_departments_table`
3. `000003_create_doctors_table`
4. `000004_create_doctor_shifts_table`
5. `000005_create_doctor_shift_counters_table`
6. `000006_create_patients_table`
7. `000007_create_appointments_table`
8. `000008_create_patient_vitals_table`
9. `000009_create_consultations_table`
10. `000010_create_wards_table`
11. `000011_create_beds_table`
12. `000012_create_admissions_table`
13. `000013_create_ward_stays_table`
14. `000014_create_currencies_table`
15. `000015_create_invoices_table`
16. `000016_create_invoice_items_table`
17. `000017_create_payments_table`
18. `000018_create_ai_interactions_table`
19. `000019_create_audit_logs_table`

```bash
# Run forward
php artisan migrate

# Rollback last batch cleanly (every migration implements Schema::dropIfExists in down())
php artisan migrate:rollback --step=1
```

---

## 4. Query Encapsulation & Access Rules

- **No Raw SQL in Blade or Controllers:** All multi-table queries, aggregates, and locked writes live inside typed Service methods (`SerialBookingService`, `QueueService`, `InpatientBillingService`, `InvoiceService`) using Eloquent scopes and query builders.
- **Row-Level Authorization:** Because MySQL does not enforce application-session RLS natively, every model (`Patient`, `Appointment`, `Consultation`, `Admission`, `Invoice`) enforces a Laravel Model Policy (`Gate::authorize()`) verifying ownership or staff role before returning records.

---

## 5. Seed & Connection Proof Command

Run the verification seeder and query check after connecting MySQL:

```bash
php artisan db:seed --class=DatabaseSeeder
php artisan tinker --execute="dump(\App\Models\Department::first()->only(['id','name','slug']), \App\Models\Currency::pluck('rate_from_bdt','code')->toArray());"
```
Expected output confirms `Department` row retrieval and `['BDT' => '1.000000', 'USD' => ...]`.
