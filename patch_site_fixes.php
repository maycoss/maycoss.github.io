<?php
/**
 * PATCH (2 consertos) -- roda logado como admin. Faz backup de cada arquivo.
 *
 *  [1] 404.php  -> passa a renderizar pelo TEMPLATE do site (renderHead/
 *      renderHeader/renderFooter), em vez da pagina "solta" de tema escuro fixo.
 *      Assim pega a cor de cada site: bege/preto/verde no principal (papel) e
 *      escuro no colecao. A parte de redirecionamentos (links antigos) e log
 *      continua intacta -- so troca o HTML final.
 *
 *  [2] recuperar-senha.php -> tira o codigo SVG do ASSUNTO do e-mail (assunto e
 *      texto puro; o SVG saia como codigo na caixa de entrada). Vira "🔒 Recuperar
 *      sua senha".
 *
 * Idempotente (rodar de novo nao duplica). Depois, pode deletar este arquivo.
 */
$base = __DIR__;
if (!is_file($base . '/config.php') && is_file(dirname($base) . '/config.php')) {
    $base = dirname($base);
}
require_once $base . '/config.php';
require_once $base . '/_base.php';
requireAdmin();
$usuario = usuarioLogado();

$res = []; // [titulo, tipo(ok|info|err), texto]

/* ---------- [1] 404.php ---------- */
$arq404 = $base . '/404.php';
$render404 = <<<'PHP404'


/* 404-tema-site: pagina de erro no template do proprio site (cores de cada site) */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_base.php';
if (!defined('MS_SEM_INDEX')) define('MS_SEM_INDEX', true);
$titulo404 = $removida ? 'Página removida' : 'Página não encontrada';
renderHead($titulo404);
renderHeader(null);
?>
<div class="neo-container">
  <div class="neo-empty">
    <div class="neo-empty-icon" style="font-weight:800"><?= (int)$status ?></div>
    <h3><?= $titulo404 ?></h3>
    <p class="mt-16" style="font-weight:500;color:var(--neo-muted);max-width:620px;margin-left:auto;margin-right:auto;text-align:justify;hyphens:auto;-webkit-hyphens:auto">O endereço que você abriu não existe mais aqui. Pode ter sido um link antigo, um endereço digitado com um caractere a mais, ou o lote de um leilão que já foi encerrado — os lotes agora ficam reunidos na vitrine, sempre com o que está aberto no momento.</p>
    <p class="mt-24"><a href="/" class="neo-btn yellow">Ver os leilões abertos</a></p>
    <div class="row mt-16" style="justify-content:center;gap:10px;flex-wrap:wrap">
      <a href="/leiloes-encerrados" class="neo-btn dark">Leilões encerrados</a>
      <a href="/vender" class="neo-btn dark">Quero vender</a>
      <a href="/plataforma" class="neo-btn dark">A plataforma</a>
      <a href="/termos" class="neo-btn dark">Termos</a>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
PHP404;

if (!is_file($arq404)) {
    $res[] = ['404.php', 'err', "Não encontrei {$arq404}."];
} elseif (strpos((string)file_get_contents($arq404), '404-tema-site') !== false) {
    $res[] = ['404.php', 'info', 'Já estava no tema do site (patch anterior). Nada a fazer.'];
} else {
    $c = (string)file_get_contents($arq404);
    $pos = strpos($c, '?><!DOCTYPE html>');
    if ($pos === false) {
        $res[] = ['404.php', 'err', 'Não achei o trecho HTML esperado (?><!DOCTYPE). Nada alterado.'];
    } else {
        $novo = substr($c, 0, $pos) . $render404;
        if (!@copy($arq404, $arq404 . '.bak-' . date('YmdHis'))) {
            $res[] = ['404.php', 'err', 'Falha ao criar backup. Nada alterado.'];
        } elseif (@file_put_contents($arq404, $novo) === false) {
            $res[] = ['404.php', 'err', 'Falha ao gravar (permissão?). Backup feito, nada alterado.'];
        } else {
            $res[] = ['404.php', 'ok', 'Agora usa o tema do site (cores certas). Teste abrindo um endereço inexistente, ex.: /xyz-nao-existe'];
        }
    }
}

/* ---------- [2] recuperar-senha.php (assunto do e-mail) ---------- */
$arqRec = $base . '/recuperar-senha.php';
if (!is_file($arqRec)) {
    $res[] = ['recuperar-senha.php', 'err', "Não encontrei {$arqRec}."];
} else {
    $c = (string)file_get_contents($arqRec);
    if (strpos($c, 'base64_encode("<svg') === false) {
        $res[] = ['recuperar-senha.php', 'info', 'Assunto já estava limpo (sem SVG). Nada a fazer.'];
    } else {
        $novo = preg_replace(
            '/base64_encode\("<svg.*?<\/svg> Recuperar sua senha"\)/s',
            'base64_encode("🔒 Recuperar sua senha")',
            $c, 1, $n
        );
        if (!$n) {
            $res[] = ['recuperar-senha.php', 'err', 'Não casei o assunto esperado. Nada alterado.'];
        } elseif (!@copy($arqRec, $arqRec . '.bak-' . date('YmdHis'))) {
            $res[] = ['recuperar-senha.php', 'err', 'Falha ao criar backup. Nada alterado.'];
        } elseif (@file_put_contents($arqRec, $novo) === false) {
            $res[] = ['recuperar-senha.php', 'err', 'Falha ao gravar (permissão?). Backup feito, nada alterado.'];
        } else {
            $res[] = ['recuperar-senha.php', 'ok', 'Assunto do e-mail agora é "🔒 Recuperar sua senha" (sem código).'];
        }
    }
}

renderHead('Patch do site');
renderHeader($usuario);
?>
<div class="neo-container narrow">
  <h1 style="display:inline-block">🛠️ PATCH DO SITE</h1>
  <p style="font-weight:700;margin-top:12px">Dois consertos: página 404 no tema do site + assunto do e-mail de recuperação de senha.</p>

  <?php foreach ($res as $r): ?>
    <div class="neo-alert <?= $r[1] ?> mt-16"><strong><?= htmlspecialchars($r[0]) ?>:</strong> <?= htmlspecialchars($r[2]) ?></div>
  <?php endforeach; ?>

  <div class="neo-alert warn mt-24">⚠ Depois de aplicar, <strong>delete este arquivo</strong> (patch_site_fixes.php) do servidor.</div>
  <div class="text-center mt-24"><a href="admin.php" class="neo-btn dark">← VOLTAR AO ADMIN</a></div>
</div>
<?php renderFooter(); ?>
