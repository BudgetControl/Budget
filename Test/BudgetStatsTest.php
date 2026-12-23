<?php
declare(strict_types=1);

namespace Budgetcontrol\Budget\Test;

use Budgetcontrol\Budget\Domain\Entity\BudgetStats;
use Budgetcontrol\Budget\Domain\Model\Budget;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the budget statistics calculation (BudgetStats).
 *
 * Covers the amounts/percentages derived by BudgetRepository::statsOfBudget()
 * and the isExeeded() flag that drives the /exceeded endpoint and the
 * "budget exceeded" alert job. Expenses are stored as negative amounts,
 * so the total spent passed to BudgetStats is negative.
 *
 * Requires the APP_KEY environment variable set by phpunit.xml because the
 * shared Library base model checks it on construction.
 */
final class BudgetStatsTest extends TestCase
{
    private function budgetWithAmount(float|string $amount): Budget
    {
        $budget = new Budget();
        $budget->amount = $amount;

        return $budget;
    }

    public function testBudgetWithinLimits(): void
    {
        $stats = new BudgetStats(-30.0, $this->budgetWithAmount('100'));

        $this->assertSame(100.0, $stats->getTotal());
        $this->assertSame(-30.0, $stats->getTotalSpent());
        $this->assertSame(70.0, $stats->getTotalRemaining());
        $this->assertSame('30%', $stats->getTotalSpentPercentage());
        $this->assertSame('70%', $stats->getTotalRemainingPercentage());
        $this->assertFalse($stats->isExeeded());
    }

    public function testExceededBudget(): void
    {
        $stats = new BudgetStats(-150.0, $this->budgetWithAmount(100));

        $this->assertSame(-50.0, $stats->getTotalRemaining());
        $this->assertSame('150%', $stats->getTotalSpentPercentage());
        $this->assertSame('0%', $stats->getTotalRemainingPercentage());
        $this->assertTrue($stats->isExeeded());
    }

    public function testBudgetWithNoSpending(): void
    {
        $stats = new BudgetStats(0.0, $this->budgetWithAmount(120));

        $this->assertSame(120.0, $stats->getTotalRemaining());
        $this->assertSame('0%', $stats->getTotalSpentPercentage());
        $this->assertSame('100%', $stats->getTotalRemainingPercentage());
        $this->assertFalse($stats->isExeeded());
    }
}
