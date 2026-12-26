<?php
include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'This page is not available for Partner accounts.');
ff_deny_access($db_class, $utype, (int)$uid, 'Only Super Admin can manage Admins.', 'admin', null);
