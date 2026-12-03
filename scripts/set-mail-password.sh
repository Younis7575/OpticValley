#!/usr/bin/env bash
# Sets the no-reply@opticvalley.co mailbox password on the live server and sends a test email.
# You type the password (hidden); it goes straight to the server's .env over SSH.
set -euo pipefail
SSH=(ssh -i ~/.ssh/opticvalley_deploy -p 65002 u142179808@147.93.101.249)
ENV_FILE=${ENV_FILE:-/home/u142179808/opticvalley/shared/.env}

read -rsp "Hostinger password for no-reply@opticvalley.co: " PW; echo
[ -n "$PW" ] || { echo "No password entered."; exit 1; }
read -rp "Send the test email to: " TO

# PHP reads the password from stdin and rewrites the MAIL_PASSWORD line.
PHP_SET='$f=$argv[1]; $pw=stream_get_contents(STDIN); $e=file_get_contents($f);
$line="MAIL_PASSWORD=\"".addcslashes($pw,"\"\\$")."\"";
$e=preg_match("/^MAIL_PASSWORD=.*$/m",$e)?preg_replace_callback("/^MAIL_PASSWORD=.*$/m",fn()=>$line,$e):rtrim($e).PHP_EOL.$line.PHP_EOL;
file_put_contents($f,$e); echo "Password saved.\n";'
printf '%s' "$PW" | "${SSH[@]}" "php -r $(printf '%q' "$PHP_SET") $(printf '%q' "$ENV_FILE") && cd ~/opticvalley/current && php artisan config:cache >/dev/null"

PHP_TEST='try { Illuminate\Support\Facades\Mail::raw("This is a test email from OpticValley. If you can read this, shop emails are working.", fn ($m) => $m->to(getenv("TO"))->subject("OpticValley test email")); echo "Test email sent.\n"; } catch (Throwable $e) { echo "FAILED: ".$e->getMessage()."\n"; }'
"${SSH[@]}" "cd ~/opticvalley/current && TO=$(printf '%q' "$TO") php artisan tinker --execute=$(printf '%q' "$PHP_TEST")"
