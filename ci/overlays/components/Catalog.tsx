'use client';

import { useEffect, useMemo, useState } from 'react';
import {
  fetchCatalog,
  MARKET_CURRENCIES,
  type CatalogFilters,
  type CatalogResponse,
  type Market,
  type Category,
  type SortOrder,
} from '../../POC-CATALOG-R12/src/catalog-contract';
import ProductCard from './ProductCard';

const initial: CatalogFilters = {
  market: 'IT',
  category: 'all',
  sort: 'featured',
  page: 1,
  pageSize: 4,
};

type Result = { key: string; data: CatalogResponse; expires: number };

export default function Catalog({ compact = false }: { compact?: boolean }) {
  const [filters, setFilters] = useState<CatalogFilters>(() => ({
    ...initial,
    pageSize: 4,
  }));
  const [search, setSearch] = useState('');
  const [result, setResult] = useState<Result | null>(null);
  const [failure, setFailure] = useState<{ key: string; message: string } | null>(null);
  const [retry, setRetry] = useState(0);
  const [expired, setExpired] = useState<string | null>(null);
  const key = JSON.stringify(filters) + ':' + retry;

  useEffect(() => {
    if (compact) return;
    const params = new URLSearchParams(window.location.search);
    const query = params.get('q') ?? '';
    const category = params.get('category');
    if (query) {
      setSearch(query);
      setFilters(previous => ({ ...previous, page: 1, pageSize: 12 }));
    } else if (category === 'tech' || category === 'home') {
      setFilters(previous => ({ ...previous, category, page: 1 }));
    }
  }, [compact]);

  useEffect(() => {
    const controller = new AbortController();
    const start = performance.now();
    let timer: ReturnType<typeof setTimeout> | undefined;
    fetchCatalog(fetch, '/api/catalog.php', filters, controller.signal).then(data => {
      if (controller.signal.aborted) return;
      const ages = [data.snapshot.ageSeconds ?? 3300, ...data.items.map(item => item.offer.price.ageSeconds)];
      const expires = start + Math.max(0, 3300 - Math.max(...ages)) * 1000;
      setResult({ key, data, expires });
      if (data.snapshot.status === 'fresh') {
        if (performance.now() >= expires) setExpired(key);
        else timer = setTimeout(() => setExpired(key), expires - performance.now());
      }
    }).catch(() => {
      if (!controller.signal.aborted) setFailure({ key, message: 'Catalogo temporaneamente non disponibile.' });
    });
    return () => {
      controller.abort();
      if (timer !== undefined) clearTimeout(timer);
    };
  }, [filters, key]);

  const visible = result?.key === key && expired !== key ? result.data : null;
  const error = failure?.key === key ? failure.message : null;
  const items = useMemo(() => {
    const all = visible?.items ?? [];
    const query = search.trim().toLocaleLowerCase('it');
    if (!query) return all;
    return all.filter(({ product, offer }) =>
      [product.title, product.brand, product.category, offer.merchant]
        .some(value => value.toLocaleLowerCase('it').includes(query))
    );
  }, [visible, search]);

  function update(patch: Partial<CatalogFilters>) {
    setFilters(previous => ({ ...previous, ...patch, page: 1 }));
    setRetry(value => value + 1);
  }
  function go(page: number) {
    setFilters(previous => ({ ...previous, page }));
    setRetry(value => value + 1);
  }

  const total = visible ? (search.trim() ? items.length : visible.pagination.total) : 0;
  const statusText = error
    ?? (expired === key
      ? 'Dati scaduti. Aggiorna per riprovare.'
      : visible
        ? `${total} risultati · Snapshot: ${visible.snapshot.status}`
        : 'Caricamento…');

  return (
    <section className={`catalog-shell ${compact ? 'catalog-shell--compact' : ''}`} aria-label="Risultati catalogo">
      {!compact && (
        <>
          <div className="catalog-toolbar">
            <div>
              <p className="eyebrow">CATALOGO · MERCATI EUROPEI</p>
              <h2>Offerte disponibili</h2>
            </div>
            <label className="catalog-search">
              <span className="sr-only">Cerca nel catalogo</span>
              <span aria-hidden="true">⌕</span>
              <input type="search" value={search} onChange={event => setSearch(event.target.value)} placeholder="Cerca prodotto o brand" />
            </label>
          </div>
          <fieldset className="filters">
            <legend>Filtri</legend>
            <label>Marketplace
              <select value={filters.market} onChange={event => update({ market: event.target.value as Market })}>
                {Object.keys(MARKET_CURRENCIES).map(market => <option key={market} value={market}>{market}</option>)}
              </select>
            </label>
            <label>Categoria
              <select value={filters.category} onChange={event => update({ category: event.target.value as Category })}>
                <option value="all">Tutte</option>
                <option value="tech">Tecnologia</option>
                <option value="home">Casa</option>
              </select>
            </label>
            <label>Ordina
              <select value={filters.sort} onChange={event => update({ sort: event.target.value as SortOrder })}>
                <option value="featured">In evidenza</option>
                <option value="price_asc">Prezzo crescente</option>
                <option value="price_desc">Prezzo decrescente</option>
              </select>
            </label>
            <label>Risultati per pagina
              <select value={filters.pageSize} onChange={event => update({ pageSize: Number(event.target.value) })}>
                <option value={2}>2</option>
                <option value={4}>4</option>
                <option value={8}>8</option>
                <option value={12}>12</option>
              </select>
            </label>
          </fieldset>
        </>
      )}

      {!compact && <div className="catalog-status" role="status" aria-live="polite">{statusText}</div>}
      {(error || expired === key) && !compact && (
        <button className="button button--secondary" onClick={() => setRetry(value => value + 1)}>Riprova</button>
      )}

      {visible && items.length > 0 && (
        <div className="product-grid">
          {items.map(item => <ProductCard key={item.product.canonicalId} item={item} />)}
        </div>
      )}

      {visible && items.length === 0 && (
        <div className="empty-state">
          <span aria-hidden="true">⌕</span>
          <h3>{search ? 'Nessun risultato per questa ricerca' : 'Nessuna offerta disponibile'}</h3>
          <p>Prova a modificare i filtri o a scegliere un altro marketplace.</p>
        </div>
      )}

      {!visible && !error && !compact && (
        <div className="catalog-loading">
          <span className="loading-dot" /> Caricamento delle offerte dimostrative…
        </div>
      )}

      {visible && !compact && !search.trim() && (
        <nav className="pagination" aria-label="Paginazione">
          <button className="button button--secondary" disabled={filters.page === 1} onClick={() => go(filters.page - 1)}>Precedente</button>
          <span>Pagina {filters.page}</span>
          <button className="button button--secondary" disabled={!visible.pagination.hasMore || filters.page >= 50} onClick={() => go(filters.page + 1)}>Successiva</button>
        </nav>
      )}
    </section>
  );
}
