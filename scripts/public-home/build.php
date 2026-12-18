<?php declare(strict_types=1);

// 在校内机导出匿名视图。只把白名单中的静态文件写入一个新目录。
const OJ = 'https://oj.xmuxcpc.cn';
const WEBAPP = '/var/lib/xmu-judge/domserver/webapp';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function one(DOMXPath $xpath, string $expression, ?DOMNode $parent = null): DOMElement
{
    $nodes = $xpath->query($expression, $parent);
    check($nodes->length === 1, '首页结构已变化，请检查 ' . $expression);
    return $nodes->item(0);
}

function save(string $path, string $content): void
{
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    check(file_put_contents($path, $content) === strlen($content), "写入失败 $path");
}

check($argc === 3, '用法：php build.php 新目录 --preview|备案号');
[, $out, $icp] = $argv;
check(!file_exists($out) && !is_link($out), '请指定尚不存在的输出目录');
$filing = '';
if ($icp !== '--preview') {
    check((bool)preg_match('/^\p{Han}ICP备[0-9]{6,12}号(?:-[0-9]+)?$/uD', $icp), '请使用审核通过的备案号');
    $filing = '<div><a href="https://beian.miit.gov.cn/">' . $icp . '</a></div>';
}

$source = dirname(__DIR__, 2) . '/extension';
$seasons = '/resources/seasons.json';
check(is_file($source . $seasons) && hash_file('sha256', $source . $seasons) === hash_file('sha256', WEBAPP . $seasons),
    '校内成绩与源码版本不同');
$data = json_decode(file_get_contents($source . $seasons), true, flags: JSON_THROW_ON_ERROR);
krsort($data, SORT_NUMERIC);
$recent = array_slice(array_filter($data, fn($year) => $year >= 2019, ARRAY_FILTER_USE_KEY), 0, 3, true);

// 不读取浏览器、curl 配置或登录会话，禁止重定向。源站证书必须通过验证。
$html = shell_exec("curl -qfsS --max-time 15 --noproxy '*' --resolve oj.xmuxcpc.cn:443:127.0.0.1 " . OJ . '/');
check(is_string($html) && str_contains($html, '<title>XMU XCPC</title>'), '无法读取校内首页');
$doc = new DOMDocument();
$doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
$xpath = new DOMXPath($doc);
$header = one($xpath, '//body/header[contains(@class, "xmu-guest")]');
$main = one($xpath, '//main[contains(@class, "xmu-home")]');
one($xpath, './/a[@href="/login?contests=1"]', $header);
$description = one($xpath, '//head/meta[@name="description"]')->getAttribute('content');
$description = htmlspecialchars($description, ENT_QUOTES);
foreach ([$header, $main] as $block) {
    foreach ($xpath->query('descendant-or-self::*', $block) as $node) {
        check((bool)preg_match('/^(header|div|span|a|i|main|section|h1|h2|p|button|strong|img|dl|dt|dd|br|table|thead|tbody|tr|th|td)$/D',
            $node->tagName), '出现未审核的元素 ' . $node->tagName);
        foreach ($node->attributes as $attribute) {
            check((bool)preg_match('/^(class|id|role|href|src|alt|width|height|type|scope|aria-(label|labelledby|current|hidden)|data-(medal|xmu-copy-target))$/D',
                $attribute->name), '出现未审核的属性 ' . $attribute->name);
        }
    }
    foreach ($xpath->query('.//comment()', $block) as $comment) {
        $comment->parentNode->removeChild($comment);
    }
    foreach ($xpath->query('.//a', $block) as $link) {
        $href = $link->getAttribute('href');
        check((bool)preg_match('~^/(?:login\?contests=1|register(?:/team)?|seasons(?:\?year=\d{4})?)?$~D', $href), '出现未审核的链接');
        if ($href !== '/') {
            $link->setAttribute('href', OJ . $href);
        }
    }
}
$rows = $xpath->query('.//tbody/tr', $main);
check($rows->length === count($recent) && count($recent) === 3, '赛季数量不符');
$i = 0;
foreach ($recent as $year => $events) {
    $row = $rows->item($i++);
    $awards = array_count_values(array_filter(array_column(array_merge(...array_column($events, 'teams')), 'award')));
    $values = [count($events), $awards['金牌'] ?? 0, $awards['银牌'] ?? 0, $awards['铜牌'] ?? 0];
    $actual = array_map(fn($td) => trim($td->textContent), iterator_to_array($xpath->query('./td', $row)));
    check(one($xpath, 'th/a', $row)->getAttribute('href') === OJ . '/seasons?year=' . $year
        && $actual === array_map('strval', $values), "$year 赛季汇总不符");
    echo $year . ' ' . implode(' ', $values) . PHP_EOL;
}

// 仅复用选手的导航和窄屏双行布局。账号区始终来自访客页。
$header->setAttribute('class', 'xmu-navigation xmu-loj-header');
$before = one($xpath, './/a[@href="' . OJ . '/seasons"]', $header);
foreach ([
    ['calendar', '比赛', '/contests'], ['list', '题库', '/p'],
    ['tasks', '评测', '/submissions'], ['signal', '积分榜', '/rating'],
] as [$icon, $label, $path]) {
    $item = $doc->createElement('a');
    $item->setAttribute('class', 'item');
    $item->setAttribute('href', OJ . $path);
    $symbol = $doc->createElement('i');
    $symbol->setAttribute('class', $icon . ' icon');
    $symbol->setAttribute('aria-hidden', 'true');
    $item->appendChild($symbol);
    $item->appendChild($doc->createTextNode(' ' . $label));
    $before->parentNode->insertBefore($item, $before);
}
$campus = one($xpath, '//body/header//img | //main//img');
check(parse_url($campus->getAttribute('src'), PHP_URL_PATH) === '/images/xmu-campus.svg', '请核对校园插画');
$campus->setAttribute('src', '/assets/images/xmu-campus.svg');
$heading = one($xpath, './/h2[@id="home-training"]', $main);
$line = $doc->createElement('div');
$line->setAttribute('class', 'home-season-heading');
$heading->parentNode->replaceChild($line, $heading);
$line->appendChild($heading);
$entry = $doc->createElement('a', '进入校内 OJ');
$entry->setAttribute('href', OJ . '/contests');
$entry->appendChild($doc->createElement('small', '需校园网'));
$line->appendChild($entry);
foreach (['日常练习' => '/p', '参加比赛' => '/contests'] as $label => $path) {
    $term = one($xpath, './/dt[normalize-space(.)="' . $label . '"]', $main);
    $icon = one($xpath, 'i', $term);
    $term->textContent = '';
    $term->appendChild($icon);
    $link = $doc->createElement('a', $label);
    $link->setAttribute('href', OJ . $path);
    $term->appendChild($link);
}

$styles = [
    'css/bootstrap.min.css', 'style_domjudge.css', 'css/loj/semantic.min.css', 'css/loj/style.css',
    'css/xmu-home.css', 'css/custom/xmu-brand.css', 'css/custom/xmu-navigation.css',
];
$assets = ['images/xmu-campus.svg', 'images/xmu-icon.svg', 'favicon.ico'];
foreach ([400, 500, 600, 700] as $weight) {
    $assets[] = "fonts/maple-mono-$weight.woff2";
}
foreach (['icons', 'outline-icons'] as $name) {
    $assets[] = "css/loj/themes/default/assets/fonts/$name.woff2";
}
mkdir($out, 0755, true);
foreach (array_merge($assets, $styles) as $file) {
    $content = file_get_contents(WEBAPP . '/public/' . $file);
    check(is_string($content) && $content !== '', "缺少资源 $file");
    if (is_file("$source/public/$file")) {
        check($content === file_get_contents("$source/public/$file"), "校内资源与源码版本不同 $file");
    }
    if ($file === 'css/loj/semantic.min.css') {
        // 原样式包还引用了未随站点提供的旧字体和国旗图集。首页只使用两种图标。
        $content = preg_replace('~@font-face\s*\{[^}]*\}|url\(themes/default/assets/images/flags.png\)~', '', $content);
        foreach (['Icons' => 'icons', 'outline-icons' => 'outline-icons'] as $family => $name) {
            $content .= "\n@font-face{font-family:$family;src:url(themes/default/assets/fonts/$name.woff2) format('woff2')}\n";
        }
    }
    if ($file === 'css/xmu-home.css') {
        $content .= <<<'CSS'

/* 避免窄屏下由固定高度的 body 单独滚动，保证页尾成绩和备案链接可达。 */
body { height: auto; min-height: 100%; overflow-x: clip; }
.xmu-home .home-season-heading small { margin-left: .6em; color: #526778; font-size: .94em; }
.xmu-account > a.item { white-space: nowrap; }
footer.ui.segment, footer.ui.segment a { color: #606a72; }
CSS;
    }
    if (str_ends_with($file, '.css')) {
        $content = preg_replace('~/\*# sourceMappingURL=.*?\*/~', '', $content);
        check(!preg_match('~@import|url\(\s*["\x27]?(?:https?:|//)~i', $content), "样式含外部资源 $file");
    }
    if (str_ends_with($file, '.svg')) {
        check(!preg_match('~<(?:script|foreignObject)|\bon\w+\s*=|href\s*=\s*["\x27](?!#)~i', $content),
            "请核对 SVG 中的脚本和引用 $file");
    }
    save("$out/assets/$file", $content);
}
save("$out/assets/home.js", file_get_contents(__DIR__ . '/home.js'));
$links = implode("\n", array_map(fn($file) => "<link rel=\"stylesheet\" href=\"/assets/$file\">", $styles));
$nav = $doc->saveHTML($header);
$body = $doc->saveHTML($main);
save("$out/index.html", <<<HTML
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>XMU XCPC</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="$description">
<link rel="icon" href="/assets/favicon.ico">
<link rel="icon" type="image/svg+xml" sizes="any" href="/assets/images/xmu-icon.svg">
$links
<script defer src="/assets/home.js"></script>
</head>
<body>
$nav
<div class="container-fluid"><div class="row"><div class="col-12">
$body
<footer class="ui vertical footer segment">
    <div class="ui center aligned container">
        <span id="clock-label"></span> <span id="server-time"></span>
        $filing
    </div>
</footer>
</div></div></div>
</body>
</html>

HTML);
