#!/usr/bin/env python3
"""Test that Gitleaks findings are reduced without copying secret values."""
import json
from summarize_secret_history import summarize

SECRET_SENTINEL = "SYNTHETIC_SECRET_SENTINEL_MUST_NOT_ESCAPE"

def main():
    report = [{
        "RuleID": "generic-api-key",
        "File": "engine/example.php",
        "Commit": "a" * 40,
        "StartLine": 12,
        "EndLine": 12,
        "Secret": SECRET_SENTINEL,
        "Match": "api_key = " + SECRET_SENTINEL,
        "Line": "api_key = " + SECRET_SENTINEL,
        "Message": "synthetic fixture",
        "Fingerprint": "engine/example.php:generic-api-key:aaaaaaaa",
    }]
    result = summarize(report)
    encoded = json.dumps(result)
    assert SECRET_SENTINEL not in encoded
    assert "Match" not in encoded and "Secret" not in encoded and "Line" not in encoded
    assert result["findings_count"] == 1
    assert result["findings"][0]["file"] == "engine/example.php"
    assert result["findings"][0]["start_line"] == 12
    empty = summarize([])
    assert empty["findings_count"] == 0 and empty["findings"] == []
    print("PASS metadata-only summary, secret redaction and empty report")

if __name__ == "__main__":
    main()
