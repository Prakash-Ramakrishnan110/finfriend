<?php
/**
 * Shared FinFriend UI Component Library (Phase 2).
 * Provides consistent sidebar, topbar, mobile bottom navigation, clock, and calculator across all 4 panels.
 */

function ff_svg_icon(string $name): string
{
  $icons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
    'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>',
    'kyc' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    'loan' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
    'collect' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
    'fine' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
    'funds' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
    'branch' => '<path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>',
    'report' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    'analytics' => '<path d="M3 3v18h18"/><path d="M7 14l4-4 4 3 5-6"/>',
    'msg' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'support' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'docs' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2"/><path d="M15 12h2"/><path d="M7 16h10"/>',
    'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
    'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
    'calc' => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="8" y2="10.01"/><line x1="12" y1="10" x2="12" y2="10.01"/><line x1="16" y1="10" x2="16" y2="10.01"/><line x1="8" y1="14" x2="8" y2="14.01"/><line x1="12" y1="14" x2="12" y2="14.01"/><line x1="16" y1="14" x2="16" y2="14.01"/><line x1="8" y1="18" x2="8" y2="18.01"/><line x1="12" y1="18" x2="12" y2="18.01"/><line x1="16" y1="18" x2="16" y2="18.01"/>',
    'cal' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    'sidebar' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><polyline points="16 15 13 12 16 9"/>',
    'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
  ];
  $body = $icons[$name] ?? $icons['dashboard'];
  return '<svg class="ff-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $body . '</svg>';
}

function ff_get_menu_items(string $role, bool $isSuperAdmin = false): array
{
    return match ($role) {
        'admin' => array_values(array_filter([
            ['label' => 'Dashboard',   'href' => 'userwelcome.php',                        'icon' => 'dashboard', 'match' => ['userwelcome.php']],
            $isSuperAdmin ? ['label' => 'Analytics', 'href' => 'analytics.php',          'icon' => 'analytics', 'match' => ['analytics.php']] : null,
            ['label' => 'Customers',   'href' => 'customer.php',                           'icon' => 'users',     'match' => ['customer.php', 'add-customer.php', 'view-customer.php', 'edit-customer.php', 'customer-prime-np.php', 'customer-verify.php']],
            ['label' => 'Loans',       'href' => 'loan-request.php?request_type=Requested','icon' => 'loan',      'match' => ['loan-request.php', 'loan-request2.php', 'loan-request-date.php', 'loan-details.php', 'fine-request.php', 'fine-request2.php']],
            ['label' => 'Collections', 'href' => 'agent-collection.php',                   'icon' => 'collect',   'match' => ['agent-collection.php', 'agent-collection2.php', 'agent-collection3.php', 'agent-past-collection.php', 'cash-handover.php', 'payment-proofs.php']],
            ['label' => 'Field Visits','href' => 'field-visits.php',                       'icon' => 'analytics', 'match' => ['field-visits.php']],
            ['label' => 'Finance',     'href' => 'deposit.php',                            'icon' => 'funds',     'match' => ['deposit.php', 'add-deposit.php']],
            ['label' => 'Accounts',    'href' => 'accounts.php',                           'icon' => 'report',    'match' => ['accounts.php']],
            ['label' => 'People',      'href' => 'agent.php',                              'icon' => 'users',     'match' => $isSuperAdmin ? ['agent.php', 'add-agent.php', 'partner.php', 'add-partner.php', 'admin.php', 'add-admin.php'] : ['agent.php', 'add-agent.php', 'partner.php', 'add-partner.php']],
            ['label' => 'Reports',     'href' => $isSuperAdmin ? 'reports.php' : 'cash-in-out.php', 'icon' => 'report', 'match' => $isSuperAdmin ? ['reports.php', 'cash-in-out.php', 'interest-report.php', 'outstanding-amount.php', 'outstanding-amount0.php'] : ['cash-in-out.php', 'interest-report.php', 'outstanding-amount.php', 'outstanding-amount0.php']],
            ['label' => 'Support',     'href' => 'support.php',                            'icon' => 'support',   'match' => ['support.php']],
            ['label' => 'Settings',    'href' => $isSuperAdmin ? 'districts.php' : 'messages.php', 'icon' => 'settings', 'match' => $isSuperAdmin ? ['districts.php', 'branch.php', 'messages.php', 'audit-log.php', 'profile.php'] : ['messages.php', 'profile.php']],
        ])),
        'partner' => [
            ['label' => 'Dashboard',   'href' => 'userwelcome.php',  'icon' => 'dashboard', 'match' => ['userwelcome.php']],
            ['label' => 'My Branches', 'href' => 'branch.php',       'icon' => 'branch',    'match' => ['branch.php', 'add-branch.php', 'edit-branch.php']],
            ['label' => 'Deposits',    'href' => 'deposit.php',      'icon' => 'funds',     'match' => ['deposit.php', 'add-deposit.php']],
            ['label' => 'Loans',       'href' => 'loan-request.php', 'icon' => 'loan',      'match' => ['loan-request.php', 'loan-request2.php', 'loan-details.php']],
            ['label' => 'Reports',     'href' => 'daily-report.php', 'icon' => 'report',    'match' => ['daily-report.php', 'daily-report2.php', 'agent-report.php', 'client-report.php', 'outstanding-amount.php', 'outstanding-amount0.php']],
            ['label' => 'Support',     'href' => 'support.php',      'icon' => 'support',   'match' => ['support.php']],
            ['label' => 'Account',     'href' => 'profile.php',      'icon' => 'user',      'match' => ['profile.php', 'change-password.php']],
        ],
        'agent' => [
            ['label' => 'Dashboard',     'href' => 'userwelcome.php',   'icon' => 'home',    'match' => ['userwelcome.php']],
            ['label' => 'Customers',     'href' => 'customer.php',      'icon' => 'users',   'match' => ['customer.php', 'add-customer.php', 'view-customer.php']],
            ['label' => 'Loans',         'href' => 'loan.php',          'icon' => 'loan',    'match' => ['loan.php', 'request-loan.php', 'view-loan.php']],
            ['label' => 'Collections',   'href' => 'collection.php',    'icon' => 'collect', 'match' => ['collection.php', 'past-collection.php']],
            ['label' => 'Field Visits',  'href' => 'field-visits.php',  'icon' => 'analytics', 'match' => ['field-visits.php']],
            ['label' => 'Fine Requests', 'href' => 'fine-request.php',  'icon' => 'fine',    'match' => ['fine-request.php']],
            ['label' => 'Cash Handover', 'href' => 'cash-handover.php', 'icon' => 'funds',   'match' => ['cash-handover.php']],
            ['label' => 'Support',       'href' => 'support.php',       'icon' => 'support', 'match' => ['support.php']],
            ['label' => 'Account',       'href' => 'agent-profile.php', 'icon' => 'user',    'match' => ['agent-profile.php', 'change-password.php']],
        ],
        default => [
            ['label' => 'Home',     'href' => 'index.php',      'icon' => 'home',    'match' => ['index.php']],
            ['label' => 'Loan',     'href' => 'apply-loan.php', 'icon' => 'loan',    'match' => ['apply-loan.php', 'apply-loan2.php']],
            ['label' => 'Pay',      'href' => 'pay.php',        'icon' => 'collect', 'match' => ['pay.php']],
            ['label' => 'Receipts', 'href' => 'my-profile.php', 'icon' => 'docs',    'match' => ['my-profile.php', 'add-customer.php']],
        ],
    };
}

function ff_get_section_tabs(string $role, bool $isSuperAdmin, string $current): array
{
    if ($role === 'admin') {
        $reqType = (string)($_GET['request_type'] ?? '');
        $groups = [
            [
                'match' => ['loan-request.php', 'loan-request2.php', 'loan-request-date.php', 'loan-details.php', 'fine-request.php', 'fine-request2.php'],
                'tabs' => [
                    ['label' => 'Requests',      'href' => 'loan-request.php?request_type=Requested', 'active' => $current === 'loan-request.php' && $reqType !== 'Approved'],
                    ['label' => 'Active Loans',  'href' => 'loan-request.php?request_type=Approved',  'active' => $current === 'loan-request.php' && $reqType === 'Approved'],
                    ['label' => 'Fine Requests', 'href' => 'fine-request.php?request_type=Requested', 'active' => in_array($current, ['fine-request.php', 'fine-request2.php'], true)],
                ],
            ],
            [
                'match' => ['agent-collection.php', 'agent-collection2.php', 'agent-collection3.php', 'agent-past-collection.php', 'cash-handover.php', 'payment-proofs.php'],
                'tabs' => [
                    ['label' => 'Agent Collections', 'href' => 'agent-collection.php',      'active' => in_array($current, ['agent-collection.php', 'agent-collection2.php', 'agent-collection3.php'], true)],
                    ['label' => 'Past Collections',  'href' => 'agent-past-collection.php', 'active' => $current === 'agent-past-collection.php'],
                    ['label' => 'Cash Handover',     'href' => 'cash-handover.php',         'active' => $current === 'cash-handover.php'],
                    ['label' => 'Payment Proofs',    'href' => 'payment-proofs.php',        'active' => $current === 'payment-proofs.php'],
                ],
            ],
            [
                'match' => $isSuperAdmin ? ['agent.php', 'add-agent.php', 'partner.php', 'add-partner.php', 'admin.php', 'add-admin.php'] : ['agent.php', 'add-agent.php', 'partner.php', 'add-partner.php'],
                'tabs' => $isSuperAdmin ? [
                    ['label' => 'Agents',   'href' => 'agent.php',   'active' => in_array($current, ['agent.php', 'add-agent.php'], true)],
                    ['label' => 'Partners', 'href' => 'partner.php', 'active' => in_array($current, ['partner.php', 'add-partner.php'], true)],
                    ['label' => 'Admins',   'href' => 'admin.php',   'active' => in_array($current, ['admin.php', 'add-admin.php'], true)],
                ] : [
                    ['label' => 'Agents',   'href' => 'agent.php',   'active' => in_array($current, ['agent.php', 'add-agent.php'], true)],
                    ['label' => 'Partners', 'href' => 'partner.php', 'active' => in_array($current, ['partner.php', 'add-partner.php'], true)],
                ],
            ],
            [
                'match' => $isSuperAdmin ? ['reports.php', 'cash-in-out.php', 'interest-report.php', 'outstanding-amount.php', 'outstanding-amount0.php'] : ['cash-in-out.php', 'interest-report.php', 'outstanding-amount.php', 'outstanding-amount0.php'],
                'tabs' => array_values(array_filter([
                    $isSuperAdmin ? ['label' => 'Master Reports', 'href' => 'reports.php', 'active' => $current === 'reports.php'] : null,
                    ['label' => 'Cash In/Out', 'href' => 'cash-in-out.php',        'active' => $current === 'cash-in-out.php'],
                    ['label' => 'Interest',    'href' => 'interest-report.php',    'active' => $current === 'interest-report.php'],
                    ['label' => 'Outstanding', 'href' => 'outstanding-amount.php', 'active' => in_array($current, ['outstanding-amount.php', 'outstanding-amount0.php'], true)],
                ])),
            ],
            [
                'match' => $isSuperAdmin ? ['districts.php', 'branch.php', 'messages.php', 'audit-log.php', 'profile.php'] : ['messages.php', 'profile.php'],
                'tabs' => $isSuperAdmin ? [
                    ['label' => 'Districts', 'href' => 'districts.php', 'active' => $current === 'districts.php'],
                    ['label' => 'Branches',  'href' => 'branch.php',    'active' => $current === 'branch.php'],
                    ['label' => 'Messages',  'href' => 'messages.php',  'active' => $current === 'messages.php'],
                    ['label' => 'Audit Log', 'href' => 'audit-log.php', 'active' => $current === 'audit-log.php'],
                    ['label' => 'Profile',   'href' => 'profile.php',   'active' => $current === 'profile.php'],
                ] : [
                    ['label' => 'Messages',  'href' => 'messages.php',  'active' => $current === 'messages.php'],
                    ['label' => 'Profile',   'href' => 'profile.php',   'active' => $current === 'profile.php'],
                ],
            ],
        ];
    } elseif ($role === 'partner') {
        $groups = [
            [
                'match' => ['daily-report.php', 'daily-report2.php', 'agent-report.php', 'client-report.php', 'outstanding-amount.php', 'outstanding-amount0.php'],
                'tabs' => [
                    ['label' => 'Daily',       'href' => 'daily-report.php',       'active' => in_array($current, ['daily-report.php', 'daily-report2.php'], true)],
                    ['label' => 'Agent',       'href' => 'agent-report.php',       'active' => $current === 'agent-report.php'],
                    ['label' => 'Client',      'href' => 'client-report.php',      'active' => $current === 'client-report.php'],
                    ['label' => 'Outstanding', 'href' => 'outstanding-amount.php', 'active' => in_array($current, ['outstanding-amount.php', 'outstanding-amount0.php'], true)],
                ],
            ],
        ];
    } elseif ($role === 'agent') {
        $groups = [
            [
                'match' => ['collection.php', 'past-collection.php'],
                'tabs' => [
                    ['label' => 'Today / Due',      'href' => 'collection.php',      'active' => $current === 'collection.php'],
                    ['label' => 'Past Collections', 'href' => 'past-collection.php', 'active' => $current === 'past-collection.php'],
                ],
            ],
        ];
    } else {
        $groups = [];
    }

    foreach ($groups as $g) {
        if (in_array($current, $g['match'], true)) {
            return $g['tabs'];
        }
    }
    return [];
}

function ff_render_section_tabs(string $role, bool $isSuperAdmin = false): void
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    $tabs = ff_get_section_tabs($role, $isSuperAdmin, $current);
    if (empty($tabs)) {
        return;
    }
    echo '<div class="ff-section-tabs-wrap"><div class="ff-section-tabs">';
    foreach ($tabs as $t) {
        $cls = !empty($t['active']) ? ' active' : '';
        echo '<a class="ff-section-tab' . $cls . '" href="' . htmlspecialchars($t['href']) . '">' . htmlspecialchars($t['label']) . '</a>';
    }
    echo '</div></div>';
}

function ff_render_sidebar(string $role): void
{
  $current = basename($_SERVER['PHP_SELF'] ?? '');
  $isSuperAdmin = !empty($GLOBALS['isSuperAdmin']);
  $subtitle = match ($role) {
    'admin' => $isSuperAdmin ? 'Super Admin' : 'District Admin',
    'partner' => 'Partner Portal',
    'agent' => 'Agent App',
    default => 'Customer',
  };
  $items = ff_get_menu_items($role, $isSuperAdmin);
  ?>
  <aside class="ff-sidebar ff-sidebar-fixed" id="ffSidebar">
    <div class="ff-brand-box" style="justify-content:space-between;">
      <div style="display:flex; align-items:center; gap:10px; min-width:0;">
        <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena" class="ff-icon-img">
        <div class="ff-brand-text">
          <div class="ff-brand-wordmark">Devasena</div>
          <div class="ff-brand-sub"><?= htmlspecialchars($subtitle) ?></div>
        </div>
      </div>
      <button type="button" class="ff-btn ff-btn-outline ff-sidebar-toggle"
        style="min-height:34px; padding:4px 8px; flex-shrink:0;"
        onclick="document.getElementById('ffSidebar').classList.toggle('expanded'); document.getElementById('ffSidebar').classList.toggle('collapsed'); document.body.classList.toggle('ff-sb-collapsed');"
        title="Toggle Sidebar" aria-label="Toggle Sidebar">
        <?= ff_svg_icon('sidebar') ?>
      </button>
    </div>
    <?php foreach ($items as $item):
      if (isset($item['group'])): ?>
        <div class="ff-nav-group"><?= htmlspecialchars($item['group']) ?></div>
        <?php continue; endif;
      if ($role === 'admin' && empty($GLOBALS['isSuperAdmin']) && in_array($item['href'], ['analytics.php', 'districts.php', 'branch.php', 'admin.php', 'reports.php', 'audit-log.php'], true)) {
        continue;
      }
      $active = in_array($current, $item['match'], true) ? ' active' : '';
      ?>
      <a class="ff-nav-link<?= $active ?>" href="<?= htmlspecialchars($item['href']) ?>">
        <?= ff_svg_icon($item['icon']) ?>
        <span class="ff-nav-text"><?= htmlspecialchars($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </aside>
  <?php
}

function ff_render_topbar(string $role, string $userLabel = '', bool $isLoggedIn = true): void
{
  $dateStr = date('d M Y, h:i A');
  $dispName = trim((string)($_SESSION['ff_display_name'] ?? ''));
  $dispRole = trim((string)($_SESSION['ff_role_label'] ?? ''));
  $dispDist = trim((string)($_SESSION['ff_district_label'] ?? ''));
  ?>
  <header class="ff-topbar ff-topbar-fixed">
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:nowrap; min-width:0; overflow:hidden;">
      <?php if ($dispName !== ''): ?>
        <span class="ff-topbar-name" style="font-weight:700; font-size:14px; color:var(--ff-black); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($dispName) ?></span>
        <?php if ($dispRole !== ''): ?>
          <span class="ff-badge ff-badge-info" style="font-size:11px; flex-shrink:0;"><?= htmlspecialchars($dispRole) ?></span>
        <?php endif; ?>
        <?php if ($dispDist !== ''): ?>
          <span class="ff-badge ff-badge-warning ff-hide-xs" style="font-size:11px; flex-shrink:0;"><?= htmlspecialchars($dispDist) ?></span>
        <?php endif; ?>
      <?php elseif ($userLabel !== ''): ?>
        <span class="ff-topbar-name" style="font-weight:700; font-size:14px; color:var(--ff-black); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($userLabel) ?></span>
      <?php endif; ?>
    </div>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:nowrap; flex-shrink:0;">
      <span class="ff-header-clock ff-hide-mobile">
        <?= ff_svg_icon('cal') ?>
        <span class="ff-clock-text"><?= htmlspecialchars($dateStr) ?></span>
      </span>
      <a href="#" class="ff-btn ff-btn-outline" style="min-height:38px; padding:6px 10px;" title="Calculator"
        onclick="if(window.ffOpenCalc){ffOpenCalc();}return false;">
        <?= ff_svg_icon('calc') ?>
      </a>
      <?php if ($role === 'admin'): ?>
        <a href="add-customer.php" class="ff-btn ff-btn-brand ff-hide-mobile"
          style="min-height:38px; padding:6px 12px; font-size:13px;">+ Add Customer</a>
      <?php elseif ($role === 'partner'): ?>
        <a href="add-deposit.php" class="ff-btn ff-btn-brand ff-hide-mobile"
          style="min-height:38px; padding:6px 12px; font-size:13px;">+ Add Deposit</a>
      <?php elseif ($role === 'agent'): ?>
        <a href="collection.php" class="ff-btn ff-btn-success ff-hide-mobile"
          style="min-height:38px; padding:6px 12px; font-size:13px;">Collect</a>
      <?php endif; ?>
      <?php if ($isLoggedIn): ?>
        <a href="logout.php" class="ff-btn ff-btn-primary" style="min-height:38px; padding:6px 14px;">Logout</a>
      <?php else: ?>
        <a href="login.php" class="ff-btn ff-btn-primary" style="min-height:38px; padding:6px 14px;">Login</a>
      <?php endif; ?>
    </div>
  </header>
  <?php
  if ($isLoggedIn) {
    ff_render_section_tabs($role, !empty($GLOBALS['isSuperAdmin']));
  }
}

function ff_render_bottom_nav(string $role): void
{
  $current = basename($_SERVER['PHP_SELF'] ?? '');
  $isSuperAdmin = !empty($GLOBALS['isSuperAdmin']);
  $allLinks = array_values(array_filter(ff_get_menu_items($role, $isSuperAdmin), fn($i) => isset($i['href'])));
  $items = array_slice($allLinks, 0, 4);
  ?>
  <nav class="ff-bottom-nav">
    <?php foreach ($items as $item):
      $active = in_array($current, $item['match'], true) ? ' active' : '';
      ?>
      <a href="<?= htmlspecialchars($item['href']) ?>" class="ff-bottom-item<?= $active ?>">
        <?= ff_svg_icon($item['icon']) ?>
        <span><?= htmlspecialchars($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <button type="button" class="ff-bottom-item" onclick="document.getElementById('ffMoreDrawer').classList.add('open')">
      <?= ff_svg_icon('menu') ?>
      <span>More</span>
    </button>
  </nav>
  <div class="ff-drawer-backdrop" id="ffMoreDrawer" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="ff-drawer">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong>Menu</strong>
        <button type="button" class="ff-btn ff-btn-outline" style="min-height:36px;"
          onclick="document.getElementById('ffMoreDrawer').classList.remove('open')">Close</button>
      </div>
      <?php foreach ($allLinks as $item): ?>
        <a class="ff-btn ff-btn-outline ff-btn-block" style="margin-bottom:8px; justify-content:flex-start;"
          href="<?= htmlspecialchars($item['href']) ?>">
          <?= ff_svg_icon($item['icon']) ?>
          <span><?= htmlspecialchars($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <script src="../assets/js/finfriend-calc.js"></script>
  <script>
    (function () {
      function tick() {
        var el = document.querySelector('.ff-clock-text');
        if (el) {
          var d = new Date();
          el.textContent = d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
        }
      }
      tick();
      setInterval(tick, 30000);
    })();
  </script>
  <?php
}

function ff_render_auth_page(string $role, array $opts = []): void
{
  $isSuperHint = ($role === 'admin' && (string) ($_GET['role'] ?? '') === 'super_admin');
  $title = match ($role) {
    'admin' => $isSuperHint ? 'Super Admin Login' : 'District Admin Login',
    'partner' => 'Partner Login',
    'agent' => 'Agent Login',
    default => 'Customer Login',
  };
  $userLabel = $role === 'customer' ? 'Mobile Number' : 'Username';
  $userInputType = $role === 'customer' ? 'tel' : 'text';
  $un = (string) ($opts['username'] ?? '');
  $usernameErr = (string) ($opts['usernameErr'] ?? '');
  $passwordErr = (string) ($opts['passwordErr'] ?? '');
  $err = (string) ($opts['err'] ?? '');
  $dateStr = date('d M Y, h:i A');
  ?>
  <!doctype html>
  <html lang="en">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> — Devasena</title>
    <link rel="shortcut icon" type="image/x-icon" href="../assets/images/brand/finfriend-icon.png">
    <link rel="stylesheet" href="../assets/css/finfriend-ui.css">
    <style>
      .ff-auth-page {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        background: url('../assets/images/brand/auth-bg.jpg') center/cover no-repeat fixed #111111;
      }

      .ff-auth-top {
        background: var(--ff-white);
        border-bottom: 1px solid var(--ff-border);
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
      }

      .ff-auth-wrap {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
      }

      .ff-auth-card {
        width: 100%;
        max-width: 420px;
        background: var(--ff-white);
        border: 1px solid var(--ff-border);
        border-top: 4px solid var(--ff-brand);
        border-radius: 16px;
        padding: 28px 24px;
        box-shadow: 0 10px 30px rgba(17, 17, 17, 0.06);
      }

      .ff-field {
        margin-bottom: 16px;
      }

      .ff-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: var(--ff-black);
        margin-bottom: 6px;
      }

      .ff-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
      }

      .ff-input {
        width: 100%;
        min-height: 44px;
        padding: 10px 40px 10px 12px;
        border: 1px solid var(--ff-border);
        border-radius: 10px;
        font-size: 15px;
        background: var(--ff-white);
        color: var(--ff-black);
      }

      .ff-input:focus {
        outline: none;
        border-color: var(--ff-black);
      }

      .ff-eye-btn {
        position: absolute;
        right: 8px;
        background: transparent;
        border: 0;
        color: var(--ff-muted);
        cursor: pointer;
        padding: 6px;
        display: inline-flex;
        align-items: center;
      }

      .ff-field-err {
        color: var(--ff-danger);
        font-size: 12px;
        font-weight: 600;
        margin-top: 4px;
      }

      .ff-portal-links {
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid var(--ff-border);
        font-size: 12px;
      }

      .ff-portal-links a {
        color: var(--ff-muted);
        text-decoration: none;
        font-weight: 600;
      }

      .ff-portal-links a.active {
        color: var(--ff-brand);
      }
    </style>
  </head>

  <body class="ff-auth-page">
    <header class="ff-auth-top">
      <div style="display:flex; align-items:center; gap:10px;">
        <img src="../assets/images/brand/finfriend-icon.png" alt="Devasena"
          style="width:32px; height:32px; object-fit:contain;">
        <div>
          <div class="ff-brand-wordmark" style="font-size:18px;">Devasena</div>
          <div class="ff-brand-sub">Micro-Lending Platform</div>
        </div>
      </div>
      <div style="display:flex; align-items:center; gap:8px;">
        <span class="ff-header-clock ff-hide-mobile"><?= ff_svg_icon('cal') ?> <span
            class="ff-clock-text"><?= htmlspecialchars($dateStr) ?></span></span>
        <?php if ($role === 'customer'): ?>
          <a href="index.php#apk" class="ff-btn ff-btn-outline"
            style="min-height:36px; padding:6px 12px; font-size:13px;"><?= ff_svg_icon('download') ?> Get APK</a>
        <?php endif; ?>
      </div>
    </header>

    <main class="ff-auth-wrap">
      <div class="ff-auth-card">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:20px;">
          <img src="../assets/images/brand/finfriend-icon.png" alt="FinFriend"
            style="width:40px; height:40px; object-fit:contain;">
          <div>
            <h1 style="margin:0; font-size:20px; font-weight:800; color:var(--ff-black);"><?= htmlspecialchars($title) ?>
            </h1>
            <div style="font-size:13px; color:var(--ff-muted);">Sign in to continue to your dashboard</div>
          </div>
        </div>

        <?php if ($err !== ''): ?>
          <div class="ff-state ff-state-error" style="margin-bottom:16px;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <form method="post" action=""
          onsubmit="var b=this.querySelector('button[type=submit]');b.disabled=true;b.textContent='Signing in...';">
          <div class="ff-field">
            <label for="ffUsername"><?= htmlspecialchars($userLabel) ?></label>
            <div class="ff-input-wrap">
              <span
                style="position:absolute; left:12px; color:var(--ff-muted); display:inline-flex; pointer-events:none;"><?= ff_svg_icon('user') ?></span>
              <input id="ffUsername" name="username" type="<?= $userInputType ?>" class="ff-input"
                style="padding-left:38px;" value="<?= htmlspecialchars($un) ?>"
                placeholder="Enter <?= strtolower(htmlspecialchars($userLabel)) ?>" autocomplete="username" required>
            </div>
            <?php if ($usernameErr !== ''): ?>
              <div class="ff-field-err"><?= htmlspecialchars($usernameErr) ?></div><?php endif; ?>
          </div>

          <div class="ff-field">
            <label for="ffPassword">Password</label>
            <div class="ff-input-wrap">
              <span
                style="position:absolute; left:12px; color:var(--ff-muted); display:inline-flex; pointer-events:none;"><?= ff_svg_icon('lock') ?></span>
              <input id="ffPassword" name="password" type="password" class="ff-input"
                style="padding-left:38px; padding-right:40px;" placeholder="Enter password"
                autocomplete="current-password" required>
              <button type="button" class="ff-eye-btn" aria-label="Show or hide password"
                onclick="var p=document.getElementById('ffPassword');p.type=p.type==='password'?'text':'password';">
                <?= ff_svg_icon('eye') ?>
              </button>
            </div>
            <?php if ($passwordErr !== ''): ?>
              <div class="ff-field-err"><?= htmlspecialchars($passwordErr) ?></div><?php endif; ?>
          </div>

          <button type="submit" class="ff-btn ff-btn-brand ff-btn-block">Sign In</button>
        </form>

        <?php if ($role === 'customer'): ?>
          <div style="display:flex; justify-content:space-between; margin-top:14px; font-size:13px;">
            <a href="forgot-password.php" style="color:var(--ff-muted); text-decoration:none; font-weight:600;">Forgot
              Password?</a>
            <a href="register.php" style="color:var(--ff-brand); text-decoration:none; font-weight:700;">New Customer?
              Register</a>
          </div>
        <?php elseif ($role === 'partner'): ?>
          <div style="text-align:right; margin-top:14px; font-size:13px;">
            <a href="forgot-password.php" style="color:var(--ff-muted); text-decoration:none; font-weight:600;">Forgot
              Password?</a>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <footer style="text-align:center; padding:14px; font-size:12px; color:var(--ff-muted);">
      &copy; <?= date('Y') ?> devasena.fusionengine.in · Fusion Engine Technology. All rights reserved.
    </footer>
    <script>
      (function () {
        function tick() {
          var el = document.querySelector('.ff-clock-text');
          if (el) {
            var d = new Date();
            el.textContent = d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
          }
        }
        tick();
        setInterval(tick, 30000);
      })();
    </script>
  </body>

  </html>
  <?php
}
