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
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .float-1 { animation: float1 6s ease-in-out infinite; }
        .float-2 { animation: float2 7s ease-in-out infinite; }
        .float-3 { animation: float3 5.5s ease-in-out infinite; }
        @keyframes float1 { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
        @keyframes float2 { 0%,100%{transform:translateY(0)} 50%{transform:translateY(10px)} }
        @keyframes float3 { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }
        /* promo dialog */
        #promo-dialog { max-width:400px; width:calc(100% - 2rem); padding:0; border:none; border-radius:16px; box-shadow:0 25px 60px rgba(0,0,0,.35); overflow:hidden; }
        #promo-dialog::backdrop { background:rgba(0,0,0,.55); backdrop-filter:blur(4px); }
        #promo-dialog img { display:block; width:100%; height:auto; }
        #close-promo { position:absolute; top:.6rem; right:.6rem; z-index:10; width:30px; height:30px; border-radius:50%; background:rgba(0,0,0,.45); border:none; color:#fff; font-size:1.1rem; font-weight:700; cursor:pointer; display:grid; place-items:center; line-height:1; }
        #close-promo:hover { background:rgba(0,0,0,.65); }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-white">

<!-- HEADER (original structure preserved, restyled) -->
<header class="topbar bg-[#0e2016] flex items-center justify-between px-6 md:px-10" style="height:68px;min-height:68px;">
    <a class="brand flex items-center gap-2.5 no-underline" href="index.php">
        <span class="brand-mark flex items-center justify-center rounded-xl bg-[#3ecf6b] text-[#0e2016] font-black text-lg" style="width:36px;height:36px;">N</span>
        <span class="text-white font-bold text-[1rem] tracking-tight">Painel <strong class="text-[#3ecf6b]">Nio</strong></span>
    </a>
    <nav class="topnav flex items-center gap-5">
        <a href="gestao/painel.php" class="text-white/70 text-sm font-semibold no-underline hover:text-white transition-colors">Gestão</a>
        <form action="gestao/painel.php" method="post" style="margin:0">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="logout">
            <button class="nav-button text-sm font-semibold text-white/80 bg-transparent border border-white/25 rounded-full px-4 py-1.5 cursor-pointer hover:bg-white/10 transition-colors" type="submit">Sair</button>
        </form>
    </nav>
</header>

<!-- MAIN: hero card matching the artifact layout -->
<main class="page-wrap flex-1 flex items-center justify-center p-6 md:p-10">

    <!-- Outer wrapper — no overflow-hidden so SVG bleeds past rounded edge -->
    <div class="relative w-full max-w-6xl">

        <!-- Card background -->
        <div class="absolute inset-0 rounded-[32px] bg-[#e2e8dc]"></div>

        <!-- Decorative grafismo SVG (right side) -->
        <svg class="pointer-events-none absolute right-[-5%] top-[30px] h-[94%] z-[1]"
             style="aspect-ratio:633/503"
             viewBox="0 0 633 503" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">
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
        <div class="relative z-10 grid grid-cols-1 md:grid-cols-2 gap-10 px-8 py-10 md:px-16 md:py-12">

            <!-- LEFT: copy + form -->
            <div class="flex flex-col justify-center max-w-lg">
                <h1 class="text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold text-[#15291b] leading-tight">
                    consulte suas dívidas
                </h1>
                <p class="mt-4 text-[#15291b]/70 text-base md:text-lg leading-relaxed max-w-sm">
                    Verifique se o CPF possui contas atrasadas, confira o histórico e negocie o pagamento.
                </p>

                <!-- FORM: original IDs/names 100% preserved -->
                <form id="consulta-form" class="query-form mt-8 flex flex-col gap-3" method="post" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                    <!-- CPF + submit row -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <label class="relative flex-1" for="cpf">
                            <span class="absolute inset-y-0 left-4 flex items-center text-[#15291b]/40 pointer-events-none">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="4" width="18" height="16" rx="2.5"/>
                                    <circle cx="9" cy="10.5" r="2"/>
                                    <path d="M6 16c.5-1.8 1.8-2.6 3-2.6s2.5.8 3 2.6"/>
                                    <path d="M14.5 9h4M14.5 12h4"/>
                                </svg>
                            </span>
                            <input id="cpf" name="cpf" type="text" inputmode="numeric"
                                autocomplete="off" maxlength="11" minlength="11"
                                pattern="[0-9]{11}" placeholder="CPF (somente números)" required
                                class="w-full h-14 rounded-full bg-white pl-12 pr-4 text-[#15291b] placeholder-[#15291b]/40 shadow-sm outline-none ring-1 ring-black/5 focus:ring-2 focus:ring-[#22c55e]/60">
                        </label>

                        <button id="submit-button" type="submit"
                            class="button primary h-14 flex items-center justify-center gap-2 rounded-full bg-[#2fae4a] px-7 font-semibold text-white shadow-md shadow-[#2fae4a]/30 transition hover:bg-[#279a40] active:scale-[0.98] whitespace-nowrap">
                            Consultar dívidas
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/20">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </div>

                    <!-- Captcha row (compact) -->
                    <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-white/50 px-4 py-3 text-sm">
                        <label for="captcha-answer" class="captcha-label text-[#15291b]/65 font-medium m-0">
                            Verificação: <span id="captcha-question" class="font-bold text-[#15291b]"><?= htmlspecialchars(captcha_question(), ENT_QUOTES, 'UTF-8') ?></span> = ?
                        </label>
                        <input id="captcha-answer" name="captcha_answer" type="text"
                            inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2"
                            autocomplete="off" required placeholder="R."
                            class="h-9 w-14 rounded-xl border border-[#15291b]/15 bg-white px-2 text-center text-sm font-bold text-[#15291b] outline-none focus:ring-2 focus:ring-[#22c55e]/50">
                        <div class="captcha-actions">
                            <button id="refresh-captcha" type="button"
                                class="button secondary rounded-xl border border-[#15291b]/15 bg-white/70 px-3 py-1.5 text-xs font-semibold text-[#15291b]/60 hover:border-[#15291b]/30 transition-colors">
                                ↻ Novo desafio
                            </button>
                        </div>
                    </div>

                    <p class="form-hint text-xs text-[#15291b]/40">A consulta será registrada com o CPF mascarado para auditoria.</p>
                </form>

                <!-- Error message -->
                <div id="consulta-message" class="notice error mt-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="status" <?= $consultaError === '' ? 'hidden' : '' ?>>
                    <?= htmlspecialchars($consultaError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            </div>

            <!-- RIGHT: floating glassmorphism cards (desktop) -->
            <div class="relative hidden md:block min-h-[280px]">

                <!-- Card 1: descontos -->
                <div class="float-1 absolute left-0 top-0 z-10 w-56 rounded-2xl bg-white/25 backdrop-blur-xl p-4 shadow-xl shadow-black/10 ring-1 ring-white/50 border border-white/40">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/30 backdrop-blur-md text-[#15291b] ring-1 ring-white/50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v10M9.5 9.5c0-1 1-1.8 2.5-1.8s2.5.7 2.5 1.7c0 2.3-5 1.3-5 3.6 0 1 1 1.8 2.5 1.8s2.5-.8 2.5-1.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm text-[#15291b] drop-shadow-sm">
                        Consulte as opções de <span class="font-semibold">descontos</span> disponíveis
                    </p>
                </div>

                <!-- Card 2: cartão -->
                <div class="float-2 absolute left-12 top-[13rem] z-20 w-56 rounded-2xl bg-white/30 backdrop-blur-xl p-4 shadow-xl shadow-black/10 ring-1 ring-white/50 border border-white/40">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/30 backdrop-blur-md text-[#15291b] ring-1 ring-white/50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="6" width="18" height="12" rx="2"/>
                            <path d="M3 10h18" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm text-[#15291b] drop-shadow-sm">
                        Pague com cartão de crédito em até 12x
                    </p>
                </div>

                <!-- Card 3: negocie -->
                <div class="float-3 absolute right-[-10px] top-16 z-30 w-60 rounded-2xl bg-white/30 backdrop-blur-xl p-4 shadow-2xl shadow-black/10 ring-1 ring-white/50 border border-white/40">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/30 backdrop-blur-md text-[#15291b] ring-1 ring-white/50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3.2 2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm text-[#15291b] drop-shadow-sm">
                        Negocie o pagamento das suas contas em poucos minutos
                    </p>
                </div>
            </div>

            <!-- Mobile: stacked cards -->
            <div class="grid grid-cols-1 gap-3 md:hidden">
                <div class="rounded-2xl bg-white/30 backdrop-blur-xl p-4 shadow ring-1 ring-white/50 border border-white/40 flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/30 ring-1 ring-white/50 text-[#15291b]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v10" stroke-linecap="round"/></svg>
                    </div>
                    <p class="text-sm text-[#15291b]">Consulte as opções de <span class="font-semibold">descontos</span> disponíveis</p>
                </div>
                <div class="rounded-2xl bg-white/30 backdrop-blur-xl p-4 shadow ring-1 ring-white/50 border border-white/40 flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/30 ring-1 ring-white/50 text-[#15291b]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <p class="text-sm text-[#15291b]">Negocie o pagamento das suas contas em poucos minutos</p>
                </div>
                <div class="rounded-2xl bg-white/30 backdrop-blur-xl p-4 shadow ring-1 ring-white/50 border border-white/40 flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/30 ring-1 ring-white/50 text-[#15291b]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
                    </div>
                    <p class="text-sm text-[#15291b]">Pague com cartão de crédito em até 12x</p>
                </div>
            </div>

        </div><!-- /content grid -->
    </div><!-- /outer wrapper -->
</main>

<?php
$promo = null;
try { $promo = app_db()->query('SELECT filename, title, link_url FROM promos WHERE id = 1 AND active = 1')->fetch() ?: null; } catch (Throwable $exception) { }
if (is_array($promo) && preg_match('/^[a-f0-9]{32}\.(?:png|jpg|webp)$/', (string) $promo['filename'])):
?>
<dialog id="promo-dialog" class="promo-dialog" data-promo="<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>" style="position:fixed;">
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
