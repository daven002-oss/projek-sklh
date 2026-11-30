-- Optional: run once if your existing database still has the old notification tables.
-- The website no longer uses them.
DROP TABLE IF EXISTS notification_preferences;
DROP TABLE IF EXISTS notifications;
