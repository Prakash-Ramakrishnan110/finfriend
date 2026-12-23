<?php
require_once("../library/ui_components.php");
$agentName = 'Agent';
if (!empty($uid)) {
    $row = $db_class->fetchOnePrepared("SELECT name FROM agent WHERE agent_id = ? LIMIT 1", [$uid]);
    if ($row !== null && !empty($row['name'])) {
        $agentName = 'Hi, ' . $row['name'];
    }
}
ff_render_topbar('agent', $agentName, true);
