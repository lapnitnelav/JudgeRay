<?php
require_once __DIR__ . '/auth.php';

function layout_head(string $title): void {
    $t = h($title);
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>{$t} — JudgeRay</title>
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
      <style>
        body { padding-top: 70px; }
        .nav-brand-logo { font-weight: 700; letter-spacing: -1px; }
        .thumbs-btn { cursor: pointer; border: none; background: none; font-size: 1.4rem; line-height: 1; }
        .thumbs-btn.active { color: #0d6efd; }
        .score-hidden { color: #adb5bd; font-style: italic; }
        .badge[style*="hsl"] { color: #fff !important; }
      </style>
    </head>
    <body>
    HTML;
    layout_nav();
}

function layout_nav(): void {
    $user = current_user();
    $base = BASE_URL;
    $admin_base = BASE_URL . '/admin';
    $judge_base = BASE_URL . '/judge';

    $nav_right = '';
    if ($user) {
        $name = h($user['name']);
        $nav_right .= '<li class="nav-item dropdown">';
        $nav_right .= '<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">' . $name . '</a>';
        $nav_right .= '<ul class="dropdown-menu dropdown-menu-end">';
        if (in_array('judge', $user['roles'])) {
            $nav_right .= '<li><a class="dropdown-item" href="' . $judge_base . '/index.php"><i class="bi bi-star me-1"></i>Judge Panel</a></li>';
        }
        if (in_array('admin', $user['roles']) || in_array('contest_manager', $user['roles'])) {
            $nav_right .= '<li><a class="dropdown-item" href="' . $admin_base . '/index.php"><i class="bi bi-shield me-1"></i>Admin Panel</a></li>';
        }
        $nav_right .= '<li><hr class="dropdown-divider"></li>';
        $nav_right .= '<li><a class="dropdown-item" href="' . $base . '/logout.php">Log out</a></li>';
        $nav_right .= '</ul></li>';
    } else {
        $nav_right .= '<li class="nav-item"><a class="nav-link" href="' . $base . '/login.php">Log in</a></li>';
    }

    echo <<<HTML
    <nav class="navbar navbar-expand-md navbar-dark bg-dark fixed-top">
      <div class="container">
        <a class="navbar-brand nav-brand-logo" href="{$base}/index.php"><i class="bi bi-trophy-fill text-warning me-1"></i>JudgeRay</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
          <ul class="navbar-nav ms-auto">
            {$nav_right}
          </ul>
        </div>
      </div>
    </nav>
    HTML;
}

function layout_foot(): void {
    echo <<<HTML
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    HTML;
}

function flash_alerts(): void {
    foreach (['success', 'danger', 'warning', 'info'] as $type) {
        $msg = get_flash($type);
        if ($msg) {
            echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
                . h($msg)
                . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
    }
}
