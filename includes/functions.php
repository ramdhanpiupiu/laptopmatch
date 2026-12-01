<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function laptopRows(): array
{
    return db()->query('SELECT * FROM laptops ORDER BY brand, nama')->fetchAll();
}

function criterionRows(): array
{
    return db()->query('SELECT * FROM criteria ORDER BY urutan, id')->fetchAll();
}

function criterionValue(array $laptop, array $criterion): float
{
    $field = (string) ($criterion['field'] ?? '');
    $allowedFields = ['harga', 'ram', 'storage', 'layar', 'processor_score', 'gpu_score'];
    if (!in_array($field, $allowedFields, true) || !array_key_exists($field, $laptop)) {
        throw new RuntimeException('Kriteria ' . ($criterion['kode'] ?? '') . ' harus dipetakan ke kolom numerik laptop yang valid.');
    }
    return (float) $laptop[$field];
}

function laptopVector(array $laptop, ?array $criteria = null): array
{
    if ($criteria === null) {
        $criteria = criterionRows();
    }
    return array_map(static fn($criterion) => criterionValue($laptop, $criterion), $criteria);
}

/**
 * TOPSIS using the vector-normalized decision matrix.
 * Formulas: r_ij=x_ij/sqrt(sum_i(x_ij^2)); y_ij=w_j*r_ij;
 * A+ and A- use max/min for benefits and min/max for costs;
 * Ci=D-/(D+ + D-). Weights are normalized to a unit sum.
 */
function calculateTopsis(array $laptops, array $criteria, array $rawWeights): array
{
    if (count($laptops) < 2) {
        throw new RuntimeException('TOPSIS membutuhkan minimal dua alternatif laptop.');
    }
    if (!$criteria) {
        throw new RuntimeException('Belum ada kriteria aktif.');
    }

    $inputWeights = [];
    foreach ($criteria as $index => $criterion) {
        $value = $rawWeights[$index] ?? $criterion['bobot_default'] ?? 0;
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
            throw new InvalidArgumentException('Bobot setiap kriteria harus berupa angka positif atau nol.');
        }
        $inputWeights[] = (float) $value;
    }
    $totalWeight = array_sum($inputWeights);
    if ($totalWeight <= 0) {
        throw new InvalidArgumentException('Total bobot harus lebih besar dari 0.');
    }
    $weights = array_map(static fn($w) => $w / $totalWeight, $inputWeights);

    $matrix = [];
    foreach ($laptops as $i => $laptop) {
        $matrix[$i] = laptopVector($laptop, $criteria);
    }

    $denominators = [];
    $normalized = [];
    $weighted = [];
    $criterionCount = count($criteria);
    for ($j = 0; $j < $criterionCount; $j++) {
        $denominators[$j] = sqrt(array_sum(array_map(static fn($row) => $row[$j] ** 2, $matrix)));
        if ($denominators[$j] <= 0) {
            $denominators[$j] = 1.0;
        }
        foreach ($matrix as $i => $row) {
            $normalized[$i][$j] = $row[$j] / $denominators[$j];
            $weighted[$i][$j] = $normalized[$i][$j] * $weights[$j];
        }
    }

    $idealPositive = $idealNegative = [];
    for ($j = 0; $j < $criterionCount; $j++) {
        $column = array_column($weighted, $j);
        if ($criteria[$j]['atribut'] === 'benefit') {
            $idealPositive[$j] = max($column);
            $idealNegative[$j] = min($column);
        } else {
            $idealPositive[$j] = min($column);
            $idealNegative[$j] = max($column);
        }
    }

    $alternatives = [];
    foreach ($laptops as $i => $laptop) {
        $positiveSquared = $negativeSquared = 0.0;
        for ($j = 0; $j < $criterionCount; $j++) {
            $positiveSquared += ($weighted[$i][$j] - $idealPositive[$j]) ** 2;
            $negativeSquared += ($weighted[$i][$j] - $idealNegative[$j]) ** 2;
        }
        $dPositive = sqrt($positiveSquared);
        $dNegative = sqrt($negativeSquared);
        $denominator = $dPositive + $dNegative;
        $preference = $denominator > 0 ? $dNegative / $denominator : 0.0;
        $alternatives[] = [
            'laptop' => $laptop,
            'raw' => $matrix[$i],
            'normalized' => $normalized[$i],
            'weighted' => $weighted[$i],
            'd_positive' => $dPositive,
            'd_negative' => $dNegative,
            'preference' => min(1.0, max(0.0, $preference)),
        ];
    }

    usort($alternatives, static fn($a, $b) => $b['preference'] <=> $a['preference']);
    foreach ($alternatives as $rank => &$alternative) {
        $alternative['rank'] = $rank + 1;
    }
    unset($alternative);

    return [
        'weights' => $weights,
        'total_weight' => $totalWeight,
        'denominators' => $denominators,
        'alternatives' => $alternatives,
        'ideal_positive' => $idealPositive,
        'ideal_negative' => $idealNegative,
        'criteria' => $criteria,
        'calculated_at' => date('Y-m-d H:i:s'),
    ];
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!$token || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419);
        exit('Sesi formulir telah kedaluwarsa. Muat ulang halaman lalu coba kembali.');
    }
}

function isAdmin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function saveRecommendation(array $result, array $criteria, string $name, string $need): int
{
    $pdo = db();
    $top = $result['alternatives'][0];
    $weightsByCode = [];
    foreach ($criteria as $index => $criterion) {
        $weightsByCode[$criterion['kode']] = $result['weights'][$index];
    }
    // Kolom bobot per kriteria tetap (C1..C5) dipertahankan untuk kompatibilitas,
    // sedangkan bobot_json menyimpan seluruh kriteria (termasuk kriteria tambahan).
    $stmt = $pdo->prepare('INSERT INTO recommendations (kode_sesi,nama_pengguna,keperluan,total_alternatif,bobot_c1_harga,bobot_c2_ram,bobot_c3_storage,bobot_c4_processor,bobot_c5_gpu,bobot_json,top_laptop_id,top_laptop_nama,top_score) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        bin2hex(random_bytes(16)),
        mb_substr($name ?: 'Pengunjung', 0, 100),
        mb_substr($need ?: 'Umum', 0, 100),
        count($result['alternatives']),
        $weightsByCode['C1'] ?? 0,
        $weightsByCode['C2'] ?? 0,
        $weightsByCode['C3'] ?? 0,
        $weightsByCode['C4'] ?? 0,
        $weightsByCode['C5'] ?? 0,
        json_encode($weightsByCode, JSON_UNESCAPED_UNICODE),
        $top['laptop']['id'],
        $top['laptop']['nama'],
        $top['preference'],
    ]);
    $recommendationId = (int) $pdo->lastInsertId();
    $detailStmt = $pdo->prepare('INSERT INTO recommendation_details (recommendation_id,laptop_id,jarak_positif,jarak_negatif,nilai_preferensi,ranking,catatan_rekomendasi) VALUES (?,?,?,?,?,?,?)');
    foreach ($result['alternatives'] as $alternative) {
        $laptop = $alternative['laptop'];
        $reason = sprintf('%s berada di peringkat %d dengan skor preferensi %.4f. Harga %s, RAM %d GB, penyimpanan %d GB.', $laptop['nama'], $alternative['rank'], $alternative['preference'], rupiah($laptop['harga']), $laptop['ram'], $laptop['storage']);
        $detailStmt->execute([$recommendationId, $laptop['id'], $alternative['d_positive'], $alternative['d_negative'], $alternative['preference'], $alternative['rank'], $reason]);
    }
    return $recommendationId;
}

function formatScore(float $score): string
{
    return number_format($score, 4, ',', '.');
}

/**
 * Format a raw criterion value according to the laptop column it maps to.
 * Returns an HTML-safe string; callers should echo it directly.
 */
function formatCriterionValue(string $field, float|int|string $value): string
{
    $number = (float) $value;
    return match ($field) {
        'harga' => e(rupiah($number)),
        'ram', 'storage' => number_format($number, 0, ',', '.') . ' GB',
        'layar' => number_format($number, 1, ',', '.') . ' inci',
        default => number_format($number, 0, ',', '.'),
    };
}

function imageUrl(array $laptop): string
{
    return $laptop['gambar_url'] ?: 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=600&auto=format&fit=crop&q=80';
}
