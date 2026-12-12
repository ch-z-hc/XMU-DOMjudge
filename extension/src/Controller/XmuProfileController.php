<?php declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\XmuTeamImage;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\{Connection, ParameterType};
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TEAM')]
final class XmuProfileController extends AbstractController
{
    private const GENDERS = ['男', '女', '其他'];

    #[Route('/team/profile/personal', name: 'xmu_personal', methods: ['POST'])]
    public function savePersonal(Request $request, Connection $db): Response
    {
        $state = $request->attributes->get('xmu');
        if (($state['category'] ?? null) !== 'xmu-solo' || !$this->isCsrfTokenValid('xmu_person_' . $state['userId'],
            $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $uid = $state['userId'];
        $data = [];
        foreach (['student_number' => 32, 'college' => 100, 'full_name' => 64, 'gender' => 8] as $key => $limit) {
            $value = trim((string)$request->request->get($key));
            if (mb_strlen($value) > $limit || !preg_match('/[^\p{Z}\s]/u', $value)
                || preg_match('/[\p{Cc}\p{Cf}]/u', $value)) {
                return new Response('请完整填写学号、学院、姓名和性别。', 422);
            }
            $data[$key] = $value;
        }
        if (!preg_match('/^[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*$/D', $data['student_number'])) {
            return new Response('学号只能包含数字、英文字母和短横线。', 422);
        }
        if (!in_array($data['gender'], self::GENDERS, true)) {
            return new Response('请选择性别。', 422);
        }
        try {
            // 学号也有唯一索引，不能用 ON DUPLICATE KEY UPDATE 覆盖另一人的资料。
            if ($db->fetchOne('SELECT 1 FROM xmu_person WHERE userid = ?', [$uid])) {
                $db->update('xmu_person', $data, ['userid' => $uid]);
            } else {
                $db->insert('xmu_person', ['userid' => $uid] + $data);
            }
        } catch (UniqueConstraintViolationException) {
            return new Response('该学号已绑定，请核对后重试或联系管理员。', 422);
        }
        return $request->isXmlHttpRequest()
            ? new Response(null, Response::HTTP_NO_CONTENT)
            : $this->redirectToRoute('xmu_profile', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/team/profile', name: 'xmu_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, Connection $db): Response
    {
        $user = $this->getUser();
        $team = $user instanceof User ? $user->getTeam() : null;
        $state = $request->attributes->get('xmu');
        if (!$team || !$state || $state['teamId'] !== $team->getTeamid()) {
            throw $this->createAccessDeniedException();
        }
        $id = $team->getTeamid();
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('xmu_image_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException();
            }
            if ($request->request->get('remove') === '1') {
                $db->delete('xmu_team_image', ['teamid' => $id]);
            } else {
                $upload = $request->files->get('image');
                if (!$upload instanceof UploadedFile) {
                    return new Response('请先选择图片。', Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                try {
                    $png = XmuTeamImage::thumbnail($upload);
                } catch (InvalidArgumentException $e) {
                    return new Response($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
                }
                $db->executeStatement(
                    'INSERT INTO xmu_team_image (teamid, thumbnail) VALUES (?, ?) ON DUPLICATE KEY UPDATE thumbnail = VALUES(thumbnail)',
                    [$id, $png], [ParameterType::INTEGER, ParameterType::BINARY]
                );
            }
            return $request->isXmlHttpRequest()
                ? new Response(null, Response::HTTP_NO_CONTENT)
                : $this->redirectToRoute('xmu_profile', [], Response::HTTP_SEE_OTHER);
        }

        $personal = $state['category'] === 'xmu-solo' ? $db->fetchAssociative(
            'SELECT student_number, college, full_name, gender FROM xmu_person WHERE userid = ?', [$state['userId']]
        ) : null;
        $view = $request->isXmlHttpRequest() ? 'xmu/profile_modal.html.twig' : 'xmu/profile.html.twig';
        return $this->render($view, [
            'team' => $team, 'state' => $state, 'personal' => $personal, 'genders' => self::GENDERS,
            'canEditImage' => true,
            'maxImageBytes' => XmuTeamImage::MAX_BYTES,
        ])->setPrivate()->setCache(['no_store' => true]);
    }
}
