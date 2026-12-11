<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
return json_decode(<<<'JSON'
{
  "de": {
    "varianti-identiche": {
      "title": "Gleiches Modell oder nur ähnlicher Name? Amazon-Produktvarianten richtig prüfen",
      "summary": "Speicher, Farbe, Herstellerkennung, Lieferumfang und regionale Unterschiede vor dem Preisvergleich erkennen.",
      "intro": "Zwei Amazon-Angebote tragen denselben Namen, zeigen dasselbe Foto und besitzen vielleicht ähnliche Bewertungen. Trotzdem kann sich hinter beiden Angeboten ein anderes Produkt verbergen: Bei Smartphones, Notebooks, Haushaltsgeräten und Zubehör unterscheiden sich mitunter Speicher, technische Revision oder Lieferumfang, ohne dass es aus dem Titel hervorgeht.\n\nDieser Ratgeber zeigt, wie du Produktvarianten vor einem länderübergreifenden Amazon-Preisvergleich prüfst. Entscheidend ist, optische Unterschiede von technischen Abweichungen zu trennen und die tatsächlich relevanten Angaben zu bestätigen.",
      "sections": [
        [
          "Der Produktname beweist keine Identität",
          "Zwei Angebote mit demselben Handelsnamen können unterschiedliche Speicherkapazitäten, technische Revisionen, regionale Verpackungen oder Zubehörpakete enthalten. Übersetzte Beschreibungen nennen nicht immer jede Abweichung. Beginne deshalb mit der exakten Modellbezeichnung und – soweit vorhanden – der EAN, GTIN oder Teilenummer des Herstellers, statt dich auf ähnliche Titel zu verlassen.\n\nSuche nach der vollständigen Herstellerteilenummer, oft als MPN oder Artikelnummer gekennzeichnet. Auch EAN und GTIN helfen nur dann, wenn sie zur gerade ausgewählten Variante gehören: Ein Angebot kann mehrere Ausführungen zusammenfassen. Eine identische Abbildung garantiert weder denselben Inhalt noch dieselbe Stückzahl. Auch Tastaturlayout und Steckertyp können einen vermeintlichen Preisvorteil zunichtemachen."
        ],
        [
          "Diese Merkmale solltest du vergleichen",
          "Prüfe bei Elektronik Speicher, Netzwerkstandards, Stromversorgung, Spannung, Tastaturlayout und SKU. Bei Haushaltswaren zählen Maße, Stückzahl, Version und Anschlussart. Bei Kameras verändert ein mitgeliefertes Objektiv den Wert eines Bundles erheblich: Ein Kit ist nicht mit einem Kameragehäuse allein vergleichbar, auch wenn der Hauptname gleich lautet. Schreibe die unverzichtbaren Merkmale vor der Bestellung auf und vergleiche sie einzeln."
        ],
        [
          "Wann ein Preis nicht in den Vergleich gehört",
          "Lässt sich die Produktidentität auf einem Marktplatz nicht zuverlässig bestätigen, darf dessen Preis nicht als gleichwertige Alternative erscheinen. DealFinder kann in diesem Fall eine manuelle Suche anbieten, ohne die Übereinstimmung zu behaupten. Eine leere Tabellenzeile ist sinnvoller als ein Vergleich unterschiedlicher Varianten. Öffne bei Zweifeln beide Amazon-Angebote und prüfe Teilenummer sowie ausgewählte Ausstattung.\n\nFehlt die vollständige Kennung, konsultiere die offizielle Herstellerdokumentation und ordne SKU und Eigenschaften zu. Achte bei Amazon besonders auf Auswahlfelder für Speicher, Farbe und Paket: Sie können die ASIN und den Preis auf derselben Seite verändern. Solange ein wesentliches Merkmal unbestätigt ist, darf ein ähnliches Produktfoto nicht als Beweis gelten."
        ],
        [
          "Sinnvolle Vergleiche bei Technik und Kleidung",
          "Bei Notebooks sind Prozessor, Tastaturlayout, Arbeitsspeicher, SSD und Netzteil entscheidend. Bei Kameras musst du zwischen Body und Objektiv-Kit unterscheiden. Bei Bekleidung entspricht dieselbe aufgedruckte Größe nicht zwangsläufig denselben Maßen; Größentabellen des Herstellers können je nach Markt abweichen. Diese Unterschiede sind für die Zufriedenheit mindestens so relevant wie der Preis. Vergleiche nur identische Konfigurationen."
        ],
        [
          "Deine persönliche Prüfliste",
          "Notiere vor dem Öffnen mehrerer Shops Marke, vollständige Modellnummer, Größe, Kompatibilität und Zubehör. Gleiche jedes Angebot mit dieser Liste ab. Fehlt ein unverzichtbares Merkmal, kennzeichne es als ungeprüft. Diese einfache Vorgehensweise verhindert, dass du eine Basisversion mit einer Premiumvariante oder ein europäisches Paket mit einer für einen anderen Markt vorgesehenen Ausführung verwechselst."
        ]
      ]
    },
    "cambi-bce": {
      "title": "Pfund, Złoty, Kronen und Dollar: EZB-Wechselkurse beim Amazon-Preisvergleich",
      "summary": "Warum Euro-Umrechnungen nur Richtwerte sind und wie Kartengebühren den Endbetrag verändern.",
      "intro": "Du entdeckst bei Amazon einen Preis in Pfund oder Złoty, der günstiger als in Italien aussieht. Wie viele Euro zahlst du tatsächlich? Eine Währungsumrechnung liefert einen ersten Anhaltspunkt, aber nicht unbedingt den Betrag auf deiner Kartenabrechnung. Referenzkurs, Bankgebühren und Zeitpunkt der Zahlung können entscheidend sein.\n\nHier erfährst du, wie die Referenzwechselkurse der Europäischen Zentralbank beim internationalen Amazon-Vergleich helfen, weshalb umgerechnete Preise unverbindlich bleiben und wie ein vermeintlicher Währungsvorteil beim Bezahlen schrumpfen kann.",
      "sections": [
        [
          "Der Originalpreis bleibt in der Landeswährung",
          "Amazon.co.uk zeigt häufig Britische Pfund, Amazon.pl Polnische Złoty und Amazon.com US-Dollar. DealFinder kann Beträge anhand der Referenzkurse der Europäischen Zentralbank in Euro umrechnen. Das macht verschiedene Währungen vergleichbarer, ist aber kein verbindlicher Bankkurs und bedeutet nicht, dass du eine ausländische Bestellung tatsächlich in Euro bezahlst.\n\nEZB-Referenzkurse dienen der Information und sind nicht zwangsläufig identisch mit dem Kurs deiner Bank oder deines Kartensystems. Umrechnungsdatum und Wechselkursaufschlag können abweichen. Notiere daher neben dem Euro-Richtwert immer den Originalbetrag: Nur damit erkennst du, ob sich das Angebot selbst oder lediglich der Kurs verändert hat."
        ],
        [
          "Warum die tatsächliche Belastung abweichen kann",
          "Kartenanbieter, Bank, Zahlungsnetzwerk oder Marktplatz können einen anderen Kurs und zusätzliche Gebühren anwenden. Auch der Abrechnungstag muss nicht dem Tag entsprechen, dessen EZB-Referenzkurs beim Vergleich verwendet wurde. Bei größeren Beträgen verändert schon ein kleiner prozentualer Unterschied die Kosten. Eine reine Produktpreisumrechnung berücksichtigt zudem unter Umständen weder Versand noch Steuern noch mögliche Kosten internationaler Rücksendungen."
        ],
        [
          "So triffst du eine vorsichtige Entscheidung",
          "Nutze die Umrechnung, um Angebote für eine genauere Prüfung auszuwählen – nicht, um einen exakten Sparbetrag zu versprechen. Kontrolliere die Zahlungswährung und mögliche Fremdwährungsgebühren. Beim Vergleich von Großbritannien, Polen und Italien müssen Wechselkurse, Lieferkosten und Verkäuferbedingungen getrennt betrachtet werden. Ist kein verlässlicher Referenzkurs verfügbar, zeige lieber keine Umrechnung als einen willkürlichen Wert.\n\nUnterscheiden sich zwei Angebote nach Umrechnung nur minimal, bleibt der Vorteil ungewiss, bis der Zahlungsendbetrag feststeht. Du musst Wechselkurse nicht vorhersagen: Trenne Produktpreis, EZB-Richtwert und tatsächlich angewandten Zahlungskurs. Bei größeren Bestellungen hilft ein Blick ins Preisverzeichnis der Karte und auf eine mögliche Umrechnungsoption an der Kasse."
        ],
        [
          "Referenzkurs und wirklich belasteter Betrag",
          "Der Wechselkurs der Europäischen Zentralbank bietet eine gemeinsame Vergleichsgrundlage für Pfund, Złoty und andere Währungen gegenüber dem Euro. Er muss nicht mit dem Wechselkurs der Kartenbank oder einer beim Bezahlen angebotenen Währungsumrechnung übereinstimmen; außerdem können Entgelte entstehen. Ein Eurobetrag in der Vergleichstabelle ist deshalb eine Entscheidungshilfe, keine Zusage über die spätere Abbuchung."
        ],
        [
          "Kleine Preisdifferenzen richtig einordnen",
          "Liegen zwei umgerechnete Angebote nur wenige Euro auseinander, berücksichtige Kursschwankungen, Entgelte und Versand. Ein Referenzkurs kann von einem anderen Geschäftstag stammen als die eigentliche Bestellung. Bewahre die Ausgangswährung als maßgebliche Angabe auf und verwende Euro nur für einen ersten Vergleich. Aus einem minimalen Abstand ergibt sich noch keine garantierte Ersparnis."
        ]
      ]
    },
    "acquisti-extra-ue": {
      "title": "Amazon-Einkäufe außerhalb der EU: Einfuhrumsatzsteuer, Zoll und Versand prüfen",
      "summary": "Welche Angaben bei Bestellungen aus Drittländern wichtig sind – ohne irreführende Kostenschätzungen.",
      "intro": "Ein Angebot auf Amazon.co.uk oder Amazon.com kann attraktiv wirken. Vor der Bestellung ist jedoch zu klären, von wo die Ware tatsächlich versandt wird und welche Kosten an der Kasse erscheinen. Einfuhrumsatzsteuer, möglicher Zoll und Abfertigungsgebühren sind verschiedene Positionen. Die Domain des Marktplatzes allein verrät den Versandweg nicht.\n\nDieser Leitfaden erklärt, wie du bei Lieferungen von außerhalb der EU nach Italien die entscheidenden Angaben prüfst, ohne Zollbeträge zu erfinden. Ziel ist, erkennbare Kosten von noch unbekannten Beträgen zu unterscheiden.",
      "sections": [
        [
          "Entscheidend ist der tatsächliche Versandursprung",
          "Die Endung einer Amazon-Webseite beschreibt nicht automatisch die Lieferkette. Eine Ware auf Amazon.co.uk oder Amazon.com kann von verschiedenen Unternehmen verkauft und versandt werden oder in unterschiedlichen Lagern liegen. Prüfe, wer verkauft, wer liefert und woher die Sendung kommt. Lege die Lieferadresse fest und lies die Angaben an der Kasse, statt aus „UK“ oder „USA“ pauschal auf die Zollbehandlung zu schließen.\n\nAuch bei einem europäischen Marktplatz kann der Lagerstandort außerhalb der EU liegen. Der Lieferweg und die Verantwortlichkeit des Verkäufers sind für den konkreten Auftrag wichtiger als der Name der Website. Wenn der Versandursprung nicht klar erkennbar ist, behandle sämtliche Einfuhrkosten als noch zu prüfen."
        ],
        [
          "Mehrwertsteuer, Zoll und Bearbeitungsentgelte sind verschieden",
          "Einfuhrumsatzsteuer, gegebenenfalls Zölle und Gebühren des Beförderers sind unterschiedliche Kostenarten. In bestimmten Fällen zeigt Amazon einen Betrag für Einfuhrabgaben an; seine genaue Bedeutung steht in den Bestellbedingungen. Ein pauschaler Prozentsatz für alle Waren wäre irreführend, weil Warenart, Warenwert und Versandweg eine Rolle spielen können. Prüfe deshalb den ausgewiesenen Gesamtbetrag und die Erläuterungen zu Importgebühren.\n\nVermeide es, einen nicht ausgewiesenen Kostenposten als null zu behandeln. Eine unvollständige Tabelle darf nicht den Eindruck eines endgültigen Bestellpreises erzeugen. Hebe die angezeigten Bedingungen als Nachweis für deine Entscheidung auf."
        ],
        [
          "Die endgültige Prüfung in drei Schritten",
          "Öffne zuerst das konkrete Angebot, lege die italienische Lieferadresse fest und kontrolliere Verkäufer und Versand. Suche danach im Warenkorb und auf der Zahlungsübersicht ausdrücklich nach Lieferkosten, Steuern und Einfuhrabgaben. Prüfe zuletzt, ob alle Beträge enthalten sind oder weitere Kosten bei der Einfuhr möglich bleiben. Stimmen Modell, Zustand, Menge und Lieferadresse nicht überein, ist auch der Preisvergleich nicht belastbar."
        ],
        [
          "EU-Marktplatz, Warenursprung und Versandland",
          "Die Website-Endung sagt nicht zwingend, wo sich das Paket befindet. Ein Artikel auf einem EU-Marktplatz kann aus einem anderen Lager versandt werden; umgekehrt sagt die Nationalität einer Marke nichts über den Versandort. Auch das Herstellungsland allein beantwortet nicht alle Fragen zur Einfuhr. Unterscheide daher Marktplatz, Herkunft der Ware, Versandursprung und konkreten Verkäufer. Nur so vermeidest du falsche Schlussfolgerungen über Zoll und Mehrwertsteuer."
        ],
        [
          "Drei Fragen vor dem Bezahlen",
          "Wer verkauft und versendet den Artikel? Werden Einfuhrabgaben und mögliche Bearbeitungsgebühren ausdrücklich ausgewiesen? Zeigt die letzte Bestellübersicht einen vollständigen Betrag für deine Lieferadresse? Wenn eine Antwort offenbleibt, gilt die Ersparnis als unbestätigt. Berücksichtige darüber hinaus Rücksendebedingungen und Zuständigkeit im Reklamationsfall; ein zunächst günstiger Artikel kann insgesamt unpraktischer sein."
        ]
      ]
    },
    "coupon-sconti": {
      "title": "Amazon-Coupons und Rabatte: Aktionspreis und Referenzpreis unterscheiden",
      "summary": "So prüfst du Gutscheinbedingungen, Laufzeiten und den echten Endbetrag ohne doppelte Ersparnis.",
      "intro": "Ein Rabattaufkleber und ein Coupon sind nicht dasselbe. Auf Amazon können Prozentangaben, durchgestrichene Vergleichspreise, Aktionsrabatte und aktivierbare Coupons gleichzeitig erscheinen. Wer alles addiert, rechnet häufig einen Vorteil doppelt oder berücksichtigt Voraussetzungen nicht.\n\nDieser Ratgeber zeigt, wie du Preisnachlässe derselben Produktvariante prüfst und welchen Betrag du vor der Zahlung tatsächlich nachweisen kannst.",
      "sections": [
        [
          "Nicht jeder angezeigte Rabatt ist ein Coupon",
          "Eine Sparprozentzahl kann sich auf einen Referenzpreis beziehen, nicht auf einen zusätzlich abzuziehenden Gutschein. Ein Coupon verlangt möglicherweise eine gesonderte Aktivierung und kann nur für bestimmte Produkte, Mengen, Kundengruppen oder Laufzeiten gelten. Weitere Nachlässe hängen mit Abonnements oder zeitlich begrenzten Aktionen zusammen. Diese Mechanismen sind nicht austauschbar; der endgültige Preis entsteht erst aus den tatsächlich anwendbaren Bedingungen."
        ],
        [
          "Was du vor der Berücksichtigung prüfst",
          "Lies Laufzeit, Teilnahmebedingungen, Mindestmenge und Anwendbarkeit auf die gewählte Variante und den ausgewählten Verkäufer. Kontrolliere, ob der Nachlass bereits im angezeigten Preis enthalten ist. Endet eine Aktion während des Vergleichs, darf die zuvor angenommene Ersparnis nicht unverändert weitergelten. Unterscheide automatisch gewährte Preisreduzierungen von Coupons, die du im Warenkorb ausdrücklich aktivieren musst.\n\nAchte auch auf die Kombinierbarkeit verschiedener Angebote. Ein Rabatt kann bei einer anderen Farbe, Packungsgröße oder Versandoption wegfallen."
        ],
        [
          "Doppelte Anrechnung vermeiden",
          "DealFinder darf einen Coupon nur dann zum Gesamtbetrag berücksichtigen, wenn die Quelle seine Höhe und Gültigkeit nachvollziehbar bestätigt. Aus einer allgemeinen Prozentangabe lässt sich kein zusätzlicher Abzug ableiten. Ein bereits reduzierter Amazon-Preis darf nicht ein zweites Mal mit derselben „Amazon-Ersparnis“ verrechnet werden. Der entscheidende Nachweis ist die letzte Bestellübersicht. Fehlen Daten, bleibt der Gesamtbetrag unbestätigt; eine neue Prüfung ist ehrlicher als eine nicht belegte Sparzusage."
        ],
        [
          "Die wichtigste Frage ist nicht die Prozentzahl",
          "Ein durchgestrichener Preis, ein Aktionslabel oder ein Rabatt für einzelne Kundengruppen sagt allein wenig über die tatsächliche Wirtschaftlichkeit aus. Maßgeblich ist, ob der Vorteil genau für die benötigte Variante, in der gewünschten Menge und beim gewählten Verkäufer greift. Vergleiche den bezahlbaren Endbetrag mit gleichwertigen Angeboten und beziehe Lieferkosten ein, statt dich von einer auffälligen Prozentzahl leiten zu lassen."
        ],
        [
          "Eine einfache Methode zur Kontrolle",
          "Öffne dieselbe Produktvariante, lies die Couponbedingungen und prüfe Ablaufdatum, Verkäufer sowie Kombination mit anderen Aktionen. Kontrolliere an der Kasse, ob der Betrag wirklich abgezogen wurde und ob Versandkosten oder sonstige Bedingungen den Vorteil verändern. Notiere den Endbetrag und den Zeitpunkt der Prüfung. Preise und Aktionen können sich ändern; ein Screenshot vom Vortag ist kein aktueller Preisnachweis."
        ]
      ]
    },
    "nuovo-usato-renewed": {
      "title": "Neu, gebraucht oder generalüberholt auf Amazon: Angebote fair vergleichen",
      "summary": "Warum der Artikelzustand, Zubehör, Akku und Gewährleistung bei Preisvergleichen entscheidend sind.",
      "intro": "Ein neues und ein gebrauchtes Gerät können dieselbe Modellbezeichnung oder ASIN haben, ohne wirtschaftlich gleichwertig zu sein. Zustand, Verschleiß, Verpackung und Garantiebedingungen beeinflussen den tatsächlichen Wert. Amazon-Marktplätze zeigen neben Neuware auch gebrauchte, geöffnete und wiederaufbereitete Angebote.\n\nDieser Leitfaden hilft, solche Zustände voneinander zu trennen, bevor du einen vermeintlichen Bestpreis auswählst.",
      "sections": [
        [
          "Der Zustand verändert die Bedeutung des Preises",
          "Für dasselbe Modell können Neuware, Gebrauchtware und generalüberholte Geräte legitimerweise unterschiedlich viel kosten. Beschreibungen wie „wie neu“ oder „erneuert“ ersetzen keine Detailprüfung. Lies Zustandskategorie, Gebrauchsspuren und Lieferumfang, bevor du ein Angebot als günstiger bewertest. Ein Handelslabel verspricht nicht automatisch die Eigenschaften eines fabrikneuen Produkts. Auch ein geöffnetes Paket kann wichtige Zubehörteile vermissen lassen."
        ],
        [
          "Jede Angebotsseite einzeln prüfen",
          "Kontrolliere sichtbare Mängel, Zubehör, Verpackung, Rückgaberegeln sowie Dauer und Verantwortliche der geltenden gesetzlichen oder zusätzlichen Garantie. „Generalüberholt“ bedeutet nicht überall denselben Prozess; „gebraucht – wie neu“ ist nicht dasselbe wie neu. Finde heraus, ob Amazon selbst oder ein Drittanbieter verkauft und wohin du gegebenenfalls retournieren musst. Der niedrigste Betrag ist wenig hilfreich, wenn essenzielle Zubehörteile fehlen."
        ],
        [
          "Das richtige Vorgehen im Preisvergleich",
          "DealFinder stellt Angebote als unmittelbar vergleichbare Neupreise dar, wenn der Zustand anhand der Quelle bestätigt werden kann. Ist die Einstufung unklar, darf ein Preis nicht automatisch als gleichwertiger Richtwert erscheinen. Für gebrauchte oder wiederaufbereitete Geräte solltest du die jeweiligen Marktplatzfilter verwenden und jedes Angebot einzeln prüfen. Eine fehlende Preisangabe ist hilfreicher als ein irreführender Vergleich.\n\nBeachte auch den Zustand der Verpackung und die tatsächlich gültigen Servicebedingungen. Ein ungeprüfter Zustand kann einen scheinbar niedrigen Preis erklären."
        ],
        [
          "Akku, Zubehör und Verschleiß",
          "Bei wiederaufbereiteten Smartphones ist der Akkuzustand mindestens so wichtig wie eine saubere Oberfläche. Bei Kopfhörern, Robotern und kleinen Haushaltsgeräten können austauschbare Teile, Hygieneartikel oder Filter fehlen beziehungsweise verschlissen sein. Prüfe die angebotenen Mindeststandards, den Batteriezustand, Lieferumfang und verfügbare Ersatzteile. Dass ein Gerät optisch gut aussieht, belegt noch keine gleiche Restlebensdauer wie bei Neuware."
        ],
        [
          "Nur wirklich vergleichbare Zustände gegenüberstellen",
          "Wer Neuware sucht, sollte zunächst ausschließlich neue Angebote vergleichen. Lege für Gebraucht- oder Refurbished-Produkte eine eigene Vergleichsgruppe an und mische nicht „neuwertig“, „gebraucht“ und „neu“. Erst wenn Zustand, Ausstattung, Verkäuferbedingungen und mögliche Folgekosten klar sind, lässt sich ein Preis sinnvoll bewerten. Der Verzicht auf einen voreiligen Sieger schützt vor Fehlkäufen."
        ]
      ]
    },
    "resi-garanzia": {
      "title": "Amazon-Retouren und Gewährleistung bei Käufen in anderen Ländern",
      "summary": "Rückgabe, gesetzliche Rechte und Herstellergarantie beim grenzüberschreitenden Einkauf prüfen.",
      "intro": "Ein Smartphone von einem anderen europäischen Amazon-Marktplatz kann günstiger sein. Doch was passiert, wenn es defekt ankommt? Entscheidend sind Vertragspartner, anwendbare Verbraucherrechte und die konkreten Verkaufsbedingungen. Freiwillige Rückgabe, gesetzlicher Widerruf und Gewährleistung sind verschiedene Verfahren.\n\nDieser Leitfaden zeigt, welche Angaben du vor einer Auslandsbestellung sichern solltest und weshalb auch der mögliche Aufwand nach dem Kauf zum Preisvergleich gehört.",
      "sections": [
        [
          "Vor der grenzüberschreitenden Bestellung",
          "Ein attraktiver Preis allein entscheidet nicht über die Zweckmäßigkeit des Kaufs. Identifiziere den Vertragspartner, Rücksendeadresse, Fristen und Erstattungsweg. Amazon- und Verkäuferbedingungen können je nach Marktplatz, Produkttyp und Lieferland abweichen. Gehe nicht automatisch davon aus, dass jeder Auslandsauftrag genauso behandelt wird wie eine Bestellung auf Amazon.it.\n\nBeim Verbraucherkauf unter den jeweils anwendbaren EU-Regeln bestehen gesetzliche Rechte, die von freiwilligen Herstellergarantien zu unterscheiden sind. Prüfe trotzdem, wer tatsächlich verkauft und welche Bedingungen für den konkreten Auftrag gelten. Für eine Rückgabe wegen Meinungsänderung sind Verfahren, Versandziel und mögliche Rücksendekosten wichtig. Speichere die Bedingungen, die dir vor dem Kauf angezeigt wurden."
        ],
        [
          "Gesetzliche Gewährleistung und freiwillige Garantie",
          "Zwingende Verbraucherrechte, die Verantwortung des Verkäufers und eine zusätzliche kommerzielle Herstellergarantie sind unterschiedliche Ebenen. Sitz des Verkäufers und Ort des Einkaufs können den Ablauf beeinflussen. Manche technisch ähnlichen Produkte werden mit anderen Netzteilen, Handbüchern oder Ausstattungen verkauft. Prüfe vor einem teuren Auslandskauf daher Kompatibilität, Stromversorgung, Netzwerkstandards und die erreichbaren Servicekanäle für dein Land."
        ],
        [
          "Das Risiko gehört zu den Gesamtkosten",
          "Ein kleiner Rabatt kann sich bei längerer Lieferung, kostenpflichtiger Rücksendung oder aufwendiger Betreuung schnell relativieren. Betrachte diese Aspekte getrennt vom Artikelpreis. DealFinder kann Angebote auffindbar machen, aber nicht die konkrete Garantie- oder Rückgabepraxis eines einzelnen Verkäufers garantieren. Maßgeblich sind die zum Kaufzeitpunkt sichtbaren Bedingungen.\n\nBei fest verbauten Akkus, empfindlichen Bauteilen oder sperrigen Paketen kann die Rücksendung besonders kompliziert werden. Eine Garantiereparatur ist außerdem nicht immer über denselben Ablauf wie eine normale Retoure möglich. Lies die offiziellen EU-Verbraucherinformationen und beachte, dass zwingende Rechte nicht beliebig durch AGB aufgehoben werden können."
        ],
        [
          "Praktischer Check bei technischen Geräten",
          "Kontrolliere Modellcode und Marktversion sowie Netzteil, Tastatur, Handbuch und Unterstützung lokaler Netze. Kläre außerdem den Kontakt für Reklamation oder Reparatur. Ein niedriger Preis hilft wenig, wenn du einen Adapter separat kaufen musst oder eine Rücksendung kompliziert ist. Bewahre Rechnung und Bestellbestätigung auf und dokumentiere den Vertragspartner."
        ],
        [
          "Rücktritt, Rückgabe und Reparatur unterscheiden",
          "Widerrufsrechte, Ansprüche wegen Mängeln und freiwillige Herstellergarantien beruhen auf unterschiedlichen Voraussetzungen. Zuständige Stellen und Abläufe hängen vom konkreten Kauf ab. Prüfe daher vor der Bestellung die Regeln der ausgewählten Offerte, vor allem bei einem Verkäufer im Ausland. Unterstelle weder eine stets kostenlose internationale Retoure noch identische Optionen auf sämtlichen Amazon-Marktplätzen."
        ]
      ]
    }
  },
  "fr": {
    "varianti-identiche": {
      "title": "Même modèle ou simple nom similaire ? Vérifier les variantes avant de comparer",
      "summary": "Capacité, couleur, référence fabricant, accessoires et différences régionales sur Amazon.",
      "intro": "Deux fiches Amazon présentent le même nom, la même photo et parfois des avis similaires. Pourtant, à l’ouverture du colis, les produits peuvent être différents. C’est notamment le cas des smartphones, ordinateurs, appareils ménagers et accessoires : capacité, révision technique ou contenu du coffret peuvent changer sans que le titre le précise.\n\nCe guide aide à identifier les variantes avant de comparer les prix entre pays. L’essentiel est de distinguer les différences purement esthétiques des caractéristiques techniques et de vérifier les données qui comptent vraiment.",
      "sections": [
        [
          "Un nom commercial identique ne suffit pas",
          "Deux offres portant le même nom peuvent cacher des capacités distinctes, des révisions matérielles, des emballages régionaux ou des lots avec accessoires supplémentaires. Une description traduite ne détaille pas toujours les écarts. Commencez donc par la référence du modèle et, si elles existent, les informations EAN, GTIN ou numéro de pièce du fabricant. Ces références doivent être vérifiées, pas déduites d’une photo ressemblante.\n\nRecherchez la référence complète du fabricant, parfois désignée MPN ou code article. L’EAN ou le GTIN constituent des indices supplémentaires uniquement s’ils correspondent à la variante sélectionnée : certains sites regroupent plusieurs versions. Si la quantité, les accessoires, la langue du clavier ou la prise électrique changent, il faut recommencer le comparatif."
        ],
        [
          "Comparer les caractéristiques vraiment importantes",
          "Pour l’informatique et l’électronique, vérifiez mémoire, normes réseau, prise et tension, disposition du clavier et référence SKU. Pour la maison, regardez dimensions, nombre d’unités, version et alimentation. Pour un appareil photo, un objectif fourni peut changer considérablement la valeur du kit. Comparer un boîtier nu à un coffret avec objectif n’a aucun sens, même si le nom principal est identique. Notez les caractéristiques indispensables avant la commande."
        ],
        [
          "Quand exclure un prix de la comparaison",
          "Lorsqu’un marché ne permet pas d’identifier le produit avec certitude, il vaut mieux ne pas présenter son prix comme une offre équivalente. DealFinder peut proposer une recherche manuelle sans certifier l’identité de la variante. Une ligne vide protège mieux l’acheteur qu’un rapprochement trompeur. En cas de doute, ouvrez les deux fiches Amazon et comparez numéro de pièce et configuration retenue.\n\nSi le code complet manque, consultez la documentation officielle du fabricant et recherchez la correspondance entre SKU et caractéristiques. Les sélecteurs de couleur, capacité ou coffret peuvent modifier l’ASIN et le prix sans changer de page. Tant qu’une information essentielle reste inconnue, une photo similaire ne prouve pas l’équivalence."
        ],
        [
          "Exemples en électronique et habillement",
          "Pour un ordinateur portable, comparez processeur, clavier, RAM, stockage et chargeur. Pour un appareil photo, distinguez boîtier seul et kit avec objectif. Pour les vêtements, une taille nominale identique ne garantit pas les mêmes mesures ; les grilles des fabricants peuvent varier d’un marché à l’autre. Ces détails influencent la satisfaction autant que le tarif. Une comparaison utile doit porter sur la même configuration."
        ],
        [
          "Créer votre fiche de vérification",
          "Avant d’ouvrir plusieurs boutiques, notez les critères incontournables : marque, code exact, dimensions, compatibilité et accessoires. Confrontez chaque offre à cette liste. Si une donnée essentielle manque, classez l’offre parmi celles à vérifier. Cette petite habitude évite de comparer une version de base à un modèle premium ou un coffret européen à une version destinée à un autre marché."
        ]
      ]
    },
    "cambi-bce": {
      "title": "Livre sterling, zloty, couronne et dollar : lire les taux de change de la BCE",
      "summary": "Conversion indicative en euros, frais bancaires et montant réellement débité lors d’un achat Amazon.",
      "intro": "Vous trouvez un produit affiché en livres sterling ou en zlotys à un prix apparemment inférieur à celui du marché italien. Combien paierez-vous réellement en euros ? Le convertisseur donne une première estimation, pas nécessairement la somme portée sur le relevé bancaire. Taux de référence, commissions et date du paiement peuvent faire varier le résultat.\n\nNous expliquons comment utiliser les taux de la Banque centrale européenne dans un comparatif Amazon international et pourquoi une économie affichée en euros peut diminuer au moment du règlement.",
      "sections": [
        [
          "Le montant d’origine reste dans la devise locale",
          "Amazon.co.uk peut afficher des livres sterling, Amazon.pl des zlotys et Amazon.com des dollars américains. DealFinder peut convertir ces montants à l’aide des taux de référence de la Banque centrale européenne. La comparaison devient plus lisible, mais cette conversion n’est ni un devis bancaire ni la promesse d’un paiement effectivement effectué en euros.\n\nLes taux de référence de la BCE sont publiés à titre d’information. La banque peut appliquer un autre taux, à une autre date, avec une marge supplémentaire. Conservez donc toujours le montant et la devise d’origine à côté de l’équivalent indicatif en euros. Cela permet de distinguer un changement de prix du produit d’une simple fluctuation du taux de change."
        ],
        [
          "Pourquoi le débit final peut être différent",
          "La banque, l’émetteur de la carte, le réseau de paiement ou la plateforme peuvent utiliser un autre taux et facturer des frais. La date de conversion réelle peut différer de celle du cours BCE utilisé dans le comparateur. Sur une somme importante, un faible écart en pourcentage a un effet sensible. De plus, convertir seulement le prix du produit ne prend pas toujours en compte livraison, taxes ou coûts d’un éventuel retour international."
        ],
        [
          "Décider avec prudence",
          "Utilisez le prix converti pour identifier les offres qui méritent une vérification, jamais pour garantir une économie précise. Vérifiez la devise retenue au paiement et les commissions éventuelles de la carte. Pour comparer Royaume-Uni, Pologne et Italie, séparez le taux de change des frais de transport et des conditions du vendeur. Si aucun taux fiable n’est disponible, mieux vaut ne pas afficher de conversion que calculer un montant arbitraire.\n\nLorsque deux offres ne diffèrent que de quelques euros, le gain demeure incertain jusqu’au récapitulatif final. Il n’est pas nécessaire de prédire les devises : il faut distinguer prix d’origine, référence BCE et coût appliqué par le moyen de paiement. Consultez les tarifs de votre carte, notamment l’éventuelle option de conversion proposée lors de la commande."
        ],
        [
          "Taux indicatif et somme réellement prélevée",
          "Le cours de référence de la BCE fournit une base commune pour rapprocher livres sterling, zlotys et autres devises de l’euro. Il peut différer de celui de l’établissement bancaire ou de la conversion proposée au paiement, et des frais supplémentaires sont possibles. Le montant converti dans un tableau constitue donc une aide au choix, non une garantie sur le débit réel."
        ],
        [
          "Bien interpréter un petit écart",
          "Si deux offres ne présentent que quelques euros de différence après conversion, tenez compte du change, des commissions et de la livraison. Le taux de référence peut provenir d’un jour ouvré différent de celui de votre achat. Gardez la devise d’origine comme donnée principale et servez-vous de l’euro pour effectuer un premier tri, sans annoncer une économie certaine à partir d’un écart minime."
        ]
      ]
    },
    "acquisti-extra-ue": {
      "title": "Acheter sur Amazon hors de l’Union européenne : taxes, douane et livraison",
      "summary": "Identifier la TVA à l’importation, les éventuels droits de douane et les frais de transport avant de payer.",
      "intro": "Une offre sur Amazon.co.uk ou Amazon.com peut sembler intéressante. Avant de commander, il faut pourtant savoir d’où part réellement le colis et quelles sommes s’ajoutent au paiement. TVA à l’importation, droits de douane et frais de gestion du transporteur sont distincts. Le nom de domaine Amazon ne révèle pas, à lui seul, le parcours logistique.\n\nCe guide explique les vérifications à effectuer pour une livraison depuis un pays hors UE vers l’Italie, sans inventer une estimation douanière. L’objectif est de repérer les montants connus et les dépenses encore incertaines.",
      "sections": [
        [
          "Vérifier le véritable point de départ du colis",
          "Le domaine du site ne décrit pas forcément le trajet réel. Un article vendu sur Amazon.co.uk ou Amazon.com peut être proposé et expédié par des sociétés différentes, depuis plusieurs entrepôts. Repérez le vendeur, l’expéditeur et, lorsque l’information est fournie, le lieu de départ. Sélectionnez votre adresse de livraison et lisez le récapitulatif plutôt que de déduire des frais du seul nom « Royaume-Uni » ou « États-Unis ».\n\nInversement, une offre sur un marché européen peut partir d’un stock extérieur à l’Union. Le lieu d’expédition et les responsabilités contractuelles comptent davantage que l’extension du site. Si l’origine reste inconnue, considérez les coûts d’importation comme non vérifiés."
        ],
        [
          "TVA, droits et frais de dossier ne sont pas synonymes",
          "La TVA à l’importation, d’éventuels droits de douane et les frais de dédouanement du transporteur correspondent à des postes différents. Amazon peut, pour certaines commandes, afficher une provision liée aux frais d’importation : il faut lire les conditions associées. Un pourcentage uniforme appliqué à tous les produits serait trompeur, car la catégorie, la valeur et le trajet peuvent modifier les règles applicables.\n\nNe supposez jamais qu’un montant non indiqué est nul. Un comparatif incomplet ne doit pas être présenté comme un prix final garanti. Conservez les conditions de paiement consultées au moment de choisir."
        ],
        [
          "Trois étapes pour vérifier le montant",
          "Ouvrez la fiche du produit sur le marché retenu et renseignez l’adresse de livraison italienne. Confirmez ensuite l’identité du vendeur et les indications de transport. Enfin, dans le panier et le récapitulatif de commande, recherchez les montants explicites de livraison, taxes et importation. Vérifiez si tout est inclus ou si d’autres frais restent possibles. Un changement de variante, de quantité ou de destination impose de refaire le calcul."
        ],
        [
          "Marché européen, origine et pays d’expédition",
          "Le pays du site ne révèle pas nécessairement où se trouve le paquet. Un article vendu depuis un marché de l’UE peut partir d’un entrepôt différent ; l’origine industrielle du produit ne suffit pas non plus à déterminer les formalités. Distinguez donc plateforme de vente, pays de fabrication, lieu d’expédition et vendeur contractuel. Ces informations évitent de mauvaises conclusions sur TVA et droits de douane."
        ],
        [
          "Trois questions avant de confirmer",
          "Qui vend et qui expédie ? Les frais d’importation et de traitement sont-ils détaillés ? Le total final comprend-il la livraison à votre adresse ? Si une réponse manque, ne considérez pas l’économie comme vérifiée. Examinez également les conditions de retour et la procédure de réclamation : une offre séduisante sur le prix d’achat peut devenir moins pratique dans son ensemble."
        ]
      ]
    },
    "coupon-sconti": {
      "title": "Coupons Amazon et réductions : éviter de compter deux fois la même remise",
      "summary": "Vérifier prix de référence, dates de validité, conditions des promotions et montant final.",
      "intro": "Un pourcentage de réduction affiché sur Amazon ne correspond pas nécessairement à un coupon supplémentaire. Prix barrés, promotions automatiques et coupons à activer peuvent apparaître ensemble. Les additionner sans vérifier les conditions conduit parfois à compter deux fois la même économie.\n\nCe guide présente une méthode pour vérifier les remises applicables à la variante choisie et déterminer le prix réellement confirmé avant de payer.",
      "sections": [
        [
          "Une remise affichée n’est pas toujours un coupon",
          "Le pourcentage présenté peut exprimer une différence avec un prix de référence, sans ouvrir droit à une réduction supplémentaire. Un coupon, en revanche, peut exiger une activation et ne concerner que certaines variantes, quantités, catégories de clients ou dates. D’autres offres dépendent d’un abonnement ou d’une opération limitée dans le temps. Ces mécanismes ne sont pas interchangeables. Seules les conditions effectivement satisfaites déterminent le prix à régler."
        ],
        [
          "Contrôles avant de retenir une promotion",
          "Lisez les conditions d’éligibilité, la date de fin, la quantité requise et la compatibilité avec la variante ainsi que le vendeur sélectionnés. Vérifiez si la remise est déjà incluse dans le prix affiché. Une promotion expirée pendant le comparatif ne doit pas continuer à apparaître comme disponible. Distinguez les baisses automatiques des avantages qu’il faut activer dans le panier.\n\nVérifiez également si les coupons se cumulent. Un changement de couleur, taille, lot ou mode de livraison peut modifier l’offre."
        ],
        [
          "Éviter le double comptage",
          "DealFinder ne doit intégrer un coupon au total que lorsque la source permet d’en confirmer le montant et les conditions. Un simple pourcentage général ne justifie pas une déduction supplémentaire. De même, une réduction déjà incorporée au prix Amazon ne peut être retirée une seconde fois. Le récapitulatif final constitue la vérification décisive. Lorsque les données manquent, mieux vaut indiquer que le total reste à confirmer que promettre une économie non démontrée."
        ],
        [
          "La bonne question n’est pas le pourcentage affiché",
          "Un prix barré, un bandeau promotionnel ou une remise réservée à certains acheteurs ne renseigne pas, à lui seul, sur la valeur de l’offre. Demandez-vous plutôt si la réduction s’applique réellement à la variante nécessaire, à la quantité voulue et au vendeur choisi. Comparez les montants finaux pour des produits identiques et prenez les frais d’expédition en compte. Une forte remise affichée n’est pas automatiquement la meilleure solution."
        ],
        [
          "Une méthode rapide de vérification",
          "Ouvrez exactement la même variante, consultez les conditions du coupon et vérifiez sa date limite, son vendeur et le cumul éventuel avec d’autres remises. Au paiement, confirmez que le montant a bien été déduit et que livraison ou autres conditions n’annulent pas l’avantage. Notez le prix final et la date du contrôle. Les promotions évoluent : une capture d’écran ancienne ne confirme pas un prix aujourd’hui."
        ]
      ]
    },
    "nuovo-usato-renewed": {
      "title": "Neuf, d’occasion ou reconditionné sur Amazon : comparer à conditions égales",
      "summary": "Comprendre l’état, l’usure, la batterie, les accessoires et les garanties avant de choisir.",
      "intro": "Un produit neuf et un appareil d’occasion peuvent porter le même nom de modèle et parfois le même ASIN, tout en ayant une valeur très différente. L’état, l’usure, l’emballage, les accessoires et les conditions de garantie expliquent une partie des écarts. Amazon propose notamment des offres neuves, utilisées, ouvertes ou reconditionnées.\n\nCe guide aide à comparer chaque type d’offre sans confondre une baisse de prix avec un produit parfaitement équivalent.",
      "sections": [
        [
          "L’état du produit change le sens du prix",
          "Un même modèle peut se vendre à des tarifs différents selon qu’il est neuf, d’occasion ou reconditionné. Les appellations commerciales ne remplacent pas la lecture des détails. Vérifiez la présence de traces d’usage, les pièces incluses et l’état du conditionnement. Une mention comme « comme neuf » ne transforme pas le produit en article neuf. Les accessoires manquants ou une révision différente peuvent justifier une grande partie de l’écart."
        ],
        [
          "Ce qu’il faut contrôler sur chaque fiche",
          "Examinez l’état annoncé, les éventuelles marques, les accessoires, la boîte, les règles de retour et les garanties légales ou commerciales applicables ainsi que leurs responsables. Le terme « reconditionné » ne garantit pas nécessairement la même prestation partout ; « occasion, comme neuf » n’équivaut pas à neuf. Identifiez le vendeur, Amazon ou un tiers, et le lieu de retour éventuel. Un prix minimal perd de son intérêt si un élément indispensable doit être acheté séparément."
        ],
        [
          "La bonne méthode dans un comparateur",
          "DealFinder présente des prix comme directement comparables pour des articles neufs lorsque leur état a été vérifié. Si cette information n’est pas fiable, une offre ne devrait pas devenir automatiquement une référence. Pour rechercher de l’occasion ou du reconditionné, utilisez les filtres du marché concerné et inspectez les fiches individuellement. Une ligne sans prix vérifié est préférable à une comparaison trompeuse.\n\nContrôlez aussi les éléments de la boîte et les conditions d’assistance. L’incertitude sur l’état du produit peut expliquer un prix inhabituellement bas."
        ],
        [
          "Batterie, composants et signes d’usure",
          "Pour un smartphone reconditionné, la santé de la batterie compte autant que l’état extérieur. Pour les écouteurs, aspirateurs et petits appareils, filtres, pièces consommables ou accessoires peuvent manquer ou être usés. Recherchez les standards annoncés par le vendeur, l’état de la batterie, les pièces fournies et la disponibilité des remplacements. Un appareil propre en apparence ne possède pas nécessairement la même durée de vie restante qu’un produit neuf."
        ],
        [
          "Comparer uniquement des états équivalents",
          "Si vous cherchez du neuf, commencez par comparer uniquement des offres neuves. Créez un comparatif distinct pour le reconditionné et l’occasion, sans mélanger des niveaux d’état différents. Pour chaque groupe, confrontez accessoires, obligations du vendeur, retours et coûts futurs éventuels. Le choix économique doit se fonder sur des offres réellement comparables, et non sur le prix le plus spectaculaire."
        ]
      ]
    },
    "resi-garanzia": {
      "title": "Retours et garanties sur Amazon entre pays européens : les points à vérifier",
      "summary": "Distinguer rétractation, garantie légale, garantie commerciale et frais de retour internationaux.",
      "intro": "Acheter un smartphone sur un autre site Amazon européen peut être intéressant. Mais qui intervient si l’appareil arrive défectueux ? La réponse dépend du vendeur contractuel, des droits du consommateur applicables et des modalités de la commande. Retour commercial, droit de rétractation et garantie légale sont des procédures différentes.\n\nCe guide propose une méthode pour vérifier délais, responsabilités et coûts possibles avant de commander à l’étranger. La comparaison doit tenir compte de l’après-vente, pas seulement du panier.",
      "sections": [
        [
          "Avant de commander dans un autre pays",
          "Un prix attrayant ne suffit pas à évaluer la pertinence d’un achat. Identifiez le vendeur contractuel, l’adresse de retour, les délais et les modalités de remboursement. Les règles d’Amazon et celles des vendeurs peuvent varier suivant le marché, le produit et le pays de livraison. Ne supposez pas que toutes les commandes étrangères suivent la procédure d’Amazon.it.\n\nLorsque la transaction relève des protections européennes applicables, certains droits ne doivent pas être confondus avec une garantie commerciale facultative du fabricant. Vérifiez toutefois le cocontractant et les conditions de la vente. En cas de changement d’avis, consultez procédure, destination du colis retourné et responsabilité des frais selon le cas. Conservez les conditions affichées avant le paiement."
        ],
        [
          "Garantie légale et garantie commerciale",
          "Les droits imposés par la loi, le service après-vente du constructeur et une garantie commerciale supplémentaire relèvent de cadres distincts. L’identité du vendeur et le lieu d’achat peuvent influencer les démarches. Des appareils proches peuvent être livrés avec des chargeurs, manuels ou accessoires différents. Avant d’acheter un produit coûteux, vérifiez documentation, alimentation, compatibilité réseau et possibilités d’assistance dans votre pays."
        ],
        [
          "Le risque fait partie du coût total",
          "Une petite réduction peut ne pas compenser un délai plus long, un retour payant ou une assistance complexe. Évaluez ces éléments séparément du prix du produit. DealFinder aide à repérer des offres et à en comprendre les limites, mais ne peut garantir les conditions d’un vendeur particulier. La référence reste la documentation accessible sur la fiche au moment de la commande.\n\nLes batteries intégrées, pièces fragiles et colis volumineux peuvent compliquer un retour international. Une réparation couverte par une garantie ne suit pas forcément le même circuit qu’un simple renvoi. Consultez les informations officielles de l’UE et gardez à l’esprit que des conditions commerciales ne peuvent pas supprimer les protections légales impératives lorsqu’elles s’appliquent."
        ],
        [
          "Vérification pratique pour un appareil technologique",
          "Avant d’acheter à l’étranger, contrôlez le code de la version destinée au marché, la prise, le clavier, le manuel, la compatibilité avec les normes et réseaux locaux et la procédure de réparation. Un prix inférieur ne compense pas toujours l’achat d’un adaptateur indispensable ou une restitution compliquée. Conservez facture et confirmation de commande, avec l’identité du vendeur responsable."
        ],
        [
          "Rétractation, retour et réparation ne sont pas identiques",
          "Le droit de changer d’avis, les recours pour défaut et les garanties commerciales du fabricant reposent sur des conditions différentes. Procédures et intervenants varient selon la transaction. Lisez les modalités précises de l’offre avant de payer, notamment si le vendeur se trouve dans un autre pays. Ne présumez ni de retours internationaux systématiquement gratuits ni de démarches identiques sur tous les marchés Amazon."
        ]
      ]
    }
  }
}
JSON, true, 512, JSON_THROW_ON_ERROR);
