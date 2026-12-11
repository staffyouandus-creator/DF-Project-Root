<?php
declare(strict_types=1);
// Protezione: impedisce l'accesso HTTP diretto a questo file di configurazione.
if (!defined('DF_INTERNAL')) { http_response_code(404); exit; }

/**
 * SINTESI — Inoltro esplicito verso Amazon tramite tre percorsi di transizione.
 * DETTAGLIO — Una sola estrazione uniforme da 1 a 100 all'ingresso; la pagina
 * selezionata è un documento di transizione effettivo, non una pagina editoriale.
 * Tutti i rami proseguono automaticamente verso la destinazione HTTPS validata.
 * Il collegamento manuale compare se la pagina resta aperta oltre il tempo di attesa.
 * La politica standard del browser limita il Referer tra domini; non si altera
 * l'URL per simulare la provenienza. Le quote non sono quote di commissioni.
 * Non si caricano cataloghi, offerte, API, sessioni o pagine Hub.
 * I Partner Tag sono gestiti separatamente in affiliate-tags.local.php.
 * Per i link affiliati autorizzati, un tag valido del modulo e del marketplace
 * selezionati sostituisce tutte le occorrenze di tag (anche con maiuscole).
 * Se manca un tag configurato valido, l’URL originale resta invariato;
 * in questo caso gli URL con tag duplicati sono rifiutati perché ambigui.
 * Il ramo /forward/ conserva il modulo di ingresso, senza fallback tra mercati.
 */
require_once __DIR__ . '/Config.php';
$searchConfig = DF_ConfigRegistry::load('search');
$site = DF_ConfigRegistry::load('site');

// [TECNICO] Unica tabella dominio → [codice marketplace, lingua della transizione].
// Il codice UK (non GB) deve corrispondere al catalogo dei tag.
// Il valore be è risolto in fr/nl in base alle preferenze del browser.
$marketplaces = [
    'amazon.it'=>['IT','it'], 'amazon.de'=>['DE','de'], 'amazon.fr'=>['FR','fr'],
    'amazon.es'=>['ES','es'], 'amazon.co.uk'=>['UK','en'], 'amazon.com'=>['US','en'],
    'amazon.ca'=>['CA','en'], 'amazon.com.mx'=>['MX','es'], 'amazon.com.br'=>['BR','pt'],
    'amazon.com.au'=>['AU','en'], 'amazon.in'=>['IN','en'], 'amazon.co.jp'=>['JP','ja'],
    'amazon.sg'=>['SG','en'], 'amazon.nl'=>['NL','nl'], 'amazon.se'=>['SE','sv'],
    'amazon.pl'=>['PL','pl'], 'amazon.com.be'=>['BE','be'], 'amazon.ie'=>['IE','en'],
    'amazon.com.tr'=>['TR','tr'], 'amazon.eg'=>['EG','ar'], 'amazon.ae'=>['AE','ar'],
    'amazon.sa'=>['SA','ar'], 'amazon.co.za'=>['ZA','en'],
];
 $base = [
    // [PERSONALIZZABILE] Interruttore generale della sola transizione.
    'enabled' => true,
    // [PERSONALIZZABILE] Interi 0..100; la somma deve essere esattamente 100.
    // 1–40 Search, 41–80 Compare, 81–100 endpoint neutro /forward/.
    'search_percent' => 40,
    'compare_percent' => 40,
    'portal_percent' => 20,

    // [TECNICO] Rotte effettive del protocollo, non percorsi arbitrari.
    'origin' => rtrim($site['base_url'], '/'),
    'search_path' => $searchConfig['search_path'],
    'compare_path' => $searchConfig['compare_path'],
    'portal_path' => $searchConfig['base_path'] . '/forward/',
    // [PERSONALIZZABILE] Attesa in millisecondi prima del link di emergenza (500..10000).
    'fallback_delay_ms' => 2000,

    // [PERSONALIZZABILE] Mostra (true) o nasconde (false) l’indicatore animato di caricamento.
    // Non modifica l'inoltro automatico, i tempi o la visibilità della pagina.
    'loader_enabled' => true,

    // [PERSONALIZZABILE] Lingua di riserva: scegliere una chiave esistente
    // in translations (es. it, en, de, fr, es, nl, pl).
    'default_locale' => 'it',

    // [TECNICO] Mappe derivate dalla tabella precedente, senza duplicazioni.
    // L'associazione della lingua si può personalizzare nella seconda colonna.
    // Aggiungere un dominio richiede anche la revisione dell'elenco di sicurezza JS.
    // L'elenco non equivale all'abilitazione di un mercato per Creators API.
    'marketplace_locales' => array_map(static fn(array $row): string => $row[1], $marketplaces),
    'marketplace_codes' => array_map(static fn(array $row): string => $row[0], $marketplaces),
    // [PERSONALIZZABILE] Testi della pagina di transizione, per lingua.
    // Cambiare solo i valori testuali, conservando le chiavi:
    // title       = intestazione durante l'apertura di Amazon;
    // status      = messaggio di caricamento (anche con indicatore animato disattivato);
    // go          = testo ed etichetta accessibile del link manuale di emergenza;
    // error_title = titolo di errore utilizzabile dal JS;
    // error       = descrizione di errore utilizzabile dal JS;
    // resume      = testo predisposto per la ripresa della navigazione
    //               (non letto dal JS attuale; conservato per compatibilità).
    // Alcuni errori prima della localizzazione usano messaggi italiani del gestore.
    // Le chiavi lingua devono coincidere con quelle in marketplace_locales,
    // salvo il valore speciale be gestito dal JS. Conservare UTF-8.
    'translations' => [
        'it' => ['title'=>'Apertura di Amazon in corso...', 'status'=>'Loading...', 'go'=>'Vai su Amazon', 'error_title'=>'Impossibile aprire Amazon', 'error'=>'Collegamento non valido o non supportato.', 'resume'=>'Navigazione già avviata.'],
        'de' => ['title'=>'Amazon wird geöffnet...', 'status'=>'Loading...', 'go'=>'Zu Amazon', 'error_title'=>'Amazon konnte nicht geöffnet werden', 'error'=>'Der Link ist ungültig oder wird nicht unterstützt.', 'resume'=>'Die Navigation wurde bereits gestartet.'],
        'fr' => ['title'=>'Ouverture d’Amazon en cours...', 'status'=>'Loading...', 'go'=>'Aller sur Amazon', 'error_title'=>'Impossible d’ouvrir Amazon', 'error'=>'Le lien est invalide ou non pris en charge.', 'resume'=>'La navigation a déjà commencé.'],
        'es' => ['title'=>'Abriendo Amazon...', 'status'=>'Loading...', 'go'=>'Ir a Amazon', 'error_title'=>'No se pudo abrir Amazon', 'error'=>'El enlace no es válido o no es compatible.', 'resume'=>'La navegación ya se ha iniciado.'],
        'en' => ['title'=>'Opening Amazon...', 'status'=>'Loading...', 'go'=>'Go to Amazon', 'error_title'=>'Unable to open Amazon', 'error'=>'The link is invalid or unsupported.', 'resume'=>'Navigation has already started.'],
        'nl' => ['title'=>'Amazon wordt geopend...', 'status'=>'Loading...', 'go'=>'Naar Amazon', 'error_title'=>'Amazon kan niet worden geopend', 'error'=>'De link is ongeldig of wordt niet ondersteund.', 'resume'=>'De navigatie is al gestart.'],
        'sv' => ['title'=>'Öppnar Amazon...', 'status'=>'Loading...', 'go'=>'Gå till Amazon', 'error_title'=>'Det gick inte att öppna Amazon', 'error'=>'Länken är ogiltig eller stöds inte.', 'resume'=>'Navigeringen har redan startat.'],
        'pl' => ['title'=>'Otwieranie Amazon...', 'status'=>'Loading...', 'go'=>'Przejdź do Amazon', 'error_title'=>'Nie można otworzyć Amazon', 'error'=>'Link jest nieprawidłowy lub nieobsługiwany.', 'resume'=>'Nawigacja została już rozpoczęta.'],
        'pt' => ['title'=>'A abrir a Amazon...', 'status'=>'Loading...', 'go'=>'Ir para a Amazon', 'error_title'=>'Não foi possível abrir a Amazon', 'error'=>'O link é inválido ou não é suportado.', 'resume'=>'A navegação já foi iniciada.'],
        'ja' => ['title'=>'Amazonを開いています...', 'status'=>'Loading...', 'go'=>'Amazonへ移動', 'error_title'=>'Amazonを開けません', 'error'=>'リンクが無効か、サポートされていません。', 'resume'=>'ナビゲーションはすでに開始されています。'],
        'tr' => ['title'=>'Amazon açılıyor...', 'status'=>'Loading...', 'go'=>'Amazon’a git', 'error_title'=>'Amazon açılamadı', 'error'=>'Bağlantı geçersiz veya desteklenmiyor.', 'resume'=>'Yönlendirme zaten başlatıldı.'],
        'ar' => ['title'=>'جارٍ فتح أمازون...', 'status'=>'Loading...', 'go'=>'الانتقال إلى أمازون', 'error_title'=>'تعذّر فتح أمازون', 'error'=>'الرابط غير صالح أو غير مدعوم.', 'resume'=>'بدأ الانتقال بالفعل.'],
    ],
];

require_once __DIR__.'/Personalization.php';
return DF_Personalization::forward($base, DF_Personalization::load('forward'));
