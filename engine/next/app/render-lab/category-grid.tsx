// First isolated rendering candidate: preserve exact legacy card/grid DOM.
// View-model strings are already resolved by the source PHP locale/routing layer.
export type CategoryTile={href:string;ariaLabel:string;image:string;label:string};
export function CategoryGrid({cards}:{cards:readonly CategoryTile[]}){
 return <div className="df-category-grid df-catalog-category-grid">{cards.map(card=><a key={card.href} className="df-category-card" href={card.href} aria-label={card.ariaLabel}><img src={card.image} alt="" loading="lazy" decoding="async"/><span className="df-category-label">{card.label}</span></a>)}</div>;
}
