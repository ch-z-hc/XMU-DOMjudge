"""使用本机预览的办赛账号和已有草稿检查日历、出题面板和测试点。不提交表单。"""
import argparse
from datetime import date, timedelta
from getpass import getpass

from playwright.sync_api import sync_playwright


def check(page, root, username, password, draft):
    page.set_default_timeout(8000)
    page.goto(root + '/login')
    page.fill('#username', username)
    page.fill('#inputPassword', password)
    page.click('button#login')
    contest = f'{root}/team/manage/contests/{draft}'
    page.goto(contest + '/edit')
    calendar = page.locator('button[aria-controls="contest-calendar"]')
    calendar.click()
    start = page.locator('#contest-date')
    expected = date.fromisoformat(start.input_value()) + timedelta(days=1)
    page.keyboard.press('ArrowRight')
    page.keyboard.press('Enter')
    assert start.input_value() == expected.isoformat()
    calendar.click()
    page.keyboard.press('Escape')
    assert not page.locator('#contest-calendar').is_visible()

    page.goto(contest + '/problems/new?mode=zip')
    for width in [320, 768, 1440]:
        page.set_viewport_size({'width': width, 'height': 820})
        for mode in ['online', 'zip', 'online']:
            tab = page.locator(f'[data-xmu-panel-tab="{mode}"]')
            tab.click()
            assert tab.get_attribute('aria-selected') == 'true'
            assert page.locator('[data-xmu-panel]:visible').count() == 1
            assert page.locator(f'[data-xmu-panel="{mode}"]').is_visible()
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        page.locator('[data-xmu-add-case]').click()
        rows = page.locator('[data-xmu-case-row]')
        assert rows.count() == 2
        sample = rows.last.get_by_role('checkbox', name='样例')
        assert not sample.is_checked()
        rows.last.locator('label').click()
        assert sample.is_checked()
        rows.first.locator('[data-xmu-remove-case]').click()
        assert rows.count() == 1 and sample.get_attribute('value') == '0'
        assert not rows.first.locator('[data-xmu-remove-case]').is_visible()


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('user')
    parser.add_argument('draft', type=int)
    parser.add_argument('--port', type=int, default=3188)
    args = parser.parse_args()
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        check(browser.new_page(locale='zh-CN'), f'http://127.0.0.1:{args.port}', args.user, getpass('办赛账号密码 '), args.draft)
        browser.close()
    print('办赛日历、出题面板和测试点增删检查通过。')
