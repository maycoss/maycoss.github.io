<?php
/**
 * PATCH -- mensagem da newsletter mostrava o codigo do icone (SVG) como texto.
 *
 * Em newsletter.php a mensagem ($msg) contem um icone em SVG, mas era impressa
 * com htmlspecialchars($msg) -> as tags viravam texto visivel. As mensagens ali
 * sao todas internas (sem dado de usuario), entao e seguro imprimir o HTML.
 * Este patch troca htmlspecialchars($msg) por $msg em newsletter.php.
 *
 * Uso: abrir esta pagina logado como admin. Faz backup e aplica. Idempotente.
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

$arquivo = $base . '/newsletter.php';
$alvo = 'htmlspecialchars($msg)';
$novo = '$msg';

$msg = '';
$erro = '';

if (!is_file($arquivo)) {
    $erro = "Nao encontrei o arquivo: {$arquivo}";
} else {
    $conteudo = (string)file_get_contents($arquivo);
    if (strpos($conteudo, $alvo) === false) {
        $msg = (strpos($conteudo, '<?= $msg ?>') !== false || strpos($conteudo, '<?=$msg?>') !== false)
            ? 'ℹ️ Ja estava corrigido (nao achei htmlspecialchars($msg)). Nada a fazer. Pode deletar este arquivo.'
            : '⚠️ Nao encontrei o trecho esperado. Nada foi alterado -- me avise para eu olhar.';
    } else {
        $bak = $arquivo . '.bak-' . date('YmdHis');
        if (!@copy($arquivo, $bak)) {
            $erro = 'Nao consegui criar o backup. Nada foi alterado.';
        } else {
            $novoConteudo = str_replace($alvo, $novo, $conteudo);
            if (@file_put_contents($arquivo, $novoConteudo) === false) {
                $erro = 'Nao consegui gravar o arquivo (permissao?). Backup criado, mas nada alterado.';
            } else {
                $msg = '✅ Corrigido! A mensagem da newsletter agora mostra o icone certo, sem o codigo. '
                     . 'Backup salvo (newsletter.php.bak-...). Teste abrindo /newsletter de novo.';
            }
        }
    }
}

renderHead('Patch mensagem newsletter');
renderHeader($usuario);
?>
<div class="neo-container narrow">
  <h1 style="display:inline-block">✉️ PATCH: MENSAGEM DA NEWSLETTER</h1>
  <p style="font-weight:700;margin-top:12px">
    Conserta a mensagem que mostrava o <strong>codigo do icone</strong> como texto.
  </p>

  <?php if ($erro): ?><div class="neo-alert err mt-24"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="neo-alert ok mt-24"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <div class="neo-alert warn mt-24">⚠ Depois de aplicar, <strong>delete este arquivo</strong> (patch_newsletter_msg.php) do servidor.</div>
  <div class="text-center mt-24"><a href="admin.php" class="neo-btn dark">← VOLTAR AO ADMIN</a></div>
</div>
<?php renderFooter(); ?>
