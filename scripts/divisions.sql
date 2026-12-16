-- 仅更新个人组显示名及预设训练赛标题，保留外部 ID 和手动命名的比赛。
SET NAMES utf8mb4;
START TRANSACTION;

UPDATE team_category
SET name = 'Individual'
WHERE externalid = 'xmu-solo' AND BINARY name = 'Solo';

UPDATE contest c
JOIN contestteamcategory cc ON cc.cid = c.cid
JOIN team_category g ON g.categoryid = cc.categoryid AND g.externalid = 'xmu-solo'
SET c.name = CONCAT('XMU 训练赛 #', SUBSTRING(c.shortname, 7), ' · Individual')
WHERE c.shortname REGEXP '^round-[0-9]+$'
  AND c.externalid IN ('xmu-solo', CONCAT('xmu-', c.shortname))
  AND BINARY c.name = CONCAT('XMU 训练赛 #', SUBSTRING(c.shortname, 7), ' · Solo');

COMMIT;
