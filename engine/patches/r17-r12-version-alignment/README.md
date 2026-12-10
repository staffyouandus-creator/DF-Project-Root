# R17 R12 — version alignment overlay

Source-only overlay applied by R17 CI after the exact R17 R11 stack.
It creates the code-owned release manifest, updates the Admin version matrix
and aligns stale fallback/version markers. It performs no DDL, database writes,
authority changes, network calls or live deployment.

The same apply.php is used for local R12 ROOT reconstruction and CI.
It fails closed if a required anchor differs or a file was already patched.
The reduced CI fixture omits some public files; those are explicitly skipped
there and are tested on the complete local ROOT before packaging.

Production output: 16 code files (15 replacements, one new manifest).
