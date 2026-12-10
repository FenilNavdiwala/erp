<?php

namespace App\Services;

class Money
{
    public static function totals(float $taxable, float $gstPercent): array
    {
        $taxable = round($taxable, 2);
        $gst = round($taxable * $gstPercent / 100, 2);
        $cgst = round($gst / 2, 2);

        return [
            'taxable_amount' => $taxable,
            'gst_percent' => round($gstPercent, 2),
            'cgst' => $cgst,
            'sgst' => round($gst - $cgst, 2),
            'gst_amount' => $gst,
            'total' => round($taxable + $gst, 2),
        ];
    }
}
