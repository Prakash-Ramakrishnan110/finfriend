<?php
/**
 * Shared financial calculation service for FinFriend.
 * Centralizes loan pool sizing, installment schedules, overdue fines, and interest reporting.
 */

class LoanCalculator
{
    public const DEFAULT_UNIT_AMOUNT = 4500.00;
    public const DEFAULT_INSTALLMENT_AMOUNT = 2500.00;
    public const DEFAULT_INSTALLMENT_COUNT = 2;
    public const DEFAULT_FIRST_DUE_DAYS = 14;
    public const DEFAULT_SECOND_DUE_DAYS = 29;
    public const DEFAULT_FINE_PER_DAY = 70.00;

    /**
     * Calculate how many loan slots a partner deposit creates.
     *
     * @throws InvalidArgumentException if deposit is <= 0 or not divisible by unitAmount.
     */
    public static function calculateLoanPoolCount(float $depositAmount, float $unitAmount = self::DEFAULT_UNIT_AMOUNT): int
    {
        $depositCents = (int)round($depositAmount * 100);
        $unitCents = (int)round($unitAmount * 100);

        if ($depositCents <= 0 || $unitCents <= 0) {
            throw new InvalidArgumentException('Deposit amount and unit amount must be positive.');
        }
        if ($depositCents % $unitCents !== 0) {
            throw new InvalidArgumentException('Deposit amount must be a multiple of ' . number_format($unitAmount, 2, '.', ''));
        }

        return intdiv($depositCents, $unitCents);
    }

    /**
     * Generate the repayment schedule for a disbursed loan.
     *
     * @return array<int, array{due_date: string, due_amount: float}>
     */
    public static function calculateSchedule(
        string $disbursedDate,
        float $installmentAmount = self::DEFAULT_INSTALLMENT_AMOUNT,
        int $firstDueDays = self::DEFAULT_FIRST_DUE_DAYS,
        int $secondDueDays = self::DEFAULT_SECOND_DUE_DAYS
    ): array {
        $base = new DateTimeImmutable($disbursedDate);
        $due1 = $base->modify("+{$firstDueDays} days")->format('Y-m-d');
        $due2 = $base->modify("+{$secondDueDays} days")->format('Y-m-d');
        $amount = round($installmentAmount, 2);

        return [
            ['due_date' => $due1, 'due_amount' => $amount],
            ['due_date' => $due2, 'due_amount' => $amount],
        ];
    }

    /**
     * Calculate overdue days, fine amount, and total payable for a single schedule row.
     *
     * @return array{fine_days: int, fine_amount: float, total_amount: float}
     */
    public static function calculateOverdueFine(
        string $dueDate,
        ?string $asOfDate = null,
        float $finePerDay = self::DEFAULT_FINE_PER_DAY,
        float $installmentAmount = self::DEFAULT_INSTALLMENT_AMOUNT
    ): array {
        $due = new DateTimeImmutable($dueDate);
        $today = new DateTimeImmutable($asOfDate ?? date('Y-m-d'));

        // Positive when today is strictly after dueDate
        $diffDays = (int)$due->diff($today)->format('%r%a');
        $fineDays = $diffDays > 0 ? $diffDays : 0;
        $fineAmount = round($fineDays * $finePerDay, 2);
        $totalAmount = round($installmentAmount + $fineAmount, 2);

        return [
            'fine_days' => $fineDays,
            'fine_amount' => $fineAmount,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Calculate scheduled flat interest for a loan.
     */
    public static function calculateScheduledInterest(
        float $disbursedAmount = self::DEFAULT_UNIT_AMOUNT,
        float $totalRepayment = self::DEFAULT_INSTALLMENT_AMOUNT * self::DEFAULT_INSTALLMENT_COUNT
    ): float {
        return round($totalRepayment - $disbursedAmount, 2);
    }

    /**
     * Calculate flat interest rate percentage (e.g. 500 / 4500 = 11.11%).
     */
    public static function calculateFlatInterestRatePercent(
        float $disbursedAmount = self::DEFAULT_UNIT_AMOUNT,
        float $totalRepayment = self::DEFAULT_INSTALLMENT_AMOUNT * self::DEFAULT_INSTALLMENT_COUNT
    ): float {
        if ($disbursedAmount <= 0) {
            return 0.0;
        }
        return round((($totalRepayment - $disbursedAmount) / $disbursedAmount) * 100, 2);
    }
}
