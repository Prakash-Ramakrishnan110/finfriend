<?php
require_once __DIR__ . '/../files/library/LoanCalculator.php';
require_once __DIR__ . '/../files/library/databaseclass.php';

$passed = 0;
$failed = 0;

function assertSameValue($expected, $actual, string $label): void
{
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
    } else {
        $failed++;
        echo "FAIL [$label]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . PHP_EOL;
    }
}

// 1. Loan pool count
assertSameValue(10, LoanCalculator::calculateLoanPoolCount(45000.00), 'pool count 45000');

$threw = false;
try {
    LoanCalculator::calculateLoanPoolCount(5000.00);
} catch (InvalidArgumentException $e) {
    $threw = true;
}
assertSameValue(true, $threw, 'pool count rejects non-multiple');

// 2. Schedule generation
$sched = LoanCalculator::calculateSchedule('2026-12-01');
assertSameValue(2, count($sched), 'schedule count');
assertSameValue('2026-12-15', $sched[0]['due_date'], 'due 1 date');
assertSameValue(2500.00, $sched[0]['due_amount'], 'due 1 amount');
assertSameValue('2026-12-30', $sched[1]['due_date'], 'due 2 date');
assertSameValue(2500.00, $sched[1]['due_amount'], 'due 2 amount');

// 3. Overdue fine calculation (including >= 1000 fine that previously crashed PHP 8)
$onTime = LoanCalculator::calculateOverdueFine('2026-12-23', '2026-12-23');
assertSameValue(0, $onTime['fine_days'], 'on time fine days');
assertSameValue(0.0, $onTime['fine_amount'], 'on time fine amount');
assertSameValue(2500.0, $onTime['total_amount'], 'on time total');

$late20 = LoanCalculator::calculateOverdueFine('2026-12-01', '2026-12-21');
assertSameValue(20, $late20['fine_days'], '20 days late');
assertSameValue(1400.0, $late20['fine_amount'], '20 * 70 fine');
assertSameValue(3900.0, $late20['total_amount'], '2500 + 1400 total');

// 4. Interest calculations
assertSameValue(500.0, LoanCalculator::calculateScheduledInterest(), 'scheduled interest');
assertSameValue(11.11, LoanCalculator::calculateFlatInterestRatePercent(), 'flat interest percent');

// 5. Password hashing & legacy MD5 compatibility
$legacyMd5 = md5('Secret123');
assertSameValue(true, DatabaseClass::verifyPassword('Secret123', $legacyMd5), 'legacy md5 verify');
assertSameValue(true, DatabaseClass::needsPasswordRehash($legacyMd5), 'legacy md5 needs rehash');

$modernHash = DatabaseClass::hashPassword('Secret123');
assertSameValue(true, DatabaseClass::verifyPassword('Secret123', $modernHash), 'modern hash verify');
assertSameValue(false, DatabaseClass::needsPasswordRehash($modernHash), 'modern hash no rehash');
assertSameValue(false, DatabaseClass::verifyPassword('WrongPass', $modernHash), 'wrong pass fails');

echo "Unit tests finished: $passed passed, $failed failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
