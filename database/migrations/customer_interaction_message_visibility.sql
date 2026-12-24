ALTER TABLE customer_interaction_messages
  ADD COLUMN visibility ENUM('CUSTOMER','INTERNAL') NOT NULL DEFAULT 'CUSTOMER' AFTER sender_type;
