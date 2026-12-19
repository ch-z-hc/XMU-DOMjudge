"""在 DOMserver 的 etc 目录中原子更新发信配置，不在命令行接收凭据。"""
import argparse
from getpass import getpass
import json
import os
from pathlib import Path
import re
import smtplib
import ssl
import sys
import tempfile


def ask(prompt, default=''):
    return input(prompt + (f' [{default}]' if default else '') + '  ').strip() or default


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--xmu-student', action='store_true', help='使用厦大学生邮箱的加密 SMTP 服务')
    parser.add_argument('directory', nargs='?', type=Path, default=Path('/var/lib/xmu-judge/domserver/etc'))
    args = parser.parse_args()
    directory = args.directory.resolve(strict=True)
    if not sys.stdin.isatty() or not (directory / 'symfony_app.secret').is_file():
        parser.error('请在交互终端运行，并指定 DOMserver 的 etc 目录。')
    # 校方 SMTP 的 CNAME 目标与服务证书一致，始终验证 TLS 主机名。
    host = 'mail-edu1.icoremail.net' if args.xmu_student else ask('SMTP 服务器域名')
    if not re.fullmatch(r'[a-zA-Z0-9.-]+', host):
        parser.error('请只输入 SMTP 服务器域名。')
    mode = 'tls' if args.xmu_student else ask('加密方式，输入 tls（直接加密）或 starttls（连接后升级）', 'tls').lower()
    if mode not in ('tls', 'starttls'):
        parser.error('请选择 tls 或 starttls。')
    port = '465' if args.xmu_student else ask('端口', '465' if mode == 'tls' else '587')
    if not port.isdecimal() or not 0 < int(port) < 65536:
        parser.error('端口无效。')
    port = int(port)
    sender = ask('发件邮箱')
    if not re.fullmatch(r'[\w.+-]+@[\w.-]+\.[a-zA-Z]{2,}', sender, re.ASCII):
        parser.error('发件邮箱格式有误。')
    username = ask('SMTP 登录名，回车使用发件邮箱') or sender
    password = getpass('SMTP 授权码或专用密码（输入时不显示）  ')
    if not password:
        parser.error('授权码不能为空。')
    context = ssl.create_default_context()
    try:
        connection = (smtplib.SMTP_SSL(host, port, timeout=12, context=context) if mode == 'tls'
                      else smtplib.SMTP(host, port, timeout=12))
        with connection as smtp:
            if mode == 'starttls':
                smtp.starttls(context=context)
            smtp.login(username, password)
    except smtplib.SMTPAuthenticationError:
        sys.exit('SMTP 登录失败，请核对登录名、授权码和发信权限。未修改配置。')
    except (OSError, ValueError, smtplib.SMTPException):
        sys.exit('SMTP 连接失败，请核对域名、端口、加密方式和证书。未修改配置。')

    config = dict(host=host, port=port, mode=mode, sender=sender, username=username, password=password)
    with tempfile.NamedTemporaryFile(mode='w', dir=directory, delete=False) as out:
        path = Path(out.name)
        try:
            json.dump(config, out)
            out.flush()
            os.fchown(out.fileno(), -1, directory.stat().st_gid)
            os.fchmod(out.fileno(), 0o640)
            os.replace(path, directory / 'xmu-mail.json')
        finally:
            path.unlink(missing_ok=True)
    print('SMTP 身份验证通过，配置已保存。未发送测试邮件。')


if __name__ == '__main__':
    main()
