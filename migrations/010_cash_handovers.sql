CREATE TABLE IF NOT EXISTS cash_handovers (
  handover_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  agent_id BIGINT NOT NULL,
  branch_id INT NOT NULL DEFAULT 1,
  handover_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  notes VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  approved_by_id INT NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_handover_agent_date (agent_id, handover_date),
  INDEX idx_handover_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
