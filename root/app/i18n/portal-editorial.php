<?php
declare(strict_types=1);
/** Curated visible portal headings. Technical product titles and Amazon data are never translated. */
function df_portal_editorial_t(string $value, ?string $lang=null): string {
    $lang=$lang??df_portal_lang();
    if ($lang==='it') return $value;
    static $map=null;
    if ($map===null) {
        // Each record: English, German, French, Spanish, Dutch, Polish.
        $raw=[
            'Confronta i prezzi<br>nei marketplace europei'=>['Compare prices<br>across European marketplaces','Vergleiche Preise<br>auf europäischen Marktplätzen','Comparez les prix<br>en Europe','Compara precios<br>en Europa','Vergelijk prijzen<br>in Europa','Porównuj ceny<br>w Europie'],
            'Trova offerte in tutta Europa e confronta con più consapevolezza.'=>['Find deals across Europe and compare with confidence.','Entdecke Angebote in ganz Europa und vergleiche bewusst.','Trouvez des offres dans toute l’Europe et comparez sereinement.','Descubre ofertas por toda Europa y compara mejor.','Ontdek aanbiedingen in heel Europa en vergelijk bewust.','Odkrywaj okazje w Europie i porównuj świadomie.'],
            'Confronta ora'=>['Compare now','Jetzt vergleichen','Comparer','Comparar ahora','Nu vergelijken','Porównaj teraz'],
            'Scelte top<br>di DealFinder'=>['Top picks<br>by DealFinder','Top-Auswahl<br>von DealFinder','Les sélections<br>DealFinder','Lo mejor<br>de DealFinder','Topkeuzes<br>van DealFinder','Polecane<br>przez DealFinder'],
            'Scelte top di DealFinder'=>['DealFinder top picks','DealFinder Top-Auswahl','Sélection DealFinder','Selección DealFinder','DealFinder topkeuzes','Polecane DealFinder'],
            'Tecnologia e accessori da scoprire.'=>['Discover tech and accessories.','Technik und Zubehör entdecken.','Découvrez la tech et les accessoires.','Tecnología y accesorios por descubrir.','Ontdek technologie en accessoires.','Odkryj technologię i akcesoria.'],
            'Vedi la selezione'=>['View selection','Auswahl ansehen','Voir la sélection','Ver la selección','Bekijk selectie','Zobacz wybór'],
            'Occasioni e<br>risparmio'=>['Deals and<br>savings','Angebote und<br>Ersparnisse','Bons plans et<br>économies','Ofertas y<br>ahorro','Aanbiedingen en<br>besparen','Okazje i<br>oszczędności'],
            'Occasioni e risparmio'=>['Deals and savings','Angebote und Ersparnisse','Bons plans et économies','Ofertas y ahorro','Aanbiedingen en besparen','Okazje i oszczędności'],
            'Prodotti da esplorare nel marketplace.'=>['Products to explore on Amazon.','Produkte auf Amazon entdecken.','Découvrez les produits disponibles.','Productos para descubrir en Amazon.','Producten om op Amazon te ontdekken.','Odkrywaj produkty na Amazon.'],
            'Scopri ora'=>['Explore now','Jetzt entdecken','Découvrir','Descubrir','Ontdek nu','Odkryj teraz'],
            'Scopri per<br>la tua casa'=>['Ideas for<br>your home','Ideen für<br>dein Zuhause','Pour votre<br>maison','Ideas para<br>tu hogar','Voor<br>je huis','Dla<br>twojego domu'],
            'Scopri per la tua casa'=>['For your home','Für dein Zuhause','Pour votre maison','Para tu hogar','Voor je huis','Dla twojego domu'],
            'Arredamento e accessori per ogni ambiente.'=>['Furniture and accessories for every room.','Einrichtung und Zubehör für jeden Raum.','Meubles et accessoires pour chaque pièce.','Muebles y accesorios para cada espacio.','Meubels en accessoires voor iedere ruimte.','Meble i dodatki do każdego pokoju.'],
            'Esplora ora'=>['Explore now','Jetzt erkunden','Explorer','Explorar ahora','Verkennen','Odkrywaj'],
            'Tecnologia smart'=>['Smart technology','Smarte Technik','Technologie connectée','Tecnología inteligente','Slimme technologie','Inteligentna technologia'],
            'Idee per la cucina'=>['Kitchen ideas','Küchenideen','Idées cuisine','Ideas para la cocina','Keukenideeën','Pomysły do kuchni'],
            'Casa e benessere'=>['Home and wellness','Wohnen und Wohlbefinden','Maison et bien-être','Hogar y bienestar','Wonen en welzijn','Dom i dobre samopoczucie'],
            'Guide e collezioni selezionate'=>['Guides and curated collections','Ratgeber und ausgewählte Kollektionen','Guides et sélections','Guías y colecciones seleccionadas','Gidsen en collecties','Poradniki i wybrane kolekcje'],
            'Approfondimenti e idee per acquisti più consapevoli.'=>['Practical ideas for smarter shopping.','Anregungen für bewusstes Einkaufen.','Conseils pour mieux acheter.','Consejos para comprar mejor.','Praktische ideeën om slimmer te kopen.','Pomysły na świadome zakupy.'],
            'Leggi le guide'=>['Read guides','Ratgeber lesen','Lire les guides','Leer las guías','Lees de gidsen','Czytaj poradniki'],
            'Ricerca e sconti'=>['Search and deals','Suche und Rabatte','Recherche et promotions','Búsqueda y ofertas','Zoeken en aanbiedingen','Wyszukiwanie i okazje'],
            'Affina le ricerche nei marketplace europei.'=>['Refine your searches across Europe.','Verfeinere deine Suche in Europa.','Affinez vos recherches en Europe.','Mejora tus búsquedas en Europa.','Verfijn je zoekopdrachten in Europa.','Doprecyzuj wyszukiwanie w Europie.'],
            'Scopri gli strumenti'=>['Explore tools','Tools entdecken','Découvrir les outils','Descubrir herramientas','Ontdek tools','Odkryj narzędzia'],
            'Scopri'=>['Discover','Entdecken','Découvrir','Descubrir','Ontdek','Odkryj'],
            'Esplora'=>['Explore','Entdecken','Explorer','Explorar','Verkennen','Odkrywaj'],
            'Elettronica'=>['Electronics','Elektronik','Électronique','Electrónica','Elektronica','Elektronika'],
            'Moda'=>['Fashion','Mode','Mode','Moda','Mode','Moda'],
            'Casa e cucina'=>['Home and kitchen','Haus und Küche','Maison et cuisine','Hogar y cocina','Huis en keuken','Dom i kuchnia'],
            'Cucina e utensili'=>['Kitchen and utensils','Küche und Kochutensilien','Cuisine et ustensiles','Cocina y utensilios','Keuken en keukengerei','Kuchnia i akcesoria'],
            'Sport e tempo libero'=>['Sports and outdoors','Sport und Freizeit','Sport et loisirs','Deporte y ocio','Sport en vrije tijd','Sport i rekreacja'],
            'Giochi e giocattoli'=>['Toys and games','Spielzeug und Spiele','Jeux et jouets','Juegos y juguetes','Speelgoed en spellen','Gry i zabawki'],
            'Videogiochi'=>['Video games','Videospiele','Jeux vidéo','Videojuegos','Videogames','Gry wideo'],
            'Bellezza'=>['Beauty','Beauty','Beauté','Belleza','Beauty','Uroda'],
            'Informatica'=>['Computers','Computer','Informatique','Informática','Computers','Komputery'],
            'Abbigliamento'=>['Clothing','Bekleidung','Vêtements','Ropa','Kleding','Odzież'],
            'Libri'=>['Books','Bücher','Livres','Libros','Boeken','Książki'],
            'Giardino e giardinaggio'=>['Garden and outdoors','Garten und Outdoor','Jardin et extérieur','Jardín y exterior','Tuin en buiten','Ogród'],
        ];
        $map=[];
        foreach ($raw as $original=>$translations) $map[$original]=array_combine(['en','de','fr','es','nl','pl'],$translations);
    }
    return $map[$value][$lang] ?? $value;
}
