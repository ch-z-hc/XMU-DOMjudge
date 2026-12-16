"""用 Chromium 只读检查已有示例题的 XMU Judge 实例。需要 Python Playwright。"""
import argparse
from io import BytesIO
from urllib.parse import urlencode
from zipfile import ZipFile

from playwright.sync_api import sync_playwright


def check(page, root):
    def visit(path):
        response = page.goto(root + path)
        assert response.ok, (path, response.status)
        page.evaluate('document.fonts.ready')
        assert page.locator('#menuDefault').count() == 1, path
        assert page.locator('html').get_attribute('lang') == 'zh-CN', path

    visit('/public/contests')
    assert not page.locator('script[src*="/katex/"]').count()
    assert not page.locator('[data-xmu-contest-row] a').filter(has_text='榜单').count()
    archive = page.locator('[data-xmu-contest-row] a[href^="/public/practice/"]').first
    if archive.count():
        contest_path = archive.get_attribute('href')
        archive.click()
        page.wait_for_url(root + contest_path, wait_until='load')
        menu = page.locator('#menuDefault').text_content()
        assert '全部比赛' not in menu and 'Scoreboard' in menu
        page.locator('.problem-list a:has-text("statement")').first.click()
        back = page.get_by_role('link', name='返回比赛', exact=True)
        back.wait_for()
        assert back.get_attribute('href') == contest_path
        back.click()
        page.wait_for_url(root + contest_path, wait_until='load')
        assert page.locator('.problem-list').is_visible()

        board_path = page.locator('#menuDefault a:has-text("Scoreboard")').get_attribute('href')
        assert page.goto(root + board_path).ok
        profile = page.locator('a[href^="/public/team/"]').first
        if profile.count():
            visit(profile.get_attribute('href'))
            for width in [1440, 390]:
                page.set_viewport_size({'width': width, 'height': 844})
                assert page.evaluate("""() => {
                    const menu = document.querySelector('#menuDefault').getBoundingClientRect();
                    const heading = document.querySelector('main h1').getBoundingClientRect();
                    return menu.top === 0 && menu.width >= document.documentElement.clientWidth
                        && menu.bottom < heading.top && document.documentElement.scrollWidth <= innerWidth;
                }"""), width
        visit('/public/contests')

    divisions = {'xmu-solo': 'Individual', 'xmu-team': 'Team'}
    for group, label in divisions.items():
        page.locator('#select_category').click()
        page.locator(f'[data-xmu-filter="{group}"]').click()
        assert page.locator('[data-xmu-filter-label]').inner_text().strip() == label
        assert not page.locator(f'[data-xmu-contest-row]:not([data-xmu-division="{group}"]):visible').count()
        rows = page.locator(f'[data-xmu-division="{group}"]')
        assert rows.locator('td:first-child:visible').all_inner_texts() == [label] * rows.count()

    for group, label in divisions.items():
        visit('/public/rating/' + group.removeprefix('xmu-'))
        assert page.locator('.xmu-rating-nav a[aria-current="page"]').inner_text().strip() == label
        toggle = page.locator('.xmu-rating-row button[aria-controls]').first
        if toggle.count():
            detail_id = '#' + toggle.get_attribute('aria-controls')
            details = page.locator(detail_id)
            toggle.click()
            page.locator(detail_id + '.collapse.show').wait_for()
            assert 1 <= details.locator('.xmu-stage-detail tbody tr').count() <= 8
            for width in [320, 1440]:
                page.set_viewport_size({'width': width, 'height': 844})
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), width
                assert details.locator('tbody tr:first-child td:nth-child(7)').is_visible()
            toggle.click()
            details.wait_for(state='hidden')
        else:
            assert page.get_by_text('本赛季还没有符合计分条件的').is_visible()

    visit('/login?contests=1')
    visit('/public/p')
    rows = page.locator('[data-xmu-prob-row]')
    assert rows.count(), '需要至少一道公开的归档题'
    first = rows.first.locator('a').first
    problem_id = first.get_attribute('href').split('/')[-1]
    title = first.inner_text().strip()
    search = page.locator('[data-xmu-prob-search]')
    for width in [320, 360, 390, 430, 767, 768, 1440]:
        page.set_viewport_size({'width': width, 'height': 844})
        assert page.evaluate("""() => [...document.querySelectorAll('#menuDefault a')].every(a => {
            const r = a.getBoundingClientRect();
            return r.left >= 0 && r.right <= document.documentElement.clientWidth && r.height > 0;
        })"""), width
        search.fill('XMU-NO-MATCH-3a07')
        assert not page.locator('[data-xmu-prob-row]:visible').count(), width
        search.fill(title)
        assert first.is_visible(), width
        search.fill('')

    visit('/public/p/' + problem_id)
    assert page.locator(f'a[href*="login?problem={problem_id}"]').count()
    data_path = f'/public/p/{problem_id}/testdata'
    page.set_viewport_size({'width': 320, 'height': 844})
    data_link = page.get_by_role('link', name='测试数据', exact=True)
    assert data_link.get_attribute('href') == data_path
    assert page.evaluate('document.body.scrollWidth <= innerWidth')
    visit(data_path)
    assert not page.locator('#form_upload').count()
    full = page.request.get(root + data_path + '/download')
    assert full.ok and full.headers['content-type'].startswith('application/zip')
    with ZipFile(BytesIO(full.body())) as files:
        assert files.testzip() is None
        links = page.locator('a[download][href*="/download/"][aria-label]')
        assert len(files.namelist()) == links.count() > 0
        for link in (links.first, links.last):
            resp = page.request.get(root + link.get_attribute('href'))
            name = link.get_attribute('aria-label').removeprefix('下载 ')
            assert resp.ok and resp.body() == files.read(name)
    results = []
    for value in [problem_id, '#' + problem_id, 'invalid-id']:
        visit('/public/submissions?' + urlencode({'problem_id': value}))
        records = page.locator('tbody tr td:first-child').all_inner_texts()
        if value == 'invalid-id':
            assert not records and page.locator('[role="alert"]').count()
        else:
            results.append(records)
    assert results[0] == results[1], '带 # 的题号和数字题号查询不一致'


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('url', nargs='?', default='http://127.0.0.1:3188')
    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        page = browser.new_page(is_mobile=True, has_touch=True, locale='zh-CN',
                                viewport={'width': 390, 'height': 844})
        page.set_default_timeout(8000)
        check(page, parser.parse_args().url.rstrip('/'))
        browser.close()
    print('公开页、手机导航、比赛筛选、赛季积分、题面返回、题库搜索、数据下载和评测查询检查通过。')
