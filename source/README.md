# Runtime source snapshot

This directory stores the runtime subset of the R13/R12 source kit as eight Base64 segments. The GitHub Actions workflow reconstructs the original gzip archive, checks its SHA-256, and extracts it into the ignored `.ci/source/` directory.

Reconstruction:

```bash
cat source/r13-runtime.tar.gz.b64.* | base64 --decode > r13-runtime.tar.gz
sha256sum --check source/r13-runtime.tar.gz.sha256
tar -xzf r13-runtime.tar.gz
```

The segments are transport files only. The extracted project paths are `DEV-ONLY/NEXT-R13`, `DEV-ONLY/POC-CATALOG-R12` and the isolated legacy matcher under `ROOT/`. The complete original kit remains the source of provenance and contains additional QA/docs not needed by this runtime snapshot.
