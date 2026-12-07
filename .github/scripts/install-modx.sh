#!/usr/bin/env bash
set -euo pipefail

# Usage: install-modx.sh <modx_root> <db_host> <db_name> <db_user> <db_pass> <http_host> <table_prefix>
# Installs MODX (2.x/3.x) using CLI setup config.

MODX_ROOT="${1:?MODX_ROOT required}"
DB_HOST="${2:-127.0.0.1}"
DB_NAME="${3:-modx}"
DB_USER="${4:-root}"
DB_PASS="${5:-root}"
HTTP_HOST="${6:-127.0.0.1:8080}"
TABLE_PREFIX="${7:-modx_}"

if [ ! -d "${MODX_ROOT}/setup" ]; then
  echo "MODX setup dir not found: ${MODX_ROOT}/setup" >&2
  exit 1
fi

cd "${MODX_ROOT}"

cat > setup/config.xml <<XML
<modx>
  <database_type>mysql</database_type>
  <database_server>${DB_HOST}</database_server>
  <database>${DB_NAME}</database>
  <database_user>${DB_USER}</database_user>
  <database_password>${DB_PASS}</database_password>
  <database_connection_charset>utf8mb4</database_connection_charset>
  <database_charset>utf8mb4</database_charset>
  <database_collation>utf8mb4_unicode_ci</database_collation>
  <table_prefix>${TABLE_PREFIX}</table_prefix>
  <https_port>443</https_port>
  <http_host>${HTTP_HOST}</http_host>
  <inplace>0</inplace>
  <unpacked>0</unpacked>
  <language>en</language>
  <cmsadmin>admin</cmsadmin>
  <cmspassword>AdminAdmin1</cmspassword>
  <cmsadminemail>admin@example.com</cmsadminemail>
  <core_path>${MODX_ROOT}/core/</core_path>
  <context_mgr_path>${MODX_ROOT}/manager/</context_mgr_path>
  <context_mgr_url>/manager/</context_mgr_url>
  <context_connectors_path>${MODX_ROOT}/connectors/</context_connectors_path>
  <context_connectors_url>/connectors/</context_connectors_url>
  <context_web_path>${MODX_ROOT}/</context_web_path>
  <context_web_url>/</context_web_url>
  <remove_setup_directory>0</remove_setup_directory>
</modx>
XML

# Keep XML parse-safe (no accidental leading spaces issues on some setups)
sed -i 's/^[[:space:]]*//' setup/config.xml

php setup/index.php --installmode=new --config="${MODX_ROOT}/setup/config.xml"
test -f core/config/config.inc.php

echo "MODX installed at ${MODX_ROOT}"
