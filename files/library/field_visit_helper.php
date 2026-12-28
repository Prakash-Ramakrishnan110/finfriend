<?php
/**
 * Field Agent Visit / Sales Tracker & Safe GPS schema helper.
 */
function ff_ensure_field_visits_schema(DatabaseClass $db): void
{
    $db->prepareAndExecute(
        "CREATE TABLE IF NOT EXISTS field_visits (
            visit_id BIGINT NOT NULL AUTO_INCREMENT,
            agent_id INT NOT NULL DEFAULT 0,
            branch_id INT NOT NULL DEFAULT 0,
            district_id INT NOT NULL DEFAULT 0,
            customer_id INT NULL DEFAULT NULL,
            lead_name VARCHAR(150) NOT NULL,
            lead_mobile VARCHAR(20) NOT NULL,
            address_note VARCHAR(255) NOT NULL DEFAULT '',
            visit_type VARCHAR(30) NOT NULL DEFAULT 'new_approach',
            outcome VARCHAR(30) NOT NULL DEFAULT 'interested',
            next_followup_date DATE NULL DEFAULT NULL,
            notes TEXT NULL,
            photo_path VARCHAR(255) NOT NULL DEFAULT '',
            latitude VARCHAR(40) NOT NULL DEFAULT '',
            longitude VARCHAR(40) NOT NULL DEFAULT '',
            google_map_link VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (visit_id),
            KEY idx_fv_agent_date (agent_id, created_at),
            KEY idx_fv_branch_date (branch_id, created_at),
            KEY idx_fv_followup (next_followup_date, outcome)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $alters = [
        "ALTER TABLE account_requests ADD COLUMN signup_lat VARCHAR(40) NOT NULL DEFAULT ''",
        "ALTER TABLE account_requests ADD COLUMN signup_lng VARCHAR(40) NOT NULL DEFAULT ''",
        "ALTER TABLE customer ADD COLUMN signup_lat VARCHAR(40) NOT NULL DEFAULT ''",
        "ALTER TABLE customer ADD COLUMN signup_lng VARCHAR(40) NOT NULL DEFAULT ''",
        "ALTER TABLE customer ADD COLUMN location_verified_at DATETIME NULL DEFAULT NULL",
    ];
    foreach ($alters as $sql) {
        try {
            $db->prepareAndExecute($sql);
        } catch (Throwable $e) {
            // Column already exists
        }
    }
}

function ff_google_maps_url(string $lat, string $lng): string
{
    $lat = trim($lat);
    $lng = trim($lng);
    if ($lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng)) {
        return '';
    }
    return 'https://maps.google.com/?q=' . rawurlencode($lat . ',' . $lng);
}

function ff_visit_type_label(string $type): string
{
    return match ($type) {
        'new_approach' => 'New Approach',
        'follow_up' => 'Follow-up',
        'kyc_visit' => 'KYC Visit',
        'collection' => 'Collection',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}

function ff_visit_outcome_badge(string $outcome): string
{
    return match ($outcome) {
        'converted' => '<span class="ff-badge ff-badge-success">Converted</span>',
        'interested' => '<span class="ff-badge ff-badge-info" style="background:#EFF6FF;color:#1D4ED8;">Interested</span>',
        'follow_up' => '<span class="ff-badge ff-badge-warning">Follow-up</span>',
        'not_interested' => '<span class="ff-badge ff-badge-danger">Not Interested</span>',
        default => '<span class="ff-badge">' . htmlspecialchars(ucwords(str_replace('_', ' ', $outcome))) . '</span>',
    };
}
