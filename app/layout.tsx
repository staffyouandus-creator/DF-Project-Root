import type { Metadata } from 'next';
import type { ReactNode } from 'react';
import './globals.css';
export const metadata: Metadata = { title: 'DealFinder Next', description: 'Nuova architettura DealFinder in ambiente di anteprima.', robots: { index: false, follow: false } };
export default function RootLayout({ children }: Readonly<{ children: ReactNode }>) { return <html lang="it"><body>{children}</body></html>; }
