-- 只存重新编码的榜单缩略图。旧版国家代码不作为图片使用。
CREATE TABLE IF NOT EXISTS xmu_team_image (
    teamid INT UNSIGNED NOT NULL PRIMARY KEY,
    thumbnail BLOB NOT NULL,
    CONSTRAINT xmu_team_image_fk FOREIGN KEY (teamid) REFERENCES team (teamid) ON DELETE CASCADE
) ENGINE=InnoDB;
