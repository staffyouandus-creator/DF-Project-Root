import type { Metadata } from 'next';
import Link from 'next/link';
import CollectionCard, { type CollectionItem } from '../../components/CollectionCard';
import SectionHeading from '../../components/SectionHeading';

export const metadata: Metadata = { title: 'Categorie' };

const categories: CollectionItem[] = [
  { title: 'Tecnologia', description: 'Elettronica e accessori', symbol: '⌁', tone: 'violet', category: 'tech' },
  { title: 'Casa', description: 'Arredo e accessori', symbol: '⌂', tone: 'mint', category: 'home' },
  { title: 'Fitness', description: 'Sport e allenamento', symbol: '↗', tone: 'blue' },
  { title: 'Bellezza', description: 'Cura personale', symbol: '✳', tone: 'rose' },
  { title: 'Cucina', description: 'Elettrodomestici e utensili', symbol: '◒', tone: 'amber' },
  { title: 'Bambini', description: 'Giochi ed essenziali', symbol: '♡', tone: 'slate' },
];

export default function CategoriesPage() {
  return (
    <div className="inner-page">
      <div className="page-intro">
        <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><span>Categorie</span></nav>
        <p className="eyebrow">NAVIGA IL CATALOGO</p>
        <h1>Offerte per categoria</h1>
        <p>La tassonomia è in fase di definizione. Nel fixture corrente sono attive solo tecnologia e casa.</p>
      </div>
      <SectionHeading eyebrow="CATEGORIE" title="Esplora per interesse" />
      <div className="collection-grid collection-grid--page">{categories.map((item, index) => <CollectionCard key={item.title} item={item} index={index} />)}</div>
    </div>
  );
}
