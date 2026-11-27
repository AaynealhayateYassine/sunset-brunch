<?php

// Escape a value for safe output in HTML (prevents XSS)
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// "75.00" -> "75 MAD", "72.50" -> "72.50 MAD"
function format_mad($price): string
{
    $amount = (float) $price;
    $decimals = floor($amount) == $amount ? 0 : 2;
    return number_format($amount, $decimals, '.', ' ') . ' MAD';
}
