<?php declare(strict_types=1);

namespace App\Service;

use App\Entity\{Contest, Judging, Submission};
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: BalloonService::class)]
final class XmuBalloonService extends BalloonService
{
    public function updateBalloons(Contest $contest, Submission $submission, Judging $judging): void
    {
        $end = $contest->getEndtime();
        if (!$submission->getValid() || ($end !== null && $submission->getSubmittime() >= $end)) {
            return;
        }
        parent::updateBalloons($contest, $submission, $judging);
    }
}
