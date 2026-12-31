<?php
/**
 * Accounts, Outstanding Balance, Re-loan Cash-In, and Bank Statement Reconciliation Helper.
 *
 * Outstanding Logic:
 * - Disbursing a ₹4,500 loan creates ₹5,000 total receivable (2 × ₹2,500 schedules).
 * - Collecting ₹2,500 reduces company outstanding by ₹2,500.
 * - Re-loan closes old pending dues and creates a new ₹4,500 loan request (maintaining net outstanding)
 *   while recording ₹500 re-loan cash in account_cash_in.
 */
function ff_ensure_accounts_schema(DatabaseClass $db): void
{
    $db->prepareAndExecute(
        "CREATE TABLE IF NOT EXISTS account_cash_in (
            cash_in_id BIGINT NOT NULL AUTO_INCREMENT,
            branch_id INT NOT NULL DEFAULT 0,
            customer_id INT NULL DEFAULT NULL,
            agent_id INT NOT NULL DEFAULT 0,
            loan_id INT NULL DEFAULT NULL,
            entry_type VARCHAR(30) NOT NULL DEFAULT 'reloan',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            payment_mode VARCHAR(30) NOT NULL DEFAULT 'cash',
            notes VARCHAR(255) NOT NULL DEFAULT '',
            entry_date DATE NOT NULL,
            entry_time TIME NOT NULL,
            created_by VARCHAR(30) NOT NULL DEFAULT '',
            created_by_id INT NOT NULL DEFAULT 0,
            PRIMARY KEY (cash_in_id),
            KEY idx_aci_branch_date (branch_id, entry_date),
            KEY idx_aci_type (entry_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $db->prepareAndExecute(
        "CREATE TABLE IF NOT EXISTS bank_statement_entries (
            stmt_id BIGINT NOT NULL AUTO_INCREMENT,
            branch_id INT NOT NULL DEFAULT 0,
            stmt_date DATE NOT NULL,
            credit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            reference_note VARCHAR(255) NOT NULL DEFAULT '',
            uploaded_by_id INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (stmt_id),
            KEY idx_bse_branch_date (branch_id, stmt_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    try {
        $db->prepareAndExecute("ALTER TABLE loan_collection ADD COLUMN notes VARCHAR(255) NOT NULL DEFAULT ''");
    } catch (Throwable $e) {
        // Column already exists
    }
}

/**
 * Computes company or branch-level outstanding balance:
 * Sum of pending loan_due_amount across loan_schedule (where ₹4,500 loan = 2 × ₹2,500 = ₹5,000,
 * and each ₹2,500 collection reduces pending balance by ₹2,500),
 * PLUS any pending/approved re-loan transition requests if applicable.
 */
function ff_get_company_outstanding(DatabaseClass $db, string $branchScopeSql = '1=1', array $branchScopeParams = []): float
{
    $row = $db->fetchOnePrepared(
        "SELECT COALESCE(SUM(ls.loan_due_amount), 0) AS pending_total
         FROM loan_schedule ls
         WHERE ls.loan_payment_status = 'pending' AND {$branchScopeSql}",
        $branchScopeParams
    );
    return round((float)($row['pending_total'] ?? 0), 2);
}
