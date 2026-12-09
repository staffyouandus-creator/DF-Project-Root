import {CategoryGrid} from './category-grid';
import data from './category-grid-data.json';
import prepublication from './prepublication-grid-data.json';
export default function RenderLab(){return <main><h1>DealFinder · Rendering Lab</h1><p>Fixture R17 R2: griglia categorie, non pubblicabile.</p>{Object.entries(data).map(([lang,cards])=><section key={lang} data-fixture-locale={lang} lang={lang}><CategoryGrid cards={cards}/></section>)}{Object.entries(prepublication).map(([lang,model])=><section key={lang} data-prepublication-locale={lang}><CategoryGrid cards={model.cards}/></section>)}</main>}
