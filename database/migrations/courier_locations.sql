CREATE TABLE IF NOT EXISTS courier_locations (
  location_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  delivery_run_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  accuracy_meters DECIMAL(8,2) NULL,
  recorded_at DATETIME NOT NULL,
  PRIMARY KEY (location_id),
  UNIQUE KEY uq_courier_locations_ticket (ticket_id),
  KEY idx_courier_locations_run (delivery_run_id),
  KEY idx_courier_locations_user (user_id),
  KEY idx_courier_locations_time (recorded_at),
  CONSTRAINT fk_courier_loc_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_courier_loc_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_courier_loc_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
