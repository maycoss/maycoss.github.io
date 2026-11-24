<?php
/**
 * PATCH 2 (2 consertos) -- roda logado como admin. Backup de cada arquivo. Idempotente.
 *
 *  [1] comprovante.php (pagamento de lote judicial): a linha de status guardava
 *      o icone SVG na variavel e imprimia com htmlspecialchars -> aparecia o
 *      codigo. Troca htmlspecialchars($st) por $st (conteudo interno, seguro).
 *
 *  [2] evento.php: o assunto do e-mail de "pedido de habilitacao" (vai pro admin)
 *      comecava com codigo SVG. Vira "⚖️ Pedido de habilitacao: ...".
 *
 * Depois, pode deletar este arquivo.
 */
$base = __DIR__;
if (!is_file($base . '/config.php') && is_file(dirname($base) . '/config.php')) {
    $base = dirname($base);
}
require_once $base . '/config.php';
require_once $base . '/_base.php';
requireAdmin();
$usuario = usuarioLogado();

$res = [];

/* ---------- [1] comprovante.php ---------- */
$arq = $base . '/comprovante.php';
if (!is_file($arq)) {
    $res[] = ['comprovante.php', 'err', "Nao encontrei {$arq}."];
} else {
    $c = (string)file_get_contents($arq);
    if (strpos($c, 'htmlspecialchars($st)') === false) {
        $res[] = ['comprovante.php', 'info', 'Ja estava corrigido (sem htmlspecialchars($st)). Nada a fazer.'];
    } elseif (!@copy($arq, $arq . '.bak-' . date('YmdHis'))) {
        $res[] = ['comprovante.php', 'err', 'Falha ao criar backup. Nada alterado.'];
    } else {
        $novo = str_replace('htmlspecialchars($st)', '$st', $c);
        if (@file_put_contents($arq, $novo) === false) {
            $res[] = ['comprovante.php', 'err', 'Falha ao gravar (permissao?). Backup feito, nada alterado.'];
        } else {
            $res[] = ['comprovante.php', 'ok', 'Linha de status do pagamento judicial agora mostra o icone certo, sem codigo.'];
        }
    }
}

/* ---------- [2] evento.php (assunto do e-mail de habilitacao) ---------- */
$arq = $base . '/evento.php';
if (!is_file($arq)) {
    $res[] = ['evento.php', 'err', "Nao encontrei {$arq}."];
} else {
    $c = (string)file_get_contents($arq);
    $novo = preg_replace("/'<svg[^']*?Pedido de habilitação: '/u", "'⚖️ Pedido de habilitação: '", $c, 1, $n);
    if ($n) {
        if (!@copy($arq, $arq . '.bak-' . date('YmdHis'))) {
            $res[] = ['evento.php', 'err', 'Falha ao criar backup. Nada alterado.'];
        } elseif (@file_put_contents($arq, $novo) === false) {
            $res[] = ['evento.php', 'err', 'Falha ao gravar (permissao?). Backup feito, nada alterado.'];
        } else {
            $res[] = ['evento.php', 'ok', 'Assunto do e-mail de habilitacao agora e "⚖️ Pedido de habilitacao: ..." (sem codigo).'];
        }
    } elseif (strpos($c, '⚖️ Pedido de habilitação') !== false) {
        $res[] = ['evento.php', 'info', 'Assunto ja estava limpo. Nada a fazer.'];
    } else {
        $res[] = ['evento.php', 'info', 'Nao achei o assunto com SVG (pode ja estar diferente). Nada alterado.'];
    }
}

renderHead('Patch do site 2');
renderHeader($usuario);
?>
<div class="neo-container narrow">
  <h1 style="display:inline-block">🛠️ PATCH DO SITE (2)</h1>
  <p style="font-weight:700;margin-top:12px">Dois consertos de "código na tela": status do pagamento judicial + assunto do e-mail de habilitação.</p>

  <?php foreach ($res as $r): ?>
    <div class="neo-alert <?= $r[1] ?> mt-16"><strong><?= htmlspecialchars($r[0]) ?>:</strong> <?= htmlspecialchars($r[2]) ?></div>
  <?php endforeach; ?>

  <div class="neo-alert warn mt-24">⚠ Depois de aplicar, <strong>delete este arquivo</strong> (patch_site_fixes2.php) do servidor.</div>
  <div class="text-center mt-24"><a href="admin.php" class="neo-btn dark">← VOLTAR AO ADMIN</a></div>
</div>
<?php renderFooter(); ?>
