import Link from 'next/link';

export type CollectionItem = {
  title: string;
  description: string;
  symbol: string;
  tone: 'violet' | 'blue' | 'mint' | 'amber' | 'rose' | 'slate';
  category?: 'tech' | 'home';
};

export default function CollectionCard({ item, index }: { item: CollectionItem; index: number }) {
  const href = item.category ? `/catalogo/?category=${item.category}` : '/catalogo/';
  return (
    <Link className={`collection-card collection-card--${item.tone}`} href={href}>
      <span className="collection-card__number">{String(index + 1).padStart(2, '0')}</span>
      <span className="collection-card__symbol" aria-hidden="true">{item.symbol}</span>
      <span className="collection-card__copy"><strong>{item.title}</strong><small>{item.description}</small></span>
      <span className="collection-card__arrow" aria-hidden="true">↗</span>
    </Link>
  );
}
