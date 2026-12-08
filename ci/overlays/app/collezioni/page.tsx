import type { Metadata } from 'next';
import Link from 'next/link';
import CollectionCard, { type CollectionItem } from '../../components/CollectionCard';
import SectionHeading from '../../components/SectionHeading';

export const metadata: Metadata = { title: 'Collezioni' };

const collections: CollectionItem[] = [
  { title: 'Bellezza e cura della pelle', description: 'Cura personale e skincare', symbol: '✳', tone: 'rose' },
  { title: 'Essenziali per bebè', description: 'Idee per i più piccoli', symbol: '♡', tone: 'amber' },
  { title: 'Arredamento', description: 'Spazi da vivere', symbol: '⌂', tone: 'mint', category: 'home' },
  { title: 'Fitness e allenamento', description: 'Movimento quotidiano', symbol: '↗', tone: 'blue' },
  { title: 'Cucina', description: 'Strumenti e accessori', symbol: '◒', tone: 'amber' },
  { title: 'Oltre il 40% di sconto', description: 'Selezioni ad alto sconto', symbol: '％', tone: 'violet' },
  { title: 'Animali domestici', description: 'Accessori e cura', symbol: '♡', tone: 'slate' },
  { title: 'Meno di 5 €', description: 'Piccole occasioni', symbol: '€', tone: 'mint' },
  { title: 'Fashion', description: 'Stile e accessori', symbol: '✦', tone: 'rose' },
  { title: 'Serata romantica', description: 'Idee da condividere', symbol: '♡', tone: 'rose' },
  { title: 'Casa', description: 'Soluzioni per ogni ambiente', symbol: '⌂', tone: 'mint', category: 'home' },
  { title: 'Tecnologia ed elettronica', description: 'Dispositivi e accessori', symbol: '⌁', tone: 'violet', category: 'tech' },
  { title: 'Giocattoli e giochi', description: 'Gioco e creatività', symbol: '✧', tone: 'blue' },
  { title: 'Snack', description: 'Sapori e pause', symbol: '◉', tone: 'amber' },
];

export default function CollectionsPage() {
  return (
    <div className="inner-page">
      <div className="page-intro">
        <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><span>Collezioni</span></nav>
        <p className="eyebrow">ISPIRAZIONE</p>
        <h1>Collezioni di offerte</h1>
        <p>Raccolte tematiche dimostrative. Le selezioni commerciali saranno pubblicate dopo l'integrazione dei dati reali.</p>
      </div>
      <SectionHeading eyebrow="ESPLORA" title="Scegli un tema" description="Una struttura pronta per le future raccolte editoriali." />
      <div className="collection-grid collection-grid--page">{collections.map((item, index) => <CollectionCard key={item.title} item={item} index={index} />)}</div>
    </div>
  );
}
