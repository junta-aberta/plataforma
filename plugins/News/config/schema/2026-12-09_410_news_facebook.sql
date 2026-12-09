-- A news item also posted on the freguesia's Facebook page
-- (App\Core\Social\FacebookPage, «Publicar também no Facebook»):
-- facebook_share is the choice of the editor; the item is posted once, when it
-- is out (published, public, its date reached: at once, or by the
-- scheduled_run command for a scheduled one). facebook_post_id and
-- facebook_posted_at say it was posted; facebook_error keeps the last
-- refusal (shown in the editor, with «Tentar de novo»).

ALTER TABLE `news_items`
  ADD COLUMN `facebook_share` tinyint(1) NOT NULL DEFAULT 0 AFTER `featured`,
  ADD COLUMN `facebook_post_id` varchar(100) DEFAULT NULL AFTER `facebook_share`,
  ADD COLUMN `facebook_posted_at` datetime DEFAULT NULL AFTER `facebook_post_id`,
  ADD COLUMN `facebook_error` varchar(500) DEFAULT NULL AFTER `facebook_posted_at`;
