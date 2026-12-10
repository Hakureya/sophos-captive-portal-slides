#!/usr/bin/env bash
# Pemantauan sederhana: cek API tiap menit via cron, kirim peringatan bila gagal.
#   * * * * * /var/www/slides/deploy/uptime-check.sh
# Isi ALERT_WEBHOOK (Slack/Discord/Telegram-bridge, dll.) atau ganti dengan perintah "mail".
URL="${URL:-https://slides.contoh.com/api/v1/slides}"
ALERT_WEBHOOK="${ALERT_WEBHOOK:-}"
STATE=/tmp/slides-uptime.state

if curl -fsS -m 8 "$URL" | grep -q '"version"'; then
  [ -f "$STATE" ] && rm -f "$STATE" && [ -n "$ALERT_WEBHOOK" ] && curl -s -m 8 -H 'Content-Type: application/json' -d '{"text":"Dashboard slide WiFi PULIH"}' "$ALERT_WEBHOOK" >/dev/null
  exit 0
fi
if [ ! -f "$STATE" ]; then
  touch "$STATE"
  [ -n "$ALERT_WEBHOOK" ] && curl -s -m 8 -H 'Content-Type: application/json' -d "{\"text\":\"Dashboard slide WiFi TIDAK MERESPONS: $URL\"}" "$ALERT_WEBHOOK" >/dev/null
fi
exit 1
