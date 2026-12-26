<?php
include("admin-session-header.php");
ff_deny_access($db_class, $utype, (int)$uid, 'Only Super Admin can create branches.', 'branch', null);
