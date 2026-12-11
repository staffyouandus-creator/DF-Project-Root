<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
return json_decode(<<<'DF_BLOG_LOCALES'
{
  "en": {
    "che-cosa-e-asin": {
      "title": "Amazon ASIN: how to identify the right product before comparing prices",
      "summary": "Find the Amazon ASIN, check model identifiers and avoid comparing different product variants across European stores.",
      "intro": "Found what looks like the same headphones on Amazon Italy and Germany, but at two very different prices? Before calling it a bargain, check the product identity. An ASIN identifies an Amazon catalogue entry, not necessarily an identical commercial configuration in every country.\n\nThis guide shows where to find an ASIN, what to compare with the manufacturer model number, and when a manual check is essential.",
      "sections": [
        [
          "What is an ASIN and where can you find it?",
          "ASIN stands for Amazon Standard Identification Number. It normally contains ten letters or digits and identifies an entry in Amazon’s catalogue. On many product pages it appears under product information, and it can often be found in the URL after /dp/.\n\nAn ASIN is useful for finding a listing quickly, but it does not describe every technical property. Keep the listing title and the seller’s offer separate from the identifier itself."
        ],
        [
          "Why can the ASIN differ between countries?",
          "A commercial product may appear under different catalogue identifiers on Amazon.it, Amazon.de or Amazon.fr. A shared model name does not prove that power plugs, keyboard layouts, warranty region or bundles are identical. Conversely, a matching identifier is not a substitute for reviewing the selected variation.\n\nWhen comparing stores, cross-check the full manufacturer part number (MPN) and, when relevant, an EAN or GTIN. These provide an additional clue outside the local catalogue."
        ],
        [
          "A practical check before opening an offer",
          "Open the product information and compare brand, exact model, capacity, colour, regional version and included accessories. Check whether the offer is new, used or refurbished, and who sells it. A difference in the box contents or in the device generation can explain much of an apparent price gap.\n\nOnly then compare delivery availability to your address and the final costs shown at checkout. DealFinder helps discover offers, but it cannot confirm every shipping charge in every country."
        ],
        [
          "Example: headphones with nearly identical names",
          "Suppose two wireless headphones share the same marketing name. One listing may describe a newer version with multipoint pairing, while another belongs to an earlier model or includes a different charging case. The headline alone is insufficient.\n\nInspect the suffix of the manufacturer model number, supported connectivity features and the contents of the package. If those details do not match, you are comparing different products rather than different prices."
        ],
        [
          "ASIN versus EAN: two clues, two roles",
          "An ASIN refers to an Amazon catalogue entry. EAN and other GTIN formats identify trade items used in distribution, while the MPN refers to a manufacturer’s own model or part number. These systems answer different questions.\n\nUse them together, not interchangeably. If a marketplace omits one identifier or appears to combine several variants on the same page, stop and verify the technical specification manually before ordering."
        ]
      ]
    },
    "prezzo-spedizione-totale": {
      "title": "Product price, shipping and total: compare Amazon offers without surprises",
      "summary": "Learn why the cheapest listed price may not be the cheapest delivered order, especially across European Amazon stores.",
      "intro": "An item costs €15 less on a foreign Amazon store. Is it really cheaper once it reaches your door? Shipping, import costs, exchange rates and eligibility for a promotion can change the answer completely.\n\nHere is a simple way to separate the product price from the final order total and identify which amounts remain unverified.",
      "sections": [
        [
          "Three amounts with different meanings",
          "The product price is the amount displayed for the item. Shipping is the amount charged to deliver it to a specific address. The order total may also reflect a confirmed discount, taxes or import fees. The numbers should never be mixed without explanation.\n\nIf shipping is unknown, you know the displayed item price, not the final delivered cost. A blank or unverified shipping amount does not mean free delivery."
        ],
        [
          "A numerical example that prevents mistakes",
          "Imagine the same item costs €85 on one marketplace and €92 on another. If the cheaper listing adds €12 verified shipping, its delivered amount becomes €97; the €92 offer could be preferable if its delivery is free and confirmed.\n\nThese are illustrative numbers, not current prices or live Amazon offers. Actual costs depend on the seller, buyer address and checkout conditions."
        ],
        [
          "How to read DealFinder’s comparison table",
          "DealFinder distinguishes item prices from delivery and total columns. When shipping has not been verified, the application should not invent a figure simply to rank an offer. Currency conversions use reference rates for comparison, not a promise about the card exchange rate.\n\nCheck the country, item condition and freshness of the result before visiting the store. Then validate the final amount directly on Amazon."
        ],
        [
          "Why the lowest sticker price does not always win",
          "Consider an item shown at €95 plus €12 verified delivery, compared with another at €102 including delivery: €107 is more than €102. A coupon may change the conclusion, but only when it applies to your account, product and checkout.\n\nFor stores outside the EU, taxes, customs duties or carrier fees can also matter. The right comparison is between equivalent items with verifiable charges, not between two isolated price tags."
        ],
        [
          "When the final cost is still unknown",
          "Some shipping costs appear only after selecting an address, a seller or a delivery method. Availability itself can change with the destination. UK, US and Turkish orders may also involve additional import-related costs.\n\nTreat an unknown total as unknown. Open the official checkout summary, read the conditions and decide whether the verified final cost matches your budget."
        ]
      ]
    }
  },
  "de": {
    "che-cosa-e-asin": {
      "title": "Amazon-ASIN: So erkennst du das richtige Produkt vor dem Preisvergleich",
      "summary": "ASIN finden, Modellnummern prüfen und unterschiedliche Varianten auf europäischen Amazon-Marktplätzen erkennen.",
      "intro": "Du findest scheinbar dieselben Kopfhörer bei Amazon Italien und Deutschland – aber zu verschiedenen Preisen. Ist das wirklich dasselbe Modell? Vor dem Kauf solltest du die Produktkennung prüfen. Eine ASIN bezeichnet einen Amazon-Katalogeintrag, aber nicht automatisch eine identische Ausstattung in jedem Land.\n\nHier erfährst du, wo die ASIN steht, wie du die Herstellerkennung vergleichst und wann eine manuelle Prüfung notwendig ist.",
      "sections": [
        [
          "Was ist eine ASIN und wo steht sie?",
          "Die Amazon Standard Identification Number (ASIN) besteht in der Regel aus zehn Buchstaben oder Ziffern. Sie kennzeichnet einen Eintrag im Amazon-Katalog. Häufig findest du sie in den Produktinformationen oder in der Adresse hinter /dp/.\n\nDie Nummer erleichtert die Suche nach einem Angebot, beschreibt aber nicht sämtliche technischen Eigenschaften. Trenne die Kennung deshalb von der ausgewählten Variante und dem konkreten Verkäuferangebot."
        ],
        [
          "Warum kann die ASIN je nach Land abweichen?",
          "Ein Handelsprodukt kann auf Amazon.it, Amazon.de oder Amazon.fr unter verschiedenen Katalogkennungen erscheinen. Ein ähnlicher Name sagt nichts über Stecker, Tastaturlayout, Lieferumfang oder regionale Ausführung aus. Auch eine übereinstimmende Kennung ersetzt nicht die Kontrolle der Variante.\n\nPrüfe zusätzlich die vollständige Herstellerteilenummer (MPN) und gegebenenfalls EAN oder GTIN. So erhältst du einen weiteren Hinweis unabhängig vom lokalen Katalog."
        ],
        [
          "Praktische Kontrolle vor dem Kauf",
          "Vergleiche Hersteller, Modell, Speicherkapazität, Farbe, regionale Version und Zubehör. Beachte, ob der Artikel neu, gebraucht oder generalüberholt ist und wer ihn verkauft. Unterschiede beim Lieferumfang oder bei der Gerätegeneration erklären oft den Preisabstand.\n\nErst danach solltest du die Lieferung an deine Adresse und die endgültigen Kosten kontrollieren. DealFinder hilft bei der Suche, kann aber nicht für jedes Land alle Versandkosten bestätigen."
        ],
        [
          "Beispiel: fast identische Kopfhörer",
          "Zwei Bluetooth-Kopfhörer können denselben Marketingnamen tragen. Eine Produktseite kann jedoch ein neueres Modell mit Multipoint-Verbindung zeigen, während die andere eine ältere Generation oder ein anderes Ladeetui anbietet. Der Titel allein reicht nicht aus.\n\nVergleiche den Zusatz zur Modellnummer, unterstützte Funktionen und Packungsinhalt. Stimmen diese Angaben nicht überein, handelt es sich nicht um denselben Preisvergleich."
        ],
        [
          "ASIN und EAN: unterschiedliche Aufgaben",
          "Eine ASIN steht für einen Amazon-Katalogeintrag. EAN beziehungsweise GTIN werden im Handel zur Identifikation von Artikeln verwendet; die MPN ist die Modell- oder Teilenummer des Herstellers. Diese Kennungen beantworten unterschiedliche Fragen.\n\nNutze sie gemeinsam. Falls Angaben fehlen oder verschiedene Varianten auf einer Seite vermischt werden, solltest du das technische Datenblatt vor der Bestellung persönlich überprüfen."
        ]
      ]
    },
    "prezzo-spedizione-totale": {
      "title": "Produktpreis, Versand und Gesamtkosten: Amazon-Angebote richtig vergleichen",
      "summary": "Warum ein niedriger Angebotspreis nicht immer den günstigsten Gesamtpreis bei der Lieferung bedeutet.",
      "intro": "Ein Artikel kostet auf einem ausländischen Amazon-Marktplatz 15 Euro weniger. Bleibt der Vorteil auch nach dem Versand bestehen? Liefergebühren, Einfuhrkosten, Wechselkurs und Aktionsbedingungen können das Ergebnis verändern.\n\nMit einer einfachen Methode trennst du Produktpreis, Versand und Bestellsumme und erkennst unbestätigte Beträge.",
      "sections": [
        [
          "Drei Beträge mit verschiedener Bedeutung",
          "Der Produktpreis bezeichnet den angezeigten Artikelbetrag. Versandkosten hängen von Adresse und Lieferart ab. Im Bestellgesamtbetrag können außerdem bestätigte Rabatte, Steuern oder Einfuhrkosten enthalten sein. Diese Beträge dürfen nicht vermischt werden.\n\nWenn die Lieferkosten unbekannt sind, kennst du nur den Artikelpreis. Eine leere Angabe bedeutet nicht kostenloser Versand."
        ],
        [
          "Ein Rechenbeispiel gegen Fehlentscheidungen",
          "Angenommen, derselbe Artikel kostet auf einem Marktplatz 85 Euro und auf einem anderen 92 Euro. Kommen beim ersten 12 Euro bestätigter Versand hinzu, beträgt die Summe 97 Euro. Das zweite Angebot ist günstiger, sofern die Lieferung tatsächlich kostenlos ist.\n\nDie Beträge sind Beispiele und keine aktuellen Amazon-Preise. Im echten Warenkorb zählen Verkäufer, Lieferanschrift und geltende Bedingungen."
        ],
        [
          "So liest du die DealFinder-Vergleichstabelle",
          "DealFinder unterscheidet Artikelpreis, Versand und Gesamtbetrag. Sind Lieferkosten nicht bestätigt, darf das Tool keinen Wert erfinden, um ein Angebot künstlich zu bevorzugen. Referenzwechselkurse dienen dem Vergleich und sind keine Garantie für den Kartenkurs.\n\nKontrolliere Land, Zustand und Aktualität der Angaben. Bestätige danach die Endsumme direkt bei Amazon."
        ],
        [
          "Warum der niedrigste Artikelpreis nicht gewinnt",
          "Ein Artikel zu 95 Euro mit 12 Euro bestätigtem Versand kostet insgesamt 107 Euro. Ein gleichwertiges Angebot zu 102 Euro inklusive Lieferung wäre günstiger. Ein Coupon kann das verändern, aber nur wenn er für dein Konto und die Bestellung gültig ist.\n\nBei Bestellungen außerhalb der EU können zusätzliche Steuern, Zölle oder Gebühren entstehen. Vergleiche gleichwertige Artikel mit nachvollziehbaren Gesamtkosten."
        ],
        [
          "Wenn der Endbetrag noch unbekannt ist",
          "Manchmal erscheinen Lieferkosten erst nach Auswahl von Adresse, Verkäufer oder Versandart. Sogar die Lieferbarkeit kann von der Zielregion abhängen. Bei Bestellungen aus Großbritannien, den USA oder der Türkei sind mögliche Einfuhrkosten zu beachten.\n\nEin unbekannter Gesamtbetrag bleibt unbekannt. Prüfe die offizielle Bestellübersicht, bevor du dich für ein Angebot entscheidest."
        ]
      ]
    }
  },
  "es": {
    "che-cosa-e-asin": {
      "title": "ASIN de Amazon: cómo identificar el producto antes de comparar precios",
      "summary": "Encuentra el ASIN, comprueba el modelo y evita confundir variantes en distintas tiendas europeas de Amazon.",
      "intro": "¿Has visto unos auriculares aparentemente idénticos en Amazon Italia y Alemania, pero con precios muy diferentes? Antes de hablar de una ganga, comprueba su identificación. El ASIN señala una ficha del catálogo de Amazon, pero no garantiza que todos los detalles sean iguales en cada país.\n\nAprende dónde encontrarlo, cómo contrastarlo con la referencia del fabricante y cuándo conviene revisar el producto manualmente.",
      "sections": [
        [
          "Qué es un ASIN y dónde encontrarlo",
          "El Amazon Standard Identification Number suele tener diez caracteres alfanuméricos y señala una ficha del catálogo. Puedes verlo en la información del producto y, con frecuencia, en la dirección web después de /dp/.\n\nEs una ayuda para localizar un artículo, pero no resume todas sus características técnicas. Distingue el identificador de la variante elegida y de la oferta concreta del vendedor."
        ],
        [
          "Por qué cambia el ASIN entre países",
          "Un mismo producto comercial puede tener códigos distintos en Amazon.it, Amazon.de o Amazon.fr. Un nombre parecido tampoco demuestra que el enchufe, el teclado, el contenido de la caja o la versión regional sean equivalentes.\n\nComprueba también el número de referencia del fabricante (MPN) y, cuando proceda, el EAN o GTIN. Son indicios adicionales, no sustitutos de la ficha técnica."
        ],
        [
          "Comprobación práctica antes de comprar",
          "Contrasta marca, modelo exacto, capacidad, color, versión regional y accesorios incluidos. Revisa si la oferta es nueva, usada o reacondicionada, además de la identidad del vendedor. Un modelo de otra generación puede justificar la diferencia de precio.\n\nDespués verifica el envío a tu dirección y los costes finales. DealFinder facilita la búsqueda, pero no puede confirmar todos los portes en todos los países."
        ],
        [
          "Ejemplo: auriculares con nombres casi iguales",
          "Dos auriculares inalámbricos pueden compartir nombre comercial, aunque uno tenga conexión multipunto y otro pertenezca a una generación anterior o incluya un estuche diferente. El título no basta para compararlos.\n\nMira el sufijo de la referencia del fabricante, las funciones compatibles y el contenido del paquete. Si no coinciden, no estás comparando el precio del mismo producto."
        ],
        [
          "ASIN frente a EAN: dos pistas diferentes",
          "El ASIN pertenece al catálogo Amazon; EAN y GTIN se usan para identificar artículos comerciales y el MPN es la referencia del fabricante. Cada código responde a una necesidad distinta.\n\nÚsalos conjuntamente. Si una ficha mezcla variantes o no ofrece la referencia técnica, detén la comparación y verifica los datos antes del pedido."
        ]
      ]
    },
    "prezzo-spedizione-totale": {
      "title": "Precio, envío y total: compara ofertas de Amazon sin sorpresas",
      "summary": "Descubre por qué el precio publicado más bajo no siempre significa un pedido más barato con entrega incluida.",
      "intro": "Un producto cuesta 15 € menos en Amazon de otro país. ¿Será también más barato cuando llegue a casa? Envío, importación, tipo de cambio y promociones aplicables pueden cambiar la respuesta.\n\nEsta guía separa el precio del artículo del coste total del pedido y ayuda a reconocer los importes que todavía no están confirmados.",
      "sections": [
        [
          "Tres cifras con significados distintos",
          "El precio del artículo es la cantidad mostrada por el producto. El envío depende del domicilio y del método de entrega. El total del pedido puede incluir además descuentos confirmados, impuestos o gastos de importación. No conviene mezclar estos conceptos.\n\nSi desconoces el coste del envío, conoces el precio del artículo, pero no el importe final. Un campo vacío no significa envío gratuito."
        ],
        [
          "Ejemplo numérico para evitar errores",
          "Imagina el mismo artículo a 85 € en una tienda y a 92 € en otra. Si el primer pedido añade 12 € de envío confirmado, su coste sube a 97 €. La segunda opción podría ser mejor si la entrega gratuita está realmente confirmada.\n\nSon cifras ilustrativas, no ofertas actuales de Amazon. El precio real depende del vendedor, la dirección y las condiciones del pago."
        ],
        [
          "Cómo leer la tabla de DealFinder",
          "DealFinder diferencia el precio del artículo, el envío y el total. Si el coste de entrega no está verificado, la aplicación no debe inventar una cifra para ordenar las ofertas. El cambio de referencia sirve para comparar, no asegura el tipo aplicado por tu tarjeta.\n\nComprueba país, estado y fecha del dato antes de abrir la tienda. Verifica después el total en Amazon."
        ],
        [
          "Por qué no siempre gana el precio menor",
          "Un producto de 95 € con 12 € de envío confirmado cuesta 107 €. Otro equivalente por 102 € con entrega incluida sería más económico. Un cupón podría modificar la conclusión, pero solo si se aplica a tu cuenta y al pedido real.\n\nFuera de la Unión Europea pueden intervenir impuestos, aranceles y gastos del transportista. Compara artículos equivalentes y costes verificables."
        ],
        [
          "Cuando aún no conocemos el total",
          "Algunas tiendas muestran el envío únicamente después de elegir dirección, vendedor o modalidad de entrega. La disponibilidad puede cambiar según el destino. Los pedidos desde Reino Unido, Estados Unidos o Turquía pueden implicar gastos adicionales de importación.\n\nUn total desconocido no es un total cero. Consulta el resumen oficial antes de confirmar la compra."
        ]
      ]
    }
  },
  "fr": {
    "che-cosa-e-asin": {
      "title": "ASIN Amazon : identifier le bon produit avant de comparer les prix",
      "summary": "Trouver l’ASIN, vérifier la référence exacte et distinguer les variantes sur les boutiques Amazon européennes.",
      "intro": "Vous voyez un casque apparemment identique sur Amazon Italie et Allemagne, mais à deux prix différents ? Avant d’y voir une bonne affaire, vérifiez la référence. L’ASIN identifie une fiche du catalogue Amazon, pas nécessairement une configuration identique dans tous les pays.\n\nCe guide explique où trouver le code, comment vérifier la référence fabricant et quand un contrôle manuel est indispensable.",
      "sections": [
        [
          "Qu’est-ce qu’un ASIN et où le trouver ?",
          "L’Amazon Standard Identification Number contient généralement dix caractères alphanumériques. Il identifie une fiche dans le catalogue Amazon. On le trouve souvent dans les détails du produit ou dans l’adresse, après /dp/.\n\nIl facilite la recherche d’une fiche, mais ne décrit pas tous les détails techniques. Il faut distinguer l’identifiant de la variante choisie et de l’offre du vendeur."
        ],
        [
          "Pourquoi l’ASIN peut-il changer selon le pays ?",
          "Un produit commercial peut avoir des codes de catalogue différents sur Amazon.it, Amazon.de ou Amazon.fr. Un nom identique ne garantit pas les mêmes prises, clavier, accessoires ou version régionale. Un code commun ne dispense pas non plus de vérifier la variante.\n\nComparez la référence complète du fabricant (MPN) ainsi que l’EAN ou le GTIN si disponible. Ces indices complètent la fiche technique."
        ],
        [
          "Les vérifications pratiques avant de commander",
          "Contrôlez marque, modèle exact, capacité, couleur, version régionale et accessoires. Vérifiez si le produit est neuf, d’occasion ou reconditionné, et quel vendeur propose l’offre. Le contenu de l’emballage ou la génération peuvent expliquer l’écart de prix.\n\nEnsuite seulement, vérifiez l’expédition vers votre adresse et les frais réellement appliqués. DealFinder ne peut pas garantir tous les coûts de livraison."
        ],
        [
          "Exemple : des casques aux noms presque identiques",
          "Deux casques Bluetooth peuvent porter le même nom marketing. L’un peut proposer une connexion multipoint plus récente, tandis que l’autre appartient à une génération antérieure ou possède un autre étui. Le titre seul ne suffit pas.\n\nExaminez le suffixe de la référence fabricant, les fonctions prises en charge et les accessoires fournis. Si ces éléments divergent, vous ne comparez pas le prix du même appareil."
        ],
        [
          "ASIN et EAN : deux types d’identifiants",
          "L’ASIN appartient au catalogue Amazon. L’EAN et le GTIN servent à identifier les articles dans la distribution, tandis que le MPN correspond à la référence du fabricant. Ils répondent à des questions différentes.\n\nUtilisez-les ensemble. Si des variantes sont mélangées sur une fiche ou si les détails sont absents, vérifiez les spécifications techniques avant l’achat."
        ]
      ]
    },
    "prezzo-spedizione-totale": {
      "title": "Prix, livraison et total : comparer Amazon sans mauvaise surprise",
      "summary": "Pourquoi le prix affiché le plus bas ne correspond pas toujours au coût total livré le plus intéressant.",
      "intro": "Un produit coûte 15 € de moins sur une boutique Amazon étrangère. Restera-t-il moins cher une fois livré ? Transport, frais d’importation, change et promotions peuvent modifier le résultat.\n\nVoici comment distinguer le prix du produit, les frais de livraison et le total de commande, sans traiter un montant inconnu comme une remise.",
      "sections": [
        [
          "Trois montants à ne pas confondre",
          "Le prix de l’article correspond à la somme affichée pour le produit. La livraison dépend de l’adresse et du mode d’expédition. Le total peut intégrer des réductions confirmées, des taxes ou des frais d’importation. Ces montants doivent rester distincts.\n\nSi la livraison n’est pas connue, seul le prix de l’article est disponible. Une case vide ne signifie pas que la livraison est gratuite."
        ],
        [
          "Un exemple chiffré pour éviter les erreurs",
          "Imaginons le même article à 85 € sur un site et à 92 € sur un autre. Si le premier ajoute 12 € de livraison confirmée, son coût devient 97 €. La seconde offre peut être préférable si ses frais de livraison sont réellement nuls.\n\nCes montants sont fictifs et ne représentent aucune offre Amazon en direct. Les coûts varient selon le vendeur, l’adresse et les conditions de commande."
        ],
        [
          "Comment lire le tableau DealFinder",
          "DealFinder distingue prix du produit, livraison et total. Si les frais ne sont pas vérifiés, l’outil ne doit pas inventer une somme pour classer les offres. Les taux de change de référence servent à comparer et ne garantissent pas le taux de votre carte bancaire.\n\nVérifiez pays, état de l’article et date des données avant de visiter la boutique. Confirmez ensuite le total chez Amazon."
        ],
        [
          "Pourquoi le plus petit prix ne gagne pas toujours",
          "Un article à 95 € avec 12 € de livraison confirmée coûte 107 €. Une offre équivalente à 102 €, livraison comprise, serait plus avantageuse. Un coupon peut changer la situation uniquement s’il s’applique réellement à votre compte et à l’achat.\n\nHors Union européenne, taxes, droits de douane ou frais du transporteur peuvent intervenir. Comparez des produits équivalents avec des frais connus."
        ],
        [
          "Quand le total reste inconnu",
          "Certains frais de livraison n’apparaissent qu’après le choix de l’adresse, du vendeur ou du mode d’expédition. La disponibilité dépend parfois du pays de destination. Royaume-Uni, États-Unis et Turquie peuvent également impliquer des coûts d’importation.\n\nNe transformez pas un total inconnu en zéro. Consultez le récapitulatif officiel avant de commander."
        ]
      ]
    }
  }
}
DF_BLOG_LOCALES, true, 512, JSON_THROW_ON_ERROR);
