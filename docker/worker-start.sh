#!/bin/sh
set -e

echo "[worker] starting schedule:work + queue:work..."

# Запускаем scheduler в фоне
php artisan schedule:work --verbose --no-interaction &
SCHEDULE_PID=$!

# Запускаем queue worker в фоне
php artisan queue:work \
  --queue=outbox,default \
  --tries=3 \
  --sleep=1 \
  --timeout=60 \
  --no-interaction \
  --verbose &
QUEUE_PID=$!

# Ждём любой процесс
wait $SCHEDULE_PID
wait $QUEUE_PID
