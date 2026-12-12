-- 只标记经过赛后入口的提交，正式榜与积分始终使用原始截止时间。
CREATE TABLE IF NOT EXISTS xmu_upsolve (
    submitid INT UNSIGNED NOT NULL PRIMARY KEY,
    CONSTRAINT xmu_upsolve_submission FOREIGN KEY (submitid) REFERENCES submission (submitid) ON DELETE CASCADE
) ENGINE=InnoDB;
