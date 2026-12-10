import {ArticleNavigation,type NavigationInput} from './article-navigation';
import cases from './fixtures.generated.json';
export default function Page(){return <main><h1>Blog navigation lab — synthetic fixtures</h1>{(cases as {id:string;input:NavigationInput;legacy:string}[]).map(c=><section key={c.id} data-case={c.id}><ArticleNavigation {...c.input}/></section>)}</main>}
