#!/usr/bin/env python3
"""Create cumulative v3.7.36 PATCH-ROOT, exact rollback and release kit."""
from pathlib import Path
import argparse,hashlib,json,shutil,zipfile
FILES=[
'app/config/css-assets.php','app/config/release-manifest.php',
'app/data/next-collection-details-v1.json','app/data/next-collection-details-v1.sha256',
'app/templates/portal-catalog.php','app/templates/portal-next-collection-detail.php',
'assets/css/portal-hero-compact.css'
]
OLD_FILES=['app/config/css-assets.php','app/config/release-manifest.php','app/templates/portal-catalog.php','assets/css/portal-hero-compact.css']
NEW_FILES=['app/data/next-collection-details-v1.json','app/data/next-collection-details-v1.sha256','app/templates/portal-next-collection-detail.php']
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
def zipdir(path,dest,rootname):
 with zipfile.ZipFile(dest,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
  for f in sorted(path.rglob('*')):
   if f.is_file():z.write(f,(Path(rootname)/f.relative_to(path)).as_posix())
 with zipfile.ZipFile(dest) as z:
  bad=z.testzip()
  if bad:raise SystemExit('ZIP CRC failure: '+bad)
def main():
 a=argparse.ArgumentParser();a.add_argument('--baseline',type=Path,required=True);a.add_argument('--root',type=Path,required=True);a.add_argument('--out',type=Path,required=True);x=a.parse_args()
 baseline=x.baseline.resolve();root=x.root.resolve();out=x.out.resolve()
 if not (baseline/'index.php').is_file() or not (root/'index.php').is_file():raise SystemExit('ROOT validation failed')
 patch=out/'PATCH-ROOT';rollback=out/'ROLLBACK-ROOT';shutil.rmtree(patch,ignore_errors=True);shutil.rmtree(rollback,ignore_errors=True)
 patch.mkdir(parents=True);rollback.mkdir(parents=True)
 manifest={'version':'3.7.36','baseline':'3.7.35','files':[],'rollback_delete':NEW_FILES}
 for rel in FILES:
  src=root/rel
  if not src.is_file():raise SystemExit('Missing patched file: '+rel)
  dst=patch/rel;dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(src,dst)
  old=baseline/rel
  old_hash=sha(old) if old.is_file() else None
  manifest['files'].append({'path':rel,'sha256':sha(src),'bytes':src.stat().st_size,'previous_sha256':old_hash,'operation':'replace' if old_hash else 'add'})
 for rel in OLD_FILES:
  src=baseline/rel;dst=rollback/rel
  if not src.is_file():raise SystemExit('Missing rollback source: '+rel)
  dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(src,dst)
 (rollback/'ROLLBACK-DELETE.txt').write_text('\n'.join(NEW_FILES)+'\n',encoding='utf-8')
 (patch/'MANIFEST-DELTA.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
 readme="""# DealFinder v3.7.36 — installazione e rollback

Baseline richiesta: v3.7.35 installata e confermata.
Questa patch è cumulativa e contiene solo i sette file elencati in MANIFEST-DELTA.json.

## Installazione
1. Effettuare backup completo del ROOT attuale e database secondo la procedura ordinaria.
2. Caricare il contenuto di PATCH-ROOT mantenendo esattamente i percorsi relativi.
3. Verificare che il footer mostri Portale v3.7.36.
4. Collaudare /collezioni/coupon/, /collezioni/offerte-lampo/, /collezioni/sotto-20/ e almeno una pagina per ciascun mercato.
5. Se il bundle manca o non supera i controlli SHA-256/source fingerprint, PHP usa il renderer precedente automaticamente.

## Rollback
1. Ripristinare i file contenuti in ROLLBACK-ROOT mantenendo i percorsi.
2. Eliminare i nuovi file elencati in ROLLBACK-ROOT/ROLLBACK-DELETE.txt.
3. Verificare footer v3.7.35 e le pagine collezioni.

Nessuna modifica SQL/DDL, database, cache, provider, credenziali o autorità. Non è previsto alcun deploy automatico.
"""
 (out/'README-INSTALLAZIONE.md').write_text(readme,encoding='utf-8')
 sums=[]
 for f in sorted(patch.rglob('*')):
  if f.is_file():sums.append(f'{sha(f)}  PATCH-ROOT/{f.relative_to(patch).as_posix()}')
 for f in sorted(rollback.rglob('*')):
  if f.is_file():sums.append(f'{sha(f)}  ROLLBACK-ROOT/{f.relative_to(rollback).as_posix()}')
 (out/'SHA256SUMS-CONTENTS.txt').write_text('\n'.join(sums)+'\n',encoding='ascii')
 patchzip=out/'DealFinder-v3.7.36-PATCH-ROOT.zip';rollbackzip=out/'DealFinder-v3.7.36-ROLLBACK-3.7.35.zip'
 zipdir(patch,patchzip,'PATCH-ROOT');zipdir(rollback,rollbackzip,'ROLLBACK-ROOT')
 kit=out/'DealFinder-v3.7.36-KIT-RILASCIO.zip'
 with zipfile.ZipFile(kit,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
  for f in [patchzip,rollbackzip,out/'README-INSTALLAZIONE.md',out/'SHA256SUMS-CONTENTS.txt']:
   z.write(f,f.name)
 with zipfile.ZipFile(kit) as z:
  if z.testzip():raise SystemExit('release kit ZIP CRC failure')
 print('PATCH_FILES='+str(len(FILES)))
 print('PATCH_SHA256='+sha(patchzip))
 print('ROLLBACK_SHA256='+sha(rollbackzip))
 print('KIT_SHA256='+sha(kit))
 print('KIT_BYTES='+str(kit.stat().st_size))
if __name__=='__main__':main()
