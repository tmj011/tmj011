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
tailwind.config = { theme: { extend: {
    colors: { brand: { 50:'#eef4ff', 100:'#dbe6ff', 500:'#3b5bdb', 600:'#2f4ac0', 700:'#263c9c', 900:'#111a3f' }, accent: '#ffb547' },
    fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] }
} } };
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-800 antialiased">

<!-- Header -->
<header class="bg-brand-900 text-white">
    <div class="mx-auto flex h-20 max-w-6xl items-center justify-between px-5 lg:px-8">
        <a href="/index.php" class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent text-lg font-extrabold text-brand-900">Q</span>
            <span class="text-xl tracking-tight">Quite <strong class="font-extrabold">Já</strong></span>
        </a>
        <div class="flex items-center gap-4">
            <?php if ($session !== null): ?>
            <div class="hidden text-right sm:block">
                <p class="text-sm font-medium text-white/90"><?= debt_escape((string) $session['client_name']) ?></p>
                <p class="text-xs text-white/60">CPF <?= debt_escape((string) $session['cpf_masked']) ?></p>
            </div>
            <?php endif; ?>
            <a href="/index.php" class="rounded-full border border-white/25 px-4 py-2 text-sm font-semibold text-accent transition hover:bg-white/10">Nova consulta</a>
        </div>
    </div>
</header>

<!-- Sub navigation -->
<nav class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-14 max-w-6xl items-center gap-8 px-5 text-[15px] lg:px-8">
        <a href="#" aria-current="page" class="relative flex h-full items-center font-semibold text-brand-900 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full after:bg-brand-500">Minhas contas</a>
        <a href="/index.php" class="text-slate-500 transition hover:text-brand-900">Nova consulta</a>
        <a href="#ajuda" class="text-slate-500 transition hover:text-brand-900">Ajuda</a>
    </div>
</nav>

<main class="mx-auto w-full max-w-6xl flex-1 px-5 py-10 lg:px-8 lg:py-14">

    <!-- Partner disclosure (always visible) -->
    <div role="note" class="mb-10 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <div class="space-y-1">
            <strong class="block font-semibold"><?= debt_escape($partner) ?></strong>
            <span>A cobrança Pix é realizada pela Quite Já, parceira comercial da Nio. A Nio não é a recebedora deste pagamento.</span>
        </div>
    </div>

    <?php if ($session === null): ?>
    <section class="mx-auto max-w-xl rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-10">
        <div class="mx-auto mb-5 grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-brand-600">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-brand-900 sm:text-3xl">Consulta expirada ou não encontrada</h1>
        <p class="mt-3 text-slate-600">O link vale por 15 minutos e funciona apenas no navegador em que a consulta foi realizada.</p>
        <a href="/index.php" class="mt-8 inline-flex h-12 items-center justify-center rounded-full bg-brand-600 px-8 font-semibold text-white transition hover:bg-brand-700">Consultar novamente</a>
    </section>
    <?php else: ?>

    <!-- Heading -->
    <div class="mb-8 max-w-3xl">
        <h1 class="text-3xl font-extrabold tracking-tight text-brand-900 sm:text-4xl">Confira as dívidas de <?= debt_escape((string) $session['client_name']) ?></h1>
        <p class="mt-3 text-base text-slate-600 sm:text-lg">O CPF <span class="font-medium text-slate-800"><?= debt_escape((string) $session['cpf_masked']) ?></span> tem <?= count($debts) ?> <?= count($debts) === 1 ? 'conta pendente' : 'contas pendentes' ?>. Escolha uma conta para pagar com Pix.</p>
    </div>

    <!-- Debt list -->
    <div class="grid max-w-3xl gap-5">
    <?php foreach ($debts as $debt):
        $amount = $debt['amount'];
        [$pct, $final] = $amount === null ? [0, null] : pix_discount((int) $amount, $settings);
        $detailsId = 'details-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $debt['id']);
    ?>
    <article class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
        <span class="absolute right-0 top-0 inline-flex items-center gap-1.5 rounded-bl-xl bg-brand-900 px-4 py-1.5 text-[11px] font-bold uppercase tracking-wider text-accent">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
            Pague com Pix
        </span>

        <div class="flex flex-col gap-6 p-6 pt-12 sm:flex-row sm:items-start sm:justify-between sm:p-8 sm:pt-14">
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-50 text-brand-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.3 15.7a5 5 0 0 1 7.4 0M5.2 12.6a9.4 9.4 0 0 1 13.6 0M2 9.4a14 14 0 0 1 20 0M12 19h.01"/></svg>
                    </span>
                    <h2 class="truncate text-xl font-bold uppercase tracking-tight text-brand-900"><?= debt_escape((string) $debt['product']) ?></h2>
                </div>
                <p class="mt-2 text-slate-600">Vencimento: <span class="font-medium text-slate-800"><?= debt_escape(debt_due_date((string) $debt['due_date'])) ?></span></p>
            </div>

            <div class="flex shrink-0 flex-col gap-3 sm:items-end sm:text-right">
                <?php if ($amount === null): ?>
                    <p class="text-slate-600">Valor da dívida: <strong class="text-lg text-brand-900">a informar</strong></p>
                <?php else: ?>
                    <?php if ($pct > 0): ?>
                    <div class="flex items-center gap-2 sm:justify-end">
                        <del class="text-sm text-slate-400"><?= debt_escape(pix_money((int) $amount)) ?></del>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700"><?= $pct ?>% de desconto</span>
                    </div>
                    <?php endif; ?>
                    <p class="text-slate-600">Valor da dívida: <strong class="text-2xl font-bold text-brand-900"><?= debt_escape(pix_money((int) $final)) ?></strong></p>
                <?php endif; ?>

                <button type="button"
                    class="pay-button inline-flex h-14 w-full items-center justify-center rounded-full border-2 border-brand-600 px-10 text-lg font-semibold text-brand-700 transition hover:bg-brand-600 hover:text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-100 disabled:cursor-not-allowed disabled:border-slate-300 disabled:text-slate-400 disabled:hover:bg-transparent sm:w-72"
                    <?= $final === 0 ? 'disabled title="Desconto integral: não há valor para Pix; contate Quite Já"' : '' ?>
                    data-debt-id="<?= debt_escape((string) $debt['id']) ?>"
                    data-custom="<?= $amount === null ? '1' : '0' ?>">Pagar contas</button>
            </div>
        </div>

        <details class="group border-t border-slate-100 px-6 sm:px-8">
            <summary class="flex cursor-pointer list-none items-center gap-1.5 py-4 font-semibold text-brand-700 [&::-webkit-details-marker]:hidden">
                Ver detalhes
                <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </summary>
            <dl id="<?= debt_escape($detailsId) ?>" class="grid gap-3 pb-6 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Identificação</dt><dd class="font-medium text-slate-800"><?= debt_escape((string) $debt['id']) ?></dd></div>
                <div><dt class="text-slate-500">Vencimento</dt><dd class="font-medium text-slate-800"><?= debt_escape(debt_due_date((string) $debt['due_date'])) ?></dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Recebedora do Pix</dt><dd class="font-medium text-slate-800"><?= debt_escape($partner) ?></dd></div>
            </dl>
        </details>
    </article>
    <?php endforeach; ?>
    </div>

    <!-- Pix modal (IDs preserved for /assets/negociar.js) -->
    <dialog id="pix-modal" aria-label="Pagamento Pix" class="w-[calc(100%-2rem)] max-w-lg rounded-3xl p-0 shadow-2xl backdrop:bg-brand-900/60 backdrop:backdrop-blur-sm">
        <div class="relative max-h-[90vh] overflow-y-auto p-6 sm:p-8">
            <button id="close-pix" type="button" aria-label="Fechar" class="absolute right-4 top-4 grid h-10 w-10 place-items-center rounded-full text-2xl text-slate-500 transition hover:bg-slate-100">×</button>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600">Pagamento com Pix</p>
            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-brand-900">Pague sua conta</h2>

            <div role="note" class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <strong class="block font-semibold"><?= debt_escape($partner) ?></strong>
                <span>Recebedora do Pix: Quite Já. Confira os dados no aplicativo do seu banco antes de confirmar.</span>
            </div>

            <label id="custom-field" hidden class="mt-5 block text-sm font-medium text-slate-700">Valor (R$)
                <input id="custom-amount" type="text" inputmode="decimal" placeholder="Ex.: 150,00" maxlength="15" class="mt-1.5 block h-12 w-full rounded-xl border border-slate-300 px-4 text-base outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
            </label>

            <button id="generate-pix" type="button" class="mt-5 inline-flex h-12 w-full items-center justify-center rounded-full bg-brand-600 font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60">Gerar Pix</button>
            <p id="pix-message" role="status" hidden class="mt-4 rounded-xl bg-slate-100 p-3 text-sm text-slate-700"></p>

            <div id="pix-result" hidden class="mt-6 space-y-4">
                <div class="flex justify-center rounded-2xl border border-slate-200 bg-white p-4">
                    <img id="pix-qr" alt="Código QR do Pix" class="h-56 w-56">
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <p class="rounded-xl bg-slate-50 p-3"><span class="block text-slate-500">Valor</span><strong id="pix-amount" class="text-lg text-brand-900"></strong></p>
                    <p class="rounded-xl bg-slate-50 p-3"><span class="block text-slate-500">Identificador</span><span id="pix-txid" class="break-all font-mono text-xs"></span></p>
                </div>
                <label class="block text-sm font-medium text-slate-700">Código Pix copia e cola
                    <textarea id="pix-copy" readonly rows="4" class="mt-1.5 block w-full resize-none rounded-xl border border-slate-300 bg-slate-50 p-3 font-mono text-xs text-slate-700"></textarea>
                </label>
                <button id="copy-pix" type="button" class="inline-flex h-12 w-full items-center justify-center rounded-full border-2 border-brand-600 font-semibold text-brand-700 transition hover:bg-brand-50">Copiar código</button>
                <p class="text-center text-xs text-slate-500">O pagamento não é confirmado automaticamente. Verifique a recebedora antes de pagar.</p>
            </div>
        </div>
    </dialog>
    <?php endif; ?>
</main>

<!-- Footer -->
<footer id="ajuda" class="bg-brand-900 text-white/70">
    <div class="mx-auto max-w-6xl px-5 py-10 lg:px-8">
        <div class="flex flex-wrap gap-3">
            <a href="/index.php" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/20">Nova consulta</a>
            <a href="#ajuda" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/20">Ajuda</a>
        </div>
        <div class="mt-8 flex items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs">
            <p><?= debt_escape($partner) ?></p>
            <a href="#" aria-label="Voltar ao topo" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7 7-7 7 7"/></svg>
            </a>
        </div>
    </div>
</footer>

<script src="/assets/negociar.js" defer></script>
</body>
</html>
