#!/usr/bin/env python3
"""Comprueba que ppanel no modifique el núcleo de ISPConfig sin registrarlo.

Compara HEAD con la última versión de upstream incorporada (merge-base con la
rama `upstream`). Todo archivo agregado, cambiado o borrado tiene que:
  - coincidir con una ruta de peymi/OWNERSHIP.txt (capa propia), o
  - figurar en peymi/patches/files.txt (parche registrado).

Uso:
  python3 peymi/tools/check-core-diff.py [--base upstream] [--head HEAD]

Sale con 0 si está todo en orden, 1 si hay cambios sin registrar y 2 si no
encuentra la rama base (por ejemplo, antes de crear la rama `upstream`).
"""
from __future__ import annotations

import argparse
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]


def git(*args: str) -> str:
    return subprocess.run(['git', '-C', str(ROOT), *args], check=True,
                          capture_output=True, text=True).stdout


def read_list(path: Path) -> list[str]:
    if not path.exists():
        return []
    lines = (l.strip() for l in path.read_text(encoding='utf-8').splitlines())
    return [l for l in lines if l and not l.startswith('#')]


def glob_to_regex(pattern: str) -> re.Pattern[str]:
    out, i = [], 0
    while i < len(pattern):
        if pattern.startswith('**', i):
            out.append('.*')
            i += 2
        elif pattern[i] == '*':
            out.append('[^/]*')
            i += 1
        elif pattern[i] == '?':
            out.append('[^/]')
            i += 1
        else:
            out.append(re.escape(pattern[i]))
            i += 1
    return re.compile('^' + ''.join(out) + '$')


def resolve_base(base: str) -> str | None:
    for ref in (base, f'origin/{base}'):
        try:
            return git('rev-parse', '--verify', '--quiet', f'{ref}^{{commit}}').strip()
        except subprocess.CalledProcessError:
            continue
    return None


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument('--base', default='upstream', help='rama o ref de upstream (por defecto: upstream)')
    ap.add_argument('--head', default='HEAD')
    a = ap.parse_args()

    base = resolve_base(a.base)
    if not base:
        print(f'[check-core-diff] No existe la rama base «{a.base}» (ni origin/{a.base}). '
              'Importá upstream primero (peymi/tools/sync-upstream.sh).', file=sys.stderr)
        return 2
    merge_base = git('merge-base', base, a.head).strip()

    owned = [glob_to_regex(p) for p in read_list(ROOT / 'peymi/OWNERSHIP.txt')]
    patched = set(read_list(ROOT / 'peymi/patches/files.txt'))

    changes = []
    for line in git('diff', '--name-status', '--no-renames', merge_base, a.head).splitlines():
        status, path = line.split('\t', 1)
        changes.append((status, path))

    unregistered, patches_used = [], set()
    for status, path in changes:
        if any(rx.match(path) for rx in owned):
            continue
        if path in patched:
            patches_used.add(path)
            continue
        unregistered.append((status, path))

    print(f'[check-core-diff] Base upstream: {merge_base[:12]} · {len(changes)} archivos distintos · '
          f'{len(patches_used)} parches registrados en uso')
    stale = sorted(patched - patches_used)
    if stale:
        print('[check-core-diff] Aviso: parches registrados que ya no difieren de upstream '
              '(se pueden quitar de files.txt):')
        for p in stale:
            print(f'  - {p}')
    if unregistered:
        print('[check-core-diff] ERROR: cambios al núcleo sin registrar:')
        for status, path in unregistered:
            print(f'  {status}  {path}')
        print('Movelos a un punto de extensión o registralos en peymi/patches/files.txt y README.md.')
        return 1
    print('[check-core-diff] OK')
    return 0


if __name__ == '__main__':
    sys.exit(main())
