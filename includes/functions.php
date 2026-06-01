<?php
require_once __DIR__ . '/../config/config.php';

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function flash(string $key, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function voter_fingerprint(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_COOKIE['judgeray_vid'])) {
        $vid = bin2hex(random_bytes(16));
        setcookie('judgeray_vid', $vid, time() + 86400 * 365, '/', '', false, true);
        $_COOKIE['judgeray_vid'] = $vid;
    }
    $signals = implode('|', [
        $_SERVER['REMOTE_ADDR']          ?? '',
        $_SERVER['HTTP_USER_AGENT']      ?? '',
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
        $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
        $_COOKIE['judgeray_vid'],
    ]);
    return hash('sha256', $signals);
}

function act_types(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT name, color FROM act_types ORDER BY sort_order, name')->fetchAll();
    }
    return $cache;
}

function act_type_names(): array {
    return array_column(act_types(), 'name');
}

function act_type_badge(string $type): string {
    $color = 'secondary';
    foreach (act_types() as $t) {
        if ($t['name'] === $type) { $color = $t['color']; break; }
    }
    $text = $color === 'light' ? 'dark' : 'white';
    return '<span class="badge bg-' . $color . ' text-' . $text . '">' . h($type) . '</span>';
}

function social_icons(): array {
    return [
        'instagram' => ['label' => 'Instagram', 'icon' => 'bi-instagram'],
        'tiktok'    => ['label' => 'TikTok',    'icon' => 'bi-tiktok'],
        'youtube'   => ['label' => 'YouTube',   'icon' => 'bi-youtube'],
        'twitter'   => ['label' => 'Twitter/X', 'icon' => 'bi-twitter-x'],
        'facebook'  => ['label' => 'Facebook',  'icon' => 'bi-facebook'],
        'spotify'   => ['label' => 'Spotify',   'icon' => 'bi-spotify'],
        'website'   => ['label' => 'Website',   'icon' => 'bi-globe'],
    ];
}

function score_color(int $score): string {
    // 0 = cold blue (hue 220), 10 = hot red (hue 0), via green at 5
    $hue = (int)(220 - ($score * 22));
    $sat = 75;
    $lit = $score >= 5 ? 42 : 48;
    return "hsl({$hue},{$sat}%,{$lit}%)";
}

function format_datetime(string $dt): string {
    return date('D j M Y, H:i', strtotime($dt));
}

function status_badge(string $status): string {
    $map = [
        'planned'   => 'secondary',
        'active'    => 'success',
        'finished'  => 'dark',
        'pending'   => 'warning',
        'approved'  => 'primary',
        'confirmed' => 'success',
        'rejected'  => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . h(ucfirst($status)) . '</span>';
}
