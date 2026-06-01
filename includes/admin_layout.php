<?php
require_once __DIR__ . '/layout.php';

function admin_head(string $title): void {
    require_role(['admin', 'contest_manager']);
    layout_head('Admin: ' . $title);
    $base = BASE_URL . '/admin';
    $pub  = BASE_URL;
    $user = current_user();
    $is_admin = has_role('admin');
    echo <<<HTML
    <div class="container-fluid py-3">
    <div class="row">
      <nav class="col-md-2 d-md-block bg-light sidebar border-end" style="min-height:calc(100vh - 70px)">
        <div class="position-sticky pt-2">
          <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="{$base}/index.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}/contests.php"><i class="bi bi-trophy me-1"></i>Contests</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}/acts.php"><i class="bi bi-music-note-list me-1"></i>Acts</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}/users.php"><i class="bi bi-people me-1"></i>Users</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}/act_types.php"><i class="bi bi-tags me-1"></i>Act Types</a></li>
            <li class="nav-item mt-3"><a class="nav-link text-muted" href="{$pub}/index.php"><i class="bi bi-arrow-left me-1"></i>Public site</a></li>
          </ul>
        </div>
      </nav>
      <main class="col-md-10 ms-sm-auto px-4">
    HTML;
}

function admin_foot(): void {
    echo '</main></div></div>';
    layout_foot();
}
