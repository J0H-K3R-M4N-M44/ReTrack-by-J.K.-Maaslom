-- Add canonical role labels while retaining every legacy value.
-- This migration intentionally does not rewrite user rows or assignments.
ALTER TABLE users
  MODIFY COLUMN role ENUM(
    'ADMIN',
    'MANAGER',
    'INTAKE_AGENT',
    'TECHNICIAN',
    'COURIER',
    'VIEWER',
    'CASHIER',
    'SUPER_ADMIN',
    'BRANCH_MANAGER',
    'FRONT_DESK'
  ) NOT NULL;
