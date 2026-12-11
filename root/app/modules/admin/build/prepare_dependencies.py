#!/usr/bin/env python3
"""Prepara un archivio di revisione OFFLINE, non distribuibile sul server.
Richiede Python 3.9+, Composer 2, npm, PHP con estensioni e rete. Nessun segreto.
"""
import argparse, hashlib, json, pathlib, shutil, subprocess, tempfile, zipfile

def run(args, cwd):
    subprocess.run(args, cwd=cwd, check=True, timeout=900)

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('output', type=pathlib.Path)
    a=parser.parse_args(); out=a.output.resolve()
    if out.suffix.lower() != '.zip' or out.exists(): parser.error('Indicare un nuovo archivio .zip')
    if not out.parent.is_dir(): parser.error('Directory di destinazione inesistente')
    here=pathlib.Path(__file__).resolve().parent
    composer=shutil.which('composer'); npm=shutil.which('npm'); php=shutil.which('php')
    if not all((composer,npm,php)): parser.error('Composer, npm e PHP devono essere disponibili nel PATH')
    with tempfile.TemporaryDirectory(prefix='df-admin-build-') as tmp:
        work=pathlib.Path(tmp)
        for name in ('composer.json','package.json','composer.lock','package-lock.json'):
            if (here/name).is_file(): shutil.copy2(here/name,work/name)
        cmd='install' if (work/'composer.lock').exists() else 'update'
        run([composer,cmd,'--no-dev','--prefer-dist','--no-interaction','--no-plugins','--no-scripts'],work)
        run([composer,'audit','--locked','--no-dev','--no-plugins','--no-scripts'],work)
        run([composer,'check-platform-reqs','--no-dev','--no-plugins','--no-scripts'],work)
        run([npm,'ci' if (work/'package-lock.json').exists() else 'install','--ignore-scripts','--no-audit'],work)
        run([npm,'audit','--omit=dev'],work)
        tabler=work/'node_modules/@tabler/core'
        metadata=json.loads((tabler/'package.json').read_text())
        if metadata.get('version') != '1.7.5': raise RuntimeError('Versione Tabler inattesa')
        lock=json.loads((work/'composer.lock').read_text())
        if not any(p['name']=='delight-im/auth' and p['version'].lstrip('v')=='9.0.0' for p in lock['packages']): raise RuntimeError('Versione Auth inattesa')
        for rel in ('dist/css/tabler.min.css','dist/js/tabler.min.js'):
            if not (tabler/rel).is_file(): raise RuntimeError('Asset mancante: '+rel)
        sources=[(work/n,n) for n in ('composer.json','composer.lock','package.json','package-lock.json')]
        for folder,prefix in ((work/'vendor','vendor'),(tabler,'tabler')):
            for f in sorted(folder.rglob('*')):
                if f.is_symlink(): raise RuntimeError('Link simbolico: '+str(f))
                if f.is_file(): sources.append((f,prefix+'/'+f.relative_to(folder).as_posix()))
        manifest={name:hashlib.sha256(f.read_bytes()).hexdigest() for f,name in sources}
        with zipfile.ZipFile(out,'x',zipfile.ZIP_DEFLATED) as z:
            for f,name in sources: z.write(f,name)
            z.writestr('REVIEW-MANIFEST.json',json.dumps({'deployable':False,'php_target':'8.0.30','sha256':manifest},indent=2))
        with zipfile.ZipFile(out) as z:
            if z.testzip(): raise RuntimeError('Archivio non integro')
    print('Archivio di revisione creato, NON caricare sul sito:',out)

if __name__=='__main__': main()
