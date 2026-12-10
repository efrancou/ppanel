# Parches al núcleo de ISPConfig

Cada cambio a un archivo que viene de upstream es un **parche registrado**. Esta es la única capa de ppanel que puede generar conflictos al actualizar, así que tiene que ser chica y estar bien documentada.

## Reglas

1. Antes de parchear, buscar un punto de extensión: tema, `plugin.d`, `menu.d`, `remote.d`, `js.d`, `limits.d`, `cron.d`, `conf-custom` o una extensión ISPConfig. El mapa está en [`../README.md`](../README.md).
2. Un parche por commit, con el mensaje `peymi-patch(Pn): …`, para poder rehacerlo o revertirlo de forma aislada.
3. Agregar la ruta a [`files.txt`](files.txt) y un apartado abajo.
4. Si el cambio sirve en general, proponerlo como MR a ISPConfig para que con el tiempo deje de hacer falta.

## Plantilla de apartado

```
### Pn — título corto
- Archivos: ruta/al/archivo.php
- Motivo: qué no se puede hacer sin tocar el núcleo
- Cambio: resumen (cuántas líneas, qué agrega)
- Upstream: no propuesto | MR !1234 | aceptado en 3.3.x (se puede quitar)
- Al sincronizar: qué revisar si hay conflicto
```

## Parches activos

### P0 — reglas de `.gitignore` de Peymi
- Archivos: `.gitignore`
- Motivo: ignorar la demo generada (`/ispconfig-ui-demo*`), `.DS_Store` y `__pycache__`. Esas rutas están en la raíz y git no permite otro `.gitignore` que las cubra.
- Cambio: un bloque agregado al final del archivo, marcado `# --- Peymi`.
- Upstream: no aplica.
- Al sincronizar: si hay conflicto, quedarse con lo de upstream y volver a pegar el bloque al final.

Previstos (ver el plan):

- **P1:** capa de idioma `lib/lang/custom/` en `interface/lib/app.inc.php` y `interface/lib/classes/tform_base.inc.php`.
- **P2:** `app_title` / `app_link` configurables en `install/tpl/config.inc.php.master`.
- **P3 (opcional):** que los recursos del tema vuelvan a `default` cuando falta un archivo.
