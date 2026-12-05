<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/pix.php';
$ref = $_GET['ref'] ?? '';
$session = is_string($ref) ? pix_session(app_db(), $ref) : null;
if ($session === null) { http_response_code(404); }
$debts = $session === null ? [] : pix_debts($session);
$settings = $session === null ? [] : pix_settings(app_db());
function debt_escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function debt_due_date(string $value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));
    return $date && $date->format('Y-m-d') === substr($value, 0, 10) ? $date->format('d/m/Y') : ($value !== '' ? $value : 'Não informado');
}
$partner = 'Quite Já — Parceria comercial Nio — CNPJ 06.145.272/0001-66';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= debt_escape(app_csrf_token()) ?>">
<title>Negociar contas · Quite Já</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        forest: { DEFAULT: '#152f1e', dark: '#0e2016', mid: '#1e4229' },
        lime:   '#3ecf6b',
        cream:  '#f5f1ea',
      },
      fontFamily: { sans: ['Inter','ui-sans-serif','system-ui','sans-serif'] }
    }
  }
};
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
  /* active nav underline */
  .nav-active { position:relative; font-weight:700; color:#152f1e; }
  .nav-active::after { content:''; position:absolute; bottom:-1px; left:0; right:0; height:2px; background:#152f1e; border-radius:2px 2px 0 0; }
  /* PIX badge clip */
  .pix-badge { border-radius:0 12px 0 10px; }
  /* modal backdrop */
  dialog::backdrop { background:rgba(0,0,0,.55); backdrop-filter:blur(4px); }
</style>
</head>
<body class="flex min-h-screen flex-col bg-cream font-sans text-gray-900 antialiased">

<!-- ═══ HEADER ═══════════════════════════════════════════════════════ -->
<header class="bg-forest-dark">
  <div class="mx-auto flex h-[72px] max-w-5xl items-center justify-between px-5 lg:px-6">

    <!-- Brand -->
    <a href="/index.php" class="flex items-center gap-2.5">
      <!-- Simple SVG logo mark (generic signal/wifi-like, neutral) -->
      <svg width="36" height="28" viewBox="0 0 36 28" fill="none" xmlns="http://www.w3.org/2000/svg">
        <ellipse cx="18" cy="14" rx="17" ry="13" fill="#ffffff" fill-opacity=".08" rx="17"/>
        <path d="M4 18c3.8-6.2 9.4-10 14-10s10.2 3.8 14 10" stroke="#3ecf6b" stroke-width="2.5" stroke-linecap="round" fill="none"/>
        <path d="M8.5 21c2.6-4.2 6-6.5 9.5-6.5s6.9 2.3 9.5 6.5" stroke="#3ecf6b" stroke-width="2.5" stroke-linecap="round" fill="none"/>
        <circle cx="18" cy="24" r="2.5" fill="#3ecf6b"/>
      </svg>
      <span class="text-[1.1rem] font-bold tracking-tight text-white">Quite <span class="text-lime">Já</span></span>
    </a>

    <!-- Right side -->
    <div class="flex items-center gap-4">
      <?php if ($session !== null): ?>
      <span class="hidden text-sm font-medium text-white/70 sm:block">
        <?= debt_escape((string) $session['client_name']) ?>
      </span>
      <?php endif; ?>
      <a href="/index.php"
         class="text-sm font-semibold text-lime transition hover:opacity-80">
        Nova consulta
      </a>
    </div>

  </div>
</header>

<!-- ═══ SUB-NAV ══════════════════════════════════════════════════════ -->
<nav class="border-b border-gray-200 bg-white">
  <div class="mx-auto flex h-12 max-w-5xl items-stretch gap-7 px-5 text-[15px] text-gray-500 lg:px-6">
    <a href="#" class="nav-active flex items-center">Dívidas</a>
    <a href="#" class="flex items-center transition hover:text-forest">Histórico</a>
    <a href="#ajuda" class="flex items-center transition hover:text-forest">Ajuda</a>
  </div>
</nav>

<!-- ═══ MAIN ══════════════════════════════════════════════════════════ -->
<main class="mx-auto w-full max-w-5xl flex-1 px-5 py-10 lg:px-6 lg:py-14">

  <?php if ($session === null): ?>
  <!-- ── Sessão expirada ──────────────────────────────────────────── -->
  <div class="mx-auto max-w-xl rounded-2xl bg-white p-10 text-center shadow-sm">
    <p class="mb-3 text-4xl">⏳</p>
    <h1 class="text-2xl font-bold text-forest">Consulta expirada ou não encontrada</h1>
    <p class="mt-3 text-gray-500">O link vale por 15 minutos e funciona apenas no navegador em que a consulta foi realizada.</p>
    <a href="/index.php"
       class="mt-8 inline-flex h-12 items-center justify-center rounded-full bg-forest px-8 font-semibold text-white transition hover:bg-forest-mid">
      Consultar novamente
    </a>
  </div>

  <?php else: ?>
  <!-- ── Heading ──────────────────────────────────────────────────── -->
  <div class="mb-8">
    <h1 class="text-3xl font-black leading-tight text-gray-900 sm:text-4xl">
      <?= count($debts) === 0
          ? 'Ainda não há negociações em andamento'
          : 'Suas dívidas pendentes' ?>
    </h1>
    <p class="mt-3 text-gray-600">
      O CPF <strong><?= debt_escape((string) $session['cpf_masked']) ?></strong>
      <?php if (count($debts) === 0): ?>
        tem 1 produto com dívidas pendentes. Pra acessar as negociações, faça acordo das dívidas abaixo.
      <?php else: ?>
        tem <?= count($debts) ?> <?= count($debts) === 1 ? 'conta pendente' : 'contas pendentes' ?>.
        Escolha uma conta para pagar com Pix.
      <?php endif; ?>
    </p>
  </div>

  <!-- ── Debt cards ───────────────────────────────────────────────── -->
  <div class="flex flex-col gap-5 max-w-3xl">
  <?php foreach ($debts as $debt):
    $amount = $debt['amount'];
    [$pct, $final] = $amount === null ? [0, null] : pix_discount((int) $amount, $settings);
    $detailsId = 'details-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $debt['id']);
  ?>
  <article class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

    <!-- Badge: PAGUE COM PIX -->
    <span class="pix-badge absolute right-0 top-0 inline-flex items-center gap-1.5 bg-forest-dark px-4 py-[7px] text-[11px] font-bold uppercase tracking-widest text-amber-400">
      <!-- payment card icon -->
      <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <rect x="2" y="5" width="20" height="14" rx="2"/>
        <path d="M2 10h20"/>
      </svg>
      Pague com Pix
    </span>

    <!-- Card body -->
    <div class="flex flex-col gap-5 p-6 pt-14 sm:flex-row sm:items-center sm:justify-between sm:p-7 sm:pt-14">

      <!-- Left: product info -->
      <div class="flex items-start gap-3">
        <!-- Signal icon -->
        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-forest/10">
          <svg class="h-5 w-5 text-forest" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z"/>
          </svg>
        </div>
        <div>
          <h2 class="text-base font-bold uppercase tracking-wide text-gray-900">
            <?= debt_escape((string) $debt['product']) ?>
          </h2>
          <p class="mt-0.5 text-sm text-gray-500">
            Contrato: <?= debt_escape((string) $debt['id']) ?>
          </p>
          <?php if ($debt['due_date'] !== ''): ?>
          <p class="mt-0.5 text-xs text-gray-400">
            Venc. <?= debt_escape(debt_due_date((string) $debt['due_date'])) ?>
          </p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: amount + CTA -->
      <div class="flex flex-col items-start gap-3 sm:items-end">
        <?php if ($amount === null): ?>
          <p class="text-sm text-gray-500">Valor da dívida: <strong class="text-gray-900">a informar</strong></p>
        <?php else: ?>
          <?php if ($pct > 0): ?>
          <div class="flex items-center gap-2">
            <del class="text-sm text-gray-400"><?= debt_escape(pix_money((int) $amount)) ?></del>
            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700"><?= $pct ?>% desc.</span>
          </div>
          <?php endif; ?>
          <p class="text-sm text-gray-500">
            Valor da dívida:
            <strong class="ml-1 text-xl font-bold text-gray-900">
              <?= debt_escape(pix_money((int) $final)) ?>
            </strong>
          </p>
        <?php endif; ?>

        <button type="button"
          class="pay-button inline-flex h-12 w-full items-center justify-center rounded-full border-2 border-forest px-8 text-sm font-bold text-forest transition hover:bg-forest hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-forest/20 disabled:cursor-not-allowed disabled:border-gray-300 disabled:text-gray-400 disabled:hover:bg-transparent sm:w-52"
          <?= $final === 0 ? 'disabled title="Desconto integral: não há valor para Pix; contate Quite Já"' : '' ?>
          data-debt-id="<?= debt_escape((string) $debt['id']) ?>"
          data-custom="<?= $amount === null ? '1' : '0' ?>">
          Pagar contas
        </button>
      </div>
    </div>

    <!-- Ver detalhes -->
    <details class="group border-t border-gray-100">
      <summary class="flex cursor-pointer list-none items-center gap-1 px-6 py-3.5 text-sm font-semibold text-forest [&::-webkit-details-marker]:hidden sm:px-7">
        Ver detalhes
        <svg class="h-4 w-4 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
        </svg>
      </summary>
      <dl id="<?= debt_escape($detailsId) ?>" class="grid gap-3 px-6 pb-5 text-sm sm:grid-cols-2 sm:px-7">
        <div><dt class="text-gray-400">Identificação</dt><dd class="font-medium"><?= debt_escape((string) $debt['id']) ?></dd></div>
        <div><dt class="text-gray-400">Vencimento</dt><dd class="font-medium"><?= debt_escape(debt_due_date((string) $debt['due_date'])) ?></dd></div>
        <div class="sm:col-span-2"><dt class="text-gray-400">Recebedora do Pix</dt><dd class="font-medium"><?= debt_escape($partner) ?></dd></div>
      </dl>
    </details>

  </article>
  <?php endforeach; ?>
  </div>

  <!-- ── Pix modal (IDs unchanged — negociar.js depends on them) ──── -->
  <dialog id="pix-modal" aria-label="Pagamento Pix"
    class="w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 shadow-2xl">
    <div class="relative max-h-[90vh] overflow-y-auto p-6 sm:p-8">

      <button id="close-pix" type="button" aria-label="Fechar"
        class="absolute right-4 top-4 grid h-9 w-9 place-items-center rounded-full text-xl text-gray-400 transition hover:bg-gray-100">×</button>

      <p class="text-xs font-bold uppercase tracking-widest text-forest">Pagamento com Pix</p>
      <h2 class="mt-1 text-xl font-extrabold text-gray-900">Pague sua conta</h2>

      <div role="note" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-800">
        <strong class="block font-semibold"><?= debt_escape($partner) ?></strong>
        Recebedora do Pix: Quite Já. Confira os dados no aplicativo do seu banco antes de confirmar.
      </div>

      <label id="custom-field" hidden class="mt-5 block text-sm font-medium text-gray-700">
        Valor (R$)
        <input id="custom-amount" type="text" inputmode="decimal"
          placeholder="Ex.: 150,00" maxlength="15"
          class="mt-1.5 block h-11 w-full rounded-xl border border-gray-300 px-4 text-base outline-none transition focus:border-forest focus:ring-2 focus:ring-forest/20">
      </label>

      <button id="generate-pix" type="button"
        class="mt-5 inline-flex h-12 w-full items-center justify-center rounded-full bg-forest font-semibold text-white transition hover:bg-forest-mid disabled:opacity-60">
        Gerar Pix
      </button>

      <p id="pix-message" role="status" hidden
        class="mt-4 rounded-xl bg-gray-100 p-3 text-sm text-gray-700"></p>

      <div id="pix-result" hidden class="mt-5 space-y-4">
        <div class="flex justify-center rounded-xl border border-gray-200 bg-white p-4">
          <img id="pix-qr" alt="Código QR do Pix" class="h-52 w-52">
        </div>
        <div class="grid grid-cols-2 gap-3 text-sm">
          <p class="rounded-xl bg-gray-50 p-3">
            <span class="block text-gray-400">Valor</span>
            <strong id="pix-amount" class="text-lg text-gray-900"></strong>
          </p>
          <p class="rounded-xl bg-gray-50 p-3">
            <span class="block text-gray-400">Identificador</span>
            <span id="pix-txid" class="break-all font-mono text-xs"></span>
          </p>
        </div>
        <label class="block text-sm font-medium text-gray-700">
          Código Pix copia e cola
          <textarea id="pix-copy" readonly rows="4"
            class="mt-1.5 block w-full resize-none rounded-xl border border-gray-200 bg-gray-50 p-3 font-mono text-xs text-gray-700"></textarea>
        </label>
        <button id="copy-pix" type="button"
          class="inline-flex h-12 w-full items-center justify-center rounded-full border-2 border-forest font-semibold text-forest transition hover:bg-gray-50">
          Copiar código
        </button>
        <p class="text-center text-xs text-gray-400">
          O pagamento não é confirmado automaticamente. Verifique a recebedora antes de pagar.
        </p>
      </div>

    </div>
  </dialog>

  <?php endif; ?>
</main>

<!-- ═══ FOOTER ════════════════════════════════════════════════════════ -->
<footer id="ajuda" class="bg-gray-900">
  <div class="mx-auto max-w-5xl px-5 py-8 lg:px-6">

    <div class="flex flex-wrap items-center gap-3">
      <a href="https://wa.me/" target="_blank" rel="noopener"
         class="inline-flex h-10 items-center gap-2 rounded-full bg-lime px-5 text-sm font-bold text-forest transition hover:opacity-90">
        <!-- WhatsApp icon -->
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
        </svg>
        Atendimento por WhatsApp
      </a>
      <a href="#ajuda"
         class="inline-flex h-10 items-center rounded-full border border-white/20 px-5 text-sm font-semibold text-white/80 transition hover:bg-white/10">
        Ajuda
      </a>
    </div>

    <div class="mt-8 flex items-center justify-between gap-4 border-t border-white/10 pt-6">
      <p class="text-xs text-white/40"><?= debt_escape($partner) ?></p>
      <a href="#" aria-label="Voltar ao topo"
         class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white/10 text-white/60 transition hover:bg-white/20">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7 7-7 7 7"/>
        </svg>
      </a>
    </div>

  </div>
</footer>

<script src="/assets/negociar.js" defer></script>
</body>
</html>
