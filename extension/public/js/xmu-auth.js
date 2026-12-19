(() => {
    'use strict';
    const options = document.currentScript.dataset;
    const username = document.querySelector('main #username');
    if (username) {
        const team = username.form.querySelector('input[name="_failure_path"]');
        const label = team ? '个人用户名或邮箱' : '用户名或邮箱';
        username.placeholder = label;
        username.setAttribute('aria-label', label);
        username.autocapitalize = 'none';
        username.spellcheck = false;
        if (team && !document.querySelector('main .xmu-forgot')) {
            const link = document.createElement('a');
            link.href = options.reset;
            link.className = 'xmu-forgot';
            link.textContent = '忘记密码？';
            username.form.after(link);
        }
    }

    const email = document.getElementById('reg-email');
    if (email && options.verified) {
        email.value = options.verified;
        email.readOnly = true;
        const link = document.createElement('a');
        link.href = options.change;
        link.className = 'xmu-change-email';
        link.textContent = '更换邮箱';
        email.labels[0].before(link);
        email.labels[0].textContent = '已验证邮箱';
    }

    for (const field of document.querySelectorAll('main input[type="password"]')) {
        let wrapper = field.closest('.ui.input');
        if (!wrapper) {
            wrapper = document.createElement('div');
            field.before(wrapper);
            wrapper.append(field);
        }
        wrapper.classList.add('xmu-password');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'xmu-reveal';
        button.setAttribute('aria-controls', field.id);
        const label = field.labels[0]?.textContent || field.getAttribute('aria-label') || '密码';
        const toggle = visible => {
            field.type = visible ? 'text' : 'password';
            button.textContent = visible ? '隐藏' : '显示';
            button.setAttribute('aria-label', button.textContent + label);
        };
        toggle(false);
        button.addEventListener('click', () => {
            toggle(field.type === 'password');
        });
        field.form.addEventListener('submit', () => toggle(false));
        window.addEventListener('pagehide', () => toggle(false));
        wrapper.append(button);
    }

    const send = document.getElementById('send-code');
    if (!send) return;
    const address = document.getElementById('mail-address');
    const confirm = document.getElementById('confirm-code');
    send.addEventListener('click', event => {
        if (!address.reportValidity()) event.preventDefault();
    });
    send.form.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing && event.target.tagName === 'INPUT') {
            event.preventDefault();
            if (event.target === address && !send.disabled) send.click();
            else confirm.click();
        }
    });
    if (send.dataset.sent === '1') {
        const until = Date.now() + 60000;
        const tick = () => {
            const seconds = Math.ceil((until - Date.now()) / 1000);
            send.disabled = seconds > 0 && address.value === address.defaultValue;
            send.textContent = send.disabled ? seconds + ' 秒后重发' : '重新发送';
            if (seconds <= 0) clearInterval(timer);
        };
        const timer = setInterval(tick, 1000);
        address.addEventListener('input', tick);
        tick();
    }
})();
