<?php
require_once("../library/ui_components.php");
$partnerName = 'Partner';
if (!empty($uid)) {
    $row = $db_class->fetchOnePrepared("SELECT contact_name FROM partner WHERE partner_id = ? LIMIT 1", [$uid]);
    if ($row !== null && !empty($row['contact_name'])) {
        $partnerName = 'Hi, ' . $row['contact_name'];
    }
}
ff_render_topbar('partner', $partnerName, true);
