<?php
declare(strict_types=1);
session_start();

header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline';");

// App config
$appName = 'Foobar Corp';
$pageTitle = 'Homepage';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($csrf, (string)$token)) {
        http_response_code(400);
        $flash = 'Invalid request.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        // In a real app, validate and persist message securely.
        $flash = 'Thanks, ' . htmlspecialchars($name ?: 'Guest', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($pageTitle . ' — ' . $appName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    :root{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial; color:#111}
    body{margin:0;padding:2rem;background:#f7fafc}
    header{margin-bottom:1.5rem}
    .card{background:#fff;padding:1.25rem;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.06);max-width:720px}
    nav a{margin-right:1rem;color:#0366d6;text-decoration:none}
    form input,form textarea{width:100%;padding:.5rem;margin-top:.5rem;border:1px solid #ddd;border-radius:4px}
    button{margin-top:.5rem;padding:.5rem 1rem;border:0;background:#0366d6;color:#fff;border-radius:4px}
    .flash{margin-top:.5rem;color:#065f46}
  </style>
</head>
<body>
  <header class="card">
    <h1><?= htmlspecialchars($appName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <nav>
      <a href="/">Home</a>
      <a href="/about">About</a>
      <a href="/contact">Contact</a>
    </nav>
  </header>

  <main class="card" role="main">
    <h2>Welcome</h2>
    <p>Welcome to the Foobar Corp internal homepage. Use the form below to send a quick message.</p>

    <?php if ($flash): ?>
      <div class="flash"><?= htmlspecialchars($flash, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="">
      <label for="name">Name</label>
      <input id="name" name="name" type="text" maxlength="100" />

      <label for="message">Message</label>
      <textarea id="message" name="message" rows="4" maxlength="1000"></textarea>

      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
      <button type="submit">Send</button>
    </form>
  </main>
</body>
</html>