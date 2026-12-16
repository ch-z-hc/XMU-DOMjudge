// 只在已解冻的赛后榜单加载。用临时行展示封榜状态，结束或跳过时恢复 DOMjudge 原表。
(() => {
    const script = document.currentScript;
    const board = script.parentElement;
    const key = 'xmu.resolved.' + script.dataset.contest;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    try {
        if (sessionStorage.getItem(key)) return;
    } catch { return; }

    const scores = JSON.parse(script.dataset.scores);
    const tables = [...board.querySelectorAll('table.xmu-board')];
    const heading = document.querySelector('.xmu-event-title');
    if (!heading || !tables.length) return;
    const order = [...tables[0].querySelectorAll('tbody > tr[data-team-id]')].map(row => row.dataset.teamId);
    if (!order.length || order.some(id => !scores[id])) return;

    const views = tables.map(table => {
        const original = table.tBodies[0];
        const body = original.cloneNode(false);
        const mobile = table.classList.contains('mobile-scoreboard');
        const rows = new Map();
        for (const row of original.querySelectorAll('tr[data-team-id]')) {
            const id = row.dataset.teamId;
            const final = mobile ? [row, row.nextElementSibling] : [row];
            const frozen = final.map(tr => tr.cloneNode(true));
            const cells = mobile ? frozen[1].querySelectorAll('.xmu-grid > :not(.xmu-attempts)')
                : frozen[0].querySelectorAll('.score_cell');
            const score = scores[id];
            if (!score || !frozen.at(-1).querySelector('.rank') || !frozen[0].querySelector('.scorenc')) return null;
            for (const i of score.pending) {
                if (!cells[i]) return null;
                const pending = document.createElement('span');
                pending.className = 'score_pending';
                if (mobile) {
                    pending.textContent = cells[i].textContent;
                    cells[i].replaceWith(pending);
                } else {
                    pending.classList.add('d-block', 'py-2');
                    cells[i].replaceChildren(pending);
                }
            }
            frozen[0].querySelector('.scorenc').firstChild.textContent = score.solved;
            frozen[0].querySelector('.scorett').textContent = score.penalty;
            rows.set(id, { final, frozen });
        }
        return { original, body, rows };
    });
    if (views.some(view => !view || order.some(id => !view.rows.has(id)))) return;

    const skip = document.createElement('button');
    skip.type = 'button';
    skip.className = 'btn btn-link btn-sm p-0 ms-auto text-nowrap xmu-skip';
    skip.textContent = '跳过滚榜';
    const waiting = new Set(order.filter(id => scores[id].pending.length));
    const sortKey = id => waiting.has(id) ? scores[id].before : scores[id].after;
    let timer;
    function finish() {
        clearTimeout(timer);
        for (const {original, body} of views) body.replaceWith(original);
        skip.remove();
    }

    function draw() {
        const ranked = order.slice().sort((a, b) => sortKey(a) < sortKey(b) ? 1 : sortKey(a) > sortKey(b) ? -1 : 0);
        const next = ranked.slice().reverse().find(id => waiting.has(id));
        for (const {body, rows} of views) {
            const lines = [];
            for (const [index, id] of ranked.entries()) {
                const entry = rows.get(id);
                const group = entry.frozen;
                group.at(-1).querySelector('.rank').textContent =
                    index && sortKey(id) === sortKey(ranked[index - 1]) ? '' : index + 1;
                lines.push(...group);
            }
            body.replaceChildren(...lines);
        }
        if (!next) return finish();
        timer = setTimeout(() => {
            waiting.delete(next);
            for (const {rows} of views) {
                const entry = rows.get(next);
                entry.frozen = entry.final.map(row => row.cloneNode(true));
            }
            draw();
            for (const {rows} of views) {
                const row = rows.get(next)[waiting.size ? 'frozen' : 'final'][0];
                if (row.offsetHeight) {
                    row.scrollIntoView({block: 'nearest', behavior: 'smooth'});
                    row.animate([{backgroundColor: '#fff0b5'}, {backgroundColor: 'transparent'}], 700);
                }
            }
        }, 1100);
    }

    try { sessionStorage.setItem(key, '1'); } catch { return; }
    skip.addEventListener('click', finish);
    heading.insertBefore(skip, heading.querySelector('.xmu-dates'));
    for (const {original, body} of views) original.replaceWith(body);
    draw();
})();
