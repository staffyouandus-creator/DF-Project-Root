import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
const migrations = [
  ['engine/migrations/mysql/0001-create-engine-schema-migrations.sql', 'df_engine_schema_migrations', ['migration_id', 'checksum_sha256', 'applied_at', 'execution_ms']],
  ['engine/migrations/mysql/0002-create-cache-snapshots.sql', 'df_cache_snapshots', ['cache_key', 'kind', 'market', 'fetched_at', 'expires_at', 'payload', 'payload_sha256']],
  ['engine/migrations/mysql/0003-create-operational-state.sql', 'df_cache_operational_state', ['state_key', 'kind', 'payload', 'payload_sha256', 'file_mtime', 'copied_at']],
];

for (const [file, table, columns] of migrations) {
  const sql = read(file);
  if (!sql.includes('CREATE TABLE IF NOT EXISTS \`' + table + '\`')) throw new Error(\`\${file}: missing expected table DDL\`);
  for (const column of columns) {
    if (!sql.includes('\`' + column + '\`')) throw new Error(\`\${file}: missing column \${column}\`);
  }
  if (!/ENGINE\s*=\s*InnoDB/i.test(sql)) throw new Error(\`\${file}: InnoDB not declared\`);
  if (!/Development artifact only/i.test(sql)) throw new Error(\`\${file}: missing non-production warning\`);
}

const operationalSql = read('engine/migrations/mysql/0003-create-operational-state.sql');
if (!/KEY\s+\`idx_df_state_kind\`\s*\(\s*\`kind\`\s*\)/i.test(operationalSql)) {
  throw new Error('Operational-state migration must preserve idx_df_state_kind(kind)');
}

const inspector = read('engine/src/Database/SchemaInspector.php');
if (!inspector.includes("'idx_df_state_kind' => [[1, 'kind']]")) {
  throw new Error('SchemaInspector contract must include idx_df_state_kind(kind)');
}

const ignore = read('.gitignore');
for (const rule of ['/app/cache/', '/app/modules/search-engine/cache/', '/app/modules/search-engine/runtime/', '/app/config/*.local.php', '/app/config/*.local.json', '/admin/.htpasswd']) {
  if (!ignore.includes(rule)) throw new Error(\`.gitignore missing security rule \${rule}\`);
}

const engineDoc = read('engine/README.md');
if (!engineDoc.includes('Non si crea una nuova UI pubblica')) throw new Error('Engine boundary does not explicitly preserve the UI');
const reader = read('engine/src/Database/PdoSchemaMetadataReader.php');
if (/(^|[^A-Z_])(INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP|TRUNCATE)([^A-Z_]|$)/i.test(reader)) {
  throw new Error('Schema metadata adapter must remain read-only');
}
console.log(\`R15 engine contracts OK: \${migrations.length} migration files, read-only schema adapter and observed operational-state index.\`);
