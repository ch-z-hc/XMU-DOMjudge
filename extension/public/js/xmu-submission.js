// 复用在线编辑器的词法规则。先保留服务端转义的原文，高亮成功后再替换。
(() => {
    const ace = window.MonacoAceTokenizer;
    const syntax = document.currentScript.dataset.syntax;
    const Definition = ace?.[syntax + 'Definition']?.default;
    if (!Definition) return;
    const tokenizer = new ace.Tokenizer(new Definition().getRules());
    for (const code of document.querySelectorAll('code[data-highlight]')) {
        const source = code.textContent;
        const output = document.createDocumentFragment();
        let state = 'start';
        for (const [index, line] of source.split('\n').entries()) {
            if (index) output.append('\n');
            const parsed = tokenizer.getLineTokens(line, state);
            state = parsed.state;
            for (const token of parsed.tokens) {
                if (token.type === 'text' || token.type === 'identifier') {
                    output.append(token.value);
                    continue;
                }
                const span = document.createElement('span');
                span.className = token.type.split('.').map(part => 'hl-' + part).join(' ');
                span.textContent = token.value;
                output.append(span);
            }
        }
        if (output.textContent === source) code.replaceChildren(output);
    }
})();
