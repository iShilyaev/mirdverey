#!/usr/bin/env python3
"""Download public source pages/assets and prepare the first WordPress import.

Requires beautifulsoup4. No requests other than GET are sent to the source site.
"""
import hashlib
import html
import json
import posixpath
import re
from pathlib import Path
from urllib.parse import quote, unquote, urljoin, urlsplit, urlunsplit
from urllib.request import Request, urlopen

from bs4 import BeautifulSoup, Comment

ROOT = Path(__file__).resolve().parents[1]
SOURCE = 'https://mirdverey-biysk.ru/'
SNAPSHOTS = ROOT.parent / 'docs/migration/source'
THEME = ROOT / 'Wordpress/wp-content/themes/mir-dverey'
ASSETS = THEME / 'assets'
DATA = ROOT / 'migration'
SNAPSHOTS.mkdir(parents=True, exist_ok=True)
DATA.mkdir(parents=True, exist_ok=True)
ASSETS.mkdir(parents=True, exist_ok=True)
BASE_PATHS = ['/', '/about', '/uslugi', '/dostavka', '/kontact', '/news', '/photo',
              '/politika', '/soglashenie', '/agreement', '/agreement/mir-dverej/tos']
audit = json.loads((ROOT.parent / 'docs/audit/crawl.json').read_text())
PATHS = BASE_PATHS + sorted({urlsplit(p['url']).path for p in audit
                           if p.get('status') == 200 and re.match(r'^/(news|photo)/item/', urlsplit(p['url']).path)})
LOCAL_PATHS = set(PATHS)
manifest = DATA / 'assets-manifest.json'
previous = json.loads(manifest.read_text()) if manifest.exists() else {}
assets = {url: path for url, path in previous.get('assets', {}).items() if (ASSETS / path).is_file()}
failures = list(previous.get('failures', []))
URL_PATTERN = re.compile(r'url\(\s*([\'"]?)(.*?)\1\s*\)', re.I)


def get(url):
    parsed = urlsplit(url)
    url = urlunsplit((parsed.scheme, parsed.netloc, quote(unquote(parsed.path), safe="/:@-._~!$&'()*+,;="), parsed.query, ''))
    request = Request(url, headers={'User-Agent': 'Mozilla/5.0 MirDverey-Migration/1.0'})
    with urlopen(request, timeout=45) as response:
        return response.read(), response.headers.get('Content-Type', '')


def canonical(url, base=SOURCE):
    u = urlsplit(urljoin(base, html.unescape(url)))
    host = u.netloc.lower().removeprefix('www.')
    path = re.sub('/+', '/', u.path)
    if host == 'mirdverey-biysk.ru':
        return urlunsplit(('https', host, path, '', ''))
    return urlunsplit(('https', host, path, u.query, ''))


def local_asset(url, base=SOURCE):
    if not url or url.startswith(('data:', '#', 'about:')):
        return None
    url = canonical(url, base)
    if url in assets:
        return assets[url]
    parsed = urlsplit(url)
    if parsed.netloc not in {'mirdverey-biysk.ru', 'fonts.googleapis.com', 'fonts.gstatic.com'}:
        return None
    relative = 'source' + unquote(parsed.path)
    if parsed.netloc != 'mirdverey-biysk.ru':
        filename = Path(parsed.path).name or 'asset'
        suffix = '.css' if parsed.netloc == 'fonts.googleapis.com' else ''
        relative = 'fonts/' + hashlib.sha256(url.encode()).hexdigest()[:12] + '-' + filename + suffix
    if '..' in Path(relative).parts:
        raise ValueError('Unsafe asset path: ' + url)
    target = ASSETS / relative
    assets[url] = relative
    try:
        body, mime = get(url)
        if 'text/html' in mime:
            raise ValueError('HTML returned for asset')
        target.parent.mkdir(parents=True, exist_ok=True)
        if 'text/css' in mime or target.suffix == '.css':
            text = body.decode('utf-8-sig', errors='replace')

            def replace(match):
                dependency = local_asset(match.group(2), url)
                if dependency:
                    return 'url("' + posixpath.relpath(dependency, posixpath.dirname(relative)) + '")'
                return match.group(0)

            text = URL_PATTERN.sub(replace, text)
            body = text.encode()
        target.write_bytes(body)
        return relative
    except Exception as error:
        failures.append({'url': url, 'error': str(error)})
        assets.pop(url, None)
        return None


def snapshot(path):
    filename = ('home' if path == '/' else path.strip('/').replace('/', '--')) + '.html'
    target = SNAPSHOTS / filename
    if not target.exists():
        target.write_bytes(get(urljoin(SOURCE, path))[0])
    return BeautifulSoup(target.read_text(), 'html.parser')


def map_frame(script):
    src = script.get('src', '')
    if 'api-maps.yandex.ru/services/constructor/' not in src:
        return
    script.replace_with('[md_site_map]')


def clean(node):
    node = BeautifulSoup(str(node), 'html.parser')
    # Recover public email addresses from Joomla's obfuscation without running JS.
    for script in list(node.select('script')):
        text = script.get_text()
        if 'var addy_text' in text:
            match = re.search(r'var addy_text\w*\s*=\s*(.*?);', text)
            if match:
                email = html.unescape(''.join(re.findall(r"'([^']*)'", match.group(1))))
                span = script.find_previous('span')
                if span and span.get('id', '').startswith('cloak'):
                    link = node.new_tag('a', href='mailto:' + email)
                    link.string = email
                    span.replace_with(link)
        map_frame(script)
    for bad in node.select('script, noscript, .article-ratings-social-share, .article-can-edit, #system-message-container, #cf_res_ajax_loader, .vmquickview-button'):
        bad.decompose()
    for comment in node.find_all(string=lambda text: isinstance(text, Comment)):
        comment.extract()
    for tag in node.find_all(True):
        for attr in list(tag.attrs):
            if attr.lower().startswith('on'):
                del tag[attr]
        for attr in ['src', 'poster', 'data-src', 'data-thumb']:
            if tag.get(attr) and tag.name != 'iframe':
                local = local_asset(tag[attr])
                if local:
                    tag[attr] = '__MD_ASSET__/' + local
        if tag.has_attr('style'):
            tag['style'] = URL_PATTERN.sub(lambda match: 'url("__MD_ASSET__/' + local + '")' if (local := local_asset(match.group(2))) else match.group(0), tag['style'])
        if tag.name == 'style':
            css = tag.get_text()
            tag.string = URL_PATTERN.sub(lambda match: 'url("__MD_ASSET__/' + local + '")' if (local := local_asset(match.group(2))) else match.group(0), css)
        if tag.name == 'a' and tag.get('href'):
            href = tag['href']
            if href.startswith(('#', 'tel:', 'mailto:')):
                continue
            parsed = urlsplit(urljoin(SOURCE, href))
            if parsed.netloc.removeprefix('www.') == 'mirdverey-biysk.ru':
                if re.search(r'\.(jpe?g|png|gif|webp|svg|pdf)$', parsed.path, re.I):
                    local = local_asset(href)
                    if local:
                        tag['href'] = '__MD_ASSET__/' + local
                        if re.search(r'\.(jpe?g|png|gif|webp)$', parsed.path, re.I):
                            tag['data-md-lightbox'] = ''
                elif parsed.path.rstrip('/') in {p.rstrip('/') for p in LOCAL_PATHS} and not parsed.query:
                    tag['href'] = '__MD_HOME__' + parsed.path + ('#' + parsed.fragment if parsed.fragment else '')
                else:
                    tag['href'] = urlunsplit(('https', 'mirdverey-biysk.ru', parsed.path, parsed.query, parsed.fragment))
                    tag['data-source-link'] = 'true'
        if tag.name == 'img':
            if not tag.get('alt') or tag.get('alt') in ['Image', 'COM_VIRTUEMART_NO_IMAGE_SET']:
                parent_link = tag.find_parent('a')
                tag['alt'] = tag.get('title') or (parent_link.get_text(' ', strip=True) if parent_link else '')
            tag['decoding'] = 'async'
    return node


soups = {path: snapshot(path) for path in PATHS}
home = soups['/']
styles = []
for soup in soups.values():
    for link in soup.select('head link[rel=stylesheet]'):
        href = link.get('href', '')
        if urlsplit(urljoin(SOURCE, href)).path == '/':
            continue
        asset = local_asset(href)
        if asset and asset not in styles:
            styles.append(asset)

# custom.css is also loaded at the very end of the original head.
custom_style = assets.get(canonical('/templates/shaper_helixultimate/css/custom.css'))
if custom_style in styles:
    styles.remove(custom_style)
    styles.append(custom_style)

def fragment(node):
    return str(clean(node)) if node else ''


header_top = clean(home.select_one('#sp-vmtop'))
for module in header_top.select('.sp-module'):
    if module.select_one('.jb.cookie'):
        module.decompose()
header = clean(home.select_one('#sp-header'))
header.select_one('#sp-logo .logo').clear()
header.select_one('#sp-logo .logo').append('__MD_SITE_LOGO__')
header.select_one('#sp-header-info .custom').clear()
header.select_one('#sp-header-info .custom').append('__MD_HEADER_CONTACTS__')
search = header.select_one('form')
if search:
    search['action'] = 'https://mirdverey-biysk.ru/catalog'
    search['method'] = 'get'
    for hidden in search.select('input[type=hidden]'):
        if hidden.get('name') not in ['keyword', 'search']:
            hidden.decompose()
cart = header.select_one('#sp-cart .sp-module-content')
if cart:
    cart.clear()
    cart.append(BeautifulSoup('<div class="vmCartModule" id="vmCartModule"><a href="https://mirdverey-biysk.ru/cart" aria-label="Корзина на исходном сайте"><i class="now-ui-icons shopping_cart-simple" aria-hidden="true"></i><div class="total_products badge badge-danger">0</div><div class="text">Моя корзина</div></a></div>', 'html.parser'))

slider_soup = BeautifulSoup('<section id="sp-vmslider" class="md-hero" aria-label="Направления магазина"><div class="md-slides"></div><button class="md-slide-prev" type="button" aria-label="Предыдущий слайд">‹</button><button class="md-slide-next" type="button" aria-label="Следующий слайд">›</button></section>', 'html.parser')
for i, slide in enumerate(home.select('#rev_slider_1_1 > ul > li')):
    image = slide.select_one('img')
    captions = slide.select('.tp-caption')
    item = slider_soup.new_tag('div', attrs={'class': 'md-slide' + (' is-active' if i == 0 else ''), 'style': 'background-image:url(' + image['src'] + ')', 'aria-hidden': 'false' if i == 0 else 'true'})
    copy = slider_soup.new_tag('div', attrs={'class': 'container md-slide-copy'})
    title = slider_soup.new_tag('p', attrs={'class': 'md-slide-title'})
    title.string = captions[0].get_text(' ', strip=True)
    copy.append(title)
    description = slider_soup.new_tag('p', attrs={'class': 'md-slide-description'})
    description.append(BeautifulSoup(captions[1].decode_contents(), 'html.parser'))
    copy.append(description)
    item.append(copy)
    slider_soup.select_one('.md-slides').append(item)

featured = clean(home.select_one('#sp-section-8'))
for product in featured.select('.product-block'):
    link = product.select_one('.product-name a')
    for form in product.select('form'):
        href = link['href'] if link else 'https://mirdverey-biysk.ru/catalog'
        form.replace_with(BeautifulSoup('<div class="addtocart-bar"><a class="btn btn-primary" href="' + html.escape(href, quote=True) + '">Подробнее</a></div>', 'html.parser'))
    for leftover in product.select('.vm-customfields-wrap, .vmlabel-wrap:empty'):
        leftover.decompose()

home_body = fragment(home.select_one('#sp-main-body'))
home_body = home_body.replace('href="#">Подробнее', 'href="__MD_HOME__/about">Подробнее')
directions = home.select_one('#sp-icons a.item1').find_parent('div', class_='custom')
home_directions = fragment(home.select_one('#sp-section-7')).replace(fragment(directions), '[md_product_categories]')
parts = {
    'top': str(header_top), 'header': str(header),
    'catalog_nav': fragment(home.select_one('#sp-vmmenu')),
    'sidebar': fragment(home.select_one('#sp-left')),
    'footer': fragment(home.select_one('#sp-bottom')) + fragment(home.select_one('#sp-footer')),
    'mobile_menu': fragment(home.select_one('.offcanvas-menu')),
    'messenger': fragment(home.select_one('#whatsapp_widget')),
}
footer = BeautifulSoup(parts['footer'], 'html.parser')
footer.select_one('#sp-bottom4 .custom').clear()
footer.select_one('#sp-bottom4 .custom').append('__MD_FOOTER_CONTACTS__')
parts['footer'] = str(footer)
parts['messenger'] = ''  # Rendered from the shared site settings.
# The broken source link points to a 404 component; omit it from navigation.
mobile = BeautifulSoup(parts['mobile_menu'], 'html.parser')
for link in mobile.select('a[href*="Itemid=311"]'):
    link.parent.decompose()
parts['mobile_menu'] = str(mobile)

pages = []
for path, soup in soups.items():
    main = soup.select_one('#sp-component')
    if path == '/':
        content = ''.join([
            fragment(slider_soup), fragment(home.select_one('#sp-section-6')),
            home_directions, str(featured), home_body,
            fragment(home.select_one('#sp-section-13')), '[md_brands]',
            fragment(home.select_one('#sp-section-15')),
        ])
    elif path == '/kontact':
        content = '[md_contact_details]'
    else:
        body = main.select_one('[itemprop=articleBody]') if main else None
        if body:
            # WordPress supplies the title; article content remains editable.
            content = ''.join(str(x) for x in clean(body).find('div').contents)
        else:
            content_node = main.select_one('#bd_results') if main else None
            content = fragment(content_node)
            # Keep the original archive/gallery structure, with one H1 per page.
            parsed = BeautifulSoup(content, 'html.parser')
            for title in parsed.select('h1'):
                title.decompose()
            content = str(parsed)
    title_tag = main.select_one('h1, h3') if main else None
    title = title_tag.get_text(' ', strip=True) if title_tag else soup.title.get_text(strip=True)
    description = soup.select_one('meta[name=description]')
    pages.append({
        'path': path, 'title': title,
        'seo_title': soup.title.get_text(strip=True),
        'description': description.get('content', '') if description else '',
        'content': content,
        'source_url': urljoin(SOURCE, path),
        'source_body_classes': soup.body.get('class', []),
    })
    print('Prepared', path, flush=True)

inline_styles = '\n'.join(style.get_text() for style in home.select('head > style'))
(ASSETS / 'source-inline.css').write_text(inline_styles)
styles.append('source-inline.css')
local_asset('/images/favicon.ico')
(THEME / 'data').mkdir(exist_ok=True)
(THEME / 'data/site.json').write_text(json.dumps({'styles': styles, 'parts': parts}, ensure_ascii=False, indent=2))
(DATA / 'pages.json').write_text(json.dumps(pages, ensure_ascii=False, indent=2))
failures = list({failure['url']: failure for failure in failures if failure['url'] not in assets}.values())
(DATA / 'assets-manifest.json').write_text(json.dumps({'assets': assets, 'failures': failures}, ensure_ascii=False, indent=2))
print(f'{len(pages)} pages; {len(assets)} assets; {len(failures)} asset failures')
for failure in failures:
    print('ASSET FAILURE', failure)
