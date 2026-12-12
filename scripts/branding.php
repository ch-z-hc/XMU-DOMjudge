<?php declare(strict_types=1);

// 从已安装的 DOMjudge 9.0.2 模板生成 XMU 覆盖文件，保留原版登录流程和榜单刷新逻辑。
// 只替换模板源码里的固定片段，不处理渲染后的用户输入。
$wordmark = [
    '<img class="mb-4" src="{{ asset(\'images/DOMjudgelogo.svg\') }}" alt="DOMjudge" width="72">' =>
        "{% include 'xmu/partials/xmu_wordmark.html.twig' %}",
];
$defaults = ["default('DOMjudge')" => "default('XMU Judge')"];
// 让署名留在完整页面中，榜单局部刷新只替换比赛内容。
$contestPages = $defaults + [
    '{% block menu %}' => <<<'TWIG'
{% block body %}
    {{ parent() }}
    <footer class="xmu-footer">
        <strong>XMU Judge</strong> · <a href="https://www.domjudge.org/">Powered by DOMjudge</a>
    </footer>
{% endblock %}

{% block menu %}
TWIG,
];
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
{% block content %}
    {% set profileModal = team.category.externalid|default('') in ['xmu-solo', 'xmu-team'] %}
    {% if profileModal %}<main class="xmu-profile">{% endif %}
TWIG,
    "{% include 'partials/team.html.twig' %}" => <<<'TWIG'
{% include 'partials/team.html.twig' with {size: profileModal ? 12 : 4} %}
    {% if profileModal %}</main>{% endif %}
TWIG,
];
$changes = [
    'base' => [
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
        '<h1 class="teamoverview">Submissions</h1>' => '',
        '<div class="col">' => '<div class="col-12">',
        '<div class="m-1">' => '<div class="xmu-clarify">',
        <<<'TWIG'
    <h1 id="teamwelcome" class="text-center">Welcome team <span id="teamwelcometeam">{{ team.effectiveName }}</span>!</h1>
    <h2 id="contestnotstarted" class="text-center">There's no active contest for you (yet).</h2>
{% elseif not contest.freezeData.started %}
    <h1 id="teamwelcome" class="text-center">Welcome team <span id="teamwelcometeam">{{ team.effectiveName }}</span>!</h1>
TWIG => <<<'TWIG'
    <a href="{{ path('xmu_contests') }}">Contests</a>
{% elseif not contest.freezeData.started %}
TWIG,
        <<<'TWIG'
            <h1 class="teamoverview">Clarifications</h1>
            {% if clarifications is empty %}
                <p class="nodata">No clarifications.</p>
            {% else %}
TWIG => <<<'TWIG'
            {% if clarifications is not empty %}
                <h1 class="teamoverview">Clarifications</h1>
TWIG,
        <<<'TWIG'
            <h1 class="teamoverview">Clarification Requests</h1>
            {% if clarificationRequests is empty %}
                <p class="nodata">No clarification request.</p>
            {% else %}
TWIG => <<<'TWIG'
            {% if clarificationRequests is not empty %}
                <h1 class="teamoverview">Clarification Requests</h1>
TWIG,
    ],
    'team/index' => [
        '{{ team.effectiveName }} - {{ parent() }}' => $teamTitle,
    ],
    'team/scoreboard' => $boardTitle,
    'public/scoreboard' => $boardTitle,
    'team/submission' => [
        'Submission details - {{ parent() }}' => $teamTitle,
        '<h1 class="text-center mt-4">' => '<h1 class="h5 mt-4 mb-3 mx-auto" style="max-width:55rem">',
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
            'class="data-table table submissions-table xmu-public-submissions"',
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
        <<<'TWIG'
{% if submissions is empty %}
    <div class="alert alert-warning">No submissions</div>
{% else %}
TWIG => '',
        // 下载放到源码旁，列表仍使用原来的 4 列。待判时仅提供源码入口。
        <<<'TWIG'
            {% if allowDownload %}
                <th scope="col"></th>
            {% endif %}
TWIG => '',
        <<<'TWIG'
        {% if allowDownload %}
                <td>
                    <a title="Download submission ZIP" aria-label="download submission zip" class="btn btn-light" href="{{ path('team_submission_download', {'submitId': submission.submitid}) }}">
                        <i class="fa fa-file-archive"></i>
                    </a>
                </td>
        {% endif %}
TWIG => '',
        '<th scope="col">lang</th>' => '<th scope="col">Language</th>',
        '<th scope="col">time</th>' => '<th scope="col">Time</th>',
        '<th scope="col">problem</th>' => '<th scope="col">Problem</th>',
        '<th scope="col">result</th>' => '<th scope="col">Result</th>',
        '<th scope="col">runtime</th>' => '<th scope="col">Runtime</th>',
        ' title="{{ submission.problem.name }}"' => ' data-problem-name="{{ submission.problem.name }}"',
        '{{ submission.contestProblem | problemBadge }}' => <<<'TWIG'
<strong>{{ submission.contestProblem.shortname }}</strong>
                        <span class="xmu-subject">{{ submission.problem.name }}</span>
TWIG,
        ' title="{{ submission.language.name }}"' => '',
        '{{ submission.language.langid }}' => '{{ submission.language.name }}',
        '<table class="data-table table table-hover table-striped table-sm submissions-table">' =>
            '<table id="xmu-submissions" aria-label="Submissions" class="data-table table submissions-table xmu-submissions">',
        '<tr class="{{ classes }}">' =>
            '<tr id="s{{ submission.submitid }}" data-problem="{{ submission.problem.probid }}" class="{{ classes }}">',
        "{% set link = path('team_submission', {submitId: submission.submitid}) %}" => <<<'TWIG'
{% set link = xmuArchive|default(false)
                    ? path('xmu_after_submission', {cid:contest.cid, submitId:submission.submitid})
                    : path('team_submission', {submitId:submission.submitid}) %}
            {% elseif allowDownload and submission.valid and (xmuArchive|default(false) or submission.submittime < contest.endtime) %}
                {% set link = path('xmu_team_source', {cid:contest.cid, submitId:submission.submitid}) %}
TWIG,
        '{{ submission.submittime | printtime(null, submission.contest) }}' =>
            "{% include 'xmu/partials/submission_time.html.twig' with {contest:submission.contest, submittedAt:submission.submittime, inList:true} only %}",
        // 归档列表只接纳有补题标记的赛后提交，原生赛时列表仍保留 too-late。
        '{%- if submission.submittime >= submission.contest.endtime %}' =>
            '{%- if not xmuArchive|default(false) and submission.submittime >= submission.contest.endtime %}',
        "</table>\n{% endif %}" => <<<'TWIG'
</table>
    <template id="xmu-attempt-list">{% include 'partials/modal.html.twig' %}</template>
TWIG,
    ],
    'team/partials/submission' => [
        '<div class="container">' => '<div class="xmu-detail">',
        '{{ judging.submission.submittime | printtime(null, current_team_contest) }}' =>
            "{% include 'xmu/partials/submission_time.html.twig' with {contest:judging.submission.contest, submittedAt:judging.submission.submittime} only %}",
        '{% if judging is empty or' => <<<'TWIG'
{% if xmuSourceOnly is defined %}
    <div class="xmu-detail">
        <div class="d-flex flex-wrap">
            <span>Problem: <b>{{ xmuSourceOnly.contestProblem.shortname }} - {{ xmuSourceOnly.problem.name }}</b></span>
            <span>Submitted: <b>{% include 'xmu/partials/submission_time.html.twig' with {contest:xmuSourceOnly.contest, submittedAt:xmuSourceOnly.submittime} only %}</b></span>
            <span>Language: <b>{{ xmuSourceOnly.language.name }}</b></span>
        </div>
        {% include 'xmu/partials/submission_source.html.twig' with {submission:xmuSourceOnly} %}
    </div>
{% elseif judging is empty or
TWIG,
        <<<'TWIG'
        {% if allowDownload %}
            <div class="d-flex flex-row">
                <div class="p-2">
                    <a title="Download submission ZIP" aria-label="download submission zip" class="btn btn-primary" href="{{ path('team_submission_download', {'submitId': judging.submission.submitid}) }}">
                        <i class="fa fa-file-archive"></i> Download submission ZIP
                    </a>
                </div>
            </div>
        {% endif %}
TWIG => <<<'TWIG'
        {% if allowDownload and judging.submission.valid %}
            {% include 'xmu/partials/submission_source.html.twig' with {submission:judging.submission} %}
        {% endif %}
TWIG,
        '<div class="d-flex flex-row">' => '<div class="d-flex flex-row flex-wrap">',
        '{% if not showCompile %}' => "{% if not showCompile and judging.result == 'compiler-error' %}",
    ],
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
    'security/login' => $wordmark + [
        '<input type="hidden" name="_csrf_token" value="{{ csrf_token(\'authenticate\') }}">' => <<<'TWIG'
<input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
                {% set resume = app.request.query.getInt('resume') %}
                {% if resume > 0 %}
                    {% set section = app.request.query.get('section') %}
                    <input type="hidden" name="_target_path" value="{{ path('xmu_after_view', {cid:resume, tab:section in ['upsolve','records'] ? section : 'board'}) }}">
                {% elseif app.request.query.getInt('live') > 0 %}
                    {% set dest = {records:'team_index',board:'team_scoreboard'}[app.request.query.get('section')]|default('team_problems') %}
                    <input type="hidden" name="_target_path" value="{{ path(dest, {cid:app.request.query.getInt('live')}) }}">
                {% elseif app.request.query.get('contests') %}
                    <input type="hidden" name="_target_path" value="{{ path('xmu_contests') }}">
                {% endif %}
TWIG,
        'DOMjudge Login' => '登录 · XMU Judge',
        '<br class="clearfix">' => '',
        'main-login ms-2 regularLoginform' => 'main-login regularLoginform',
        '<h1 class="h3 mb-3 fw-normal">Please sign in</h1>' =>
            '<h1 class="visually-hidden">登录</h1>',
        '<div class="form-floating">' => '<div>',
        '<input type="text" id="username"' => '<label class="form-label" for="username">用户名</label><input type="text" id="username"',
        '<input type="password" id="inputPassword"' => '<label class="form-label" for="inputPassword">密码</label><input type="password" id="inputPassword"',
        'placeholder="Username"' => 'autocomplete="username"',
        '<label for="username">Username</label>' => '',
        'placeholder="Password"' => '',
        '<label for="inputPassword">Password</label>' => '',
        '>Sign in</button>' => '>登录</button>',
        "Don't have an account?<br/>" => '还没有账号？',
        '>Register now</a>.' => '>注册</a>',
        '<p class="mt-5 mb-3 small text-muted" id="dj_version">DOMjudge {{ DOMJUDGE_VERSION }}</p>' =>
            '<p class="mt-4 mb-0 small text-muted" id="dj_version"><a href="{{ path(\'xmu_contests\') }}">返回比赛列表</a></p>',
    ],
    'security/register' => $wordmark + [
        '{% block title %}Register Account{% endblock %}' => '{% block title %}注册 · XMU Judge{% endblock %}',
        '>Register Account</h1>' => '>注册账号</h1>',
        'Enter the following information to register your account with DOMjudge.' => '',
        'Already have an account?<br/>' => '已有账号？',
        '>Login</a>.' => '>登录</a>',
    ],
    'partials/scoreboard' => [
        '<div class="col-md-6 col-12 text-md-end text-start">' => <<<'TWIG'
{% if not xmuStandings or not scoreboard.freezeData.showFinal(jury) %}
                <div class="col-md-6 col-12 text-md-end text-start">
TWIG,
        'contest over, waiting for results' => "{{ xmuStandings ? '比赛结束，等待公布成绩' : 'contest over, waiting for results' }}",
        '{% if scoreboard.freezeData.showFrozen %}' => '{% if not xmuStandings and scoreboard.freezeData.showFrozen %}',
        "                </span>\n                </div>\n            </div>" => <<<'TWIG'
                </span>
                </div>
                {% endif %}
                {% if xmuStandings and scoreboard.freezeData.showFrozen %}
                    <div class="xmu-freeze" role="status">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                        {{ current_contest.freezetime | printtime }} 已封榜，后续提交{{ showPending ? '显示为待判' : '暂不显示' }}
                    </div>
                {% endif %}
            </div>
TWIG,
        '<div class="card" {% if refreshstop is defined %}data-ajax-refresh-stop="1"{% endif %}>' => <<<'TWIG'
    {% set xmuStandings = not jury and scoreboard is not null and not scoreboard.isScoring %}
    <div class="{{ xmuStandings ? 'xmu-contest-heading' : 'card' }}" {% if refreshstop is defined %}data-ajax-refresh-stop="1"{% endif %}>
TWIG,
        "{{ current_contest.starttime | printelapsedminutes(now) }}" => <<<'TWIG'
{{ current_contest.starttime | printelapsedminutes(now) }}
                    {% elseif xmuStandings %}
                        <i class="far fa-clock" aria-hidden="true"></i>
                        {{ current_contest.starttime | printtime }} – {{ current_contest.endtime | printtime }}
TWIG,
        '</div> {# card #}' => <<<'TWIG'
        {% if xmuStandings and showTeamSubmissions %}
            <div id="cell_legend" class="xmu-legend">
                <span class="xmu-first">{{ scoreboard.getRuntimeAsScoreTiebreaker() ? 'Fastest' : 'First solve' }}</span>
                <span class="xmu-solved">Solved</span>
                <span class="xmu-wrong">Rejected</span>
                {% if showPending %}<span class="xmu-pending">Pending</span>{% endif %}
            </div>
        {% endif %}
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
                                : path('team_problem_statement', {probId: problem.probid}) %}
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
        $nameHeading => '{% if xmuBoard %}<th class="xmu-name-col" scope="col" colspan="{{ teamColspan }}">{{ xmuSolo ? "Name" : "Team" }}</th>{% else %}' . $nameHeading . '{% endif %}',
        ' title="rank"' => '{% if not xmuBoard %} title="rank"{% endif %}',
        ' title="{{ score.team.effectiveName }}"' => '{% if not xmuBoard %} title="{{ score.team.effectiveName }}"{% endif %}',
        'title="problem {{ problem.problem.name }}"' => 'title="{{ problem.problem.name }}"',
        'title="# solved / penalty time" colspan="1"' =>
            '{% if xmuBoard %}aria-label="Solved / {{ scoreboard.getRuntimeAsScoreTiebreaker() ? \'Runtime\' : \'Penalty\' }}"{% else %}title="# solved / penalty time"{% endif %} colspan="1"',
        '<th title="# solved / penalty time" colspan="2" scope="col">score</th>' => <<<'TWIG'
                {% if xmuBoard %}
                    <th scope="col" class="xmu-solved-col">Solved</th>
                    <th scope="col" class="xmu-penalty-col">{{ scoreboard.getRuntimeAsScoreTiebreaker() ? 'Runtime' : 'Penalty' }}</th>
                {% else %}
                    <th title="# solved / penalty time" colspan="2" scope="col">score</th>
                {% endif %}
TWIG,
        '{{  problem | problemBadge }}' => <<<'TWIG'
                        {% if xmuBoard %}
                            <span class="xmu-problem-label">{{ problem.shortname }}</span>
                        {% else %}
                            {{ problem | problemBadge }}
                        {% endif %}
TWIG,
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
        "{% if showLegends %}\n    <p><br/><br/></p>" => "{% if showLegends and not xmuBoard %}\n    <p><br/><br/></p>",
        '<col id="scoreflags"/>' . "\n        {% else %}\n            <col/>" => '<col id="scoreflags"/>',
        '<col id="scoreflagsmobile"/>' . "\n        {% else %}\n            <col/>" => '<col id="scoreflagsmobile"/>',
        '{% set teamColspan = 3 %}' => '{% set teamColspan = showFlags ? 3 : 2 %}',
        '{% set teamColspan = 2 %}' => '{% set teamColspan = showFlags ? 2 : 1 %}',
        '{% set problemSpan = 3 %}' => '{% set problemSpan = showFlags ? 3 : 2 %}',
        '{% set problemSpan = 2 %}' => '{% set problemSpan = showFlags ? 2 : 1 %}',
    ],
    'partials/scoreboard_summary' => [
        '{% if limitToTeamIds is null %}' => <<<'TWIG'
{% if xmuBoard|default(false) %}
    {% if limitToTeamIds is null and showTeamSubmissions %}
        {% include 'xmu/partials/board_summary.html.twig' %}
    {% endif %}
{% elseif limitToTeamIds is null %}
TWIG,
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
