import Link from 'next/link';

export default function SiteFooter() {
  return (
    <footer className="site-footer">
      <div className="site-footer__inner">
        <div className="site-footer__brand">
          <Link className="brand brand--footer" href="/"><span className="brand-mark" aria-hidden="true">D</span><span className="brand-word">DealFinder</span><span className="brand-period" aria-hidden="true">.</span></Link>
          <p>Un modo più chiaro per scoprire le occasioni che contano.</p>
        </div>
        <div className="site-footer__links">
          <Link href="/catalogo/">Offerte</Link>
          <Link href="/codici-promo/">Codici promo</Link>
          <Link href="/collezioni/">Collezioni</Link>
          <Link href="/categorie/">Categorie</Link>
          <Link href="/brand/">Brand</Link>
        </div>
        <div className="site-footer__note">
          <span className="lab-indicator"><i /> Anteprima tecnica</span>
          <small>Dati sintetici · Non indicizzato · Nessun acquisto disponibile</small>
        </div>
      </div>
      <div className="site-footer__bottom"><span>© DealFinder</span><span>Costruito per scegliere meglio.</span></div>
    </footer>
  );
}
