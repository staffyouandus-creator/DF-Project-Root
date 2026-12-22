"""Static-only validation for the neutral SVG demonstration assets."""
from collections import Counter
import hashlib
import json
from pathlib import Path
import re
from xml.etree import ElementTree as ET

ROOT = Path(__file__).resolve().parent
NS = "{http://www.w3.org/2000/svg}"
ALLOWED = {"svg", "title", "desc", "rect", "circle", "ellipse", "path", "g", "text"}
assets = sorted(ROOT.glob("*/*.svg"))
counts = Counter(p.parent.name for p in assets)
assert counts == {"market-badges": 23, "icons": 15, "illustrations": 2}
digests = set()
for p in assets:
    blob = p.read_bytes()
    digest = hashlib.sha256(blob).hexdigest()
    assert digest not in digests, p.name
    digests.add(digest)
    doc = ET.fromstring(blob)
    assert doc.tag == NS + "svg"
    assert doc.get("role") == "img"
    assert doc.get("aria-labelledby") == "visual-title visual-description"
    assert len(doc.get("viewBox", "").split()) == 4
    ids = {e.get("id") for e in doc.iter() if e.get("id")}
    assert {"visual-title", "visual-description"} <= ids
    assert doc.find(NS + "title").text
    assert doc.find(NS + "desc").text
    for node in doc.iter():
        assert node.tag.startswith(NS) and node.tag[len(NS):] in ALLOWED
        for key, value in node.attrib.items():
            assert not key.lower().startswith("on")
            assert "href" not in key.lower()
            assert not re.search(r"(?:url\(|https?://|data:|javascript:)", value, re.I)
    if p.parent.name == "market-badges":
        assert re.fullmatch(r"market-[a-z]{2}\.svg", p.name)
        assert [x.text for x in doc.iter(NS + "text")] == [p.stem[7:].upper()]
print(json.dumps({"svg": len(assets), "groups": dict(counts), "static_validation": "PASS"}, sort_keys=True))
