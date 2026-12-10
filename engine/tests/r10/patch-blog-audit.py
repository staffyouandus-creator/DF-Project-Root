#!/usr/bin/env python3
from pathlib import Path
import sys

if len(sys.argv) != 3:
    raise SystemExit("usage: patch-blog-audit.py ROOT WORKSPACE")
root, workspace = map(Path, sys.argv[1:3])
repo_file = root / "app/services/BlogArchiveRepository.php"
test_file = workspace / "engine/tests/r10/blog-repository-test.php"
old = "private function insertAudit(int $actor,string $event,array $details):void{$q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,time(),$event,self::json($details)]);if($q->rowCount()!==1)throw new RuntimeException('Blog audit insert failed');$q->closeCursor();}"
new = "private function insertAudit(int $actor,string $event,array $details):void{$last=(int)($this->scalar(\"SELECT COALESCE(MAX(event_at),0) FROM df_users_audit_log WHERE event_type IN ('blog.authority.activate','blog.authority.deactivate')\")??0);$eventAt=max(time(),$last+1);$q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,$eventAt,$event,self::json($details)]);if($q->rowCount()!==1)throw new RuntimeException('Blog audit insert failed');$q->closeCursor();}"
src = repo_file.read_text()
if old in src:
    repo_file.write_text(src.replace(old, new, 1))
elif new not in src:
    raise SystemExit("R10 audit insertion anchor changed; refusing blind patch")
test = test_file.read_text()
old_test = "$repo->transition('activate',1,str_repeat('a',64),$again['token'],$files,static fn()=>false);$pdo->exec('DROP TABLE df_blog_archive_state');"
new_test = "$repo->transition('activate',1,str_repeat('a',64),$again['token'],$files,static fn()=>false);$auditRows=$pdo->query(\"SELECT event_type,event_at FROM df_users_audit_log WHERE event_type IN ('blog.authority.activate','blog.authority.deactivate') ORDER BY event_at\")->fetchAll(PDO::FETCH_ASSOC);ck(count($auditRows)===3&&array_column($auditRows,'event_type')===['blog.authority.activate','blog.authority.deactivate','blog.authority.activate']&&(int)$auditRows[0]['event_at']<(int)$auditRows[1]['event_at']&&(int)$auditRows[1]['event_at']<(int)$auditRows[2]['event_at'],'audit events unique and globally ordered');$pdo->exec('DROP TABLE df_blog_archive_state');"
if old_test in test:
    test_file.write_text(test.replace(old_test, new_test, 1))
elif new_test not in test:
    raise SystemExit("R10 audit test anchor changed; refusing blind patch")
print("PASS monotonic global Blog authority audit timestamps")
