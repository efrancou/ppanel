#!/usr/bin/env bash
# Comprueba que themes/peymi/ispconfig_version tenga la misma versión mayor.menor
# que ISPConfig. Si no coincide, ISPConfig vuelve al tema default sin avisar
# (functions.inc.php::theme_is_compatible).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
THEME_FILE="$ROOT/interface/web/themes/peymi/ispconfig_version"
MASTER="$ROOT/install/tpl/config.inc.php.master"

if [[ ! -d "$ROOT/interface/web/themes/peymi" ]]; then
  echo "[theme-version] El tema peymi todavía no existe; nada que comprobar."
  exit 0
fi
app="$(sed -nE "s/.*define\('ISPC_APP_VERSION', *'([^']+)'.*/\1/p" "$MASTER")"
[[ -f "$THEME_FILE" ]] || { echo "[theme-version] ERROR: falta $THEME_FILE (debería decir $app)"; exit 1; }
theme="$(tr -d '[:space:]' < "$THEME_FILE")"
mm() { [[ "$1" =~ ^([0-9]+\.[0-9]+) ]] && echo "${BASH_REMATCH[1]}"; }
if [[ "$(mm "$app")" != "$(mm "$theme")" ]]; then
  echo "[theme-version] ERROR: ISPConfig $app, tema peymi $theme. Actualizá ispconfig_version a $app."
  exit 1
fi
echo "[theme-version] OK (ISPConfig $app, tema $theme)"
