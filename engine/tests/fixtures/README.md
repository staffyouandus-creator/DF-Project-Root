# R15.2 CI fixture

r15-source-v3.7.10.6.tar.xz is a small, source-only subset of the pinned DealFinder v3.7.10.6 SOURCE-SAFE archive. It contains exact baseline copies of the production classes under test and small test-only stubs for unrelated configuration, snapshot and writer-admission dependencies.

The archive contains its own README and SOURCE-PROVENANCE-SHA256.txt. It excludes runtime/cache state, private configuration, credentials, tokens, SQL exports and personal data. GitHub Actions extracts it only into a disposable temporary ROOT, applies the patch diffs and connects to an ephemeral MySQL 8.0 service.

Do not deploy the fixture archive or its test stubs.
