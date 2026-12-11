<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
return json_decode(<<<'JSON'
{
  "recensione-ugreen-nasync-dxp8800-ultra": [
    [
      "Otto alloggiamenti per dischi e crescita dell’archivio",
      "Connettività avanzata per reti veloci",
      "Opzioni software e di espansione"
    ],
    [
      "Costo complessivo alto con i dischi",
      "Ingombro e consumi da considerare",
      "Serve un piano di backup esterno"
    ],
    "Consigliabile a utenti avanzati con molti dati e una rete adeguata; sovradimensionato se bastano poche unità per uso domestico."
  ],
  "recensione-amazfit-active-max": [
    [
      "Display AMOLED da 1,5 pollici",
      "Mappe offline e memoria 4 GB",
      "Autonomia dichiarata fino a 25 giorni"
    ],
    [
      "Più voluminoso di orologi piccoli",
      "La durata dipende dalle funzioni attive",
      "Alcune funzioni differiscono tra Android e iOS"
    ],
    "Una scelta documentale convincente per chi usa mappe e sport con frequenza; Active 2 può bastare per notifiche e attività semplici."
  ],
  "recensione-mova-z70-roller-ultra": [
    [
      "Lavaggio a rullo per pavimenti duri",
      "Stazione di servizio che facilita la manutenzione",
      "Mappatura e impostazioni di pulizia"
    ],
    [
      "Ingombro della stazione",
      "Ricambi e pulizia ancora necessari",
      "Prestazioni dipendenti dal tipo di sporco"
    ],
    "Da valutare se il lavaggio dei pavimenti è prioritario: meglio confrontare test indipendenti e costo dei consumabili prima di scegliere."
  ],
  "recensione-huawei-freebuds-neo": [
    [
      "Auricolari leggeri e compatti",
      "ANC configurabile e connessione multipoint",
      "Controllo tramite applicazione"
    ],
    [
      "Vestibilità soggettiva",
      "Funzioni dell’app variabili per piattaforma",
      "Autonomia effettiva influenzata dall’ANC"
    ],
    "Opzione interessante per chi alterna lavoro e ascolto, purché app, gommini e assistenza siano compatibili con i propri dispositivi."
  ],
  "recensione-switchbot-lock-ultra": [
    [
      "Installazione retrofit su porte compatibili",
      "Modalità di accesso espandibili",
      "Opzioni di alimentazione di riserva"
    ],
    [
      "Compatibilità meccanica da controllare",
      "Riconoscimento facciale richiede accessorio",
      "Funzioni remote dipendenti da hub e rete"
    ],
    "Può semplificare la gestione degli accessi quando cilindro e kit sono compatibili; indispensabile pianificare l’accesso di emergenza."
  ],
  "recensione-ugreen-nasync-dxp4800-pro": [
    [
      "Quattro baie per archivi crescenti",
      "Organizzazione locale di foto e file",
      "Accesso condiviso per più dispositivi"
    ],
    [
      "Dischi da acquistare separatamente se esclusi",
      "Backup indipendente sempre necessario",
      "Consumi e manutenzione superiori a un SSD esterno"
    ],
    "Un compromesso possibile per famiglie e professionisti con raccolte digitali grandi, meno adatto a chi conserva solo poche copie occasionali."
  ],
  "recensione-roborock-qrevo-s-pro": [
    [
      "Aspirazione fino a 18.500 Pa dichiarati",
      "Lavaggio e asciugatura panni nella base",
      "Navigazione LiDAR e comandi tramite app"
    ],
    [
      "Altezza non adatta a tutti i mobili",
      "Gli ostacoli molto piccoli richiedono attenzione",
      "Consumi e manutenzione della base"
    ],
    "Soluzione equilibrata per pulizia ricorrente di pavimenti e tappeti, se lo spazio per la stazione e i costi di gestione sono sostenibili."
  ]
}
JSON, true, 512, JSON_THROW_ON_ERROR);
