#!/usr/bin/env python3
"""Public documentation/inventory gate; never contacts hosting or data providers."""
import hashlib
import json
import re
from collections import defaultdict
from fractions import Fraction
from pathlib import Path, PurePosixPath
from urllib.parse import unquote

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
PROJECT = DOCS / "project"
ID_PATTERN = re.compile(r"(?:5\.[1-5]\.\d+|6\.\d+)")
STATUSES = {"C","C/R","C/P","P","R","A","E"}

def rows(path):
    result = []
    for line in path.read_text(encoding="utf-8").splitlines():
        if line.startswith("| "):
            parts = [part.strip() for part in line.split("|")[1:-1]]
            if parts and ID_PATTERN.fullmatch(parts[0]):
                result.append(parts)
    return result

frozen = rows(DOCS/"ROADMAP-APPROVATA-2026-12-16.md")
current = rows(PROJECT/"ROADMAP.md")
snapshot = rows(DOCS/"ROADMAP-STATO-2026-12-22.md")
expected = [r[0] for r in frozen]
assert len(expected) == 34 and len(set(expected)) == 34, "frozen 34-ID matrix"
for matrix in (current, snapshot):
    assert [r[0] for r in matrix] == expected, "34 requirement IDs/order"
for matrix, historical in ((current,False),(snapshot,True)):
    for row in matrix:
        ident, title = row[:2]
        status_cell = row[2] if historical else row[3]
        status = status_cell.split(" — ",1)[0]
        assert status in STATUSES, (ident,status)
        done = status in {"C","C/R"}
        assert title.startswith("✅ **") == done, (ident,"checkmark/weight")
        assert title.endswith("**") == done, (ident,"bold")
        if status=="E": assert title.startswith("❌ *") and title.endswith("*"), ident
        if status=="A": assert title.startswith("○ *") and title.endswith("*"), ident
        if status=="R": assert title.startswith("↪ "), ident
        if status in {"P","C/P"}:
            suspended=" — Sospeso" in status_cell
            if suspended: assert title.startswith("⏸️ *") and title.endswith("*") and "Work in progress..." not in status_cell, ident
            else: assert title.startswith("🚧 ") and " — Work in progress..." in status_cell, ident
        if not historical:
            release = row[2]
            if done: assert release, (ident,"implemented requirement needs evidence")
            if status in {"R","A","E"}: assert not release, (ident,"unimplemented/reduced/withdrawn must not have release")
print("PASS 34 IDs frozen/current/snapshot; visual symbols, work-in-progress labels and checkmarks match statuses; no speculative release associations")

# The WIP percentages are calculated from documented, equally weighted gates, not estimated hours.
gate_rows = rows(PROJECT/"AVANZAMENTO-GATE.md")
gates = defaultdict(dict)
for gate in gate_rows:
    ident, number, result, evidence, practical, criterion = gate
    assert ident in expected and number.isdigit() and int(number)>0 and result in {"✅","○"} and evidence and practical and criterion, (ident,number)
    assert int(number) not in gates[ident], (ident,number,"duplicate gate")
    gates[ident][int(number)] = result
for ident, entries in gates.items():
    assert sorted(entries)==list(range(1,len(entries)+1)), (ident,"gate numbers")

def rounded(value):
    return int(value+Fraction(1,2))
active_by_phase=defaultdict(list)
wip_count=0
for row in current:
    ident,title,release,status_cell,detail = row
    status=status_cell.split(" — ",1)[0]
    assert all(label in detail for label in ("**Scopo originario:**","**Valore aggiunto:**","**Azione / gate:**")), (ident,"missing detail")
    phase=ident.rsplit(".",1)[0] if ident.startswith("5.") else "6"
    has_wip="Work in progress..." in status_cell
    if has_wip:
        values=list(gates[ident].values())
        assert values, (ident,"missing gate evidence")
        percent=Fraction(values.count("✅")*100,len(values))
        assert percent<100, (ident,"all gates completed: reconcile scope/state")
        assert f"Work in progress... — {rounded(percent)}%" in status_cell,(ident,"incorrect gate percentage")
        active_by_phase[phase].append(percent)
        wip_count+=1
    elif status in {"C","C/R"}:
        active_by_phase[phase].append(Fraction(100))
    elif status=="A":
        active_by_phase[phase].append(Fraction(0))
    else:
        assert not re.search(r"\d+%",status_cell), (ident,"do not assign progress to excluded/suspended/reduced requirement")
macro = {phase:rounded(sum(values)/len(values)) for phase,values in active_by_phase.items() if values}
for line in (PROJECT/"ROADMAP.md").read_text(encoding="utf-8").splitlines():
    match=re.match(r"^\| 🚧 (\d(?:\.\d)?) — ",line)
    if match:
        phase=match.group(1)
        assert f"Work in progress... — {macro[phase]}%" in line,(phase,"incorrect active-requirement mean")
for line in (PROJECT/"QUADRO-AVANZAMENTO.md").read_text(encoding="utf-8").splitlines():
    match=re.match(r"^\| 🚧 [^|]+\((\d(?:\.\d)?)\) \|",line)
    if match:
        phase=match.group(1)
        assert f"Work in progress... — {macro[phase]}%" in line,(phase,"incorrect overview mean")
print(f"PASS 34 detailed requirement descriptions; {wip_count} WIP values calculated from {len(gate_rows)} documented gates; active macro averages consistent")


# Dashboard is a derived view of the current roadmap and the gate ledger; it is not a second source of truth.
from collections import Counter
import sys

def dashboard_group(row):
    status = row[3].split(" — ", 1)[0]
    if status in {"C", "C/R"}:
        return "done"
    if "Work in progress..." in row[3]:
        return "wip"
    if status == "A":
        return "open"
    return "out"

def progress_bar(percent):
    filled = rounded(Fraction(percent, 10))
    return "🟩" * filled + "⬜" * (10 - filled) + f" **{percent}%** · residuo {100-percent}%"

def phase_checkbox_svg(kind, percent):
    """Static, self-contained checkbox graphic: no script, external fonts or network dependencies."""
    if kind == "done":
        fill = stroke = "#1a7f37"
        check = "#ffffff"
    elif kind == "open":
        fill, stroke, check = "none", "#8c959f", None
    else:
        light, dark = (229,231,235), (55,65,81)
        fill = "#" + "".join(f"{rounded(Fraction(a*(100-percent)+b*percent,100)):02x}" for a,b in zip(light,dark))
        stroke = fill
        check = "#ffffff" if percent >= 65 else "#111827"
    lines = [
        '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 20 20">',
        f'  <rect x="1.5" y="1.5" width="17" height="17" rx="3" fill="{fill}" stroke="{stroke}" stroke-width="1.5"/>',
    ]
    if check:
        lines.append(f'  <path d="M5.5 10.1 8.5 13.1 14.5 7.1" fill="none" stroke="{check}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>')
    lines.append("</svg>")
    return "\n".join(lines) + "\n"

def build_dashboard():
    icons = {}
    phases = [
        ("5.1", "Interoperabilità"), ("5.2", "AI-Native"),
        ("5.3", "Evoluzione commerciale"), ("5.4", "PWA e fidelizzazione"),
        ("5.5", "Performance e qualità"), ("6", "Frontend definitivo")
    ]
    group_counts = Counter(dashboard_group(row) for row in current)
    status_counts = Counter(row[3].split(" — ",1)[0] for row in current)
    suspended = sum(" — Sospeso" in row[3] for row in current)
    phase_rows = {phase:[row for row in current if row[0].rsplit(".",1)[0] == phase] for phase,_ in phases}
    counts = {phase:Counter(dashboard_group(row) for row in values) for phase,values in phase_rows.items()}
    macro_lines = {}
    for line in (PROJECT/"ROADMAP.md").read_text(encoding="utf-8").splitlines():
        match = re.match(r"^\| (?:✅ \*\*|🚧 |○ \*)([0-9]+(?:\.[0-9]+)?) — ", line)
        if match:
            macro_lines[match.group(1)] = line
    lines = [
        "<!-- dashboard:begin -->",
        "## Cruscotto di avanzamento", "",
        f"> **{len(current)} requisiti originari** · ✅ **{group_counts['done']} conclusi** ({status_counts['C']} integrali + {status_counts['C/R']} in perimetro ridotto) · 🚧 {group_counts['wip']} parziali · ○ {group_counts['open']} da avviare · ⏸️ {suspended} sospeso · ↪ {status_counts['R']} ridimensionati · ❌ {status_counts['E']} esclusi.", "",
        "La tabella sintetizza i requisiti della matrice per fase. Le barre (10 segmenti indicativi) riportano il valore esatto arrotondato e il residuo al 100%; non sono una stima delle ore. Un requisito parziale contribuisce alla percentuale anche se non ha ancora una spunta di chiusura. Il dettaglio espandibile separa le evidenze acquisite dal lavoro residuo. Un gate verificato sul codice o in laboratorio non equivale a una funzionalità collaudata in produzione. Per la fase 6 il restyling globale non è ancora avviato: le percentuali dei singoli interventi non costituiscono un avanzamento globale." if macro_lines["6"].startswith("| ○ ") else "La tabella sintetizza i requisiti della matrice per fase. Le barre (10 segmenti indicativi) riportano il valore esatto arrotondato e il residuo al 100%; non sono una stima delle ore. Un requisito parziale contribuisce alla percentuale anche se non ha ancora una spunta di chiusura. Il dettaglio espandibile separa le evidenze acquisite dal lavoro residuo. Un gate verificato sul codice o in laboratorio non equivale a una funzionalità collaudata in produzione.", "",
        "| Fase | Avanzamento nel perimetro attivo | ✅ Conclusi | 🚧 Parziali | ○ Da avviare | Fuori dal calcolo |",
        "|---|---|---:|---:|---:|---:|",
    ]
    for phase, name in phases:
        line = macro_lines[phase]
        if line.startswith("| 🚧 "):
            label = progress_bar(macro[phase])
        elif line.startswith("| ✅ "):
            label = "✅ Chiusa ridotta" if "Chiusa ridotta" in line else "✅ Conclusa"
        else:
            label = "○ Restyling da avviare" if phase == "6" else "○ Da avviare"
        c = counts[phase]
        lines.append(f"| {phase} — {name} | {label} | {c['done']} | {c['wip']} | {c['open']} | {c['out']} |")
    lines += ["", "### Checklist per fase", "",
        "Apri una fase per leggere i requisiti conclusi, le checklist dei punti parziali, le attività ancora da avviare e le decisioni fuori perimetro. Nei titoli: ✅ **conclusa** (anche in perimetro ridotto), ☑︎ casella con spunta neutra per fase parzialmente completata (sfondo grigio da chiaro a più scuro con l’aumentare della percentuale 🚧, non chiusa), ☐ casella vuota per fase da avviare. Lo stato della fase è distinto da quello dei singoli requisiti. Ogni gate ha due sottopunti esplicativi: cosa significa in pratica e quale prova o risultato è acquisito (con relativo limite) oppure richiesto per chiuderlo. I sottopunti non cambiano la ponderazione del gate. I numeri dei gate rimandano alla [base di calcolo e alle evidenze](AVANZAMENTO-GATE.md).", ""]
    for phase, name in phases:
        c = counts[phase]
        line = macro_lines[phase]
        title = f"{phase} — {name}"
        if line.startswith("| ✅ "):
            closure = "Chiusa ridotta" if "Chiusa ridotta" in line else "Conclusa"
            kind, percent, fallback = "done", 100, "✅"
            display_title = f"<strong>{title}</strong> · {closure}"
        elif line.startswith("| 🚧 "):
            kind, percent, fallback = "wip", macro[phase], "☑︎"
            display_title = f"{title} · 🚧 <strong>{percent}%</strong> completato"
        else:
            kind, percent, fallback = "open", 0, "☐"
            display_title = f"{title} · Da avviare"
        icon_path = f"assets/roadmap-status/phase-{phase.replace('.', '-')}.svg"
        icons[icon_path] = phase_checkbox_svg(kind, percent)
        icon = f'<img src="{icon_path}" width="18" height="18" alt="{fallback}">'
        lines += ["<details>", f"<summary>{icon} {display_title} · conclusi: {c['done']} · parziali: {c['wip']} · da avviare: {c['open']} · fuori perimetro: {c['out']}</summary>", ""]
        for group, heading in [
            ("done","Conclusi nel perimetro accettato"),
            ("wip","Work in progress... — evidenze e residuo"),
            ("open","Da avviare"),
            ("out","Sospesi, ridimensionati o esclusi"),
        ]:
            entries = [row for row in phase_rows[phase] if dashboard_group(row)==group]
            if not entries:
                continue
            lines += [f"#### {heading}", ""]
            for ident,title,release,status,detail in entries:
                if group == "wip":
                    records = sorted((row for row in gate_rows if row[0]==ident), key=lambda row:int(row[1]))
                    ok = [row for row in records if row[2]=="✅"]
                    rest = [row for row in records if row[2]=="○"]
                    percent = rounded(Fraction(100*len(ok),len(records)))
                    lines += [f"{ident} — {title} · {progress_bar(percent)} · {len(ok)}/{len(records)} gate", "", "**Acquisito / verificato**", ""]
                    for row in ok:
                        lines += [f"- [x] Gate {row[1]} — {row[3]}", f"  - **In pratica:** {row[4]}", f"  - **Prova / limite:** {row[5]}"]
                    lines += ["", "**Residuo da completare / verificare**", ""]
                    for row in rest:
                        lines += [f"- [ ] Gate {row[1]} — {row[3]}", f"  - **In pratica:** {row[4]}", f"  - **Criterio di chiusura:** {row[5]}"]
                    lines.append("")
                elif group == "done":
                    lines.append(f"- {ident} — {title} · {release} ({status})")
                else:
                    checkbox = "- [ ]" if group=="open" else "-"
                    action = detail.split("**Azione / gate:** ",1)[1]
                    lines.append(f"{checkbox} {ident} — {title}: {action}")
            lines.append("")
        lines += ["</details>", ""]
    lines.append("<!-- dashboard:end -->")
    return "\n".join(lines), icons

roadmap_path = PROJECT/"ROADMAP.md"
roadmap_text = roadmap_path.read_text(encoding="utf-8")
assert roadmap_text.count("<!-- dashboard:begin -->")==roadmap_text.count("<!-- dashboard:end -->")==1, "dashboard markers"
pattern = re.compile(r"<!-- dashboard:begin -->.*?<!-- dashboard:end -->", re.S)
expected_dashboard, expected_icons = build_dashboard()
if "--write-dashboard" in sys.argv:
    roadmap_text = pattern.sub(lambda _:expected_dashboard,roadmap_text)
    roadmap_path.write_text(roadmap_text,encoding="utf-8")
    for rel, content in expected_icons.items():
        path = PROJECT/rel
        path.parent.mkdir(parents=True,exist_ok=True)
        path.write_text(content,encoding="utf-8")
for rel, content in expected_icons.items():
    path = PROJECT/rel
    assert path.is_file() and not path.is_symlink() and path.read_text(encoding="utf-8")==content, (rel,"checkbox graphic out of sync")
assert {str(path.relative_to(PROJECT)) for path in (PROJECT/"assets"/"roadmap-status").glob("phase-*.svg")} == set(expected_icons), "unexpected roadmap checkbox asset"
def nonblank(text):
    return [line.rstrip() for line in text.splitlines() if line.strip()]
assert nonblank(pattern.search(roadmap_text).group(0)) == nonblank(expected_dashboard), "dashboard out of sync: python3 ci/verify-project-governance.py --write-dashboard"
assert not any(line.startswith("| ✅ **") for line in roadmap_text.split("## Sequenza consigliata:",1)[1].splitlines() if re.match(r"^\| ✅ \*\*[1-4] — ",line)), "proposed work must not be marked completed"
print(f"PASS dashboard: {len(current)} requirements, {len(gate_rows)} evidence/remaining checklist gates, active phase totals synchronized")


required = ["RIPARTENZA-SENZA-CHAT.md","ROADMAP.md","AVANZAMENTO-GATE.md","QUADRO-AVANZAMENTO.md","REGISTRO-FUNZIONALITA.md","AUDIT-COMPLETEZZA-2026-12-23.md","QA-EVIDENZE.md","ARCHITETTURA.md","DECISIONI.md","VISIONE-E-REQUISITI.md","UI-UX.md","OPERATIVITA.md","PROTOCOLLO-AGGIORNAMENTI.md"]
for name in required: assert (PROJECT/name).is_file(), name
assert (ROOT/"AGENTS.md").is_file() and (ROOT/"CHANGELOG.md").is_file()
m = re.search(r"Rilascio stabile di riferimento:\s*v(\d+\.\d+\.\d+(?:\.\d+)?)", (ROOT/"README.md").read_text(encoding="utf-8"))
assert m and (ROOT/"checkpoints"/("v"+m.group(1))/"README.md").is_file(), "stable checkpoint reference"
checked=0
for path in [ROOT/"README.md",ROOT/"AGENTS.md",ROOT/"CHANGELOG.md",DOCS/"ROADMAP-STATO-2026-12-22.md",*sorted(PROJECT.rglob("*.md"))]:
    s=path.read_text(encoding="utf-8")
    # Resolve relative repo links only. External/historical artifacts are not proof of network availability.
    for target in re.findall(r"\]\(([^ )]+)\)", s):
        if "://" in target or target.startswith("#"): continue
        rel=unquote(target.split("#",1)[0])
        if not rel: continue
        dest=(path.parent/rel).resolve()
        assert dest.is_relative_to(ROOT) and dest.exists(), (str(path.relative_to(ROOT)),rel)
        checked+=1
    assert not re.search(r"chatgpt\.com/(?:c/|share/|api/library/)|sandbox:/|libfile_[0-9a-f]{12,}|/workspace/|-----BEGIN .*PRIVATE KEY-----|\b(?:AKIA|ASIA)[A-Z0-9]{16}\b|\bgithub_pat_[A-Za-z0-9_]{20,}|\bgh[pousr]_[A-Za-z0-9]{20,}",s), f"recognized private marker in {path.relative_to(ROOT)}"
print(f"PASS dossier required documents, stable checkpoint and {checked} internal link occurrences; known private-marker checks")

for category, filename, count in (("public-source","MANIFEST-PUBLIC-SOURCE.json",128),("public-adapted","MANIFEST-PUBLIC-ADAPTED.json",80)):
    base=ROOT/category/"v3.7.46"
    manifest=json.loads((base/filename).read_text(encoding="utf-8"))
    assert len(manifest["files"])==count, filename
    entries=manifest["files"]+manifest.get("required_license_notices",[])
    names=[entry["path"] for entry in entries]
    assert len(set(names))==len(names) and len({n.casefold() for n in names})==len(names), filename
    for entry in entries:
        rel=PurePosixPath(entry["path"])
        assert not rel.is_absolute() and ".." not in rel.parts, rel
        f=base/rel
        assert f.is_file() and not f.is_symlink() and f.resolve().is_relative_to(base.resolve()),rel
        data=f.read_bytes()
        assert len(data)==entry["bytes"] and hashlib.sha256(data).hexdigest()==entry["sha256"],rel
    found={str(p.relative_to(base)) for p in base.rglob("*") if p.is_file() or p.is_symlink()}
    assert found==set(names)|{"README.md",filename}, filename
    print(f"PASS {category}: {count} inventory entries, exact paths, bytes, SHA-256")
print("Documentary integrity only; no live application or comprehensive secret/license audit.")
