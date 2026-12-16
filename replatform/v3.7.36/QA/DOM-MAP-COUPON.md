# Live DOM map — /collezioni/coupon/

Inspection: 16 December 2026, read-only browser session. No links clicked, forms submitted, provider refreshes or writes performed.

## Main DOM order

- body
  - a.df-skip-main
  - div.df-announcement
  - header#home.df-header
  - nav.df-nav
  - main#mainContent.df-main.df-main--catalog
    - div.df-shell
      - section.df-catalog-hero.df-catalog-hero--art.df-hero-theme--mint
        - div.df-catalog-hero-copy
          - div.df-catalog-hero-breadcrumb
            - nav.df-catalog-breadcrumb
          - h1#catalog-collection-title
          - p.df-catalog-hero-description
      - section.df-collection-related
        - h2#df-collection-related-title.df-visually-hidden
        - p.df-collection-related-note
        - div.df-catalog-empty.df-collection-empty.df-catalog-empty--illustrated OR the primary product grid
        - section.df-collection-alternatives
          - h2#df-collection-alternatives-title.df-collection-alternatives-title.is-gentle
          - p.df-collection-related-note
          - div.df-catalog-products
            - article.df-product-card.is-verified (repeated)
          - p.df-product-legal
      - section.df-shopping-guide.df-shopping-guide--editorial
        - h2#df-shopping-guide-title
        - p.df-shopping-guide-intro
        - div.df-shopping-guide-columns OR locale-specific list/content blocks
          - div.df-shopping-guide-topic
            - h3
            - p
        - p.df-shopping-guide-disclaimer
      - div.df-catalog-bottom-links
        - a (Tutte le collezioni)
        - a (Top offerte)
  - footer.df-footer
    - div.df-shell
      - div.df-footer-main
      - div.df-footer-bottom
        - span.df-portal-version

## Key selectors
- HERO: section.df-catalog-hero.df-catalog-hero--art.df-hero-theme--mint
- Breadcrumb: nav.df-catalog-breadcrumb
- H1: h1#catalog-collection-title
- Intro: p.df-catalog-hero-description
- Dynamic primary + alternatives wrapper: section.df-collection-related
- Empty state: div.df-catalog-empty.df-collection-empty.df-catalog-empty--illustrated
- Alternatives: section.df-collection-alternatives
- Product grid: div.df-catalog-products
- Product card: article.df-product-card.is-verified
- Editorial: section.df-shopping-guide.df-shopping-guide--editorial
- Final links: div.df-catalog-bottom-links
- Shared footer: footer.df-footer

## Critical differences observed
- IT coupon page: primary selection empty; alternative section showed 11 cards at capture time.
- IT offerte-lampo: primary selection empty; alternatives section present.
- IT sotto-20: primary selection and alternatives have distinct copy and content.
- DE coupon: localized empty state and editorial structure differ; it uses list/content blocks rather than the Italian three-column topic layout.
- Therefore the model must be captured per market/language and slug. Do not hardcode Italian editorial structure or reuse IT copy across markets.
- Keep primary and alternative offers in one PHP-owned dynamic section; it contains the empty state, Amazon CTA and live cards. The static Next model must contain exactly one related-section marker in its place.
