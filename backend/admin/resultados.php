<?php
require_once "../includes/funcoes.php";
exigir_admin();

// RESULTADOS dos quizzes (gravados quando um usuário logado termina o quiz no site).
// Aqui o administrador consulta e pode excluir registros.

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    conferir_token();
    if ((isset($_POST["acao"]) ? $_POST["acao"] : "") === "excluir") {
        $st = $pdo->prepare("DELETE FROM resultados WHERE id = ?");
        $st->execute([(int) $_POST["id"]]);
        aviso_definir("Resultado excluído.");
    }
    ir("resultados.php");
}

$linhas = $pdo->query(
    "SELECT r.id, u.nome, u.email, q.titulo, r.pontuacao, r.total_perguntas, r.data_realizacao
     FROM resultados r
     JOIN usuarios u ON u.id = r.id_usuario
     JOIN quizzes q  ON q.id = r.id_quiz
     ORDER BY r.id DESC LIMIT 200"
)->fetchAll();

$titulo = "Resultados";
require "../includes/topo.php";
?>
<h1>Resultados</h1>
<p class="sub">Pontuação dos usuários que entraram na conta antes de fazer o quiz (últimos 200).</p>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhum resultado registrado ainda.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Usuário</th><th>Quiz</th><th>Acertos</th><th>Data</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["nome"]) ?><br><span class="dica"><?= e($l["email"]) ?></span></td>
      <td><?= e($l["titulo"]) ?></td>
      <td><?= (int) $l["pontuacao"] ?> / <?= (int) $l["total_perguntas"] ?></td>
      <td><?= e($l["data_realizacao"]) ?></td>
      <td class="acoes">
        <form method="post" action="resultados.php" onsubmit="return confirm('Excluir este resultado?');">
          <?= campo_token() ?>
          <input type="hidden" name="acao" value="excluir">
          <input type="hidden" name="id" value="<?= (int) $l["id"] ?>">
          <button class="perigo" type="submit">Excluir</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require "../includes/rodape.php"; ?>
