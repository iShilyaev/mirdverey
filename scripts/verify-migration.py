#!/usr/bin/env python3
"""Check migrated routes, metadata and local resources against the import file."""
import json
import os
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import quote, unquote, urlsplit, urlunsplit
from urllib.request import urlopen

from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parents[1]
BASE = os.environ.get('WP_URL', 'http://localhost:8082').rstrip('/')
pages = json.loads((ROOT / 'migration/pages.json').read_text())


def fetch(url):
    parsed = urlsplit(url)
    encoded = urlunsplit((parsed.scheme, parsed.netloc, quote(unquote(parsed.path), safe="/:@-._~!$&'()*+,;="), parsed.query, parsed.fragment))
    with urlopen(encoded, timeout=25) as response:
        return response.status, response.read(), response.geturl()


def check_page(page):
    problems = []
    try:
        status, raw, final = fetch(BASE + page['path'])
        content = raw.decode()
        soup = BeautifulSoup(content, 'html.parser')
        headings = soup.select('h1')
        if len(headings) != 1 or headings[0].get_text(' ', strip=True) != page['title']:
            problems.append('H1 differs from source')
        if '__MD_' in content:
            problems.append('Unresolved migration placeholder')
        canonical = soup.select_one('link[rel=canonical]')
        robots = soup.select_one('meta[name=robots]')
        noindex = robots and 'noindex' in robots.get('content', '')
        # Yoast deliberately omits canonical on the noindex local environment.
        if canonical and canonical.get('href', '').rstrip('/') != (BASE + page['path']).rstrip('/'):
            problems.append('Canonical does not match local route')
        if not canonical and not noindex:
            problems.append('Canonical missing on an indexable page')
        og_url = soup.select_one('meta[property="og:url"]')
        if not og_url or og_url.get('content', '').rstrip('/') != (BASE + page['path']).rstrip('/'):
            problems.append('Open Graph URL does not match local route')
        if not soup.title or soup.title.get_text() != page['seo_title']:
            problems.append('SEO title differs from source')
        if page['description']:
            meta = soup.select_one('meta[name=description]')
            if not meta or meta.get('content') != page['description']:
                problems.append('SEO description differs from source')
        if soup.select('script[src*="mirdverey-biysk.ru"], script[src*="metrika"], script[src*="borisbot"]'):
            problems.append('Legacy source script included')
        assets = {tag.get('src') or tag.get('href') for tag in soup.select('img[src],script[src],link[rel=stylesheet],a[data-md-lightbox]')}
        local_assets = {url for url in assets if url and url.startswith(BASE + '/')}
        print(status, page['path'], problems or 'OK', flush=True)
        return {'path': page['path'], 'status': status, 'problems': problems}, local_assets
    except Exception as error:
        return {'path': page['path'], 'status': 0, 'problems': [str(error)]}, set()


def check_asset(url):
    try:
        status, _, _ = fetch(url)
        return None if status == 200 else {'url': url, 'error': status}
    except Exception as error:
        return {'url': url, 'error': str(error)}


resources = set()
results = []
with ThreadPoolExecutor(max_workers=3) as pool:
    for result, urls in pool.map(check_page, pages):
        results.append(result)
        resources.update(urls)
with ThreadPoolExecutor(max_workers=3) as pool:
    failures = [error for error in pool.map(check_asset, sorted(resources)) if error]
report = {
    'pages_checked': len(results),
    'page_issues': [result for result in results if result['problems']],
    'resources_checked': len(resources),
    'resource_failures': failures,
}
(ROOT / 'migration/verification.json').write_text(json.dumps(report, ensure_ascii=False, indent=2))
print(json.dumps(report, ensure_ascii=False, indent=2))
if report['page_issues'] or failures:
    raise SystemExit(1)
