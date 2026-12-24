-- Make historical audit events immutable to ordinary application database credentials.
-- DROP IF EXISTS makes this safe to rerun after a partially applied upgrade.
DROP TRIGGER IF EXISTS trg_audit_events_no_update;
DROP TRIGGER IF EXISTS trg_audit_events_no_delete;

CREATE TRIGGER trg_audit_events_no_update
BEFORE UPDATE ON audit_events FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events are append-only';

CREATE TRIGGER trg_audit_events_no_delete
BEFORE DELETE ON audit_events FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events are append-only';
