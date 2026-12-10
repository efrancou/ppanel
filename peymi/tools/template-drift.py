#!/usr/bin/env python3
"""Detecta plantillas del tema peymi cuyo original de upstream cambió.

El tema reemplaza algunas plantillas de ISPConfig. En peymi/baseline.json se
guarda el blob de git de cada original tal como estaba cuando se adaptó. Si
upstream lo modifica, este script lo informa y muestra el diff de upstream para
llevar el cambio al tema.

Correspondencia de rutas (igual que tpl_ini.inc.php y tpl.inc.php::_fileSearch):
  themes/peymi/templates/<archivo>           -> themes/default/templates/<archivo>
  themes/peymi/templates/<modulo>/<archivo>  -> interface/web/<modulo>/templates/<archivo>

Uso:
  python3 peymi/tools/template-drift.py            # comprobar (sale 1 si hay deriva)
  python3 peymi/tools/template-drift.py --update   # registrar los originales actuales
  python3 peymi/tools/template-drift.py --diff     # además mostrar el diff de upstream
"""
from __future__ import annotations

import argparse
import json
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
THEME = 'interface/web/themes/peymi/templates'
BASELINE = ROOT / 'peymi/baseline.json'


def git(*args: str, check: bool = True) -> str:
    r = subprocess.run(['git', '-C', str(ROOT), *args], capture_output=True, text=True)
    if check and r.returncode:
        raise subprocess.CalledProcessError(r.returncode, args, r.stdout, r.stderr)
    return r.stdout


def blob(ref: str | None, path: str) -> str | None:
    """Blob de git del archivo: en el commit `ref`, o en el disco si ref es None."""
    if ref is None:
        return git('hash-object', '--', path).strip() if (ROOT / path).is_file() else None
    out = git('rev-parse', '--verify', '--quiet', f'{ref}:{path}', check=False).strip()
    return out or None


def original_for(rel: str) -> list[str]:
    parts = rel.split('/')
    cands = [f'interface/web/themes/default/templates/{rel}']
    if len(parts) == 2:
        cands.append(f'interface/web/{parts[0]}/templates/{parts[1]}')
    return cands


def overrides(ref: str | None) -> list[str]:
    if ref is None:
        base = ROOT / THEME
        return sorted(str(p.relative_to(base)) for p in base.rglob('*.htm*') if p.is_file()) if base.is_dir() else []
    out = git('ls-tree', '-r', '--name-only', ref, '--', THEME, check=False)
    return sorted(p[len(THEME) + 1:] for p in out.splitlines() if p.endswith(('.htm', '.html')))


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument('--ref', default=None, help='commit a revisar (por defecto: los archivos del disco)')
    ap.add_argument('--update', action='store_true', help='reescribir baseline.json con los originales actuales')
    ap.add_argument('--diff', action='store_true', help='mostrar el diff de upstream de cada plantilla con deriva')
    a = ap.parse_args()

    data = json.loads(BASELINE.read_text(encoding='utf-8')) if BASELINE.exists() else {}
    known: dict = data.get('templates', {})
    found = overrides(a.ref)

    if a.update:
        new = {}
        for rel in found:
            for cand in original_for(rel):
                b = blob(a.ref, cand)
                if b:
                    new[rel] = {'original': cand, 'blob': b}
                    break
        data = {'_doc': 'Generado por peymi/tools/template-drift.py --update. No editar a mano.',
                'commit': git('rev-parse', a.ref or 'HEAD').strip(), 'templates': new}
        BASELINE.write_text(json.dumps(data, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
        own = [r for r in found if r not in new]
        print(f'[template-drift] baseline actualizado: {len(new)} plantillas reemplazadas, {len(own)} propias.')
        return 0

    drift, unregistered, own = [], [], []
    for rel in found:
        cands = original_for(rel)
        current = next(((c, b) for c in cands if (b := blob(a.ref, c))), None)
        if rel not in known:
            (unregistered if current else own).append(rel)
            continue
        entry = known[rel]
        now = blob(a.ref, entry['original'])
        if now != entry['blob']:
            drift.append((rel, entry, now))

    print(f'[template-drift] {len(found)} plantillas en el tema · {len(own)} propias (sin original en upstream)')
    for rel in unregistered:
        print(f'  SIN REGISTRAR  {rel}  (corré --update después de adaptarla)')
    for rel, entry, now in drift:
        state = 'BORRADA EN UPSTREAM' if now is None else 'CAMBIÓ EN UPSTREAM'
        print(f'  {state}  {rel}  <- {entry["original"]}')
        if a.diff and now:
            print(git('diff', '--stat', '--patch', entry['blob'], now))
    if drift or unregistered:
        print('[template-drift] Llevá los cambios al tema y corré --update.')
        return 1
    print('[template-drift] OK')
    return 0


if __name__ == '__main__':
    sys.exit(main())
