#!/usr/bin/env bash
# Azure App Service PHP Linux, single worker. The ZIP is read-only.
set -euo pipefail
root=/tmp/circle
mkdir -p "$root" /home/data/storage/{logs,app/private,framework/{views,sessions,cache/data}}
tail -n +2 /home/site/wwwroot/release.php | tar -xzf - -C "$root"
cd "$root"
mkdir -p bootstrap/cache
touch /home/data/circle.sqlite
php artisan migrate --force
if [ ! -e /home/data/venues-initialized ]; then
  php artisan db:seed --force --class=BandungSeeder
  touch /home/data/venues-initialized
fi
# F1 has few workers. Use the regular three-second location refresh instead of holding PHP connections open.
export CIRCLE_LIVE_STREAM=false
# Simpan identitas push di volume persisten App Service agar langganan tetap berlaku setelah rilis.
export CIRCLE_PUSH_FILE=/home/data/storage/app/private/circle-vapid.json
php artisan circle:push-setup
php artisan config:cache
php artisan view:cache

# Keep App Service's PHP-FPM address and platform diagnostics.
site=/etc/nginx/sites-available/default
sed -i 's@/home/site/wwwroot@/tmp/circle/public@g; s@client_max_body_size .*;@client_max_body_size 36m;@; /fastcgi_pass /a\        fastcgi_param HTTPS on;' "$site"
grep -q '/tmp/circle/public' "$site"
# Azure's default Nginx location only handles physical files. Forward application URLs to Laravel.
if grep -Eq '^[[:space:]]*location[[:space:]]+/[[:space:]]*\{' "$site"; then
    sed -i -E '/^[[:space:]]*location[[:space:]]+\/[[:space:]]*\{/,/^[[:space:]]*\}/ { /^[[:space:]]*try_files /d; }' "$site"
    sed -i -E '/^[[:space:]]*location[[:space:]]+\/[[:space:]]*\{/a\        try_files $uri $uri/ /index.php?$query_string;' "$site"
else
    sed -i '/^[[:space:]]*server[[:space:]]*{/a\    location / { try_files $uri $uri/ /index.php?$query_string; }' "$site"
fi
printf 'upload_max_filesize=31M\npost_max_size=36M\n' > public/.user.ini
nginx -t
service nginx reload
php artisan schedule:work >> /home/data/storage/logs/schedule.log 2>&1 &
