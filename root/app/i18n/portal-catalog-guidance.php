<?php
declare(strict_types=1);
/** Localized, concise buyer guidance when an older slug-specific Italian tip has not yet been translated verbatim. */
function df_portal_catalog_guidance(string $kind, string $slug, array $italianTips, string $locale): array {
    if ($locale === 'it') return $italianTips;
    $translated = array_map(static fn($tip) => df_portal_catalog_text((string)$tip, $locale), $italianTips);
    if (count($translated) === count($italianTips) && !array_filter($translated, static fn($v,$i) => $v === (string)$italianTips[$i], ARRAY_FILTER_USE_BOTH)) {
        return $translated;
    }
    $keys = [
      'collection' => [
        'promotions'=>['offerte-lampo','offerte-top','coupon','prime-stellari'],
        'price'=>['sotto-20','sotto-50','sotto-100','minimo-365','oltre-30','top-minimo-365'],
        'department'=>['bellezza-30','casa-25','tecnologia-25','giocattoli-30','cura-persona-25','regali-30'],
      ],
      'category' => [
        'technology'=>['elettronica','gaming','informatica','software','app-giochi','musica-digitale','kindle','illuminazione'],
        'fashion'=>['moda','abbigliamento','scarpe-borse','gioielli','orologi','valigeria'],
        'home'=>['casa','cucina','elettrodomestici','giardino','alimentari'],
        'care'=>['bellezza','cura-persona','prima-infanzia','animali'],
        'media'=>['libri','libri-stranieri','film-tv','musica','strumenti-musicali'],
        'specialist'=>['auto-moto','industria','fai-da-te','ufficio','handmade'],
        'sport'=>['sport','giocattoli'],
      ],
    ];
    $group = 'general';
    foreach (($keys[$kind]??[]) as $type=>$slugs) {
        if (in_array($slug, $slugs, true)) { $group=$type; break; }
    }
    $advice = [
      'general' => [
        'en'=>['Compare the total price, specifications and delivery conditions before buying.','Check the selected variant, seller terms, availability and returns on Amazon.'],
        'de'=>['Vergleiche vor dem Kauf Gesamtpreis, Eigenschaften und Versandbedingungen.','Prüfe Variante, Verkäuferbedingungen, Verfügbarkeit und Rückgabe auf Amazon.'],
        'fr'=>['Comparez le prix total, les caractéristiques et la livraison avant d’acheter.','Vérifiez variante, vendeur, disponibilité et retours sur Amazon.'],
        'es'=>['Compara el precio total, las características y la entrega antes de comprar.','Comprueba variante, vendedor, disponibilidad y devoluciones en Amazon.'],
        'nl'=>['Vergelijk de totaalprijs, kenmerken en levering vóór aankoop.','Controleer varianten, verkoper, beschikbaarheid en retourvoorwaarden op Amazon.'],
        'pl'=>['Przed zakupem porównaj koszt całkowity, cechy i dostawę.','Sprawdź wariant, sprzedawcę, dostępność i zwroty na Amazon.'],
      ],
      'promotions'=>[
        'en'=>['Check the promotion deadline, stock and any Prime or coupon requirements.','Compare the final checkout price with similar items before buying.'],
        'de'=>['Prüfe Aktionsfrist, Bestand sowie mögliche Prime- oder Couponbedingungen.','Vergleiche den Endpreis beim Bezahlen mit ähnlichen Produkten.'],
        'fr'=>['Vérifiez la fin de l’offre, le stock et les conditions Prime ou coupon.','Comparez le prix final au paiement avec des articles similaires.'],
        'es'=>['Comprueba el fin de la oferta, las unidades y las condiciones Prime o cupón.','Compara el precio final con artículos similares antes de comprar.'],
        'nl'=>['Controleer eindtijd, voorraad en eventuele Prime- of couponvoorwaarden.','Vergelijk de totaalprijs bij afrekenen met vergelijkbare producten.'],
        'pl'=>['Sprawdź termin promocji, dostępność i wymagania Prime lub kuponu.','Porównaj cenę końcową z podobnymi produktami przed zakupem.'],
      ],
      'price'=>[
        'en'=>['Compare the total delivered price within your budget, not just the discount shown.','Check model, variant and any historical-price reference on Amazon.'],
        'de'=>['Vergleiche den Gesamtpreis inklusive Versand im Budget, nicht nur den Rabatt.','Prüfe Modell, Variante und historische Preisangaben auf Amazon.'],
        'fr'=>['Comparez le coût total avec livraison dans votre budget, pas seulement la réduction.','Vérifiez modèle, variante et références de prix historiques sur Amazon.'],
        'es'=>['Compara el coste total con envío dentro de tu presupuesto, no solo el descuento.','Comprueba modelo, variante y referencias de precio histórico en Amazon.'],
        'nl'=>['Vergelijk de totaalprijs inclusief levering binnen je budget, niet alleen de korting.','Controleer model, variant en historische prijsvermelding op Amazon.'],
        'pl'=>['Porównaj koszt całkowity z dostawą w swoim budżecie, nie tylko rabat.','Sprawdź model, wariant i odniesienia do historii cen na Amazon.'],
      ],
      'department'=>[
        'en'=>['Compare products with similar features and check the final price after discounts.','Review suitability, any safety warnings, seller terms and availability.'],
        'de'=>['Vergleiche Produkte mit ähnlichen Eigenschaften und prüfe den Endpreis.','Beachte Eignung, Sicherheitshinweise, Verkäuferbedingungen und Verfügbarkeit.'],
        'fr'=>['Comparez les produits similaires et vérifiez le prix final après réduction.','Contrôlez l’usage prévu, la sécurité, le vendeur et la disponibilité.'],
        'es'=>['Compara productos similares y comprueba el precio final tras el descuento.','Revisa el uso previsto, las advertencias, el vendedor y la disponibilidad.'],
        'nl'=>['Vergelijk soortgelijke producten en controleer de eindprijs na korting.','Controleer geschiktheid, veiligheidswaarschuwingen, verkoper en voorraad.'],
        'pl'=>['Porównaj podobne produkty i sprawdź cenę po rabacie.','Sprawdź przeznaczenie, ostrzeżenia, warunki sprzedawcy i dostępność.'],
      ],
      'technology'=>[
        'en'=>['Check device compatibility, specifications, ports and software support.','Compare warranty, included accessories and the total delivered price.'],
        'de'=>['Prüfe Kompatibilität, technische Daten, Anschlüsse und Software-Support.','Vergleiche Garantie, Zubehör und Gesamtpreis inklusive Versand.'],
        'fr'=>['Vérifiez compatibilité, caractéristiques, ports et suivi logiciel.','Comparez garantie, accessoires fournis et coût total avec livraison.'],
        'es'=>['Comprueba compatibilidad, especificaciones, puertos y soporte de software.','Compara garantía, accesorios incluidos y coste total con entrega.'],
        'nl'=>['Controleer compatibiliteit, specificaties, poorten en softwareondersteuning.','Vergelijk garantie, accessoires en totaalprijs inclusief levering.'],
        'pl'=>['Sprawdź zgodność, specyfikację, porty i wsparcie oprogramowania.','Porównaj gwarancję, akcesoria i koszt całkowity z dostawą.'],
      ],
      'fashion'=>[
        'en'=>['Check sizes, measurements, materials and the exact product variant.','Review care instructions, return terms and the final price.'],
        'de'=>['Prüfe Größen, Maße, Materialien und die genaue Variante.','Beachte Pflegehinweise, Rückgabebedingungen und Endpreis.'],
        'fr'=>['Vérifiez tailles, mesures, matières et variante exacte.','Consultez les conseils d’entretien, les retours et le prix final.'],
        'es'=>['Comprueba tallas, medidas, materiales y variante exacta.','Revisa instrucciones de cuidado, devoluciones y precio final.'],
        'nl'=>['Controleer maten, afmetingen, materialen en de exacte variant.','Bekijk onderhoud, retourvoorwaarden en de totaalprijs.'],
        'pl'=>['Sprawdź rozmiary, wymiary, materiały i dokładny wariant.','Zapoznaj się z pielęgnacją, zwrotami i ceną końcową.'],
      ],
      'home'=>[
        'en'=>['Check dimensions, materials, cleaning needs and installation space.','Compare energy use, accessories, spare parts and delivery costs.'],
        'de'=>['Prüfe Maße, Materialien, Reinigung und Platzbedarf.','Vergleiche Energieverbrauch, Zubehör, Ersatzteile und Versandkosten.'],
        'fr'=>['Vérifiez dimensions, matériaux, entretien et espace nécessaire.','Comparez consommation, accessoires, pièces et livraison.'],
        'es'=>['Comprueba dimensiones, materiales, limpieza y espacio de instalación.','Compara consumo, accesorios, recambios y envío.'],
        'nl'=>['Controleer afmetingen, materiaal, onderhoud en benodigde ruimte.','Vergelijk energieverbruik, accessoires, onderdelen en bezorgkosten.'],
        'pl'=>['Sprawdź wymiary, materiały, czyszczenie i miejsce montażu.','Porównaj zużycie energii, akcesoria, części i koszty dostawy.'],
      ],
      'care'=>[
        'en'=>['Read ingredients, age or usage recommendations and safety warnings.','Compare package size, price per unit and manufacturer guidance.'],
        'de'=>['Lies Inhaltsstoffe, Alters- und Anwendungshinweise sowie Warnungen.','Vergleiche Packungsgröße, Stückpreis und Herstellerangaben.'],
        'fr'=>['Lisez ingrédients, recommandations d’âge ou d’usage et avertissements.','Comparez format, prix unitaire et indications du fabricant.'],
        'es'=>['Lee ingredientes, recomendaciones de edad o uso y advertencias.','Compara tamaño, precio por unidad e indicaciones del fabricante.'],
        'nl'=>['Lees ingrediënten, leeftijds- of gebruiksadvies en waarschuwingen.','Vergelijk verpakkingsgrootte, eenheidsprijs en fabrikantadvies.'],
        'pl'=>['Przeczytaj skład, zalecenia wieku lub użycia i ostrzeżenia.','Porównaj opakowania, cenę jednostkową i zalecenia producenta.'],
      ],
      'media'=>[
        'en'=>['Check language, edition, format, region and compatibility before buying.','Confirm whether you receive a physical item, digital content or a subscription.'],
        'de'=>['Prüfe Sprache, Ausgabe, Format, Region und Kompatibilität.','Kläre, ob du einen physischen Artikel, digitale Inhalte oder ein Abo kaufst.'],
        'fr'=>['Vérifiez langue, édition, format, région et compatibilité.','Confirmez s’il s’agit d’un article physique, numérique ou d’un abonnement.'],
        'es'=>['Comprueba idioma, edición, formato, región y compatibilidad.','Confirma si compras un artículo físico, contenido digital o suscripción.'],
        'nl'=>['Controleer taal, editie, formaat, regio en compatibiliteit.','Controleer of het om een fysiek product, digitale inhoud of abonnement gaat.'],
        'pl'=>['Sprawdź język, wydanie, format, region i zgodność.','Upewnij się, czy kupujesz produkt fizyczny, cyfrowy czy subskrypcję.'],
      ],
      'specialist'=>[
        'en'=>['Verify technical specifications, compatibility, standards and intended use.','Compare warranty, accessories, maintenance and seller information.'],
        'de'=>['Prüfe technische Daten, Kompatibilität, Normen und Einsatzzweck.','Vergleiche Garantie, Zubehör, Wartung und Verkäuferangaben.'],
        'fr'=>['Vérifiez caractéristiques techniques, compatibilité, normes et usage prévu.','Comparez garantie, accessoires, entretien et informations du vendeur.'],
        'es'=>['Verifica especificaciones, compatibilidad, normas y uso previsto.','Compara garantía, accesorios, mantenimiento y datos del vendedor.'],
        'nl'=>['Controleer specificaties, compatibiliteit, normen en bedoeld gebruik.','Vergelijk garantie, accessoires, onderhoud en verkopersinformatie.'],
        'pl'=>['Sprawdź specyfikację, zgodność, normy i przeznaczenie.','Porównaj gwarancję, akcesoria, konserwację i informacje sprzedawcy.'],
      ],
      'sport'=>[
        'en'=>['Check intended activity, age or size range and safety instructions.','Compare materials, durability, maintenance and available spare parts.'],
        'de'=>['Prüfe Einsatzzweck, Alters- oder Größenangaben und Sicherheitshinweise.','Vergleiche Material, Haltbarkeit, Wartung und Ersatzteile.'],
        'fr'=>['Vérifiez activité prévue, âge ou taille et consignes de sécurité.','Comparez matériaux, durabilité, entretien et pièces disponibles.'],
        'es'=>['Comprueba uso previsto, edad o talla e instrucciones de seguridad.','Compara materiales, durabilidad, mantenimiento y repuestos.'],
        'nl'=>['Controleer gebruik, leeftijd of maat en veiligheidsinstructies.','Vergelijk materialen, duurzaamheid, onderhoud en onderdelen.'],
        'pl'=>['Sprawdź przeznaczenie, wiek lub rozmiar i zasady bezpieczeństwa.','Porównaj materiały, trwałość, konserwację i części.'],
      ],
    ];
    return $advice[$group][$locale] ?? $advice['general'][$locale] ?? $italianTips;
}
