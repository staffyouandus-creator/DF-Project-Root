#!/usr/bin/env python3
"""Patch the actual Admin front controller's exact authority-action admission list."""
import hashlib,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name!='df-runtime-wiring-candidate' or not root.is_dir():raise SystemExit('Explicit disposable ROOT required')
p=root/'admin/index.php';sha=lambda b:hashlib.sha256(b).hexdigest()
if p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!='9113992abb3c719a4100f2db83c3b972530aaf2b94a5b8a5a9b91fac059b6ed2':raise ValueError('Admin entry source mismatch')
raw=p.read_bytes()
a=b"""// The single authenticated transition action must not acquire a shared
// writer lease: the controller validates the actor before obtaining EX.
if (($_SERVER['REQUEST_METHOD']??'') === 'POST' && ($_POST['action']??null)!=='authority_transition') {"""
b=b"""// Only the two authenticated authority transition actions bypass the shared
// writer lease: their controllers validate actor, MFA, CSRF and password
// before obtaining EX. All other POST actions retain normal admission.
if (($_SERVER['REQUEST_METHOD']??'') === 'POST' && !in_array($_POST['action']??null,['authority_transition','runtime_authority_transition'],true)) {"""
if raw.count(a)!=1:raise ValueError('Admin entry anchor mismatch')
out=raw.replace(a,b)
if sha(out)!='5aa62c2428166f23c98d08e5319812a5aafeebec7206c3ec8c0df8af1db531db':raise ValueError('Admin entry output mismatch')
p.write_bytes(out);subprocess.run(['php','-l',str(p)],check=True)
