# ppanel: capa Peymi sobre ISPConfig

ppanel es ISPConfig 3 con una capa propia de Peymi: un tema, módulos y plugins. El objetivo es incorporar cada versión nueva de ISPConfig sin pelear con conflictos. La forma de lograrlo es **no tocar el núcleo**: lo de Peymi va en carpetas nuevas, que ISPConfig ya recorre y upstream nunca toca.

## Tres capas

| Capa | Dónde | Conflictos al actualizar |
|---|---|---|
| 1. Agregados (tema, módulos, plugins) | Rutas de [`OWNERSHIP.txt`](OWNERSHIP.txt) | No |
| 2. Configuración (logo, nombre, textos de login, dashlets) | `sys_ini` y la base de datos, mediante un script de provisión | No |
| 3. Parches al núcleo | [`patches/`](patches/README.md) | Sí; por eso son pocos y están registrados |

La CI (`.github/workflows/peymi.yml`) falla si un archivo de upstream cambia sin estar en `patches/files.txt`.

## Dónde va cada cosa

| Necesito… | Lo pongo en | Notas |
|---|---|---|
| Cambiar el aspecto | `interface/web/themes/peymi/` | Sólo las plantillas que cambian; el resto sale de `default`. Requiere `ispconfig_version`. Los recursos no tienen vuelta a `default`: las librerías van como symlink a `../default/assets/…`. |
| Cambiar la plantilla de un módulo | `themes/peymi/templates/<modulo>/<archivo>.htm` | Después correr `tools/template-drift.py --update`. |
| Un módulo nuevo | `interface/web/pm<nombre>/` con `lib/module.conf.php` | El nombre debe cumplir `^[a-z]{2,20}$`. Se habilita por usuario en `sys_user.modules`. |
| Reaccionar a altas, bajas o cambios | `interface/web/<modulo>/lib/plugin.d/peymi*.inc.php` | Eventos `<modulo>:<form>:on_after_insert`, etc. Se cachea por sesión: hay que volver a iniciar sesión. |
| Agregar entradas a un menú existente | `interface/web/<modulo>/lib/menu.d/peymi*.menu.php` | |
| Agregar funciones a la API remota | `interface/web/pm<nombre>/lib/classes/remote.d/` y `lib/remote.conf.php` | La clase se llama `remoting_<archivo>`. |
| Agregar límites de cliente | `interface/web/client/lib/limits.d/peymi*.php` | Ver `docs/extensions/extension_limits.md`. |
| Agregar dashlets | `interface/web/dashboard/dashlets/peymi*.php` | |
| Inyectar JS | `interface/web/js/js.d/peymi*.js` | No hay equivalente para CSS: va en el tema. |
| Tareas del servidor | `server/plugins-available/peymi_*_plugin.inc.php` | El instalador lo activa si `onInstall()` devuelve true. |
| Tareas programadas | `server/lib/classes/cron.d/9xx-peymi-*.inc.php` | |
| Plantillas de configuración del servidor | `server/conf-custom/` | |
| Empaquetar un módulo | `extensions/peymi-<nombre>/` | Extensión ISPConfig 3.3 con `install/file.list`, instalada con `--allow-unsigned`. `update.php` no reaplica el `file.list`: después de actualizar hay que reactivarla. |

`update.php` copia `interface/`, `server/` y `security/` encima de la instalación. Pisa los archivos del núcleo, pero no borra lo agregado.

## Ramas

- `upstream`: espejo exacto de ISPConfig. Nunca se edita a mano.
- `main`: ppanel = upstream + capa Peymi.
- `f*/…`: trabajo diario, siempre con PR a `main`.
- `sync/<versión>`: incorporación de una versión de upstream (la crea `tools/sync-upstream.sh`).

## Actualizar ISPConfig

```bash
peymi/tools/sync-upstream.sh 3.3.4
# o, si git.ispconfig.org bloquea a git (403 de Cloudflare), bajar el tar.gz del tag desde el navegador:
peymi/tools/sync-upstream.sh --tarball ~/Downloads/ispconfig3-3.3.4.tar.gz 3.3.4
```

El script actualiza `upstream`, hace el merge en `sync/<versión>`, corre los controles y deja el informe en `peymi/sync-reports/`. Después:

1. Si hay conflictos, sólo pueden estar en los parches: resolverlos con `patches/README.md`, hacer `git commit` y correr `sync-upstream.sh --checks <versión>`.
2. Si `template-drift` informa cambios, llevarlos al tema y correr `template-drift.py --update`.
3. Si cambió la versión mayor.menor, actualizar `themes/peymi/ispconfig_version`.
4. Hacer una prueba en una VM: instalación limpia, ppanel, `update.php`. El tema tiene que seguir activo y los módulos `pm*` visibles.
5. Abrir el PR `sync/<versión>` → `main`.

## Fase 0: anclaje inicial (pendiente)

El primer commit de `main` es una copia suelta de ISPConfig `3.3dev`, sin historial. Para que el merge funcione hay que anclarlo una vez:

1. Importar la versión base en la rama `upstream`, con `git fetch` o con el tarball (ver arriba).
2. Recrear `main` como `upstream` más los commits de la capa Peymi. Esto requiere un force-push a `main`.

## Herramientas

| Comando | Qué hace |
|---|---|
| `python3 peymi/tools/check-core-diff.py` | Lista los cambios al núcleo sin registrar |
| `python3 peymi/tools/template-drift.py [--diff\|--update]` | Detecta plantillas del tema cuyo original cambió |
| `bash peymi/tools/check-theme-version.sh` | Verifica `ispconfig_version` del tema |
| `peymi/tools/sync-upstream.sh` | Incorpora una versión de upstream |
| `python3 peymi/preview-tools/build_preview.py` | Genera el catálogo HTML sin conexión de todas las pantallas (`ispconfig-ui-demo/`, no se versiona) |

## Versiones

`<upstream>-peymi.<n>`, por ejemplo `3.3.4-peymi.12`. La versión actual está en [`VERSION`](VERSION). `n` sube según la escala del CLAUDE.md del workspace, y cada cambio se anota en `CHANGELOG-PEYMI.md`.
