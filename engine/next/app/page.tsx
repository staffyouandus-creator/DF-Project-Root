import {
  HOME_OFFERS_API_PATH,
  HOME_OFFERS_MARKETS,
  HOME_OFFERS_SCHEMA_VERSION,
  type HomeOffersStatus,
} from '../../contracts/home-offers';

const statuses: HomeOffersStatus[] = ['ready', 'empty', 'disabled', 'unavailable'];

export default function EngineContractsPage() {
  return (
    <main className="document">
      <p className="eyebrow">DEALFINDER · ENGINE LAB</p>
      <h1>Contratti applicativi verificati</h1>
      <p className="intro">
        Superficie tecnica generata esclusivamente nella CI. Non è una pagina del sito pubblico
        e non viene distribuita su AlterVista.
      </p>
      <section aria-labelledby="home-offers-title">
        <h2 id="home-offers-title">Homepage offers API · v{HOME_OFFERS_SCHEMA_VERSION}</h2>
        <dl>
          <div><dt>Endpoint PHP</dt><dd><code>{HOME_OFFERS_API_PATH}</code></dd></div>
          <div><dt>Metodo</dt><dd>GET / HEAD · sola lettura</dd></div>
          <div><dt>Marketplace</dt><dd>{HOME_OFFERS_MARKETS.join(' · ')}</dd></div>
          <div><dt>Stati ammessi</dt><dd>{statuses.join(' · ')}</dd></div>
        </dl>
      </section>
      <p className="notice">
        Il frontend pubblico e l'Admin PHP restano invariati. Next.js viene compilato qui
        per verificare App Router, TypeScript e i contratti condivisi; non richiede un runtime
        Node sul server AlterVista.
      </p>
    </main>
  );
}
