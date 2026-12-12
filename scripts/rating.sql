-- 在 DOMjudge 数据库中执行。仅保存赛前由管理员选定的积分赛。
CREATE TABLE IF NOT EXISTS xmu_rated_contest (
    cid INT UNSIGNED NOT NULL PRIMARY KEY,
    declared_at DECIMAL(32,9) UNSIGNED NOT NULL,
    CONSTRAINT xmu_rated_contest_fk FOREIGN KEY (cid) REFERENCES contest (cid) ON DELETE CASCADE
) ENGINE=InnoDB;
