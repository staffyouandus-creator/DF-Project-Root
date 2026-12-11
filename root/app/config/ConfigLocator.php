<?php
declare(strict_types=1);
/**
 * SINTESI — Individua i file privati di configurazione operativa.
 * DETTAGLIO — Prevale la copia in app/config/; il vecchio percorso del motore
 * Search viene consultato solo se manca la copia centrale o se coincide con un esempio obsoleto.
 * Una copia centrale illeggibile o non valida non viene sostituita silenziosamente.
 * Le release non devono includere credenziali, tag affiliati o override locali.
 * Le regole Apache bloccano l'accesso HTTP alla cartella /app/.
 * [TECNICO] Non inserire credenziali o percorsi arbitrari in questa classe.
 */
final class DF_ConfigLocator {
    // Unico elenco dei nomi privati ammessi; condiviso con la diagnostica CLI.
    public const PRIVATE_FILES = [
        'affiliate-tags.local.php', 'providers.local.php',
        'creators.secrets.php', 'creators.marketplace.secrets.php',
        'portal-offers.local.php', 'newsletter-db.local.php', 'admin.local.php',
        'amazon-forward.local.php', 'portal-editorial.local.php',
    ];

    public static function privatePath(string $filename): ?string {
        if (!in_array($filename, self::PRIVATE_FILES, true)) return null;
        $canonical = __DIR__ . '/' . $filename;
        // La newsletter non ha mai avuto un percorso legacy: non introdurre fallback.
        if (in_array($filename, ['newsletter-db.local.php','admin.local.php','amazon-forward.local.php','portal-editorial.local.php'], true)) return is_file($canonical) ? $canonical : null;
        $legacy = dirname(__DIR__) . '/modules/search-engine/config/' . $filename;
        // Due vecchi pacchetti di staging contenevano per errore file *.local.php
        // con soli esempi disattivati. Ignorare esclusivamente quelle copie identiche:
        // non devono nascondere le vere impostazioni private nel percorso storico.
        // Un file locale modificato ha un'impronta diversa e mantiene la precedenza.
        // [TECNICO] Impronte SHA-256 delle copie dimostrative note; non modificarle.
        $obsoleteExampleDigests = [
            'providers.local.php' => 'b1e5864d470a184df1cf90e59fb9fe86c9b2b43a8d5dac3b2b5acd59768127bc',
            'portal-offers.local.php' => 'e79deb9f2a403c81beff64a00d8a296d85e0e94192757b079195ea4547727b04',
        ];
        if (is_file($canonical)) {
            $isAccidentalExample = isset($obsoleteExampleDigests[$filename])
                && hash_file('sha256', $canonical) === $obsoleteExampleDigests[$filename];
            if (!$isAccidentalExample) return $canonical;
        }
        return is_file($legacy) ? $legacy : null;
    }
}
