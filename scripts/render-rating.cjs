// 只在修改积分公式时运行。部署时直接使用预渲染的模板和字体。
const fs = require('node:fs');
const path = require('node:path');
const katex = require('katex');

const root = path.resolve(__dirname, '../extension');
const dist = path.dirname(require.resolve('katex'));
const assets = path.join(root, 'public/css/xmu-rating');
const inline = { problems: 'M', best: 'b', solved: 's', count: 'N', rank: 'r' };
const display = {
    solvePoints: String.raw`\text{解题分} = 80 \times \frac{s}{\max(b,\,M/3)}`,
    rankPoints: String.raw`\text{名次分} = 20 \times \frac{N-r}{N-1}`,
};

const macros = Object.entries({ ...inline, ...display }).map(([name, tex]) => {
    const html = katex.renderToString(tex, {
        displayMode: Object.hasOwn(display, name),
        output: 'htmlAndMathml',
        throwOnError: true,
    });
    return `{% macro ${name}() %}{% verbatim %}${html}{% endverbatim %}{% endmacro %}`;
});
fs.writeFileSync(path.join(root, 'templates/xmu/partials/rating_math.html.twig'), macros.join('\n') + '\n');

const fonts = ['KaTeX_Main-Regular', 'KaTeX_Math-Italic'];
fs.mkdirSync(assets, { recursive: true });
for (const font of fonts) {
    fs.copyFileSync(path.join(dist, 'fonts', font + '.woff2'), path.join(assets, font + '.woff2'));
}
const license = fs.readFileSync(path.join(dist, '../LICENSE'), 'utf8');
const css = fs.readFileSync(path.join(dist, 'katex.min.css'), 'utf8')
    .replace(/@font-face\{[^}]+\}/g, '')
    .replace(/^\s+/, '');
const faces = fonts.map((font) => {
    const [family, style] = font.split('-');
    return `@font-face{font-family:${family};font-style:${style === 'Italic' ? 'italic' : 'normal'};font-weight:400;font-display:block;src:url(${font}.woff2) format("woff2")}`;
});
fs.writeFileSync(path.join(assets, 'katex.min.css'), `/*! KaTeX ${katex.version}\n${license}*/\n${faces.join('\n')}\n${css}
.katex .cjk_fallback{font-family:var(--bs-body-font-family,system-ui),sans-serif;font-size:.86em}
.katex-display{margin:1.2em 0}
`);
