#!/usr/bin/env bash
# Disposable database and synthetic SMTP capture only. Never run in hosting.
password_recovery_qa() (
 set -euo pipefail
 test "${GITHUB_ACTIONS:-}" = true
 sql < database/113_password_reset_tokens.sql
 sql < database/113_password_reset_tokens.sql
 # Existing company-mail QA installed the fixture config and replaced network transport.
 grep -Fq 'QA_SMTP_CAPTURE' backend/private/company_mail.php
 sql -e "UPDATE company_mail_settings SET enabled=1,test_status='accepted',smtp_user='qa@example.invalid' WHERE business_id=1"
 local oldpw='Recovery-old-fixture-2026' newpw='Recovery-new-fixture-2026' hash before after result
 hash=$(php -r 'echo password_hash("Recovery-old-fixture-2026",PASSWORD_DEFAULT);')
 sql -e "INSERT INTO users(id,business_id,email,password_hash,role,is_active) VALUES(91,1,'recovery-admin@example.invalid','$hash','admin',1),(92,1,'recovery-worker@example.invalid','$hash','cashier',1),(93,1,'recovery-inactive@example.invalid','$hash','admin',0)"
 local endpoint="$base/auth/password" file="$qa_tmp/password-recovery-response.json"
 local generic='' recovery_token='' original_session=''
 public_recovery(){ curl -sS -o "$file" -w '%{http_code}' -H 'Content-Type: application/json' -H 'Host: attacker.invalid' -d "$2" "$endpoint/$1"; }
 queue_recovery(){
  test "$(public_recovery forgot "$(jq -nc --arg email "$1" '{email:$email}')")" = 202
  if [[ -z "$generic" ]];then generic=$(cat "$file");else test "$(cat "$file")" = "$generic";fi
 }
 deliver_recovery(){
  php backend/private/password_reset_worker.php > "$qa_tmp/password-recovery-worker.json"
  recovery_token=$(tail -1 "$QA_SMTP_CAPTURE" | jq -er '.body' | grep -oE '#password-reset=[a-f0-9]{64}' | cut -d= -f2)
  test "${#recovery_token}" = 64
  tail -1 "$QA_SMTP_CAPTURE" | jq -e '.subject|contains("Restablecer")' >/dev/null
  tail -1 "$QA_SMTP_CAPTURE" | jq -e '.body|contains("https://titotrazabilidad.vercel.app/#password-reset=")' >/dev/null
 }
 original_session=$(curl -fsS -H 'Content-Type: application/json' -d "$(jq -nc --arg password "$oldpw" '{email:"recovery-admin@example.invalid",password:$password}')" "$base/auth/login" | jq -er '.token')
 before=$(sql -e 'CHECKSUM TABLE sales,stock_movements,cash_movements,credit_payments')
 queue_recovery recovery-admin@example.invalid
 queue_recovery missing-recovery@example.invalid
 queue_recovery recovery-inactive@example.invalid
 queue_recovery admin-b@example.invalid
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens')" = 1
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens WHERE delivery_box IS NOT NULL AND delivery_status="queued" AND token_hash NOT IN (delivery_box)')" = 1
 # Repeat requests are generic and deduplicated by cooldown.
 queue_recovery recovery-admin@example.invalid
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens')" = 1
 deliver_recovery
 tail -1 "$QA_SMTP_CAPTURE" | jq -e '.recipient=="recovery-admin@example.invalid"' >/dev/null
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens WHERE delivery_box IS NULL AND delivery_status="sent"')" = 1
 test "$(public_recovery reset "$(jq -nc --arg t "$recovery_token" '{token:$t,password:"short"}')")" = 422
 # Two concurrent confirmations may change the credential exactly once.
 local payload
 payload=$(jq -nc --arg t "$recovery_token" --arg p "$newpw" '{token:$t,password:$p}')
 public_recovery reset "$payload" > "$qa_tmp/reset-one" & local p1=$!
 curl -sS -o "$qa_tmp/reset-two-body" -w '%{http_code}' -H 'Content-Type: application/json' -d "$payload" "$endpoint/reset" > "$qa_tmp/reset-two" & local p2=$!
 wait "$p1";wait "$p2"
 test "$(cat "$qa_tmp/reset-one" "$qa_tmp/reset-two" | grep -o '200' | wc -l)" = 1
 test "$(cat "$qa_tmp/reset-one" "$qa_tmp/reset-two" | grep -o '400' | wc -l)" = 1
 test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $original_session" "$base/me")" = 401
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens WHERE consumed_at IS NOT NULL AND revoked_at IS NOT NULL')" = 1
 test "$(public_recovery reset "$payload")" = 400
 test "$(curl -sS -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -d "$(jq -nc --arg password "$newpw" '{email:"recovery-admin@example.invalid",password:$password}')" "$base/auth/login")" = 200
 # Another registered role can recover; expired and administratively reset tokens fail.
 queue_recovery recovery-worker@example.invalid
 deliver_recovery
 tail -1 "$QA_SMTP_CAPTURE" | jq -e '.recipient=="recovery-worker@example.invalid"' >/dev/null
 sql -e 'UPDATE password_reset_tokens SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 SECOND) WHERE user_id=92'
 test "$(public_recovery reset "$(jq -nc --arg t "$recovery_token" --arg p "$newpw" '{token:$t,password:$p}')")" = 400
 sql -e 'DELETE FROM password_reset_tokens WHERE user_id=92'
 queue_recovery recovery-worker@example.invalid
 deliver_recovery
 expect_status 200 "$token" /users/92/update '{"password":"Admin-changed-fixture-2026"}'
 test "$(public_recovery reset "$(jq -nc --arg t "$recovery_token" --arg p "$newpw" '{token:$t,password:$p}')")" = 400
 # Repeated requests do not reveal membership; unknown fields cannot redirect the email.
 test "$(public_recovery forgot '{"email":"recovery-worker@example.invalid","recipient":"attacker@example.invalid"}')" = 422
 test "$(public_recovery reset '{"token":"bad","password":"A-valid-fixture-password"}')" = 400
 # No account mutations on failed delivery, and queue plaintext removed.
 sql -e 'DELETE FROM password_reset_tokens WHERE user_id=92; UPDATE company_mail_settings SET smtp_user="fail@example.invalid" WHERE business_id=1'
 queue_recovery recovery-worker@example.invalid
 php backend/private/password_reset_worker.php > "$qa_tmp/password-recovery-worker.json"
 test "$(sql -e 'SELECT COUNT(*) FROM password_reset_tokens WHERE user_id=92 AND delivery_status="failed" AND delivery_box IS NULL')" = 1
 after=$(sql -e 'CHECKSUM TABLE sales,stock_movements,cash_movements,credit_payments')
 test "$before" = "$after"
 echo 'PASSWORD RECOVERY HTTP: registered admin/worker mail, uniform responses, encrypted queue, expiry/replay/race, session revocation, admin reset invalidation, failed delivery and commercial invariants passed'
)
password_recovery_qa
