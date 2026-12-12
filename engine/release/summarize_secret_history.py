#!/usr/bin/env python3
"""Create a metadata-only, secret-free summary from a Gitleaks JSON report."""
import argparse
import json
import pathlib
import sys

SCANNER_VERSION = "8.30.1"

def safe_text(value, limit=512):
    if not isinstance(value, str):
        return None
    value = "".join(ch for ch in value if ch >= " " and ch != "\x7f")
    return value[:limit]

def summarize(report):
    if not isinstance(report, list):
        raise ValueError("Gitleaks report must be a JSON array")
    findings = []
    for row in report:
        if not isinstance(row, dict):
            raise ValueError("Invalid Gitleaks finding")
        start = row.get("StartLine")
        end = row.get("EndLine")
        findings.append({
            "rule_id": safe_text(row.get("RuleID"), 128) or "unknown",
            "file": safe_text(row.get("File"), 512) or "unknown",
            "commit": safe_text(row.get("Commit"), 64),
            "start_line": start if isinstance(start, int) and start >= 0 else None,
            "end_line": end if isinstance(end, int) and end >= 0 else None,
            "fingerprint": safe_text(row.get("Fingerprint"), 256),
        })
    findings.sort(key=lambda x: (x["file"], x["start_line"] or 0, x["rule_id"], x["commit"] or ""))
    return {
        "schema": 1,
        "scanner": "Gitleaks",
        "scanner_version": SCANNER_VERSION,
        "scan_scope": "Git history reachable from all refs fetched with checkout fetch-depth=0; git log --all --full-history",
        "redaction": "100%; report reduced to metadata-only fields",
        "raw_secret_values_in_summary": False,
        "findings_count": len(findings),
        "findings": findings,
    }

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("report", type=pathlib.Path)
    parser.add_argument("output", type=pathlib.Path)
    args = parser.parse_args()
    if not args.report.is_file():
        raise SystemExit("Gitleaks report missing; scan cannot be considered complete")
    try:
        report = json.loads(args.report.read_text(encoding="utf-8"))
        result = summarize(report)
    except (OSError, UnicodeError, json.JSONDecodeError, ValueError) as exc:
        raise SystemExit("Gitleaks report invalid; scan cannot be considered complete") from exc
    args.output.write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"Git history secret scan: {result['findings_count']} potential finding(s); values suppressed.")
    for finding in result["findings"]:
        line = finding["start_line"] if finding["start_line"] is not None else "?"
        commit = (finding["commit"] or "unknown")[:12]
        print(f"- {finding['rule_id']} {finding['file']}:{line} commit {commit}")
    return 1 if result["findings_count"] else 0

if __name__ == "__main__":
    sys.exit(main())
