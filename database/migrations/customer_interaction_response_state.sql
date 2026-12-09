ALTER TABLE customer_interaction_threads
  ADD COLUMN response_state ENUM('NEW','IN_REVIEW','WAITING_CUSTOMER','RESOLVED')
  NOT NULL DEFAULT 'NEW' AFTER status;

UPDATE customer_interaction_threads
SET response_state = CASE
  WHEN status IN ('APPROVED','DECLINED','WITHDRAWN','RESOLVED') THEN 'RESOLVED'
  WHEN status = 'IN_REVIEW' THEN 'IN_REVIEW'
  ELSE 'NEW'
END;
