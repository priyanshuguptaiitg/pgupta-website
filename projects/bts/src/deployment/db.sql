-- creating the tables;
CREATE TABLE IF NOT EXISTS `users` (
  `userid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `password` VARCHAR(200) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `usertype` ENUM ('Admin','Manager','Employee') NOT NULL
);

CREATE TABLE IF NOT EXISTS `project` (
  `projectid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
  `projectname` VARCHAR(100) NOT NULL,
  `description` VARCHAR(1000) NOT NULL,
  `startdate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `managerid` INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS `roles` (
  `roleid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
  `userid_fk` INTEGER NOT NULL,
  `projectid_fk` INTEGER NOT NULL,
  `rolename` VARCHAR(50) NOT NULL,
  `joiningdate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`userid_fk`) REFERENCES `users`(`userid_pk`),
  FOREIGN KEY (`projectid_fk`) REFERENCES `project`(`projectid_pk`)
);

CREATE TABLE IF NOT EXISTS `bug` (
  `bugid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
  `projectid_fk` INTEGER NOT NULL,
  `userid_fk` INTEGER NOT NULL,
  `bugtitle` VARCHAR(100) NOT NULL,
  `priority` INTEGER NOT NULL DEFAULT 0,
  `deadline` TIMESTAMP NOT NULL DEFAULT 20351231235959,
  `state` ENUM ('raised','active','resolved','closed') NOT NULL,
  FOREIGN KEY (`projectid_fk`) REFERENCES `project`(`projectid_pk`),
  FOREIGN KEY (`userid_fk`) REFERENCES `users`(`userid_pk`)
  );
  
CREATE TABLE IF NOT EXISTS `comments` (
  `commentid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
  `bugid_fk` INTEGER NOT NULL,
  `userid_fk` INTEGER NOT NULL,
  `description` VARCHAR(1000) NOT NULL,
  `fileurl` VARCHAR(500) NOT NULL DEFAULT "",
  `commenttime` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`bugid_fk`) REFERENCES `bug`(`bugid_pk`),
  FOREIGN KEY (`userid_fk`) REFERENCES `users`(`userid_pk`)
  );

  CREATE TABLE IF NOT EXISTS `requests` (
    `requestid_pk` INTEGER PRIMARY KEY AUTO_INCREMENT,
    `userid_fk` INTEGER NOT NULL,
    `requestdescription` VARCHAR(500) NOT NULL,
    `requesttype` ENUM ('Password','Project','Others') NOT NULL,
    `requesttime` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
     FOREIGN KEY (`userid_fk`) REFERENCES `users`(`userid_pk`)
  );
 
--  populating the tables;
INSERT INTO `users` (`name`,`email`,`usertype`, `password`) VALUES ('anitghosh','as@gmail.com',3, 'hello');
INSERT INTO `project` (`projectname`,`description`,`managerid`) VALUES ('BCM','project description',1);
INSERT INTO `roles` (`userid_fk`,`projectid_fk`,`rolename`) VALUES (1,1,'Developer');
INSERT INTO `bug` (`projectid_fk`,`userid_fk`,`bugtitle`,`state`) VALUES (1,1,'missing file',1);
INSERT INTO `comments` (`bugid_fk`,`userid_fk`,`description`) VALUES (1,1,'upload the frontend file');
INSERT INTO `requests` (`userid_fk`,`requestdescription`,`requesttype`) VALUES (1,'forgot password',1);

-- showing the tables;
SELECT * FROM `users`;
SELECT * FROM `project`;
SELECT * FROM `roles`;
SELECT * FROM `bug`;
SELECT * FROM `comments`;
SELECT * FROM `requests`;