'use client';

import { useEffect, useRef, useState, type FormEvent } from 'react';
import { HOME_OFFERS_MARKETS, isHomeOffersMarket, type HomeOffersMarket } from '../../../contracts/home-offers';
import { readProductDetail, type ProductDetailRead } from '../../../contracts/product-detail-client';
import type { ProductDetailResponse } from '../../../contracts/product-detail';
import styles from './product-detail.module.css';

const marketLabels: Record<HomeOffersMarket, string> = {
  IT: 'Amazon.it', DE: 'Amazon.de', FR: 'Amazon.fr', ES: 'Amazon.es',
  UK: 'Amazon.co.uk', NL: 'Amazon.nl', PL: 'Amazon.pl',
};

function dateTime(timestamp: number): string {
  return new Date(timestamp * 1000).toLocaleString('it-IT');
}

function stateLabel(result: ProductDetailRead | null): string {
  if (result === null) return 'Inserisci un ASIN e avvia la lettura dello snapshot.';
  if (result.kind === 'failure') {
    if (result.reason === 'expired') return 'Dati scaduti: non vengono presentati come correnti.';
    if (result.reason === 'network') return 'Servizio temporaneamente non disponibile.';
    return 'ASIN o risposta non valida.';
  }
  if (result.value.status === 'ready') return 'Scheda caricata · campione primario';
  if (result.value.status === 'not_found') return 'Prodotto non presente nello snapshot primario corrente.';
  return 'Marketplace o sorgente non disponibile.';
}

function ProductDetailContent({ data }: { data: ProductDetailResponse }) {
  const product = data.product;
  if (data.status !== 'ready' || product === null) return null;
  const history = data.price_history;
  const values = history.map(point => point.price_amount);
  const min = values.length ? Math.min(...values) : 0;
  const max = values.length ? Math.max(...values) : 0;
  const spread = Math.max(1, max - min);
  const points = history.map((point, index) => ({
    x: 36 + (index * 548) / Math.max(1, history.length - 1),
    y: 150 - ((point.price_amount - min) / spread) * 112,
    point,
  }));
  const line = points.map(point => point.x + ',' + point.y).join(' ');

  return <>
    <div className={styles.notice}>
      Dati letti esclusivamente dallo snapshot primario già disponibile. Questa vista non rappresenta l'intero catalogo e non esegue aggiornamenti API.
    </div>
    <nav className={styles.breadcrumb} aria-label="Percorso">
      Catalogo <span>/</span> {data.market} <span>/</span> {product.brand ?? 'Prodotto'}
    </nav>
    <section className={styles.hero} aria-labelledby="product-title">
      <div className={styles.media}>
        {product.image && <img src={product.image} alt={product.image_alt ?? product.title} loading="lazy" />}
        <span className={styles.mediaTag}>Snapshot verificato</span>
      </div>
      <div className={styles.identity}>
        <p className={styles.brand}>{product.brand ?? 'Marca non disponibile'} · {product.category ?? 'Categoria non disponibile'}</p>
        <h2 id="product-title">{product.title}</h2>
        {product.description && <p className={styles.description}>{product.description}</p>}
        <div className={styles.identityMeta}><span>ID canonico</span><code>{product.canonical_id}</code></div>
        {data.updated_at !== null && <div className={styles.identityMeta}><span>Rilevazione</span><time dateTime={new Date(data.updated_at * 1000).toISOString()}>{dateTime(data.updated_at)}</time></div>}
      </div>
    </section>

    <section className={styles.section} aria-labelledby="offers-title">
      <div className={styles.sectionHead}>
        <div><p className={styles.kicker}>CONFRONTO</p><h2 id="offers-title">Offerte disponibili</h2></div>
        <span className={styles.count}>{data.offers.length} offerte nel campione</span>
      </div>
      {data.offers.length === 0
        ? <p className={styles.empty}>Il prodotto è presente, ma lo snapshot non contiene un prezzo numerico verificato.</p>
        : <div className={styles.offerGrid}>
          {data.offers.map(offer => <article className={styles.offer} key={offer.offer_id} data-testid="product-offer">
            <div className={styles.offerTop}>
              <strong>{offer.seller_name ?? marketLabels[offer.market]}</strong>
              <span className={offer.status === 'verified' ? styles.verified : styles.unverified}>{offer.status === 'verified' ? 'Verificata' : offer.status === 'expired' ? 'Scaduta' : 'Da verificare'}</span>
            </div>
            <p className={styles.price}>{offer.price_display}</p>
            {offer.old_price_display && <p className={styles.reference}>Prezzo precedente: {offer.old_price_display}</p>}
            {offer.discount_display && <span className={styles.discount}>{offer.discount_display}</span>}
            <p className={styles.availability}>Disponibilità: non verificata nello snapshot primario</p>
            <p className={styles.observed}>Rilevata il {dateTime(offer.observed_at)}</p>
            {offer.status === 'verified'
              ? <a className={styles.cta} href={offer.url} target="_blank" rel="sponsored noopener noreferrer">Vai all'offerta <span aria-hidden="true">↗</span></a>
              : <p className={styles.noCta}>Link non attivato: offerta non verificata.</p>}
          </article>)}
        </div>}
    </section>

    <section className={styles.section} aria-labelledby="history-title">
      <div className={styles.sectionHead}>
        <div><p className={styles.kicker}>ANDAMENTO</p><h2 id="history-title">Storico dei prezzi</h2></div>
        <span className={styles.count}>{history.length} rilevazioni</span>
      </div>
      {history.length === 0
        ? <p className={styles.empty}>Storico prezzi non disponibile nello snapshot primario.</p>
        : <div className={styles.chartCard}>
          <div className={styles.chartSummary}><span>Prezzo minimo nel campione storico</span><strong>{min.toFixed(2).replace('.', ',')} €</strong></div>
          <svg className={styles.chart} viewBox="0 0 620 190" role="img" aria-label="Grafico dello storico prezzi">
            <line x1="36" y1="150" x2="584" y2="150" className={styles.axis} />
            <line x1="36" y1="38" x2="584" y2="38" className={styles.gridLine} />
            <line x1="36" y1="94" x2="584" y2="94" className={styles.gridLine} />
            <polyline points={line} className={styles.priceLine} />
            {points.map(({ x, y, point }) => <g key={point.observed_at}><circle cx={x} cy={y} r="4.5" className={styles.pricePoint} /><text x={x} y="176" textAnchor="middle" className={styles.chartLabel}>{new Date(point.observed_at * 1000).toLocaleDateString('it-IT')}</text></g>)}
          </svg>
        </div>}
    </section>

    <section className={styles.section} aria-labelledby="coupons-title">
      <div className={styles.sectionHead}>
        <div><p className={styles.kicker}>RISPARMIO</p><h2 id="coupons-title">Coupon e promozioni</h2></div>
        <span className={styles.count}>{data.coupons.length} coupon nel campione</span>
      </div>
      {data.coupons.length === 0
        ? <p className={styles.empty}>Nessun coupon verificato disponibile nei dati correnti.</p>
        : <div className={styles.couponGrid}>
          {data.coupons.map(coupon => <article className={styles.coupon} key={coupon.coupon_id}>
            <div className={styles.offerTop}><strong>{coupon.code ?? 'Promozione automatica'}</strong><span className={coupon.status === 'verified' ? styles.verified : styles.unverified}>{coupon.status === 'verified' ? 'Verificato' : coupon.status === 'expired' ? 'Scaduto' : 'Non verificato'}</span></div>
            <p className={styles.couponValue}>{coupon.kind === 'percentage' ? String(coupon.value) + '% di sconto' : coupon.kind === 'amount' ? String(coupon.value) + ' ' + String(coupon.currency) : coupon.kind === 'free_shipping' ? 'Spedizione gratuita' : 'Promozione'}</p>
            {coupon.terms && <p className={styles.description}>{coupon.terms}</p>}
            {coupon.verified_at !== null && <p className={styles.observed}>Verificato il {dateTime(coupon.verified_at)}</p>}
            {coupon.status === 'verified' && coupon.url && <a className={styles.secondaryCta} href={coupon.url} target="_blank" rel="sponsored noopener noreferrer">Apri il prodotto</a>}
          </article>)}
        </div>}
    </section>

    <section className={styles.section} aria-labelledby="similar-title">
      <div className={styles.sectionHead}><div><p className={styles.kicker}>ALTERNATIVE</p><h2 id="similar-title">Prodotti simili</h2></div></div>
      {data.similar_products.length === 0
        ? <p className={styles.empty}>Non sono ancora registrate relazioni tra prodotti.</p>
        : <div className={styles.similarGrid}>{data.similar_products.map(item => <article className={styles.similar} key={item.canonical_id}>
          {item.image && <img src={item.image} alt="" loading="lazy" />}
          <div><strong>{item.title}</strong><small>{item.canonical_id}</small></div>
        </article>)}</div>}
    </section>
  </>;
}

export default function ProductDetailClient() {
  const [asin, setAsin] = useState('');
  const [market, setMarket] = useState<HomeOffersMarket>('IT');
  const [busy, setBusy] = useState(false);
  const [result, setResult] = useState<ProductDetailRead | null>(null);
  const active = useRef<AbortController | null>(null);

  useEffect(() => {
    const query = new URLSearchParams(window.location.search);
    const initialAsin = query.get('asin');
    const initialMarket = query.get('market');
    if (initialAsin && /^[A-Z0-9]{10}$/i.test(initialAsin)) setAsin(initialAsin.toUpperCase());
    if (isHomeOffersMarket(initialMarket)) setMarket(initialMarket);
    return () => { active.current?.abort(); active.current = null; };
  }, []);

  async function load(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const id = asin.trim().toUpperCase();
    if (active.current) { active.current.abort(); active.current = null; }
    setBusy(false);
    setResult(null);
    if (!/^[A-Z0-9]{10}$/.test(id)) {
      setResult({ kind: 'failure', reason: 'invalid_contract' });
      return;
    }
    setAsin(id);
    const url = new URL(window.location.href);
    url.searchParams.set('market', market);
    url.searchParams.set('asin', id);
    window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);

    const controller = new AbortController();
    active.current = controller;
    setBusy(true);
    try {
      const value = await readProductDetail(id, market, (input, init) => fetch(input, { ...init, signal: controller.signal }));
      if (active.current === controller && !controller.signal.aborted) setResult(value);
    } finally {
      if (active.current === controller) {
        active.current = null;
        setBusy(false);
      }
    }
  }

  const data = result?.kind === 'response' && result.value.status === 'ready' ? result.value : null;

  return <main className={styles.page}>
    <p className={styles.eyebrow}>DEALFINDER · NEXT.JS LAB</p>
    <h1 className={styles.labTitle}>Product Detail Lab</h1>
    <form className={styles.lookup} onSubmit={load}>
      <label className={styles.lookupField}>ASIN
        <input className={styles.lookupInput} aria-label="ASIN" value={asin} maxLength={10} autoComplete="off" spellCheck={false} onChange={event => setAsin(event.target.value.toUpperCase())} placeholder="B000000001" required />
      </label>
      <label className={styles.lookupField}>Marketplace
        <select className={styles.lookupSelect} aria-label="Marketplace" value={market} onChange={event => { if (isHomeOffersMarket(event.target.value)) setMarket(event.target.value); }}>
          {HOME_OFFERS_MARKETS.map(code => <option key={code} value={code}>{marketLabels[code]}</option>)}
        </select>
      </label>
      <button className={styles.lookupButton} type="submit" disabled={busy}>{busy ? 'Lettura in corso…' : 'Carica scheda'}</button>
    </form>
    <p className={styles.state} role="status" aria-live="polite">{stateLabel(result)}</p>
    {data && <ProductDetailContent data={data} />}
  </main>;
}
