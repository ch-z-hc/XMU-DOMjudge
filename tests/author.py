"""使用本机预览的办赛账号和已有草稿检查日历、出题面板和测试点。不提交表单。"""
import argparse
from datetime import date, timedelta
from getpass import getpass

from playwright.sync_api import sync_playwright


def check_statement(page):
    desc = page.locator('#xmu-p-desc')
    raw = page.locator('#xmu-p-stmt')
    split_mode = page.locator('[data-loj-stmt-mode=split]')
    raw_mode = page.locator('[data-loj-stmt-mode=raw]')
    desc.fill('第一稿')
    raw_mode.click()
    assert raw.input_value() == '第一稿' and raw.evaluate('el => el.required')
    split_mode.click()
    desc.fill('第二稿')
    page.locator('#xmu-p-input').fill('一行')
    raw_mode.click()
    assert raw.input_value() == '第二稿\n\n## 输入格式\n\n一行'
    raw.fill('第三稿\n\n## 输出格式\n\n一行')
    split_mode.click()
    assert desc.input_value() == '第三稿' and desc.evaluate('el => el.required')
    assert page.locator('#xmu-p-input').input_value() == ''
    assert page.locator('#xmu-p-output').input_value() == '一行'
    for text in ['第一段\n\n## 输入格式\n\n甲\n\n## 输入格式\n\n乙', '    代码\n\n~~~\n\n## 输入格式\n\n~~~\n']:
        raw_mode.click()
        raw.fill(text)
        split_mode.click()
        assert desc.input_value() == text
        raw_mode.click()
        assert raw.input_value() == text
    split_mode.click()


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
    tabs = page.get_by_role('tablist', name='添加题目方式')
    tabs.get_by_role('tab', selected=True).press('ArrowLeft')
    assert page.locator('[data-xmu-panel-tab=online]:focus').is_visible()
    check_statement(page)
    for width in [320, 390, 768, 1440]:
        page.set_viewport_size({'width': width, 'height': 820})
        for mode in ['online', 'zip', 'online']:
            tab = page.locator(f'[data-xmu-panel-tab="{mode}"]')
            tab.click()
            assert tab.get_attribute('aria-selected') == 'true'
            assert page.locator('[data-xmu-panel]:visible').count() == 1
            assert page.locator(f'[data-xmu-panel="{mode}"]').is_visible()
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
            assert page.locator('.xmu-author-tabs').evaluate('el => el.scrollWidth <= el.clientWidth + 1')
            assert tab.evaluate('el => el.tabIndex === 0 && !document.getElementById(el.getAttribute("aria-controls")).hidden')
        page.locator('[data-xmu-add-case]').click()
        rows = page.locator('[data-xmu-case-row]')
        assert rows.count() == 2
        sample = rows.last.get_by_role('checkbox', name='样例')
        assert not sample.is_checked()
        assert rows.last.get_by_role('textbox', name='输入').evaluate('el => el === document.activeElement')
        assert rows.last.get_by_role('textbox', name='输出').is_visible()
        assert rows.last.get_by_role('button', name='删除测试点 #2').is_visible()
        rows.last.locator('.checkbox label').click()
        assert sample.is_checked()
        rows.first.locator('[data-xmu-remove-case]').click()
        assert rows.count() == 1 and sample.get_attribute('value') == '0'
        assert not rows.first.locator('[data-xmu-remove-case]').is_visible()
        assert rows.first.get_attribute('aria-label') == '测试点 #1'
        assert rows.first.get_by_role('textbox', name='输入').evaluate('el => el === document.activeElement')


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
    print('办赛日历、题面双向切换和测试点增删检查通过。')
