<?php
require_once __DIR__ . '/helpers.php';

function find_user_by_email(string $email): ?array
{
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => strtolower($email)]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function login_user(string $email, string $password): bool
{
    $user = find_user_by_email($email);
    if (!$user) {
        return false;
    }
    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }
    if ($user['status'] !== 'active') {
        flash('error', 'บัญชีของคุณยังไม่ได้รับการอนุมัติหรือถูกระงับ');
        return false;
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    $_SESSION['last_active'] = time();
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function register_user(array $data): array
{
    $pdo = get_pdo();
    $email = strtolower(sanitize($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $fullName = sanitize($data['full_name'] ?? '');
    $phone = sanitize($data['phone'] ?? '');

    if ($email === '' || $password === '' || $fullName === '') {
        return ['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบถ้วน'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'อีเมลไม่ถูกต้อง'];
    }
    if (find_user_by_email($email)) {
        return ['success' => false, 'message' => 'อีเมลนี้ถูกใช้งานแล้ว'];
    }

    $stmt = $pdo->prepare('INSERT INTO users(email, password_hash, full_name, phone, role, status, created_at, updated_at)
        VALUES(:email, :password_hash, :full_name, :phone, :role, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
    $stmt->execute([
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':full_name' => $fullName,
        ':phone' => $phone,
        ':role' => 'student',
        ':status' => 'pending',
    ]);

    return ['success' => true, 'message' => 'ลงทะเบียนสำเร็จ กรุณารอผู้ดูแลระบบอนุมัติ'];
}
