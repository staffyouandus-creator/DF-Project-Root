import type { Metadata } from 'next';
import ProductDetailClient from './product-detail-client';

export const metadata: Metadata = {
  title: 'Product Detail Lab | DealFinder',
  robots: { index: false, follow: false },
};

export default function ProductDetailLab() {
  return <ProductDetailClient />;
}
