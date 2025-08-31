<?php

if (!function_exists('rupiah')) {
    /**
     * Format Rupiah dengan jumlah desimal yang bisa diatur (default 2).
     * Contoh: rupiah(0.6) => "Rp 0,60"
     */
    function rupiah($number, int $decimals = 2): string {
        $n = (float) $number;
        return 'Rp ' . number_format($n, $decimals, ',', '.');
    }
}
