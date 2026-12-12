#!/usr/bin/env bash
set -euo pipefail
python3 engine/release/test_cumulative_candidate.py
python3 engine/release/test_root_persistence.py
root="${RUNNER_TEMP}/r17-root"
mkdir -p "$root"
base64 -d engine/tests/fixtures/r16-dev03-source.tar.xz.b64 > "$RUNNER_TEMP/r17-source.tar.xz"
echo '1d64fe1f648ac75e95d85f1166019ef19b0ebd31ec80748b19a8d2839a4f2030  '"$RUNNER_TEMP/r17-source.tar.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r17-source.tar.xz" -C "$root"
# Reconstruct the same R6 -> R7 -> R8 source stack used by the authority integration labs.
cat engine/tests/r6/source-*.b64 | base64 -d > "$RUNNER_TEMP/r6-overlay.xz"
printf '%s  %s\n' '18ec282c57a1ee6ae364cad25fb65b8a45cb49b2eaf84e8579a02670b8ed4e56' "$RUNNER_TEMP/r6-overlay.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r6-overlay.xz" -C "$root"
tar -tJf "$RUNNER_TEMP/r6-overlay.xz" | while read -r path; do php -l "$root/$path"; done
cp engine/tests/r6/languages.php "$root/app/modules/search-engine/i18n/languages.php"
printf '%s  %s\n' '22b6b93e7559db665f6113f02cbec7100b3155da7ca738d7ff0d1ede2e2e9e2a' "$root/app/modules/search-engine/i18n/languages.php" | sha256sum -c -
cat engine/tests/r7/source-*.b64 | base64 -d > "$RUNNER_TEMP/r7-overlay.xz"
printf '%s  %s\n' '83c464d39c0eddccf4a8426f18cae81d4c347b553f5f925491ed752fb5c3d31e' "$RUNNER_TEMP/r7-overlay.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r7-overlay.xz" -C "$root"
tar -tJf "$RUNNER_TEMP/r7-overlay.xz" | while read -r path; do php -l "$root/$path"; done
cat engine/tests/r8/source-*.b64 | base64 -d > "$RUNNER_TEMP/r8-overlay.xz"
printf '%s  %s\n' '6cf46ac16f329098c2d4dea9cd25cb7e2b61e2275187342ca9b7397f39770782' "$RUNNER_TEMP/r8-overlay.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r8-overlay.xz" -C "$root"
tar -tJf "$RUNNER_TEMP/r8-overlay.xz" | while read -r path; do php -l "$root/$path"; done
cp engine/patches/r17-read-api/app/services/*.php "$root/app/services/"
find engine/patches/r17-read-api -name '*.php' -print0 | xargs -0 -n1 php -l
php engine/tests/r17-read-api-test.php "$root" "$RUNNER_TEMP/r17-wire.json"
php engine/tests/r17-read-api-mysql-test.php "$root"
php engine/tests/r17-offer-settings-mysql-test.php "$root"
mkdir -p "$root/app/modules/admin"
cp engine/src/Database/SettingsRepository.php "$root/app/services/"
cp engine/patches/r17-settings-preview/app/modules/admin/AdminSettingsMigration.php "$root/app/modules/admin/"
php engine/tests/r17-settings-mysql-test.php "$root"
php -l engine/src/Database/SqlDiagnosticCounter.php
php engine/tests/sql-diagnostic-counter-test.php
php -l engine/tests/budget-cas-lab-test.php
python3 engine/tests/budget-source-audit.py "$RUNNER_TEMP/df-budget-source-audit"
php -l "$RUNNER_TEMP/df-budget-source-audit/ApiBudget.php"
python3 engine/tests/build-budget-sql-candidate.py "$RUNNER_TEMP/df-budget-source-audit/ApiBudget.php" "$RUNNER_TEMP/df-budget-source-audit/ApiBudgetSqlCandidate.php"
php -l "$RUNNER_TEMP/df-budget-source-audit/ApiBudgetSqlCandidate.php"
php engine/tests/budget-cas-lab-test.php "$root"
cp -a "$root" "$RUNNER_TEMP/df-budget-actual-root"
python3 engine/patches/apply-actual-budget-wiring.py "$RUNNER_TEMP/df-budget-actual-root"
python3 engine/patches/apply-php80-compatibility.py "$RUNNER_TEMP/df-budget-actual-root"
php engine/tests/php80-immutable-value-test.php "$RUNNER_TEMP/df-budget-actual-root"
php engine/tests/php80-snapshot-list-test.php "$RUNNER_TEMP/df-budget-actual-root"
php engine/tests/actual-budget-repository-test.php "$RUNNER_TEMP/df-budget-actual-root"
php -l engine/tests/cache-generation-mysql-test.php
php engine/tests/cache-generation-mysql-test.php "$root"
php -l engine/src/Database/SqlRequestProtection.php
php engine/tests/runtime-protection-mysql-test.php
php -l engine/src/Database/SqlApiCache.php
php engine/tests/sql-api-cache-test.php
php -l engine/src/Database/RuntimeImportPlan.php
php -l engine/src/Database/RuntimeImportCoordinator.php
php engine/tests/runtime-import-stage-test.php "$root"
php -l engine/src/Database/RuntimeSqlAccess.php
php engine/tests/runtime-authority-test.php

# R10 Blog archive authority, writer/reader integration and public typography guard.
cat engine/tests/r10-transfer/source-*.b64 | base64 -d > "$RUNNER_TEMP/r10-overlay.tar.xz"
read -r r10_expected_sha _ < engine/tests/r10-transfer/overlay.sha256
printf '%s  %s\n' "$r10_expected_sha" "$RUNNER_TEMP/r10-overlay.tar.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r10-overlay.tar.xz" -C "$GITHUB_WORKSPACE"
(cd "$GITHUB_WORKSPACE" && sha256sum -c engine/tests/r10/MANIFEST-SHA256.txt)
# Restore the exact R9 Blog source fixture required by the R10 integration lab.
cat engine/tests/r9-transfer/source-*.b64 | base64 -d > "$RUNNER_TEMP/r9-overlay.tar.xz"
read -r r9_expected_sha _ < engine/tests/r9-transfer/overlay.sha256
printf '%s  %s\n' "$r9_expected_sha" "$RUNNER_TEMP/r9-overlay.tar.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r9-overlay.tar.xz" -C "$GITHUB_WORKSPACE"
cp -a engine/tests/r9/fixture/. "$root/"
# Apply the exact 12-file R8 production patch baseline before R10 integration.
cp -a engine/tests/r8/fixture/. "$root/"
# The DEV03 fixture is intentionally source-only and has no public CSS tree.
# Run the full typography contract only when the exact public stylesheet exists.
if [ -f "$root/search/assets/css/site.css" ]; then
  php engine/tests/r10/typography-contract.php "$root"
else
  echo "SKIP typography contract: DEV03 source-only fixture omits search/assets/css/site.css; no font result inferred."
fi
python3 engine/tests/r10/prepare.py "$root"
python3 engine/tests/r10/apply.py "$root" "$GITHUB_WORKSPACE/engine/patches/r10-blog/app/services"
python3 engine/tests/r10/patch-blog-audit.py "$root" "$GITHUB_WORKSPACE"
find "$root/app/modules/admin" "$root/app/modules/search-engine/shared" "$root/app/services" -name '*.php' -print0 | xargs -0 -n1 php -l
php engine/tests/r10/blog-repository-test.php "$root"

# R11 custom HERO campaign catalog SQL authority and Admin migration controls.
# Concatenate lexically ordered base64 parts; verify the complete archive before applying it.
cat engine/tests/r11-transfer/source-*.b64 | base64 -d > "$RUNNER_TEMP/r11-overlay.tar.xz"
read -r r11_expected_sha _ < engine/tests/r11-transfer/overlay.sha256
printf '%s  %s\n' "$r11_expected_sha" "$RUNNER_TEMP/r11-overlay.tar.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r11-overlay.tar.xz" -C "$GITHUB_WORKSPACE"
(cd "$GITHUB_WORKSPACE" && sha256sum -c engine/tests/r11/MANIFEST-SHA256.txt)
patch --batch --forward -p1 -d "$root" < engine/tests/r11/r11.patch
find "$root/app/config" "$root/app/modules/admin" "$root/app/services" -name '*.php' -print0 | xargs -0 -n1 php -l
python3 engine/tests/apply-hero-coherent-read.py "$root"
php -l "$root/app/services/HeroCampaignRepository.php"
php engine/tests/r11/hero-campaign-repository-test.php "$root"
php engine/tests/hero-coherent-read-test.php "$root"

# DealFinder release registry: one product version and one global RC sequence.
php engine/tests/prepare-release-fixture.php "$root"
php engine/patches/v3.7.11-release/apply.php "$root"
for file in app/config/Config.php app/config/portal.php app/config/release-manifest.php app/modules/admin/AdminScreen.php app/modules/admin/AdminSystem.php; do
  php -l "$root/$file"
done
php engine/tests/release-versioning-test.php "$root"


# Creators vault prototype: AES-256-GCM, AAD, routing and atomic MySQL contract (synthetic only).
php -l engine/src/Database/CreatorsVaultRepository.php

php engine/tests/r9/navigation-fixtures.php "$root" > engine/next/app/blog-nav-lab/fixtures.generated.json
cp ci/next-package.json ci/package.json
cp ci/next-package-lock.json ci/package-lock.json
npm ci --prefix ci --no-audit --no-fund
ln -s "$GITHUB_WORKSPACE/ci/node_modules" engine/next/node_modules
ci/node_modules/.bin/tsc --strict --target es2022 --module commonjs --outDir "$RUNNER_TEMP/r17-compiled" engine/contracts/*.ts
node engine/tests/home-offers-decoder-test.cjs "$RUNNER_TEMP/r17-compiled/home-offers-decoder.js"
node engine/tests/home-offers-client-test.cjs "$RUNNER_TEMP/r17-compiled/home-offers-client.js"
node engine/tests/r17-wire-cross-test.cjs "$RUNNER_TEMP/r17-compiled/home-offers-decoder.js" "$RUNNER_TEMP/r17-compiled/home-offers-client.js" "$RUNNER_TEMP/r17-wire.json"
node engine/tests/catalog-snapshot-test.cjs "$RUNNER_TEMP/r17-compiled/catalog-snapshot.js" "$RUNNER_TEMP/r17-compiled/home-offers-decoder.js" "$RUNNER_TEMP/r17-wire.json"
node engine/tests/catalog-client-test.cjs "$RUNNER_TEMP/r17-compiled/catalog-snapshot-client.js"
node engine/tests/catalog-view-test.cjs "$RUNNER_TEMP/r17-compiled/catalog-view.js"
node engine/tests/catalog-url-state-test.cjs "$RUNNER_TEMP/r17-compiled/catalog-url-state.js"
node engine/tests/product-detail-test.cjs "$RUNNER_TEMP/r17-compiled/product-detail.js"
node engine/tests/product-detail-client-test.cjs "$RUNNER_TEMP/r17-compiled/product-detail-client.js"
base64 -d engine/tests/fixtures/r17-http-source.tar.xz.b64 > "$RUNNER_TEMP/r17-http-source.tar.xz"
printf '%s  %s\n' "$(cat engine/tests/fixtures/r17-http-source.sha256)" "$RUNNER_TEMP/r17-http-source.tar.xz" | sha256sum -c -
tar -xJf "$RUNNER_TEMP/r17-http-source.tar.xz" -C "$root"
python3 engine/tests/runtime-source-audit.py "$RUNNER_TEMP" "$RUNNER_TEMP/df-runtime-source-audit"
php engine/tests/r17-creators-source-audit.php "$root"
php -l engine/patches/r17-creators-vault/apply.php
php engine/patches/r17-creators-vault/apply.php "$root"
php -l "$root/app/services/CreatorsVaultRepository.php"
php -l "$root/app/modules/search-engine/services/CreatorsCredentials.php"
php -l "$root/app/modules/admin/CreatorsVaultAdmin.php"
php -l "$root/app/modules/admin/AdminController.php"
php -l "$root/app/modules/admin/AdminSettingsRenderer.php"
php engine/tests/r17-creators-vault-mysql-test.php "$root"
php -l engine/tests/r17-creators-vault-admin-test.php
php engine/tests/r17-creators-vault-admin-test.php "$root"
php engine/tests/r17-collection-model.php "$root" > engine/next/app/render-lab/collection-model.generated.json
base64 -d engine/tests/fixtures/product-fixtures.json.gz.b64 | gzip -dc > engine/next/app/product-lab/product-fixtures.generated.json
echo '8c6dedc71945666a1a675c9a2eee0526691187b4caaf87741b47c4d4383796ae  engine/next/app/product-lab/product-fixtures.generated.json' | sha256sum -c -
(cd engine/next && ../../ci/node_modules/.bin/tsc --noEmit && ../../ci/node_modules/.bin/next build)

python3 engine/tests/r17-build-category-fragments.py engine/next/out/render-lab/index.html engine/next/app/render-lab/prepublication-grid-data.json "$RUNNER_TEMP/category-grid-v1.json"

python3 engine/tests/r17-build-collection-fragments.py engine/next/out/render-lab/index.html engine/next/app/render-lab/collection-model.generated.json "$RUNNER_TEMP/collection-index-v1.json"

# Exercise the compiled App Router export and the real PHP endpoint at the same
# disposable origin. The minimal source supplement contains no private config.
if command -v google-chrome >/dev/null; then
  export DF_R17_CHROMIUM="$(command -v google-chrome)"
else
  ci/node_modules/.bin/playwright install --with-deps chromium
fi
DF_R17_PLAYWRIGHT_PATH="$GITHUB_WORKSPACE/ci/node_modules/playwright" node engine/tests/r9/navigation-browser.cjs engine/next/app/blog-nav-lab/fixtures.generated.json engine/next/out/blog-nav-lab/index.html
# Build the same R9 React navigation as a fail-safe progressive bundle for the PHP Blog.
node engine/tests/r17-build-blog-navigation.cjs "$RUNNER_TEMP/r17-blog-navigation"
DF_R17_PLAYWRIGHT_PATH="$GITHUB_WORKSPACE/ci/node_modules/playwright" node engine/tests/r17-blog-navigation-bundle-test.cjs engine/next/app/blog-nav-lab/fixtures.generated.json "$RUNNER_TEMP/r17-blog-navigation/artifact/portal-blog-react-r17.js"
echo '--- Portal runtime connection source ---'
sed -n '1,240p' "$root/app/services/PortalRuntimeState.php"
echo '--- Portal config source ---'
sed -n '1,220p' "$root/app/config/portal.php"
echo '--- Database config files ---'
find "$root/app/config" -maxdepth 1 -type f -printf '%f\n' | sort
DF_R17_NEXT_OUT="$GITHUB_WORKSPACE/engine/next/out" DF_R17_PLAYWRIGHT_PATH="$GITHUB_WORKSPACE/ci/node_modules/playwright" python3 engine/tests/r17-http-smoke.py "$root" engine/patches/r17-read-api

# Standalone browser asset: build from the same React renderer as Next.
node engine/tests/r17-build-product-runtime.cjs "$RUNNER_TEMP/r17-product-runtime"
DF_R17_PLAYWRIGHT_PATH="$GITHUB_WORKSPACE/ci/node_modules/playwright" node engine/tests/r17-product-runtime-browser-test.cjs "$root" "$RUNNER_TEMP/r17-product-runtime/artifact/portal-product-react-r17.js"

# Consolidate only tested components, never export demo pages to a public ROOT.
python3 engine/tests/assemble-next-components.py "$RUNNER_TEMP" "$RUNNER_TEMP/df-next-components"
php -l "$RUNNER_TEMP/df-next-components/qa-loader.php"
php engine/tests/next-components-php-test.php "$RUNNER_TEMP/df-next-components" engine/next/app/render-lab/collection-model.generated.json
