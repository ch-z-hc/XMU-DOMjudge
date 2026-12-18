"""检查独立首页的加载、窄屏布局、访客链接和复制行为。只使用本地模拟剪贴板。"""
from argparse import ArgumentParser
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright

OJ = 'https://oj.xmuxcpc.cn'


def check(page, root):
    errors = []
    requests = []
    page.on('pageerror', lambda e: errors.append(str(e)))
    page.on('console', lambda message: errors.append(message.text) if message.type == 'error' else None)
    page.on('response', lambda r: errors.append((r.status, r.url)) if not r.ok and r.status != 304 else None)
    page.on('requestfailed', lambda r: errors.append((r.url, r.failure)))
    page.on('request', lambda r: requests.append((r.method, r.url, r.resource_type)))
    page.add_init_script("""
        Object.defineProperty(navigator, 'clipboard', {value: {
            async writeText(value) { window.copied = value; }
        }});
    """)
    res = page.goto(root + '/', wait_until='networkidle')
    assert res.status == 200 and page.url == root + '/'
    assert 'set-cookie' not in res.all_headers()
    assert page.title() == 'XMU XCPC'
    assert not page.locator('form, iframe, script:not([src]), input, [data-update-url], .xmu-jury-link, .xmu-account-name').count()
    assert page.locator('#menuDefault .header').get_attribute('href') == '/'
    assert page.locator('#server-time').inner_text()
    if 'server-timing' in res.all_headers():
        assert page.locator('#clock-label').inner_text() == 'Server time:'
    assert page.locator('.home-intro img').evaluate('img => img.complete && img.naturalWidth === 600')
    assert page.locator('.home-season-heading a').first.inner_text().replace('\n', '').endswith('需校园网')
    links = page.locator('a').evaluate_all('els => els.map(a => a.getAttribute("href"))')
    assert all(x in ['/', 'https://beian.miit.gov.cn/'] or x.startswith(OJ + '/') for x in links)
    for path in ['/p', '/contests', '/submissions', '/rating', '/seasons', '/login?contests=1']:
        assert page.locator(f'#menuDefault a[href="{OJ + path}"]').is_visible(), links
    rows = page.locator('.xmu-home tbody tr')
    assert rows.count() == 3
    for row in rows.all():
        year = row.locator('a').inner_text()[:4]
        assert row.locator('a').get_attribute('href') == OJ + '/seasons?year=' + year
        assert len(row.locator('td').all_inner_texts()) == 4
    for width in [320, 360, 390, 768, 1024, 1440]:
        page.set_viewport_size({'width': width, 'height': 900})
        page.evaluate('document.fonts.ready')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), width
        assert page.locator('#menuDefault').evaluate('el => el.scrollWidth <= el.clientWidth && el.offsetHeight <= 90'), width
        assert page.locator('.xmu-home table, .home-contact, .home-intro img, .home-season-heading a, #menuDefault a').evaluate_all(
            'els => els.every(el => el.getBoundingClientRect().left >= 0 && el.getBoundingClientRect().right <= innerWidth)'), width
        assert page.locator('.home-contact button').evaluate_all(
            '([a, b]) => a.offsetTop === b.offsetTop && a.offsetLeft + a.offsetWidth < b.offsetLeft'), width
        assert page.locator('h2#home-training').evaluate(
            'el => el.getBoundingClientRect().right <= el.nextElementSibling.getBoundingClientRect().left'), width
        page.evaluate("window.scrollTo({top: document.documentElement.scrollHeight, behavior: 'instant'})")
        assert rows.last.evaluate('el => el.getBoundingClientRect().bottom <= innerHeight + 1'), width
        page.evaluate("window.scrollTo({top: 0, behavior: 'instant'})")
    assert page.evaluate("""() => ['XMU Maple Mono', 'Icons', 'outline-icons'].every(
        name => [...document.fonts].some(face => face.family.includes(name) && face.status === 'loaded'))""")
    for button in page.locator('.home-contact button').all():
        button.press('Enter')
        assert page.evaluate('window.copied') == button.locator('strong').inner_text()
        assert button.locator('[role=status]').inner_text() == '已复制'
    page.evaluate("""() => {
        navigator.clipboard.writeText = async () => { throw new Error('denied'); };
        document.execCommand = () => false;
    }""")
    button = page.locator('.home-contact button').first
    button.click()
    assert button.locator('[role=status]').inner_text() == '已选中，请复制'
    assert page.evaluate('getSelection().toString()') == button.locator('strong').inner_text()
    for method, url, kind in requests:
        assert method == 'GET' and urlsplit(url).netloc == urlsplit(root).netloc, url
        assert kind not in ('fetch', 'xhr', 'websocket', 'eventsource'), url
    assert not errors, errors
    print(len(requests), '个请求，全部同源。', rows.all_inner_texts())


if __name__ == '__main__':
    cli = ArgumentParser(description=__doc__)
    cli.add_argument('root', help='静态页预览地址或已上线的根域')
    args = cli.parse_args()
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        check(browser.new_page(), args.root.rstrip('/'))
        browser.close()
