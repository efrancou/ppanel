#!/usr/bin/env python3
"""Verify complete offline page/asset coverage, then create the deliverable ZIP."""
from collections import Counter
import hashlib
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import subprocess
import sys
from urllib.parse import unquote, urlsplit
import zipfile

import build_preview as b


class Probe(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.elements = []
        self.data = []
        self.balance = Counter()

    def handle_starttag(self, tag, attrs):
        self.elements.append((tag, dict(attrs)))
        self.balance[tag] += 1

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)

    def handle_data(self, data):
        self.data.append(data)

    def handle_endtag(self, tag):
        self.balance[tag] -= 1


def main():
    out = b.OUT
    manifest = json.loads((out / 'manifest.json').read_text())
    provenance = json.loads((out / 'PROVENANCE.json').read_text())
    errors, warnings = [], []
    refs, forms, fields, buttons = 0, 0, 0, 0
    covered = {s['source'] for s in manifest['pages']}
    templates = list(b.WEB.glob('*/templates/*.htm')) + list(b.WEB.glob('*/templates/*.html'))
    templates += list((b.WEB / 'dashboard/dashlets/templates').glob('*.htm'))
    missing = [str(p.relative_to(b.ROOT)) for p in templates if str(p.relative_to(b.ROOT)) not in covered]
    if missing:
        errors.append({'missing_templates': missing})
    # Reconstruct the original navigation, then prove each exposed tool resolves.
    b.scan_forms()
    b.scan_screens()
    b.scan_nav()
    b.map_routes()
    b.ROUTES['help/version.php'] = 'help--version'
    nav_count = 0
    for mod, groups in b.NAV.items():
        for group in groups:
            for item in group['items']:
                nav_count += 1
                key = b.resolve(item['route'], mod)
                if not key or not (b.PAGES / (key + '.html')).exists():
                    errors.append({'navigation': item['route'], 'module': mod})
    for mod in b.MODULES:
        if mod not in {s['module'] for s in manifest['pages']}:
            errors.append({'missing_module': mod})
    htmls = sorted(out.rglob('*.html'))
    duplicate_count = 0
    for p in htmls:
        text = p.read_text()
        probe = Probe()
        probe.feed(text)
        rel = str(p.relative_to(out))
        if re.search(r'[<{]/?tmpl_\w+|<\?php|\$first_tab_title|\$childdomain_type', text):
            errors.append({'unresolved_template': rel})
        if p.parent.name == 'pages':
            content = text.split('<div id="pageContent">', 1)[-1].split('</form>', 1)[0]
            cp = Probe()
            cp.feed(content)
            if not ''.join(cp.data).strip():
                errors.append({'empty_content': rel})
            if not any(t in ['h1', 'h2'] for t, _ in cp.elements):
                errors.append({'missing_heading': rel})
            for tag in ['div', 'table', 'tr', 'td', 'th', 'a', 'button', 'ul', 'li', 'select', 'textarea', 'fieldset']:
                expected = -1 if tag == 'div' else 0  # closing pageContent belongs to shell
                if cp.balance[tag] != expected:
                    errors.append({'fragment_tag_balance': rel, 'tag': tag, 'difference': cp.balance[tag]-expected})
        ids = Counter(a['id'] for _, a in probe.elements if a.get('id'))
        dup = [k for k, v in ids.items() if v > 1]
        if dup:
            duplicate_count += len(dup)
            warnings.append({'duplicate_legacy_ids': rel, 'ids': dup})
        pageforms = sum(t == 'form' and a.get('id') == 'pageForm' for t, a in probe.elements)
        if p.name != 'index.html' and pageforms != 1:
            errors.append({'pageForm_count': rel, 'count': pageforms})
        for tag, a in probe.elements:
            forms += tag == 'form'
            fields += tag in ['input', 'select', 'textarea']
            buttons += tag == 'button' or 'data-demo-action' in a
            if any(k.lower().startswith('on') for k in a):
                errors.append({'inline_handler': rel, 'tag': tag})
            if tag in ['iframe', 'object', 'embed']:
                errors.append({'external_embedded_frame': rel})
            if tag == 'form' and a.get('action') not in [None, '', '#']:
                errors.append({'active_form_action': rel})
            for att in ['href', 'src', 'data-demo-link']:
                value = a.get(att)
                if not value or value.startswith(('#', 'data:')):
                    continue
                u = urlsplit(value)
                if u.scheme or u.netloc:
                    errors.append({'network_reference': rel, 'attribute': att, 'value': value})
                    continue
                target = (p.parent / unquote(u.path)).resolve()
                refs += 1
                if not target.is_relative_to(out.resolve()) or not target.exists():
                    errors.append({'broken_reference': rel, 'attribute': att, 'value': value})
            for name in ['value', 'name', 'id', 'class']:
                if '<input' in str(a.get(name, '')) or '<option' in str(a.get(name, '')):
                    errors.append({'markup_inside_attribute': rel, 'attribute': name})
            if a.get('srcset'):
                for source in a['srcset'].split(','):
                    target = p.parent / source.strip().split()[0]
                    refs += 1
                    if not target.exists():
                        errors.append({'broken_srcset': rel})
    css_refs = 0
    for p in sorted((out / 'assets').rglob('*.css')):
        # Comments may contain examples or source-map hints; neither loads an asset.
        css = re.sub(r'/\*.*?\*/', '', p.read_text(errors='replace'), flags=re.S)
        for m in re.finditer(r'url\(\s*[\x27\"]?([^\x27\"\s)]+)', css):
            value = m[1]
            if value.startswith(('data:', '#')):
                continue
            u = urlsplit(value)
            css_refs += 1
            if u.scheme or u.netloc:
                errors.append({'remote_css_asset': str(p.relative_to(out)), 'value': value})
            elif not (p.parent / unquote(u.path)).exists():
                errors.append({'missing_css_asset': str(p.relative_to(out)), 'value': value})
    for rel, expected in provenance['asset_hashes'].items():
        if hashlib.sha256((out / rel).read_bytes()).hexdigest() != expected:
            errors.append({'asset_hash_mismatch': rel})
    syntax = {}
    for name in ['demo.js', 'catalog.js']:
        result = subprocess.run(['node', '--check', str(out / 'assets' / name)], capture_output=True, text=True)
        syntax[name] = result.returncode == 0
        if result.returncode:
            errors.append({'javascript_syntax': name, 'error': result.stderr})
    # Check semantic routes as well as file existence: a list record must open
    # its editor, rather than silently degrading to an inert simulation link.
    flows = {
        'mail--mail_user_list': 'mail--mail_user_mailbox_edit.html?record=2',
        'sites--web_vhost_domain_list--type-subdomain': 'sites--web_vhost_domain_edit--type-subdomain.html?record=2',
        'sites--web_childdomain_list--type-aliasdomain': 'sites--web_childdomain_edit--type-aliasdomain.html?record=2',
        'dns--dns_a_list': 'dns--dns_a_edit.html?record=2',
        'client--clients_list': 'client--client_edit_info.html?record=2',
    }
    for name, target in flows.items():
        if f'href="{target}"' not in (b.PAGES / (name+'.html')).read_text():
            errors.append({'missing_list_to_editor_flow': name, 'expected': target})
    for variant in ['details', 'settings', 'screenshots', 'changelog']:
        p = b.PAGES / f'sites--aps_packagedetails_show--tab-{variant}.html'
        s = p.read_text()
        inner = s.split('<div id="pageContent">',1)[1].split('</form>',1)[0]
        if '<td' not in inner:
            errors.append({'empty_package_tab': variant})
    aps_settings = (b.PAGES / 'sites--aps_packagedetails_show--tab-settings.html').read_text()
    for required in ['memory_limit = 256M', 'PHP 8.2 / 8.3 / 8.4', 'MariaDB / MySQL']:
        if required not in aps_settings:
            errors.append({'missing_package_requirements_example': required})
    alias = (b.PAGES / 'sites--web_childdomain_list--type-aliasdomain.html').read_text()
    ap = Probe()
    ap.feed(alias.split('<div id="pageContent">',1)[1].split('</form>',1)[0])
    if any('Aliasdomain' in s and 'Subdomain' in s for s in ap.data):
        errors.append({'concatenated_template_branches': 'aliasdomain'})
    if 'AliasdomainsSubdomains' in ''.join(ap.data):
        errors.append({'concatenated_template_heading': 'aliasdomain'})
    ca = (b.PAGES / 'admin--system_config_dns_ca_edit.html').read_text()
    if 'name="ca_issue"' not in ca:
        errors.append({'missing_conditional_ca_editor': True})
    resync = (b.PAGES / 'tools--resync.html').read_text()
    for name in ['resync_sites', 'resync_ftp', 'resync_shell', 'resync_db', 'resync_mailbox', 'resync_dns', 'resync_vserver']:
        if f'name="{name}"' not in resync:
            errors.append({'missing_resync_control': name})
    report = {
        'result': 'pass' if not errors else 'fail',
        'source_templates': len(templates), 'source_templates_covered': len(templates)-len(missing),
        'preview_screens': len(manifest['pages']), 'html_files': len(htmls),
        'modules': dict(Counter(s['module'] for s in manifest['pages'])),
        'navigation_entries_checked': nav_count, 'local_html_references_checked': refs,
        'local_css_references_checked': css_refs, 'original_assets_verified': len(provenance['asset_hashes']),
        'form_controls': fields, 'buttons_and_actions': buttons, 'javascript_syntax': syntax,
        'semantic_navigation_flows': len(flows), 'package_tabs_checked': 4,
        'network_dependencies': 0 if not any('network_reference' in e or 'remote_css_asset' in e for e in errors) else 'see_errors',
        'browser_visual_testing': 'not_run',
        'errors': errors, 'legacy_id_warning_count': duplicate_count,
        'warnings': warnings,
    }
    (out / 'verification.json').write_text(json.dumps(report, indent=2, ensure_ascii=False))
    if errors:
        print(json.dumps(report, indent=2, ensure_ascii=False))
        return 1
    dest = b.ROOT / 'ispconfig-ui-demo.zip'
    files = sorted(p for p in out.rglob('*') if p.is_file())
    with zipfile.ZipFile(dest, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for p in files:
            z.write(p, Path(out.name) / p.relative_to(out))
    with zipfile.ZipFile(dest) as z:
        corrupt = z.testzip()
        if corrupt:
            raise RuntimeError('ZIP corrupt member: ' + corrupt)
        if len(z.infolist()) != len(files):
            raise RuntimeError('ZIP file count mismatch')
    digest = hashlib.sha256(dest.read_bytes()).hexdigest()
    dest.with_suffix('.zip.sha256').write_text(digest + '  ' + dest.name + '\n')
    print(json.dumps({k: v for k, v in report.items() if k not in ['warnings']}, ensure_ascii=False))
    print(json.dumps({'zip': str(dest), 'bytes': dest.stat().st_size, 'files': len(files), 'sha256': digest}))
    return 0


if __name__ == '__main__':
    sys.exit(main())
