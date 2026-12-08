import Link from 'next/link';
import type { CatalogResponse } from '../../POC-CATALOG-R12/src/catalog-contract';

type CatalogItem = CatalogResponse['items'][number];

export default function ProductCard({ item }: { item: CatalogItem }) {
  const { product, offer } = item;
  const href = `/prodotto/?id=${encodeURIComponent(product.canonicalId)}&market=${offer.market}`;
  const category = product.category === 'tech' ? 'Tecnologia' : product.category === 'home' ? 'Casa' : 'In evidenza';
  const symbol = product.category === 'tech' ? '⌁' : product.category === 'home' ? '⌂' : '✦';
  const scrollToTop = () => window.scrollTo({ top: 0, left: 0, behavior: 'instant' });

  return (
    <article className="product product-card">
      <Link className={`product-card__visual product-card__visual--${product.category}`} href={href} onClick={scrollToTop} aria-label={`Apri ${product.title}`}>
        <span className="product-card__symbol" aria-hidden="true">{symbol}</span>
        <span className="product-card__visual-label">{category}</span>
        <span className="product-card__discount">-{offer.discountPercent}%</span>
      </Link>
      <div className="product-card__body">
        <div className="product-card__meta">
          <span>{product.brand}</span>
          <span>{offer.market}</span>
        </div>
        <h3><Link href={href} onClick={scrollToTop}>{product.title}</Link></h3>
        <p className="product-card__seller">{offer.merchant}</p>
        <div className="product-card__price">
          <strong className="price">{offer.price.display}</strong>
          {offer.referencePrice && <del>{offer.referencePrice.display}</del>}
        </div>
        <div className="product-card__bottom">
          <span className="freshness-pill">Prezzo {offer.price.freshness === 'fresh' ? 'aggiornato' : 'da verificare'}</span>
          <Link className="product-card__link" href={href} onClick={scrollToTop}>Dettagli prodotto <span aria-hidden="true">↗</span></Link>
        </div>
      </div>
    </article>
  );
}
