(() => {
    'use strict';
    const form = document.getElementById('submit_code');
    if (!form) return;
    const language = form.querySelector('#xmu-submit-lang');
    const menu = form.querySelector('#languages-menu');
    const code = form.querySelector('#xmu-submit-code');
    const mount = form.querySelector('#editor');
    const file = form.querySelector('#answer');
    const status = form.querySelector('#xmu-submit-error');
    const send = form.querySelector('button[type=submit]');
    const modes = form.querySelectorAll('[data-source]');
    const limit = Number(form.dataset.limit);
    let editor, loading = false;
    const activeLanguage = () => menu.querySelector('.item.active');

    function summary() {
        const source = file.disabled ? '在线编辑' : (file.files[0]?.name || '上传文件');
        form.querySelector('#xmu-submit-summary').textContent =
            '#' + form.dataset.pid + ' · ' + activeLanguage().dataset.name + ' · ' + source;
    }
    file.addEventListener('change', summary);

    function chooseLanguage(item) {
        activeLanguage()?.classList.remove('active');
        item.classList.add('active');
        language.value = item.dataset.value;
        summary();
        const required = item.dataset.requireEntry === '1';
        form.querySelector('#xmu-entry-field').hidden = !required;
        form.querySelector('#xmu-entry-label').textContent = item.dataset.entryDesc;
        form.querySelector('#xmu-entry-input').required = required;
        if (editor) window.monaco.editor.setModelLanguage(editor.getModel(), item.dataset.mode);
    }
    menu.querySelectorAll('.item').forEach(item => item.addEventListener('click', () => chooseLanguage(item)));
    chooseLanguage(activeLanguage() || menu.querySelector('.item'));

    function loadScript(url) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.onload = resolve;
            script.onerror = reject;
            document.head.append(script);
        });
    }

    // 慢网或编辑器加载失败时，原生文本框一直可用。用户已开始输入时不抢焦点。
    async function loadEditor() {
        if (loading || code.disabled) return;
        loading = true;
        window.pathLib = form.dataset.lib;
        window.pathSelfLib = window.pathLib + 'self/';
        try {
            if (!window.onEditorLoaded) {
                await loadScript(form.dataset.loader);
                await loadScript(form.dataset.editor);
            }
            window.onEditorLoaded(() => {
                if (code.disabled || document.activeElement === code) {
                    loading = false;
                    return;
                }
                mount.hidden = false;
                try {
                    editor = window.createCodeEditor(mount, activeLanguage().dataset.mode, code.value);
                    window.editor = editor;
                    editor.updateOptions({minimap: {enabled: false}});
                    code.hidden = true;
                } catch {
                    editor = null;
                    mount.hidden = true;
                }
            });
        } catch {
            mount.hidden = true;
        }
    }
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            if (entries.some(entry => entry.isIntersecting)) {
                observer.disconnect();
                loadEditor();
            }
        }, {rootMargin: '100px'});
        observer.observe(form);
    } else {
        code.addEventListener('focus', loadEditor, {once: true});
    }
    document.querySelector('a[href="#submit_code"]')?.addEventListener('click', loadEditor);

    function message(text) {
        status.textContent = text;
        status.hidden = !text;
        if (text) status.scrollIntoView({block: 'nearest'});
    }

    modes.forEach(button => button.addEventListener('click', () => {
        const useFile = button.dataset.source === 'file';
        for (const mode of modes) {
            mode.classList.toggle('active', mode === button);
            mode.setAttribute('aria-pressed', String(mode === button));
        }
        file.disabled = !useFile;
        summary();
        file.parentElement.hidden = !useFile;
        code.disabled = useFile;
        code.hidden = useFile || !!editor;
        mount.hidden = useFile || !editor;
        if (!useFile) {
            if (editor) editor.layout();
            else loadEditor();
        }
        message('');
    }));

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (send.disabled) return;
        const useFile = !file.disabled;
        if (editor) code.value = editor.getValue();
        if (useFile ? !file.files[0]?.size : !code.value.trim()) {
            message(useFile ? '请选择非空源文件。' : '请先输入代码。');
            return;
        }
        // multipart 文本字段会将换行转换为 CRLF，按实际发送的字节数检查。
        const size = useFile ? file.files[0].size : new TextEncoder().encode(code.value.replace(/\n/g, '\r\n')).length;
        if (size > limit * 1024) {
            message('源代码超过 ' + limit + ' KiB，请缩小后再提交。');
            return;
        }
        xmuPostSubmission(form, send, message);
    });
})();
