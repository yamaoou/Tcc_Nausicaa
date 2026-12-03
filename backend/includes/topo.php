<?php
// Cabeçalho comum. A página define $titulo antes de incluir este arquivo.
// Se $semMenu = true, mostra só o nome do painel (login e cadastro).
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Painel · Nausicaä</title>
<link rel="stylesheet" href="../assets/painel.css">
</head>
<body>
<header class="topo">
  <div class="caixa">
    <a class="marca" href="../admin/painel.php">Nausicaä · Painel</a>
    <?php if (empty($semMenu)): ?>
    <nav>
      <a href="../admin/guerras.php">Guerras</a>
      <a href="../admin/obras.php">Obras</a>
      <a href="../admin/categorias.php">Categorias</a>
      <a href="../admin/videos.php">Vídeos</a>
      <a href="../admin/quizzes.php">Quizzes</a>
      <a href="../admin/resultados.php">Resultados</a>
      <a href="../admin/usuarios.php">Usuários</a>
      <a href="<?= e($SITE) ?>index.html" target="_blank">Ver site ↗</a>
      <a href="../acesso/sair.php">Sair</a>
    </nav>
    <?php endif; ?>
  </div>
</header>
<main class="caixa">
<?php aviso_mostrar(); ?>
