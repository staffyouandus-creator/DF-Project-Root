import { decodeProductDetail, type ProductDetailResponse } from '../../../contracts/product-detail';
import styles from './product-detail.module.css';

function fixture(now: number): unknown {
  const url = 'https://www.amazon.it/dp/B0DEMO0001';
  const image = 'https://m.media-amazon.com/images/I/fixture-product-detail.jpg';
  return {
    schema_version: 1,
    market: 'IT',
    status: 'ready',
    canonical_id: 'df:demo-smartphone-001',
    updated_at: now - 30,
    product: {
      canonical_id: 'df:demo-smartphone-001',
      title: 'Smartphone Demo — 256 GB',
      brand: 'DemoTech',
      image,
      image_alt: 'Smartphone Demo colore grafite',
      description: 'Scheda dimostrativa: identità prodotto, offerte distinte, storico prezzi e coupon con stato di verifica esplicito.',
      category: 'Smartphone',
    },
    offers: [
      {
        offer_id: 'demo-offer-verified', market: 'IT', seller_id: 'amazon-it', seller_name: 'Amazon.it',
        price_amount: 499, price_currency: 'EUR', price_display: '499,00 €', old_price_amount: 599,
        discount_percent: 17, availability: 'in_stock', url, source: 'creators-api', status: 'verified',
        observed_at: now - 60, verified_at: now - 45,
      },
      {
        offer_id: 'demo-offer-unverified', market: 'IT', seller_id: 'partner-demo', seller_name: 'Partner dimostrativo',
        price_amount: 479, price_currency: 'EUR', price_display: '479,00 €', old_price_amount: null,
        discount_percent: null, availability: 'unknown', url, source: 'editorial', status: 'unverified',
        observed_at: now - 90, verified_at: null,
      },
    ],
    price_history: [
      { observed_at: now - 25 * 86400, price_amount: 599, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
      { observed_at: now - 20 * 86400, price_amount: 579, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
      { observed_at: now - 15 * 86400, price_amount: 549, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
      { observed_at: now - 10 * 86400, price_amount: 529, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
      { observed_at: now - 5 * 86400, price_amount: 519, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
      { observed_at: now - 60, price_amount: 499, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
    ],
    coupons: [
      {
        coupon_id: 'demo-coupon-verified', code: 'DEMO10', kind: 'percentage', value: 10, currency: null,
        terms: 'Esempio sintetico: codice verificato per la dimostrazione.', valid_from: now - 3600,
        valid_until: now + 7 * 86400, url, status: 'verified', verified_at: now - 120,
      },
      {
        coupon_id: 'demo-coupon-unverified', code: 'CHECK-ME', kind: 'percentage', value: 5, currency: null,
        terms: 'Codice di esempio non verificato: non utilizzabile come offerta confermata.', valid_from: null,
        valid_until: null, url: null, status: 'unverified', verified_at: null,
      },
    ],
    similar_products: [
      { canonical_id: 'df:demo-smartphone-002', title: 'Smartphone Demo — 128 GB', image },
      { canonical_id: 'df:demo-smartphone-003', title: 'Smartphone Demo — Pro', image },
    ],
  };
}

function dateLabel(timestamp: number): string {
  return new Date(timestamp * 1000).toLocaleDateString('it-IT', { day: '2-digit', month: 'short' });
}

export default function ProductDetailLab() {
  const now = Math.floor(Date.now() / 1000);
  const decoded = decodeProductDetail(fixture(now), 'IT', now);
  if (!decoded.ok || decoded.value.status !== 'ready' || !decoded.value.product) {
    throw new Error('Product Detail fixture non valida');
  }
  const data: ProductDetailResponse = decoded.value;
  const product = data.product!;
  const history = data.price_history;
  const values = history.map(point => point.price_amount);
  const min = Math.min(...values);
  const max = Math.max(...values);
  const spread = Math.max(1, max - min);
  const points = history.map((point, index) => {
    const x = 36 + (index * 548) / Math.max(1, history.length - 1);
    const y = 150 - ((point.price_amount - min) / spread) * 112;
    return { x, y, point };
  });
  const line = points.map(point => point.x + ',' + point.y).join(' ');

  return <main className={styles.page}>
    <p className={styles.eyebrow}>DEALFINDER · PRODUCT DETAIL LAB</p>
    <div className={styles.notice}>Fixture sintetica — nessun prezzo, coupon o venditore live. Il laboratorio non è una pagina pubblica.</div>
    <nav className={styles.breadcrumb} aria-label="Percorso">Catalogo <span>/</span> Smartphone <span>/</span> {product.brand}</nav>
    <section className={styles.hero} aria-labelledby="product-title">
      <div className={styles.media}>
        {product.image && <img src={product.image} alt={product.image_alt ?? product.title} loading="lazy"/>}
        <span className={styles.mediaTag}>Scheda dimostrativa</span>
      </div>
      <div className={styles.identity}>
        <p className={styles.brand}>{product.brand} · {product.category}</p>
        <h1 id="product-title">{product.title}</h1>
        <p className={styles.description}>{product.description}</p>
        <div className={styles.identityMeta}><span>ID canonico</span><code>{product.canonical_id}</code></div>
        <div className={styles.identityMeta}><span>Snapshot aggiornato</span><time dateTime={new Date(data.updated_at! * 1000).toISOString()}>{new Date(data.updated_at! * 1000).toLocaleString('it-IT')}</time></div>
      </div>
    </section>

    <section className={styles.section} aria-labelledby="offers-title">
      <div className={styles.sectionHead}><div><p className={styles.kicker}>CONFRONTO</p><h2 id="offers-title">Offerte disponibili</h2></div><span className={styles.count}>{data.offers.length} offerte nel campione</span></div>
      <div className={styles.offerGrid}>
        {data.offers.map(offer => <article className={styles.offer} key={offer.offer_id}>
          <div className={styles.offerTop}><strong>{offer.seller_name ?? 'Venditore non indicato'}</strong><span className={offer.status === 'verified' ? styles.verified : styles.unverified}>{offer.status === 'verified' ? 'Verificata' : offer.status === 'expired' ? 'Scaduta' : 'Da verificare'}</span></div>
          <p className={styles.price}>{offer.price_display}</p>
          {offer.old_price_amount !== null && <p className={styles.reference}>Prezzo di riferimento: {offer.old_price_amount.toFixed(2).replace('.', ',')} €</p>}
          {offer.discount_percent !== null && <span className={styles.discount}>-{offer.discount_percent}%</span>}
          <p className={styles.availability}>Disponibilità: {offer.availability === 'in_stock' ? 'Disponibile' : offer.availability === 'out_of_stock' ? 'Non disponibile' : 'Non verificata'}</p>
          <p className={styles.observed}>Rilevata il {new Date(offer.observed_at * 1000).toLocaleString('it-IT')}</p>
          {offer.status === 'verified' && <a className={styles.cta} href={offer.url} target="_blank" rel="sponsored noopener noreferrer">Vai all'offerta <span aria-hidden="true">↗</span></a>}
          {offer.status !== 'verified' && <p className={styles.noCta}>Link non attivato: offerta non verificata.</p>}
        </article>)}
      </div>
    </section>

    <section className={styles.section} aria-labelledby="history-title">
      <div className={styles.sectionHead}><div><p className={styles.kicker}>ANDAMENTO</p><h2 id="history-title">Storico dei prezzi</h2></div><span className={styles.count}>{history.length} rilevazioni</span></div>
      <div className={styles.chartCard}>
        <div className={styles.chartSummary}><span>Prezzo minimo nel campione</span><strong>{min.toFixed(2).replace('.', ',')} €</strong></div>
        <svg className={styles.chart} viewBox="0 0 620 190" role="img" aria-label="Grafico sintetico dello storico prezzi">
          <line x1="36" y1="150" x2="584" y2="150" className={styles.axis}/>
          <line x1="36" y1="38" x2="584" y2="38" className={styles.gridLine}/>
          <line x1="36" y1="94" x2="584" y2="94" className={styles.gridLine}/>
          <polyline points={line} className={styles.priceLine}/>
          {points.map(({ x, y, point }) => <g key={point.observed_at}><circle cx={x} cy={y} r="4.5" className={styles.pricePoint}/><text x={x} y="176" textAnchor="middle" className={styles.chartLabel}>{dateLabel(point.observed_at)}</text></g>)}
        </svg>
        <p className={styles.chartFootnote}>Le rilevazioni sono ordinate cronologicamente. Nessuna previsione o prezzo futuro viene stimato.</p>
      </div>
    </section>

    <section className={styles.section} aria-labelledby="coupons-title">
      <div className={styles.sectionHead}><div><p className={styles.kicker}>RISPARMIO</p><h2 id="coupons-title">Coupon e promozioni</h2></div><span className={styles.count}>{data.coupons.length} codici nel campione</span></div>
      <div className={styles.couponGrid}>
        {data.coupons.map(coupon => <article className={styles.coupon} key={coupon.coupon_id}>
          <div className={styles.offerTop}><strong>{coupon.code ?? 'Promozione automatica'}</strong><span className={coupon.status === 'verified' ? styles.verified : styles.unverified}>{coupon.status === 'verified' ? 'Verificato' : coupon.status === 'expired' ? 'Scaduto' : 'Non verificato'}</span></div>
          <p className={styles.couponValue}>{coupon.kind === 'percentage' ? String(coupon.value) + '% di sconto' : coupon.kind === 'amount' ? String(coupon.value) + ' ' + String(coupon.currency) : coupon.kind === 'free_shipping' ? 'Spedizione gratuita' : 'Promozione'}</p>
          {coupon.terms && <p className={styles.description}>{coupon.terms}</p>}
          {coupon.verified_at !== null && <p className={styles.observed}>Verificato il {new Date(coupon.verified_at * 1000).toLocaleString('it-IT')}</p>}
          {coupon.status === 'verified' && coupon.url && <a className={styles.secondaryCta} href={coupon.url} target="_blank" rel="sponsored noopener noreferrer">Apri il prodotto</a>}
        </article>)}
      </div>
    </section>

    <section className={styles.section} aria-labelledby="similar-title">
      <div className={styles.sectionHead}><div><p className={styles.kicker}>ALTERNATIVE</p><h2 id="similar-title">Prodotti simili</h2></div></div>
      <div className={styles.similarGrid}>{data.similar_products.map(item => <article className={styles.similar} key={item.canonical_id}>
        {item.image && <img src={item.image} alt="" loading="lazy"/>}<div><strong>{item.title}</strong><small>{item.canonical_id}</small></div>
      </article>)}</div>
    </section>
  </main>;
}
