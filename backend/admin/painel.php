<?php
require_once "../includes/funcoes.php";
exigir_admin();

// tabela => [nome na tela, página de gerenciamento]
$itens = [
    "guerras"    => ["Guerras",    "guerras.php"],
    "obras"      => ["Obras",      "obras.php"],
    "categorias" => ["Categorias", "categorias.php"],
    "videos"     => ["Vídeos",     "videos.php"],
    "quizzes"    => ["Quizzes",    "quizzes.php"],
    "resultados" => ["Resultados", "resultados.php"],
    "usuarios"   => ["Usuários",   "usuarios.php"],
];

$titulo = "Painel";
require "../includes/topo.php";
?>
<h1>Painel</h1>
<p class="sub">Olá, <?= e($_SESSION["usuario_nome"] ?? "") ?>. Tudo o que você cadastrar aqui aparece no site.</p>

<div class="cartoes">
<?php foreach ($itens as $tabela => $dados): ?>
  <?php $total = (int) $pdo->query("SELECT COUNT(*) FROM `$tabela`")->fetchColumn(); ?>
  <a href="<?= e($dados[1]) ?>"><b><?= $total ?></b><?= e($dados[0]) ?></a>
<?php endforeach; ?>
</div>
<?php require "../includes/rodape.php"; ?>
