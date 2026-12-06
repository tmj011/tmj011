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
<link rel="stylesheet" href="assets/negociar-layout.css">
</head>
<body class="negotiation-page">

<!-- ═══ HEADER ═══════════════════════════════════════════════════════ -->
<header class="negotiation-header">
  <div class="negotiation-header-inner">

    <a href="/index.php" class="negotiation-brand">
      <span class="negotiation-brand-mark">Q</span>
      <span>Quite <strong>Já</strong></span>
    </a>

    <nav class="negotiation-nav">
      <?php if ($session !== null): ?>
      <span><?= debt_escape((string) $session['client_name']) ?></span>
      <?php endif; ?>
      <a href="/index.php">Nova consulta</a>
    </nav>

  </div>
</header>

<!-- ═══ MAIN ══════════════════════════════════════════════════════════ -->
<main class="negotiation-main">

  <?php if ($session === null): ?>
  <!-- ── Sessão expirada ──────────────────────────────────────────── -->
  <div class="negotiation-disclosure" style="text-align:center;padding:40px 24px;">
    <p style="font-size:2.5rem;margin:0 0 16px;">⏳</p>
    <p style="font-size:1.25rem;font-weight:750;color:#111827;">Consulta expirada ou não encontrada</p>
    <p style="margin-top:12px;color:#4b5563;">O link vale por 15 minutos e funciona apenas no navegador em que a consulta foi realizada.</p>
    <a href="/index.php" style="display:inline-flex;margin-top:28px;min-height:44px;align-items:center;border-radius:999px;background:#0b3d2e;padding:10px 32px;color:#fff;font-weight:700;">
      Consultar novamente
    </a>
  </div>

  <?php else: ?>
  <!-- ── Intro ────────────────────────────────────────────────────── -->
  <div class="negotiation-intro">
    <p class="intro-eyebrow">QUITE JÁ</p>
    <h1>
      <?= count($debts) === 0
          ? 'Ainda não há negociações em andamento'
          : 'Suas dívidas pendentes' ?>
    </h1>
    <p>
      O CPF <strong><?= debt_escape((string) $session['cpf_masked']) ?></strong>
      <?php if (count($debts) === 0): ?>
        tem 1 produto com dívidas pendentes. Para acessar as negociações, faça acordo das dívidas abaixo.
      <?php else: ?>
        tem <?= count($debts) ?> <?= count($debts) === 1 ? 'conta pendente' : 'contas pendentes' ?>.
        Escolha uma conta para pagar com Pix.
      <?php endif; ?>
    </p>
  </div>

  <!-- ── Debt cards ───────────────────────────────────────────────── -->
  <div class="debt-list">
  <?php foreach ($debts as $debt):
    $amount = $debt['amount'];
    [$pct, $final] = $amount === null ? [0, null] : pix_discount((int) $amount, $settings);
    $detailsId = 'details-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $debt['id']);
  ?>
  <article class="debt-card">

    <div class="debt-card-content">

      <!-- Left: product info -->
      <div class="debt-product">
        <div class="debt-product-top">
          <div class="debt-icon">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z"/>
            </svg>
          </div>
          <span class="debt-badge">Pague com Pix</span>
        </div>
        <p class="debt-eyebrow">CONTRATO <?= debt_escape((string) $debt['id']) ?></p>
        <h2 class="debt-product-name"><?= debt_escape((string) $debt['product']) ?></h2>
        <?php if ($debt['due_date'] !== ''): ?>
        <p class="debt-contract">Vencimento: <?= debt_escape(debt_due_date((string) $debt['due_date'])) ?></p>
        <?php endif; ?>
      </div>

      <!-- Right: amount + CTA -->
      <div class="debt-price">
        <p class="debt-price-label">Valor da dívida</p>
        <?php if ($amount === null): ?>
          <p class="debt-amount">a informar</p>
        <?php else: ?>
          <?php if ($pct > 0): ?>
          <p class="debt-original-amount"><del><?= debt_escape(pix_money((int) $amount)) ?></del></p>
          <p class="debt-discount"><?= $pct ?>% de desconto</p>
          <?php endif; ?>
          <p class="debt-amount"><?= debt_escape(pix_money((int) $final)) ?></p>
        <?php endif; ?>

        <button type="button" class="pay-button debt-pay-button"
          <?= $final === 0 ? 'disabled title="Desconto integral: não há valor para Pix; contate Quite Já"' : '' ?>
          data-debt-id="<?= debt_escape((string) $debt['id']) ?>"
          data-custom="<?= $amount === null ? '1' : '0' ?>">
          Pagar agora
        </button>
        <p class="payment-disclosure">Pagamento via Pix instantâneo. Recebedora: Quite Já.</p>
      </div>

    </div>

    <!-- Ver detalhes -->
    <details class="debt-more">
      <summary class="debt-more-summary">
        Ver detalhes
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
        </svg>
      </summary>
      <dl id="<?= debt_escape($detailsId) ?>" class="debt-more-content">
        <div><p>Identificação</p><p><span><?= debt_escape((string) $debt['id']) ?></span></p></div>
        <div><p>Vencimento</p><p><span><?= debt_escape(debt_due_date((string) $debt['due_date'])) ?></span></p></div>
        <div style="grid-column:1/-1"><p>Recebedora do Pix</p><p><span><?= debt_escape($partner) ?></span></p></div>
      </dl>
    </details>

  </article>
  <?php endforeach; ?>
  </div>

  <!-- ── Pix modal (IDs preserved — negociar.js depends on them) ──── -->
  <dialog id="pix-modal" class="negotiation-pix-dialog" aria-label="Pagamento Pix">
    <div class="negotiation-pix-content">

      <div class="pix-modal-heading">
        <div>
          <p>PAGAMENTO COM PIX</p>
          <h2>Pague sua conta</h2>
        </div>
        <button id="close-pix" type="button" class="pix-modal-close" aria-label="Fechar">×</button>
      </div>

      <div class="negotiation-disclosure pix-modal-disclosure">
        <p><?= debt_escape($partner) ?></p>
        <p>Recebedora do Pix: Quite Já. Confira os dados no aplicativo do seu banco antes de confirmar.</p>
      </div>

      <label id="custom-field" hidden>
        Valor (R$)
        <input id="custom-amount" type="text" inputmode="decimal"
          placeholder="Ex.: 150,00" maxlength="15">
      </label>

      <button id="generate-pix" type="button">Gerar Pix</button>

      <p id="pix-message" role="status" class="notice error" hidden></p>

      <div id="pix-result" hidden>
        <img id="pix-qr" alt="Código QR do Pix">
        <div>
          <p>Valor<br><strong id="pix-amount"></strong></p>
          <p>Identificador<br><span id="pix-txid"></span></p>
        </div>
        <label>
          Código Pix copia e cola
          <textarea id="pix-copy" readonly rows="4"></textarea>
        </label>
        <button id="copy-pix" type="button">Copiar código</button>
        <p>O pagamento não é confirmado automaticamente. Verifique a recebedora antes de pagar.</p>
      </div>

    </div>
  </dialog>

  <?php endif; ?>
</main>

<!-- ═══ FOOTER ════════════════════════════════════════════════════════ -->
<footer id="ajuda" class="negotiation-footer">
  <div class="negotiation-footer-inner">

    <div>
      <p>Quite Já</p>
      <p><?= debt_escape($partner) ?></p>
    </div>

    <div>
      <a href="https://wa.me/" target="_blank" rel="noopener" class="support-link">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
        </svg>
        WhatsApp
      </a>
      <a href="#ajuda" class="support-link">Ajuda</a>
    </div>

  </div>
</footer>

<script src="/assets/negociar.js" defer></script>
</body>
</html>
