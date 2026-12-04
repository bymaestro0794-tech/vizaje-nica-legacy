<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Server-side limits for loyalty bonus redemption during checkout.
 */
class BonusWriteoffPolicy
{
    /**
     * Calculate the requested write-off without trusting checkout form values.
     * The server-calculated maximum already includes the customer's balance
     * and the subtotal of eligible products.
     */
    public function calculate($mode, $requestedAmount, $serverMaximum, $orderSubtotal)
    {
        if ((int) $mode !== 2) {
            return 0;
        }

        $requestedAmount = $this->asNonNegativeNumber($requestedAmount);
        $serverMaximum = $this->asNonNegativeNumber($serverMaximum);
        $orderSubtotal = $this->asNonNegativeNumber($orderSubtotal);

        $maximum = min($serverMaximum, max(0, $orderSubtotal - 1));

        return (int) floor(min($requestedAmount, $maximum));
    }

    private function asNonNegativeNumber($value)
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        if (!is_numeric($value)) {
            return 0;
        }

        $number = (float) $value;

        if (!is_finite($number) || $number < 0) {
            return 0;
        }

        return $number;
    }
}
