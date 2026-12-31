# #129: real HTTP, disposable MariaDB; never run against a business database.
quote_agenda_qa(){
  test "${GITHUB_ACTIONS:-}" = true
  test "$(sql -e 'SELECT DATABASE()')" = tito_qa
  local today soon far past id body before result first second fid task n
  today=$(TZ=America/Santiago date +%F)
  soon=$(TZ=America/Santiago date -d '+3 days' +%F)
  far=$(TZ=America/Santiago date -d '+4 days' +%F)
  past=$(TZ=America/Santiago date -d '-1 day' +%F)
  agenda_fixture(){
    local state=$1 date=$2
    body=$(jq -nc --arg rid "$(qa_uuid)" --arg date "$far" '{request_id:$rid,client_id:101,valid_until:$date,items:[{product_id:901,quantity:1}]}')
    expect_status 201 "$token" /quotes "$body"
    id=$(jq -er '.quote_id' "$qa_tmp/response.json")
    # Synthetic state/date fixtures, never a production operation.
    sql -e "UPDATE quotes SET status='$state',valid_until='$date' WHERE business_id=1 AND id=$id"
  }
  agenda_fixture sent "$past"; local expired=$id
  agenda_fixture sent "$today"; local due_today=$id
  agenda_fixture sent "$soon"; local due_soon=$id
  agenda_fixture sent "$far"; local awaiting=$id
  agenda_fixture accepted "$soon"; local accepted=$id
  agenda_fixture accepted "$past"; local accepted_expired=$id
  agenda_fixture accepted "$far"; local accepted_far=$id
  agenda_fixture draft "$past"; local draft=$id
  agenda_fixture rejected "$past"; local rejected=$id
  agenda_fixture rejected "$far"; local rejected_far=$id
  agenda_fixture rejected "$soon"; local rejected_soon=$id
  sql -e "INSERT INTO quote_events(business_id,quote_id,actor_id,event_type,from_status,to_status,note) VALUES (1,$rejected,11,'rejected','sent','rejected','QA motivo comercial'),(1,$accepted_expired,11,'accepted','sent','accepted',NULL)"
  agenda_fixture converted "$past"; local converted=$id
  agenda_fixture reserved "$past"; local reserved=$id
  for n in $(seq 1 26); do agenda_fixture sent "$past"; done
  before=$(sql -e "SELECT CONCAT((SELECT COUNT(*) FROM quote_followups),'/',(SELECT COUNT(*) FROM quote_events),'/',(SELECT COUNT(*) FROM sales),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COUNT(*) FROM quotes),'/',(SELECT COALESCE(SUM(stock_qty),0) FROM products))")
  result=$(get_qa "$token" '/quotes/agenda?filter=soon')
  jq -e --arg day "$today" --arg end "$soon" --argjson a "$due_today" --argjson b "$due_soon" --argjson c "$accepted" '.today==$day and .soon_until==$end and all(.rows[];.reason=="soon") and any(.rows[];(.id|tonumber)==$a) and any(.rows[];(.id|tonumber)==$b) and any(.rows[];(.id|tonumber)==$c and .status=="accepted")' <<< "$result"
  get_qa "$token" '/quotes/agenda?filter=awaiting' | jq -e --argjson q "$awaiting" --argjson a "$accepted_far" 'all(.rows[];.reason=="awaiting" and .status=="sent" and (.id|tonumber)!=$a) and any(.rows[];(.id|tonumber)==$q)'
  get_qa "$token" '/quotes/agenda?filter=rejected' | jq -e --argjson r "$rejected" --argjson f "$rejected_far" --argjson s "$rejected_soon" 'all(.rows[];.status=="rejected") and any(.rows[];(.id|tonumber)==$r and .validity_status=="expired" and .rejection_reason=="QA motivo comercial" and .response_at!=null) and any(.rows[];(.id|tonumber)==$f and .validity_status=="valid") and any(.rows[];(.id|tonumber)==$s and .validity_status=="soon") and .counts.rejected>=3 and .counts.accepted>=3'
  get_qa "$token" '/quotes/agenda?filter=accepted' | jq -e --argjson a "$accepted_far" 'any(.rows[];(.id|tonumber)==$a and .status=="accepted" and .validity_status=="valid")'
  get_qa "$token" '/quotes/agenda?filter=sent' | jq -e 'all(.rows[];.status=="sent") and .counts.sent>25'
  get_qa "$other" '/quotes/agenda?filter=rejected' | jq -e --argjson q "$rejected" 'all(.rows[];(.id|tonumber)!=$q)'
  first=$(get_qa "$token" '/quotes/agenda?filter=expired&page=1')
  second=$(get_qa "$token" '/quotes/agenda?filter=expired&page=2')
  jq -e '.more and (.rows|length)==25 and all(.rows[];.reason=="expired")' <<< "$first"
  jq -e --argjson a "$first" --argjson expired "$expired" --argjson accepted "$accepted_expired" --argjson draft "$draft" --argjson rejected "$rejected" --argjson converted "$converted" --argjson reserved "$reserved" '
    ($a.rows+.rows) as $rows | ($rows|map(.id)|unique|length)==($rows|length)
    and any($rows[];(.id|tonumber)==$expired and .status=="sent")
    and any($rows[];(.id|tonumber)==$accepted and .status=="accepted" and .validity_status=="expired" and .response_at!=null)
    and any($rows[];(.id|tonumber)==$rejected and .status=="rejected" and .validity_status=="expired")
    and all($rows[]; ((.id|tonumber) as $id | [$draft,$converted,$reserved]|index($id)|not))
  ' <<< "$second"
  test "$(httpget "$cashier" /quotes/agenda)" = 403
  test "$(httpget "$seller" /quotes/agenda)" = 403
  test "$(httpget "$token" '/quotes/agenda?filter=invalid')" = 422
  test "$(httpget "$token" '/quotes/agenda?page=0')" = 422
  get_qa "$other" '/quotes/agenda?filter=soon' | jq -e --argjson q "$due_soon" 'all(.rows[];(.id|tonumber)!=$q)'
  get_qa "$other" '/quotes/agenda?filter=expired' | jq -e --argjson q "$expired" 'all(.rows[];(.id|tonumber)!=$q)'
  test "$(sql -e "SELECT CONCAT((SELECT COUNT(*) FROM quote_followups),'/',(SELECT COUNT(*) FROM quote_events),'/',(SELECT COUNT(*) FROM sales),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COUNT(*) FROM quotes),'/',(SELECT COALESCE(SUM(stock_qty),0) FROM products))")" = "$before"
  # Alert counts belong only to the connected responsible and company, not customers.
  local alerts_before own_before
  alerts_before=$(get_qa "$token" '/quotes/agenda-alerts')
  own_before=$(jq -er '.today_count' <<< "$alerts_before")
  test "$(httpget "$cashier" '/quotes/agenda-alerts')" = 403
  test "$(httpget "$seller" '/quotes/agenda-alerts')" = 403
  test "$(httpget "$token" '/quotes/followups?mine=invalid')" = 422
  # Manual action is still an independent operation, with existing idempotency and close flow.
  task=$(jq -nc --arg rid "$(qa_uuid)" --arg day "$today" '{request_id:$rid,kind:"task",channel:"phone",note:"QA próxima llamada",due_on:$day,assigned_to:11}')
  expect_status 201 "$token" "/quotes/$due_today/followups" "$task"
  fid=$(jq -er '.followup_id' "$qa_tmp/response.json")
  get_qa "$token" '/quotes/agenda-alerts' | jq -e --argjson previous "$own_before" '.today_count==($previous+1)'
  get_qa "$token" '/quotes/followups?filter=attention&mine=1' | jq -e --argjson f "$fid" 'any(.rows[];(.id|tonumber)==$f) and all(.rows[];(.assigned_to|tonumber)==11 and .status=="pending")'
  get_qa "$other" '/quotes/followups?filter=attention&mine=1' | jq -e --argjson f "$fid" 'all(.rows[];(.id|tonumber)!=$f)'
  sql -e "UPDATE quote_followups SET due_on='$past' WHERE business_id=1 AND id=$fid"
  get_qa "$token" '/quotes/agenda-alerts' | jq -e --argjson base "$alerts_before" '.today_count==$base.today_count and .overdue_count==($base.overdue_count+1)'
  sql -e "UPDATE quote_followups SET due_on='$today' WHERE business_id=1 AND id=$fid"

  expect_status 200 "$token" "/quotes/$due_today/followups" "$task"
  get_qa "$token" "/quotes/followups?filter=pending&quote_id=$due_today" | jq -e --argjson f "$fid" '(.rows|length)==1 and (.rows[0].id|tonumber)==$f'
  get_qa "$token" '/quotes/agenda?filter=soon' | jq -e --argjson q "$due_today" '([.rows[]|select((.id|tonumber)==$q)]|length)==1 and any(.rows[];(.id|tonumber)==$q and .next_action_note=="QA próxima llamada" and .next_action_responsible!=null)'
  expect_status 200 "$token" "/quotes/$due_today/followups/$fid/close" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,status:"done",note:"QA llamada registrada"}')"
  get_qa "$token" '/quotes/agenda-alerts' | jq -e --argjson previous "$own_before" '.today_count==$previous'
  get_qa "$token" "/quotes/followups?filter=done&quote_id=$due_today" | jq -e --argjson f "$fid" 'any(.rows[];(.id|tonumber)==$f and .status=="done")'
  get_qa "$token" '/quotes/agenda?filter=soon' | jq -e --argjson q "$due_today" 'any(.rows[];(.id|tonumber)==$q and .next_action_id==null)'
  expect_status 201 "$token" "/quotes/$due_today/followups" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,kind:"contact",channel:"phone",note:"QA contacto realizado",assigned_to:11}')"
  get_qa "$token" '/quotes/agenda?filter=soon' | jq -e --argjson q "$due_today" 'any(.rows[];(.id|tonumber)==$q and .last_contact_note=="QA contacto realizado" and .last_contact_at!=null)'
  echo 'Agenda #129: fechas Chile, filtros y paginación, permisos, aislamiento, lectura y gestiones manuales aprobados'
}
quote_agenda_qa
