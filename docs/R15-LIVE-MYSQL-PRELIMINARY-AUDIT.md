# R15 — Preliminary audit of the live MySQL schema

**Database:** `my_dealfinder`  
**Audit date:** 8 December 2026  
**Source:** phpMyAdmin screenshots and user-exported PDFs `1.pdf` and `2.pdf`.

## Confirmed environment and inventory

The database inventory screenshot identifies MySQL 8.0.45, default engine InnoDB, database `my_dealfinder`, and 13 tables with the `df_` prefix. All 13 listed tables use InnoDB and `utf8mb4_unicode_ci`. The table row counts shown by phpMyAdmin are estimates for InnoDB.

## Confirmed cache structures

### `df_cache_operational_state`

Columns observed (all NOT NULL):
- `state_key` varbinary(255), primary key
- `kind` varchar(16)
- `payload` mediumblob
- `payload_sha256` binary(32)
- `file_mtime` bigint unsigned
- `copied_at` bigint unsigned

Indexes observed:
- `PRIMARY` (`state_key`)
- `idx_df_state_kind` (`kind`), non-unique BTREE

The existing kind index was absent from the initial R15 SchemaInspector contract and initial migration draft. R15 now records and preserves it.

### `df_cache_snapshots`

Columns observed (all NOT NULL):
- `cache_key` varbinary(255), primary key
- `kind` varchar(16)
- `market` char(2)
- `fetched_at` bigint unsigned
- `expires_at` bigint unsigned
- `payload` mediumblob
- `payload_sha256` binary(32)

Indexes observed:
- `PRIMARY` (`cache_key`)
- `idx_df_cache_expiry` (`expires_at`, `cache_key`), non-unique BTREE

These observed structures match the corresponding R15 column and index contracts.

## Partial observations for other tables

The available first page of the column report shows:
- `df_members`: `user_id` int unsigned primary key, `role` varchar(40), `active` tinyint unsigned default 0.
- `df_newsletter_audit`: `id` bigint unsigned auto_increment primary key, `event_at` datetime, `actor_id` int unsigned, `action` enum('export','unsubscribe','delete','import'), `affected` int unsigned.
- The first four displayed columns of `df_newsletter_subscribers`: `id` bigint unsigned auto_increment primary key, `email` varchar(254), `email_sha256` char(64), `locale` varchar(2) default 'it'.

Observed index names include:
- `df_newsletter_audit_at` on `df_newsletter_audit(event_at)`
- `idx_df_newsletter_status` on `df_newsletter_subscribers(status)`
- `uq_df_newsletter_email_hash` unique on `df_newsletter_subscribers(email_sha256)`
- `uq_df_newsletter_unsubscribe_token` unique on `df_newsletter_subscribers(unsubscribe_token)`
- Additional user/security indexes listed in the PDF.

## Completeness limitations

The column query reports 84 rows in total, but the supplied PDF displays only rows 0–24. The index query reports 43 rows in total, but the supplied PDF does not show all result rows. Therefore, the schema of newsletter, user, authentication, and audit tables is not yet fully inventoried.

No application row contents, email addresses, password hashes, tokens, or other personal data were queried or copied.

## Operational boundary

This audit is metadata-only. No SQL DDL/DML has been executed, no production table has been modified, and no data has been migrated. The observed facts are preliminary and must not be treated as a complete schema dump.

## Required next step

Repeat both metadata queries with phpMyAdmin's result page size set to 100 (or export the full result set as CSV). Confirm that all 84 column rows and all 43 index rows are included before designing repositories for newsletter, user, authentication, and audit tables.
