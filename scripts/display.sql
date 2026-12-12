-- 首次应用 XMU 参赛端显示设置时执行一次。后续可在 Jury 中调整。
INSERT INTO configuration (name, value) VALUES
    ('show_sample_output', 'false'),
    ('show_compile', '1'),
    ('show_affiliations', 'false'),
    ('show_affiliation_logos', 'false')
ON DUPLICATE KEY UPDATE value = VALUES(value);

-- 仅为未配置过的实例开启本人或本队的源码查看。保留 Jury 明确关闭的设置。
INSERT IGNORE INTO configuration (name, value) VALUES ('allow_team_submission_download', 'true');
