<?php
require_once __DIR__ . '/db.php';

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function sanitize(?string $value): string
{
    return trim($value ?? '');
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(string $key, ?string $message = null)
{
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }

    if ($message === null) {
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }

    $_SESSION['flash'][$key] = $message;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'กรุณาเข้าสู่ระบบก่อนใช้งาน');
        redirect('/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้าดังกล่าว');
        redirect('/index.php');
    }
}

function get_setting(string $key, $default = null)
{
    static $settings;
    if ($settings === null) {
        $pdo = get_pdo();
        $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    }
    return $settings[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare('INSERT INTO settings(`key`, `value`) VALUES(:key, :value)
        ON CONFLICT(`key`) DO UPDATE SET `value` = excluded.value');
    try {
        $stmt->execute([':key' => $key, ':value' => $value]);
    } catch (PDOException $e) {
        // For MySQL compatibility without ON CONFLICT support
        if (stripos($e->getMessage(), 'syntax error') !== false) {
            $stmt = $pdo->prepare('INSERT INTO settings(`key`, `value`) VALUES(:key, :value)
                ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            $stmt->execute([':key' => $key, ':value' => $value]);
        } else {
            throw $e;
        }
    }
}

function paginate(int $page, int $perPage): array
{
    $page = max($page, 1);
    $offset = ($page - 1) * $perPage;
    return [$offset, $perPage];
}

function format_datetime($value, string $format = 'd/m/Y H:i'): string
{
    if (!$value) {
        return '-';
    }
    $dt = $value instanceof DateTimeInterface ? $value : new DateTime($value);
    return $dt->format($format);
}

function calculate_score(array $questions, array $answers): array
{
    $score = 0;
    $maxScore = 0;
    $details = [];

    foreach ($questions as $question) {
        $maxScore += (int)($question['points'] ?? 1);
        $qId = $question['id'];
        $correctOption = null;
        foreach ($question['options'] as $option) {
            if ($option['is_correct']) {
                $correctOption = $option['id'];
                break;
            }
        }
        $userAnswer = $answers[$qId] ?? null;
        $isCorrect = ($userAnswer && (int)$userAnswer === (int)$correctOption);
        if ($isCorrect) {
            $score += (int)($question['points'] ?? 1);
        }
        $details[] = [
            'question_id' => $qId,
            'is_correct' => $isCorrect,
            'selected_option' => $userAnswer,
            'correct_option' => $correctOption,
            'points' => (int)($question['points'] ?? 1)
        ];
    }

    return [
        'score' => $score,
        'max_score' => $maxScore,
        'details' => $details,
    ];
}
