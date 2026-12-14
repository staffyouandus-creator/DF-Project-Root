#!/usr/bin/env python3
"""Exact-source v3.7.18 Admin layout overlay; candidate only, no deployment."""
import hashlib, os, pathlib, subprocess, sys

if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3718_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Explicit disposable candidate ROOT required')

EXPECTED={
    'app/modules/admin/AdminController.php':'ba94de153793dfbf73f87be272147351970999c276b373aa37892ef2787af3d6',
    'app/modules/admin/AdminScreen.php':'60175a8719c49d431fde79fa0f6e844a2194204d0a92986dc241895181eb5209',
    'admin/assets/ui/admin-compact-v37080.js':'c4af2ef21c8d4cae81b8ffbdb2c5507b49dc6d78042c0b15574af6e59e4c3e15',
    'app/config/release-manifest.php':'e8629402805e3b81c8d8901b9e7450a471f5b8077a8ce46fd176e0f0fbe6fa12',
}
OUTPUT={
    'app/modules/admin/AdminController.php':'ec4aa599da28981fd8f55a2b84c8d7df7d1f17456df41d758b7796ed8a018709',
    'app/modules/admin/AdminScreen.php':'dfeaa056ee9b8929b4c24dadb61b1f7403844c8cb7be1123615c1aa1c3c3d231',
    'admin/assets/ui/admin-compact-v37080.js':'25854129bb89aeaf5479d449defa86fadb78d47c07624833c0477006a0e043fc',
    'app/config/release-manifest.php':'1097219a13a3b2f23fe2d1001216b57e7f921c02de9e642b0e9a9edad844a05f',
    'admin/assets/ui/admin-standardization-v3718.css':'f2989748d117387447f45b60c7fd2847e564130f5f4543f2bb0071d8d294b133',
}
sha=lambda b:hashlib.sha256(b).hexdigest()
def read(rel):
    p=root/rel
    if not p.is_file() or p.is_symlink() or p.resolve()!=p:
        raise RuntimeError('Missing or unsafe source: '+rel)
    raw=p.read_bytes()
    if sha(raw)!=EXPECTED[rel]:
        raise RuntimeError('Exact v3.7.17 source mismatch: '+rel)
    return raw.decode('utf-8')
def replace_once(source,old,new,label):
    if source.count(old)!=1:
        raise RuntimeError('Unexpected exact-source anchor: '+label)
    return source.replace(old,new,1)
def write(rel,source):
    p=root/rel
    if p.exists() or p.is_symlink():
        raise RuntimeError('New Admin stylesheet path already exists')
    p.parent.mkdir(parents=True,exist_ok=True)
    p.write_text(source,encoding='utf-8',newline='\n')
    if sha(p.read_bytes())!=OUTPUT[rel]:
        raise RuntimeError('Admin output digest mismatch: '+rel)

controller=read('app/modules/admin/AdminController.php')
controller=replace_once(
    controller,
    "return $m['version']==='3.7.17'&&$m['channel']==='stable';",
    "return $m['version']==='3.7.18'&&$m['channel']==='stable';",
    'runtime maintenance stable release gate'
)
(root/'app/modules/admin/AdminController.php').write_text(controller,encoding='utf-8',newline='\n')

screen=read('app/modules/admin/AdminScreen.php')
screen=replace_once(
    screen,
    '<link rel="stylesheet" href="/admin/assets/ui/admin-compact-v37080.css?v=r17r2"><script src="/admin/assets/ui/admin-compact-v37080.js?v=3712" defer></script>',
    '<link rel="stylesheet" href="/admin/assets/ui/admin-compact-v37080.css?v=r17r2"><link rel="stylesheet" href="/admin/assets/ui/admin-standardization-v3718.css?v=3718"><script src="/admin/assets/ui/admin-compact-v37080.js?v=3718" defer></script>',
    'authenticated Admin stylesheet and script versions'
)
screen=replace_once(
    screen,
    """if(($r['runtime_maintenance_allowed']??false)===true)$body.='<div class="card mb-3"><div class="card-body"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a> <a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div></div>';""",
    """if(($r['runtime_maintenance_allowed']??false)===true)$body.='<div class="df81-nav-actions" data-df81-nav-actions role="group" aria-label="Strumenti operativi"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div>';""",
    'API & Cache navigation action group'
)
(root/'app/modules/admin/AdminScreen.php').write_text(screen,encoding='utf-8',newline='\n')

js=read('admin/assets/ui/admin-compact-v37080.js')
js=replace_once(
    js,
    "  if(old){old.replaceWith(nav);}else title.after(nav);\n  if(pendingMfa&&tabs.has('mfa'))",
    "  if(old){old.replaceWith(nav);}else title.after(nav);\n  if(section==='api-cache'){\n    const actions=main.querySelector('[data-df81-nav-actions]');\n    if(actions)nav.append(actions);\n  }\n  if(pendingMfa&&tabs.has('mfa'))",
    'move original API & Cache actions into the shared navigation'
)
(root/'admin/assets/ui/admin-compact-v37080.js').write_text(js,encoding='utf-8',newline='\n')

manifest=read('app/config/release-manifest.php')
manifest=replace_once(manifest,"'version'=>'3.7.17'","'version'=>'3.7.18'",'stable release manifest version')
(root/'app/config/release-manifest.php').write_text(manifest,encoding='utf-8',newline='\n')

css="""/* DealFinder v3.7.18 — shared Admin layout refinements. No public frontend selectors. */

/* Dashboard: keep the two operational summary panels side by side on wide screens. */
@media (min-width: 1200px) {
  .df81-workspace.df-section-dashboard .df-cockpit-card.is-panel-wide,
  .df81-workspace.df-section-dashboard .df-cockpit-card.is-panel {
    grid-column: span 2;
  }
}

/* API & Cache: move the two maintenance destinations into the shared sticky tab bar. */
.df81-workspace.df-section-api-cache .df81-nav-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex: 0 1 auto;
  flex-wrap: wrap;
  gap: .35rem;
  margin-left: auto;
  min-width: 0;
}
.df81-workspace.df-section-api-cache .df81-nav-actions .btn {
  min-height: 34px;
  white-space: nowrap;
}

/* Keep report and maintenance actions in a consistent, right-aligned column. */
.df-admin-layout :is(.df-report-action-side, .df-cache-operation-actions) {
  min-width: 0;
  align-self: start;
  justify-self: stretch;
}
.df-admin-layout .df-cache-operation-actions:not(:empty) {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: .65rem;
}
.df-admin-layout :is(.df-report-action-side, .df-cache-operation-actions) > .df-admin-form {
  width: 100%;
  max-width: none;
  min-width: 0;
  margin: 0 !important;
}
.df-admin-layout :is(.df-report-action-side, .df-cache-operation-actions) > .df-admin-form button {
  width: 100%;
  white-space: normal;
}

/* Configurations: the df75 toolbar follows the same floating navigation behavior
   as the other Admin workspaces, below the persistent Admin top bar. */
.df-section-settings .df75-config .df75-toolbar {
  position: sticky;
  top: var(--df65-top, var(--df80-top, 64px));
  z-index: 30;
  margin: .4rem 0 .65rem;
  padding: .55rem .7rem;
  border: 1px solid var(--df-admin-border);
  border-radius: 12px;
  background: var(--df-admin-surface);
  box-shadow: 0 2px 10px rgb(15 23 42 / 9%);
  backdrop-filter: blur(8px);
}
.df-section-settings .df75-config .df75-toolbar .df-studio-nav {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: .35rem;
}

@media (max-width: 850px) {
  .df81-workspace.df-section-api-cache .df81-nav-actions {
    flex: 1 1 100%;
    justify-content: flex-start;
    margin-left: 0;
  }
  .df-section-settings .df75-config .df75-toolbar {
    position: relative;
    top: auto;
  }
}

@media (max-width: 575px) {
  .df81-workspace.df-section-api-cache .df81-nav-actions .btn {
    flex: 1 1 auto;
    white-space: normal;
  }
}

@media print {
  .df-section-settings .df75-config .df75-toolbar {
    position: static;
    box-shadow: none;
    backdrop-filter: none;
  }
}
"""
write('admin/assets/ui/admin-standardization-v3718.css',css)

for rel,expected in OUTPUT.items():
    p=root/rel
    if not p.is_file() or sha(p.read_bytes())!=expected:
        raise RuntimeError('Cumulative output digest mismatch: '+rel)
for rel in ('app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/config/release-manifest.php'):
    subprocess.run(['php','-l',str(root/rel)],check=True)
subprocess.run(['node','--check',str(root/'admin/assets/ui/admin-compact-v37080.js')],check=True)
print('PASS exact v3.7.17 Admin source overlay; 4 replacements + 1 new Admin stylesheet; no DDL or public frontend changes')
