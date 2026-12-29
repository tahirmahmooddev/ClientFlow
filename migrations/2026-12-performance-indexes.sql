-- ClientFlow optional performance indexes.
-- BACK UP FIRST. Check SHOW INDEX FROM <table> and avoid creating duplicates.
-- These are non-unique indexes; clean and audit data before adding UNIQUE(user.email).

ALTER TABLE `user`
  ADD INDEX `idx_user_email` (`email`);

ALTER TABLE `prequest`
  ADD INDEX `idx_prequest_email_posting_date` (`email`, `posting_date`);

ALTER TABLE `ticket`
  ADD INDEX `idx_ticket_email_posting_date` (`email_id`, `posting_date`),
  ADD INDEX `idx_ticket_status_posting_date` (`status`, `posting_date`);

ALTER TABLE `usercheck`
  ADD INDEX `idx_usercheck_user_logindate` (`user_id`, `logindate`);
