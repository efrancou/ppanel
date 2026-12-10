#!/usr/bin/env python3
"""Build an offline, fictional ISPConfig UI preview from the supplied sources.

No PHP is executed. ISPConfig templates, translations and form definitions are
read as text. Run from any directory: python3 peymi/preview-tools/build_preview.py.
"""
from __future__ import annotations

import collections
import hashlib
import html
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import shutil
from urllib.parse import parse_qs, urlsplit, unquote
import zipfile

ROOT = Path(__file__).resolve().parents[2]  # peymi/preview-tools -> raíz del repo
WEB = ROOT / 'interface/web'
OUT = ROOT / 'ispconfig-ui-demo'
PAGES = OUT / 'pages'
TOOLS = Path(__file__).parent
E = lambda x: html.escape(str(x), quote=True)

MODULES = {
    'dashboard': ('Inicio', 'dashboard'), 'client': ('Clientes', 'client'),
    'sites': ('Sitios', 'sites'), 'mail': ('Correo', 'mail'),
    'dns': ('DNS', 'dns'), 'vm': ('Virtualización', 'vm'),
    'monitor': ('Monitor', 'monitor'), 'admin': ('Sistema', 'admin'),
    'tools': ('Herramientas', 'tools'), 'help': ('Ayuda', 'help'),
    'mailuser': ('Usuario de correo', 'mailuser'), 'login': ('Acceso', 'client'),
}
DOMAINS = ['nube-ejemplo.test', 'estudio-luna.test', 'tienda-aurora.test']
PEOPLE = ['Ana Torres', 'Bruno Ríos', 'Clara Méndez']
MAILS = ['contacto', 'ventas', 'soporte']
SERVERS = ['panel01.demo.test', 'mail01.demo.test', 'dns01.demo.test']


def read(p):
    return p.read_text(encoding='utf-8', errors='replace') if p.exists() else ''


def uncomment(s):
    # Preserve comment characters inside PHP string literals.
    return re.sub(r"('(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\")|/\*.*?\*/|//[^\n]*|#[^\n]*",
                  lambda m: m[1] or '', s, flags=re.S)


def unquote_php(s):
    if len(s) < 2 or s[0] not in "'\"":
        return s
    q, s = s[0], s[1:-1]
    s = s.replace('\\' + q, q).replace('\\\\', '\\')
    if q == '"':
        s = s.replace('\\n', '\n').replace('\\r', '\r').replace('\\t', '\t').replace('\\$', '$')
    return s


STR = r"(?:'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\")"


def balanced(s, start):
    """Return the content of a PHP parenthesis, respecting quoted strings."""
    depth, i, quote = 0, start, None
    while i < len(s):
        c = s[i]
        if quote:
            if c == '\\':
                i += 2
                continue
            if c == quote:
                quote = None
        elif c in "'\"":
            quote = c
        elif c == '(':
            depth += 1
        elif c == ')':
            depth -= 1
            if depth == 0:
                return s[start + 1:i], i + 1
        i += 1
    return s[start + 1:], len(s)


def direct_pairs(s):
    """Parse the immediate named properties of a PHP array, without evaluating it."""
    result = {}
    i = 0
    pair = re.compile(r'\s*,?\s*(' + STR + r'|\d+)\s*=>\s*')
    while i < len(s):
        m = pair.match(s, i)
        if not m:
            i += 1
            continue
        key = unquote_php(m[1])
        j = m.end()
        a = re.match(r'array\s*\(', s[j:])
        if a:
            content, end = balanced(s, j + a.end() - 1)
            result[key] = ('array', content)
            i = end
        else:
            val = re.match(STR, s[j:])
            if val:
                result[key] = ('scalar', unquote_php(val[0]))
                i = j + val.end()
            else:
                end = s.find(',', j)
                if end < 0:
                    end = len(s)
                result[key] = ('expr', s[j:end].strip())
                i = end + 1
    return result


def scalar(props, key, default=''):
    return props.get(key, ('', default))[1]


def wordbook(p):
    return {unquote_php(m[1]): unquote_php(m[2])
            for m in re.finditer(r'\$wb\[\s*(' + STR + r')\s*\]\s*=\s*(' + STR + r')\s*;', read(p))}


GLOBAL_LANG = wordbook(ROOT / 'interface/lib/lang/en.lng')
GLOBAL_LANG.update(wordbook(ROOT / 'interface/lib/lang/es.lng'))
GLOBAL_LANG.update({
    'btn_save_txt': 'Guardar', 'btn_cancel_txt': 'Cancelar', 'filter_txt': 'Filtrar',
    'delete_confirmation': '¿Eliminar este registro ficticio de la vista?',
    'toolsarea_head_txt': 'Herramientas', 'globalsearch_noresults_text_txt': 'No se encontraron registros',
    'of_txt': 'de', 'yes_txt': 'Sí', 'no_txt': 'No',
})


def language(mod, stem='', extra=''):
    d = dict(GLOBAL_LANG)
    base = WEB / mod / 'lib/lang'
    # Broad fallback, followed by the exact page/form wordbook.
    for lang in ['en', 'es']:
        for p in sorted(base.glob(f'{lang}_*.lng')):
            for k, v in wordbook(p).items():
                d.setdefault(k, v)
        d.update(wordbook(base / f'{lang}.lng'))
        for st in dict.fromkeys([stem, stem.removesuffix('_edit'), stem.removesuffix('_list'), extra]):
            if st:
                d.update(wordbook(base / f'{lang}_{st}.lng'))
    d.update({k: GLOBAL_LANG[k] for k in ['btn_save_txt', 'btn_cancel_txt', 'filter_txt', 'toolsarea_head_txt']})
    return d


def label(k, lang=None):
    fixed = {'$first_tab_title': 'Dominio', '$form_title': 'Sitio web',
             'web_vhost_domain': 'Sitio web', 'web_childdomain': 'Subdominio / alias',
             'Server Config': 'Configuración del servidor', 'system_config_title': 'Configuración del sistema',
             'Address': 'Datos de contacto', 'Limits': 'Límites', 'Info': 'Información',
             'Zone settings': 'Zona', 'Zone rendering': 'Zona renderizada',
             'Openvz virtual server': 'Servidor virtual OpenVZ', 'Openvz Template': 'Plantilla OpenVZ',
             'Openvz OS Template': 'Plantilla de sistema operativo', 'Openvz IP address': 'Dirección IP OpenVZ'}
    if k in fixed:
        return fixed[k]
    if k.startswith('$'):
        return 'Dominio' if 'tab' in k else 'Configuración'
    if '$childdomain_type' in k:
        return 'Dominio'
    if lang and k in lang:
        return lang[k]
    if k in GLOBAL_LANG:
        return GLOBAL_LANG[k]
    s = re.sub(r'(_txt|_head|_title)$', '', k)
    s = re.sub(r'[_-]+', ' ', s).strip()
    replacements = {'server id': 'Servidor', 'domain': 'Dominio', 'active': 'Habilitado',
                    'name': 'Nombre', 'password': 'Contraseña', 'username': 'Usuario',
                    'client': 'Cliente', 'email': 'Correo', 'quota': 'Cuota', 'title': 'Título',
                    'list head': 'Listado', 'list desc': '', 'records': 'Registros'}
    return replacements.get(s, s[:1].upper() + s[1:])


def slug(s):
    return re.sub(r'[^a-zA-Z0-9_-]+', '-', s).strip('-')


def page_key(p):
    rel = p.relative_to(WEB)
    mod = rel.parts[0]
    if 'dashlets' in rel.parts:
        return f'dashboard--dashlet-{p.stem}'
    return f'{mod}--{p.stem}'


SCREENS = {}
FORM_GROUPS = []
FIELDS = {}


def scan_forms():
    for p in sorted(WEB.glob('*/form/*.tform.php')):
        s = uncomment(read(p))
        mod, group = p.parts[-3], p.name.removesuffix('.tform.php')
        tabs = []
        title_m = re.search(r'\$form\[[\x27\"]title[\x27\"]\]\s*=\s*(' + STR + r')', s)
        group_title = unquote_php(title_m[1]) if title_m else group
        action_m = re.search(r'\$form\[[\x27\"]action[\x27\"]\]\s*=\s*(' + STR + r')', s)
        action = unquote_php(action_m[1]) if action_m else group + '_edit.php'
        pat = r'\$form\[[\x27\"]tabs[\x27\"]\]\[(' + STR + r')\]\s*=\s*array\s*\('
        for m in re.finditer(pat, s):
            block, _ = balanced(s, m.end() - 1)
            props = direct_pairs(block)
            template = scalar(props, 'template')
            if not template:
                continue
            tp = WEB / mod / template
            if not tp.exists() and tp.with_suffix('.html').exists():
                tp = tp.with_suffix('.html')
            if not tp.exists():
                continue
            key = page_key(tp)
            tab = {'key': key, 'tab': unquote_php(m[1]), 'title': scalar(props, 'title', unquote_php(m[1])),
                   'group': group, 'group_title': group_title, 'action': f'{mod}/{action}'}
            tabs.append(tab)
            FIELDS.setdefault(key, {})
            # All arrays with a formtype are fields, including conditional additions.
            for fm in re.finditer(r'(' + STR + r')\s*=>\s*array\s*\(', block):
                fb, _ = balanced(block, fm.end() - 1)
                fp = direct_pairs(fb)
                if 'formtype' in fp:
                    FIELDS[key][unquote_php(fm[1])] = fp
        if tabs:
            FORM_GROUPS.append({'module': mod, 'name': group, 'title': group_title,
                                'tabs': tabs, 'action': f'{mod}/{action}'})
    # Include fields attached to an existing tab outside its initial declaration.
    for p in sorted(WEB.glob('*/form/*.tform.php')):
        s = uncomment(read(p))
        mod, group = p.parts[-3], p.name.removesuffix('.tform.php')
        allfields = {}
        for m in re.finditer(r'(' + STR + r')\s*=>\s*array\s*\(', s):
            b, _ = balanced(s, m.end() - 1)
            fp = direct_pairs(b)
            if 'formtype' in fp:
                allfields[unquote_php(m[1])] = fp
        for g in FORM_GROUPS:
            if g['module'] == mod and g['name'] == group:
                for t in g['tabs']:
                    for k, v in allfields.items():
                        FIELDS[t['key']].setdefault(k, v)


def scan_screens():
    templates = sorted(p for p in WEB.glob('*/templates/*') if p.suffix in ('.htm', '.html'))
    templates += sorted((WEB / 'dashboard/dashlets/templates').glob('*.htm'))
    for p in templates:
        key, mod = page_key(p), p.relative_to(WEB).parts[0]
        st = p.stem
        lang = language(mod, st)
        title = lang.get('list_head_txt') if '_list' in st else None
        if not title:
            title = label(st, lang)
        SCREENS[key] = {'key': key, 'module': mod, 'title': title, 'source': str(p.relative_to(ROOT)),
                        'path': f'pages/{key}.html', 'template': p, 'lang': lang, 'stem': st,
                        'kind': 'Listado' if st.endswith('_list') else 'Pantalla', 'group': None,
                        'query': {}, 'route': f'{mod}/{st}.php'}
    for g in FORM_GROUPS:
        for t in g['tabs']:
            if t['key'] not in SCREENS:
                continue
            sc = SCREENS[t['key']]
            # Prefer the primary admin form when a template is shared.
            if sc['group'] and 'template' in g['name']:
                continue
            sc['group'] = g
            sc['tab'] = t
            sc['lang'] = language(sc['module'], sc['stem'], g['name'])
            gt = label(g['title'], sc['lang'])
            tt = label(t['title'], sc['lang'])
            sc['title'] = f'{gt} · {tt}' if gt != tt else gt
            sc['kind'] = 'Formulario'
            sc['route'] = g['action']
    return templates


NAV = collections.defaultdict(list)
START = {}
ROUTES = {}


def scan_nav():
    for p in sorted(WEB.glob('*/lib/module.conf.php')):
        s, mod = uncomment(read(p)), p.parts[-3]
        sm = re.search(r'\$module\[[\x27\"]startpage[\x27\"]\]\s*=\s*(' + STR + ')', s)
        START[mod] = unquote_php(sm[1]) if sm else f'{mod}/index.php'
        events = []
        for m in re.finditer(r'\$items\[\]\s*=\s*array\s*\(', s):
            b, _ = balanced(s, m.end() - 1)
            props = direct_pairs(b)
            title, link = scalar(props, 'title'), scalar(props, 'link')
            if title and link:
                events.append((m.start(), 'item', title, link))
        for m in re.finditer(r'\$module\[[\x27\"]nav[\x27\"]\]\[\]\s*=\s*array\s*\(', s):
            b, _ = balanced(s, m.end() - 1)
            events.append((m.start(), 'group', scalar(direct_pairs(b), 'title'), ''))
        pending = []
        for _, typ, title, link in sorted(events):
            if typ == 'item':
                pending.append({'title': label(title, language(mod)), 'route': link})
            elif pending:
                NAV[mod].append({'title': label(title, language(mod)), 'items': pending})
                pending = []
        if pending:
            NAV[mod].append({'title': MODULES[mod][0], 'items': pending})


def canonical(route):
    u = urlsplit(html.unescape(route).lstrip('/'))
    q = parse_qs(u.query, keep_blank_values=True)
    # id selects a fake row, not a different tool; these choose distinct views.
    keys = ['type', 'state', 'log', 'next_tab']
    args = [(k, q[k][0]) for k in keys if k in q]
    return u.path + ('?' + '&'.join(f'{k}={v}' for k, v in args) if args else '')


def map_routes():
    for sc in SCREENS.values():
        ROUTES[f"{sc['module']}/{sc['stem']}.php"] = sc['key']
    for g in FORM_GROUPS:
        ROUTES[g['action']] = g['tabs'][0]['key']
        for t in g['tabs']:
            ROUTES[g['action'] + '?next_tab=' + t['tab']] = t['key']
    for moddir in WEB.iterdir():
        if not moddir.is_dir() or moddir.name not in MODULES:
            continue
        for p in moddir.glob('*.php'):
            s = uncomment(read(p))
            candidates = re.findall(r'[\x27\"](?:templates/)?([a-zA-Z0-9_-]+\.htm[l]?)[\x27\"]', s)
            listfile = re.search(r'\$list_def_file\s*=\s*[\x27\"]([^\x27\"]+)', s)
            if listfile:
                candidates += re.findall(r'[\x27\"](?:templates/)?([a-zA-Z0-9_-]+\.htm[l]?)[\x27\"]',
                                          uncomment(read(moddir / listfile[1])))
            for name in candidates:
                key = f'{moddir.name}--{Path(name).stem}'
                if key in SCREENS:
                    ROUTES.setdefault(f'{moddir.name}/{p.name}', key)
                    break
            if listfile:
                ls = uncomment(read(moddir / listfile[1]))
                lm = re.search(r'\$liste\[[\x27\"]name[\x27\"]\]\s*=\s*(' + STR + r')', ls)
                if lm:
                    lk = f'{moddir.name}--{unquote_php(lm[1])}_list'
                    if lk in SCREENS:
                        ROUTES.setdefault(f'{moddir.name}/{p.name}', lk)
            lk = f'{moddir.name}--{p.stem}_list'
            if lk in SCREENS:
                ROUTES.setdefault(f'{moddir.name}/{p.name}', lk)
    fixes = {
        'monitor/log_list.php': 'monitor--syslog_list',
        'help/faq_sections_list.php': 'help--help_faq_sections_list',
        'help/faq_manage_questions_list.php': 'help--faq_manage_questions_list',
        'help/faq_list.php': 'help--help_faq_list',
        'sites/aps_availablepackages_list.php': 'sites--aps_packages_list',
        'sites/aps_installedpackages_list.php': 'sites--aps_instances_list',
        'mail/mail_user_stats.php': 'mail--mail_user_stats_list',
        'client/client_list.php': 'client--clients_list',
        'client/reseller_list.php': 'client--resellers_list',
        'login/login_as.php': 'dashboard--dashboard',
        # This source list still references an absent billing extension. Link its
        # preview to the message-template form that is present in this checkout.
        'billing/invoice_message_template_edit.php': 'client--message_template',
    }
    for route, key in fixes.items():
        if key in SCREENS:
            ROUTES[route] = key
    # Query-sensitive views: the same PHP endpoint represents different tools.
    for mod, groups in NAV.items():
        for group in groups:
            for item in group['items']:
                route = canonical(item['route'])
                if '?' not in route or route in ROUTES:
                    continue
                base = route.split('?')[0]
                if base not in ROUTES:
                    continue
                original = SCREENS[ROUTES[base]]
                new = dict(original)
                new['key'] = original['key'] + '--' + slug(route.split('?')[1])
                new['path'] = f"pages/{new['key']}.html"
                new['title'] = item['title']
                new['query'] = {k: v[0] for k, v in parse_qs(urlsplit(route).query).items()}
                new['route'] = route
                SCREENS[new['key']] = new
                ROUTES[route] = new['key']
    for g in list(FORM_GROUPS):
        if g['module'] != 'sites' or g['name'] not in ['web_vhost_domain', 'web_childdomain']:
            continue
        for variant in ['subdomain', 'aliasdomain']:
            vg = dict(g)
            vg['tabs'] = [dict(t, key=t['key'] + '--type-' + variant) for t in g['tabs']]
            title = ('Subdominio' if variant == 'subdomain' else 'Alias de dominio') + (' (Vhost)' if g['name'] == 'web_vhost_domain' else '')
            for oldtab, newtab in zip(g['tabs'], vg['tabs']):
                original = SCREENS[oldtab['key']]
                new = dict(original, key=newtab['key'], path=f'pages/{newtab["key"]}.html',
                           group=vg, tab=newtab, query={'type': variant},
                           title=title + ' · ' + label(oldtab['title'], original['lang']),
                           route=g['action'] + '?type=' + variant)
                SCREENS[new['key']] = new
                FIELDS[new['key']] = FIELDS.get(oldtab['key'], {})
                ROUTES[g['action'] + '?type=' + variant + '&next_tab=' + oldtab['tab']] = new['key']
            ROUTES[g['action'] + '?type=' + variant] = vg['tabs'][0]['key']
    # Package details contain several conditional tabs in a single template.
    pkg_key = 'sites--aps_packagedetails_show'
    if pkg_key in SCREENS:
        for tabname, title in [('details', 'Detalles'), ('screenshots', 'Capturas'),
                               ('changelog', 'Cambios'), ('settings', 'Requisitos')]:
            new = dict(SCREENS[pkg_key])
            new['key'] = pkg_key + '--tab-' + tabname
            new['path'] = f'pages/{new["key"]}.html'
            new['query'] = {'next_tab': tabname}
            new['title'] = 'Paquete APS · ' + title
            SCREENS[new['key']] = new
            ROUTES['sites/aps_packagedetails_show.php?next_tab=' + tabname] = new['key']


def resolve(route, module=''):
    route = html.unescape(route)
    route = re.sub(r'^\.\./', '', route)
    if '/' not in route.split('?')[0] and module:
        route = module + '/' + route
    c = canonical(route)
    return ROUTES.get(c) or ROUTES.get(c.split('?')[0])


def sample(k, sc, i=0):
    i %= 3
    domain, person, local, server = DOMAINS[i], PEOPLE[i], MAILS[i], SERVERS[i]
    st, mod = sc['stem'], sc['module']
    d = {
        'id': str(i + 1), 'domain_id': str(i + 1), 'client_id': str(i + 1),
        'server_id': server, 'server_name': server, 'client_server_id': server,
        'server_id_value': '1', 'client_group_id': f'{person} (c{i+1})',
        'client': person, 'client_name': person, 'company_name': ['Nube Ejemplo SRL', 'Estudio Luna', 'Tienda Aurora'][i],
        'contact_name': person, 'customer_no': f'CLI-00{i+1}', 'customer_no_template': 'CLI-[CUSTOMER_NO]',
        'name': person if mod in ('client', 'mail', 'mailuser') else domain,
        'username': f'cliente{i+1}', 'sys_userid': f'cliente{i+1}', 'sys_groupid': f'cliente{i+1}',
        'login': f'{local}@{domain}' if mod in ('mail', 'mailuser') else f'cliente{i+1}',
        'password': 'Demo-2026!Local', 'repeat_password': 'Demo-2026!Local', 'backup_password': 'Demo-2026!Local',
        'email': f'{local}@{domain}', 'email_local_part': local, 'email_domain': domain,
        'domain': domain, 'parent_domain_id': domain, 'origin': domain + '.',
        'ns': 'ns1.demo.test.', 'ns1': 'ns1.demo.test', 'ns2': 'ns2.demo.test',
        'mbox': 'hostmaster.' + domain + '.', 'serial': '2026120901', 'refresh': '3600',
        'retry': '600', 'expire': '1209600', 'minimum': '300', 'ttl': '3600', 'aux': '10',
        'data': f'192.0.2.{10+i}', 'ip_address': f'192.0.2.{10+i}', 'ip': f'192.0.2.{10+i}',
        'ip_address_id': f'192.0.2.{10+i}', 'ipv6_address': f'2001:db8::{10+i}',
        'netmask': '255.255.255.0', 'gateway': '192.0.2.1', 'hostname': server,
        'remote_access': 'n', 'remote_ips': '192.0.2.0/24', 'port': '8080',
        'quota': '2048', 'hard_quota': '10240', 'soft_quota': '8192', 'traffic_quota': '102400',
        'used': ['384 MB', '182 MB', '96 MB'][i], 'used_percentage': ['19', '9', '5'][i],
        'size': ['384 MB', '182 MB', '96 MB'][i], 'percentage': str(19 - i * 5),
        'progressbar': str(19 - i * 5), 'usage': str(3 + i), 'value': '25',
        'database_name': f'c{i+1}_app', 'database_user': f'c{i+1}_appuser',
        'database_password': 'Demo-2026!Local', 'database_type': 'mysql', 'database_charset': 'utf8mb4',
        'database_quota': '2048', 'document_root': f'/var/www/{domain}/web',
        'dir': f'/var/www/{domain}', 'directory': f'/var/www/{domain}/web',
        'path': f'/var/www/{domain}/web/privado', 'folder': '/privado',
        'parent_domain': domain, 'uid': f'web{i+1}', 'gid': f'client{i+1}',
        'system_user': f'web{i+1}', 'system_group': f'client{i+1}',
        'shell': '/bin/bash', 'chroot': 'jailkit', 'type': 'A' if mod == 'dns' else 'mysql',
        'php': 'php-fpm', 'php_fpm_use_socket': 'y', 'php_version': 'PHP 8.4',
        'fastcgi_php_version': 'PHP 8.4', 'server_type': 'nginx', 'webserver_type': 'nginx',
        'stats_type': 'goaccess', 'stats_user': 'admin', 'stats_password': 'Demo-2026!Local',
        'redirect_type': 'no', 'redirect_path': 'https://' + domain + '/',
        'ssl_country': 'AR', 'ssl_locality': 'Córdoba', 'ssl_state': 'Córdoba',
        'ssl_organisation': 'Nube Ejemplo SRL', 'ssl_organisation_unit': 'Sistemas',
        'ssl_domain': domain, 'ssl_action': '', 'ssl_request': 'Solicitud de certificado ficticia para ' + domain,
        'ssl_cert': 'Certificado de ejemplo. No es un certificado utilizable.',
        'ssl_bundle': 'Cadena de certificados de demostración.', 'ssl_key': 'Clave ficticia de demostración.',
        'ssl_dates': '09/12/2026 – 09/03/2027', 'ssl_letsencrypt': 'y',
        'backup_interval': 'daily', 'backup_copies': '7', 'backup_type': 'web', 'backup_format': 'tar_gzip',
        'backup_format_web': 'tar_gzip', 'backup_format_db': 'gzip',
        'backup_excludes': 'cache/*, tmp/*', 'filename': f'web{i+1}_2026-12-09.tar.gz',
        'date': '09/12/2026', 'tstamp': '09/12/2026 09:30', 'time': '09/12/2026 09:30',
        'last_access': '09/12/2026 08:45', 'last_backup': '09/12/2026 03:00',
        'autoresponder_subject': 'Gracias por tu mensaje',
        'autoresponder_text': 'Gracias por escribirnos. Estamos fuera de la oficina. Responderemos a nuestro regreso.',
        'autoresponder_start_date': '2026-12-09 09:00', 'autoresponder_end_date': '2026-12-20 18:00',
        'start_date': '2026-12-09', 'end_date': '2026-12-20',
        'source': f'info@{domain}', 'destination': f'{local}@{domain}', 'cc': f'archivo@{domain}',
        'sender_cc': f'auditoria@{domain}', 'policy': 'Normal', 'priority': '5',
        'subject': 'Consulta sobre la cuenta de hosting', 'message': 'Hola, quisiera revisar la configuración de mi dominio. Gracias.',
        'text': 'Configuración de demostración', 'description': 'Recurso ficticio para explorar ISPConfig',
        'transport': 'smtp:[mail01.demo.test]', 'forwarding': f'{local}@{domain}',
        'server': server, 'zone': domain, 'zone_id': domain, 'tcp_port': '22,80,443,8080',
        'udp_port': '53', 'tcp_port_open': '22,80,443,8080', 'udp_port_open': '53',
        'country': 'AR', 'city': 'Córdoba', 'street': 'Calle Ejemplo 123', 'zip': '5000',
        'telephone': '+54 351 555 0100', 'mobile': '+54 351 555 0101', 'language': 'es',
        'web_traffic': ['8.4 GB', '3.1 GB', '1.2 GB'][i], 'traffic': ['8.4 GB', '3.1 GB', '1.2 GB'][i],
        'this_month': '8.4 GB', 'last_month': '7.1 GB', 'this_year': '64.2 GB', 'last_year': '52.8 GB',
        'command': f'/usr/bin/php /var/www/{domain}/web/cron.php', 'run_min': '*/15',
        'run_hour': '*', 'run_mday': '*', 'run_month': '*', 'run_wday': '*',
        'url': f'https://{domain}', 'uri': f'https://{domain}', 'version': '3.3dev',
        'app_name': 'WordPress', 'package_name': 'WordPress', 'package_version': '6.7 (demo)',
        'title': 'Guía de configuración', 'answer': 'Este contenido ilustra la herramienta con datos ficticios.',
        'question': '¿Cómo configuro mi cuenta de correo?', 'section': 'Primeros pasos',
        'status': 'Activo', 'state': 'OK', 'level': 'INFO', 'action': 'Actualizar',
        'session_id': 'sesion-ficticia', 'csrf_id': 'demo', 'csrf_key': 'demo',
        '_csrf_id': 'demo', '_csrf_key': 'demo', 'app_title': 'ISPConfig', 'current_theme': 'default',
        'theme': 'default', 'welcome_user': 'Bienvenido, admin',
        'autoresponder_active': 'y', 'active': 'y', 'enabled': 'y', 'web_server': 'y',
        'mail_server': 'y', 'dns_server': 'y', 'db_server': 'y', 'file_server': 'y',
        'vserver_server': 'y', 'xmpp_server': 'y', 'uid_value': '5000', 'gid_value': '5000',
        'php_fpm_socket_dir': '/var/lib/php8.4-fpm', 'php_fpm_pool_dir': '/etc/php/8.4/fpm/pool.d',
        'php_fpm_init_script': 'php8.4-fpm', 'php_fastcgi_binary': '/usr/bin/php-cgi8.4',
        'php_fastcgi_ini_dir': '/etc/php/8.4/cgi', 'php_cli_binary': '/usr/bin/php8.4',
        'vhostdomain_type': sc.get('query', {}).get('type', 'domain'),
        'webdomain_type': sc.get('query', {}).get('type', 'subdomain'),
        'childdomain_type': sc.get('query', {}).get('type', 'subdomain'),
        'state_type': sc.get('query', {}).get('state', 'system'),
        'next_tab': sc.get('query', {}).get('next_tab', 'details'),
        'pkg_summary': 'Aplicación web de demostración', 'pkg_description': 'Ejemplo de un paquete instalable desde el catálogo APS.',
        'pkg_category': 'Gestión de contenidos', 'pkg_installed_size': '75 MB', 'pkg_languages': 'Español, English',
        'pkg_config_script': 'Configuración de ejemplo', 'pkg_requirements_php_extensions': 'mysqli, curl, gd, mbstring',
        'pkg_requirements_php_settings': 'memory_limit = 256M', 'pkg_requirements_db': 'MariaDB / MySQL',
        'pkg_requirements_database': 'MariaDB / MySQL (demostración)',
        'pkg_requirements_supported_php_versions': 'PHP 8.2 / 8.3 / 8.4 (ejemplo)',
        'PHPSettingName': ['memory_limit', 'upload_max_filesize', 'post_max_size'][i],
        'PHPSettingValue': ['256M', '64M', '64M'][i],
        'pkg_changelog': '1', 'pkg_screenshots': '1', 'pkg_icon': '../assets/theme/images/logo.png',
        'ChangelogVersion': 'Versión de demostración', 'ChangelogDescription': 'Ejemplo de notas de actualización del paquete.',
        'ScreenPath': '../assets/theme/images/logo.png', 'ca_issue': 'ca.demo.test',
        'message_txt': 'Operación ficticia completada. No se instaló ni modificó ningún servicio.',
        'next_link': 'admin/extension_install_list.php',
        'contact_firstname': ['Ana', 'Bruno', 'Clara'][i], 'contactname': person,
        'remote_username': 'integracion_demo', 'remote_userid': str(i+1),
        'internet': 'https://' + domain, 'countryiso': 'ar', 'added_by': 'admin',
        'vat_id': 'ID-FISCAL-DEMO', 'company_id': 'EMP-DEMO-001',
        'bank_account_owner': person, 'bank_account_number': 'CUENTA-FICTICIA-001',
        'bank_name': 'Banco de Ejemplo', 'bank_code': 'DEMO',
        'bank_account_iban': 'IBAN-FICTICIO', 'bank_account_swift': 'BIC-DEMO',
        'template_name': 'Hosting profesional', 'template_type': 'Cliente', 'circle_name': 'Clientes de ejemplo',
        'rulename': 'Clasificar consultas', 'rid': str(i+1), 'dbtable': 'web_domain',
        'web_folder': '/privado', 'soft': '8 GB', 'hard': '10 GB', 'total_used': '662 MB',
        'backup_size': '384 MB', 'filesize': '384 MB', 'expires': '09/03/2027',
        'veid': str(101+i), 'memory': '2048', 'diskspace': '20480', 'numproc': '512',
        'pkg_name': 'WordPress', 'pkg_version': '6.7 (demo)', 'pkg_release': '1',
        'pkg_license_name': 'GPL', 'pkg_license_content': 'Paquete de demostración. Su instalación se simula localmente.',
        'pkg_homepage': 'https://wordpress.demo.test', 'ScreenDescription': 'Publicación de sitios de ejemplo.',
        'selector': 'default', 'public_key': 'CLAVE-PUBLICA-FICTICIA-NO-UTILIZABLE',
        'label_chart_title': 'Actividad del servidor · datos ficticios',
        'loadchart_label': 'Carga', 'memchart_label': 'Memoria', 'rxchart_label': 'Tráfico recibido',
        'txchart_label': 'Tráfico enviado', 'monTransDate': 'Datos ficticios al ',
        'loadchart_data': '0.24', 'memchart_data': '2.1', 'rxchart_data': '120', 'txchart_data': '84',
        'count': str(i+1), '__ROWNUM__': str(i+1), 'typ': 'Usuario', 'key': 'demo',
        'hf_question': '¿Cómo configuro mi correo?', 'section_title': 'Primeros pasos',
        'sender': f'{local}@{domain}', 'recipient': f'soporte@{domain}',
        'ca_name': 'Proveedor DNS de ejemplo', 'ca_iodef': 'mailto:seguridad@' + domain,
        'validation_status': 'Validado (demo)', 'license': 'BSD / demostración',
        'repo_version': '3.3dev', 'sortprio': '1', 'source_ip': '192.0.2.10', 'destination_ip': '192.0.2.11',
        'ip_type': 'IPv4', 'virtualhost': 'y', 'passwort': 'Demo-2026!Local',
        'forward_in_lda': 'n', 'locked': 'n', 'canceled': 'n', 'app_theme': 'default',
        'postfix': 'y', 'xfer': '192.0.2.12', 'also_notify': '192.0.2.12', 'update_acl': '192.0.2.0/24',
        'dnssec_info': 'Datos DNSSEC ficticios para nube-ejemplo.test. No publicar.',
        'server_config_hint': 'Configuración ficticia de panel01.demo.test',
        'website_basedir': '/var/www', 'website_path': '/var/www/clients/client[client_id]/web[website_id]',
        'website_symlinks': '/var/www/[website_domain]', 'vhost_conf_dir': '/etc/apache2/sites-available',
        'vhost_conf_enabled_dir': '/etc/apache2/sites-enabled',
        'nginx_vhost_conf_dir': '/etc/nginx/sites-available', 'nginx_vhost_conf_enabled_dir': '/etc/nginx/sites-enabled',
        'apache_init_script': 'apache2', 'user': 'www-data', 'group': 'www-data',
        'nginx_user': 'www-data', 'nginx_group': 'www-data', 'htaccess_allow_override': 'All',
        'snippet': 'location / {\n    try_files $uri $uri/ /index.php?$args;\n}',
        'custom_php_ini': 'memory_limit = 256M\nupload_max_filesize = 64M\npost_max_size = 64M',
    }
    if mod == 'client' and k == 'state':
        return 'Córdoba'
    if mod == 'login' and k == 'username':
        return 'admin'
    if mod == 'sites' and k == 'domain' and sc.get('query', {}).get('type') in ['subdomain', 'aliasdomain']:
        return ('blog.' + domain if sc['query']['type'] == 'subdomain'
                else ['nube-alias.test', 'luna-alias.test', 'aurora-alias.test'][i])
    if k in ['type', 'type_lowercase'] and mod == 'dns':
        record = re.search(r'dns_([a-z0-9]+)_edit', st)
        rt = record[1] if record else 'a'
        return rt if k == 'type_lowercase' else rt.upper()
    if k == 'data' and mod == 'dns':
        record = re.search(r'dns_([a-z0-9]+)_edit', st)
        rt = record[1] if record else 'a'
        return {'aaaa': '2001:db8::10', 'cname': domain+'.', 'dname': domain+'.',
                'mx': 'mail.'+domain+'.', 'ns': 'ns1.demo.test.', 'txt': 'v=spf1 mx -all',
                'spf': 'v=spf1 mx -all', 'dmarc': 'v=DMARC1; p=quarantine; rua=mailto:dmarc@'+domain,
                'caa': '0 issue "ca.demo.test"', 'ptr': domain+'.',
                'srv': '10 5 443 service.'+domain+'.'}.get(rt, d['data'])
    if k in d:
        return d[k]
    field = FIELDS.get(sc['key'].split('--type-')[0], {}).get(k, {})
    default = field.get('default')
    if default and default[0] == 'scalar' and default[1] and not default[1].startswith('$'):
        return default[1]
    if k.startswith('search_') or k in ('msg', 'error', 'warning', 'info', 'config_error_msg', 'list_desc_txt'):
        return ''
    if k.endswith('_txt') or k.startswith(('monTrans', 'tooltip_')):
        return label(k, sc['lang'])
    if 'traffic' in k or k.endswith('_bytes'):
        return '8.4 GB'
    if k.startswith('limit_'):
        return '25'
    if 'quota' in k:
        return '2048'
    if 'password' in k:
        return 'Demo-2026!Local'
    if 'domain' in k and not any(w in k for w in ['option', 'is_', 'show_']):
        return domain
    if k.endswith('_id'):
        return str(i + 1)
    if 'email' in k or k.endswith('_address'):
        return f'{local}@{domain}'
    if k.startswith(('disable', 'canceled', 'locked')):
        return 'n'
    if k.endswith(('_dir', '_path', '_binary', '_script', '_directory')):
        return ''
    if any(k.startswith(x) for x in ['active', 'allow_', 'enable_', 'use_']):
        return 'y'
    if re.search(r'(^|_)ports?($|_)', k):
        return '8080'
    if 'date' in k or 'stamp' in k:
        return '2026-12-09'
    if k.startswith(('show_', 'has_', 'is_')):
        return '1'
    return ''


def field_options(k, sc):
    original_k = k
    k = k.removeprefix('search_')
    f = FIELDS.get(sc['key'].split('--type-')[0], {}).get(k, {})
    props = f.get('value')
    choices = []
    if props and props[0] == 'array':
        for v, (_, text) in direct_pairs(props[1]).items():
            if text and not text.startswith('$'):
                choices.append((v, label(text, sc['lang'])))
    if not choices:
        if k in ['server_php_id', 'fastcgi_php_version', 'php_version', 'php']:
            choices = [('8.4', 'PHP 8.4'), ('8.3', 'PHP 8.3'), ('8.2', 'PHP 8.2')]
        elif k == 'web_php_options':
            choices = [('1', 'PHP estándar'), ('2', 'PHP con OPcache'), ('3', 'PHP para desarrollo')]
        elif k in ['web_server', 'web_server_id', 'server_id', 'server_id_disabled', 'client_server_id', 'default_webserver', 'default_mailserver', 'default_dnsserver'] or 'server' in k:
            choices = list(enumerate(SERVERS, 1))
        elif k in ['client_group_id', 'client_id', 'sys_groupid', 'sys_userid', 'groupid', 'parent_client_id']:
            choices = list(enumerate(PEOPLE, 1))
        elif k in ['subdomain', 'auto_subdomain']:
            choices = [('', 'Ninguno'), ('www', 'www.'), ('*', '*. (comodín)')]
        elif 'domain' in k or k in ['origin', 'zone', 'zone_id', 'email_domain']:
            choices = list(enumerate(DOMAINS, 1))
        elif k.startswith('ipv6'):
            choices = [(f'2001:db8::{10+i}', f'2001:db8::{10+i}') for i in range(3)]
        elif k in ['ip_address', 'ip_address_id', 'ip', 'ip_type']:
            choices = [(f'192.0.2.{10+i}', f'192.0.2.{10+i}') for i in range(3)]
        elif 'directive' in k or 'snippet' in k:
            choices = [('', 'Ninguno'), ('1', 'Configuración estándar'), ('2', 'WordPress (ejemplo)')]
        elif 'php' in k:
            choices = [('8.4', 'PHP 8.4'), ('8.3', 'PHP 8.3'), ('8.2', 'PHP 8.2')]
        elif 'policy' in k:
            choices = [('0', 'Heredar del dominio'), ('1', 'Normal'), ('2', 'Permisivo'), ('3', 'Estricto')]
        elif k == 'country':
            choices = [('AR', 'Argentina'), ('ES', 'España'), ('UY', 'Uruguay')]
        elif k in ['language', 'lang']:
            choices = [('es', 'Español'), ('en', 'English')]
        elif 'database' in k:
            choices = [('c1_app', 'c1_app'), ('c2_app', 'c2_app'), ('c3_app', 'c3_app')]
        elif k in ['refresh', 'refreshinterval']:
            choices = [('0', 'Sin actualización automática'), ('60', '1 minuto'), ('300', '5 minutos')]
        elif 'backup_copies' in k:
            choices = [(str(i), str(i)) for i in [1, 3, 7, 14]]
        elif k == 'type' and sc['module'] == 'dns':
            choices = [(t, t) for t in ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'CAA', 'SRV']]
        elif k in ['template_id', 'template', 'master_template_id']:
            choices = [('1', 'Hosting inicial'), ('2', 'Hosting profesional'), ('3', 'Hosting empresa')]
        elif k in ['app_theme', 'theme']:
            choices = [('default', 'Default · tema original')]
        elif k == 'startmodule':
            choices = [(m, v[0]) for m, v in MODULES.items() if m not in ['login','mailuser']]
        elif k == 'otp_type':
            choices = [('none', 'Deshabilitado'), ('email', 'Código por correo'), ('totp', 'Aplicación TOTP')]
        else:
            choices = [('y', 'Sí'), ('n', 'No')]
    if original_k.startswith('search_'):
        choices.insert(0, ('', 'Todos'))
    selected = '' if original_k.startswith('search_') else sample(k, sc)
    values = {str(v) for v, _ in choices}
    if selected not in values:
        selected = str(choices[0][0])
    return ''.join(f'<option value="{E(v)}"{" selected" if str(v) == selected else ""}>{E(t)}</option>' for v, t in choices)


TAG = re.compile(r'<(/?tmpl_\w+)\b([^>]*?)(?:>|\})|\{(/?tmpl_\w+)\b([^}]*?)\}', re.I | re.S)


def attrs(s):
    return {m[1].lower(): m[3] for m in re.finditer(r'([\w-]+)\s*=\s*([\x27\"])(.*?)\2', s, re.S)}


def parse_template(s):
    # Parse ISPConfig's two equivalent tag syntaxes into a small inert AST.
    root, stack, pos = [], [], 0
    current = root
    for m in TAG.finditer(s):
        current.append(('text', s[pos:m.start()]))
        name, arg = (m[1], m[2]) if m[1] else (m[3], m[4])
        name = name.lower()
        # A few upstream fragments spell the branch separator </tmpl_else>.
        # It still starts the alternative branch; it does not close the if.
        if name in ['/tmpl_else', '/tmpl_elseif']:
            name = name[1:]
        a = attrs(arg)
        if name in ['tmpl_if', 'tmpl_unless', 'tmpl_loop']:
            node = {'type': name, 'attrs': a, 'branches': [(a, [])]}
            current.append(('block', node))
            stack.append((current, node))
            current = node['branches'][0][1]
        elif name in ['tmpl_else', 'tmpl_elseif']:
            if stack:
                node = stack[-1][1]
                b = []
                node['branches'].append((a if name == 'tmpl_elseif' else None, b))
                current = b
        elif name.startswith('/tmpl_'):
            if stack:
                current, _ = stack.pop()
        else:
            current.append((name, a))
        pos = m.end()
    current.append(('text', s[pos:]))
    return root


def truth(k, sc, ctx):
    if k in ctx:
        return ctx[k]
    if k == 'edit_record':
        return '1' if sc['stem'] == 'system_config_dns_ca_edit' else ''
    false = {'error', 'warning', 'info', 'msg', 'show_info_msg', 'config_error_msg', 'missing_utils',
             'warn_inactive', 'edit_disabled', 'is_reseller', 'is_client', 'is_nologin', 'domain_option',
             'only_one_server', 'locked', 'readonly', 'readonly_from_template', 'is_mirror', 'mirror',
             'disabled', 'no_permissions', 'no_records', 'no_results', 'error_msg', 'demo_mode',
             'datalog_changes_count', 'is_new', 'new_record', 'is_new_record', 'read_only',
             'mailbox_show_last_access', 'show_delete_on_forms', 'use_otp', 'otp_enabled', 'is_mailuser'}
    if k in false or k.endswith('_error'):
        return ''
    if k in ['is_admin', 'id', 'records', 'rows', 'show_dnssec', 'show_aps_menu', 'loadchart_data',
             'ssl_available', 'backup_available', 'enable_custom_login']:
        return '1'
    if k.endswith('_found') or k.startswith(('is_', 'show_', 'has_', 'enable_', 'display_', 'limit_')):
        return 'y'
    return sample(k, sc, ctx.get('_row', 0))


def condition(a, sc, ctx):
    v = str(truth(a.get('name', ''), sc, ctx))
    if 'value' not in a:
        return v not in ('', '0', 'False', 'None', 'n')
    w, op = a['value'], a.get('op', '==')
    if op in ['==', 'eq', '=']:
        return v == w
    if op in ['!=', 'ne', '<>']:
        return v != w
    try:
        a1, b1 = float(v), float(w)
    except ValueError:
        a1, b1 = v, w
    return {'>': lambda: a1 > b1, '<': lambda: a1 < b1,
            '>=': lambda: a1 >= b1, '<=': lambda: a1 <= b1}.get(op, lambda: True)()


RENDERING = set()


def render_var(k, sc, ctx):
    if k in ctx:
        return str(ctx[k])
    if k == 'search_limit':
        return '<select class="form-control" name="page-size" aria-label="Registros por página"><option>10</option><option>25</option><option>50</option></select>'
    if k == 'paging':
        return '<div class="demo-paging">1–3 de 3 registros ficticios <span class="pull-right">Página 1 de 1</span></div>'
    if k == 'dns_records':
        return render_screen_fragment('dns--dns_a_list')
    if k == 'backup_records':
        return render_screen_fragment('mail--mail_user_backup_list' if sc['module'] == 'mail' else 'sites--web_backup_list')
    if k == 'state_data':
        return state_table()
    if k == 'output':
        return monitor_output(sc)
    if k == 'log_data':
        return monitor_output(dict(sc, stem='show_log'))
    if k in ['used_logo', 'default_logo']:
        return '<img src="../assets/theme/images/logo.png" width="200" height="65" alt="Logo ISPConfig default">'
    if k == 'dashlets':
        return render_screen_fragment('dashboard--dashlet-quota')
    if k == 'remote_functions':
        funcs = []
        for p in sorted((ROOT / 'interface/lib/classes/remote.d').glob('*.inc.php')):
            names = re.findall(r'public\s+function\s+([a-z][a-z0-9_]+)\s*\(', read(p))
            names = [n for n in names if not n.startswith('_')]
            if names:
                funcs.append('<details><summary>' + E(p.name.removesuffix('.inc.php')) + f' · {len(names)} funciones</summary>' + ''.join(f'<label class="demo-api-function"><input type="checkbox" name="remote_functions[]" value="{E(n)}"> {E(n)}</label>' for n in names) + '</details>')
        return ''.join(funcs)
    if k == 'message_variables':
        return '<code>{contact_name}</code>, <code>{company_name}</code>, <code>{domain}</code>'
    if k in ['template_additional_list', 'tpl_add_select']:
        return '<select class="form-control" name="template_additional"><option>Sin plantilla adicional</option><option>Correo profesional</option></select>'
    if k == 'dns_ca_list':
        return render_screen_fragment('admin--system_config_dns_ca_list')
    if k == 'dns_ca':
        return '<p><a class="btn btn-default formbutton-success" href="admin--system_config_dns_ca_edit.html">Añadir autoridad de certificación</a></p>'
    if k == 'field_txt' and sc['module'] == 'dashboard':
        return ['Sitios web', 'Casillas de correo', 'Bases de datos'][ctx.get('_row', 0) % 3]
    if k in ['monit_url', 'munin_url']:
        return ''
    if k == 'login_form':
        return ''
    if k == 'app_version':
        return '3.3dev'
    if k == 'list_head_txt':
        return E(sc['title'])
    if k == 'list_desc_txt':
        return ''
    if k == 'welcome_user':
        return 'Bienvenido, admin'
    if k.startswith('monTrans'):
        return E(sample(k, sc, ctx.get('_row', 0)))
    if k == 'message_txt' and sc['stem'] == 'extension_msg':
        return E(sample(k, sc))
    if k.endswith('_txt') or k.startswith('tooltip_') or k in sc['lang']:
        text = E(label(k, sc['lang']))
        return re.sub(r'&lt;br\s*/?&gt;', '<br>', text, flags=re.I)
    row = ctx.get('_row', None)
    if k == 'active' and row is not None:
        return '<span class="glyphicon glyphicon-ok text-success" aria-label="Habilitado"></span>'
    f = FIELDS.get(sc['key'], {}).get(k, {})
    ft = scalar(f, 'formtype').upper()
    if row is None and ft in ['CHECKBOX', 'RADIO', 'CHECKBOXARRAY']:
        if ft == 'CHECKBOX':
            checked = sample(k, sc) not in ('n', '0', '') or k in ['active', 'ssl', 'ssl_letsencrypt']
            return f'<input type="checkbox" id="{E(k)}" name="{E(k)}" value="y"{" checked" if checked else ""} aria-label="{E(label(k+"_txt", sc["lang"]))}">'
        choices = direct_pairs(scalar(f, 'value'))
        if not choices:
            choices = {'y': ('scalar', 'Sí'), 'n': ('scalar', 'No')}
        return ' '.join(f'<label class="checkbox-inline"><input type="{"radio" if ft == "RADIO" else "checkbox"}" name="{E(k)}" value="{E(v)}"{" checked" if n == 0 else ""}> {E(label(t[1], sc["lang"]))}</label>' for n, (v, t) in enumerate(choices.items()))
    if k in ['web_server', 'mail_server', 'dns_server', 'db_server', 'file_server', 'vserver_server', 'xmpp_server'] and row is not None:
        return '<span class="glyphicon glyphicon-ok text-success" aria-label="Habilitado"></span>'
    return E(sample(k, sc, row or 0))


def render_nodes(nodes, sc, ctx=None):
    ctx = ctx or {}
    out = []
    for typ, arg in nodes:
        if typ == 'text':
            out.append(arg)
        elif typ == 'tmpl_var':
            out.append(render_var(arg.get('name', ''), sc, ctx))
        elif typ == 'block':
            bt, a = arg['type'], arg['attrs']
            if bt == 'tmpl_loop':
                name = a.get('name', '')
                count = 3
                if name == 'modules':
                    for mod in ['client', 'sites', 'mail', 'dns', 'monitor', 'admin', 'vm', 'tools', 'help']:
                        c = dict(ctx, modules_name=mod, modules_title=E(MODULES[mod][0]), modules_icon='icon icon-' + MODULES[mod][1])
                        out.append(render_nodes(arg['branches'][0][1], sc, c))
                    continue
                if name in ['error', 'warning', 'info', 'datalog_changes', 'js_d_includes']:
                    count = 0
                if name in ['mail_addresses']:
                    count = 1
                for i in range(count):
                    c = dict(ctx, _row=i, __FIRST__=str(int(i == 0)), __LAST__=str(int(i == count-1)),
                             __EVEN__=str(int(i % 2 == 0)), __ODD__=str(int(i % 2 == 1)))
                    out.append(render_nodes(arg['branches'][0][1], sc, c))
            else:
                for n, (test, branch) in enumerate(arg['branches']):
                    good = test is None or condition(test, sc, ctx)
                    if n == 0 and bt == 'tmpl_unless':
                        good = not good
                    if good:
                        out.append(render_nodes(branch, sc, ctx))
                        break
    return ''.join(out)


def prep_template(s, sc):
    # Dynamic scripts depend on PHP endpoints. Offline interactions are provided
    # by demo.js instead; no upstream script or event handler is executed.
    s = re.sub(r'<script\b[^>]*>.*?</script\s*>', '', s, flags=re.I | re.S)
    s = re.sub(r'<\?php.*?\?>', '', s, flags=re.S)
    # Escape literal comparisons so the template-token lexer has a clear end.
    s = re.sub(r'(op\s*=\s*[\x27\"])([<>])([=]?[\x27\"])',
               lambda m: m[1] + ('&gt;' if m[2] == '>' else '&lt;') + m[3], s)
    # Selects are generated as options, not untyped string substitutions.
    def select_repl(m):
        opening, inside = m[1], m[2]
        if re.fullmatch(r'\s*(?:\{tmpl_var\b[^}]*\}|<tmpl_var\b[^>]*>)\s*', inside):
            v = re.search(r'name\s*=\s*[\x27\"]([^\x27\"]+)', inside)
            if v:
                return opening + field_options(v[1], sc) + '</select>'
        return m[0]
    s = re.sub(r'(<select\b[^>]*>)(.*?)</select>', select_repl, s, flags=re.S | re.I)
    return s


def state_table():
    return '<div class="table-wrapper"><table class="table"><thead class="dark"><tr><th>Servidor</th><th>Estado</th><th>Servicios</th><th>Carga</th><th>Disco</th></tr></thead><tbody>' + ''.join(
        f'<tr><td>{E(s)}</td><td><span class="text-success">OK</span></td><td>{["Web, FTP, base de datos", "Correo, antispam", "DNS"][i]}</td><td>{["0.24", "0.12", "0.06"][i]}</td><td>{["28%", "19%", "8%"][i]}</td></tr>' for i, s in enumerate(SERVERS)) + '</tbody></table></div>'


def simple_table(head, rows):
    return '<div class="table-wrapper"><table class="table"><thead class="dark"><tr>' + ''.join(f'<th>{E(h)}</th>' for h in head) + '</tr></thead><tbody>' + ''.join('<tr>' + ''.join(f'<td>{E(v)}</td>' for v in row) + '</tr>' for row in rows) + '</tbody></table></div>'


def monitor_output(sc):
    typ = sc.get('query', {}).get('type', 'services')
    tables = {
        'services': (['Servicio', 'Estado', 'Puerto'], [['NGINX', 'En ejecución', '80 / 443'], ['MariaDB', 'En ejecución', '3306'], ['Postfix', 'En ejecución', '25 / 465 / 587'], ['Dovecot', 'En ejecución', '143 / 993'], ['BIND', 'En ejecución', '53'], ['Pure-FTPd', 'En ejecución', '21'], ['Rspamd', 'En ejecución', '11334']]),
        'cpu_info': (['Propiedad', 'Valor'], [['Modelo', 'CPU virtual de demostración'], ['Núcleos', '4'], ['Frecuencia', '2.60 GHz'], ['Arquitectura', 'x86_64']]),
        'disk_usage': (['Sistema de archivos', 'Tamaño', 'Usado', 'Disponible', 'Uso', 'Montaje'], [['/dev/vda1', '120 GB', '33.6 GB', '86.4 GB', '28%', '/'], ['/dev/vdb1', '500 GB', '95 GB', '405 GB', '19%', '/var/vmail']]),
        'database_size': (['Base de datos', 'Tamaño'], [['c1_app', '184 MB'], ['c2_app', '62 MB'], ['c3_app', '28 MB'], ['dbispconfig', '19 MB']]),
        'mem_usage': (['Memoria', 'Total', 'Usada', 'Libre'], [['RAM', '8 GB', '2.1 GB', '5.9 GB'], ['Swap', '2 GB', '0 GB', '2 GB']]),
        'server_load': (['Intervalo', 'Carga'], [['1 minuto', '0.24'], ['5 minutos', '0.18'], ['15 minutos', '0.16']]),
        'system_update': (['Componente', 'Estado'], [['Sistema operativo', 'Debian (demostración)'], ['Actualizaciones', '2 paquetes ficticios disponibles'], ['ISPConfig', '3.3dev · copia local']]),
        'raid_state': (['Array', 'Nivel', 'Estado'], [['/dev/md0', 'RAID 1', 'Óptimo [UU]']]),
        'mailq': (['ID', 'Remitente', 'Destino', 'Estado'], [['DEMO001', 'contacto@nube-ejemplo.test', 'ventas@estudio-luna.test', 'En cola (simulado)']]),
        'openvz_beancounter': (['Recurso', 'Uso', 'Límite', 'Fallos'], [['numproc', '42', '512', '0'], ['numtcpsock', '18', '2048', '0'], ['privvmpages', '16384', '524288', '0']]),
        'iptables': (['Cadena', 'Protocolo', 'Puerto', 'Acción'], [['INPUT', 'TCP', '22', 'ACCEPT'], ['INPUT', 'TCP', '80,443,8080', 'ACCEPT'], ['INPUT', 'UDP', '53', 'ACCEPT']]),
        'fail2ban': (['Jail', 'Bloqueos actuales', 'Total'], [['sshd', '0', '8'], ['postfix-sasl', '0', '3'], ['dovecot', '0', '2']]),
        'rkhunter': (['Control', 'Resultado'], [['Archivos de sistema', 'OK (simulado)'], ['Rootkits', 'Ninguno en este ejemplo'], ['Última revisión', '09/12/2026 03:00']]),
    }
    if sc['stem'] == 'show_log':
        name = sc.get('query', {}).get('log', 'log_messages')
        return '<pre class="demo-log">' + E('\n'.join(f'Dec 09 09:{30+i:02d}:00 panel01 {name}: operación de demostración {i+1} completada para {DOMAINS[i]}' for i in range(3))) + '</pre>'
    heads, rows = tables.get(typ, tables['services'])
    return simple_table(heads, rows)


def render_screen_fragment(key):
    if key not in SCREENS or key in RENDERING:
        return ''
    sc = SCREENS[key]
    RENDERING.add(key)
    s = prep_template(read(sc['template']), sc)
    nodes = parse_template(s)
    def decode_ops(ns):
        for typ, a in ns:
            if typ == 'block':
                for test, branch in a['branches']:
                    if test and 'op' in test:
                        test['op'] = html.unescape(test['op'])
                    decode_ops(branch)
    decode_ops(nodes)
    content = render_nodes(nodes, sc)
    RENDERING.remove(key)
    return content


class OfflineHTML(HTMLParser):
    """Rewrites links and event attributes without relying on third-party parsers."""
    def __init__(self, sc):
        super().__init__(convert_charrefs=False)
        self.sc, self.out = sc, []
        self.skip = 0

    def handle_starttag(self, tag, pairs):
        a = dict(pairs)
        if tag in ['script', 'iframe', 'object', 'embed']:
            if tag == 'iframe':
                self.out.append('<div class="alert alert-info">Esta integración externa se representa con datos locales de demostración.</div>')
            if tag not in ['embed']:
                self.skip += 1
            return
        if self.skip:
            return
        handlers = ' '.join(str(v or '') for k, v in pairs if k.lower().startswith('on'))
        for k in list(a):
            if k.lower().startswith('on') or k in ['autofocus', 'target', 'formaction']:
                a.pop(k)
        route = a.pop('data-load-content', None)
        action = a.pop('data-form-action', None)
        submit = a.pop('data-submit-form', None)
        if 'generatePassword' in handlers:
            a['data-demo-action'] = 'password'
        elif 'ISPConfig.changeTab' in handlers:
            m = re.search(r"changeTab\(['\"]([^'\"]+)['\"],\s*['\"]([^'\"]+)", handlers)
            if m:
                if 'action=save' in m[2]:
                    a['data-demo-action'] = 'save'
                elif 'action=delete' in m[2]:
                    a['data-demo-action'] = 'delete'
                elif 'action=edit' in m[2] and m[1] == 'dns_ca':
                    route = 'admin/system_config_dns_ca_edit.php'
                else:
                    route = m[2] + ('&' if '?' in m[2] else '?') + 'next_tab=' + m[1]
        elif 'submitForm' in handlers:
            a['data-demo-action'] = 'save'
        elif 'confirm_action' in handlers or 'delete' in handlers.lower():
            a['data-demo-action'] = 'delete'
        elif 'document.location' in handlers:
            m = re.search(r'location(?:\.href)?\s*=\s*[\x27\"]([^\x27\"]+)', handlers)
            if m:
                route = m[1]
        module_link = a.pop('data-capp', None)
        if module_link in START:
            route = START[module_link]
        if route:
            if (self.sc.get('query', {}).get('type') in ['subdomain', 'aliasdomain']
                    and 'sites/web_childdomain_edit.php' in route and 'type=' not in route):
                route += ('&' if '?' in route else '?') + 'type=' + self.sc['query']['type']
            key = resolve(route, self.sc['module'])
            if key:
                qs = parse_qs(urlsplit(html.unescape(route)).query)
                record = qs.get('id', [''])[0]
                suffix = '?record=' + record if record in ['1', '2', '3'] else ''
                if tag == 'a':
                    a['href'] = key + '.html' + suffix
                else:
                    a['data-demo-link'] = key + '.html' + suffix
            else:
                a['data-demo-action'] = 'simulate'
        if submit or action:
            if a.get('name') == 'Filter' or a.get('id') == 'Filter':
                a['data-demo-action'] = 'filter'
            else:
                a['data-demo-action'] = 'save'
            a.pop('data-demo-link', None)
        if tag == 'form':
            # The page already provides the single offline pageForm wrapper.
            tag = 'div'
            a.pop('action', None)
            a.pop('method', None)
            a.pop('accept-charset', None)
            a['role'] = 'group'
        if tag == 'a':
            href = a.get('href', '#') or '#'
            if href.startswith('javascript:'):
                if 'confirm_action' in href:
                    a['data-demo-action'] = 'delete'
                elif 'clipboard' in href:
                    a['data-demo-action'] = 'copy-email'
                elif 'submitForm' in href:
                    a['data-demo-action'] = 'save'
                else:
                    a['data-demo-action'] = 'simulate'
                a['href'] = '#'
            elif '.php' in href:
                key = resolve(href, self.sc['module'])
                if key:
                    a['href'] = key + '.html'
                else:
                    a['href'], a['data-demo-action'] = '#', 'simulate'
            elif href.startswith(('http:', 'https:', '//', 'mailto:', 'ftp:')):
                a['href'], a['data-demo-action'] = '#', 'external'
            elif not href.startswith('#') and not urlsplit(href).path.endswith('.html'):
                a['href'], a['data-demo-action'] = '#', 'simulate'
        if tag == 'button':
            a['type'] = 'button'
            if not any(k in a for k in ['data-demo-action', 'data-demo-link', 'data-toggle', 'data-dismiss']):
                if a.get('id') in ['Filter', 'filter'] or a.get('name') == 'Filter':
                    a['data-demo-action'] = 'filter'
                else:
                    a['data-demo-action'] = 'simulate'
            if not a.get('aria-label'):
                cl = a.get('class', '')
                if 'formbutton-danger' in cl:
                    a['aria-label'] = 'Eliminar registro ficticio'
                elif 'formbutton-narrow' in cl:
                    a['aria-label'] = 'Abrir herramienta'
        if tag == 'input':
            k = a.get('name', a.get('id', ''))
            ty = a.get('type', 'text')
            if ty in ['submit', 'button']:
                a['type'], a['data-demo-action'] = 'button', 'save'
            if ty not in ['hidden', 'button', 'submit', 'checkbox', 'radio', 'file']:
                if not a.get('value') and not k.startswith('search_') and k not in ['Filter', 'otp', 'otp_code']:
                    val = sample(k, self.sc)
                    if val:
                        a['value'] = val
                if k.startswith('search_'):
                    a['data-demo-filter'] = k[7:]
                if not a.get('aria-label'):
                    a['aria-label'] = label(k.removeprefix('search_') + '_txt', self.sc['lang'])
                if not k.startswith('search_'):
                    a['data-demo-record-values'] = json.dumps([sample(k, self.sc, i) for i in range(3)], ensure_ascii=False)
        if tag == 'select':
            k = a.get('name', a.get('id', ''))
            a.setdefault('aria-label', label(k.removeprefix('search_') + '_txt', self.sc['lang']))
            if k.startswith('search_'):
                a['data-demo-filter'] = k[7:]
        if tag == 'img':
            src = a.get('src', '')
            if src.startswith('data:'):
                pass
            elif 'logo' in src:
                a['src'] = '../assets/theme/images/logo.png'
            elif 'themes/default/assets/' in src:
                a['src'] = '../assets/theme/' + src.split('themes/default/assets/', 1)[1]
            else:
                # Dynamic image values are replaced by the actual bundled logo.
                a['src'] = '../assets/theme/images/logo.png'
            a.setdefault('alt', 'ISPConfig')
        self.out.append('<' + tag + ''.join(' ' + k + (f'="{E(v)}"' if v is not None else '') for k, v in a.items()) + '>')

    def handle_startendtag(self, tag, a):
        self.handle_starttag(tag, a)

    def handle_endtag(self, tag):
        if tag in ['script', 'iframe', 'object']:
            self.skip = max(0, self.skip - 1)
            return
        if tag == 'form':
            tag = 'div'
        if not self.skip and tag not in ['input', 'img', 'br', 'hr', 'meta', 'link', 'source', 'wbr']:
            self.out.append('</' + tag + '>')

    def handle_data(self, s):
        if not self.skip:
            self.out.append(s)

    def handle_entityref(self, s):
        if not self.skip:
            self.out.append('&' + s + ';')

    def handle_charref(self, s):
        if not self.skip:
            self.out.append('&#' + s + ';')


def clean(content, sc):
    p = OfflineHTML(sc)
    p.feed(content)
    balanced = BalancedHTML()
    balanced.feed(''.join(p.out))
    return balanced.finish()


class BalancedHTML(HTMLParser):
    """Contain inherited malformed fragments within the demo's page wrapper.

    ISPConfig has a few historical mismatched closing tags and optional table
    end tags. Normalize those fragments before inserting them into the shell.
    """
    VOID = {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}

    def __init__(self):
        super().__init__(convert_charrefs=False)
        self.stack, self.out = [], []
        self.ids = collections.Counter()

    def close_from(self, index):
        while len(self.stack) > index:
            self.out.append('</' + self.stack.pop() + '>')

    def nearest(self, tags, boundary=None):
        for i in range(len(self.stack)-1, -1, -1):
            if self.stack[i] in tags:
                return i
            if boundary and self.stack[i] in boundary:
                return None
        return None

    def handle_starttag(self, tag, pairs):
        rules = {
            'td': ({'td','th'}, {'tr','table'}), 'th': ({'td','th'}, {'tr','table'}),
            'tr': ({'tr'}, {'thead','tbody','tfoot','table'}),
            'thead': ({'thead','tbody','tfoot'}, {'table'}),
            'tbody': ({'thead','tbody','tfoot'}, {'table'}),
            'tfoot': ({'thead','tbody','tfoot'}, {'table'}),
            'li': ({'li'}, {'ul','ol'}), 'option': ({'option'}, {'select'}),
            'a': ({'a'}, None), 'p': ({'p'}, {'div','td','section'}),
        }
        if tag in rules:
            old, boundary = rules[tag]
            i = self.nearest(old, boundary)
            if i is not None:
                self.close_from(i)
        a = dict(pairs)
        if a.get('id'):
            original = a['id']
            self.ids[original] += 1
            if self.ids[original] > 1:
                a['id'] = original + '-' + str(self.ids[original])
                a['data-original-id'] = original
        self.out.append('<' + tag + ''.join(' ' + k + (f'="{E(v)}"' if v is not None else '') for k, v in a.items()) + '>')
        if tag not in self.VOID:
            self.stack.append(tag)

    def handle_startendtag(self, tag, pairs):
        self.handle_starttag(tag, pairs)
        if tag not in self.VOID:
            self.handle_endtag(tag)

    def handle_endtag(self, tag):
        i = self.nearest({tag})
        if i is None and tag == 'button':
            # Several source lists close an anchor using </button>.
            i = self.nearest({'a'}, {'td','th','div'})
        if i is not None:
            self.close_from(i)

    def handle_data(self, data):
        self.out.append(data)

    def handle_entityref(self, name):
        self.out.append('&' + name + ';')

    def handle_charref(self, name):
        self.out.append('&#' + name + ';')

    def finish(self):
        self.close_from(0)
        return ''.join(self.out)


def tabs_html(sc):
    g = sc.get('group')
    if not g:
        return ''
    return '<ul class="nav nav-tabs" aria-label="Pestañas de la herramienta">' + ''.join(
        f'<li{" class=\"active\"" if t["key"] == sc["key"] else ""}><a href="{t["key"]}.html">{E(label(t["title"], sc["lang"]))}</a></li>'
        for t in g['tabs']) + '</ul>'


def sidebar(sc, prefix):
    mod = sc['module']
    chunks = []
    for group in NAV[mod]:
        lis = []
        for item in group['items']:
            key = resolve(item['route'], mod)
            if key:
                active = key == sc['key']
                lis.append(f'<li><a href="{prefix}pages/{key}.html"{" class=\"demo-active\" aria-current=\"page\"" if active else ""}>{E(item["title"])}</a></li>')
        if lis:
            chunks.append('<header>' + E(group['title']) + '</header><ul>' + ''.join(lis) + '</ul>')
    extra = [s for s in SCREENS.values() if s['module'] == mod and not s.get('query')]
    chunks.append(f'<header>Todas las pantallas</header><ul><li><a href="{prefix}catalogo.html#{mod}">Ver las {len(extra)} vistas de {E(MODULES[mod][0])}</a></li></ul>')
    return ''.join(chunks)


def shell(sc, content, root=False, catalog=False):
    prefix = '' if root else '../'
    nav = []
    for mod in ['dashboard', 'client', 'sites', 'mail', 'dns', 'vm', 'monitor', 'admin', 'tools', 'help']:
        key = resolve(START.get(mod, ''), mod)
        if key:
            name, icon = MODULES[mod]
            nav.append(f'<a href="{prefix}pages/{key}.html" class="btn btn-default{" active" if mod == sc["module"] and not catalog else ""}"><div class="icon icon-{icon}" aria-hidden="true"></div><div class="title">{E(name)}</div></a>')
    bodyclass = 'demo-catalog' if catalog else ''
    styles = ['bootstrap.min.css', 'fonts.min.css', 'ispconfig.css', 'themes/default/theme.min.css',
              'font-awesome-4.7.0/css/font-awesome.min.css', 'bootstrap-icons.min.css']
    css = ''.join(f'<link rel="stylesheet" href="{prefix}assets/theme/stylesheets/{x}">' for x in styles)
    return f'''<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta http-equiv="Content-Security-Policy" content="default-src 'self' file: data:; script-src 'self' file:; style-src 'self' file: 'unsafe-inline'; img-src 'self' file: data:; font-src 'self' file: data:; connect-src 'none'; frame-src 'none'; object-src 'none'; form-action 'none'; base-uri 'none'">
<title>{E(sc['title'])} · ISPConfig · Demo HTML</title><link rel="icon" href="{prefix}assets/theme/favicon/favicon.ico">{css}
<link rel="stylesheet" href="{prefix}assets/demo.css"></head>
<body class="{bodyclass}" data-page="{sc['key']}" data-module="{sc['module']}" data-prefix="{prefix}">
<a class="demo-skip" href="#pageContent">Ir al contenido</a>
<div class="demo-banner"><div><strong>DEMO HTML</strong> · Datos ficticios · Las acciones se simulan en esta pestaña</div><a href="{prefix}catalogo.html">Catálogo completo</a></div>
<div id="container"><div id="main-wrapper"><div id="inner-wrapper">
<div class="clear demo-header"><a href="{prefix}index.html" id="logo" aria-label="ISPConfig · Inicio"><img src="{prefix}assets/theme/images/logo.png" srcset="{prefix}assets/theme/images/logo@2x.png 2x" width="200" height="65" alt="ISPConfig"></a>
<div id="headerbar"><div class="demo-roles"><a href="{prefix}pages/login--index.html">Acceso</a><a href="{prefix}pages/mailuser--index.html">Usuario de correo</a><span class="demo-user">admin</span></div>
<label class="sr-only" for="demo-search">Buscar pantallas y herramientas</label><input id="demo-search" type="search" class="form-control" placeholder="Buscar herramientas o pantallas…" autocomplete="off"><div id="demo-search-results" hidden></div></div></div>
<div id="topnav-container"><nav id="main-navigation" class="btn-group btn-group-justified" aria-label="Módulos de ISPConfig">{''.join(nav)}</nav></div>
<button class="btn btn-default demo-sidebar-toggle" type="button" aria-expanded="false" aria-controls="sidebar">Menú de {E(MODULES[sc['module']][0])}</button>
<div class="demo-layout"><aside id="sidebar" aria-label="Herramientas de {E(MODULES[sc['module']][0])}">{sidebar(sc,prefix)}</aside>
<main id="content"><div class="demo-breadcrumb"><a href="{prefix}catalogo.html">Pantallas</a> / <a href="{prefix}catalogo.html#{sc['module']}">{E(MODULES[sc['module']][0])}</a> / {E(sc['title'])}</div>
<form id="pageForm" name="pageForm" class="form-horizontal" action="#" autocomplete="off"><div id="pageContent">{content}</div></form>
<details class="demo-source"><summary>Acerca de esta vista</summary><p>Vista estática de la copia local de ISPConfig 3.3dev. Los campos y recursos visuales provienen de sus plantillas. Los datos y estados son ficticios; los botones de operación se simulan en memoria.</p><p>Origen: <code>{E(sc.get('source','Catálogo de la demo'))}</code></p></details>
</main></div><footer id="footer">powered by ISPConfig · Vista HTML sin conexión · <a href="{prefix}LEEME.html">Instrucciones y alcance</a> · <button type="button" id="demo-reset">Restablecer esta vista</button></footer>
</div></div></div><div id="demo-toast" role="status" aria-live="polite" hidden></div>
<dialog id="demo-dialog" aria-labelledby="demo-dialog-title"><h2 id="demo-dialog-title">Eliminar registro ficticio</h2><p>El registro se ocultará de esta vista hasta recargar la página.</p><div><button type="button" class="btn btn-default" data-dialog="cancel">Cancelar</button> <button type="button" class="btn btn-danger" data-dialog="confirm">Eliminar de la demo</button></div></dialog>
<script src="{prefix}assets/catalog.js"></script><script src="{prefix}assets/demo.js"></script></body></html>'''


def dashboard_content():
    links = [('sites', 'Sitios web', '3 dominios'), ('mail', 'Correo', '3 casillas'),
             ('dns', 'DNS', '3 zonas'), ('client', 'Clientes', '3 clientes'),
             ('monitor', 'Monitor', '3 servidores'), ('admin', 'Sistema', 'Configuración')]
    quick = '<div class="table-wrapper"><table class="table"><caption>Accesos directos</caption><tbody>' + ''.join(
        f'<tr><td><span class="icon icon-{MODULES[m][1]}"></span> <a href="{resolve(START[m],m)}.html">{name}</a></td><td>{count}</td></tr>' for m, name, count in links) + '</tbody></table></div>'
    limits = simple_table(['Recurso', 'Utilizado', 'Límite'], [['Sitios web', '3', '25'], ['Dominios de correo', '3', '25'], ['Casillas', '3', '100'], ['Bases de datos', '3', '25'], ['Disco', '1.4 GB', '30 GB']])
    return '<div class="page-header"><h1>Bienvenido, admin</h1></div><p>Explorá las herramientas con los menús del panel o con el catálogo completo de pantallas.</p><div class="demo-dashboard"><section>' + quick + '<h2>Estado de los servidores</h2>' + state_table() + '</section><section><h2>Uso de recursos</h2>' + limits + '<h2>Actividad del servidor</h2><canvas id="loadchart" height="160" aria-label="Gráfico ficticio de carga del servidor"></canvas><p class="help-block">Valores de demostración · 09/12/2026</p></section></div>'


def special_content(sc, content):
    key = sc['key']
    if key == 'dashboard--dashboard':
        return dashboard_content()
    if sc['module'] == 'monitor':
        if sc['stem'] in ['show_monit', 'show_munin']:
            title = 'Monit' if sc['stem'] == 'show_monit' else 'Munin'
            return f'<div class="page-header"><h1>{title}</h1></div><p>Representación local de una integración externa. Sus imágenes y métricas se generan con datos ficticios.</p>' + (monitor_output(dict(sc, query={'type': 'services'})) if title == 'Monit' else '<h2>panel01.demo.test · últimas 24 horas</h2><canvas id="loadchart" height="150"></canvas><canvas id="memchart" height="150"></canvas>')
    if key == 'dns--dns_soa_rendered':
        return '<h1>Zona DNS renderizada</h1><pre class="demo-log">' + E('$ORIGIN nube-ejemplo.test.\n$TTL 3600\n@ IN SOA ns1.demo.test. hostmaster.nube-ejemplo.test. (2026120901 3600 600 1209600 300)\n@ IN NS ns1.demo.test.\n@ IN NS ns2.demo.test.\n@ IN A 192.0.2.10\nwww IN CNAME nube-ejemplo.test.\n@ IN MX 10 mail.nube-ejemplo.test.\nmail IN A 192.0.2.11\n@ IN TXT "v=spf1 mx -all"') + '</pre>'
    if key == 'dns--dns_records_edit':
        return render_screen_fragment('dns--dns_a_list')
    if key == 'tools--index' and not re.sub(r'<[^>]+>|\s|&nbsp;', '', content):
        return '<h1>Herramientas</h1><p>Configuración de usuario, resincronización e importaciones.</p>'
    if key == 'dashboard--custom_menu':
        return '<h1>Menú personalizado</h1>' + simple_table(['Nombre', 'Destino ficticio'], [['Documentación', 'docs.demo.test'], ['Estado del servicio', 'status.demo.test']])
    return content


def catalog_content():
    sections = []
    for mod, (title, icon) in MODULES.items():
        screens = [s for s in SCREENS.values() if s['module'] == mod]
        rows = ''.join(f'<tr data-catalog-row><td><a href="{s["path"]}">{E(s["title"])}</a></td><td>{s["kind"]}</td><td><code>{E(s["stem"])}</code></td></tr>' for s in screens)
        sections.append(f'<section id="{mod}" class="demo-catalog-section"><h2><span class="icon icon-{icon}"></span> {title} <small>{len(screens)} vistas</small></h2><div class="table-wrapper"><table class="table"><thead class="dark"><tr><th>Pantalla</th><th>Tipo</th><th>Identificador original</th></tr></thead><tbody>{rows}</tbody></table></div></section>')
    return f'<div class="page-header"><h1>Catálogo de pantallas</h1></div><p>{len(SCREENS)} vistas navegables de la copia local. Incluye formularios, pestañas, listados, acceso, portal de correo y variantes del monitor.</p><label for="catalog-filter">Filtrar pantallas</label><input type="search" id="catalog-filter" class="form-control" placeholder="Ej.: SSL, DNS, autorespuesta, backup…"><p id="catalog-count" aria-live="polite"></p><nav class="demo-module-index" aria-label="Ir al módulo">' + ''.join(f'<a href="#{mod}">{title}</a>' for mod, (title, _) in MODULES.items()) + '</nav>' + ''.join(sections)


def build():
    OUT.mkdir(exist_ok=True)
    PAGES.mkdir(exist_ok=True)
    scan_forms()
    templates = scan_screens()
    scan_nav()
    map_routes()
    # PHP-only information screen has no own HTML template.
    key = 'help--version'
    SCREENS[key] = {'key': key, 'module': 'help', 'title': 'Versión de ISPConfig', 'source': 'interface/web/help/version.php',
                    'path': f'pages/{key}.html', 'stem': 'version', 'route': 'help/version.php', 'lang': language('help'),
                    'template': None, 'kind': 'Información', 'group': None, 'query': {}}
    ROUTES['help/version.php'] = key
    theme = OUT / 'assets/theme'
    shutil.copytree(WEB / 'themes/default/assets', theme, dirs_exist_ok=True,
                    ignore=shutil.ignore_patterns('*.sass', '*.map', '*.scss'))
    (OUT / 'assets').mkdir(exist_ok=True)
    shutil.copy2(TOOLS / 'demo.css', OUT / 'assets/demo.css')
    shutil.copy2(TOOLS / 'demo.js', OUT / 'assets/demo.js')
    manifest = []
    for sc in SCREENS.values():
        if sc['template']:
            content = special_content(sc, render_screen_fragment(sc['key']))
        else:
            content = '<div class="page-header"><h1>Versión de ISPConfig</h1></div><p><strong>ISPConfig 3.3dev</strong></p><p>Vista de la versión declarada en el código fuente local.</p>'
        if not re.search(r'<h[12]\b', content, re.I):
            content = f'<div class="page-header"><h1>{E(sc["title"])}</h1></div>' + content
        tabbar = tabs_html(sc)
        if tabbar:
            # Preserve actual ISPConfig tab and content styling.
            h = re.match(r'(\s*<div class=[\x27\"]page-header[\x27\"]>.*?</div>)(.*)', content, re.S)
            head, body = (h[1], h[2]) if h else ('', content)
            content = head + '<div class="content-tab-wrapper">' + tabbar + '<div id="tabbox_content" class="tab-content"><div class="tab-pane active">' + body + '</div></div></div>'
        content = clean(content, sc)
        (PAGES / (sc['key'] + '.html')).write_text(shell(sc, content), encoding='utf-8')
        manifest.append({k: sc[k] for k in ['key', 'module', 'title', 'source', 'path', 'kind', 'route', 'query']})
    cat = {'key': 'catalogo', 'module': 'dashboard', 'title': 'Catálogo de pantallas', 'source': 'Catálogo generado a partir de las plantillas locales'}
    (OUT / 'catalogo.html').write_text(shell(cat, catalog_content(), root=True, catalog=True), encoding='utf-8')
    index = '''<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="refresh" content="0;url=pages/dashboard--dashboard.html"><title>ISPConfig · Demo HTML</title></head><body><p><a href="pages/dashboard--dashboard.html">Abrir demo de ISPConfig</a></p><p><a href="catalogo.html">Ver todas las pantallas</a></p></body></html>'''
    (OUT / 'index.html').write_text(index, encoding='utf-8')
    (OUT / 'assets/catalog.js').write_text('"use strict";\nwindow.ISPCONFIG_DEMO_CATALOG = ' + json.dumps(manifest, ensure_ascii=False).replace('<', '\\u003c') + ';\n', encoding='utf-8')
    (OUT / 'manifest.json').write_text(json.dumps({'version': '3.3dev', 'source_templates': len(templates), 'pages': manifest}, ensure_ascii=False, indent=2), encoding='utf-8')
    shutil.copy2(ROOT / 'LICENSE', OUT / 'LICENSE-ISPConfig.txt')
    shutil.copy2(TOOLS / 'LEEME.txt', OUT / 'LEEME.txt')
    leeme = dict(cat, key='leeme', title='Instrucciones y alcance')
    (OUT / 'LEEME.html').write_text(shell(leeme, '<h1>Instrucciones y alcance</h1><pre class="demo-readme">' + E(read(TOOLS / 'LEEME.txt')) + '</pre>', root=True), encoding='utf-8')
    (OUT / 'PROVENANCE.json').write_text(json.dumps({
        'source': 'Copia local ispconfig3-develop, proporcionada por el usuario',
        'templates': len(templates), 'screens': len(manifest),
        'original_assets': 'interface/web/themes/default/assets → assets/theme (copiados sin modificar)',
        'asset_hashes': {str(p.relative_to(OUT)): hashlib.sha256(p.read_bytes()).hexdigest()
                         for p in sorted(theme.rglob('*')) if p.is_file()},
        'data': 'Todos los registros son ficticios; dominios .test; IPs 192.0.2.0/24 y 2001:db8::/32',
    }, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'templates': len(templates), 'screens': len(manifest), 'form_groups': len(FORM_GROUPS),
                      'fields': sum(len(x) for x in FIELDS.values()), 'output': str(OUT)}, ensure_ascii=False))


if __name__ == '__main__':
    build()
