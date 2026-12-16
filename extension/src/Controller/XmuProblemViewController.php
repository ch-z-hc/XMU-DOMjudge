<?php declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Contest, ContestProblem, Problem};
use App\Service\{DOMJudgeService, XmuPractice};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class XmuProblemViewController extends AbstractController
{
    public function __construct(
        private readonly DOMJudgeService $dj,
        private readonly XmuPractice $practice,
    ) {}

    /**
     * 安全解析题面以便嵌入 OJ 页面：
     * - 含 <iframe sandbox> 或脚本的 HTML 保持沙箱 iframe 隔离；
     * - 纯净 HTML（含预编译 MathML）提取主体内容直接内联渲染，自适应浅/深色主题；
     * - PDF / TXT 分别以嵌入式预览与纯文本渲染。
     *
     * @return array{mode: string, html?: string, srcdoc?: string, text?: string}
     */
    public static function prepareStatement(Problem $problem): array
    {
        $type = strtolower((string)$problem->getProblemstatementType());
        if ($type === 'pdf') {
            return ['mode' => 'pdf'];
        }
        $raw = (string)($problem->getProblemstatement() ?? '');
        if ($type === 'txt') {
            return ['mode' => 'txt', 'text' => $raw];
        }
        if ($type === 'html') {
            // 用户自导入的 HTML 题面带有沙箱 iframe 包装，必须继续保留沙箱隔离。
            if (preg_match('/<iframe\b[^>]*\bsandbox\b[^>]*\bsrcdoc=(["\'])(.*?)\1/is', $raw, $m)) {
                return [
                    'mode' => 'html-sandbox',
                    'srcdoc' => html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ];
            }
            if (preg_match('/<\s*(?:script|iframe|object|embed)\b/i', $raw)) {
                return ['mode' => 'html-iframe'];
            }
            $body = $raw;
            if (preg_match('/<main\b[^>]*>(.*?)<\/main>/is', $raw, $m)) {
                $body = $m[1];
            } elseif (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $raw, $m)) {
                $body = $m[1];
            }
            // 页头卡片已显示题号与题名，去掉正文首个重复 <h1>。
            $body = preg_replace('/^\s*<h1\b[^>]*>.*?<\/h1>\s*/is', '', $body, 1) ?? $body;
            return ['mode' => 'html-inline', 'html' => trim($body)];
        }
        return ['mode' => 'empty'];
    }

    #[IsGranted('ROLE_TEAM')]
    #[Route('/team/contest/{cid<\d+>}/problem/{pid<\d+>}', name: 'xmu_team_problem', methods: ['GET'])]
    public function teamProblem(Request $request, int $cid, int $pid): Response
    {
        $team = $this->dj->getUser()?->getTeam();
        $contest = $this->dj->getCurrentContest($team?->getTeamid());
        if (!$contest || $contest->getCid() !== $cid) {
            throw $this->createNotFoundException();
        }
        return $this->renderLive($request, $contest, $pid, true);
    }

    #[Route('/public/contest/{cid<\d+>}/problem/{pid<\d+>}', name: 'xmu_public_problem', methods: ['GET'])]
    public function publicProblem(Request $request, int $cid, int $pid): Response
    {
        $contest = $this->dj->getCurrentContest(onlyPublic: true);
        if (!$contest || $contest->getCid() !== $cid) {
            throw $this->createNotFoundException();
        }
        return $this->renderLive($request, $contest, $pid, false);
    }

    private function renderLive(Request $request, Contest $contest, int $pid, bool $teamView): Response
    {
        if (!$contest->getFreezeData()->started() && !$this->isGranted('ROLE_JURY')) {
            throw $this->createNotFoundException();
        }
        $problems = $this->practice->problems($contest);
        $cp = $problems[$pid] ?? throw $this->createNotFoundException();
        $problem = $cp->getProblem();
        if (!$problem->getProblemstatementType()) {
            throw $this->createNotFoundException();
        }

        $view = [
            'cp' => $cp,
            'statement' => self::prepareStatement($problem),
            'rawUrl' => $this->generateUrl($teamView ? 'team_problem_statement' : 'public_problem_statement',
                ['probId' => $pid, 'cid' => $contest->getCid()]),
            'listUrl' => $this->generateUrl($teamView ? 'team_problems' : 'public_problems', ['cid' => $contest->getCid()]),
        ];
        if ($request->query->getBoolean('statement')) {
            return $this->render('xmu/statement.html.twig', $view);
        }

        $identity = $request->attributes->get('xmu');
        $canSubmit = $teamView && (
            $this->isGranted('ROLE_JURY')
            || (!$contest->getFreezeData()->stopped() && !empty($identity['canSubmit']) && $contest->getAllowSubmit())
        );

        return $this->render('xmu/problem_view.html.twig', $view + [
            'archived' => false,
            'teamView' => $teamView,
            'contest' => $contest,
            'current_contest' => $contest,
            'problems' => $problems,
            'samplesUrl' => $this->generateUrl($teamView ? 'team_problem_sample_zip' : 'public_problem_sample_zip', ['probId' => $pid]),
            'attachmentRoute' => $teamView ? 'team_problem_attachment' : 'public_problem_attachment',
            'problemRoute' => $teamView ? 'xmu_team_problem' : 'xmu_public_problem',
            'submitUrl' => $canSubmit
                ? $this->generateUrl('team_submit', [
                    'problem' => $pid,
                    'cid' => $contest->getCid(),
                    'teamId' => $this->dj->getUser()?->getTeam()?->getTeamid() ?? 0,
                ])
                : null,
        ] + $this->practice->problemData($contest));
    }
}
