-- DRMS fuel log: (1) waktu foto disubmit, (2) akses edit darurat oleh superadmin.
-- Jalankan sekali pada database aplikasi.

ALTER TABLE drms_fuel_logs
  ADD COLUMN submitted_at         DATETIME     NULL AFTER is_draft,
  ADD COLUMN edit_unlocked_by     BIGINT UNSIGNED NULL AFTER submitted_at,
  ADD COLUMN edit_unlocked_at     DATETIME     NULL AFTER edit_unlocked_by,
  ADD COLUMN edit_unlocked_until  DATETIME     NULL AFTER edit_unlocked_at,
  ADD COLUMN edit_unlock_reason   VARCHAR(255) NULL AFTER edit_unlocked_until,
  ADD COLUMN edit_unlock_used_at  DATETIME     NULL AFTER edit_unlock_reason;

-- Log lama yang sudah final: pakai created_at sebagai perkiraan terbaik waktu submit.
UPDATE drms_fuel_logs SET submitted_at = created_at WHERE is_draft = 0 AND submitted_at IS NULL;
