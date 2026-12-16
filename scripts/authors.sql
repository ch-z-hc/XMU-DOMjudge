-- 题目、测试数据和比赛直接使用 DOMjudge 的原生表，只有创建关系和首次发布状态保存在这里。
CREATE TABLE IF NOT EXISTS xmu_contest_author (
    cid INT UNSIGNED NOT NULL PRIMARY KEY,
    userid INT UNSIGNED NOT NULL,
    published_at DATETIME NULL,
    CONSTRAINT xmu_author_contest_fk FOREIGN KEY (cid) REFERENCES contest (cid) ON DELETE CASCADE,
    CONSTRAINT xmu_author_user_fk FOREIGN KEY (userid) REFERENCES `user` (userid) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS xmu_problem_author (
    probid INT UNSIGNED NOT NULL PRIMARY KEY,
    userid INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT xmu_prob_author_problem_fk FOREIGN KEY (probid) REFERENCES problem (probid) ON DELETE CASCADE,
    CONSTRAINT xmu_prob_author_user_fk FOREIGN KEY (userid) REFERENCES `user` (userid) ON DELETE CASCADE
) ENGINE=InnoDB;
