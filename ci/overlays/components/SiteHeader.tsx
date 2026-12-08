'use client';

import Link from 'next/link';
import { useState } from 'react';
import ThemeToggle from './ThemeToggle';

const links = [
  { href: '/catalogo/', label: 'Offerte' },
  { href: '/codici-promo/', label: 'Codici promo' },
  { href: '/collezioni/', label: 'Collezioni' },
  { href: '/categorie/', label: 'Categorie' },
  { href: '/brand/', label: 'Brand' },
];

export default function SiteHeader() {
  const [menuOpen, setMenuOpen] = useState(false);
  return (
    <header className="site-header">
      <div className="site-header__inner">
        <Link className="brand" href="/" aria-label="DealFinder, homepage">
          <span className="brand-mark" aria-hidden="true">D</span>
          <span className="brand-word">DealFinder</span>
          <span className="brand-period" aria-hidden="true">.</span>
        </Link>
        <nav className={`site-nav ${menuOpen ? 'is-open' : ''}`} aria-label="Navigazione principale">
          {links.map(link => <Link key={link.href} href={link.href} onClick={() => setMenuOpen(false)}>{link.label}</Link>)}
        </nav>
        <div className="site-header__actions">
          <span className="market-pill"><strong>IT</strong><span>EUR</span></span>
          <ThemeToggle />
          <button className="menu-toggle" type="button" aria-label="Apri navigazione" aria-expanded={menuOpen} onClick={() => setMenuOpen(value => !value)}>
            <span /><span /><span />
          </button>
        </div>
      </div>
    </header>
  );
}
