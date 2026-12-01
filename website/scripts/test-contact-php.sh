#!/bin/bash
# Local test (needs php CLI): bash scripts/test-contact-php.sh
# Local test of contact.php with PHP's built-in server; mail() captured via sendmail_path.
set -e
SP=$(mktemp -d); mkdir -p $SP/docroot/api
cp "$(dirname "$0")/../public/api/contact.php" $SP/docroot/api/
cat > $SP/fake-sendmail.sh <<X
#!/bin/bash
cat >> $SP/mail.log; echo "=====" >> $SP/mail.log
X
chmod +x $SP/fake-sendmail.sh
(cd $SP/docroot && setsid php -d sendmail_path="$SP/fake-sendmail.sh" -d sys_temp_dir="$SP" -S 127.0.0.1:8099 < /dev/null > $SP/server.log 2>&1 & echo $! > $SP/pid)
sleep 1
U=http://127.0.0.1:8099/api/contact.php
NOW=$(($(date +%s%3N) - 60000))
good='{"name":"QA Tester","email":"qa@example.com","phone":"+91 98765 43210","channel":"youtube.com/@qa","content_type":"Educational","volume":"4","package":"monthly-4","details":"Line one\nLine two","started_at":"'$NOW'"}'
echo "GET:      $(curl -s -o /dev/null -w '%{http_code}' $U)"
echo "invalid:  $(curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"name":"x","email":"bad","phone":"12","started_at":"'$NOW'"}' $U)"
echo "honeypot: $(curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"company_website":"spam","name":"a"}' $U)"
echo "too fast: $(curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"name":"a","started_at":"'$(date +%s%3N)'"}' $U)"
echo "good:     $(curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' -d "$good" $U)"
echo "form-post redirect: $(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --data-urlencode name=Form --data-urlencode email=f@example.com --data-urlencode phone=+447700900123 --data-urlencode channel=x --data-urlencode content_type=Podcast --data-urlencode volume=1 --data-urlencode package=single --data-urlencode started_at=$NOW $U)"
for i in 1 2 3 4; do curl -s -o /dev/null -H 'Accept: application/json' -H 'Content-Type: application/json' -d "$good" $U; done
echo "rate limit 7th: $(curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' -d "$good" $U)"
echo "emails captured: $(grep -c '=====' $SP/mail.log)"
kill "$(cat $SP/pid)"; rm -rf "$SP"
