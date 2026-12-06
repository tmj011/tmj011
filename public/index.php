<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/captcha_service.php';
define('APP_CONSULTA_INTERNAL', true);
require __DIR__ . '/api_consulta.php';
$consultaError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_same_origin() || !app_csrf_valid()) {
        $consultaError = 'Não foi possível validar a solicitação. Atualize a página e tente novamente.';
    } else {
        $captcha = captcha_verify($_POST['captcha_answer'] ?? null);
        $cpf = $_POST['cpf'] ?? '';
        $result = $captcha['ok'] ? consulta_run(is_string($cpf) ? $cpf : '') : $captcha;
        if (isset($result['ref'])) {
            header('Location: /negociar/debtslist?ref=' . $result['ref'], true, 303);
            exit;
        }
        http_response_code((int) $result['status']);
        $consultaError = $result['message'];
    }
}

?><!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Consulta de cliente · Painel Nio</title>
    <link rel="stylesheet" href="assets/app.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* ── Reset base ───────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            background: #ffffff;
            margin: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ── HEADER ───────────────────────────────────────────────── */
        .topbar {
            background: #0e2016;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            border-bottom: none;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #fff;
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -.01em;
        }
        .brand-mark {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #3ecf6b;
            color: #0e2016;
            font-size: 1.1rem;
            font-weight: 900;
            display: grid;
            place-items: center;
        }
        .brand strong { color: #3ecf6b; }
        .topnav {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .topnav a {
            color: rgba(255,255,255,.7);
            text-decoration: none;
            font-size: .875rem;
            font-weight: 600;
            transition: color .15s;
        }
        .topnav a:hover { color: #fff; }
        .nav-button {
            background: transparent;
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 999px;
            padding: 6px 18px;
            color: rgba(255,255,255,.8);
            font-size: .875rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
        }
        .nav-button:hover { background: rgba(255,255,255,.1); }

        /* ── MAIN WRAP ────────────────────────────────────────────── */
        .page-wrap {
            flex: 1;
            padding: 2.5rem 1.5rem;
            max-width: none;
        }
        @media (min-width: 768px) { .page-wrap { padding: 3rem 2rem; } }

        /* ── HERO CARD ────────────────────────────────────────────── */
        .hero-panel {
            background: #cde0c9;
            border-radius: 24px;
            padding: 3rem 2.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            min-height: 200px;
        }
        .hero-copy { max-width: 520px; }
        .hero-copy .eyebrow {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: rgba(21,47,30,.55);
            margin: 0 0 .75rem;
        }
        .hero-copy h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 900;
            line-height: 1.1;
            color: #152f1e;
            margin: 0 0 .75rem;
        }
        .hero-copy p {
            font-size: .95rem;
            color: rgba(21,47,30,.65);
            line-height: 1.6;
            margin: 0;
        }

        /* Hero icon → repurposed as decorative blob area */
        .hero-icon {
            position: absolute;
            right: 0;
            top: 0;
            width: 50%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            display: none;
        }
        @media (min-width: 1024px) { .hero-icon { display: block; } }
        .hero-icon::before {
            content: '';
            position: absolute;
            right: -80px;
            top: -60px;
            width: 460px;
            height: 460px;
            border-radius: 55% 45% 35% 65% / 50% 55% 45% 50%;
            background: #54e07a;
            opacity: .75;
        }
        .hero-icon::after {
            content: '';
            position: absolute;
            right: -20px;
            top: 10px;
            width: 380px;
            height: 380px;
            border-radius: 40% 60% 60% 40% / 55% 40% 60% 45%;
            background: #3ecf6b;
            opacity: .55;
        }

        /* ── QUERY CARD ───────────────────────────────────────────── */
        .content-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            max-width: 560px;
        }
        .section-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .section-heading .eyebrow {
            font-size: .65rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: rgba(21,47,30,.45);
            margin: 0 0 .4rem;
        }
        .section-heading h2 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #152f1e;
            margin: 0;
        }
        .secure-badge {
            font-size: .72rem;
            font-weight: 600;
            color: #3ecf6b;
            white-space: nowrap;
            margin-top: .25rem;
        }

        /* ── FORM ─────────────────────────────────────────────────── */
        .query-form { display: flex; flex-direction: column; gap: 1rem; }
        .query-form label {
            font-size: .8rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .25rem;
            display: block;
        }
        .query-form label .muted { font-weight: 400; color: #9ca3af; }
        .query-form input[type="text"],
        .query-form input[type="number"] {
            width: 100%;
            height: 48px;
            border: 1.5px solid #d1d5db;
            border-radius: 14px;
            padding: 0 1rem;
            font-size: .95rem;
            color: #152f1e;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
            font-family: inherit;
            background: #fff;
        }
        .query-form input[type="text"]:focus {
            border-color: #152f1e;
            box-shadow: 0 0 0 3px rgba(21,47,30,.1);
        }
        .captcha-label {
            font-size: .8rem !important;
            font-weight: 600 !important;
            color: rgba(21,47,30,.65) !important;
        }
        .captcha-actions {
            display: flex;
            gap: .75rem;
            justify-content: flex-end;
            margin-top: .25rem;
        }
        .button {
            height: 44px;
            padding: 0 1.25rem;
            border-radius: 999px;
            font-size: .875rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background .15s, opacity .15s;
        }
        .button.primary {
            background: #152f1e;
            color: #fff;
        }
        .button.primary:hover { background: #1e4229; }
        .button.secondary {
            background: transparent;
            border: 1.5px solid #d1d5db;
            color: #374151;
        }
        .button.secondary:hover { border-color: #9ca3af; }

        .form-hint {
            font-size: .72rem;
            color: #9ca3af;
            margin: 0;
        }

        /* ── NOTICE / ERROR ───────────────────────────────────────── */
        .notice.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 14px;
            padding: .875rem 1.1rem;
            font-size: .875rem;
            font-weight: 500;
            color: #b91c1c;
            margin-top: .5rem;
        }

        /* ── PAGE FOOT ────────────────────────────────────────────── */
        .page-foot {
            font-size: .72rem;
            color: #9ca3af;
            text-align: center;
            margin: 1.5rem 0 0;
        }

        /* ── PROMO DIALOG (max 400px) ─────────────────────────────── */
        .promo-dialog {
            max-width: 400px;
            width: calc(100% - 2rem);
            padding: 0;
            border: none;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0,0,0,.35);
            overflow: hidden;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            margin: 0;
        }
        .promo-dialog::backdrop {
            background: rgba(0,0,0,.55);
            backdrop-filter: blur(4px);
        }
        .promo-dialog img {
            display: block;
            width: 100%;
            height: auto;
        }
        #close-promo {
            position: absolute;
            top: .6rem;
            right: .6rem;
            z-index: 10;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(0,0,0,.45);
            border: none;
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            display: grid;
            place-items: center;
            line-height: 1;
        }
        #close-promo:hover { background: rgba(0,0,0,.65); }
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">N</span><span>Painel <strong>Nio</strong></span></a>
    <nav class="topnav"><a href="gestao/painel.php">Gestão</a><form action="gestao/painel.php" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="logout"><button class="nav-button" type="submit">Sair</button></form></nav>
</header>
<main class="page-wrap">
    <section class="hero-panel">
        <div class="hero-copy"><p class="eyebrow">CONSULTA SEGURA</p><h1>Encontre informações do cliente</h1><p>Digite o CPF para consultar os dados cadastrais e eventuais débitos.</p></div>
        <div class="hero-icon" aria-hidden="true">↗</div>
    </section>
    <section class="content-card query-card">
        <div class="section-heading"><div><p class="eyebrow">NOVA CONSULTA</p><h2>CPF do cliente</h2></div><span class="secure-badge">● Conexão protegida</span></div>
        <form id="consulta-form" class="query-form" method="post" action="index.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <label for="cpf">CPF <span class="muted">(somente números)</span></label>
            <input id="cpf" name="cpf" inputmode="numeric" autocomplete="off" maxlength="11" minlength="11" pattern="[0-9]{11}" placeholder="00000000000" required>
            <label for="captcha-answer" class="captcha-label">Resolva a conta: <span id="captcha-question"><?= htmlspecialchars(captcha_question(), ENT_QUOTES, 'UTF-8') ?></span> = ?</label>
            <input id="captcha-answer" name="captcha_answer" type="text" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" required>
            <div class="captcha-actions"><button id="refresh-captcha" class="button secondary" type="button">Novo desafio</button><button id="submit-button" class="button primary" type="submit">Consultar <span aria-hidden="true">→</span></button></div>
            <p class="form-hint">A consulta será registrada com o CPF mascarado para auditoria.</p>
        </form>
        <div id="consulta-message" class="notice error" role="status" <?= $consultaError === '' ? 'hidden' : '' ?>><?= htmlspecialchars($consultaError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    </section>
    <p class="page-foot">Acesso restrito · Cada consulta fica registrada para auditoria.</p>
</main>
<?php
$promo = null;
try { $promo = app_db()->query('SELECT filename, title, link_url FROM promos WHERE id = 1 AND active = 1')->fetch() ?: null; } catch (Throwable $exception) { }
if (is_array($promo) && preg_match('/^[a-f0-9]{32}\.(?:png|jpg|webp)$/', (string) $promo['filename'])):
?>
<dialog id="promo-dialog" class="promo-dialog" data-promo="<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>">
    <button id="close-promo" type="button" aria-label="Fechar propaganda">×</button>
    <?php if ($promo['link_url'] !== ''): ?><a href="<?= htmlspecialchars((string) $promo['link_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
    <img src="/uploads/<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $promo['title'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($promo['link_url'] !== ''): ?></a><?php endif; ?>
</dialog>
<?php endif; ?>
<script src="assets/promo.js" defer></script>
<script src="assets/consulta.js" defer></script>
</body>
</html>
