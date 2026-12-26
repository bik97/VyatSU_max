#!/usr/bin/env bash
set -euo pipefail
PY=$(command -v python3 || true); { [ -n "$PY" ] && "$PY" -c '' 2>/dev/null; } || PY=python
T=$(mktemp -d); cp -r app "$T/app"; mkdir "$T/data"
W=$T; command -v cygpath >/dev/null && W=$(cygpath -m "$T")
cat > "$T/max.php" <<P
<?php file_put_contents('$W/sent.txt', \$_SERVER['REQUEST_URI'] . ' ' . (\$_SERVER['HTTP_AUTHORIZATION'] ?? '') . ' ' . file_get_contents('php://input') . "\n", FILE_APPEND); echo '{}';
P
cat > "$T/app/api/config.local.php" <<P
<?php return ['data_dir' => '$W/data', 'bot_name' => 'test_bot', 'bot_token' => 'tok', 'bot_secret' => 'hook-secret', 'bot_api' => 'http://127.0.0.1:18099'];
P
php -S 127.0.0.1:18098 -t "$W/app" >/dev/null 2>&1 & A=$!
php -S 127.0.0.1:18099 "$W/max.php" >/dev/null 2>&1 & B=$!
trap 'kill $A $B 2>/dev/null; rm -rf "$T"' EXIT
sleep 1
URL=http://127.0.0.1:18098/api/
post() { curl -s -m 10 -b "$T/$1" -c "$T/$1" -H 'X-Miniapp: 1' -d "$3" "$URL?action=$2"; }
get() { curl -s -m 10 -b "$T/$1" -c "$T/$1" "$URL?action=$2"; }
j() { PYTHONUTF8=1 "$PY" -c "import json,sys; d=json.load(sys.stdin); print($1)"; }
is() { [ "$1" = "$2" ] || { echo "ОШИБКА: $3 (получили «$1»)"; exit 1; }; echo "ок: $3"; }

is "$(get none 'section&name=schedule' | j 'd["error"]')" auth 'без входа данных нет'
is "$(curl -s -d '{"role":"student"}' "$URL?action=demo_login" | j 'd["ok"]')" False 'чужой сайт войти не может'
WS=$(post teacher demo_login '{"role":"staff"}' | j 'd["profile"]["demo"]')
KEY=$(get teacher 'section&name=schedule' | PYTHONUTF8=1 "$PY" -c '
import json,sys,datetime
t=(datetime.datetime.now(datetime.timezone.utc)+datetime.timedelta(hours=3)).strftime("%Y-%m-%d")
print(next(t+"_"+str(i["num"]) for d in json.load(sys.stdin)["data"] if d["date"]==t for i in d["items"] if i["subject"].startswith("Коммуникационный")))')
CODE=$(post teacher act "{\"do\":\"att_open\",\"key\":\"$KEY\"}" | j 'd["data"]["att"]["code"]')
for n in 1 2 3; do
  is "$(post phone$n demo_login "{\"guest\":true,\"ws\":\"$WS\"}" | j 'd["profile"]["role"]')" student "телефон $n зашёл по ссылке"
done
post phone1 act "{\"do\":\"att_check\",\"code\":\"$CODE\"}" > "$T/r1" & P1=$!
post phone2 act "{\"do\":\"att_check\",\"code\":\"$CODE\"}" > "$T/r2" & P2=$!
post phone3 act "{\"do\":\"att_check\",\"code\":\"$CODE\"}" > "$T/r3" & P3=$!
wait $P1 $P2 $P3
is "$(post teacher act "{\"do\":\"att_state\",\"key\":\"$KEY\"}" | j 'd["data"]["att"]["count"]')" 3 'все три отметки на месте'
is "$(post teacher demo_login "{\"guest\":true,\"ws\":\"../../x\"}" | j 'd["ok"]')" False 'путь вместо кода стенда не проходит'

INIT=$(PYTHONUTF8=1 "$PY" -c '
import hmac,hashlib,time,urllib.parse as u
d={"auth_date":str(int(time.time())),"query_id":"q","user":"{\"id\":77,\"first_name\":\"Тест\"}"}
k=hmac.new(b"WebAppData",b"tok",hashlib.sha256).digest()
h=hmac.new(k,"\n".join(f"{a}={d[a]}" for a in sorted(d)).encode(),hashlib.sha256).hexdigest()
print("&".join(f"{a}={u.quote(b)}" for a,b in d.items())+"&hash="+h)')
is "$(post phone1 bot_link '{"on":1,"initData":"user=%7B%22id%22%3A1%7D&auth_date=1&hash=00"}' | j 'd["ok"]')" False 'поддельная подпись MAX не проходит'
is "$(post phone1 bot_link "{\"on\":1,\"initData\":\"$INIT\"}" | j 'd["env"]["botOn"]')" True 'студент подключил бота'
ID=$(post phone1 act '{"do":"apply","type":"ref","text":"Work place"}' | j 'd["data"]["id"]')
is "$(post stranger demo_login "{\"role\":\"dean\",\"ws\":\"$WS\"}" | j "d['profile']['demo'] == '$WS'")" False 'по коду из QR деканатом не стать'
is "$(post phone3 demo_login '{"role":"staff"}' | j "d['profile']['demo'] == '$WS'")" False 'гость не станет преподавателем на чужом стенде'
is "$(post teacher demo_login '{"role":"dean"}' | j 'd["profile"]["demo"]')" "$WS" 'деканат на том же стенде'
post teacher act "{\"do\":\"decide\",\"id\":$ID,\"ok\":1}" >/dev/null
is "$(grep -c 'user_id=77 tok .*согласовано.*"payload":"apps"' "$T/sent.txt")" 1 'бот написал студенту о решении'
hook() { curl -s -m 10 -o /dev/null -w '%{http_code}' -H "X-Max-Bot-Api-Secret: $1" -d "$2" "${URL}bot.php"; }
MSG='{"update_type":"message_created","message":{"sender":{"user_id":77,"is_bot":false},"recipient":{"chat_type":"dialog"},"body":{"text":"/today"}}}'
is "$(hook wrong "$MSG")" 403 'вебхук без секрета закрыт'
is "$(hook hook-secret "$MSG")" 200 'вебхук принял сообщение'
is "$(tail -1 "$T/sent.txt" | grep -c 'Сегодня:.*Коммуникационный')" 1 'бот ответил расписанием'
php "$W/app/api/cron.php" >/dev/null; is "$(php "$W/app/api/cron.php")" 'Отправлено: 0' 'повторный запуск рассылки никому не пишет'
hook hook-secret '{"update_type":"bot_stopped","user":{"user_id":77}}' >/dev/null
is "$(cat "$T/data/bot_links.json")" '{}' 'остановил бота – запись удалена'
rm "$T"/data/ws_*.json
is "$(get phone2 session | j '(d["ok"], d["authed"], d["env"]["demo"])')" '(True, False, True)' 'стенда нет – снова экран входа с демо'
is "$(curl -s -o /dev/null -w '%{http_code}' "${URL}cron.php")" 403 'рассылку из браузера не запустить'
echo 'API: всё прошло'
