<?php declare(strict_types=1);

namespace App\Controller;

use App\Entity\Contest;
use App\Service\{DOMJudgeService, XmuPractice};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

final class XmuContestsController extends AbstractController
{
    #[Route('/public/contests', name: 'xmu_contests', methods: ['GET'])]
    public function index(Request $request, DOMJudgeService $dj, XmuPractice $practice): Response
    {
        $team = $request->attributes->get('xmu') ? $dj->getUser()?->getTeam() : null;
        $active = $dj->getCurrentContests(onlyPublic: true);
        if ($team) {
            $active += $dj->getCurrentContests($team->getTeamid());
        }
        $archive = $practice->archive();
        $current = $ended = [];
        foreach ($archive + $active as $id => $contest) {
            if ($contest->getFreezeData()->stopped()) {
                $ended[$id] = $contest;
            } else {
                $current[$id] = $contest;
            }
        }
        $sort = static fn(Contest $a, Contest $b) => [$a->getStarttime(), $a->getCid()] <=> [$b->getStarttime(), $b->getCid()];
        uasort($current, $sort);
        uasort($ended, static fn(Contest $a, Contest $b) => $sort($b, $a));

        $divisions = ['xmu-solo' => [], 'xmu-team' => []];
        foreach ($current + $ended as $id => $contest) {
            $categories = $contest->getTeamCategories();
            $group = $categories->count() === 1 ? $categories->first()->getExternalid() : null;
            if (isset($divisions[$group])) {
                $divisions[$group][$id] = $contest;
            }
        }

        return $this->render('xmu/contests.html.twig', [
            'divisions' => $divisions, 'archive' => $archive, 'teamView' => $team !== null,
            'accountGroup' => $team?->getCategory()?->getExternalid(),
        ]);
    }
}
