<?php declare(strict_types=1);

// 仅用于已配齐 23 种语言的 DOMjudge 9.0.2 实例。保留旧评测任务引用的脚本版本。
use App\Entity\{Executable, ExecutableFile, ImmutableExecutable};
use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--enable-all') {
    throw new RuntimeException('用法：php scripts/judge-languages.php <webapp> --enable-all');
}
require_once $argv[1] . '/config/load_db_secrets.php';
(new Dotenv())->bootEnv(WEBAPPDIR . '/.env');
$kernel = new Kernel($_ENV['APP_ENV'], false);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$db = $em->getConnection();
$ids = explode(' ', 'adb awk bash c cpp csharp f95 hs java js kt lua ocaml pas pl plg py3 r rb rs scala sh swift');

$em->wrapInTransaction(function () use ($db, $em, $ids) {
    $available = $db->fetchFirstColumn("SELECT l.langid FROM language l
        JOIN executable e ON e.execid=l.compile_script AND e.immutable_execid IS NOT NULL
        ORDER BY l.langid FOR UPDATE");
    if (array_diff($ids, $available)) {
        throw new RuntimeException('缺少语言或编译脚本。');
    }
    $awk = $em->find(Executable::class, 'awk');
    $current = $awk->getImmutableExecutable();
    if ($current->getHash() === 'fb90bf231173e22d0120adea326e9ad3') {
        $files = [];
        foreach ($current->getFiles() as $file) {
            $content = $file->getFileContent();
            if ($file->getFilename() === 'run') {
                // GNU Awk 的 pretty-print 模式只解析文件，不执行提交中的 BEGIN 或 END 块。
                $content = str_replace("awk -f \$j -- 'BEGIN { exit(0) } END { exit(0) }'",
                    'gawk --pretty-print=/dev/null -f "$j"', $content, $count);
                if ($count !== 1) {
                    throw new RuntimeException('AWK 脚本与预期版本不符。');
                }
            }
            $copy = (new ExecutableFile())->setFilename($file->getFilename())->setRank($file->getRank())
                ->setFileContent($content)->setIsExecutable($file->isExecutable());
            $em->persist($copy);
            $files[] = $copy;
        }
        $updated = new ImmutableExecutable($files);
        $em->persist($updated);
        $awk->setImmutableExecutable($updated);
    }
    foreach ($ids as $id) {
        $db->update('language', ['allow_submit' => 1, 'allow_judge' => 1], ['langid' => $id]);
    }
    $db->update('language', ['compiler_version_command' => 'HOME=/version_check TMPDIR=/version_check swiftc --version'], ['langid' => 'swift']);
    $db->update('language', ['compiler_version_command' => "kotlinc -version 2>&1 | sed -n '/kotlinc-jvm/p'"], ['langid' => 'kt']);
    $dash = 'cat /usr/share/doc/dash/judge-version';
    $db->update('language', ['compiler_version_command' => $dash, 'runner_version_command' => $dash], ['langid' => 'sh']);
});
echo "已配置 23 种语言。\n";
