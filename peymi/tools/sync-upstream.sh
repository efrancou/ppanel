#!/usr/bin/env bash
# Incorpora una versión nueva de ISPConfig a ppanel.
#
#   peymi/tools/sync-upstream.sh <ref>                       # trae <ref> (tag o commit) del remoto «upstream»
#   peymi/tools/sync-upstream.sh --tarball <archivo> <etiqueta>   # importa un .tar.gz descargado a mano
#
# Pasos:
#   1. Actualiza la rama «upstream» (espejo exacto de ISPConfig; nunca se edita a mano).
#   2. Crea la rama sync/<etiqueta> desde main y hace merge de upstream.
#   3. Corre los controles (núcleo, deriva de plantillas, versión del tema, php -l).
#   4. Escribe el informe en peymi/sync-reports/<etiqueta>.md.
# No hace push: revisá el informe y abrí el PR.
#
# El modo --tarball existe porque git.ispconfig.org a veces responde 403 a
# clientes automáticos (desafío de Cloudflare). Bajá el tar.gz del tag desde el
# navegador e importalo así.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

die() { echo "[sync-upstream] $*" >&2; exit 1; }

[[ -z "$(git status --porcelain)" ]] || die "Hay cambios sin commitear. Guardalos antes de sincronizar."

MODE=fetch
if [[ "${1:-}" == "--tarball" ]]; then
  MODE=tarball
  TARBALL="${2:-}"; LABEL="${3:-}"
  [[ -f "$TARBALL" && -n "$LABEL" ]] || die "Uso: $0 --tarball <archivo.tar.gz> <etiqueta>"
  TARBALL="$(cd "$(dirname "$TARBALL")" && pwd)/$(basename "$TARBALL")"
else
  LABEL="${1:-}"
  [[ -n "$LABEL" ]] || die "Uso: $0 <tag|commit>  o  $0 --tarball <archivo> <etiqueta>"
fi
[[ "$LABEL" =~ ^[A-Za-z0-9._-]+$ ]] || die "Etiqueta inválida: $LABEL"

SYNC_BRANCH="sync/$LABEL"
git show-ref --verify --quiet "refs/heads/$SYNC_BRANCH" && die "Ya existe la rama $SYNC_BRANCH."

# ---------------------------------------------------------------- 1. rama upstream
if [[ "$MODE" == fetch ]]; then
  git remote get-url upstream >/dev/null 2>&1 || die "Falta el remoto «upstream» (git remote add upstream https://git.ispconfig.org/ispconfig/ispconfig3.git)."
  git fetch upstream --tags || die "No se pudo traer upstream. Probá con --tarball."
  TARGET="$(git rev-parse --verify "$LABEL^{commit}" 2>/dev/null || git rev-parse --verify "upstream/$LABEL^{commit}")"
  if git show-ref --verify --quiet refs/heads/upstream; then
    git merge-base --is-ancestor upstream "$TARGET" || die "$LABEL no desciende de la rama upstream actual. Revisalo a mano."
    git branch -f upstream "$TARGET"
  else
    git branch upstream "$TARGET"
  fi
else
  WT="$(mktemp -d)"
  trap 'git worktree remove --force "$WT" >/dev/null 2>&1 || true' EXIT
  if git show-ref --verify --quiet refs/heads/upstream; then
    git worktree add --quiet "$WT" upstream
  else
    git worktree add --quiet --detach "$WT"
    git -C "$WT" checkout --quiet --orphan upstream
  fi
  git -C "$WT" rm -rq --ignore-unmatch . 2>/dev/null || true
  find "$WT" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
  # El tar de GitLab trae una carpeta raíz (ispconfig3-<ref>/): se descarta.
  tar -xzf "$TARBALL" -C "$WT" --strip-components=1
  git -C "$WT" add -A
  git -C "$WT" commit --quiet -m "upstream: ISPConfig $LABEL (importado de tarball)" || die "El tarball no trae cambios respecto de la rama upstream."
  git -C "$WT" tag -f "upstream-$LABEL" >/dev/null
fi
echo "[sync-upstream] Rama upstream -> $(git rev-parse --short upstream)"
git merge-base main upstream >/dev/null || die "main y upstream no comparten historial. Primero hacé el anclaje inicial (peymi/README.md, «Fase 0»)."

# ---------------------------------------------------------------- 2. merge
git switch --quiet -c "$SYNC_BRANCH" main
MERGE_OK=1
git merge --no-ff --no-edit -m "sync: incorporar ISPConfig $LABEL" upstream || MERGE_OK=0

REPORT_DIR="peymi/sync-reports"; mkdir -p "$REPORT_DIR"
REPORT="$REPORT_DIR/$LABEL.md"
{
  echo "# Sincronización con ISPConfig $LABEL"
  echo
  echo "- Fecha: $(date +%F)"
  echo "- upstream: \`$(git rev-parse --short upstream)\`"
  echo "- Rama: \`$SYNC_BRANCH\`"
  echo
  if [[ $MERGE_OK == 0 ]]; then
    echo "## Conflictos"
    echo
    echo "El merge quedó a medias. Resolvé estos archivos, \`git commit\`, y volvé a correr los controles:"
    echo
    git diff --name-only --diff-filter=U | sed 's/^/- /'
  fi
} > "$REPORT"

if [[ $MERGE_OK == 0 ]]; then
  cat "$REPORT"
  die "Merge con conflictos (informe en $REPORT, sin commitear)."
fi

# ---------------------------------------------------------------- 3. controles
FAIL=0
run() { local title="$1"; shift; { echo; echo "## $title"; echo; echo '```'; } >> "$REPORT"
        if "$@" >> "$REPORT" 2>&1; then echo '```' >> "$REPORT"; else echo '```' >> "$REPORT"; echo "**Requiere atención.**" >> "$REPORT"; FAIL=1; fi; }

run "Cambios al núcleo" python3 -I peymi/tools/check-core-diff.py
run "Deriva de plantillas del tema" python3 -I peymi/tools/template-drift.py --diff
run "Versión del tema" bash peymi/tools/check-theme-version.sh
if command -v php >/dev/null; then
  run "php -l (archivos cambiados)" bash -c 'git diff --name-only --diff-filter=AM HEAD^1 HEAD -- "*.php" | while read -r f; do php -l "$f" >/dev/null || echo "ERROR $f"; done | (! grep .)'
fi

git add "$REPORT"
git commit --quiet -m "sync: informe de ISPConfig $LABEL"
echo "[sync-upstream] Informe: $REPORT"
[[ $FAIL == 0 ]] && echo "[sync-upstream] Todo en orden. Pusheá $SYNC_BRANCH y abrí el PR." \
                 || echo "[sync-upstream] Hay puntos a revisar en el informe antes del PR."
