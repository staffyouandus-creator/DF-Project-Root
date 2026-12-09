"""Development only. Apply exact R8 Admin delta to an offline verified R7 copy."""
import base64, hashlib, json, lzma, pathlib, sys
root=pathlib.Path(sys.argv[1]).resolve()
raw=lzma.decompress(base64.b64decode(pathlib.Path(__file__).with_name("r8-admin-delta.json.xz.b64").read_text().strip(),validate=True))
def digest(b):return hashlib.sha256(b).hexdigest()
if digest(raw)!="4e1dfc16032c6f5878f7d27be3055770c38841bd2976b2b741a4100fd379d559":raise ValueError("Invalid delta")
outputs=[]
for row in json.loads(raw):
    p=(root/row["path"]).resolve()
    if not p.is_relative_to(root/"app/modules/admin"):raise ValueError("Invalid path")
    data=p.read_bytes()
    if digest(data)!=row["before_sha256"]:raise ValueError("Wrong baseline "+str(p))
    for pos,n,v in reversed(row["ops"]):
        data=data[:pos]+base64.b64decode(v,validate=True)+data[pos+n:]
    if digest(data)!=row["after_sha256"]:raise ValueError("Wrong output "+str(p))
    outputs.append((p,data))
for p,data in outputs:p.write_bytes(data)
print("PASS",len(outputs),"exact Admin files; offline development only")
