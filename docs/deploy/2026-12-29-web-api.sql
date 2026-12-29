-- Rafting Morava: obsah webu, terminy a API v1 (migrace 2026_12_29_*)
-- Spustit JEDNOU, pred nahranim souboru. Predem zaloha databaze.
SET NAMES utf8mb4;

-- 2026_12_29_090000_create_site_settings_table
create table `site_settings` (`id` bigint unsigned not null auto_increment primary key, `phones` json null, `email` varchar(255) null, `inquiry_notify_email` varchar(255) null, `address` text null, `company_id` varchar(255) null, `socials` json null, `web_url` varchar(255) null, `allowed_origins` json null, `webhook_url` varchar(255) null, `webhook_secret` text null, `webhook_token` text null, `content_version` int unsigned not null default '0', `published_version` int unsigned not null default '0', `published_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

-- 2026_12_29_090100_create_categories_table
create table `categories` (`id` bigint unsigned not null auto_increment primary key, `name` json not null, `slug` json not null, `intro` json null, `seo_title` json null, `seo_description` json null, `cover` json null, `sort` smallint unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
insert into `categories` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Zahraniční výlety\",\"en\":\"Trips abroad\"}', '{\"cs\":\"zahranicni-vylety\",\"en\":\"trips-abroad\"}', 1, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `categories` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Výlety v ČR\",\"en\":\"Trips in Czechia\"}', '{\"cs\":\"ceske-vylety\",\"en\":\"czech-trips\"}', 2, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `categories` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Školní výlety\",\"en\":\"School trips\"}', '{\"cs\":\"skolni-vylety\",\"en\":\"school-trips\"}', 3, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `categories` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Firemní programy\",\"en\":\"Corporate programs\"}', '{\"cs\":\"firemni-programy\",\"en\":\"corporate-programs\"}', 4, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
alter table `trip_programs` add `web_category_id` bigint unsigned null after `name`;
alter table `trip_programs` add constraint `trip_programs_web_category_id_foreign` foreign key (`web_category_id`) references `categories` (`id`) on delete set null;
UPDATE trip_programs SET web_category_id = (SELECT id FROM categories WHERE sort = 1) WHERE category = 'foreign';
UPDATE trip_programs SET web_category_id = (SELECT id FROM categories WHERE sort = 2) WHERE category = 'domestic';
UPDATE trip_programs SET web_category_id = (SELECT id FROM categories WHERE sort = 3) WHERE category = 'school';

-- 2026_12_29_090200_create_vessels_and_regions_tables
create table `vessels` (`id` bigint unsigned not null auto_increment primary key, `name` json not null, `slug` varchar(255) not null, `sort` smallint unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `vessels` add unique `vessels_slug_unique`(`slug`);
create table `regions` (`id` bigint unsigned not null auto_increment primary key, `name` json not null, `slug` varchar(255) not null, `sort` smallint unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `regions` add unique `regions_slug_unique`(`slug`);
insert into `vessels` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Raft\",\"en\":\"Raft\"}', 'raft', 1, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `vessels` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Kánoe \\/ Baraka\",\"en\":\"Canoe \\/ Baraka\"}', 'kanoe', 2, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `vessels` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Kajak\",\"en\":\"Kayak\"}', 'kajak', 3, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `vessels` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Packraft\",\"en\":\"Packraft\"}', 'packraft', 4, '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `vessels` (`name`, `slug`, `sort`, `created_at`, `updated_at`) values ('{\"cs\":\"Paddleboard\",\"en\":\"Paddleboard\"}', 'paddleboard', 5, '2026-12-29 19:08:38', '2026-12-29 19:08:38');

-- 2026_12_29_090300_add_web_fields_to_trip_programs
alter table `trip_programs` add `published` tinyint(1) not null default '0' after `active`;
alter table `trip_programs` add `region_id` bigint unsigned null after `web_category_id`;
alter table `trip_programs` add constraint `trip_programs_region_id_foreign` foreign key (`region_id`) references `regions` (`id`) on delete set null;
alter table `trip_programs` add `title` json null;
alter table `trip_programs` add `slug` json null;
alter table `trip_programs` add `perex` json null;
alter table `trip_programs` add `description_web` json null;
alter table `trip_programs` add `price_note` json null;
alter table `trip_programs` add `duration_label` json null;
alter table `trip_programs` add `included` json null;
alter table `trip_programs` add `bring` json null;
alter table `trip_programs` add `camp` json null;
alter table `trip_programs` add `departure_place` json null;
alter table `trip_programs` add `price_unit` varchar(10) not null default 'person';
alter table `trip_programs` add `schedule_mode` varchar(10) not null default 'on_request';
alter table `trip_programs` add `itinerary` json null;
alter table `trip_programs` add `group_min` smallint unsigned null;
alter table `trip_programs` add `group_max` smallint unsigned null;
alter table `trip_programs` add `min_age` tinyint unsigned null;
alter table `trip_programs` add `difficulty` varchar(10) null;
alter table `trip_programs` add `cover` json null;
alter table `trip_programs` add `gallery` json null;
alter table `trip_programs` add `seo_title` json null;
alter table `trip_programs` add `seo_description` json null;
alter table `trip_programs` add `web_order` smallint unsigned not null default '0';
create table `program_vessel` (`trip_program_id` bigint unsigned not null, `vessel_id` bigint unsigned not null, primary key (`trip_program_id`, `vessel_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `program_vessel` add constraint `program_vessel_trip_program_id_foreign` foreign key (`trip_program_id`) references `trip_programs` (`id`) on delete cascade;
alter table `program_vessel` add constraint `program_vessel_vessel_id_foreign` foreign key (`vessel_id`) references `vessels` (`id`) on delete cascade;

-- 2026_12_29_090400_add_web_fields_to_locations_and_equipment
alter table `locations` add `public` tinyint(1) not null default '0' after `active`;
alter table `locations` add `lat` decimal(9, 6) null;
alter table `locations` add `lng` decimal(9, 6) null;
alter table `locations` add `description` json null;
alter table `equipment` add `public` tinyint(1) not null default '0' after `active`;
alter table `equipment` add `public_name` json null;
alter table `equipment` add `description` json null;
alter table `equipment` add `cover` json null;
alter table `equipment` add `web_order` smallint unsigned not null default '0';

-- 2026_12_29_090500_create_news_and_pages_tables
create table `news` (`id` bigint unsigned not null auto_increment primary key, `title` json not null, `slug` json not null, `perex` json null, `body` json null, `seo_title` json null, `seo_description` json null, `cover` json null, `published_at` timestamp null, `old_url` varchar(255) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `pages` (`id` bigint unsigned not null auto_increment primary key, `title` json not null, `slug` json not null, `body` json null, `seo_title` json null, `seo_description` json null, `published` tinyint(1) not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

-- 2026_12_29_090600_create_faq_team_testimonials_partners_tables
create table `faq_items` (`id` bigint unsigned not null auto_increment primary key, `question` json not null, `answer` json not null, `sort` smallint unsigned not null default '0', `published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `team_members` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `role` json null, `photo` json null, `phone` varchar(255) null, `email` varchar(255) null, `sort` smallint unsigned not null default '0', `published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `testimonials` (`id` bigint unsigned not null auto_increment primary key, `author` varchar(255) not null, `text` json not null, `sort` smallint unsigned not null default '0', `published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `partners` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `url` varchar(255) null, `logo` json null, `sort` smallint unsigned not null default '0', `published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

-- 2026_12_29_090700_create_program_departures_table
create table `program_departures` (`id` bigint unsigned not null auto_increment primary key, `trip_program_id` bigint unsigned not null, `start_date` date not null, `end_date` date not null, `status` varchar(20) not null, `provisional` tinyint(1) not null default '0', `published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `program_departures` add constraint `program_departures_trip_program_id_foreign` foreign key (`trip_program_id`) references `trip_programs` (`id`) on delete cascade;
alter table `program_departures` add index `program_departures_trip_program_id_end_date_index`(`trip_program_id`, `end_date`);

-- 2026_12_29_090800_add_web_fields_to_inquiries_and_trips
alter table `inquiries` add `lang` varchar(2) not null default 'cs';
alter table `inquiries` add `type` varchar(10) not null default 'program';
alter table `inquiries` add `items` json null;
alter table `inquiries` add `departure_id` bigint unsigned null;
alter table `inquiries` add constraint `inquiries_departure_id_foreign` foreign key (`departure_id`) references `program_departures` (`id`) on delete set null;
alter table `inquiries` add `consent_at` timestamp null;
alter table `trips` add `lang` varchar(2) not null default 'cs';
insert into `email_templates` (`key`, `name`, `description`, `subject`, `body`, `created_at`, `updated_at`) values ('inquiry_confirmation_en', 'Potvrzení poptávky zákazníkovi (anglicky)', 'Odešle se místo české šablony, když poptávka přišla z anglické verze webu.', 'Booking confirmation – {{program_name}}', 'Hello {{client_name}},\n\nthank you for your interest. We confirm your trip \"{{program_name}}\"\non {{date_range}}, starting at {{start_time}}.\n\nEstimated total price: {{total_price}}.\n\nIf you have any questions, contact us at {{company_phone}} or {{company_email}}.\n\nBest regards,\nRafting Morava', '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `email_templates` (`key`, `name`, `description`, `subject`, `body`, `created_at`, `updated_at`) values ('client_reminder_guided_en', 'Připomínka výletu klientovi (akce s instruktorem, anglicky)', 'Odešle se místo české šablony u výletů z anglické verze webu.', 'Reminder – your trip is in 14 days', 'Hello {{client_name}},\n\nthis is a reminder that your trip \"{{trip_name}}\" takes place on {{date_from}}.\n\nMeeting point: {{start_time}} – {{location_name}}\n{{location_note}}\nMap: {{location_map_url}}\n\nIf you have any questions, contact us at {{company_phone}} or {{company_email}}.\n\nBest regards,\nRafting Morava', '2026-12-29 19:08:38', '2026-12-29 19:08:38');
insert into `email_templates` (`key`, `name`, `description`, `subject`, `body`, `created_at`, `updated_at`) values ('client_reminder_rental_en', 'Připomínka výletu klientovi (půjčovna, anglicky)', 'Odešle se místo české šablony u výletů z anglické verze webu.', 'Reminder – you pick up your equipment in 14 days', 'Hello {{client_name}},\n\nthis is a reminder that you pick up your equipment (\"{{trip_name}}\") on {{date_from}}.\n\nPick-up time and place: {{start_time}} – {{location_name}}\n{{location_note}}\nMap: {{location_map_url}}\n\nIf you have any questions, contact us at {{company_phone}} or {{company_email}}.\n\nBest regards,\nRafting Morava', '2026-12-29 19:08:38', '2026-12-29 19:08:38');

SET @batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_12_29_090000_create_site_settings_table', @batch),
('2026_12_29_090100_create_categories_table', @batch),
('2026_12_29_090200_create_vessels_and_regions_tables', @batch),
('2026_12_29_090300_add_web_fields_to_trip_programs', @batch),
('2026_12_29_090400_add_web_fields_to_locations_and_equipment', @batch),
('2026_12_29_090500_create_news_and_pages_tables', @batch),
('2026_12_29_090600_create_faq_team_testimonials_partners_tables', @batch),
('2026_12_29_090700_create_program_departures_table', @batch),
('2026_12_29_090800_add_web_fields_to_inquiries_and_trips', @batch);
