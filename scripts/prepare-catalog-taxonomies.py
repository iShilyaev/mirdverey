#!/usr/bin/env python3
"""Prepare product categories and brands from the audited source, without products."""
import json
from pathlib import Path
from urllib.parse import urlsplit

from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parents[1]
audit = json.loads((ROOT.parent / 'docs/audit/crawl.json').read_text())
assets = json.loads((ROOT / 'migration/assets-manifest.json').read_text())['assets']
pages = json.loads((ROOT / 'migration/pages.json').read_text())
home = next(page for page in pages if page['path'] == '/')
soup = BeautifulSoup(home['content'], 'html.parser')
target = ROOT / 'migration/catalog-taxonomies.json'
previous = json.loads(target.read_text()) if target.exists() else {}

categories = []
definitions = [
    ('Межкомнатные двери', 'interroom', '01', '/interroom'),
    ('Входные двери', 'entrance', '02', '/entrance'),
    ('Двери для частных домов', 'dveri-dom', '14', '/dveri-dom'),
    ('Противопожарные двери', 'protivopozharnye', '15', '/protivopozharnye'),
    ('Арки', 'arches', '03', '/arches'),
    ('Пластиковые окна', 'okna', '05', '/okna'),
    ('Отделка балконов', 'balkony', '06', ''),
    ('Натяжные потолки', 'potolki', '07', '/potolki'),
    ('Лестницы из массива', 'lestnicy', '08', '/lestnicy'),
    ('Мебель под старину', 'mebel-pod-starinu', '16', '/mebel-pod-starinu'),
]
# Take the actual image path from the source tile rather than guessing its name.
raw = BeautifulSoup((ROOT.parent / 'docs/migration/source/home.html').read_text(), 'html.parser')
for order, (name, slug, icon, source_path) in enumerate(definitions):
    tile = next(a for a in raw.select('#sp-icons a.item1') if a.get_text(' ', strip=True) == name)
    image_url = 'https://mirdverey-biysk.ru' + tile.img['src']
    categories.append({'name': name, 'slug': slug, 'order': order, 'image': assets[image_url], 'source_paths': [source_path] if source_path else []})

brand_order = [urlsplit(a['href']).path.rsplit('/', 1)[-1] for a in raw.select('.manufacturer-slider .manufacturer-block a')]
brand_slugs = {'mario-rioli': 'aquadoor-zargo', 'chdk': 'axeldoors', 'sibir-profil': 'flydoors', 'tsitadel': 'ferroni', 'tsenturion-g-novosibirsk': 'centurion'}
category_aliases = {'zavod-stalnykh-dverej-sibir': 'sibir', 'tsenturion-g-novosibirsk': 'centurion'}
brands = []
for page in audit:
    if '/catalog/manufacturers/' not in page['url'] or page.get('status') != 200:
        continue
    old_slug = urlsplit(page['url']).path.rsplit('/', 1)[-1]
    images = [item['src'] for item in page.get('images', []) if '/manufacturer/' in item['src']]
    image = assets.get('https://mirdverey-biysk.ru' + images[0], '') if images else ''
    aliases = {old_slug, category_aliases.get(old_slug, old_slug)}
    category_paths = [urlsplit(row['url']).path for row in audit if row.get('status') == 200 and len(urlsplit(row['url']).path.strip('/').split('/')) == 2 and urlsplit(row['url']).path.split('/')[1] in ['interroom', 'entrance'] and urlsplit(row['url']).path.rsplit('/', 1)[-1] in aliases]
    brands.append({
        'name': page['h1'][0], 'slug': brand_slugs.get(old_slug, old_slug),
        'order': brand_order.index(old_slug) if old_slug in brand_order else len(brand_order),
        'image': image,
        'source_paths': ['/catalog/manufacturers/' + old_slug, '/catalog/manufacturer/' + old_slug],
        'category_paths': category_paths,
    })

replacements = previous.get('home_replacements', [])
if soup.select_one('#sp-icons a.item1'):
    directions = soup.select_one('#sp-icons a.item1').find_parent('div', class_='custom')
    brands_section = soup.select_one('#sp-section-14')
    replacements = [
        {'old': str(directions), 'new': '[md_product_categories]'},
        {'old': str(brands_section), 'new': '[md_brands]'},
    ]
    for replacement in replacements:
        assert replacement['old'] in home['content']
        home['content'] = home['content'].replace(replacement['old'], replacement['new'], 1)

target.write_text(json.dumps({'categories': categories, 'brands': brands, 'home_replacements': replacements}, ensure_ascii=False, indent=2))
(ROOT / 'migration/pages.json').write_text(json.dumps(pages, ensure_ascii=False, indent=2))
print(f'Prepared {len(categories)} categories and {len(brands)} brands; no product data.')
