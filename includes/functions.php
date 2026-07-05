<?php

function generate_id(PDO $pdo, string $table, string $id_column, string $prefix): string {
    $year = date('Y');
    $like = $prefix . '-' . $year . '-%';
    $stmt = $pdo->prepare("SELECT $id_column FROM $table WHERE $id_column LIKE ? ORDER BY $id_column DESC LIMIT 1");
    $stmt->execute([$like]);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last) {
        $parts = explode('-', $last);
        $next = (int)end($parts) + 1;
    }
    return sprintf('%s-%s-%03d', $prefix, $year, $next);
}

function clean(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}