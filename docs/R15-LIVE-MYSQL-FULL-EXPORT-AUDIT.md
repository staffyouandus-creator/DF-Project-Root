# R15 — Full metadata audit of the live MySQL export

**Database:** `my_dealfinder`  
**Export:** `my_dealfinder.sql`, phpMyAdmin SQL dump, 2,245,740 bytes  
**Export timestamp:** 8 December 2026, 15:20 (local time)  
**Server reported by dump:** MySQL 8.0.45; PHP 8.0.30  
**Scope:** local, read-only inspection of the exported SQL file. No SQL was imported or executed against AlterVista.

## Executive summary

The full export resolves the incomplete PDF inventories:

| Item | Result |
|---|---:|
| Existing `df_` tables | 13 |
| Columns | 84 |
| Index definitions (including primary keys) | 34 |
| Indexed-column rows, equivalent to `information_schema.STATISTICS` | 43 |
| Foreign-key constraints | 1 |
| Rows represented by INSERT statements | 3,121 |
| Tables containing rows | 10 |
| Empty tables | 3 |

The counts of 84 columns and 43 indexed-column rows exactly match the totals reported by the two earlier phpMyAdmin PDF exports. The SQL dump supplies the complete definitions rather than the truncated first 25 rows.

The phpMyAdmin `information_schema.TABLES` screenshot from 8 December 2026 at 15:16 shows all 13 tables using InnoDB and `utf8mb4_unicode_ci`. The dump itself omits an explicit engine/table-default clause on `df_cache_snapshots`; the screenshot provides the live metadata evidence for that table. Do not copy its abbreviated CREATE TABLE clause as canonical DDL without explicitly restoring InnoDB and the table collation.

## Exact row counts in this export

These counts are derived from the INSERT tuples in the SQL dump, not from InnoDB's approximate `TABLE_ROWS` estimates.

| Table | Rows |
|---|---:|
| `df_cache_operational_state` | 2,716 |
| `df_cache_snapshots` | 30 |
| `df_members` | 1 |
| `df_newsletter_audit` | 1 |
| `df_newsletter_subscribers` | 3 |
| `df_users` | 1 |
| `df_users_2fa` | 1 |
| `df_users_audit_log` | 357 |
| `df_users_confirmations` | 0 |
| `df_users_otps` | 7 |
| `df_users_remembered` | 0 |
| `df_users_resets` | 0 |
| `df_users_throttling` | 4 |
| **Total** | **3,121** |

## Complete table and column inventory

All 84 columns are listed below. Types are transcribed from the exported DDL; nullable/default details remain in the original SQL export and must be preserved when implementing repositories or migrations.

### Cache and operational persistence

- **`df_cache_operational_state`** (6 columns): `state_key varbinary(255)`, `kind varchar(16)`, `payload mediumblob`, `payload_sha256 binary(32)`, `file_mtime bigint unsigned`, `copied_at bigint unsigned`.
  - Indexes: `PRIMARY(state_key)`, `idx_df_state_kind(kind)`.
  - Export rows: 2,716.
- **`df_cache_snapshots`** (7 columns): `cache_key varbinary(255)`, `kind varchar(16)`, `market char(2)`, `fetched_at bigint unsigned`, `expires_at bigint unsigned`, `payload mediumblob`, `payload_sha256 binary(32)`.
  - Indexes: `PRIMARY(cache_key)`, `idx_df_cache_expiry(expires_at, cache_key)`.
  - Export rows: 30.
  - The exported CREATE TABLE statement omits explicit ENGINE/default charset; live metadata screenshot reports InnoDB and `utf8mb4_unicode_ci`.

### Membership and newsletter

- **`df_members`** (3 columns): `user_id int unsigned`, `role varchar(40)`, `active tinyint unsigned`.
  - Index: `PRIMARY(user_id)`.
  - Foreign key: `user_id` references `df_users(id)`, `ON DELETE CASCADE`.
  - Export rows: 1.
- **`df_newsletter_audit`** (5 columns): `id bigint unsigned`, `event_at datetime`, `actor_id int unsigned`, `action enum('export','unsubscribe','delete','import')`, `affected int unsigned`.
  - Indexes: `PRIMARY(id)`, `df_newsletter_audit_at(event_at)`.
  - Export rows: 1.
- **`df_newsletter_subscribers`** (11 columns): `id bigint unsigned`, `email varchar(254)`, `email_sha256 char(64)`, `locale varchar(2)`, `source_page varchar(190)`, `consent_version varchar(48)`, `status enum('active','unsubscribed')`, `unsubscribe_token char(64)`, `consent_at datetime`, `created_at datetime`, `updated_at datetime`.
  - Indexes: `PRIMARY(id)`, unique `uq_df_newsletter_email_hash(email_sha256)`, unique `uq_df_newsletter_unsubscribe_token(unsubscribe_token)`, `idx_df_newsletter_status(status)`.
  - Export rows: 3.

### Authentication, MFA and audit

- **`df_users`** (11 columns): `id int unsigned`, `email varchar(249)`, `password varchar(255)`, `username varchar(100)`, `status tinyint unsigned`, `verified tinyint unsigned`, `resettable tinyint unsigned`, `roles_mask int unsigned`, `registered int unsigned`, `last_login int unsigned`, `force_logout mediumint unsigned`.
  - Indexes: `PRIMARY(id)`, unique `email(email)`.
  - Export rows: 1.
- **`df_users_2fa`** (6 columns): `id bigint unsigned`, `user_id int unsigned`, `mechanism tinyint unsigned`, `seed varchar(255)`, `created_at int unsigned`, `expires_at int unsigned`.
  - Indexes: `PRIMARY(id)`, unique `user_id_mechanism(user_id, mechanism)`.
  - Export rows: 1.
- **`df_users_audit_log`** (8 columns): `id bigint unsigned`, `user_id int unsigned`, `event_at int unsigned`, `event_type varchar(128)`, `admin_id int unsigned`, `ip_address varchar(49)`, `user_agent text`, `details_json text`.
  - Indexes: `PRIMARY(id)`, `event_at(event_at)`, `user_id_event_at(user_id, event_at)`, `user_id_event_type_event_at(user_id, event_type, event_at)`.
  - Export rows: 357.
- **`df_users_confirmations`** (6 columns): `id int unsigned`, `user_id int unsigned`, `email varchar(249)`, `selector varchar(16)`, `token varchar(255)`, `expires int unsigned`.
  - Indexes: `PRIMARY(id)`, unique `selector(selector)`, `email_expires(email, expires)`, `user_id(user_id)`.
  - Export rows: 0.
- **`df_users_otps`** (7 columns): `id bigint unsigned`, `user_id int unsigned`, `mechanism tinyint unsigned`, `single_factor tinyint unsigned`, `selector varchar(24)`, `token varchar(255)`, `expires_at int unsigned`.
  - Indexes: `PRIMARY(id)`, `user_id_mechanism(user_id, mechanism)`, `selector_user_id(selector, user_id)`.
  - Export rows: 7.
- **`df_users_remembered`** (5 columns): `id bigint unsigned`, `user int unsigned`, `selector varchar(24)`, `token varchar(255)`, `expires int unsigned`.
  - Indexes: `PRIMARY(id)`, unique `selector(selector)`, `user(user)`.
  - Export rows: 0.
- **`df_users_resets`** (5 columns): `id bigint unsigned`, `user int unsigned`, `selector varchar(20)`, `token varchar(255)`, `expires int unsigned`.
  - Indexes: `PRIMARY(id)`, unique `selector(selector)`, `user_expires(user, expires)`.
  - Export rows: 0.
- **`df_users_throttling`** (4 columns): `bucket varchar(44)`, `tokens float`, `replenished_at int unsigned`, `expires_at int unsigned`.
  - Indexes: `PRIMARY(bucket)`, `expires_at(expires_at)`.
  - Export rows: 4.

## Cache payload integrity checks

The SQL export contains both cache tables' payload bytes and stored SHA-256 digests. A local verification recalculated every digest without displaying or exporting payload contents.

| Table | Rows checked | Valid SHA-256 | Invalid | Duplicate primary keys |
|---|---:|---:|---:|---:|
| `df_cache_operational_state` | 2,716 | 2,716 | 0 | 0 |
| `df_cache_snapshots` | 30 | 30 | 0 | 0 |
| **Total** | **2,746** | **2,746** | **0** | **0** |

All 30 snapshot rows in the export had `expires_at` later than the export timestamp. This is a point-in-time observation only.

## Reconciliation with the earlier dashboard

An earlier project checkpoint recorded 2,705 operational-state records and 47 commercial snapshots. This export, created later at 15:20, contains 2,716 operational-state rows and 30 snapshot rows.

- Operational state: +11 rows compared with the earlier checkpoint.
- Snapshots: -17 rows compared with the earlier checkpoint.
- The difference is not automatically a failure: state keys can be added, and snapshot retention/cleanup can change the set. However, the 17-row reduction must be reconciled against the cache inventory/cleanup logs before declaring the SQL snapshot set fully authoritative.
- InnoDB `information_schema.TABLES.TABLE_ROWS` values shown in the 15:16 screenshot are estimates, not exact counts. Do not compare them as exact row counts against INSERT tuple counts.

## R15 implications and decisions

1. The live schema already contains the two target persistence tables. R15 must extend and validate these tables, not create duplicate operational-state or snapshot stores.
2. The SchemaInspector contract now correctly includes `idx_df_state_kind(kind)`; the existing cache column and index definitions match the R15 contracts.
3. The live export does **not** contain `df_engine_schema_migrations`. The R15 migration ledger is therefore a planned new table, not an existing live object. It remains uninstalled until explicit approval.
4. The application tables for users, MFA, newsletter and audit are existing authoritative structures. Repository work must preserve their current column types, collations, indexes, defaults, token formats and foreign-key behavior; no replacement auth/newsletter schema should be invented.
5. Only one foreign-key constraint appears in the export: `df_members.user_id -> df_users.id ON DELETE CASCADE`.
6. The export contains data in authentication/security/newsletter/audit tables, including password-hash, MFA-seed, token, email and audit-related fields. The raw SQL file is intentionally **not** committed to GitHub, copied into project documentation, or included in a release/continuity kit. Only metadata and aggregate integrity results are recorded here.
7. No import, DDL, DML, production write, deployment or cutover was performed.

## Next steps

- Map the existing PHP services and repositories to these 13 tables before writing any new repository.
- Reconcile the 2,716/30 cache counts against the live operational dashboard and cleanup history.
- Keep the filesystem/SQL authority boundary unchanged until read/write ownership, locking, rollback and concurrency are tested.
- Preserve the current frontend and Admin UI unchanged.
- Complete R15 with the real Next.js build/export work and the PHP API/MySQL integration; do not treat this metadata audit as permission to install migrations.
