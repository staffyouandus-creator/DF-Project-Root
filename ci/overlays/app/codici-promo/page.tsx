import type { Metadata } from 'next';
import Link from 'next/link';

export const metadata: Metadata = { title: 'Codici promo' };

export default function PromoCodesPage() {
  return (
    <div className="inner-page">
      <div className="page-intro">
        <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><span>Codici promo</span></nav>
        <p className="eyebrow">RISPARMIO VERIFICATO</p>
        <h1>Codici promo</h1>
        <p>Un codice è utile solo se funziona davvero. Questa sezione è predisposta per mostrare codice, condizioni, scadenza e ultima verifica.</p>
      </div>
      <section className="promo-empty">
        <div className="promo-empty__icon" aria-hidden="true">%</div>
        <p className="eyebrow">NESSUN CODICE NEL FIXTURE R12</p>
        <h2>Qui mostreremo solo codici verificati.</h2>
        <p>Non pubblichiamo codici di esempio spacciandoli per validi. L'integrazione dei coupon arriverà con il relativo contratto e la procedura di verifica.</p>
        <Link className="button button--primary" href="/catalogo/">Esplora il catalogo demo</Link>
      </section>
    </div>
  );
}
