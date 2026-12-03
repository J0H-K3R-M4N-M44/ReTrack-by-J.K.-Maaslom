-- Add controlled categories to new upgrade/customization requests.
-- Existing request rows remain NULL and are intentionally not inferred from free text.
ALTER TABLE customer_interaction_threads
  ADD COLUMN request_category ENUM('MEMORY','STORAGE','BATTERY','DISPLAY','COOLING','NETWORK','SOFTWARE','OTHER') NULL
  AFTER subject;
