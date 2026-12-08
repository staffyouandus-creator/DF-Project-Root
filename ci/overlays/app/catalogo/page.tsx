import type { Metadata } from 'next';
import Link from 'next/link';
import Catalog from '../../components/Catalog';

export const metadata: Metadata = { title: 'Catalogo offerte' };

export default function CatalogPage() {
  return (
    <div className="inner-page">
      <div className="page-intro">
        <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><span>Offerte</span></nav>
        <p className="eyebrow">CATALOGO DEALFINDER</p>
        <h1>Catalogo dimostrativo</h1>
        <p>Esplora i prodotti del fixture R12. Filtri, ordinamento e paginazione sono collegati all'API PHP read-only.</p>
        <div className="demo-notice"><span>i</span><span>Ambiente di anteprima: prezzi e prodotti sono sintetici e non acquistabili.</span></div>
      </div>
      <Catalog />
      <noscript><p>Per visualizzare i dati dimostrativi è necessario JavaScript. Questo non è il comportamento SEO definitivo del catalogo pubblico.</p></noscript>
    </div>
  );
}
