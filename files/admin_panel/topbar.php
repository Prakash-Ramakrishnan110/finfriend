<?php
require_once("../library/ui_components.php");
$adminName = 'Admin';
if (!empty($uid)) {
    $row = $db_class->fetchOnePrepared("SELECT users_contact_name FROM admin WHERE admin_id = ? LIMIT 1", [$uid]);
    if ($row !== null && !empty($row['users_contact_name'])) {
        $adminName = 'Hi, ' . $row['users_contact_name'];
    }
}
ff_render_topbar('admin', $adminName, true);
