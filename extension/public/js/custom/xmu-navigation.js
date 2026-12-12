document.addEventListener('click', async event => {
    const link = event.target.closest('.modal [data-xmu-version]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const body = link.closest('.modal-body');
    if (body.ariaBusy === 'true') return;
    body.ariaBusy = 'true';
    try {
        const response = await fetch(link.href, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const code = doc.querySelector('.modal-body .xmu-code');
        if (!response.ok || !code) throw new Error();
        body.replaceChildren(code);
        code.querySelector('[aria-current="true"]')?.focus();
    } catch {
        location.assign(link.href);
    } finally {
        body.ariaBusy = 'false';
    }
});

document.addEventListener('change', event => {
    const select = event.target.closest('[data-source-file]');
    if (!select) return;
    const viewer = select.closest('.xmu-source');
    viewer.querySelectorAll('pre').forEach((pre, index) => {
        pre.hidden = index !== select.selectedIndex;
    });
    viewer.querySelector('[data-copy-source] span').textContent = '复制';
});

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-copy-source]');
    if (!button) return;
    const content = button.closest('.xmu-source').querySelector('pre:not([hidden]) code');
    const label = button.querySelector('span');
    try {
        await navigator.clipboard.writeText(content.textContent);
        label.textContent = '已复制';
    } catch {
        window.getSelection().selectAllChildren(content);
        label.textContent = '已选中，请手动复制';
    }
    setTimeout(() => { label.textContent = '复制'; }, 2200);
});

// 公开榜的提交记录由 DOMjudge 异步插入，接口使用语言 ID。
function formatPublicLanguages(container) {
    if (!container) return;
    const names = new Map([['py3', 'Python 3'], ['python3', 'Python 3'], ['cpp', 'C++']]);
    const format = () => {
        container.querySelectorAll('[data-language-id]').forEach(cell => {
            const name = names.get(cell.textContent.trim());
            if (name) cell.textContent = name;
        });
    };
    format();
    new MutationObserver(format).observe(container, {childList: true});
}
document.addEventListener('DOMContentLoaded', () => {
    // 原生榜单只局部刷新表格。到结束或解冻时间后同步导航，避开正在填写的弹窗。
    const remaining = Number(document.querySelector('[data-phase-change]')?.dataset.phaseChange);
    if (remaining > 0 && remaining < 2147480) {
        setTimeout(() => {
            const modal = document.querySelector('.modal.show');
            if (modal) modal.addEventListener('hidden.bs.modal', () => location.reload(), {once:true});
            else location.reload();
        }, (remaining + 1) * 1000);
    }
    formatPublicLanguages(document.querySelector('#submission-list-item')?.closest('[data-submissions-url]'));
});
// DOMjudge 从同一个文件控件读取源码并生成提交确认。切换到粘贴时暂存原文件。
const practiceDrafts = new WeakMap();
function syncPracticeSource(event) {
    const input = event.target;
    if (event.type === 'input' && !input.matches('[data-xmu-paste]')) return;
    if (event.type === 'change' && !input.matches('#submit_problem_language, .xmu-source-methods input')) return;
    const form = input.form;
    const paste = form?.querySelector('[data-xmu-paste]');
    if (!paste) return;
    const file = form.querySelector('#submit_problem_code');
    const language = form.querySelector('#submit_problem_language');
    if (input.name === 'source_mode') {
        const editing = input.value === 'paste';
        const entry = form.querySelector('#submit_problem_entry_point');
        const previous = editing ? file : paste;
        const next = editing ? paste : file;
        practiceDrafts.set(previous, { files: editing ? file.files : null, language: language.value, entry: entry.value });
        const saved = practiceDrafts.get(next);
        form.querySelector('#xmu-upload').hidden = editing;
        paste.hidden = paste.disabled = !editing;
        file.required = !editing;
        if (!editing && saved) file.files = saved.files;
        if (saved && (!editing || paste.value)) {
            language.value = saved.language;
            language.dispatchEvent(new Event('change', { bubbles: true }));
            entry.value = saved.entry;
            return;
        }
    }
    if (paste.disabled) return;
    const files = new DataTransfer();
    const ext = language.selectedOptions[0]?.dataset.ext;
    const hasCode = paste.value.trim().length > 0;
    paste.setCustomValidity(paste.value && !hasCode ? '请输入代码。' : '');
    if (hasCode && ext) files.items.add(new File([paste.value], 'Main.' + ext, {type:'text/plain'}));
    file.files = files.files;
}
document.addEventListener('input', syncPracticeSource);
document.addEventListener('change', syncPracticeSource);

// Submissions 的题格与下方提交表共用同一批可见记录。局部刷新后再取当前表格。
document.addEventListener('click', event => {
    const cell = event.target.closest('#teamscoresummary [data-xmu-attempts]');
    if (!cell) return;
    const table = document.getElementById('xmu-submissions');
    if (!table) return;
    const rows = Array.from(table.tBodies[0].rows).filter(row => row.dataset.problem === cell.dataset.xmuAttempts);
    if (!rows.length) return;
    event.preventDefault();
    const detail = 'a[data-ajax-modal][href]';
    const only = rows.length === 1 && rows[0].querySelector(detail);
    if (only) {
        only.click();
        return;
    }

    const dialog = document.getElementById('xmu-attempt-list').content.firstElementChild.cloneNode(true);
    const list = table.cloneNode(false);
    list.removeAttribute('id');
    list.append(table.tHead.cloneNode(true));
    const body = list.createTBody();
    const problem = rows[0].querySelector('.probid a');
    dialog.querySelector('.modal-title').textContent = problem.querySelector('strong').textContent + ' · ' + problem.dataset.problemName;
    dialog.querySelector('.modal-body').append(list);
    document.body.append(dialog);
    const modal = new bootstrap.Modal(dialog);
    for (const row of rows) {
        const copy = row.cloneNode(true);
        copy.removeAttribute('id');
        copy.addEventListener('click', click => {
            const link = click.target.closest(detail);
            if (!link) return;
            click.preventDefault();
            click.stopPropagation();
            // 先关列表，再交由原生行链接打开详情，避免两层弹窗叠在一起。
            dialog.addEventListener('hidden.bs.modal', () => {
                const original = document.getElementById(row.id)?.querySelector(detail);
                if (original?.href === link.href) original.click();
            }, {once:true});
            modal.hide();
        });
        body.append(copy);
    }
    dialog.addEventListener('hidden.bs.modal', () => {
        modal.dispose();
        dialog.remove();
        cell.focus({preventScroll:true});
    }, {once:true});
    modal.show();
});

document.addEventListener('shown.bs.modal', event => {
    if (event.target.querySelector('[data-problem-badge]')) {
        formatPublicLanguages(event.target.querySelector('.modal-body'));
    }
});
