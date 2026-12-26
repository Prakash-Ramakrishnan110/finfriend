-- Migration: Performance Composite Indexes for Dashboards, Collections & Reports
-- Run one statement at a time in Railway MySQL if needed.

ALTER TABLE loan_schedule ADD INDEX idx_ls_branch_status_due (branch_id, loan_payment_status, loan_due_date);
ALTER TABLE loan_collection ADD INDEX idx_lc_branch_date_sts (branch_id, loan_paid_date, collection_status);
ALTER TABLE loan_disbursed ADD INDEX idx_ld_branch_date (branch_id, disbursed_date);
ALTER TABLE loan_request ADD INDEX idx_lr_branch_status (branch_id, request_status);
ALTER TABLE customer ADD INDEX idx_cust_branch_agent_sts (branch_id, agent_id, active_sts);
ALTER TABLE agent ADD INDEX idx_agent_branch_sts (branch_id, active_sts);
