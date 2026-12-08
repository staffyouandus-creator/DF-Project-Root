'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { fetchCatalog, type CatalogFilters, type CatalogResponse } from '../../POC-CATALOG-R12/src/catalog-contract';
import ProductCard from './ProductCard';

type CatalogItem = CatalogResponse['items'][number];

export default function ProductDetail() {
  const [id, setId] = useState('');
  const [market, setMarket] = useState<CatalogFilters['market']>('IT');
  const [item, setItem] = useState<CatalogItem | null>(null);
  const [similar, setSimilar] = useState<CatalogItem[]>([]);
  const [status, setStatus] = useState<'loading' | 'ready' | 'error'>('loading');
  const [snapshot, setSnapshot] = useState('unknown');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    setId(params.get('id') ?? '');
    const requestedMarket = params.get('market');
    if (requestedMarket && Object.hasOwn({ ...Object.fromEntries(Object.keys({ IT: 1, DE: 1, FR: 1, ES: 1, UK: 1, NL: 1, PL: 1 }).map(key => [key, true])) }, requestedMarket)) {
      setMarket(requestedMarket as CatalogFilters['market']);
    }
  }, []);

  useEffect(() => {
    if (!id) {
      setStatus('error');
      return;
    }
    const controller = new AbortController();
    const filters: CatalogFilters = { market, category: 'all', sort: 'featured', page: 1, pageSize: 20 };
    fetchCatalog(fetch, '/api/catalog.php', filters, controller.signal).then(data => {
      if (controller.signal.aborted) return;
      setSnapshot(data.snapshot.status);
      const found = data.items.find(candidate => candidate.product.canonicalId === id) ?? null;
      setItem(found);
      setSimilar(data.items.filter(candidate => candidate.product.canonicalId !== id).slice(0, 3));
      setStatus('ready');
    }).catch(() => {
      if (!controller.signal.aborted) setStatus('error');
    });
    return () => controller.abort();
  }, [id, market]);

  if (status === 'loading') return <div className="detail-state" role="status">Caricamento dettaglio…</div>;
  if (status === 'error') return <div className="detail-state"><h1>Dettaglio non disponibile</h1><p>Non è stato possibile recuperare il prodotto dimostrativo.</p><Link className="button" href="/catalogo/">Torna al catalogo</Link></div>;
  if (!item) return <div className="detail-state"><h1>Prodotto non disponibile</h1><p>Il prodotto potrebbe non essere presente nello snapshot corrente del marketplace.</p><Link className="button" href="/catalogo/">Torna al catalogo</Link></div>;

  const { product, offer } = item;
  return (
    <div className="product-detail-page">
      <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><Link href="/catalogo/">Catalogo</Link><span>/</span><span>{product.title}</span></nav>
      <p className="eyebrow">DETTAGLIO PRODOTTO · DATI DIMOSTRATIVI</p>
      <h1>{product.title}</h1>
      <p className="detail-subtitle">{product.brand} <span>·</span> {offer.market} <span>·</span> {offer.merchant}</p>

      <div className="detail-grid">
        <div className={`detail-visual detail-visual--${product.category}`}>
          <span aria-hidden="true">{product.category === 'tech' ? '⌁' : '⌂'}</span>
          <small>Immagine prodotto demo</small>
        </div>
        <section className="detail-price-card" aria-label="Prezzo corrente">
          <div className="detail-price-top"><span className="freshness-pill">Snapshot: {snapshot}</span><span className="product-card__discount">-{offer.discountPercent}%</span></div>
          <p className="detail-price-label">Prezzo rilevato</p>
          <strong className="detail-price">{offer.price.display}</strong>
          {offer.referencePrice && <p className="detail-reference">Prezzo di riferimento <del>{offer.referencePrice.display}</del></p>}
          <p className="detail-disclaimer">Prezzi sintetici di laboratorio: non sono offerte acquistabili e non costituiscono una verifica commerciale.</p>
          <Link className="button button--primary button--wide" href="/catalogo/">Torna alle offerte</Link>
        </section>
      </div>

      <div className="detail-information-grid">
        <section className="info-panel">
          <p className="eyebrow">ANDAMENTO</p>
          <h2>Storico prezzi</h2>
          <p>Il grafico sarà alimentato dai rilevamenti persistenti MySQL. Il fixture R12 non contiene ancora uno storico temporale completo.</p>
          <div className="history-placeholder"><span>Storico prezzi non disponibile nel prototipo</span></div>
        </section>
        <section className="info-panel">
          <p className="eyebrow">RISPARMIO</p>
          <h2>Codici promo</h2>
          <p>Nessun codice promozionale verificato è associato a questo prodotto nel fixture corrente.</p>
          <Link href="/codici-promo/" className="text-link">Come funzionerà la verifica dei codici <span aria-hidden="true">↗</span></Link>
        </section>
      </div>

      {similar.length > 0 && <section className="section detail-similar"><div className="section-heading"><div><p className="eyebrow">SCOPERTA</p><h2>Altri prodotti del catalogo demo</h2></div><Link href="/catalogo/" className="text-link">Vedi tutto <span aria-hidden="true">↗</span></Link></div><div className="product-grid">{similar.map(candidate => <ProductCard key={candidate.product.canonicalId} item={candidate} />)}</div></section>}
    </div>
  );
}
