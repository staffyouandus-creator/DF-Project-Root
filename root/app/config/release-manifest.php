<?php
declare(strict_types=1);
return array (
  'platform_release' => 'R17 R12',
  'release_status' => 'Release Candidate',
  'release_line' => 'R17',
  'release_number' => 12,
  'extensions' => 
  array (
    'Portal' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'independent',
      'frontend_note' => 'PHP SSR; React ProductCard progressivo; Next.js non pubblicato.',
      'backend_note' => 'Versione autonoma Portale.',
    ),
    'Search' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'search',
      'application_relation' => 'independent',
      'frontend_note' => 'Renderer PHP e asset Search; Next.js solo laboratorio.',
      'backend_note' => 'Motore Search autonomo.',
    ),
    'Compare' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'search',
      'application_relation' => 'shared',
      'frontend_note' => 'Renderer PHP e compare.js; UI condivisa con Search.',
      'backend_note' => 'Versione applicativa condivisa con Search.',
    ),
    'Hub' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'site',
      'application_relation' => 'independent',
      'frontend_note' => 'Renderer PHP e asset Hub; Next.js non pubblicato.',
      'backend_note' => 'Versione autonoma Hub; schema catalogo separato.',
    ),
    'Blog' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'PHP SSR + isola React article-navigation R17 R11; fallback PHP.',
      'backend_note' => 'CMS Blog SQL autorevole; versione ereditata dal Portale.',
    ),
    'Administration Center' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Interfaccia Admin PHP; matrice FE/BE allineata.',
      'backend_note' => 'Backend Admin e sicurezza; eredita Portale.',
    ),
    'Amazon Forward' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Pagina transizione PHP; nessun bundle autonomo.',
      'backend_note' => 'Modulo inoltro; eredita Portale.',
    ),
    'CMS Partner Tag' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Gestione Admin condivisa.',
      'backend_note' => 'MySQL autorevole; eredita Portale.',
    ),
    'CMS Personalizzazione' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Gestione Admin condivisa.',
      'backend_note' => 'MySQL autorevole; eredita Portale.',
    ),
    'CMS Metadati SEO' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Gestione Admin SEO.',
      'backend_note' => 'MySQL autorevole; eredita Portale.',
    ),
    'CMS Catalogo HERO' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Creatività pubbliche e Admin; media su filesystem.',
      'backend_note' => 'Catalogo campagne MySQL autorevole; media immutabili.',
    ),
    'API & Cache' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Dashboard operativa nell’Admin condiviso.',
      'backend_note' => 'Servizi API/cache e stati SQL per domini migrati.',
    ),
    'Newsletter' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Form pubblici e gestione Admin.',
      'backend_note' => 'Eredita Portale; connessione dati privata.',
    ),
    'Creators API e credenziali' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'search',
      'application_relation' => 'shared',
      'frontend_note' => 'Configurazione Admin; nessun bundle autonomo.',
      'backend_note' => 'Servizio Search; schema credenziali 3.2 non è release; vault SQL cifrato da sviluppare.',
    ),
    'Dynamic Promotion Studio' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Componente UI Admin 2.2; non è release piattaforma.',
      'backend_note' => 'Persistenza e servizi Portale.',
    ),
    'Offerte e catalogo' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Renderer PHP e componenti React progressivi.',
      'backend_note' => 'Servizi commerciali e repository SQL.',
    ),
    'Categorie e Collezioni' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'PHP e React progressivo; Next.js non live.',
      'backend_note' => 'Read model e servizi Portale.',
    ),
    'React ProductCard' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Bundle React ProductCard R17; React 19.2.1 è versione libreria.',
      'backend_note' => 'Dati e bootstrap PHP same-origin.',
    ),
    'React Blog Navigation' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'portal',
      'application_relation' => 'inherited',
      'frontend_note' => 'Bundle React R17 R11, handoff DOM esatto e fallback PHP.',
      'backend_note' => 'Payload JSON allowlist generato da PHP.',
    ),
    'Hub — catalogo estensioni browser' => 
    array (
      'frontend_release' => 'R17 R12',
      'backend_release' => 'R17 R12',
      'application_source' => 'site',
      'application_relation' => 'inherited',
      'frontend_note' => 'Ogni estensione conserva la propria versione publisher.',
      'backend_note' => 'Eredita Hub; schema catalogo 8.3 distinto dal semver.',
    ),
  ),
);
