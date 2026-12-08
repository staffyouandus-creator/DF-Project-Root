import type { Metadata } from 'next';
import Link from 'next/link';
import SectionHeading from '../../components/SectionHeading';

export const metadata: Metadata = { title: 'Brand' };

const brands = [
  { initials: 'AL', name: 'AudioLab', category: 'Tecnologia' },
  { initials: 'HL', name: 'HomeLab', category: 'Casa' },
  { initials: 'DW', name: 'DemoWorks', category: 'Accessori' },
];

export default function BrandsPage() {
  return (
    <div className="inner-page">
      <div className="page-intro">
        <nav className="breadcrumbs" aria-label="Percorso"><Link href="/">Home</Link><span>/</span><span>Brand</span></nav>
        <p className="eyebrow">MARCHI</p>
        <h1>Brand del catalogo</h1>
        <p>Questi marchi appartengono esclusivamente al dataset sintetico usato per il collaudo.</p>
      </div>
      <SectionHeading eyebrow="BRAND DEMO" title="Marchi da esplorare" />
      <div className="brand-directory">{brands.map(brand => <Link className="brand-directory__item" href="/catalogo/" key={brand.name}><span>{brand.initials}</span><strong>{brand.name}</strong><small>{brand.category}</small><b aria-hidden="true">↗</b></Link>)}</div>
    </div>
  );
}
