# Changelog de ppanel (capa Peymi)

Los cambios de ISPConfig están en `RELEASE.md`; acá sólo va lo de Peymi.

## 3.3dev-peymi.1 — 2026-12-09

- Estructura `peymi/`: `OWNERSHIP.txt`, registro de parches y `baseline.json` del tema.
- Herramientas: `check-core-diff.py`, `template-drift.py`, `check-theme-version.sh` y `sync-upstream.sh` (con modos `--tarball` y `--checks`).
- `preview-tools/` pasa a `peymi/preview-tools/`. La demo generada deja de versionarse.
- CI `peymi.yml`: php -l, cambios al núcleo, deriva de plantillas, versión del tema y catálogo de pantallas como artefacto.
