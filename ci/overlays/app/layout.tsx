import type { Metadata } from 'next';
import type { ReactNode } from 'react';
import './globals.css';
import SiteHeader from '../components/SiteHeader';
import SiteFooter from '../components/SiteFooter';

export const metadata: Metadata = {
  title: { default: 'DealFinder | Occasioni da scoprire', template: '%s | DealFinder' },
  description: 'Scopri offerte e occasioni in un catalogo chiaro, con attenzione alla qualità dei dati e alla freschezza dei prezzi.',
  robots: { index: false, follow: false },
};

export default function RootLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <html lang="it">
      <body>
        <a className="skip-link" href="#contenuto">Vai al contenuto</a>
        <SiteHeader />
        <main id="contenuto" className="app-main">{children}</main>
        <SiteFooter />
      </body>
    </html>
  );
}
