<?php declare(strict_types=1);

// 仅匹配原版模板中的固定文案和控件。所有操作仍由 DOMjudge 原有的路由和表单处理。
$list = "{% include 'xmu/partials/jury_list.html.twig' %}";
// 只替换指定区间，保留上游的题目表、停赛时段表单和其他操作。
$section = static function (string $view, string $start, string $end): string {
    $source = file_get_contents("templates/jury/$view.html.twig");
    $from = strpos($source, $start);
    $to = $from === false ? false : strpos($source, $end, $from);
    if ($from === false || $to === false || $to <= $from) {
        throw new RuntimeException("模板 jury/$view 与 DOMjudge 9.0.2 不匹配。");
    }
    return substr($source, $from, $to - $from);
};
$pages = [
    'base' => [
        'toggleRefresh(\'{{ refresh.url | raw }}\', {{ refresh.after }}, {{ refresh.ajax | default(0) }});' => <<<'TWIG'
toggleRefresh('{{ refresh.url | raw }}', {{ refresh.after }}, {{ refresh.ajax | default(0) }});
            if (this.dataset.enable) {
                $('#refresh-toggle').text(refreshEnabled ? this.dataset.disable : this.dataset.enable);
            }
TWIG,
    ],
    'partials/alert' => [
        '{{ message | nl2br }}' => <<<'TWIG'
{% set juryNotice = app.request.attributes.get('_route') starts with 'jury_' %}
    {{ (juryNotice ? message|xmu_jury_notice : message)|nl2br }}
TWIG,
        'aria-label="Close"' => 'aria-label="{{ juryNotice ? "关闭" : "Close" }}"',
    ],
    'jury/base' => [
        'applyEditorTheme();' => '{% block init_editor_theme %}applyEditorTheme();{% endblock %}',
        '{% block menu %}' => <<<'TWIG'
{% block container_classes %}
    {% set page = app.request.attributes.get('_route') %}
    {% set size = 'normal' %}
    {% if page == 'jury_scoreboard' %}
        {% set size = 'board' %}
    {% elseif page starts with 'analysis_' or page in [
        'jury_problemset', 'jury_problem_testcases', 'jury_submission_source', 'jury_submission_edit_source',
        'jury_submissions', 'jury_languages', 'jury_executable', 'jury_tail_log'
    ] %}
        {% set size = 'wide' %}
    {% elseif page in [
        'jury_language_add', 'jury_language_edit', 'jury_team_category_add', 'jury_team_category_edit',
        'jury_team_affiliation_add', 'jury_team_affiliation_edit', 'jury_executable_add', 'jury_rejudging_add',
        'jury_generate_passwords', 'jury_external_contest_manage', 'jury_contest_finalize', 'jury_refresh_cache'
    ] %}
        {% set size = 'narrow' %}
    {% elseif page ends with '_add' or page ends with '_edit' or page in [
        'jury_team', 'jury_user', 'jury_problem', 'jury_team_affiliation', 'jury_team_category', 'jury_language',
        'jury_judgehost', 'jury_internal_error', 'jury_judging_verifier', 'jury_rejudging', 'jury_config', 'jury_versions'
    ] %}
        {% set size = 'medium' %}
    {% endif %}
    {{- ' xjury-page xjury-' ~ size -}}
{% endblock %}

{% block body %}
    <div class="container-fluid">
        <main class="ui main container xjury-shell{{ block('container_classes') }}">
            <div class="padding">
                {% if app.request.attributes.get('_route') != 'jury_index' %}
                    {% include 'xmu/partials/jury_tools.html.twig' with {compact: true} %}
                {% endif %}
                <div class="xjury-content">
                    <script>
                        {
                            const content = document.currentScript.parentElement;
                            // 保持正文原有的 :first-child 和 :last-child 间距。
                            document.currentScript.remove();
                            content.classList.add('xjury-loading');
                            document.addEventListener('DOMContentLoaded', () => content.classList.remove('xjury-loading'), {once: true});
                        }
                    </script>
                    {{ block('messages') }}
                    {{ block('content') }}
                    <script>
                        {
                            const content = document.currentScript.parentElement;
                            document.currentScript.remove();
                            document.dispatchEvent(new Event('xmu:jury-content'));
                            content.querySelectorAll('.xjury-form details').forEach(section => {
                                section.addEventListener('invalid', () => section.open = true, true);
                            });
                            {% if refresh.ajax|default(false) %}
                                {% include 'xmu/partials/jury_refresh.html.twig' %}
                            {% endif %}
                            if (window.jQuery?.fn.bootstrapToggle) {
                                $(content).find('input[data-toggle="toggle"]').not('[data-jury-table] input').bootstrapToggle();
                            }
                            if (window.jQuery && content.querySelector('.editor')) {
                                content.classList.add('xjury-editor-loading');
                                $(function () {
                                    const reveal = () => content.classList.remove('xjury-editor-loading');
                                    if (typeof window.require === 'function') {
                                        window.require(['vs/editor/editor.main'], reveal, reveal);
                                    } else {
                                        reveal();
                                    }
                                });
                            }
                            content.classList.remove('xjury-loading');
                        }
                    </script>
                </div>
                {% include 'xmu/partials/jury_footer.html.twig' %}
            </div>
        </main>
        {% include 'xmu/partials/loj_footer.html.twig' %}
    </div>
{% endblock %}

{% block menu %}
TWIG,
    ],
    'jury/contests' => [
        '{{ upcoming_contest.name }}' => '{{ upcoming_contest.name|xmu_contest_label }}',
        '{{ contest.name }}' => '{{ contest.name|xmu_contest_label }}',
        '<h1>Contests</h1>' => $list,
        '<h3>Current contests</h3>' => '{% if current_contests or upcoming_contest %}<details class="xjury-options mb-3"><summary>查看赛程与封榜时间</summary>',
        '<h3>All available contests</h3>' => '</details>{% endif %}',
        'No upcoming contest' => '暂无待开赛的比赛',
        '<strong>No active contest.</strong> Upcoming:<br/>' => '<strong>下一场比赛</strong>',
        '<strong>Warning:</strong> start time is undefined, but contest is finalized!' => '尚未设置开赛时间，比赛成绩却已确认。',
        'class="fa-regular fa-folder-open" style="float: right; color: black"' => 'class="fa-regular fa-folder-open float-end" title="比赛详情" aria-label="比赛详情"',
        $section('contests', '<table class="table table-hover">', '</table>') . '</table>' =>
            "{% include 'xmu/partials/jury_times.html.twig' with {detail: false} %}",
        "active from {{ upcoming_contest.activatetime | printtime('D d M Y H:i:s T') }}" =>
            "开放入场 {{ upcoming_contest.activatetime|round(0, 'floor')|date('Y-m-d H:i:s', 'Asia/Shanghai') }}（北京时间）",
        "'Activate now'" => "'立即开放'",
        "{{ button(path('jury_contest_add'), 'Add new contest', 'primary', 'plus') }}" => '',
        "{{ button(path('jury_import_export', {'_fragment':'contests'}), 'Import contest', 'primary', 'upload') }}" => '',
    ],
    'jury/contest' => [
        $section('contest', '{% if contest.isActive %}', '{% if allowRemovedIntervals %}') => <<<'TWIG'
{% if not contest.enabled %}<div class="alert alert-danger">本场比赛未启用。</div>{% endif %}
    {% if is_granted('ROLE_ADMIN') and contest.isLocked %}
        <div class="alert alert-warning">比赛已锁定，解锁后可编辑。</div>
    {% endif %}
    <details class="xjury-options xjury-contest mb-4">
        <summary>赛程、封榜与参赛设置</summary>
        {% include 'xmu/partials/jury_contest_settings.html.twig' %}
TWIG,
        '<h2>Removed intervals</h2>' => '<h2>暂停计时的时段</h2>',
        '<th>From</th>' => '<th>开始</th>', '<th>To</th>' => '<th>结束</th>',
        '<th>Duration</th>' => '<th>时长</th>', '<td>new</td>' => '<td>新增</td>',
        '<p class="nodata">None.</p>' => '<p class="nodata">暂无暂停记录</p>',
        '{{ form_widget(removedIntervalForm.add) }}' => "{{ form_widget(removedIntervalForm.add, {label:'添加'}) }}",
        'Really delete interval?' => '确定删除该时段吗？',
        "Use the format <b><code>YYYY-MM-DD HH:MM:SS[.uuuuuu] timezone</code></b> for\n                    start/end times." =>
            '开始和结束时间格式为 <code>YYYY-MM-DD HH:MM:SS[.uuuuuu] 时区</code>。',
        '<h2 class="mt-2">Problems</h2>' => '</details><h2 class="mt-2 xjury-questions">比赛题目</h2>',
        'No problems added yet' => '尚未添加题目。',
        "{{ button(path('jury_contest_edit', {'contestId': contest.cid}), 'Edit', 'primary', 'edit') }}" => '',
        "'Unlock', 'danger'" => "'解锁比赛', 'danger'",
        "'Delete', 'danger'" => "'删除比赛', 'danger'",
        "'Lock', 'secondary'" => "'锁定比赛', 'secondary'",
        "'Judge remaining testcases'" => "'评测剩余测试点'",
        "'Heat up judgehosts with contest data'" => "'预加载比赛数据'",
        'fa-file-{{ problem.problem.problemstatementType }}' => "fa-file-{{ problem.problem.problemstatementType == 'html' ? 'alt' : problem.problem.problemstatementType }}",
        'title="view problem statement"' => 'title="查看题面" aria-label="查看 {{ problem.shortname }} 的题面"',
        'title="Unlink problem from contest"' => 'title="移出比赛" aria-label="将 {{ problem.shortname }} 移出比赛"',
        'title="Judge remaining testcases"' => 'title="评测剩余测试点" aria-label="评测 {{ problem.shortname }} 的剩余测试点"',
        '{{ problem.lazyEvalResults | printLazyMode }}' => "{{ {'On demand':'按需', 'Yes':'是', 'No':'否'}[problem.lazyEvalResults|printLazyMode]|default('—') }}",
    ],
    'jury/contest_finalize' => [
        '{{ contest.name }}' => '{{ contest.name|xmu_contest_label }}',
        '<div class="col-md-5">' => '<div class="table-responsive">',
        'Contest can not yet be finalized' => '暂时无法确认成绩',
        '{{ blocker }}' => "{{ blocker|replace({'Contest not ended yet (will end at ': '比赛尚未结束（结束时间 ', ')': '）', 'Unjudged submissions found: ': '还有未评测的提交 ', 'Unanswered clarifications found: ': '还有未回复的提问 '}) }}",
        '<th>Contest ID</th>' => '<th>比赛编号</th>', '<th>Contest name</th>' => '<th>比赛名称</th>',
        '<th>Started</th>' => '<th>开赛时间</th>', '<th>Ended</th>' => '<th>结束时间</th>',
        '{{ contest.starttime | printtime }}' => "{{ contest.starttime ? contest.starttime|round(0, 'floor')|date('Y-m-d H:i:s', 'Asia/Shanghai') : '待定' }}",
        '{{ contest.endtime | printtime }}' => "{{ contest.endtime ? contest.endtime|round(0, 'floor')|date('Y-m-d H:i:s', 'Asia/Shanghai') : '待定' }}",
        '{{ form_row(form.b) }}' => "{{ form_row(form.b, {label: '追加铜牌数'}) }}",
        '{{ form_row(form.finalizecomment) }}' => "{{ form_row(form.finalizecomment, {label: '备注'}) }}",
        '{{ form_widget(form.finalize) }}' => "{{ form_widget(form.finalize, {label: '确认成绩'}) }}",
        "'Cancel', 'secondary'" => "'取消', 'secondary'",
    ],
    'jury/problems' => [
        '{% if current_contest %}' => "$list\n    {% if current_contest %}",
        '<h1>Problems in contest {{ current_contest.name }}</h1>' => '<h2 class="h5">{{ current_contest.name|xmu_contest_label }}</h2>',
        '<h1>Problems in other contests</h1>' => "{% if current_contest %}<h2 class=\"h5\">其他题目</h2>{% endif %}",
        '{{ macros.table(problems_other, table_fields) }}' =>
            "{{ macros.table(problems_other, table_fields|filter((column, key) => key != 'badges')) }}",
        "{'entities': problems_current}" => "{'entities': problems_current ?: problems_other}",
        '{% if problems_other is not empty %}' => <<<'TWIG'
{% if not current_contest and not problems_other %}<p class="nodata">暂无题目</p>{% endif %}
    {% if problems_other is not empty %}
TWIG,
        'There are no problems in this contest.' => '本场比赛还没有题目。',
        "{{ button(path('jury_problem_add'), 'Add new problem', 'primary', 'plus') }}" => '',
        "{{ button(path('jury_import_export', {'_fragment':'problemarchive'}), 'Import problem', 'primary', 'upload') }}" => '',
    ],
    'jury/users' => [
        '<h1>Users</h1>' => $list,
        "{{ button(path('jury_user_add'), 'Add new user', 'primary', 'plus') }}" => '',
        "'Reset login status of all team users'" => "'重置全部参赛账号的登录状态'",
    ],
    'jury/teams' => [
        '<h1>Teams</h1>' => $list,
        "{{ button(path('jury_team_add'), 'Add new team', 'primary', 'plus') }}" => '',
        "{{ button(path('jury_import_export', {'_fragment':'teams'}), 'Import teams', 'primary', 'upload') }}" => '',
    ],
    'jury/partials/_delete_button' => [
        ' Delete selected</button>' => ' 删除所选<span aria-live="polite"></span></button>',
    ],
    'jury/partials/rejudge_form' => [
        "{% set buttonText = 'Rejudge all for ' ~ table ~ ' ' ~ id %}" => <<<'TWIG'
{% set subject = {contest:'比赛', problem:'题目', team:'参赛者', user:'登录账号', language:'编程语言', judgehost:'评测机'}[table]|default(table) %}
{% set buttonText = '重判' ~ subject ~ ' #' ~ id ~ ' 的提交' %}
TWIG,
        "'Rejudge this submission'" => "'重判提交 #' ~ id",
        "'Restart judging'" => "'重新评测提交 #' ~ id",
        '<i class="fas fa-sync"></i> Rejudge' => '<i class="fas fa-sync" aria-hidden="true"></i> 重判',
        'id="rejudge-modal"' => 'id="rejudge-modal" aria-labelledby="rejudge-title"',
        '<div class="modal-dialog"' => '<div class="modal-dialog modal-dialog-scrollable modal-dialog-centered"',
        '<h5 class="modal-title">' => '<h5 class="modal-title" id="rejudge-title">',
        'aria-label="Close"' => 'aria-label="关闭"',
        "Include pending/correct\n                                submissions" => '包含已通过的提交',
        'Automatically apply judging(s) when ready' => '评测完成后自动应用结果',
        // DOMjudge 只在同时指定 include_all 和 auto_apply 时考虑待评测的提交。
        '<div id="rejudge-repeat"' => <<<'TWIG'
{% if includeAllButton %}<div class="form-text xjury-scope">同时勾选两项时，也会重判待评测的提交。</div>{% endif %}
                    <div id="rejudge-repeat"
TWIG,
        'Number of times to repeat this rejudging' => '重判次数',
        '>Reason</label>' => '>重判原因</label>', '>Priority</label>' => '>优先级</label>',
        'class="form-control" name="priority"' => 'class="form-select" name="priority"',
        '>low</option>' => '>低</option>', '>default</option>' => '>默认</option>', '>high</option>' => '>高</option>',
        'Additional grace time (in s)' => '额外时限（秒）',
        '>Cancel</button>' => '>取消</button>',
        'value="{{ buttonText }}"' => "value=\"{{ isRestart ? '重新评测' : '确认重判' }}\"",
    ],
    'jury/partials/submission_list' => [
        '<div class="alert alert-warning">No submissions</div>' => '<p class="xjury-empty">暂无提交</p>',
        '{{ submissionCounts.total }} submitted' => '提交 {{ submissionCounts.total }}',
        '{{ submissionCounts.correct }} correct' => '通过 {{ submissionCounts.correct }}',
        '{{ submissionCounts.unverified }} unverified' => '待核验 {{ submissionCounts.unverified }}',
        '{{ submissionCounts.shadowUnverified }} shadow differences unverified' => '待核验的差异 {{ submissionCounts.shadowUnverified }}',
        '{{ submissionCounts.ignored }} ignored' => '已忽略 {{ submissionCounts.ignored }}',
        '{{ submissionCounts.judging }} judging' => '评测中 {{ submissionCounts.judging }}',
        '{{ submissionCounts.queued }} queued (from {{submissionCounts.perteam}} teams)' => '排队中 {{ submissionCounts.queued }}（{{ submissionCounts.perteam }} 队）',
        '{{ submissionCounts.inContest }} in contest' => '赛内提交 {{ submissionCounts.inContest }}',
        '>contest</th>' => '>比赛</th>', '>time</th>' => '>时间</th>', '>team</th>' => '>选手或队伍</th>',
        '>problem</th>' => '>题目</th>', '>lang</th>' => '>语言</th>', '>old result</th>' => '>原结果</th>',
        '{%-if rejudging is defined %}new {% endif %}result</th>' => '{% if rejudging is defined %}新{% endif %}结果</th>',
        '{%- if rejudging is defined %}new {% endif %}result</th>' => '{% if rejudging is defined %}新{% endif %}结果</th>',
        '>external result</th>' => '>外部结果</th>', '>verified</th>' => '>已核验</th>',
        '>by</th>' => '>核验人</th>', '>test results</th>' => '>测试点结果</th>',
        "set verified = 'yes'" => "set verified = '是'", "set verified = 'no'" => "set verified = '否'",
        "set verified = 'claimed'" => "set verified = '已认领'",
        '>claim</a>' => '>认领</a>', '>unclaim</a>' => '>取消认领</a>',
        '<table class="data-table table table-hover table' => '<div class="table-responsive"><table class="w-100 data-table table table-hover table',
        '</table>' => '</table></div>',
    ],
    'jury/submission' => [
        "                Submission s{{ submission.submitid }}" => "                提交记录 s{{ submission.submitid }}",
        '<h2>Judgings</h2>' => '<h2>评测详情</h2>',
        'View {{ submission.files | printFiles }}' => '查看源码 {{ submission.files | printFiles }}',
        '{{ action | upper }} this submission' => '{{ submission.valid ? "忽略本次提交" : "恢复本次提交" }}',
        'Really {{ action }} submission s{{ submission.submitid }}?' => '确认{{ submission.valid ? "忽略" : "恢复" }}提交 s{{ submission.submitid }}？',
        "The problem's testcases have changed since this judging has been performed. We recommend rejudging the whole problem." =>
            '本次评测后测试数据有变更，建议重判整道题。',
        'Retrieve Full Debug Package' => '获取完整调试包',
        'value="claim" name="claim"' => 'value="认领" name="claim"',
        'value="unclaim" name="unclaim"' => 'value="取消认领" name="unclaim"',
        'Compilation <span class="compile-{{ message }}">{{ message }}</span>' =>
            '编译状态 <span class="compile-{{ message }}">{{ message|replace({"not finished yet":"尚未完成","unsuccessful":"失败","successful":"成功"}) }}</span>',
        '>Compilation output</div>' => '>编译输出</div>',
        '<table class="judging-table table table-striped table-hover table-sm" style="width: auto;">' =>
            '<div class="table-responsive"><table class="judging-table table table-striped table-hover table-sm">',
        '</tbody>' . "\n        </table>" => '</tbody></table></div>',
    ],
    'jury/partials/verify_form' => [
        'value="{% if judging.verified %}un{% endif %}mark verified"' => 'value="{{ judging.verified ? "撤销核验" : "标记已核验" }}"',
        "                with comment\n" => "                核验备注\n",
        'Judging verified' => '已核验',
    ],
    'jury/submission_source' => [
        'Source code for submission' => '提交源码',
        '<i class="fas fa-download"></i> Download' => '<i class="fas fa-download"></i> 下载',
        '<i class="fas fa-pencil-alt"></i> Edit' => '<i class="fas fa-pencil-alt"></i> 编辑',
    ],
    'jury/submission_edit_source' => [
        "        Edit submission\n" => "        编辑提交源码\n",
        "        source files\n" => '',
    ],
    'jury/partials/clarification_list' => [
        '>external ID</th>' => '>外部 ID</th>', '>contest</th>' => '>比赛</th>', '>time</th>' => '>时间</th>',
        '{{ direction }}' => "{{ direction == 'from' ? '发件人' : '收件人' }}",
        '>subject</th>' => '>主题</th>', '>text</th>' => '>内容</th>',
        '>state</th>' => '>状态</th>', '>who</th>' => '>处理人</th>', '>queue</th>' => '>队列</th>',
        "set recipient = 'All'" => "set recipient = '所有人'",
        'problem {{ clarification.contestProblem' => '题目 {{ clarification.contestProblem',
        "categories[clarification.category]|default('general')" => "categories[clarification.category]|default('一般问题')",
        "\n                        general\n" => "\n                        一般问题\n",
        'title="is answered"' => 'title="已回复"', 'title="not answered"' => 'title="未回复"',
        'title="claimed"' => 'title="已认领"', '>Claim</button>' => '>认领</button>', '>Unclaim</button>' => '>取消认领</button>',
        '<div class="table-wrapper">' => '<div class="table-wrapper table-responsive d-block">',
        'style="width:auto"' => 'style="width:100%"',
    ],
    'jury/config_check' => [
        '<div class="card w-40 float-end m-5">' => '<h1>检查配置</h1><div class="card float-lg-end ms-lg-4 mb-3">',
        '<h1>Configuration check</h1>' => '',
        '<div class="card m-3 bg-light">' => '<div class="card mb-4 bg-light text-break">',
        '<h3 class="mt-3 ms-3">' => '<h3 class="mt-3">',
        'accordion w-50 ms-5' => 'accordion',
    ],
    'jury/problem_edit' => [
        $section('problem_edit', '        <hr>', '    {% endif %}') => <<<'TWIG'
        <details class="xjury-import" {{ uploadForm.vars.submitted ? 'open' }}>
            <summary>从题包更新本题</summary>
            <p class="form-text">导入 ZIP 会更新本题。若当前比赛已使用本题，导入时将优先关联当前比赛。</p>
            {% include 'xmu/partials/jury_problem_upload.html.twig' with {upload:uploadForm, editing:true} only %}
        </details>

TWIG,
    ],
    'jury/jury_macros' => [
        // DataTables 会把隐藏列移出 DOM。切换回完整列后也要能提交。
        "$('[data-toggle]').on('change', function() {" => "$(document).on('change', '.xjury-switch input', function() {",
        <<<'TWIG'
$(function () {
            $.fn.select2.defaults.set("theme", "bootstrap-5");
TWIG => <<<'TWIG'
document.addEventListener('{{ app.request.attributes.get('_route') starts with 'jury_' ? 'xmu:jury-content' : 'DOMContentLoaded' }}', function () {
            $.fn.select2.defaults.set("theme", "bootstrap-5");
            {% if app.request.attributes.get('_route') starts with 'jury_' %}
            $.fn.select2.defaults.set("language", {
                noResults: () => '没有匹配的选项', searching: () => '正在搜索…',
                removeItem: () => '移除选项', removeAllItems: () => '清空选项', search: () => '搜索'
            });
            {% endif %}
TWIG,
        "$(function() {\n            bindColor();" => "document.addEventListener('xmu:jury-content', function() {\n            bindColor();",
        "$('select[multiple]').select2();" => <<<'TWIG'
$('select[multiple]').select2();
            {% if app.request.attributes.get('_route') starts with 'jury_' %}
            $('.xjury-form select[multiple], #filter-card select[data-filter-field]').each(function () {
                const label = this.labels[0];
                if (!label) return;
                label.id ||= this.id + '_label';
                const picker = $(this).next('.select2');
                picker.find('.select2-selection, .select2-search__field').attr('aria-labelledby', label.id);
                if (!this.required) return;

                // 原生多选框已隐藏，把必填提示和焦点交给可见的搜索框。
                const search = picker.find('.select2-search__field').attr('aria-required', 'true');
                const message = $('<div class="invalid-feedback">请至少选择一项。</div>')
                    .attr('id', this.id + '_required').insertAfter(picker);
                $(this).on('invalid', event => {
                    event.preventDefault();
                    message.addClass('d-block');
                    search.attr({'aria-invalid':'true', 'aria-describedby':message.attr('id')});
                    if (this === this.form.querySelector('input:invalid, select:invalid, textarea:invalid')) {
                        search.trigger('focus');
                    }
                }).on('change', () => {
                    if (!this.validity.valid) return;
                    message.removeClass('d-block');
                    search.removeAttr('aria-invalid aria-describedby');
                });
            });
            {% endif %}
TWIG,
        // 复选框不能嵌在详情链接里。其余列保留整行点击，键盘只需经过一次相同的链接。
        '{%- if item.link is defined %}<a' => <<<'TWIG'
{%- set rowLink = row.link is defined and key != 'checkbox' and item.toggle_partial is not defined %}
                            {%- if item.link is defined %}<a
TWIG,
        '{%- elseif row.link is defined and not item.toggle_partial is defined %}<a href="{{ row.link }}">' => <<<'TWIG'
{% elseif rowLink %}<a href="{{ row.link }}"{% if extra and key != primary %} tabindex="-1"{% endif %}>
TWIG,
        '(row.link is defined and not item.toggle_partial is defined)' => 'rowLink',
        '{% if item.toggle_partial is defined %}' => <<<'TWIG'
{% if key == 'checkbox' and item.value|default('') %}
                                <label class="xjury-select"><span class="visually-hidden">选择 {{ row.data[primary].value|default('记录') }}</span>{{ item.value|raw }}</label>
                            {% elseif item.toggle_partial is defined %}
TWIG,
        '{{- column.title|raw -}}' => <<<'TWIG'
{% if key == 'checkbox' %}<label class="xjury-select" title="全选当前列表"><input type="checkbox" class="select-all" aria-label="全选当前列表"></label>{% else %}{{- column.title|raw -}}{% endif %}
TWIG,
        'class="{{ item.cssclass' => 'class="{% if key in [\'name\', \'effective_name\', \'username\', \'hostname\'] %}xjury-name {% elseif extra and key in [\'category\', \'user_roles\', \'team\'] %}xjury-info {% endif %}{{ item.cssclass',
        '<div class="table-wrapper">' => '<div class="table-wrapper table-responsive d-block">',
        '<table style="width:auto" class="data-table' => '<table style="width:100%" data-jury-table class="data-table',
        '"autoWidth": true,' => '"autoWidth": false,',
        '{% macro table(data, fields, options) %}' => <<<'TWIG'
{% macro table(data, fields, options) %}
    {% set route = app.request.attributes.get('_route') %}
    {% set primary = {jury_users: 'username', jury_teams: 'effective_name'}[route]|default('name') %}
    {% set extra = {
        jury_contests: ['externalid', 'shortname', 'scoreboard_type', 'activatetime', 'process_balloons', 'medals_enabled'],
        jury_problems: ['externalid', 'num_contests', 'outputlimit', 'type'],
        jury_teams: ['externalid', 'label', 'num_contests', 'ip_address', 'location'],
        jury_users: ['externalid', 'teamid', 'email', 'ip_address', 'last_ip_address'],
        jury_judgehosts: ['judgehostid']
    }[route]|default([]) %}
    {% set wide = {
        jury_contests: ['cid', 'endtime', 'public', 'num_teams', 'num_problems'],
        jury_problems: ['timelimit', 'memlimit', 'num_testcases']|merge(fields.badges is defined ? ['probid'] : []),
        jury_teams: ['teamid', 'affiliation', 'status', 'stats'],
        jury_users: ['name', 'team', 'status'],
        jury_judgehosts: ['load', 'last_judgingid']
    }[route]|default([]) %}
    {% set headings = {
        'CID':'编号', 'external ID':'外部 ID', 'shortname':'简称', 'name':'名称', 'scoreboard type':'赛制', 'activate':'开放',
        'start':'开赛', 'end':'结束', 'process balloons?':'气球', 'medals?':'奖牌', 'public?':'公开',
        '# teams':'参赛数', '# problems':'题数', 'label':'编号', 'category':'组别', 'affiliation':'学校',
        '# contests':'比赛数', 'autologin IP':'自动登录 IP', 'last IP':'上次登录 IP', 'location':'座位', 'stats':'统计', 'username':'登录名',
        'email':'邮箱', 'roles':'角色', 'team':'选手或队伍', 'time limit':'时限', 'memory limit':'内存限制',
        'output limit':'输出限制', '# test cases':'测试点', 'type':'类型', 'enabled':'启用', 'status':'状态',
        'hostname':'主机名', 'last judging':'最近评测', 'language':'语言', 'time':'时间', 'problem':'题目',
        'load (5m/15m/1h/5h)':'负载（5 分 / 15 分 / 1 小时 / 5 小时）',
        'judgingid':'评测编号', 'priority':'优先级', 'team priority':'队伍优先级', 'start time':'开始时间',
        'result':'结果', 'contest':'比赛', 'judgehost':'评测机', 'description':'说明',
        'entry point':'程序入口', 'allow judge':'允许评测', 'timefactor':'时间倍率', 'extensions':'扩展名', 'executable':'编译脚本'
    } %}
TWIG,
        '{%- if column.sort is defined and column.sort %}sortable{%- endif %}' =>
            "{% if key in extra %}xjury-extra {% elseif key in wide %}xjury-wide-field {% endif %}{% if key == 'timelimit' %}text-end {% endif %}{% if column.sort is defined and column.sort %}sortable{% endif %}",
        '{{- column.title|nl2br -}}' => <<<'TWIG'
{% if key == 'badges' %}题号
                        {%- elseif extra and key == 'status' %}状态
                        {%- elseif route == 'jury_users' and key == 'teamid' %}队伍 ID
                        {%- else %}{{- headings[column.title]|default(column.title)|nl2br -}}{% endif %}
TWIG,
        // 保留原组名用于搜索和导入核对，自定义组别直接显示原名。
        '{%- set item = attribute(row.data, key) %}' => <<<'TWIG'
{%- set item = attribute(row.data, key) %}
                        {% if route == 'jury_teams' and key == 'category' %}
                            {% set groupName = {'xmu-solo':'个人组', 'xmu-team':'团队组', system:'系统', 'self-registered':'自行注册'}[item.value.externalid|default('')]|default(item.value.name|default('—')) %}
                        {% endif %}
TWIG,
        '{%- if item.filterKey is defined and item.filterValue is defined %}' => <<<'TWIG'
{% if route == 'jury_teams' and key == 'category' %} data-search="{{ groupName }} {{ item.value }}" data-order="{{ item.value }}"{% endif %}
                                {%- if item.filterKey is defined and item.filterValue is defined %}
TWIG,
        '{% elseif key == "status" %}' => <<<'TWIG'
{% elseif route == 'jury_teams' and key == 'category' %}
                                <span class="xjury-group" title="{{ item.value }}">{{ groupName }}</span>
                            {% elseif key == 'status' and route in ['jury_teams', 'jury_users', 'jury_judgehosts'] %}
                                {% set states = {
                                    jury_teams: {noconn:'未访问', crit:'未提交', warn:'尚未过题', ok:'已过题'},
                                    jury_users: {noconn:'从未登录', ok:'有登录记录'},
                                    jury_judgehosts: {noconn:'未连接', crit:'离线', warn:'响应延迟', ok:'在线'}
                                } %}
                                <span class="xjury-status is-{{ item.value }}">{{ states[route][item.value]|default(item.value) }}</span>
                            {% elseif key == "status" %}
TWIG,
        '{% elseif key == "country" %}' => <<<'TWIG'
{% elseif route == 'jury_contests' and key == 'name' %}
                                {{- item.value|xmu_contest_label -}}
                            {% elseif route == 'jury_judgehosts' and key == 'enabled' %}
                                {{- item.value == 'yes' ? '是' : '否' -}}
                            {% elseif route == 'jury_queue_tasks' and key == 'priority' %}
                                {{- {low:'低', default:'默认', high:'高'}[item.value]|default(item.value) -}}
                            {% elseif route == 'jury_queue_tasks' and key == 'starttime' and item.value == 'not started yet' %}
                                尚未开始
                            {% elseif key == 'num_teams' and item.value == 'all' %}
                                全部
                            {% elseif route == 'jury_languages' and key == 'entrypoint' %}
                                {{- item.value == 'yes' ? '需要' : '无需指定' -}}
                            {% elseif route == 'jury_contests' and key in ['activatetime', 'starttime', 'endtime'] and item.sortvalue is not null and item.value matches '/^[0-9]{1,2}:[0-9]{2}/' %}
                                <time><span>{{ item.title|slice(0, 10) }}</span> {{ item.value }}</time>
                            {% elseif key == "country" %}
TWIG,
        'title="{{ action.title }}"' => <<<'TWIG'
{% set actionLabel = {
    'edit this contest':'编辑比赛', 'delete this contest':'删除比赛', 'edit this team':'编辑参赛者',
    'delete this team':'删除参赛者', 'send clarification to this team':'发送消息', 'edit this user':'编辑账号',
    'enable judgehost':'启用评测机', 'disable judgehost':'暂停评测机', 'delete this judgehost':'删除评测机',
    'change priority to low':'设为低优先级', 'change priority to default':'恢复默认优先级',
    'change priority to high':'设为高优先级', 'view judgetasks':'查看评测任务',
    'delete this user':'删除账号', 'view problem statement':'查看题面', 'export problem as zip-file':'导出题包',
    'edit this problem':'编辑题目', 'delete this problem':'删除题目',
    'delete this problem - problem belongs to a locked contest':'题目属于已锁定的比赛，无法删除',
    'view contest problemset document':'查看比赛题面'
}[action.title]|default(action.title) %}title="{{ actionLabel }}" aria-label="{{ actionLabel }}"
TWIG,
        'fa-{{ action.icon }}' => "fa-{{ action.icon == 'file-html' ? 'file-alt' : action.icon }}",
        '"paging": false,' => <<<'TWIG'
"paging": false,
                {% if route == 'jury_judgehosts' %}"search": {"search": document.getElementById('xjury-search')?.value || ''},{% endif %}
                {% if extra %}"layout": {"topStart": null, "topEnd": null, "bottomStart": null, "bottomEnd": null},{% endif %}
TWIG,
        '"searchPlaceholder": "filter table",' => <<<'TWIG'
"searchPlaceholder": "搜索列表", "emptyTable": "暂无记录", "zeroRecords": "没有匹配的记录",
                    "aria": {"orderable": "，排序", "orderableReverse": "，反向排序", "orderableRemove": "，取消排序"},
TWIG,
        // 管理列表在每张表输出后立即初始化，避免等待页尾脚本时闪出完整表格。
        <<<'TWIG'
$().ready(function () {
            $('.data-table').DataTable({
TWIG => <<<'TWIG'
$('[data-jury-table]:not(.dataTable)').each(function () {
            if ($.fn.bootstrapToggle) {
                $(this).find('input[data-toggle="toggle"]').bootstrapToggle();
            }
            $(this).DataTable({
TWIG,
        "{aTargets: ['sortable'], bSortable: true}," => "{aTargets: ['xjury-extra'], bVisible: false},\n                    {% if wide %}{aTargets: ['xjury-wide-field'], bVisible: !matchMedia('(max-width: 767.98px)').matches || $('#xjury-columns').is(':checked')},{% endif %}
                    {aTargets: ['sortable'], bSortable: true},",
    ],
    'jury/versions' => [
        $section('versions', '{% for lang in data %}', '{% endblock %}') =>
            "{% include 'xmu/partials/jury_versions.html.twig' with {data:data} only %}\n",
    ],
    'jury/queue_tasks' => [
        "{{ macros.table(queueTasksTable, tableFields, numActions, {'ordering': 'false'}) }}" => <<<'TWIG'
{% if queueTasksTable %}
        {{ macros.table(queueTasksTable, tableFields, {ordering:'false'}) }}
    {% else %}
        <p class="xjury-empty">暂无排队任务</p>
    {% endif %}
TWIG,
    ],
    'jury/partials/judgehost_list' => [
        "{{ macros.table(judgehosts, table_fields, {ordering: 'false'}) }}" => <<<'TWIG'
{% if judgehosts %}
    {{ macros.table(judgehosts, table_fields, {ordering: 'false'}) }}
{% else %}
    <p class="xjury-empty">暂无评测机</p>
{% endif %}
TWIG,
    ],
    'jury/judgehosts' => [
        '<div class="mb-4">' =>
            '<details class="xjury-more xjury-host-actions mb-4"><summary>批量操作</summary><div class="button-row">',
        '<div class="d-inline">' => '<div class="button-row">',
        "</div>\n        </div>\n\n    {%- endif %}" => "</div>\n        </div></details>\n\n    {%- endif %}",
        '<i class="fas fa-trash"></i>' => '<i class="fas fa-eye-slash" aria-hidden="true"></i>',
        'Start all judgehosts' => '启用全部评测机',
        'Pause all judgehosts' => '暂停全部评测机',
        'Auto-hide judgehosts' => '停用并隐藏离线评测机',
        'Edit visible judgehosts' => '编辑可见评测机',
        'Edit all judgehosts' => '编辑全部评测机',
    ],
    'jury/submissions' => [
        // 视图切换使用普通链接，避免方向键触发整页刷新。
        $section('submissions', '<div class="btn-group btn-group-sm mb-3"', '    {% if disabledLangs %}') => <<<'TWIG'
<div class="xjury-statusbar">
        <nav class="xmu-segmented xjury-views" aria-label="提交状态">
            {% for idx, type in viewTypes %}
                <a href="{{ path('jury_submissions', {view: type}) }}"
                   {% if idx == view %}aria-current="page"{% endif %}>
                    {{ {all:'全部', unverified:'待核验', unjudged:'待评测', judging:'评测中'}[type]|default(type) }}
                </a>
            {% endfor %}
        </nav>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="filter-toggle" data-bs-toggle="collapse"
                data-bs-target="#filter-card" aria-controls="filter-card" aria-expanded="{{ hasFilters ? 'true' : 'false' }}">
            <i class="fas fa-filter" aria-hidden="true"></i> 筛选
        </button>
    </div>
    <div id="filter-card" class="collapse{{ hasFilters ? ' show' }}">
        <div class="card mb-3">
            <div class="card-body">
                {{ form_start(form, {attr: {class: 'row row-cols-2 row-cols-lg-3 gx-2 gx-md-3'}}) }}
                {% for key, label in {
                    problem_id:'题目', language_id:'编程语言', category_id:'参赛分组',
                    affiliation_id:'学校与机构', team_id:'选手或队伍', result:'评测结果'
                } %}
                    {{ form_row(form[key], {
                        label: label, label_attr: {id: form[key].vars.id ~ '_label'}, row_attr: {class: 'mb-2'},
                        attr: form[key].vars.attr|merge({'data-placeholder':'不限'})
                    }) }}
                {% endfor %}
                <div class="col-12 d-flex gap-2">
                    {{ form_widget(form.apply, {label:'应用筛选'}) }}
                    {{ form_widget(form.clear, {label:'清空筛选'}) }}
                </div>
                {{ form_end(form) }}
            </div>
        </div>
    </div>

TWIG,
        'The following languages are currently not allowed to be judged:' => '以下语言已暂停评测',
        'The following problems are currently not allowed to be judged:' => '以下题目已暂停评测',
        $section('submissions', "$('input[name=viewtype]')", "            $('#submissions_filter_clear')") => '',
    ],
    'jury/rejudgings' => ['No rejudgings defined' => '还没有重判记录', "'Add new rejudging'" => "'发起重判'"],
    'jury/check_judgings' => [
        '{{ numChecked }} submissions checked:' => '已检查 {{ numChecked }} 份提交，',
        '{{ unexpected | length }} unexpected results,' => '其中 {{ unexpected | length }} 份与预期不符，',
        '{{ multiple | length }} automatically verified (multiple outcomes),' => '{{ multiple | length }} 份符合多个预期结果之一，',
        '{{ multiple | length }} to check manually,' => '{{ multiple | length }} 份需人工核对，',
        '{{ verified | length }} automatically verified' => '{{ verified | length }} 份符合预期。',
        '{{ numUnchecked }} submissions not checked:' => '本次跳过 {{ numUnchecked }} 份，',
        '{{ earlier | length }} verified earlier,' => '其中 {{ earlier | length }} 份之前已核对，',
        '{{ nomatch | length }} without magic string' => '{{ nomatch | length }} 份未指定预期结果。',
        '<th>problem</th><th>file(s)</th>' => '<th>题目</th><th>提交文件</th>',
        '<th>actual</th>' => '<th>实际判定</th>', '<th>expected (one of)</th>' => '<th>预期判定（任一）</th>',
        "'Automatically verified'" => "'已自动核对'", "'Verified earlier'" => "'此前已核对'",
        "'Without magic string'" => "'未指定预期结果'",
        '<h2>Problem runtime analytics</h2>' => '<h2>各题运行时间</h2>',
        <<<'TWIG'
        You probably want to <a href="{{ path('jury_contest', {'contestId': contestId }) }}">rejudge</a>
        all submissions with a reasonable overshoot and
        {%- if not is_granted('ROLE_ADMIN') %} let an admin {% endif %}
        judge the
        {%- if is_granted('ROLE_ADMIN') %}<a href="{{ path('jury_contest_request_remaining', {'contestId': contestId}) }}">{% endif %}
          remaining testcases
        {%- if is_granted('ROLE_ADMIN') %}</a>{% endif %}.
        After this compare the maximum runtime for <code>Accepted</code>
        solutions and tune those against expected <code>Time Limit Exceeded</code> solutions.<br>
TWIG => <<<'TWIG'
        <p>点击题号，比较标程和预期超时程序的运行时间。数据不全时，可在<a href="{{ path('jury_contest', {contestId: contestId}) }}">比赛详情</a>中调整额外时限后重判，
        {%- if is_granted('ROLE_ADMIN') %}再<a href="{{ path('jury_contest_request_remaining', {contestId: contestId}) }}">评测剩余测试点</a>{% else %}并请管理员评测剩余测试点{% endif %}。</p>
TWIG,
    ],
    'jury/clarifications' => [
        '<div class="alert alert-danger">No active contests</div>' => '<p class="xjury-empty">暂无已开放的比赛</p>',
        $section('clarifications', '<div class="float-end">', "    {%- endif %}\n\n    <script>") => <<<'TWIG'
{% set currentFilter = currentFilter in ['new', 'handled', 'general'] ? currentFilter : null %}
        <div class="xjury-statusbar">
            <nav class="xmu-segmented xjury-views" aria-label="答疑状态">
                {% for type, label in {all:'全部', new:'待回复', handled:'已处理', general:'公告'} %}
                    {% set active = type == currentFilter|default('all') %}
                    <a href="{{ path('jury_clarifications', {filter: type, queue: currentQueue}) }}"
                       {% if active %}aria-current="page"{% endif %}>{{ label }}</a>
                {% endfor %}
            </nav>
            <div class="d-flex gap-2">
                <a href="{{ path('jury_html_export_clarifications') }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                    <i class="fas fa-print" aria-hidden="true"></i> 打印答疑记录
                </a>
                <a href="{{ path('jury_clarification_new') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-envelope" aria-hidden="true"></i> 发送消息
                </a>
            </div>
        </div>
        {% if queues %}
            <nav class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-label="答疑队列">
                <span>队列</span>
                {% for choices in [{all:'全部', unassigned:'未分配'}, queues] %}
                    {% for queue, label in choices %}
                        <a href="{{ path('jury_clarifications', {queue: queue, filter: currentFilter|default('all')}) }}"
                           class="btn btn-sm btn-secondary{{ queue == currentQueue ? ' active' }}"
                           {% if queue == currentQueue %}aria-current="page"{% endif %}>{{ label }}</a>
                    {% endfor %}
                {% endfor %}
            </nav>
        {% endif %}

        {% set groups = {
            new: {id:'newrequests', title:'待回复', items:newClarifications, empty:'暂无待回复的问题'},
            handled: {id:'oldrequests', title:'已处理', items:oldClarifications, empty:'暂无已处理的问题'},
            general: {id:'clarifications', title:'公告', items:generalClarifications, empty:'暂无公告'}
        } %}
        {% for type, group in groups %}
            {% if currentFilter is null or currentFilter == type %}
                {% if group.items %}
                    <h2 id="{{ group.id }}">{{ group.title }}</h2>
                    {% include 'jury/partials/clarification_list.html.twig' with {clarifications: group.items, direction: type == 'general' ? 'to' : 'from'} %}
                {% elseif currentFilter == type %}
                    <p class="xjury-empty" id="{{ group.id }}">{{ group.empty }}</p>
                {% else %}
                    <span id="{{ group.id }}"></span>
                {% endif %}
            {% endif %}
        {% endfor %}
        {% if currentFilter is null and not (newClarifications or oldClarifications or generalClarifications) %}
            <p class="xjury-empty">暂无答疑记录</p>
        {% endif %}

TWIG,
        // 筛选仅改变 URL，表格内变更队列的 POST 请求沿用原版。
        "$(this).closest('label').text().trim()" => '$(this.labels).text().trim()',
        $section('clarifications', '        function doSwitch()', '        $().ready(function () {') => '',
        $section('clarifications', "            $('input[name=queue]')", "        });\n    </script>") => '',
    ],
    'jury/clarification_new' => ['<h1>Send Clarification</h1>' => '<h1>发送消息</h1>'],
    'jury/partials/clarification_form' => [
        '{{ form_row(form.recipient) }}' => "{{ form_row(form.recipient, {label:'收件人'}) }}",
        '{{ form_row(form.subject) }}' => "{{ form_row(form.subject, {label:'主题'}) }}",
        '{{ form_row(form.message) }}' => "{{ form_row(form.message, {label:'内容'}) }}",
        'rendered preview' => '预览', 'Start typing to see a preview of your message' => '输入消息后可预览内容。',
        '</i> Send</button>' => '</i> 发送</button>', 'Add canned answer...' => '选择常用回复',
    ],
    'jury/problem' => [
        '{{ contestProblem.contest.name }}' => '{{ contestProblem.contest.name|xmu_contest_label }}',
        '<th>CID</th>' => '<th>编号</th>', '<th>Contest<br/>shortname</th>' => '<th>简称</th>',
        '<th>Contest<br/>name</th>' => '<th>比赛名称</th>', '<th>Problem<br/>shortname</th>' => '<th>题号</th>',
        '<th>Allow<br/>submit</th>' => '<th>允许提交</th>', '<th>Allow<br/>judge</th>' => '<th>允许评测</th>',
        'No contests defined' => '暂无关联比赛',
        $section('problem', '<h3>Attachments</h3>', '<h3>Submissions</h3>') =>
            "{% include 'xmu/partials/jury_attachments.html.twig' %}\n\n    ",
        '{{ problem.timelimit }} sec' => '{{ problem.timelimit }} 秒',
        '{{ defaultMemoryLimit }} kB (default)' => '{{ (defaultMemoryLimit * 1024)|printSize }}（默认）',
        '{{ defaultOutputLimit }} kB (default)' => '{{ (defaultOutputLimit * 1024)|printSize }}（默认）',
        '{{ problem.memlimit }} kB' => '{{ (problem.memlimit * 1024)|printSize }}',
        '{{ problem.outputlimit }} kB' => '{{ (problem.outputlimit * 1024)|printSize }}',
        '{{ defaultRunExecutable }}</a>' . "\n                            (default)" => '{{ defaultRunExecutable }}</a>（默认）',
        '{{ defaultCompareExecutable }}</a>' . "\n                                (default)" => '{{ defaultCompareExecutable }}</a>（默认）',
        'Run script combines run and compare script.' => '由运行脚本完成比较',
        '{{ type }}' => "{{ {'pass-fail':'通过制', scoring:'计分制'}[type]|default(type) }}",
        $section('problem', '<i title="view problem statement"', '</a>') => '查看题面',
        '<em>all languages enabled for the corresponding contest</em>' => '跟随比赛设置',
        $section('problem', '<ul>', '</ul>') . '</ul>' => "{% include 'xmu/partials/jury_languages.html.twig' with {languages: problem.languages, globalScope: false} only %}",
        '">details' => '">查看', '/ edit' => '／编辑', 'no testcases' => '暂无测试数据',
        '<h3>Contests</h3>' => '<h3>关联比赛</h3>',
        '<h3>Submissions</h3>' => '<h3>提交记录</h3>', "'Export', 'secondary'" => "'导出题包', 'secondary'",
        "'Judge remaining testcases'" => "'评测剩余测试点'",
    ],
    'jury/scoreboard' => [
        ' data-ajax-refresh-after="pinScoreheader"' => '',
        $section('scoreboard', '{% block extrafooter %}', '{% endblock %}') . '{% endblock %}' => '',
    ],
    'jury/partials/team_score_and_submissions' => [
        '>Score</h2>' => '>本场成绩</h2>',
        "{% include 'partials/scoreboard_table.html.twig' with {displayRank: true, jury: true} %}" => <<<'TWIG'
{% if scoreboard.scores[team.teamid] is defined %}
        {% include 'partials/scoreboard_table.html.twig' with {displayRank: true, jury: true} %}
    {% else %}
        <p class="xjury-empty">该参赛者暂无本场成绩。</p>
    {% endif %}
TWIG,
        '    Submissions' => '    提交记录',
        'restricted to {{ restrictionText }}' => '仅显示 {{ restrictionText }}',
        '>show all</a>' => '>查看全部</a>',
    ],
];

$recordLabels = [
    'External ID'=>'外部 ID', 'Name'=>'名称', 'Testcases'=>'测试数据', 'Timelimit'=>'时间限制',
    'Memory limit'=>'内存限制', 'Output limit'=>'输出限制', 'Problem statement'=>'题面',
    'Run script'=>'运行脚本', 'Compare script'=>'答案比较器', 'Compare script arguments'=>'比较器参数',
    'Type'=>'题型', 'Languages'=>'评测语言', 'Colour'=>'颜色', 'Mime type'=>'文件类型',
];
foreach ($recordLabels as $from => $to) {
    $pages['jury/problem']["<th>$from</th>"] = "<th>$to</th>";
}
$pages['jury/problem']["'Edit', 'primary'"] = "'编辑', 'primary'";
$pages['jury/problem']["'Delete', 'danger'"] = "'删除', 'danger'";

// 沿用原有 POST 表单及权限，用可直接操作的原生开关替代加载后拼装的按钮。
foreach ([
    'contest' => "contest.name|xmu_contest_label ~ ' ' ~ {submit:'允许提交', balloons:'发放气球', tiebreaker:'同分时比较运行时间', medals:'启用奖牌', public:'公开比赛'}[type]",
    'problem' => "contestProblem.contest.name|xmu_contest_label ~ ' 题目 ' ~ contestProblem.shortname ~ ' ' ~ (type == 'submit' ? '允许提交' : '允许评测')",
    'language' => "language.name ~ ' ' ~ {jury_language_toggle_submit:'允许提交', jury_language_toggle_judge:'允许评测', jury_language_toggle_filter_compiler_files:'按扩展名过滤文件'}[path]",
] as $entity => $label) {
    $pages["jury/partials/{$entity}_toggle"] = [
        '<input type="checkbox" data-toggle="toggle" data-size="mini" data-on="Yes" data-off="No"' =>
            '<label class="form-switch xjury-switch"><input class="form-check-input" type="checkbox" role="switch" aria-label="{{ ' . $label . ' }}"',
        '</form>' => '</label></form>',
    ];
}
foreach (['contest', 'contests', 'language', 'languages', 'problem'] as $view) {
    $pages["jury/$view"]['{{ macros.toggle_extrahead() }}'] = '';
}

foreach ([
    'Name' => '题目名称', 'Shortname' => '题号',
    'Points' => '分值', 'Allow<br>submit' => '提交', 'Allow<br>judge' => '评测', 'Color' => '颜色', 'Lazy eval' => '提前停止评测',
] as $from => $to) {
    $pages['jury/contest']["<th>$from</th>"] = "<th>$to</th>";
}

// 保留每格的原生链接，键盘只停在名称列。独立操作和开关不共用详情链接。
foreach ([
    'contest' => ['{% for problem in problems %}', '{{ problem.problem.name }}', '查看题目 {{ problem.shortname }}'],
    'problem' => ['{% for contestProblem in problem.contestProblems %}', '{{ contestProblem.contest.name }}', '查看比赛 {{ contestProblem.contest.shortname }}'],
] as $view => [$start, $name, $label]) {
    $row = $section($view, $start, '{% endfor %}');
    $link = '<a href="{{ link }}">';
    $links = strtr($row, [
        $link . $name => $link . $name,
        $link . '&nbsp;' => '<a href="{{ link }}" tabindex="-1" aria-label="' . $label . '">&nbsp;',
        $link => '<a href="{{ link }}" tabindex="-1">',
    ]);
    $pages["jury/$view"][$row] = strtr($links, $pages["jury/$view"]);
}

// 标签页沿用页面标题。详情页用编号区分，避免把姓名、账号或题目内容带入浏览历史。
$tabTitles = [
    'contests' => '比赛管理', 'contest' => '比赛 #{{ contest.cid }}',
    'problems' => '题目管理', 'problem' => '题目 #{{ problem.probid }}',
    'problemset' => '预览题面',
    'teams' => '选手与队伍',
    'users' => '登录账号',
    'team_category' => '参赛分组 #{{ teamCategory.categoryid }}',
    'team_affiliation' => '学校与机构 #{{ teamAffiliation.affilid }}',
    'scoreboard' => '比赛榜单', 'balloons' => '气球发放',
    'clarification' => '答疑 #{{ origclar.clarid }}', 'clarification_new' => '发送消息',
    'submission' => '提交 #{{ submission.submitid }}',
    'submission_source' => '源码 #{{ submission.submitid }}',
    'submission_edit_source' => '编辑源码 #{{ submission.submitid }}',
    'analysis/contest_overview' => '比赛统计', 'analysis/problem' => '题目统计 #{{ problem.probid }}',
    'analysis/team' => '队伍统计 #{{ team.teamid }}',
    'rejudging' => '重判 #{{ rejudging.rejudgingid }}',
    'rejudging_finish' => '处理重判 #{{ rejudging.rejudgingid }}',
    'print' => '打印', 'print_result' => '打印结果',
    'judgehost' => '评测机 {{ judgehost.hostname }}',
    'judge_tasks' => '评测任务 #{{ queueTask.queueTaskid }}',
    'executable' => '评测脚本 {{ executable.execid }}', 'executables' => '评测脚本',
    'languages' => '编程语言', 'language' => '{{ language.name }}',
    'language_edit' => '编辑语言 {{ language.langid }}',
    'config_check' => '检查配置', 'tail_log' => '系统日志',
];
foreach ([
    'contest_add' => ['Add contest', '新建比赛'], 'contest_edit' => ['Edit contest {{ contest.cid }}', '编辑比赛 #{{ contest.cid }}'],
    'problem_add' => ['Add problem', '新建题目'], 'problem_edit' => ['Edit problem {{ problem.probid }}', '编辑题目 #{{ problem.probid }}'],
    'team_add' => ['Add team', '添加参赛者'], 'team_edit' => ['Edit team {{ team.teamid }}', '编辑参赛者 #{{ team.teamid }}'],
    'user_add' => ['Add user', '新建登录账号'], 'user_edit' => ['Edit user {{ user.userid }}', '编辑登录账号 #{{ user.userid }}'],
    'problem' => ['Problem {{ problem.name }}', '<small class="xjury-kind">题目</small> {{ problem.name }}'],
    'check_judgings' => ['Judging verifier', '核对试判'], 'submissions' => ['Submissions', '提交记录'],
    'rejudgings' => ['Rejudgings', '重判记录'], 'clarifications' => ['Clarifications', '比赛答疑'],
    'judgehosts' => ['Judgehosts', '评测机'], 'versions' => ['Compiler and runner version overview', '编译器与运行环境'],
    'internal_errors' => ['Internal errors', '评测错误'], 'team_categories' => ['Categories', '参赛分组'],
    'team_affiliations' => ['Affiliations', '学校与机构'], 'auditlog' => ['Auditlog', '操作日志'],
    'config' => ['Configuration', '系统设置'],
    'contest_finalize' => ['Finalize contest', '确认比赛成绩'],
    'user_generate_passwords' => ['Generate passwords', '参赛密码'],
    'team_category' => ['Category {{ teamCategory.name }}', '<small class="xjury-kind">参赛分组</small> {{ teamCategory.name }}'],
    'team_category_add' => ['Add category', '新建参赛分组'],
    'team_category_edit' => ['Edit category {{ teamCategory.categoryid }}', '编辑参赛分组 #{{ teamCategory.categoryid }}'],
    'team_affiliation' => ['Affiliation {{ teamAffiliation.name }}', '<small class="xjury-kind">学校与机构</small> {{ teamAffiliation.name }}'],
    'team_affiliation_add' => ['Add affiliation', '添加学校或机构'],
    'team_affiliation_edit' => ['Edit affiliation {{ teamAffiliation.affilid }}', '编辑学校或机构 #{{ teamAffiliation.affilid }}'],
    'rejudging_form' => ['Add rejudging', '发起重判'],
    'rejudging_add' => ['Creating rejudging...', '正在创建重判任务…'],
    'analysis/languages' => ['Language stats', '编程语言统计'],
    'analysis/team' => ['Team {{ team.teamid }}: {{ team.effectiveName }}', '<small class="xjury-kind">队伍统计</small> {{ team.effectiveName }}'],
    'judgehost' => ['Judgehost {{ judgehost.hostname | printHost }}', '<small class="xjury-kind">评测机</small> {{ judgehost.hostname | printHost }}'],
    'judgehosts_edit_multiple' => ['Edit Judgehosts', '批量编辑评测机'],
    'internal_error' => ['Internal error e{{ internalError.errorid }}', '评测错误 #{{ internalError.errorid }}'],
    'internal_error_resolve' => ['Resolving internal error...', '正在处理评测错误…'],
    'language' => ['Language {{ language.name }}', '<small class="xjury-kind">编程语言</small> {{ language.name }}'],
    'language_add' => ['Add language', '添加编程语言'],
    'language_edit' => ['Edit language {{ language.langid }}', '编辑编程语言 {{ language.langid }}'],
    'languages' => ['Enabled languages', '已启用的编程语言'],
    'executable' => ['Executable <code>{{ executable.execid }}</code>', '<small class="xjury-kind">评测脚本</small> <code>{{ executable.execid }}</code>'],
    'executable_add' => ['Add executable', '添加评测脚本'],
    'executables' => ['Used executables', '使用中的评测脚本'],
    'queue_tasks' => ['Queue tasks', '后台任务'],
    'error' => ['Error', '操作失败'],
    'judge_tasks' => ['Judge tasks for queue task {{ queueTask.queueTaskid }}', '队列任务 #{{ queueTask.queueTaskid }} 的评测记录'],
    'refresh_cache' => ['Refresh cache', '刷新榜单缓存'],
    'external_contest' => ['External contest', '外部比赛'],
    'external_contest_manage' => ['Configure external contest', '配置外部比赛'],
    'shadow_differences' => ['Shadow differences', '影子评测差异'],
    'tail_log' => ['Last 200 lines of <kbd>{{ logFile }}</kbd>', '日志 <kbd>{{ logFile }}</kbd> 的最近 200 行'],
    'balloons' => ['Balloons - {{ current_contest.name }}', '<small class="xjury-kind">气球发放</small> {{ current_contest.name|xmu_contest_label }}'],
] as $view => [$from, $to]) {
    $pages["jury/$view"]["<h1>$from</h1>"] = $view === 'judgehosts' ? $list : "<h1>$to</h1>";
    $tabTitles[$view] ??= $to;
}
// 保留原始的级联影响清单、错误信息和提交地址。
foreach (['delete', 'delete_modal'] as $view) {
    $pages["jury/$view"] = [
        '{% block title %}' => <<<'TWIG'
{% set type = {
    'problem':'题目', 'problem attachment':'题目附件', 'contest':'比赛', 'team':'参赛者', 'user':'登录账号', 'language':'编程语言',
    'judgehost':'评测机', 'team category':'参赛分组', 'team affiliation':'学校或机构', 'executable':'评测脚本'
}[type]|default(type) %}
{% block title %}
TWIG,
        "You're about to delete {{ type }} {{ primaryKey }} \"{{ description }}\"." => '将删除 {{ type }} #{{ primaryKey }}「{{ description }}」。',
        'Warning, this will:' => '此操作会影响以下数据',
        'Are you sure?' => '确认删除吗？',
        '<li>{{ message }}</li>' => "<li>{{ message == 'Cascade to problem attachment contents' ? '一并删除附件内容' : message }}</li>",
        'Error: {{ messages.0 }}' => '无法删除。{{ messages.0 }}',
    ];
}
$pages['jury/delete'] += [
    'Delete {{ type }} {{ primaryKey }} - "{{ description }}" - {{ parent() }}' => '删除 {{ type }} #{{ primaryKey }}',
    '<h1>Delete {{ type }} {{ primaryKey }} - "{{ description }}"</h1>' => '<h1>删除 {{ type }} #{{ primaryKey }}</h1>',
    '>Cancel</a>' => '>取消</a>', '>Delete</button>' => '>删除</button>',
];
$plural = "{{ count }} {% if type|slice(-1) == 'y' %}{{ type|slice(0, -1) }}ies{% else %}{{ type }}s{% endif %}";
$pages['jury/delete_modal'] += [
    "Delete $plural" => '删除 {{ count }} 项记录',
    "You're about to delete the following $plural:" => '将删除以下 {{ count }} 项记录',
    'Delete {{ type }} {{ primaryKey }} - "{{ description }}"' => '删除 {{ type }} #{{ primaryKey }}',
    '{% if isError %}OK{% else %}Cancel{% endif %}' => '{% if isError %}关闭{% else %}取消{% endif %}',
    '{% block buttonText %}Delete' => '{% block buttonText %}删除',
];
$pages['jury/refresh_cache']['{{ current_contest.name }}'] = '{{ current_contest.name|xmu_contest_label }}';
$pages['jury/balloons']['<h1>Balloons</h1>'] = '<h1>气球发放</h1>';
foreach ([
    'External ID'=>'外部 ID', 'Entry point'=>'程序入口', 'Allow submit'=>'允许提交', 'Allow judge'=>'允许评测',
    'Time factor'=>'时间倍率', 'Compile script'=>'编译脚本', 'Extensions'=>'扩展名',
    'Filter files passed to compiler by extension list'=>'仅编译指定扩展名的文件',
    'Compiler version'=>'编译器版本', 'Runner version'=>'运行环境版本',
] as $from => $to) {
    $pages['jury/language']["<th>$from</th>"] = "<th>$to</th>";
}
$pages['jury/language'] += [
    '{{ language.externalid }}' => "{{ language.externalid|default('—') }}",
    '{{ language.requireEntryPoint | printYesNo }}' => "{{ language.requireEntryPoint ? '需要' : '无需指定' }}",
    '<span class="nodata">none specified</span>' => '未指定',
    '<h3>Recent submissions</h3>' => '<h3>最近提交</h3>',
    "'Edit', 'primary'" => "'编辑', 'primary'", "'Delete', 'danger'" => "'删除', 'danger'",
    "'Judge remaining testcases'" => "'评测剩余测试点'",
];
foreach (['compiler', 'runner'] as $kind) {
    $cmd = "language.{$kind}VersionCommand";
    $version = "language.{$kind}Version";
    $pages['jury/language'][$section('language', "{% if $cmd %}", '</td>')] = <<<TWIG
{% if $cmd %}<pre class="output_text">$ {{ $cmd }}</pre>{% endif %}
                            {% if $version %}<pre class="output_text">{{ $version }}</pre>{% elseif not $cmd %}—{% endif %}
TWIG;
}
$pages['jury/languages']['<h1>Disabled languages</h1>'] = '<h2>已停用的编程语言</h2>';
$pages['jury/languages']["'Add new language'"] = "'添加编程语言'";
$pages['jury/executables']['<h1>Unused executables</h1>'] = '<h2>未使用的评测脚本</h2>';
$pages['jury/executable']['<h1>Content</h1>'] = '<h2>脚本内容</h2>';
$pages['jury/analysis/problem']['<h1>Problem {{ problem.probid }}: '] = '<h1><small class="xjury-kind">题目统计</small> ';
$pages['jury/analysis/contest_overview']['<h1>{{ current_contest.name }}</h1>'] = '<h1><small class="xjury-kind">比赛统计</small> {{ current_contest.name|xmu_contest_label }}</h1>';
// 图表下载按钮会改变标题栏高度，与图表容器同时生成。
$downloadGraphs = "{% include 'jury/analysis/download_graphs.html.twig' %}";
foreach (['contest_overview', 'team', 'problem'] as $view) {
    $boundary = "{% endblock %}\n\n{% block extrafooter %}";
    $pages["jury/analysis/$view"][$boundary] = "$downloadGraphs\n$boundary";
    $pages["jury/analysis/$view"][$downloadGraphs] = '';
}
$pages['jury/analysis/download_graphs']['$(function () {'] = "document.addEventListener('xmu:jury-content', function () {";
$pages['jury/partials/submission_graph']['$(function () {'] = "document.addEventListener('xmu:jury-content', function () {";
$pages['jury/rejudging'] = [
    '<h1>Rejudging r{{ rejudging.rejudgingid }} {% if not rejudging.valid %}(canceled){% endif %}</h1>' =>
        '<h1>重判 #{{ rejudging.rejudgingid }} {% if not rejudging.valid %}（已取消）{% endif %}</h1>',
    // 新建任务尚未加入提交时，隐藏的进度条也会参与 Twig 渲染。
    '(done / (todo + done)) * 100 | number_format' => 'todo + done > 0 ? (done * 100 / (todo + done))|round : 0',
];
foreach (['print', 'print_result'] as $view) {
    $pages["jury/$view"]['<h1 class="text-center">Print source</h1>'] = '<h1>打印源代码</h1>';
}
// 标题已经显示编号，登录名和测试数据入口分别放在对应的表单里。
foreach (['contest', 'team', 'user', 'problem'] as $kind) {
    $view = $kind . '_edit';
    $pages["jury/$view"][$section($view, '    <div class="row">', "    {% include 'jury/partials/{$kind}_form.html.twig' %}")] = '';
}
foreach (['problem_add', 'problem_edit'] as $view) {
    $pages["jury/$view"]['{% block content %}'] = <<<'TWIG'
{% block extrahead %}
    {{ parent() }}
    {{ macros.select2_extrahead() }}
{% endblock %}

{% block content %}
TWIG;
}
// 更换字段布局，保留上游选题原型、动态增删控件、颜色选择和账号联动脚本。
foreach (['contest' => '<table class="table table-sm table-striped">', 'team' => '<script>'] as $kind => $marker) {
    $view = "jury/partials/{$kind}_form";
    $prefix = strstr(file_get_contents("templates/$view.html.twig"), $marker, true);
    if (!$prefix || !str_contains($prefix, '{{ form_start(form) }}')) {
        throw new RuntimeException("模板 $view 与 DOMjudge 9.0.2 不匹配。");
    }
    $pages[$view] = [$prefix => "{% include 'xmu/partials/jury_{$kind}_fields.html.twig' %}\n"];
}
// 在正文解析完成时同步设置联动字段，避免刷新时先显示全部选项。
foreach (['partials/team_form', 'partials/contest_form', 'partials/language_form', 'config'] as $form) {
    $pages["jury/$form"]['$(function () {'] = "document.addEventListener('xmu:jury-content', function () {";
}
$pages['jury/config']["{% endblock %}\n\n{% block extrafooter %}\n    <script>"] = '<script>';
$pages['jury/partials/contest_form'] += [
    'data-delete class="btn btn-danger"' =>
        'data-delete class="btn btn-outline-danger" title="移出本场比赛" aria-label="移出本场比赛"',
    '</table>' . "\n\n" . '<script type="text/html" data-prototype>' =>
        '</table></div></section>' . "\n" . '<script type="text/html" data-prototype>',
    <<<'TWIG'
    <tfoot>
    <tr>
        <td colspan="7"></td>
        <td>
            <button type="button" data-add class="btn btn-success"><i class="fas fa-plus"></i></button>
        </td>
    </tr>
    </tfoot>
TWIG => '',
    '{{ form_end(form) }}' => "{{ form_row(form.save, {label:'保存比赛'}) }}\n{{ form_end(form) }}",
];
foreach (['problem'=>'题目', 'shortname'=>'题号', 'points'=>'分值', 'allowSubmit'=>'提交', 'allowJudge'=>'评测', 'color'=>'颜色', 'lazyEvalResults'=>'提前停止评测'] as $key => $label) {
    $pages['jury/partials/contest_form']["{{ form.problems.vars.prototype.$key.vars.label }}"] = $label;
    foreach (["problem.$key", "form.problems.vars.prototype.$key"] as $field) {
        $pages['jury/partials/contest_form']["{{ form_widget($field) }}"] =
            "{{ form_widget($field, {attr:$field.vars.attr|merge({'aria-label':'$label'})}) }}";
    }
}
// 只替换指定整页模板中的单行 title 块。弹窗的同名块是可见的对话框标题。
foreach ($tabTitles as $view => $caption) {
    $template = file_get_contents("templates/jury/$view.html.twig");
    if (!preg_match('/^{% block title %}.*{% endblock %}$/m', $template, $block)) {
        throw new RuntimeException("无法定位评委页面 $view 的标题。");
    }
    $pages["jury/$view"][$block[0]] = '{% block title %}' . $caption . '{% endblock %}';
}
return $pages;
