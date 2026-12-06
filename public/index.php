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
    <link rel="stylesheet" href="assets/index-layout.css">
</head>
<body>

<header class="topbar">
    <a class="brand" href="index.php">
        <span class="brand-mark">N</span>
        <span>Painel <strong>Nio</strong></span>
    </a>
    <nav class="topnav">
        <a href="gestao/painel.php">Gestão</a>
        <form action="gestao/painel.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="logout">
            <button class="nav-button" type="submit">Sair</button>
        </form>
    </nav>
</header>

<main class="page-wrap">
    <div class="hero-outer">

        <!-- Card background -->
        <div class="hero-bg"></div>

        <!-- Decorative grafismo SVG -->
        <svg class="hero-grafismo" viewBox="0 0 633 503" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
            <defs>
                <linearGradient id="gMain" x1="0" y1="0.25" x2="1" y2="0.05">
                    <stop offset="0%"   stop-color="#39FF00" stop-opacity="0"/>
                    <stop offset="30%"  stop-color="#39FF00" stop-opacity="0.04"/>
                    <stop offset="55%"  stop-color="#39FF00" stop-opacity="0.22"/>
                    <stop offset="78%"  stop-color="#39FF00" stop-opacity="0.62"/>
                    <stop offset="100%" stop-color="#39FF00" stop-opacity="0.97"/>
                </linearGradient>
                <filter id="glow" x="-40%" y="-40%" width="180%" height="180%">
                    <feGaussianBlur stdDeviation="10"/>
                </filter>
            </defs>
            <path d="M 608.9 8.2 L 578.8 0.0 L 552.6 11.4 L 444.2 132.8 L 351.7 253.9 L 372.6 145.3 L 398.7 70.5 L 393.5 42.0 L 374.8 23.2 L 356.5 17.9 L 334.3 22.1 L 223.2 97.7 L 237.2 55.3 L 234.1 30.4 L 213.6 7.4 L 183.4 2.8 L 149.4 15.6 L 108.3 39.7 L 45.6 98.4 L 78.8 130.6 L 98.1 182.4 L 115.3 158.9 L 98.0 272.5 L 107.6 296.3 L 128.3 311.4 L 152.5 313.1 L 173.7 302.3 L 215.7 234.9 L 271.8 177.9 L 253.1 297.3 L 237.7 447.7 L 241.2 472.4 L 257.8 493.8 L 275.2 501.9 L 295.2 502.6 L 313.1 495.5 L 326.1 483.1 L 375.2 387.0 L 440.8 287.3 L 523.7 181.3 L 621.9 70.9 L 627.6 37.1 L 621.1 21.0 Z"
                  fill="url(#gMain)" filter="url(#glow)" opacity="0.5"/>
            <path d="M 608.9 8.2 L 578.8 0.0 L 552.6 11.4 L 444.2 132.8 L 351.7 253.9 L 372.6 145.3 L 398.7 70.5 L 393.5 42.0 L 374.8 23.2 L 356.5 17.9 L 334.3 22.1 L 223.2 97.7 L 237.2 55.3 L 234.1 30.4 L 213.6 7.4 L 183.4 2.8 L 149.4 15.6 L 108.3 39.7 L 45.6 98.4 L 78.8 130.6 L 98.1 182.4 L 115.3 158.9 L 98.0 272.5 L 107.6 296.3 L 128.3 311.4 L 152.5 313.1 L 173.7 302.3 L 215.7 234.9 L 271.8 177.9 L 253.1 297.3 L 237.7 447.7 L 241.2 472.4 L 257.8 493.8 L 275.2 501.9 L 295.2 502.6 L 313.1 495.5 L 326.1 483.1 L 375.2 387.0 L 440.8 287.3 L 523.7 181.3 L 621.9 70.9 L 627.6 37.1 L 621.1 21.0 Z"
                  fill="url(#gMain)"/>
        </svg>

        <!-- Content grid -->
        <div class="hero-grid">

            <!-- LEFT: copy + form -->
            <div class="hero-copy-col">
                <h1>consulte suas dívidas</h1>
                <p>Verifique se o CPF possui contas atrasadas, confira o histórico e negocie o pagamento.</p>

                <form id="consulta-form" class="query-form" method="post" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                    <!-- CPF + submit -->
                    <div class="cpf-row">
                        <div class="cpf-label-wrap">
                            <span class="cpf-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="4" width="18" height="16" rx="2.5"/>
                                    <circle cx="9" cy="10.5" r="2"/>
                                    <path d="M6 16c.5-1.8 1.8-2.6 3-2.6s2.5.8 3 2.6"/>
                                    <path d="M14.5 9h4M14.5 12h4"/>
                                </svg>
                            </span>
                            <input id="cpf" name="cpf" type="text" inputmode="numeric"
                                autocomplete="off" maxlength="11" minlength="11"
                                pattern="[0-9]{11}" placeholder="CPF (somente números)" required>
                        </div>
                        <button id="submit-button" class="button primary" type="submit">
                            Consultar dívidas
                            <span class="btn-arrow">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </div>

                    <!-- Captcha -->
                    <div class="captcha-row">
                        <label for="captcha-answer" class="captcha-label">
                            Verificação: <span id="captcha-question"><?= htmlspecialchars(captcha_question(), ENT_QUOTES, 'UTF-8') ?></span> = ?
                        </label>
                        <input id="captcha-answer" name="captcha_answer" type="text"
                            inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2"
                            autocomplete="off" required placeholder="R.">
                        <div class="captcha-actions">
                            <button id="refresh-captcha" class="button secondary" type="button">↻ Novo desafio</button>
                        </div>
                    </div>

                    <p class="form-hint">A consulta será registrada com o CPF mascarado para auditoria.</p>
                </form>

                <div id="consulta-message" class="notice error" role="status" <?= $consultaError === '' ? 'hidden' : '' ?>>
                    <?= htmlspecialchars($consultaError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            </div>

            <!-- RIGHT: floating cards (desktop) -->
            <div class="hero-cards-col">
                <div class="info-card card-1 float-1">
                    <div class="info-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v10M9.5 9.5c0-1 1-1.8 2.5-1.8s2.5.7 2.5 1.7c0 2.3-5 1.3-5 3.6 0 1 1 1.8 2.5 1.8s2.5-.8 2.5-1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p>Consulte as opções de <strong>descontos</strong> disponíveis</p>
                </div>

                <div class="info-card card-2 float-2">
                    <div class="info-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="6" width="18" height="12" rx="2"/>
                            <path d="M3 10h18" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p>Pague com cartão de crédito em até <strong>12x</strong></p>
                </div>

                <div class="info-card card-3 float-3">
                    <div class="info-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3.2 2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <p>Negocie o pagamento das suas contas em <strong>poucos minutos</strong></p>
                </div>
            </div>

            <!-- Mobile stacked cards -->
            <div class="hero-cards-mobile">
                <div class="mobile-card">
                    <div class="mobile-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v10" stroke-linecap="round"/></svg>
                    </div>
                    <p>Consulte as opções de <strong>descontos</strong> disponíveis</p>
                </div>
                <div class="mobile-card">
                    <div class="mobile-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <p>Negocie o pagamento em <strong>poucos minutos</strong></p>
                </div>
                <div class="mobile-card">
                    <div class="mobile-card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
                    </div>
                    <p>Pague com <strong>cartão de crédito</strong> em até 12x</p>
                </div>
            </div>

        </div><!-- /hero-grid -->
    </div><!-- /hero-outer -->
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
