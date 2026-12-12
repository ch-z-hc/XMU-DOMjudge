<?php declare(strict_types=1);

namespace App\Controller;

use App\Entity\ContestProblem;
use App\Service\{DOMJudgeService, XmuPractice};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/public/practice/{cid<\d+>}')]
final class XmuArchiveProblemController extends AbstractController
{
    public function __construct(
        private readonly XmuPractice $practice,
        private readonly DOMJudgeService $dj,
    ) {}

    private function problem(int $cid, int $pid): ContestProblem
    {
        return $this->practice->problems($this->practice->contest($cid))[$pid]
            ?? throw $this->createNotFoundException();
    }

    #[Route('/problem/{pid<\d+>}/samples.zip', name: 'xmu_after_samples', methods: ['GET'])]
    public function sampleZip(int $cid, int $pid): StreamedResponse
    {
        $cp = $this->problem($cid, $pid);
        if ($cp->getProblem()->isInteractiveProblem() || !isset($this->practice->samples($cp->getContest())[$pid])) {
            throw $this->createNotFoundException();
        }
        return $this->dj->getSamplesZipStreamedResponse($cp);
    }

    #[Route('/problem/{pid<\d+>}/attachment/{attachmentId<\d+>}', name: 'xmu_after_attachment', methods: ['GET'])]
    public function attachment(int $cid, int $pid, int $attachmentId): StreamedResponse
    {
        // 原生方法同时匹配比赛、题目和附件 ID，找不到对应附件时返回 404。
        return $this->dj->getAttachmentStreamedResponse($this->problem($cid, $pid), $attachmentId);
    }

    #[Route('/problemset', name: 'xmu_after_problemset', methods: ['GET'])]
    public function problemset(int $cid): StreamedResponse
    {
        $contest = $this->practice->contest($cid);
        if (!$contest->getContestProblemsetType() || !$contest->getContestProblemsetContent()) {
            throw $this->createNotFoundException();
        }
        return $contest->getContestProblemsetStreamedResponse();
    }
}
