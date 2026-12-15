# DealFinder v3.7.28 — revisione manuale dei 14 writer senza dominio regex

Data: 15 dicembre 2026  
Sorgente: ROOT locale ricostruita v3.7.28 (8.050 file; 538 PHP).  
Metodo: inventario statico read-only dei soli PHP first-party ammissibili; esclusi config privati, segreti, cache e payload runtime. Il rilevatore ha individuato 84 file con indicatori di scrittura. I 14 sotto non avevano un match nei pattern di dominio: sono stati aperti e classificati manualmente.

| File | Indicatori | Classificazione manuale | Esito |
|---|---|---|---|
| `app/modules/admin/AdminBlogDrafts.php` | file mutation, fopen, lock | Blog / bozze editoriali su file; dominio Blog, non autorità sconosciuta | Classificato |
| `app/modules/admin/AdminNewsletterSupport.php` | fopen | Helper CSV Newsletter; stream temporaneo `php://temp`, nessuna persistenza applicativa | Non writer persistente |
| `app/modules/admin/AdminSecurity.php` | file mutation | Configurazione e stato di sicurezza Admin | Classificato |
| `app/modules/admin/AdminSettingsProvision.php` | SQL transaction, SQL mutation | Provisioning esplicito dello schema Settings; DDL amministrativo | Classificato |
| `app/services/PortalAuthorityMode.php` | fopen | Lettura del marker dell'autorità commerciale; selector, non writer | Classificato |
| `app/services/PortalBusinessLockOwner.php` | file mutation, fopen, lock, SQL mutation | Infrastruttura lock business e replica timestamp; writer fence | Classificato |
| `app/services/PortalFileCacheRepository.php` | fopen | Repository di lettura cache file; nessuna mutazione | Non writer persistente |
| `app/services/PortalMysqlLockProbe.php` | lock | Probe GET_LOCK/RELEASE_LOCK; infrastruttura lock SQL | Classificato |
| `app/services/PortalSnapshotReader.php` | fopen | Lettura snapshot file e controlli freschezza | Non writer persistente |
| `app/services/PortalSqlFileReplica.php` | file mutation, fopen | Replica file derivata da stato SQL; non autorità primaria | Classificato |
| `app/services/PublicPageCacheDrain.php` | fopen | Ispezione/drain read-only della cache pubblica; nessuna scrittura rilevata | Non writer persistente |
| `app/services/SqlPublicComparator.php` | SQL mutation, transaction | Cache/eventi del comparatore pubblico | Classificato |
| `app/services/SqlPublicPageCache.php` | SQL mutation | Cache pagine pubbliche in MySQL | Classificato |
| `app/services/SqlRequestProtection.php` | SQL mutation, transaction | Rate limit e circuit breaker SQL | Classificato |

## Risultato

- 84/84 file con indicatori sono rappresentati nell'inventario.
- 14/14 file senza dominio regex hanno una classificazione manuale.
- 4 file sono helper/lettori/probe senza scrittura persistente (NewsletterSupport, FileCacheRepository, SnapshotReader, PublicPageCacheDrain).
- Non emerge un quindicesimo dominio di persistenza sconosciuto da questi 14 file.
- La classificazione statica non prova che ogni percorso dinamico sia coperto dal writer fence: restano da verificare i call-site, l'ammissione reale e i writer esterni/cron.

## Ricevute lette come selector o prova di recovery

La ricerca completa di `WHERE event_type` nella ROOT v3.7.28 ha trovato dipendenze decisionali dai soli otto eventi già identificati:
- Runtime: `runtime.authority.activate`, `runtime.authority.rollback` (il secondo contiene il digest richiesto per la riconciliazione post-rollback).
- Token: `runtime.token.authority.activate`.
- Discovery: `runtime.discovery.authority.activate`.
- Blog: `blog.authority.activate`, `blog.authority.deactivate`.
- HERO: `hero_campaign.authority.activate`, `hero_campaign.authority.deactivate`.

Altri eventi `df_users_audit_log` (ad esempio audit Settings/CMS/SEO, cache migration e step-up) sono registrati, ma non sono letti come selector di autorità nei sorgenti esaminati. Non aggiungerli al registro ricevute senza un requisito concreto.

## Prossimo gate

Progettare il registro durevole solo per i domini con dipendenza reale da queste prove; mantenere gli audit ordinari separati. La ricevuta runtime rollback deve conservare i dettagli/digest necessari al flusso di riconciliazione. Nessuna ricevuta storica mancante va ricostruita.