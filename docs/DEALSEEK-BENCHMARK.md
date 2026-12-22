# DealSeek benchmark and implications for DealFinder

**Research date:** 8 December 2026  
**Scope:** public pages and public job descriptions. This is a product/architecture benchmark, not access to DealSeek source code or a complete technical audit.

> **Historical benchmark.** The product and technology discussion reflects the research date; it is not the current DealFinder scope. In particular, permanent price history and a replacement backend are not approved. See the [current architecture](project/ARCHITETTURA.md), [design principles](project/UI-UX.md) and [roadmap](project/ROADMAP.md).

## 1. Public product experience

The Italian homepage is organized around:
- best offers of the day;
- promo codes;
- an exploration area for offers and promotions;
- curated collections and product discovery.

The collections page exposes 14 editorial themes, including beauty, baby essentials, furniture, fitness, kitchen, pet products, fashion, home, technology, toys and snacks. It also surfaces popular offers, Amazon promo codes and top brands.

The promo-code page combines:
- product title and retailer;
- current and reference prices;
- discount percentage;
- promo-code value and a “show code” action;
- filters for category, discount, price band and sorting.

The About page describes a trust model based on daily listing analysis, manual review of price statistics, product quality and seller history, comparison with similar products, and a visible last-verification time for promo codes. These are DealSeek's own public statements, not independent proof that every listing is reviewed identically.

### Public references

- [DealSeek Italy homepage](https://it.dealseek.com/)
- [Collections](https://it.dealseek.com/collections)
- [Promo codes](https://it.dealseek.com/promo-codes)
- [About and verification policy](https://it.dealseek.com/about)

## 2. Publicly disclosed technology

Two public engineering roles provide more concrete evidence than the product pages alone:

- The Fullstack Engineer role names Next.js and Expo experiences, React/React Native, TypeScript, a shared design system, APIs, and attention to loading/error/accessibility states, motion and micro-interactions.
- The Infra Engineer role names Go services and data pipelines, with PostgreSQL, Redis, ClickHouse, Milvus, Axiom and Grafana for a large and frequently changing price catalogue, search, recommendations, collections and price history.

References:
- [DealSeek Fullstack Engineer](https://it.dealseek.com/careers/fullstack-engineer)
- [DealSeek Infra Engineer](https://it.dealseek.com/careers/backend-engineer)

**Interpretation limit:** job descriptions are public self-descriptions, not a complete architecture diagram. They do not prove that every listed technology serves every part of the Italian website. They do, however, validate Next.js/React/TypeScript as a relevant frontend direction. They do not imply that DealFinder should copy DealSeek's backend stack.

## 3. What DealFinder should adopt

### Product and information architecture

1. **Home:** hero/editorial campaign, today's best offers, promo codes, curated collections, categories and brands.
2. **Offer catalogue:** searchable and filterable feed with marketplace, category, discount, price range and sorting.
3. **Product detail:** canonical product identity, available marketplace offers, price history, verified coupons and similar products.
4. **Promo-code hub:** code, value, terms, expiry, retailer, last verification and a clear reveal/copy action.
5. **Discovery pages:** SEO-oriented categories, collections and brands.
6. **Admin/editorial:** verification queue, evidence, status, reviewer notes, scheduling and publishing controls.

### Data model boundaries

Keep these entities distinct; do not merge offers merely because their titles look similar:

- **Product:** canonical identity and stable product attributes.
- **Offer:** marketplace/seller-specific price, currency, URL, availability and last observation.
- **Price snapshot:** append-only observation with price, currency, source, quality and timestamp.
- **Coupon:** code, type/value, terms, validity, verification state and `verified_at`.
- **Marketplace:** country, locale, currency and enabled state.
- **Category / Brand / Collection:** navigable taxonomy and editorial groupings.
- **Seller:** seller identity and quality signals where supported by source data.
- **Verification record:** evidence, status, reviewer, notes and timestamps.
- **Ingestion run:** source, market, start/end, counters, errors and replay information.

The existing R12 contract and synthetic PHP fixture are only a transport/behavior prototype. They are not yet the production data model or a MySQL adapter.

### Offer trust and ranking

- Never calculate or advertise a discount without a defined, supportable reference-price policy.
- Store observation time separately from verification time.
- Treat stale snapshots as unavailable for live-price claims; expose freshness clearly.
- Do not display a coupon as verified without a recent verification record and its conditions.
- Use only grounded signals for popularity/sales; do not invent counts.
- Rank using freshness, verified discount quality, availability, seller quality and editorial status. Keep the ranking explainable and auditable.

### API boundaries

Keep the frontend independent from the storage implementation. Candidate read endpoints:

- `GET /api/v1/catalog`
- `GET /api/v1/products/{canonicalId}`
- `GET /api/v1/products/{canonicalId}/price-history`
- `GET /api/v1/coupons`
- `GET /api/v1/collections` and `/api/v1/collections/{slug}`
- `GET /api/v1/categories`
- `GET /api/v1/brands`
- `GET /api/v1/search`

Administrative write endpoints must be separately authenticated, authorized and protected against CSRF. Public catalogue reads remain read-only.

## 4. DealFinder-specific architecture constraints

The current target remains:

- Next.js App Router + React + TypeScript frontend;
- static export as the first AlterVista compatibility candidate;
- PHP same-origin API on the existing hosting;
- filesystem remains the authoritative runtime state today;
- MySQL/InnoDB is currently a verified mirror/copy, not the active source of truth;
- PHP/cron ingestion and maintenance remain separate from request-time reads;
- explicit cache and repository interfaces so external services can be introduced later.

**Important operational distinction:** the 8 December 2026 control snapshot reports 47/47 snapshot files and 2,705/2,705 operational states matching between filesystem and MySQL. This is a parity check of a mirror, not a runtime cutover. The SQL repository has been implemented and verified in isolation but is not yet connected as the active runtime repository. The filesystem remains authoritative; SQL mirror/guard are opt-in; no cutover is authorized. All remaining writers (Admin, scheduled jobs, legacy and external processes) must be inventoried and coordinated before any migration. See [the binding architecture decisions](ARCHITECTURE-DECISIONS.md).

Do not introduce Go, PostgreSQL, Redis, ClickHouse or Milvus merely to imitate DealSeek. AlterVista's available runtime and database are the binding constraints for the first production migration. Keep the API and worker boundaries clean so a future move to external services remains possible.

The currently enabled DealFinder markets remain IT, DE, FR, ES, UK, NL and PL. DealSeek's wider market coverage is not a reason to enable additional DealFinder markets without API, partner-tag, localization and QA validation.

## 5. Implementation sequence

1. **R14 product UI:** evolve the current technical shell into a coherent responsive design system and the main discovery pages, still using synthetic fixtures.
2. **Contract expansion:** define product detail, price history, coupon verification and collections without breaking the R12 catalogue contract.
3. **SQL writer audit:** complete the inventory of Admin, scheduler, legacy and external writers; preserve filesystem authority while the SQL mirror remains opt-in.
4. **Isolated SQL validation:** inspect the exact authoritative schema and SQL repository; prove transactions, concurrency, lock, revocation and rollback in staging only. Do not connect production runtime or cut over without explicit approval.
5. **Read-only integration:** only after source/schema review, add a read-only PHP adapter in isolated staging and compare it against the filesystem/fixture without changing authority.
6. **Ingestion:** connect approved marketplace sources and Creators API by market only after the data model and writer/rollback gates are settled; persist run logs, idempotency and freshness.
7. **Editorial trust:** add verification workflows for prices, coupons and seller/product quality.
8. **SEO and localization:** category, collection, brand and product metadata; canonical URLs, hreflang, sitemap and complete market-language handling.

## 6. Current status

R13/R12 is a verified technical foundation: cloud static build, dependency audit, typecheck, PHP/API smoke tests and Chromium interaction/responsive tests pass. It is not yet a DealSeek-equivalent product experience, a MySQL-backed catalogue or an AlterVista-certified release. Those are the next gates.
