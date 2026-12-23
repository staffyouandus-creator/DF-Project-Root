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
    ident, number, result, evidence = gate
    assert ident in expected and number.isdigit() and int(number)>0 and result in {"✅","○"} and evidence, (ident,number)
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
