#!/bin/bash
# Grant argussl_main on all account databases (run on server via SSH).
set -euo pipefail
USER=argussl_main
for DB in argussl_anoteh argussl_cargo argussl_coin argussl_fleet argussl_service argussl_vsedetali argussl_water; do
  uapi Mysql set_privileges_on_database user="$USER" database="$DB" privileges='ALL PRIVILEGES' >/dev/null
  echo "OK $DB"
done