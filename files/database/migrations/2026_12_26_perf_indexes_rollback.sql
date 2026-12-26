-- Rollback: Performance Composite Indexes
ALTER TABLE loan_schedule DROP INDEX idx_ls_branch_status_due;
ALTER TABLE loan_collection DROP INDEX idx_lc_branch_date_sts;
ALTER TABLE loan_disbursed DROP INDEX idx_ld_branch_date;
ALTER TABLE loan_request DROP INDEX idx_lr_branch_status;
ALTER TABLE customer DROP INDEX idx_cust_branch_agent_sts;
ALTER TABLE agent DROP INDEX idx_agent_branch_sts;
