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
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        forest: { DEFAULT:'#152f1e', dark:'#0e2016', mid:'#1e4229' },
        sage:   '#cde0c9',
        lime:   '#3ecf6b',
        blob:   '#54e07a',
      },
      fontFamily: { sans:['Inter','ui-sans-serif','system-ui','sans-serif'] }
    }
  }
};
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body class="flex min-h-screen flex-col bg-white font-sans antialiased">

<!-- ═══ HEADER ══════════════════════════════════════════════════════ -->
<header class="bg-forest-dark">
  <div class="mx-auto flex h-[72px] max-w-6xl items-center justify-between px-5 lg:px-8">
    <a href="index.php" class="flex items-center gap-2.5">
      <span class="grid h-9 w-9 place-items-center rounded-lg bg-lime text-lg font-black text-forest">N</span>
      <span class="text-[1.05rem] font-bold text-white tracking-tight">Painel <strong class="text-lime">Nio</strong></span>
    </a>
    <nav class="flex items-center gap-5 text-sm font-semibold">
      <a href="gestao/painel.php" class="text-white/70 transition hover:text-white">Gestão</a>
      <form action="gestao/painel.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="rounded-full border border-white/20 px-4 py-1.5 text-white/80 transition hover:bg-white/10">Sair</button>
      </form>
    </nav>
  </div>
</header>

<!-- ═══ HERO ═════════════════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-10 sm:px-6 lg:px-8">
  <div class="mx-auto max-w-6xl">

    <!-- Hero card -->
    <div class="relative overflow-hidden rounded-3xl bg-sage px-8 py-12 sm:px-12 sm:py-16 lg:min-h-[420px]">

      <!-- Left column: copy + form -->
      <div class="relative z-10 max-w-lg">
        <h1 class="text-4xl font-black leading-tight text-forest sm:text-5xl">
          Consulte as<br>dívidas do cliente
        </h1>
        <p class="mt-4 text-base leading-relaxed text-forest/70">
          Verifique se o CPF possui contas atrasadas, confira o histórico e negocie o pagamento.
        </p>

        <form id="consulta-form" method="post" action="index.php" class="mt-8 space-y-4">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

          <!-- CPF field -->
          <div class="flex gap-3">
            <div class="relative flex-1">
              <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-forest/40">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                </svg>
              </span>
              <input id="cpf" name="cpf" type="text" inputmode="numeric"
                autocomplete="off" maxlength="11" minlength="11"
                pattern="[0-9]{11}" placeholder="CPF (somente números)" required
                class="h-14 w-full rounded-2xl border border-transparent bg-white pl-12 pr-5 text-base text-forest shadow-sm outline-none transition placeholder:text-forest/40 focus:border-forest/30 focus:ring-4 focus:ring-forest/10">
            </div>
            <button id="submit-button" type="submit"
              class="inline-flex h-14 items-center gap-2 rounded-2xl bg-forest px-7 font-bold text-white shadow-sm transition hover:bg-forest-mid focus:outline-none focus-visible:ring-4 focus-visible:ring-forest/20 whitespace-nowrap">
              Consultar dívidas
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
              </svg>
            </button>
          </div>

          <!-- Captcha row -->
          <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white/60 px-5 py-4">
            <span class="text-sm font-medium text-forest/70">
              Verificação: <span id="captcha-question" class="font-bold text-forest"><?= htmlspecialchars(captcha_question(), ENT_QUOTES, 'UTF-8') ?></span> = ?
            </span>
            <input id="captcha-answer" name="captcha_answer" type="text"
              inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2"
              autocomplete="off" placeholder="R." required
              class="h-9 w-16 rounded-xl border border-forest/20 bg-white px-3 text-center text-sm font-bold text-forest outline-none focus:border-forest/40 focus:ring-2 focus:ring-forest/10">
            <button id="refresh-captcha" type="button"
              class="rounded-xl border border-forest/20 bg-white px-3 py-1.5 text-xs font-semibold text-forest/60 transition hover:border-forest/40 hover:text-forest">
              ↻ Novo desafio
            </button>
          </div>

          <!-- Error message -->
          <div id="consulta-message" role="status"
            class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-medium text-red-700"
            <?= $consultaError === '' ? 'hidden' : '' ?>>
            <?= htmlspecialchars($consultaError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </div>

          <p class="text-xs text-forest/50">Acesso restrito · A consulta fica registrada para auditoria.</p>
        </form>
      </div>

      <!-- Right side: green blob + floating feature cards -->
      <div class="pointer-events-none absolute right-0 top-0 hidden h-full w-[52%] lg:block" aria-hidden="true">

        <!-- Blob shape -->
        <div class="absolute right-[-80px] top-[-60px] h-[500px] w-[500px] rounded-[60%_40%_30%_70%/_50%_60%_40%_50%] bg-lime opacity-80 blur-[2px]"></div>
        <div class="absolute right-[-20px] top-[20px] h-[420px] w-[420px] rounded-[40%_60%_60%_40%/_60%_40%_60%_40%] bg-blob opacity-60"></div>

        <!-- Feature cards -->
        <!-- Card 1: Descontos -->
        <div class="pointer-events-auto absolute left-[30px] top-[40px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">
            Consulte as opções de <strong class="text-gray-900">descontos</strong> disponíveis
          </p>
        </div>

        <!-- Card 2: Negociação rápida -->
        <div class="pointer-events-auto absolute right-[30px] top-[90px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">
            Negocie o pagamento das suas contas em <strong class="text-gray-900">poucos minutos</strong>
          </p>
        </div>

        <!-- Card 3: Cartão de crédito -->
        <div class="pointer-events-auto absolute left-[60px] bottom-[60px] w-52 rounded-2xl bg-white p-5 shadow-lg">
          <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl border border-gray-100 bg-gray-50">
            <svg class="h-5 w-5 text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>
            </svg>
          </div>
          <p class="text-sm leading-snug text-gray-600">
            Pague com <strong class="text-gray-900">Pix</strong> de forma rápida e segura
          </p>
        </div>

      </div>
    </div><!-- /hero card -->

  </div>
</main>

<!-- ═══ PROMO DIALOG (max 400px) ════════════════════════════════════ -->
<?php
$promo = null;
try { $promo = app_db()->query('SELECT filename, title, link_url FROM promos WHERE id = 1 AND active = 1')->fetch() ?: null; } catch (Throwable $exception) { }
if (is_array($promo) && preg_match('/^[a-f0-9]{32}\.(?:png|jpg|webp)$/', (string) $promo['filename'])):
?>
<dialog id="promo-dialog" class="promo-dialog w-[calc(100%-2rem)] max-w-[400px] rounded-2xl p-0 shadow-2xl"
  data-promo="<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>"
  style="border:none;">
  <style>
    #promo-dialog::backdrop { background:rgba(0,0,0,.55); backdrop-filter:blur(4px); }
    #promo-dialog img { display:block; width:100%; height:auto; border-radius:0 0 1rem 1rem; }
  </style>
  <div class="relative">
    <button id="close-promo" type="button" aria-label="Fechar propaganda"
      class="absolute right-3 top-3 z-10 grid h-8 w-8 place-items-center rounded-full bg-black/40 text-lg font-bold text-white backdrop-blur-sm transition hover:bg-black/60">×</button>
    <?php if ($promo['link_url'] !== ''): ?>
    <a href="<?= htmlspecialchars((string) $promo['link_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
    <?php endif; ?>
    <img src="/uploads/<?= htmlspecialchars((string) $promo['filename'], ENT_QUOTES, 'UTF-8') ?>"
         alt="<?= htmlspecialchars((string) $promo['title'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($promo['link_url'] !== ''): ?></a><?php endif; ?>
  </div>
</dialog>
<?php endif; ?>

<script src="assets/promo.js" defer></script>
<script src="assets/consulta.js" defer></script>
</body>
</html>
