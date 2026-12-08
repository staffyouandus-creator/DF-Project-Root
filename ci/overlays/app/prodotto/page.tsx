import type { Metadata } from 'next';
import ProductDetail from '../../components/ProductDetail';

export const metadata: Metadata = { title: 'Dettaglio prodotto' };

export default function ProductPage() {
  return <div className="inner-page"><ProductDetail /></div>;
}
