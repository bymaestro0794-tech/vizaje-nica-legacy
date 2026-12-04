<?php

/** Standalone loyalty bonus checkout tests. Run: php tests/bonus_writeoff_policy_test.php */
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'application'
    . DIRECTORY_SEPARATOR . 'libraries' . DIRECTORY_SEPARATOR . 'BonusWriteoffPolicy.php';

function bonusWriteoffAssertSame($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message . ' Expected: ' . var_export($expected, true)
            . '; actual: ' . var_export($actual, true)
        );
    }
}

$policy = new BonusWriteoffPolicy();
$testsPassed = 0;

// A 100-point balance is never redeemed unless write-off mode is selected.
bonusWriteoffAssertSame(0, $policy->calculate(1, 100, 100, 1530), 'Default accumulation mode must not spend bonuses.');
$testsPassed++;
bonusWriteoffAssertSame(0, $policy->calculate(0, 100, 100, 1530), 'Missing/unknown mode must not spend bonuses.');
$testsPassed++;

// An explicit request spends at most the balance, not the whole order total.
bonusWriteoffAssertSame(100, $policy->calculate(2, 100, 100, 1530), "100 bonuses must reduce a 1530 MDL order by only 100 MDL.");
$testsPassed++;

// A forged amount is limited by the server-calculated maximum.
bonusWriteoffAssertSame(100, $policy->calculate(2, '999999', 100, 1530), "A forged large amount must be capped by the customer's balance.");
$testsPassed++;

// The remaining subtotal floor is enforced even if the supplied maximum is stale or incorrect.
bonusWriteoffAssertSame(1529, $policy->calculate(2, 99999, 5000, 1530), 'The order subtotal must retain at least 1 MDL.');
$testsPassed++;

// No eligible items and malformed numeric values fail closed.
bonusWriteoffAssertSame(0, $policy->calculate(2, 100, 100, 0), 'An empty order cannot use bonuses.');
$testsPassed++;
bonusWriteoffAssertSame(0, $policy->calculate(2, 'not-a-number', 100, 1530), 'Malformed amounts must not create a write-off.');
$testsPassed++;
bonusWriteoffAssertSame(0, $policy->calculate(2, '1e9999', 100, 1530), 'Infinite numeric input must not create a write-off.');
$testsPassed++;

echo 'Bonus write-off policy: ' . $testsPassed . " tests passed.\n";
