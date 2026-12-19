-- 验证码按用途和邮箱区分。只存带密钥的摘要，不复制用户表里的邮箱或密码。
CREATE TABLE IF NOT EXISTS xmu_email_code (
    lookup_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    userid INT UNSIGNED NULL,
    expires_at INT UNSIGNED NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY xmu_email_expiry (expires_at)
) ENGINE=InnoDB;

-- 注册与找回共用发送额度，切换浏览器或并发请求不能绕过。
CREATE TABLE IF NOT EXISTS xmu_email_limit (
    bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    started_at INT UNSIGNED NOT NULL,
    last_sent INT UNSIGNED NOT NULL,
    sent SMALLINT UNSIGNED NOT NULL,
    KEY xmu_email_window (started_at)
) ENGINE=InnoDB;
