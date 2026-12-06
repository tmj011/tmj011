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
    <script>
    tailwind.config = {
      theme: { extend: {
        colors: {
          forest: { DEFAULT:'#152f1e', dark:'#0e2016', mid:'#1e4229' },
          sage: '#cde0c9',
          lime: '#3ecf6b',
        },
        fontFamily: { sans:['Inter','ui-sans-serif','system-ui','sans-serif'] }
      }}
    };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
      /* Keep original classes working for JS hooks */
      body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
      #promo-dialog::backdrop { background: rgba(0,0,0,.55); backdrop-filter: blur(4px); }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-white antialiased">

<!-- HEADER -->
<header class="topbar bg-[#0e2016]" style="display:flex;align-items:center;justify-content:space-between;padding:0 2rem;height:72px;">
    <a class="brand flex items-center gap-2.5 no-underline" href="index.php">
        <span class="brand-mark grid h-9 w-9 place-items-center rounded-lg bg-[#3ecf6b] text-lg font-black text-[#152f1e]">N</span>
        <span class="text-[1.05rem] font-bold text-white tracking-tight">Painel <strong class="text-[#3ecf6b]">Nio</strong></span>
    </a>
    <nav class="topnav flex items-center gap-5 text-sm font-semibold">
        <a href="gestao/painel.php" class="text-white/70 no-underline transition hover:text-white">Gestão</a>
        <form action="gestao/painel.php" method="post" style="margin:0">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="logout">
            <button class="nav-button rounded-full border border-white/25 px-4 py-1.5 text-white/80 bg-transparent cursor-pointer transition hover:bg-white/10" type="submit">Sair</button>
        </form>
    </nav>
</header>

<!-- MAIN -->
<main class="page-wrap flex-1 px-4 py-10 sm:px-6 lg:px-8">
  <div class="mx-auto max-w-6xl">

    <!-- Hero card -->
    <div class="relative overflow-hidden rounded-3xl bg-sage px-8 py-12 sm:px-12 sm:py-14 lg:min-h-[400px]">

      <!-- Left column -->
      <div class="relative z-10 max-w-lg">

        <!-- hero-panel equivalent -->
        <section class="hero-panel mb-0">
          <div class="hero-copy">
            <p class="eyebrow text-xs font-bold uppercase tracking-widest text-forest/60 mb-2">CONSULTA SEGURA</p>
            <h1 class="text-4xl font-black leading-tight text-forest sm:text-5xl mb-3">Consulte as<br>dívidas do cliente</h1>
            <p class="text-base text-forest/70 leading-relaxed">Digite o CPF para consultar os dados cadastrais e eventuais débitos.</p>
          </div>
        </section>

        <!-- query-card equivalent -->
        <section class="content-card query-card mt-8 bg-transparent shadow-none p-0 border-0">

          <form id="consulta-form" class="query-form space-y-4" method="post" action="index.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <!-- CPF row -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-stretch">
              <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-forest/40">
                  <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                </span>
                <label for="cpf" class="sr-only">CPF (somente números)</label>
                <input id="cpf" name="cpf" inputmode="numeric" autocomplete="off"
                    maxlength="11" minlength="11" pattern="[0-9]{11}"
                    placeholder="CPF ou CNPJ" required
                    class="h-14 w-full rounded-2xl border-0 bg-white pl-12 pr-4 text-base text-forest shadow-sm outline-none placeholder:text-forest/40 focus:ring-4 focus:ring-forest/15">
              </div>
              <button id="submit-button" class="button primary inline-flex h-14 items-center justify-center gap-2 rounded-2xl bg-forest px-7 font-bold text-white shadow-sm transition hover:bg-[#1e4229] focus:outline-none focus-visible:ring-4 focus-visible:ring-forest/20 whitespace-nowrap" type="submit">
                Consultar dívidas
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
              </button>
            </div>

            <!-- Captcha row -->
            <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white/60 px-5 py-3.5">
              <label for="captcha-answer" class="captcha-label text-sm font-medium text-forest/70 m-0">
                Verificação: <span id="captcha-question" class="font-bold text-forest"><?= htmlspecialchars(captcha_question(), ENT_QUOTES, 'UTF-8') ?></span> = ?
              </label>
              <input id="captcha-answer" name="captcha_answer" type="text" inputmode="numeric"
                  pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" required
                  placeholder="R." class="h-9 w-16 rounded-xl border border-forest/20 bg-white px-3 text-center text-sm font-bold text-forest outline-none focus:border-forest/40 focus:ring-2 focus:ring-forest/10">
              <div class="captcha-actions flex gap-2">
                <button id="refresh-captcha" class="button secondary rounded-xl border border-forest/20 bg-white px-3 py-1.5 text-xs font-semibold text-forest/60 transition hover:border-forest/40 hover:text-forest" type="button">↻ Novo desafio</button>
              </div>
            </div>

            <p class="form-hint text-xs text-forest/50">A consulta será registrada com o CPF mascarado para auditoria.</p>
          </form>

          <div id="consulta-message" class="notice error mt-4 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-medium text-red-700" role="status" <?= $consultaError === '' ? 'hidden' : '' ?>>
            <?= htmlspecialchars($consultaError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </div>

        </section>

        <p class="page-foot mt-6 text-xs text-forest/40">Acesso restrito · Cada consulta fica registrada para auditoria.</p>
      </div>

      <!-- Right side: blob + floating cards (desktop only) -->
      <div class="pointer-events-none absolute right-0 top-0 hidden h-full w-[50%] lg:block" aria-hidden="true">

        <!-- Blob layers -->
        <div class="absolute right-[-90px] top-[-80px] h-[480px] w-[480px] rounded-[55%_45%_35%_65%/_50%_55%_45%_50%] bg-[#54e07a] opacity-75"></div>
        <div class="absolute right-[-30px] top-[10px] h-[400px] w-[400px] rounded-[40%_60%_60%_40%/_55%_40%_60%_45%] bg-[#3ecf6b] opacity-55"></div>

        <!-- Card 1: Descontos -->
        <div class="pointer-events-auto absolute left-[20px] top-[35px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-[#152f1e]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">Consulte as opções de <strong class="text-gray-900">descontos</strong> disponíveis</p>
        </div>

        <!-- Card 2: Rapidez -->
        <div class="pointer-events-auto absolute right-[25px] top-[85px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-[#152f1e]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">Negocie o pagamento das suas contas em <strong class="text-gray-900">poucos minutos</strong></p>
        </div>

        <!-- Card 3: Pix -->
        <div class="pointer-events-auto absolute left-[55px] bottom-[55px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-[#152f1e]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">Pague com <strong class="text-gray-900">cartão de crédito</strong> em até 12x</p>
        </div>

      </div>
    </div><!-- /hero card -->

  </div>
</main>

<?php
$promo = null;
try { $promo = app_db()->query('SELECT filename, title, link_url FROM promos WHERE id = 1 AND active = 1')->fetch() ?: null; } catch (Throwable $exception) { }
if (is_array($promo) && preg_match('/^[a-f0-9]{32}\.(?:png|jpg|webp)$/', (string) $promo['filename'])):
?>
<dialog id="promo-dialog" class="promo-dialog" data-promo="<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>"
  style="max-width:400px;width:calc(100% - 2rem);padding:0;border:none;border-radius:1rem;box-shadow:0 25px 60px rgba(0,0,0,.3);position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);">
    <button id="close-promo" type="button" aria-label="Fechar propaganda"
      style="position:absolute;top:.75rem;right:.75rem;z-index:10;width:2rem;height:2rem;border-radius:9999px;background:rgba(0,0,0,.45);border:none;color:#fff;font-size:1.25rem;font-weight:700;cursor:pointer;display:grid;place-items:center;line-height:1;">×</button>
    <?php if ($promo['link_url'] !== ''): ?><a href="<?= htmlspecialchars((string) $promo['link_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
    <img src="/uploads/<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $promo['title'], ENT_QUOTES, 'UTF-8') ?>" style="display:block;width:100%;height:auto;border-radius:1rem;">
    <?php if ($promo['link_url'] !== ''): ?></a><?php endif; ?>
</dialog>
<?php endif; ?>
<script src="assets/promo.js" defer></script>
<script src="assets/consulta.js" defer></script>
</body>
</html>
