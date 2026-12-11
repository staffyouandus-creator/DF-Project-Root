<?php
declare(strict_types=1);
/** Read-only view body. Access checks, data collection and shell remain in AdminScreen/Controller. */
final class DF_AdminCockpitRenderer {
    public static function render(array $m,array $readiness,array $r,Closure $escape,Closure $icon,Closure $statBar,Closure $statNumber): string {
        $e=static fn($v)=>$escape((string)$v);
        $num=static fn($v)=>$v===null?'N/D':number_format((float)$v,0,',','.');
        $state=static fn(array $x)=>($x['state']??null)==='disabled'?'Non abilitato':'Non disponibile';
        $link=static fn(string $section): string => '/admin/index.php?section='.$escape($section);
        $card=static function(string $title,string $section,string $metric,string $detail,string $extra='',string $class='',string $tag='') use($link,$escape,$icon): string {
            return '<section class="card df-cockpit-card '.$class.'"><div class="card-body"><div class="df-cockpit-head"><h2>'.$escape($title).'</h2>'.$icon($title==='Budget API locale'?'gauge':$section).'</div><div class="df-cockpit-value">'.$metric.'</div><p class="df-cockpit-detail small">'.$detail.'</p>'.($extra!==''&&in_array($section,['newsletter','system','seo','blog','settings'],true)?'<details class="df86-cockpit-details" open><summary>Dettagli</summary>'.$extra.'</details>':$extra).'<a class="df-cockpit-link" href="'.$link($section).'">Apri modulo <span aria-hidden="true">›</span></a></div></section>';
        };

        $a=$r['api'];
        $n=$r['newsletter'];
        $sys=$r['system'];
        $seo=$r['seo'];
        $blog=$r['blog'];
        $security=$r['security'];
        $authorized=count(array_filter($readiness,static fn($v)=>$v['state']==='Accesso autorizzato'));
        $readinessTotal=count($readiness);

        $hero='<div class="df-cockpit-top"><div><strong>Situazione operativa</strong><div class="small text-secondary">Aggiornato '.$e($r['at']).' UTC · Lettura locale · Nessuna chiamata Amazon</div></div><a class="btn btn-outline-secondary btn-sm" href="/admin/index.php">Aggiorna panoramica</a></div>';

        $body='<div class="df-cockpit">'.$hero.'<div class="df-cockpit-grid">';

        if ($a['state']==='available') {
            $known=$a['used']!==null && $a['cap']!==null && $a['cap']>0;
            $pct=$known?max(0,min(100,(int)round($a['used']/$a['cap']*100))):0;
            $bar=$known?$statBar('Utilizzo budget locale',$a['used'],$a['cap']):'';
            $extra='<div class="df-cockpit-mini"><div><strong>'.(!empty($a['daily_cap_disabled'])?'Senza tetto':$num($a['remaining'])).'</strong><span>residui nel budget locale</span></div><div><strong>'.$e($a['tps']??'N/D').'</strong><span>TPS impostati</span></div></div>'.$bar.'<div class="df-cockpit-note">Finestra giornaliera locale: '.$e($a['day']).' UTC · Quota Amazon ufficiale: N/D.</div>';
            $body.=$card('Budget API locale','api-cache',$num($a['used']).' / '.(!empty($a['daily_cap_disabled'])?'Senza tetto':$num($a['cap'])),$known?($pct.'% del budget locale utilizzato'):(!empty($a['daily_cap_disabled'])?'Tetto locale disattivato':'Budget locale non completamente disponibile'),$extra,'is-wide is-primary','Api budget');

            $ratio=$a['ratio']===null?'N/D':number_format($a['ratio']*100,1,',','.').'%';
            $extra=$statBar('Tentativi falliti',$a['failed'],$a['attempts'],'warning',true).'<div class="df-cockpit-mini"><div><strong>'.$num($a['failed']).'</strong><span>fallimenti registrati</span></div><div><strong>'.$ratio.'</strong><span>cache hit catalogo</span></div></div><div class="df-cockpit-note">Economy Mode '.($a['economy']?'ON':'OFF').' · '.$e($a['mode']).' · '.$num($a['markets']).' marketplace monitorati · Load Balancer '.($a['balancer']?'ON':'OFF').'</div>';
            $body.=$card('API e cache','api-cache',$num($a['attempts']).' tentativi','Tentativi registrati nel giorno UTC.',$extra,'is-medium','Api runtime');
        }
        else {
            $body.=$card('Budget API locale','api-cache',$state($a),'Budget non rilevato.');
            $body.=$card('API e cache','api-cache',$state($a),'Nessun dato reale visualizzato.','<div class="df-cockpit-note">Il cockpit non mostra valori fittizi: i dati assenti restano non disponibili.</div>','is-medium','Api runtime');
        }

        if ($n['state']==='available') {
            $extra=$statBar('Iscritti attivi',$n['active'],$n['total'],'positive',true).'<div class="df-cockpit-note">Audit permanente: '.$num($n['audit']).' eventi · accesso separato nel modulo Newsletter.</div>';
            $body.=$card('Newsletter','newsletter',$num($n['active']).' attivi',$num($n['total']).' iscritti · '.$num($n['unsubscribed']).' disiscritti',$extra,'is-medium is-accent','Newsletter');
        }
        else {
            $body.=$card('Newsletter','newsletter',$state($n),'Nessun dato reale visualizzato.','<div class="df-cockpit-note">Abilitazione e privilegi si verificano dal modulo dedicato.</div>','is-medium is-accent','Newsletter');
        }

        $secExtra='<div class="df-cockpit-mini"><div><strong>'.($security['recent']?'OK':'Rinnova').'</strong><span>validità TOTP operativa</span></div></div><div class="df-cockpit-note">'.(!empty($security['permanent'])?'Accesso permanente · scadenze di sessione attive.':'Staging fino al '.$e($security['until']).' UTC.').'</div>';
        $body.=$card('Sicurezza','security','MFA verificata',$security['recent']?'TOTP recente · azioni autorizzabili.':'TOTP non recente · rinnova solo per sicurezza critica.',$secExtra,'is-medium is-alert','Sicurezza');

        $sysMetric=$sys['state']==='available'?'PHP '.$e($sys['php']):$state($sys);
        $sysDetail=$sys['state']==='available'?'MySQL '.$e($sys['mysql']).' · PDO MySQL '.($sys['pdo_mysql']?'presente':'assente'):'Runtime non rilevato.';
        $sysExtra='<div class="df-cockpit-mini"><div><strong>'.($sys['state']==='available'?'OK':'N/D').'</strong><span>runtime locale</span></div><div><strong>'.(!empty($sys['pdo_mysql'])?'PDO':'N/D').'</strong><span>driver database</span></div></div><div class="df-cockpit-note">Verifica locale del sistema applicativo, non monitoraggio uptime.</div>';
        $body.=$card('Sistema','system',$sysMetric,$sysDetail,$sysExtra,'','Sistema');

        if ($seo['state']==='available') {
            $extra=$statBar('URL con anomalie',$seo['issues'],$seo['urls'],'warning',true).'<div class="df-cockpit-mini"><div><strong>'.$num($seo['urls']).'</strong><span>URL nello snapshot</span></div><div><strong>'.$num($seo['issues']).'</strong><span>con anomalie</span></div></div><div class="df-cockpit-note">robots.txt '.($seo['robots']?'OK':'da verificare').' · Snapshot di release, non scansione live.</div>';
            $body.=$card('SEO','seo',$num($seo['issues']).' anomalie',$seo['issues']===0?'Snapshot SEO senza anomalie segnalate.':'Richiede controllo delle voci segnalate.',$extra,'','Seo');
        }
        else {
            $body.=$card('SEO','seo',$state($seo),'Inventario SEO non disponibile.','<div class="df-cockpit-note">Il modulo SEO resta separato e consultabile solo se autorizzato.</div>','','Seo');
        }

        if ($blog['state']==='available') {
            $extra=$statBar('Articoli pubblicati',$blog['published'],($statNumber($blog['published'])&&$statNumber($blog['scheduled'])&&$statNumber($blog['unknown'])?$blog['published']+$blog['scheduled']+$blog['unknown']:null),'positive',true).'<div class="df-cockpit-note">'.$num($blog['scheduled']).' programmati</div><div class="df-cockpit-note">Voci da verificare: '.$num($blog['unknown']).'. Catalogo editoriale di sola lettura.</div>';
            $body.=$card('Blog','blog',$num($blog['published']).' pubblicati','Panoramica editoriale disponibile in sola lettura.',$extra,'','Blog');
        }
        else {
            $body.=$card('Blog','blog',$state($blog),'Catalogo editoriale non disponibile.','<div class="df-cockpit-note">Nessun dato reale visualizzato dal cockpit.</div>','','Blog');
        }

        $cfgExtra=$statBar('Autorizzazioni operative',$authorized,$readinessTotal,'positive',true).'<div class="df-cockpit-mini"><div><strong>'.($a['state']==='available'?$e($a['preflight']??'N/D'):'N/D').'</strong><span>Preflight Load Balancer</span></div></div><div class="df-cockpit-note">Load Balancer '.($a['state']==='available' ? ($a['balancer']?'ON':'OFF') : 'N/D').' · autorizzazioni della sessione, non esito servizi.</div>';
        $body.=$card('Configurazioni','settings',$authorized.' / '.$readinessTotal.' accessi','Autorizzazioni operative della sessione.',$cfgExtra,'','Config');

        $body.='<section class="card df-cockpit-card is-panel-wide"><div class="card-body"><div class="df-cockpit-head"><h2>Stato operativo e autorizzazioni</h2>'.$icon('dashboard').'</div><p class="df-cockpit-detail small">Autorizzazioni della sessione, non esito dei servizi.</p><div class="table-responsive"><table class="table table-sm table-vcenter mb-0 df-cockpit-table"><thead><tr><th>Funzione</th><th>Stato</th></tr></thead><tbody>';
        foreach($readiness as $row) {
            $body.='<tr><th scope="row">'.$e($row['label']).'</th><td>'.$e($row['state']).'<div class="small text-secondary">'.$e($row['detail']).'</div></td></tr>';
        }
        $body.='</tbody></table></div></div></section>';

        $body.='<section class="card df-cockpit-card is-panel"><div class="card-body"><div class="df-cockpit-head"><h2>Versioni applicazioni</h2>'.$icon('history').'</div><p class="df-cockpit-detail small">Versioni locali dei componenti.</p><div class="table-responsive"><table class="table table-sm mb-0 df-cockpit-table"><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>$row) {
            $detail='FE '.$row['frontend_release'].' · BE '.$row['backend_release'].' · App '.$row['application_version'].' · '.$row['application_relation'];
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($detail).'</td></tr>';
        }
        $body.='</tbody></table></div><div class="df-cockpit-note mt-2 mb-0">Account: '.$e($m['email']).' · ruolo '.$e($m['role']).'.</div></div></section>';

        $body.='</div></div>';
        return $body;
    }
}
