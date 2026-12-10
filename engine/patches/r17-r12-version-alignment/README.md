# R17 R12 RC1 — version alignment overlay

Source-only overlay applied by R17 CI after the exact R17 R11 stack.

- Keeps the existing Admin version matrix and its existing FE/BE/application-version/relation fields.
- Appends the single RC1 suffix directly to the existing Frontend and Backend release labels.
- Does not add a visible release-status field, column, registry screen or Release Manager section.
- The current application semvers remain the installed baseline during RC1: Portal 3.7.10.6, Search/Compare 4.3.16, Hub 9.4.0. Stable promotion will remove RC1 and bump the Portal to 3.7.10.7.
- Updates the Creators description to reflect the implemented AES-256-GCM vault; file authority remains until an explicit, approved migration.
- Performs no DDL, database writes, authority changes, network calls or live deployment.

The same apply.php is used for local R12 ROOT reconstruction and CI. It fails closed if a required anchor differs or a file was already patched. The reduced CI fixture omits some public files; those are explicitly skipped there and require the complete ROOT QA before packaging.

The output includes the code-owned release manifest, Admin version-matrix changes and corrected fallback/version markers. The exact final file count must be recorded from the complete ROOT build.
