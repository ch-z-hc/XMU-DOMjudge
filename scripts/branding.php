<?php declare(strict_types=1);

// 从已安装的 DOMjudge 9.0.2 模板生成 XMU 覆盖文件，保留原版登录流程和榜单刷新逻辑。
// 只替换模板源码里的固定片段，不处理渲染后的用户输入。
$wordmark = [
    '<img class="mb-4" src="{{ asset(\'images/DOMjudgelogo.svg\') }}" alt="DOMjudge" width="72">' =>
        "{% include 'xmu/partials/xmu_wordmark.html.twig' %}",
];
$defaults = ["default('DOMjudge')" => "default('XMU Judge')"];
$contestPages = $defaults;
// 桌面榜和手机榜的原始旗帜单元格仅缩进不同。
$flagCell = <<<'TWIG'
<td class="scoreaf cl{{ colorClass }}">
    {% if showFlags %}
        {% if score.team.affiliation %}
            {% set link = null %}
            {% if jury %}
                {% set link = path('jury_team_affiliation', {'affilId': score.team.affiliation.affilid}) %}
            {% endif %}
            <a {% if link %}href="{{ link }}"{% endif %}>
                {{ score.team.affiliation.country|countryFlag }}
            </a>
        {% endif %}
    {% endif %}
</td>
TWIG;
$flagCells = [];
foreach ([12, 8] as $spaces) {
    $flagCells[str_replace("\n", "\n" . str_repeat(' ', $spaces), $flagCell)] = <<<'TWIG'
{% if showFlags %}
    <td class="scoreaf cl{{ colorClass }}">
        {% include 'xmu/partials/board_image.html.twig' with {
            id: score.team.teamid, name: score.team.effectiveName, linked: xmuBoard and not static
        } %}
    </td>
{% endif %}
TWIG;
}
$nameHeading = '<th title="team name" scope="col" colspan="{{ teamColspan }}">team</th>';
$teamTitle = "{% include 'xmu/partials/contest_name.html.twig' with {contest: event ?? current_team_contest} only %}";
$boardTitle = [
    "Scoreboard {{ contest.shortname | default('') }} - {{ parent() }}" =>
        "{% include 'xmu/partials/contest_name.html.twig' with {contest: contest} only %}",
];
$submitFields = [
    'Submit {% if problem is not null %}problem {{ problem.name }}{% endif %}' => 'Submit',
    '<i class="fas fa-cloud-upload-alt"></i> Submit' => 'Submit',
    '{{ form_row(form.code) }}' => "{% include 'xmu/partials/practice_fields.html.twig' %}",
    '{{ form_row(form.problem) }}' => '',
    '{{ form_row(form.language) }}' => '',
    '{{ form_row(form.entry_point) }}' => '',
];
$teamModal = [
    '{% block title %}' => <<<'TWIG'
{% set profileModal = team.category.externalid|default('') in ['xmu-solo', 'xmu-team'] %}
{% set size = profileModal ? 'md' : 'lg' %}
{% block title %}
TWIG,
    "with {size: 6}" => "with {size: profileModal ? 12 : 6}",
    '{% block content %}' => "{% block closeButtonText %}关闭{% endblock %}\n{% block content %}",
];
$teamPage = [
    '{% block content %}' => <<<'TWIG'
{% block extrahead %}
    {{ parent() }}
    {% include 'xmu/partials/loj_head.html.twig' %}
{% endblock %}

{% block content %}
    {% set profileModal = team.category.externalid|default('') in ['xmu-solo', 'xmu-team'] %}
    <main class="ui main container xmu-profile">
      <div class="padding">
        <div class="ui segment">
TWIG,
    '<h1 class="mt-3">' => '<h1 class="ui large dividing header text-break">',
    "{% include 'partials/team.html.twig' %}" => <<<'TWIG'
{% include 'partials/team.html.twig' with {size: 12} %}
        </div>
      </div>
    </main>
    {% include 'xmu/partials/loj_footer.html.twig' %}
TWIG,
];
// 站内资源与上游版本号独立，扩展更新后旧标签页也会请求新文件。
$assets = glob(__DIR__ . '/../extension/public/{js,css}/custom/*.{js,css}', GLOB_BRACE);
$revision = substr(hash('sha256', implode('', array_map(static fn($path) => hash_file('sha256', $path), $assets))), 0, 12);
$changes = [
    'base' => [
        '<html lang="en">' => <<<'TWIG'
{% set routeName = app.request.attributes.get('_route')|default('') %}
<html lang="{{ (routeName starts with 'xmu_problemset' or routeName starts with 'xmu_manage_' or routeName in ['login','xmu_contests','xmu_submissions','xmu_rating','xmu_profile','public_team','team_team']) ? 'zh-CN' : 'en' }}">
TWIG,
        "{{ asset('js/custom/' ~ file) }}" => "{{ asset('js/custom/' ~ file) }}{{ '?' in asset('js/custom/' ~ file) ? '&amp;' : '?' }}xmu=$revision",
        "{{ asset('css/custom/' ~ file) }}" => "{{ asset('css/custom/' ~ file) }}{{ '?' in asset('css/custom/' ~ file) ? '&amp;' : '?' }}xmu=$revision",
        '<link rel="icon" href="{{ asset(\'favicon.ico\') }}">' => <<<'TWIG'
<link rel="icon" href="{{ asset('favicon.ico') }}{{ '?' in asset('favicon.ico') ? '&amp;' : '?' }}brand=egret">
    <link rel="icon" type="image/svg+xml" sizes="any" href="{{ asset('images/xmu-egret-small.svg') }}">
TWIG,
        '{% block title %}DOMjudge{% endblock %}' => '{% block title %}XMU Judge{% endblock %}',
    ],
    'partials/problem_list' => [
        <<<'TWIG'
                                        <h4 class="card-subtitle mb-2 text-muted">
                                            Type: {{ problem.problem.typesAsString }}
                                        </h4>
TWIG => <<<'TWIG'
                                        {% if is_granted('ROLE_JURY') or problem.problem.typesAsString != 'pass-fail' %}
                                            <h4 class="card-subtitle mb-2 text-muted">Type: {{ problem.problem.typesAsString }}</h4>
                                        {% endif %}
TWIG,
    ],
    'team/problems' => [
        "'partials/problem_list.html.twig'" => "'xmu/partials/contest_problems.html.twig'",
        "Contest problems {{ current_team_contest.shortname | default('') }} - {{ parent() }}" => $teamTitle,
        'show_submit_button: true,' => "show_submit_button: (current_team_contest and not current_team_contest.freezeData.stopped and app.request.attributes.get('xmu').canSubmit|default(false)) or is_granted('ROLE_JURY'),",
    ],
    'public/problems' => [
        "'partials/problem_list.html.twig'" => "'xmu/partials/contest_problems.html.twig'",
        "Contest problems {{ current_public_contest.shortname | default('') }} - {{ parent() }}" =>
            "{% include 'xmu/partials/contest_name.html.twig' with {contest: current_public_contest} only %}",
    ],
    'team/partials/index_content' => [
        '<div class="m-1">' => '<div class="xmu-clarify">',
    ],
    'team/index' => [
        '{{ team.effectiveName }} - {{ parent() }}' => $teamTitle,
    ],
    'team/scoreboard' => $boardTitle,
    'public/scoreboard' => $boardTitle,
    'team/submission' => [
        'Submission details - {{ parent() }}' => $teamTitle,
    ],
    'team/docs' => ['{% block title %}Documentation - {{ parent() }}{% endblock %}' => '{% block title %}使用文档{% endblock %}'],
    'team/languages' => ['{% block title %}Allowed Languages{% endblock %}' => '{% block title %}编程语言{% endblock %}'],
    'team/print' => ['{% block title %}Print - {{ parent() }}{% endblock %}' => '{% block title %}打印{% endblock %}'],
    'team/print_result' => ['{% block title %}{{ parent() }} - Print{% endblock %}' => '{% block title %}打印结果{% endblock %}'],
    'jury/print_result' => ['{% block title %}{{ parent() }} - Print{% endblock %}' => '{% block title %}打印结果{% endblock %}'],
    'team/clarification_add' => ['{% block title %}Send clarification request - {{ parent() }}{% endblock %}' => '{% block title %}提问{% endblock %}'],
    'team/clarifications_by_problem' => [
        '{% block title %}View clarifications for problem {{ problem.name }}{% endblock %}' => '{% block title %}题目答疑{% endblock %}',
    ],
    'public/team_submissions' => [
        '{% if team is not empty %}Submissions for team {{ team.effectiveName }} on problem {{ problem.problem.name }} - {% endif %}{{ parent() }}' => '提交记录',
    ],
    'team/clarification' => [],
    'team/clarification_modal' => [],
    'team/submit' => $submitFields + [
        'Submit - {{ parent() }}' => $teamTitle,
        '{{ form_start(form) }}' => "{{ form_start(form) }}\n                {{ form_errors(form) }}",
    ],
    'team/submit_modal' => $submitFields + [
        '<div class="alert d-none" id="files_selected"></div>' => '',
        "const fileInput = document.getElementById('submit_problem_code');\n        fileInput.addEventListener" =>
            "document.getElementById('submit_problem_code')?.addEventListener",
    ],
    'public/partials/submission_list_template' => [
        'class="data-table table table-hover table-striped table-sm submissions-table"' =>
            'class="data-table table table-hover table-striped table-sm submissions-table xmu-public-submissions"',
        '<th scope="col">time</th>' => '<th scope="col">Time</th>',
        '<th scope="col">language</th>' => '<th scope="col">Language</th>',
        '<th scope="col">result</th>' => '<th scope="col">Result</th>',
        <<<'TWIG'
<script type="text/template" id="empty-submission-list">
    <div class="alert alert-warning">No submissions</div>
</script>
<script type="text/template" id="submission-list">
TWIG => <<<'TWIG'
{% for templateId in ['empty-submission-list', 'submission-list'] %}
<script type="text/template" id="{{ templateId }}">
TWIG,
        '<script type="text/template" id="submission-list-item">' =>
            "{% endfor %}\n" . '<script type="text/template" id="submission-list-item">',
    ],
    'team/partials/submission_list' => [
        ' title="{{ submission.problem.name }}"' => ' title="{{ submission.problem.name }}" data-problem-name="{{ submission.problem.name }}"',
        '<table class="data-table table table-hover table-striped table-sm submissions-table">' =>
            '<table id="xmu-submissions" aria-label="Submissions" class="data-table table table-hover table-striped table-sm submissions-table xmu-submissions">',
        '<tr class="{{ classes }}">' =>
            '<tr id="s{{ submission.submitid }}" data-problem="{{ submission.problem.probid }}" class="{{ classes }}">',
        "{% set link = path('team_submission', {submitId: submission.submitid}) %}" => <<<'TWIG'
{% set link = xmuArchive|default(false)
                    ? path('xmu_after_submission', {cid:contest.cid, submitId:submission.submitid})
                    : path('team_submission', {submitId:submission.submitid}) %}
TWIG,
        '{{ submission.submittime | printtime(null, submission.contest) }}' =>
            "{% include 'xmu/partials/submission_time.html.twig' with {contest:submission.contest, submittedAt:submission.submittime, inList:true} only %}",
        // 归档列表只接纳有补题标记的赛后提交，原生赛时列表仍保留 too-late。
        '{%- if submission.submittime >= submission.contest.endtime %}' =>
            '{%- if not xmuArchive|default(false) and submission.submittime >= submission.contest.endtime %}',
        "</table>\n{% endif %}" => <<<'TWIG'
</table>
    <template id="xmu-attempt-list">{% include 'partials/modal.html.twig' %}</template>
{% endif %}
TWIG,
    ],
    // 100% 保持 DOMjudge 9.0.2 原版 Submission details 呈现方式。
    'team/partials/submission' => [],
    'public/base' => $contestPages,
    'team/base' => $contestPages,
    'jury/base' => $defaults,
    'jury/menu' => [
        '>DOMjudge</a>' => ">{% include 'xmu/partials/xmu_brand.html.twig' %}</a>",
    ],
    'jury/index' => [
        '<li><a href="{{ path(\'jury_generate_passwords\') }}">Manage team passwords</a></li>' =>
            '<li><a href="{{ path(\'xmu_members\') }}">团队成员与个人资料</a></li>' . "\n" .
            '          <li><a href="{{ path(\'jury_generate_passwords\') }}">Manage team passwords</a></li>',
        '<h1>DOMjudge Jury interface</h1>' => '<h1>XMU Judge · Jury</h1>',
        '<a href="https://www.domjudge.org/">' => '<a href="https://www.xmu.edu.cn/">',
        '<img src="{{ asset(\'images/DOMjudgelogo.svg\') }}" id="djlogo" alt="DOMjudge logo" class="float-end d-none d-md-block" title="The DOMjudge logo: free as in beer!">' =>
            '<img src="{{ asset(\'images/xmu-wordmark.png\') }}" width="190" alt="厦门大学" class="float-end d-none d-lg-block">',
    ],
    'partials/menu_login_logout_button' => [
        "{{ path('login') }}" => "{{ path('login', loginParams|default({})) }}",
    ],
    'security/register' => $wordmark + [
        '{% block title %}Register Account{% endblock %}' => '{% block title %}注册 · XMU Judge{% endblock %}',
        '>Register Account</h1>' => '>注册账号</h1>',
        'Enter the following information to register your account with DOMjudge.' => '',
        'Already have an account?<br/>' => '已有账号？',
        '>Login</a>.' => '>登录</a>',
    ],
    'partials/scoreboard' => [
        '<div class="card" {% if refreshstop is defined %}data-ajax-refresh-stop="1"{% endif %}>' => <<<'TWIG'
    {% set xmuStandings = not jury and scoreboard is not null and not scoreboard.isScoring %}
    <div class="card" {% if refreshstop is defined %}data-ajax-refresh-stop="1"{% endif %}>
TWIG,
        "{{ current_contest.starttime | printelapsedminutes(now) }}" => <<<'TWIG'
{{ current_contest.starttime | printelapsedminutes(now) }}
                    {% elseif xmuStandings %}
                        <i class="far fa-clock" aria-hidden="true"></i>
                        {{ current_contest.starttime | printtime }} – {{ current_contest.endtime | printtime }}
TWIG,
        '</div> {# card #}' => <<<'TWIG'
    </div>
TWIG,
        "{% if showFlags and affiliation.country is defined %}\n                                                {{ affiliation.country|countryFlag }}\n                                            {% endif %}" => '',
        '<p id="lastmod">' => '{% if jury %}<p id="lastmod">',
        '    </p>' => '    </p>{% endif %}',
    ],
    'partials/scoreboard_table' => $flagCells + [
        '{% if numSubmissions is same as(1) %}' => <<<'TWIG'
{% if xmuBoard and showPending and not matrixItem.isCorrect and matrixItem.numSubmissionsPending > 0 %}
                                            {% if matrixItem.numSubmissions %}{{ matrixItem.numSubmissions }} + {% endif %}{{ matrixItem.numSubmissionsPending }} pending
                                        {% elseif numSubmissions is same as(1) %}
TWIG,
        '{% set problems = scoreboard.problems %}' => <<<'TWIG'
{% set problems = scoreboard.problems %}
{% set xmuBoard = not jury and not scoringScoreboard %}
{% set xmuHome = xmuBoard and not public and limitToTeams is not null and submissions is defined %}
{% set xmuUpsolves = xmuBoard and showTeamSubmissions ? xmu_upsolves(contest) : {} %}
{% set xmuSolo = xmuBoard and (contest.teamCategories|first).externalid|default('') == 'xmu-solo' %}
{% set xmuImages = xmu_images(scores|map(score => score.team.teamid)) %}
{% set showFlags = scores is not empty %}
TWIG,
        'desktop-scoreboard center' => 'desktop-scoreboard center {{ xmuBoard ? "xmu-board" }}',
        'mobile-scoreboard center' => 'mobile-scoreboard center {{ xmuBoard ? "xmu-board" }}',
        "{% set link = path('team_problem_statement', {probId: problem.probid}) %}" => <<<'TWIG'
{% set link = xmuArchive|default(false)
                                ? path('xmu_after_statement', {cid: contest.cid, pid: problem.probid})
                                : path('xmu_team_problem', {cid: contest.cid, pid: problem.probid}) %}
TWIG,
        "path('team_team', {teamId: score.team.teamid})" =>
            "path(xmuArchive|default(false) ? 'public_team' : 'team_team', {teamId: score.team.teamid})",
        "{% if numSubmissions != '0' %}" => <<<'TWIG'
{% set upsolvedAt = matrixItem.isCorrect ? null : xmuUpsolves[score.team.teamid][problem.probid]|default(null) %}
                        {% set codeId = matrixItem.isCorrect or upsolvedAt is not null
                            ? xmuCodes[score.team.teamid][problem.probid][matrixItem.isCorrect ? 0 : 1]|default(null) : null %}
                        {% if xmuHome %}
                            {% set link = '#xmu-submissions' %}
                            {% set extra = 'data-xmu-attempts="' ~ problem.probid ~ '"' %}
                        {% elseif codeId %}
                            {% set link = path('xmu_after_code', {cid:contest.cid, pid:problem.probid, submitId:codeId}) %}
                            {% set extra = 'data-ajax-modal data-xmu-code aria-label="查看提交 #' ~ codeId ~ ' 的代码"' %}
                        {% endif %}
                        {% if upsolvedAt is not null %}
                            {% set upsolveLabel = '补题通过 · ' ~ (upsolvedAt|printtime('Y-m-d H:i:s')) ~ (numSubmissions != '0' ? ' · 赛时提交 ' ~ numSubmissions ~ ' 次' : '') %}
                            {% if xmuHome or codeId %}<a href="{{ link }}" {{ extra|raw }}>{% endif %}
                            <div class="score_upsolved" role="img" title="{{ upsolveLabel }}" aria-label="{{ upsolveLabel }}">
                                <i class="fas fa-check" aria-hidden="true"></i>
                            </div>
                            {% if xmuHome or codeId %}</a>{% endif %}
                        {% elseif numSubmissions != '0' %}
TWIG,
        $nameHeading => '{% if xmuBoard %}<th class="xmu-name-col" scope="col" colspan="{{ teamColspan }}">{{ xmuSolo ? "name" : "team" }}</th>{% else %}' . $nameHeading . '{% endif %}',
        ' title="rank"' => '{% if not xmuBoard %} title="rank"{% endif %}',
        ' title="{{ score.team.effectiveName }}"' => '{% if not xmuBoard %} title="{{ score.team.effectiveName }}"{% endif %}',
        'title="problem {{ problem.problem.name }}"' => 'title="{{ problem.problem.name }}"',
        'title="# solved / penalty time" colspan="1"' => 'title="# solved / penalty time" colspan="1"',
        '<tr style="height: 32px;">' => '<tr {% if xmuBoard %}class="xmu-mobile-results"{% endif %} style="height: 32px;">{% if enable_ranking or not xmuBoard %}',
        "{% set previousTeam = score.team %}\n            </td>" =>
            "{% set previousTeam = score.team %}\n            </td>{% endif %}",
        '<td colspan="{{ problemSpan }}">' => <<<'TWIG'
            <td colspan="{{ problemSpan }}">
                {% if xmuBoard and showTeamSubmissions %}
                    {% include 'xmu/partials/board_mobile.html.twig' %}
                {% else %}
TWIG,
        "</td>\n        </tr>\n    {% endfor %}\n    </tbody>\n</table>" =>
            "{% endif %}</td>\n        </tr>\n    {% endfor %}\n    </tbody>\n</table>",
        "{% if showLegends %}\n    <p><br/><br/></p>" => "{% if showLegends %}\n    <p><br/><br/></p>",
        '<col id="scoreflags"/>' . "\n        {% else %}\n            <col/>" => '<col id="scoreflags"/>',
        '<col id="scoreflagsmobile"/>' . "\n        {% else %}\n            <col/>" => '<col id="scoreflagsmobile"/>',
        '{% set teamColspan = 3 %}' => '{% set teamColspan = showFlags ? 3 : 2 %}',
        '{% set teamColspan = 2 %}' => '{% set teamColspan = showFlags ? 2 : 1 %}',
        '{% set problemSpan = 3 %}' => '{% set problemSpan = showFlags ? 3 : 2 %}',
        '{% set problemSpan = 2 %}' => '{% set problemSpan = showFlags ? 2 : 1 %}',
    ],
    'partials/scoreboard_summary' => [
        '{% set summaryColspan = 2 %}' => '{% set summaryColspan = showFlags ? 2 : 1 %}',
    ],
    'team/team_modal' => $teamModal,
    'public/team_modal' => $teamModal,
    'team/team' => $teamPage,
    'public/team' => $teamPage,
    'partials/team' => [
        '<table class="table table-sm table-striped">' => <<<'TWIG'
<table class="table table-sm {{ profileModal|default(false) ? 'xmu-profile-table align-middle mb-0' : 'table-striped' }}">
                {% if team.category.externalid|default('') not in ['xmu-solo', 'xmu-team'] %}
TWIG,
        '{% if team.publicdescription is not empty %}' => <<<'TWIG'
{% elseif team.category.externalid == 'xmu-solo' %}
                    {% set person = xmu_public_person(team.teamid) %}
                    {% if person %}
                        {% for label, value in {'姓名': person.full_name, '学院': person.college, '性别': person.gender} %}
                            <tr><th scope="row" class="text-nowrap">{{ label }}</th><td class="text-break">{{ value }}</td></tr>
                        {% endfor %}
                    {% endif %}
                {% else %}
                    {% include 'xmu/partials/roster.html.twig' %}
                {% endif %}
                {% if team.publicdescription is not empty %}
TWIG,
        <<<'TWIG'
                    {% if showFlags and team.affiliation.country is not empty %}
                        <tr>
                            <th>Country</th>
                            <td>
                                {{ team.affiliation.country | countryFlag(true) }}
                            </td>
                        </tr>
                    {% endif %}
TWIG => '',
        '{% if team.location is not empty %}' => "{% include 'xmu/partials/xmu_flag.html.twig' %}\n                {% if team.location is not empty %}",
    ],
    'jury/team' => [
        '<th>User</th>' => <<<'TWIG'
{% if is_granted('ROLE_ADMIN') and team.category.externalid|default('') == 'xmu-team' %}
                    <th>成员</th>
                    <td><a href="{{ path('xmu_members', {teamId: team.teamid}) }}">管理团队成员</a></td>
                </tr>
                <tr>
                {% endif %}
                    <th>User</th>
TWIG,
        <<<'TWIG'
                {% if showFlags and team.affiliation and team.affiliation.country %}
                    <tr>
                        <th>Country</th>
                        <td>
                            {{ team.affiliation.country | countryFlag(true) }}
                        </td>
                    </tr>
                {% endif %}
TWIG => "{% include 'xmu/partials/xmu_flag.html.twig' %}",
    ],
];

umask(0022);
$overrides = [];
foreach ($changes as $view => $replacements) {
    $file = "$view.html.twig";
    $source = file_get_contents("templates/$file");
    foreach ($replacements as $from => $to) {
        $expected = match ($from) {
            '<div class="form-floating">', '<div class="col">' => 2,
            ' title="rank"', ' title="{{ score.team.effectiveName }}"' => 2,
            $nameHeading, "path('team_team', {teamId: score.team.teamid})", '{%- if submission.submittime >= submission.contest.endtime %}' => 2,
            '<div class="d-flex flex-row">' => 3,
            default => 1,
        };
        if ($source === false || substr_count($source, $from) !== $expected) {
            throw new RuntimeException("模板 $file 与 DOMjudge 9.0.2 不匹配，未生成 XMU 品牌模板。");
        }
    }
    $overrides["templates/xmu/$file"] = strtr($source, $replacements);
}
foreach ($overrides as $file => $source) {
    $dir = dirname($file);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException("无法创建 $dir");
    }
    if (file_put_contents($file, $source) === false || !chmod($file, 0644)) {
        throw new RuntimeException("无法写入 $file");
    }
}
