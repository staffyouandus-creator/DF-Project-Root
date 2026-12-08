import Link from 'next/link';
import Catalog from '../components/Catalog';
import CollectionCard, { type CollectionItem } from '../components/CollectionCard';
import SectionHeading from '../components/SectionHeading';

const collections: CollectionItem[] = [
  { title: 'Tecnologia', description: 'Accessori e dispositivi', symbol: '⌁', tone: 'violet', category: 'tech' },
  { title: 'Casa', description: 'Idee pratiche per ogni giorno', symbol: '⌂', tone: 'mint', category: 'home' },
  { title: 'Fitness', description: 'Allenamento e benessere', symbol: '↗', tone: 'blue' },
  { title: 'Bellezza', description: 'Cura personale e skincare', symbol: '✳', tone: 'rose' },
  { title: 'Cucina', description: 'Piccole idee, grandi risultati', symbol: '◒', tone: 'amber' },
  { title: 'Animali', description: 'Accessori per i tuoi amici', symbol: '♡', tone: 'slate' },
];

export default function Home() {
  return (
    <div className="home-page">
      <section className="home-hero">
        <div className="home-hero__grid">
          <div className="home-hero__content">
            <p className="eyebrow eyebrow--light"><span className="eyebrow-dot" /> IL NUOVO MODO DI SCOPRIRE LE OFFERTE</p>
            <h1>Scopri il nuovo catalogo DealFinder</h1>
            <p className="home-hero__lead">Meno rumore, più occasioni interessanti. Un'esperienza pensata per trovare, confrontare e valutare meglio ogni offerta.</p>
            <form className="hero-search" action="/__df_next_r13/catalogo/" method="get">
              <span className="hero-search__icon" aria-hidden="true">⌕</span>
              <label className="sr-only" htmlFor="home-search">Cerca prodotti, brand o categorie</label>
              <input id="home-search" type="search" name="q" placeholder="Cerca prodotti, brand o categorie" />
              <button type="submit">Cerca offerte <span aria-hidden="true">↗</span></button>
            </form>
            <div className="home-hero__actions">
              <Link className="button button--hero" href="/catalogo/">Esplora il catalogo demo</Link>
              <span className="hero-note">Anteprima tecnica · Dati sintetici</span>
            </div>
            <div className="hero-assurances">
              <span><i>✓</i> Prezzi con timestamp</span>
              <span><i>✓</i> Snapshot e freschezza</span>
              <span><i>✓</i> Mercati europei</span>
            </div>
          </div>
          <div className="hero-art" aria-label="Anteprima grafica del catalogo DealFinder">
            <div className="hero-art__glow" />
            <div className="hero-art__orbit hero-art__orbit--one" />
            <div className="hero-art__orbit hero-art__orbit--two" />
            <div className="hero-art__main">
              <div className="hero-art__top"><span>DEALFINDER</span><span className="hero-art__live"><i /> LAB</span></div>
              <div className="hero-art__symbol">D<span>.</span></div>
              <div className="hero-art__caption"><small>UN CATALOGO PIÙ CHIARO</small><strong>Le occasioni, senza rumore.</strong></div>
              <div className="hero-art__bottom"><span>IT · EUR</span><span>R14 PREVIEW</span></div>
            </div>
            <div className="hero-float hero-float--top"><span>↗</span><div><small>ESPERIENZA</small><strong>Più semplice</strong></div></div>
            <div className="hero-float hero-float--bottom"><span>◷</span><div><small>DATI</small><strong>Con timestamp</strong></div></div>
          </div>
        </div>
      </section>

      <section className="section home-offers">
        <SectionHeading eyebrow="SELEZIONE DEL GIORNO" title="Le offerte da scoprire" description="Una prima selezione dimostrativa, alimentata dal catalogo PHP R12." actionHref="/catalogo/" actionLabel="Tutte le offerte" />
        <Catalog compact />
      </section>

      <section className="section home-discover">
        <SectionHeading eyebrow="ESPLORA PER INTERESSE" title="Trova quello che cerchi" description="Raccolte tematiche per rendere la scoperta più immediata." actionHref="/collezioni/" actionLabel="Tutte le collezioni" />
        <div className="collection-grid collection-grid--home">
          {collections.map((item, index) => <CollectionCard key={item.title} item={item} index={index} />)}
        </div>
      </section>

      <section className="promo-feature">
        <div className="promo-feature__symbol" aria-hidden="true">%</div>
        <div className="promo-feature__copy">
          <p className="eyebrow eyebrow--light">CODICI PROMO</p>
          <h2>Il risparmio in più, quando è verificato.</h2>
          <p>I codici saranno mostrati solo quando avremo una verifica, condizioni e data di controllo documentate. Nessun codice inventato nella demo.</p>
        </div>
        <Link className="button button--light" href="/codici-promo/">Scopri la sezione <span aria-hidden="true">↗</span></Link>
      </section>

      <section className="section home-brands">
        <SectionHeading eyebrow="MARCHI" title="I brand del catalogo demo" description="Nomi sintetici usati esclusivamente per verificare la navigazione." actionHref="/brand/" actionLabel="Tutti i brand" />
        <div className="brand-cloud">
          <Link href="/brand/" className="brand-chip"><span>AL</span> AudioLab</Link>
          <Link href="/brand/" className="brand-chip"><span>HL</span> HomeLab</Link>
          <Link href="/brand/" className="brand-chip"><span>DW</span> DemoWorks</Link>
        </div>
      </section>
    </div>
  );
}
