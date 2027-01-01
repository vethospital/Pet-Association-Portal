-- ============================================================
-- 贵阳市宠物诊疗行业自律协会 官网 · 空白数据表（安装用）
-- ------------------------------------------------------------
-- 说明：只创建数据表结构与网站运行必需的基础数据（栏目、系统设置、默认管理员），
--       不含任何演示文章、会员单位、理事名单、资料下载、友情链接、首页图片等内容，
--       适合正式上线时从零录入真实数据。
-- 环境：MySQL 5.7+ / utf8mb4
-- 用法：① 推荐配合根目录 install.php 一键安装（会自动写入数据库配置与管理员账号）；
--       ② 也可直接导入 phpMyAdmin / 命令行：mysql -u账号 -p 库名 < install_blank.sql
-- 默认后台账号：admin / admin123（登录后请立即修改密码）
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 一、数据表结构
-- ============================================================
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '登录账号',
  `password_hash` varchar(255) NOT NULL COMMENT '密码哈希',
  `realname` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名',
  `role` varchar(30) NOT NULL DEFAULT 'editor' COMMENT '角色：superadmin/admin/editor',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1启用 0停用',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='后台管理员';

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL COMMENT '栏目名称',
  `slug` varchar(60) NOT NULL COMMENT '栏目标识',
  `parent_id` int(11) unsigned NOT NULL DEFAULT 0 COMMENT '父栏目ID',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_nav` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否显示在主导航',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '栏目说明',
  `keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词（逗号分隔）',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='栏目管理';

DROP TABLE IF EXISTS `articles`;
CREATE TABLE `articles` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(11) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(200) NOT NULL DEFAULT '',
  `summary` varchar(500) NOT NULL DEFAULT '',
  `keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词（逗号分隔）',
  `content` longtext NOT NULL,
  `source` varchar(100) NOT NULL DEFAULT '协会秘书处',
  `author` varchar(60) NOT NULL DEFAULT '',
  `is_top` tinyint(1) NOT NULL DEFAULT 0 COMMENT '置顶',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1发布 0草稿',
  `views` int(11) unsigned NOT NULL DEFAULT 0,
  `published_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`, `status`, `published_at`),
  KEY `idx_top` (`is_top`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文章与公文';

DROP TABLE IF EXISTS `members`;
CREATE TABLE `members` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL COMMENT '会员单位名称',
  `level` varchar(40) NOT NULL DEFAULT '会员单位' COMMENT '副会长单位/理事单位/会员单位',
  `credit_code` varchar(30) NOT NULL DEFAULT '' COMMENT '统一社会信用代码',
  `district` varchar(40) NOT NULL DEFAULT '' COMMENT '所在区（市、县）',
  `address` varchar(255) NOT NULL DEFAULT '',
  `legal_person` varchar(50) NOT NULL DEFAULT '',
  `contact_name` varchar(50) NOT NULL DEFAULT '',
  `contact_phone` varchar(50) NOT NULL DEFAULT '',
  `business_scope` varchar(255) NOT NULL DEFAULT '',
  `credit_rating` varchar(30) NOT NULL DEFAULT 'A级守信' COMMENT '自律信用等级',
  `join_date` date NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_level` (`level`, `status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='会员单位名录';

DROP TABLE IF EXISTS `join_applications`;
CREATE TABLE `join_applications` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `apply_no` varchar(40) NOT NULL DEFAULT '' COMMENT '申请编号',
  `org_name` varchar(150) NOT NULL COMMENT '申请单位名称',
  `credit_code` varchar(30) NOT NULL DEFAULT '',
  `org_type` varchar(60) NOT NULL DEFAULT '' COMMENT '机构类型',
  `district` varchar(40) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `legal_person` varchar(50) NOT NULL DEFAULT '',
  `contact_name` varchar(50) NOT NULL DEFAULT '',
  `contact_phone` varchar(50) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `business_scope` varchar(255) NOT NULL DEFAULT '',
  `remark` text,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0待审核 1已通过 2已驳回',
  `admin_note` varchar(500) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `handled_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='入会申请';

DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `case_no` varchar(40) NOT NULL COMMENT '受理编号',
  `target_org` varchar(150) NOT NULL DEFAULT '' COMMENT '被反映单位',
  `target_address` varchar(255) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT '' COMMENT '问题类别',
  `content` text NOT NULL COMMENT '反映内容',
  `reporter_name` varchar(50) NOT NULL DEFAULT '',
  `reporter_phone` varchar(50) NOT NULL DEFAULT '',
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0待受理 1核查中 2已办结',
  `handle_result` text,
  `created_at` datetime NOT NULL,
  `handled_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_case_no` (`case_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='行业违规线索与投诉举报';

DROP TABLE IF EXISTS `downloads`;
CREATE TABLE `downloads` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT '协会文件',
  `file_name` varchar(255) NOT NULL,
  `file_size` varchar(30) NOT NULL DEFAULT '',
  `description` varchar(500) NOT NULL DEFAULT '',
  `downloads` int(11) unsigned NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资料下载';

DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL DEFAULT '',
  `phone` varchar(50) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `org_name` varchar(150) NOT NULL DEFAULT '',
  `content` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0未回复 1已回复',
  `reply` text,
  `created_at` datetime NOT NULL,
  `replied_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='在线咨询留言';

DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `subtitle` varchar(200) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '焦点图片',
  `link_url` varchar(200) NOT NULL DEFAULT '',
  `theme` varchar(30) NOT NULL DEFAULT 'red',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首页焦点内容';

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_group` varchar(40) NOT NULL DEFAULT 'basic',
  `setting_label` varchar(80) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统设置';

DROP TABLE IF EXISTS `council_members`;
CREATE TABLE `council_members` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像路径',
  `gender` varchar(4) NOT NULL DEFAULT '' COMMENT '性别',
  `position` varchar(60) NOT NULL COMMENT '理事会职务',
  `rank` tinyint(4) NOT NULL DEFAULT 5 COMMENT '层级：1会长 2副会长 3秘书长 4常务理事 5理事',
  `org_name` varchar(150) NOT NULL DEFAULT '' COMMENT '所在单位',
  `org_title` varchar(80) NOT NULL DEFAULT '' COMMENT '单位职务',
  `district` varchar(40) NOT NULL DEFAULT '' COMMENT '所在区（市、县）',
  `term` varchar(40) NOT NULL DEFAULT '第二届' COMMENT '届次',
  `term_period` varchar(40) NOT NULL DEFAULT '' COMMENT '任期',
  `duty` varchar(255) NOT NULL DEFAULT '' COMMENT '分管工作或简介',
  `bio` text NULL COMMENT '个人简介',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1公示 0隐藏',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rank` (`rank`),
  KEY `term` (`term`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='理事会成员';

DROP TABLE IF EXISTS `friend_links`;
CREATE TABLE `friend_links` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL COMMENT '链接名称',
  `url` varchar(255) NOT NULL COMMENT '链接地址',
  `group_name` varchar(60) NOT NULL DEFAULT '友情链接' COMMENT '分组',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1显示 0隐藏',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='友情链接';

DROP TABLE IF EXISTS `home_images`;
CREATE TABLE `home_images` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL DEFAULT '' COMMENT '图片说明/alt',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片路径',
  `link_url` varchar(255) NOT NULL DEFAULT '' COMMENT '跳转链接',
  `slot` varchar(10) NOT NULL DEFAULT 'a' COMMENT '展示位置 a/b/c/d',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1显示 0隐藏',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `slot_status` (`slot`,`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='首页板块间图片';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 二、基础数据（栏目结构，可在后台「栏目管理」调整）
-- ============================================================
INSERT INTO `categories` (`id`,`name`,`slug`,`parent_id`,`sort_order`,`is_nav`,`description`) VALUES
(1,'首页','home',0,1,1,'协会门户首页'),
(2,'协会概况','about',0,2,1,'协会简介、章程、组织机构与理事会'),
(3,'协会简介','intro',2,1,1,'协会成立背景、宗旨与职能'),
(4,'协会章程','charter',2,2,1,'贵阳市宠物诊疗行业自律协会章程'),
(5,'组织机构','org',2,3,1,'秘书处及专业委员会设置'),
(6,'理事会','council',2,4,1,'理事会组成与议事规则'),
(7,'通知公告','notice',0,3,1,'协会通知、公示与工作安排'),
(8,'协会动态','news',0,4,1,'协会工作动态与行业交流活动报道'),
(9,'行业自律','discipline',0,5,1,'自律公约、诊疗规范、诚信建设与投诉举报'),
(10,'自律公约','convention',9,1,1,'贵阳市宠物诊疗行业自律公约'),
(11,'诊疗规范','norm',9,2,1,'宠物诊疗服务行为规范与质量自律要求'),
(12,'诚信建设','credit',9,3,1,'会员信用档案与诚信评价机制'),
(13,'政策法规','policy',0,6,1,'动物诊疗、兽医管理等相关法律法规与政策文件'),
(14,'会员服务','member',0,7,1,'会员单位名录、入会申请与会员权益'),
(15,'会员单位','member_list',14,1,1,'会员单位名录与自律信用公示'),
(16,'入会申请','join',14,2,1,'在线提交入会申请'),
(17,'会员权益','member_rights',14,3,1,'会员权利与义务'),
(18,'培训交流','training',0,8,1,'继续教育、技术培训与行业交流'),
(19,'资料下载','download',0,9,1,'公约、申报表、规范文本下载'),
(20,'联系我们','contact',0,10,1,'协会联系方式与在线咨询');

-- ============================================================
-- 三、系统设置默认值（联系方式、备案号等请在后台「系统设置」中填写）
-- ============================================================
INSERT INTO `settings` (`setting_key`,`setting_value`,`setting_group`,`setting_label`) VALUES
('site_name','贵阳市宠物诊疗行业自律协会','basic','协会全称'),
('site_short','贵阳宠诊自律协会','basic','协会简称'),
('site_slogan','自律规范 · 诚信执业 · 协同发展','basic','协会宗旨标语'),
('site_logo','','basic','站点 LOGO（协会会徽，后台上传后生效）'),
('established','','basic','成立时间'),
('office_address','','basic','办公地址'),
('office_phone','','basic','联系电话'),
('office_fax','','basic','传真'),
('office_email','','basic','电子邮箱'),
('office_hours','','basic','办公时间'),
('credit_code','','basic','统一社会信用代码'),
('supervisor','','basic','指导关系'),
('icp_no','','basic','网站备案号'),
('police_no','','basic','公安备案号'),
('police_code','','basic','公安备案编号（纯数字，用于跳转公安备案查询）'),
('report_phone','','basic','行业自律监督热线'),
('copyright','© 2026 贵阳市宠物诊疗行业自律协会 版权所有','basic','版权信息'),
('home_notice_tip','','basic','首页提示语'),
('site_description','贵阳市宠物诊疗行业自律协会官方网站，发布行业自律、通知公告、政策法规、会员服务与办事指南，推动宠物诊疗行业规范健康发展。','basic','全站默认描述（SEO description）'),
('site_keywords','贵阳宠物诊疗,宠物医院,动物诊疗,行业自律,贵阳市宠物诊疗行业自律协会,宠物诊疗协会','basic','全站默认关键词（SEO keywords，逗号分隔）'),
('rewrite_mode','0','system','前台伪静态模式'),
('site_theme','blue','basic','前台主题配色（blue/green/orange/pink/coral/wood/nature/teal/indigo/element）'),
('seo_baidu_verify','','system','百度站长验证码（baidu-site-verification）'),
('seo_bing_verify','','system','必应站长验证码（msvalidate.01）'),
('seo_google_verify','','system','谷歌站长验证码（google-site-verification）'),
('seo_page_report_description','','seo','违规线索反映页描述'),
('seo_page_report_keywords','','seo','违规线索反映页关键词'),
('seo_page_search_description','','seo','站内检索页描述'),
('seo_page_search_keywords','','seo','站内检索页关键词'),
('seo_page_sitemap_description','','seo','网站地图页描述'),
('seo_page_sitemap_keywords','','seo','网站地图页关键词'),
('baidu_push_enabled','0','system','百度推送开关（1 开启 / 0 关闭）'),
('baidu_push_site','','system','百度推送站点地址（需与百度资源平台验证站点一致）'),
('baidu_push_token','','system','百度推送 Token（百度搜索资源平台普通收录 API）'),
('baidu_push_last','','system','最近一次百度推送结果'),
('council_term','','council','理事会届次'),
('council_term_period','','council','理事会任期'),
('council_intro','','council','理事会组成说明');

-- ============================================================
-- 四、默认管理员（admin / admin123，请登录后立即修改密码）
--     使用 install.php 安装时会自动替换为你在安装页填写的账号密码
-- ============================================================
INSERT INTO `admins` (`username`,`password_hash`,`realname`,`role`,`status`,`created_at`) VALUES
('admin','$2y$10$9XuJ0V4wm.jlnWZHt8tNreyXRhTkl14isdB9IRYSx7YA2lOSZESnu','协会管理员','superadmin',1,NOW());
