-- 创建数据库
CREATE DATABASE IF NOT EXISTS news_db DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE news_db;

-- 用户表 (普通用户)
CREATE TABLE user (
    userID INT AUTO_INCREMENT PRIMARY KEY,
    userName VARCHAR(50) NOT NULL UNIQUE,
    userPassword VARCHAR(255) NOT NULL,
    sex VARCHAR(10),
    userEmail VARCHAR(100) ,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 管理员表
CREATE TABLE admin (
    adminID INT AUTO_INCREMENT PRIMARY KEY,
    adminName VARCHAR(50) NOT NULL UNIQUE,
    adminPassword VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 权限角色表
CREATE TABLE roles (
    roleID INT AUTO_INCREMENT PRIMARY KEY,
    roleName VARCHAR(50) NOT NULL UNIQUE,
    roleDesc VARCHAR(200)
);

-- 管理员-角色关联表
CREATE TABLE admin_Roles (
    aRID INT AUTO_INCREMENT PRIMARY KEY,
    adminID INT NOT NULL,
    roleID INT NOT NULL,
    FOREIGN KEY (adminID) REFERENCES admin(adminID),
    FOREIGN KEY (roleID) REFERENCES roles(roleID)
);

-- 文章分类表
CREATE TABLE category (
    categoryID INT AUTO_INCREMENT PRIMARY KEY,
    categoryName VARCHAR(50) NOT NULL UNIQUE,
    categoryDesc VARCHAR(200)
);

-- 新闻文章表
CREATE TABLE news (
    newsID INT AUTO_INCREMENT PRIMARY KEY,
    newsTitle VARCHAR(200) NOT NULL,
    newsContent TEXT NOT NULL,
    newsDesc VARCHAR(500),
    newsImagePath VARCHAR(200),
    newsDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    newsRate INT DEFAULT 0,
    newsIsCheck BIT DEFAULT 0,
    newsIsTop BIT DEFAULT 0,
    userID INT NOT NULL,
    categoryID INT NOT NULL,
    FOREIGN KEY (userID) REFERENCES user(userID),
    FOREIGN KEY (categoryID) REFERENCES category(categoryID)
);

-- 评论表
CREATE TABLE comment (
    commentID INT AUTO_INCREMENT PRIMARY KEY,
    commentContent TEXT NOT NULL,
    commentDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    userID INT NOT NULL,
    newsID INT NOT NULL,
    parent_commentID INT NULL,
    FOREIGN KEY (userID) REFERENCES user(userID),
    FOREIGN KEY (newsID) REFERENCES news(newsID),
    FOREIGN KEY (parent_commentID) REFERENCES comment(commentID)
);

-- 新闻-评论关联表 (可选，根据业务需求使用)
CREATE TABLE news_Comment (
    nCommentID INT AUTO_INCREMENT PRIMARY KEY,
    newsID INT NOT NULL,
    commentID INT NOT NULL,
    FOREIGN KEY (newsID) REFERENCES news(newsID),
    FOREIGN KEY (commentID) REFERENCES comment(commentID)
);