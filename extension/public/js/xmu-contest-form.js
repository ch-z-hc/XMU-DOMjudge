function initContestForm(editor) {
    if (!editor || editor.dataset.xmuInit === '1') return;
    editor.dataset.xmuInit = '1';
    const opener = document.activeElement;
    const start = editor.querySelector('#contest_starttimeString');
    const date = editor.querySelector('#contest-date');
    const time = editor.querySelector('#contest-time');
    const toggle = editor.querySelector('.contest-date button');
    const calendar = editor.querySelector('#contest-calendar');
    const days = editor.querySelector('#contest-days');
    if (!start || !date || !time || !toggle || !calendar || !days) return;
    const [previous, next] = calendar.querySelectorAll('button');

    // 日期只做日历运算，提交的时分始终为北京时间。
    const iso = day => day.toISOString().slice(0, 10);
    const parse = value => new Date(value + 'T00:00:00Z');
    const today = () => iso(new Date(Date.now() + 8 * 3600000));
    const monthTitle = new Intl.DateTimeFormat('zh-CN', { year: 'numeric', month: 'long', timeZone: 'UTC' });
    const formatDate = value => value.replace(/^(\d{4})(\d{2})(\d{2})$/, '$1-$2-$3');
    const formatTime = value => value.replace(/^(\d{1,2}):?(\d{2})$/, (_, h, m) => h.padStart(2, '0') + ':' + m);

    function sync() {
        const d = formatDate(date.value);
        const t = formatTime(time.value);
        const day = parse(d);
        const validDate = !isNaN(day) && iso(day) === d;
        const validTime = /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(t);
        date.setCustomValidity(d && !validDate ? '请按 YYYY-MM-DD 格式填写日期。' : '');
        time.setCustomValidity(t && !validTime ? '请填写 00:00 至 23:59 之间的时间。' : '');
        start.value = validDate && validTime ? d + 'T' + t : '';
    }

    function close() {
        calendar.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
    }

    function show(day, focus = true) {
        const current = today();
        const cursor = new Date(day);
        cursor.setUTCDate(1);
        const month = cursor.getUTCMonth();
        calendar.querySelector('strong').textContent = monthTitle.format(cursor);
        days.replaceChildren();
        for (; cursor.getUTCMonth() === month; cursor.setUTCDate(cursor.getUTCDate() + 1)) {
            const value = iso(cursor);
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = cursor.getUTCDate();
            button.dataset.date = value;
            button.setAttribute('aria-label', value);
            button.setAttribute('aria-pressed', String(value === date.value));
            if (value === current) button.setAttribute('aria-current', 'date');
            if (cursor.getUTCDate() === 1) button.style.gridColumnStart = (cursor.getUTCDay() + 6) % 7 + 1;
            button.tabIndex = cursor.getUTCDate() === day.getUTCDate() ? 0 : -1;
            days.append(button);
        }
        calendar.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        if (focus) days.querySelector('[tabindex="0"]').focus();
    }

    function stepMonth(delta, focus) {
        const day = parse(days.firstElementChild.dataset.date);
        day.setUTCMonth(day.getUTCMonth() + delta);
        show(day, focus);
    }

    toggle.addEventListener('click', () => {
        if (!calendar.hidden) return close();
        show(parse(date.validity.valid ? formatDate(date.value) : today()));
    });
    previous.addEventListener('click', () => stepMonth(-1, false));
    next.addEventListener('click', () => stepMonth(1, false));
    days.addEventListener('click', event => {
        if (!event.target.dataset.date) return;
        date.value = event.target.dataset.date;
        sync();
        close();
        time.focus();
        time.select();
    });
    editor.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !calendar.hidden) {
            event.stopPropagation();
            event.preventDefault();
            close();
            toggle.focus();
            return;
        }
        if (!event.target.dataset.date) return;
        const step = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7}[event.key];
        if (!step && !['PageUp', 'PageDown'].includes(event.key)) return;
        event.preventDefault();
        if (!step) return stepMonth(event.key === 'PageUp' ? -1 : 1, true);
        const day = parse(event.target.dataset.date);
        day.setUTCDate(day.getUTCDate() + step);
        show(day);
    }, true);

    [date.value, time.value = ''] = start.value.split('T');
    if (start.labels && start.labels[0]) start.labels[0].htmlFor = date.id;
    start.type = 'hidden';
    date.parentElement.hidden = time.hidden = false;
    date.required = time.required = true;
    for (const input of [date, time]) {
        input.addEventListener('input', sync);
        input.addEventListener('change', () => {
            input.value = input === date ? formatDate(input.value) : formatTime(input.value);
            sync();
        });
        input.addEventListener('focus', close);
    }
    editor.addEventListener('click', event => {
        if (!calendar.hidden && !calendar.contains(event.target) && !toggle.contains(event.target)) close();
    });
    if (start.form) start.form.addEventListener('submit', sync);
    if (editor.classList.contains('modal')) {
        editor.addEventListener('hidden.bs.modal', () => opener?.focus?.({preventScroll: true}), {once: true});
    }
    sync();
}

document.addEventListener('show.bs.modal', event => {
    if (event.target.matches('.xmu-contest-form')) initContestForm(event.target);
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.xmu-contest-form-inline').forEach(initContestForm);
});

const contestEditor = document.querySelector('.xmu-contest-form.contest-direct');
if (contestEditor) {
    const back = contestEditor.querySelector('.contest-actions a').href;
    contestEditor.addEventListener('hidden.bs.modal', () => location.replace(back), {once: true});
    contestEditor.classList.remove('contest-direct');
    new bootstrap.Modal(contestEditor).show();
}

// Semantic UI 按点击顺序显示标签，原生多选框默认按选项顺序提交。
function initProblemOrder(select) {
    const dropdown = select.closest('div.ui.dropdown');
    if (!dropdown) return;
    const labels = () => Array.from(dropdown.querySelectorAll(':scope > .label[data-value]'));
    function renumber() {
        const list = labels();
        list.forEach((label, index) => {
            let number = index + 1, prefix = '';
            while (number) {
                number--;
                prefix = String.fromCharCode(65 + number % 26) + prefix;
                number = Math.floor(number / 26);
            }
            label.dataset.letter = prefix;
            if (!label.querySelector('button')) {
                for (const direction of [-1, 1]) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.dir = String(direction);
                    button.textContent = direction < 0 ? '←' : '→';
                    button.setAttribute('aria-label', (direction < 0 ? '前移' : '后移') + ' #' + label.dataset.value);
                    button.addEventListener('click', event => {
                        event.stopPropagation();
                        const items = labels();
                        const neighbor = items[items.indexOf(label) + direction];
                        if (!neighbor) return;
                        if (direction < 0) neighbor.before(label);
                        else neighbor.after(label);
                        button.focus();
                    });
                    label.querySelector('.delete').before(button);
                }
            }
            const prevBtn = label.querySelector('button[data-dir="-1"]');
            const nextBtn = label.querySelector('button[data-dir="1"]');
            if (prevBtn) prevBtn.disabled = index === 0;
            if (nextBtn) nextBtn.disabled = index === list.length - 1;
        });
    }
    new MutationObserver(renumber).observe(dropdown, {childList: true});
    renumber();
    select.form.addEventListener('formdata', event => {
        const selected = new Set(Array.from(select.selectedOptions, option => option.value));
        const order = labels().map(label => label.dataset.value).filter(id => selected.delete(id));
        if (selected.size) return;
        event.formData.delete(select.name);
        order.forEach(id => event.formData.append(select.name, id));
    });
}
