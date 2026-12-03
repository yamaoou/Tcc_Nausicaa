<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de CATEGORIAS das obras:  ?acao=listar (padrão) | novo | editar&id=N
// Relação 1:N — uma categoria tem várias obras. Não dá para excluir categoria que tenha obras.

$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        try {
            $st = $pdo->prepare("DELETE FROM categorias WHERE id = ?");
            $st->execute([(int) $_POST["id"]]);
            aviso_definir("Categoria excluída.");
        } catch (PDOException $ex) {
            // a chave estrangeira impede apagar categoria que ainda tem obras
            aviso_definir("Não é possível excluir: existem obras nesta categoria.", "erro");
        }
        ir("categorias.php");
    }

    /* ---------- SALVAR ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "slug" => strtolower(texto_post("slug")),
            "nome" => texto_post("nome"),
        ];

        if (!preg_match('/^[a-z0-9-]{2,50}$/', $reg["slug"])) {
            $erros[] = "O identificador deve ter de 2 a 50 caracteres: letras minúsculas, números e hífen.";
        }
        if ($reg["nome"] === "" || tamanho($reg["nome"]) > 100) {
            $erros[] = "Informe o nome (até 100 caracteres).";
        }

        if (!$erros) {
            $st = $pdo->prepare("SELECT id FROM categorias WHERE slug = ? AND id <> ?");
            $st->execute([$reg["slug"], $id]);
            if ($st->fetch()) {
                $erros[] = "Já existe uma categoria com este identificador.";
            }
        }

        if (!$erros) {
            try {
                if ($id > 0) {
                    $st = $pdo->prepare("UPDATE categorias SET slug = ?, nome = ? WHERE id = ?");
                    $st->execute([$reg["slug"], $reg["nome"], $id]);
                    aviso_definir("Categoria atualizada.");
                } else {
                    $st = $pdo->prepare("INSERT INTO categorias (slug, nome) VALUES (?, ?)");
                    $st->execute([$reg["slug"], $reg["nome"]]);
                    aviso_definir("Categoria cadastrada.");
                }
                ir("categorias.php");

            } catch (PDOException $ex) {
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        $acao = $id > 0 ? "editar" : "novo";
    }
}

if ($acao === "editar" && $reg === null) {
    $st = $pdo->prepare("SELECT * FROM categorias WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        aviso_definir("Categoria não encontrada.", "erro");
        ir("categorias.php");
    }
}
if ($acao === "novo" && $reg === null) {
    $reg = ["slug" => "", "nome" => ""];
}

$titulo = "Categorias";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Nova categoria" : "Editar categoria" ?></h1>
<p class="sub"><a href="categorias.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="categorias.php">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Nome *
    <input type="text" name="nome" maxlength="100" value="<?= e($reg["nome"]) ?>" required>
  </label>

  <label>Identificador * <small>(usado nos filtros do site; ex.: filmes, livros, paz)</small>
    <input type="text" name="slug" maxlength="50" value="<?= e($reg["slug"]) ?>" required>
  </label>

  <button type="submit">Salvar</button>
  <a class="btn claro" href="categorias.php">Cancelar</a>
</form>

<?php
else:
    $linhas = $pdo->query(
        "SELECT c.id, c.slug, c.nome,
                (SELECT COUNT(*) FROM obras o WHERE o.id_categoria = c.id) AS total
         FROM categorias c ORDER BY c.id"
    )->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Categorias</h1>
    <p class="sub" style="margin:0">Agrupam as obras da biblioteca.</p>
  </div>
  <a class="btn" href="categorias.php?acao=novo">+ Nova categoria</a>
</div>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhuma categoria cadastrada ainda.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Nome</th><th>Identificador</th><th>Obras</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["nome"]) ?></td>
      <td><?= e($l["slug"]) ?></td>
      <td><?= (int) $l["total"] ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="categorias.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <form method="post" action="categorias.php" onsubmit="return confirm('Excluir esta categoria?');">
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
<?php endif; ?>

<?php require "../includes/rodape.php"; ?>
