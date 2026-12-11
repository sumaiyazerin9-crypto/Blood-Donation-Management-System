<?php

function escapeText($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function formatId(string $prefix, $id): string
{
    return $prefix . str_pad((string) $id, 4, "0", STR_PAD_LEFT);
}

function formatDate($value, string $format = "d M Y"): string
{
    $timestamp = empty($value) ? false : strtotime((string) $value);
    return $timestamp === false ? "Not recorded" : date($format, $timestamp);
}
