# #161: only disposable CI DB, after legacy agenda QA.
manual_agenda_qa(){
  test "${GITHUB_ACTIONS:-}" = true
  test "$(sql -e 'SELECT DATABASE()')" = tito_qa
  local today body fid edit close linked qid before
  today=$(TZ=America/Santiago date +%F)
  body=$(jq -nc --arg rid "$(qa_uuid)" --arg day "$today" '{request_id:$rid,client_id:101,quote_id:null,kind:"task",channel:"phone",note:"QA llamada sin cotización",assigned_to:11,due_on:$day,due_time:"10:30"}')
  get_qa "$token" '/quotes/followups?filter=all' | jq -e '.manual_ready==false'
  expect_status 409 "$token" /quotes/followups "$body"
  before=$(sql -e 'SELECT COUNT(*) FROM quote_followups')
  sql < database/112_manual_quote_agenda.sql
  sql < database/112_manual_quote_agenda.sql
  test "$(sql -e 'SELECT COUNT(*) FROM quote_followups')" = "$before"
  get_qa "$token" '/quotes/followups?filter=all' | jq -e '.manual_ready==true'
  expect_status 403 "$cashier" /quotes/followups "$body"
  expect_status 422 "$token" /quotes/followups "$(jq -c '.client_id=201' <<< "$body")"
  expect_status 422 "$token" /quotes/followups "$(jq -c '.assigned_to=21' <<< "$body")"
  expect_status 422 "$token" /quotes/followups "$(jq -c '.due_time="25:30"' <<< "$body")"
  expect_status 201 "$token" /quotes/followups "$body"
  fid=$(jq -er '.followup_id' "$qa_tmp/response.json")
  expect_status 200 "$token" /quotes/followups "$body"
  expect_status 409 "$token" /quotes/followups "$(jq -c '.note="otro resultado"' <<< "$body")"
  get_qa "$token" '/quotes/followups?filter=today' | jq -e --argjson f "$fid" '.counts.today|tonumber>=1'
  get_qa "$token" '/quotes/followups?filter=today' | jq -e --argjson f "$fid" 'any(.rows[];(.id|tonumber)==$f and .quote_id==null and .due_time=="10:30:00")'
  get_qa "$other" '/quotes/followups?filter=all' | jq -e --argjson f "$fid" 'all(.rows[];(.id|tonumber)!=$f)'
  edit=$(jq -nc --arg rid "$(qa_uuid)" --arg day "$today" '{request_id:$rid,revision:0,channel:"email",note:"QA reprogramada",assigned_to:11,due_on:$day,due_time:"12:00"}')
  expect_status 409 "$other" "/quotes/followups/$fid/edit" "$edit"
  expect_status 200 "$token" "/quotes/followups/$fid/edit" "$edit"
  expect_status 200 "$token" "/quotes/followups/$fid/edit" "$edit"
  expect_status 409 "$token" "/quotes/followups/$fid/edit" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$edit")"
  test "$(sql -e "SELECT COUNT(*) FROM quote_followup_edits WHERE followup_id=$fid AND business_id=1")" = 1
  close=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,status:"done",note:"QA contactado"}')
  expect_status 409 "$other" "/quotes/followups/$fid/close" "$close"
  expect_status 200 "$token" "/quotes/followups/$fid/close" "$close"
  expect_status 200 "$token" "/quotes/followups/$fid/close" "$close"
  expect_status 409 "$token" "/quotes/followups/$fid/edit" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid|.revision=1' <<< "$edit")"
  get_qa "$token" '/quotes/followups?filter=done' | jq -e --argjson f "$fid" 'any(.rows[];(.id|tonumber)==$f and .close_note=="QA contactado" and (.revision|tonumber)==1)'
  qid=$(sql -e "SELECT id FROM quotes WHERE business_id=1 AND client_id=101 AND status='sent' ORDER BY id DESC LIMIT 1")
  test -n "$qid"
  linked=$(jq -nc --arg rid "$(qa_uuid)" --argjson q "$qid" '{request_id:$rid,client_id:101,quote_id:$q,kind:"contact",channel:"meeting",note:"QA visita realizada",assigned_to:11}')
  expect_status 422 "$token" /quotes/followups "$(jq -c '.client_id=102' <<< "$linked")"
  expect_status 201 "$token" /quotes/followups "$linked"
  get_qa "$token" "/quotes/followups?filter=recorded&quote_id=$qid" | jq -e 'any(.rows[];.note=="QA visita realizada")'
  echo 'Manual agenda #161: migration replay, legacy rows, tenant, contact/task, edit audit, close and idempotency OK'
}
manual_agenda_qa
