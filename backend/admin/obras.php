<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de OBRAS (a categoria é uma chave estrangeira para a tabela categorias):  ?acao=listar (padrão) | novo | editar&id=N   (busca: ?q=texto)

// categorias vêm da tabela "categorias" (id => nome)
$CATEGORIAS = [];
foreach ($pdo->query("SELECT id, nome FROM categorias ORDER BY id")->fetchAll() as $c) {
    $CATEGORIAS[(int) $c["id"]] = $c["nome"];
}

$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        $st = $pdo->prepare("DELETE FROM obras WHERE id = ?");
        $st->execute([(int) $_POST["id"]]);
        aviso_definir("Obra excluída.");
        ir("obras.php");
    }

    /* ---------- SALVAR ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "titulo"    => texto_post("titulo"),
            "autor"     => texto_post("autor"),
            "id_categoria" => texto_post("id_categoria"),
            "ano"       => texto_post("ano"),
            "descricao" => texto_post("descricao"),
            "imagem"    => texto_post("imagem"),
            "link"      => texto_post("link"),
        ];

        if ($reg["titulo"] === "" || tamanho($reg["titulo"]) > 150) {
            $erros[] = "Informe o título (até 150 caracteres).";
        }
        if (tamanho($reg["autor"]) > 150) {
            $erros[] = "O autor deve ter até 150 caracteres.";
        }
        if (!ctype_digit($reg["id_categoria"]) || !isset($CATEGORIAS[(int) $reg["id_categoria"]])) {
            $erros[] = "Escolha a categoria.";
        }
        if (tamanho($reg["ano"]) > 30) {
            $erros[] = "O ano deve ter até 30 caracteres.";
        }
        if (tamanho($reg["imagem"]) > 500 || !url_ok($reg["imagem"])) {
            $erros[] = "Imagem: use um link http(s) ou um caminho de arquivo.";
        }
        if (tamanho($reg["link"]) > 500 || !url_ok($reg["link"])) {
            $erros[] = "Link: use um endereço http(s).";
        }

        if (!$erros) {
            try {
                $valores = [
                    $reg["titulo"],
                    ou_nulo($reg["autor"]),
                    (int) $reg["id_categoria"],
                    ou_nulo($reg["ano"]),
                    ou_nulo($reg["descricao"]),
                    ou_nulo($reg["imagem"]),
                    ou_nulo($reg["link"]),
                ];

                if ($id > 0) {
                    $valores[] = $id;
                    $st = $pdo->prepare(
                        "UPDATE obras SET titulo = ?, autor = ?, id_categoria = ?, ano = ?, descricao = ?, imagem = ?, link = ?
                         WHERE id = ?"
                    );
                    $st->execute($valores);
                    aviso_definir("Obra atualizada.");
                } else {
                    $st = $pdo->prepare(
                        "INSERT INTO obras (titulo, autor, id_categoria, ano, descricao, imagem, link)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    $st->execute($valores);
                    aviso_definir("Obra cadastrada.");
                }
                ir("obras.php");

            } catch (PDOException $ex) {
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        $acao = $id > 0 ? "editar" : "novo";
    }
}

if ($acao === "editar" && $reg === null) {
    $st = $pdo->prepare("SELECT * FROM obras WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        aviso_definir("Obra não encontrada.", "erro");
        ir("obras.php");
    }
}
if ($acao === "novo" && $reg === null) {
    $reg = ["titulo" => "", "autor" => "", "id_categoria" => "1", "ano" => "", "descricao" => "", "imagem" => "", "link" => ""];
}

$titulo = "Obras";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Nova obra" : "Editar obra" ?></h1>
<p class="sub"><a href="obras.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="obras.php">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Título *
    <input type="text" name="titulo" maxlength="150" value="<?= e($reg["titulo"]) ?>" required>
  </label>

  <div class="linha2">
    <label>Autor / direção
      <input type="text" name="autor" maxlength="150" value="<?= e($reg["autor"]) ?>">
    </label>
    <label>Ano <small>(ex.: 1993, séc. IV a.C., 1883–1885)</small>
      <input type="text" name="ano" maxlength="30" value="<?= e($reg["ano"]) ?>">
    </label>
  </div>

  <label>Categoria
    <select name="id_categoria">
      <?php foreach ($CATEGORIAS as $cid => $cnome): ?>
        <option value="<?= (int) $cid ?>" <?= (string) $reg["id_categoria"] === (string) $cid ? "selected" : "" ?>><?= e($cnome) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>Descrição
    <textarea name="descricao" rows="4"><?= e($reg["descricao"]) ?></textarea>
  </label>

  <label>Imagem <small>(link https://... ou caminho de arquivo)</small>
    <input type="text" name="imagem" maxlength="500" value="<?= e($reg["imagem"]) ?>">
  </label>

  <label>Link para saber mais
    <input type="text" name="link" maxlength="500" value="<?= e($reg["link"]) ?>">
  </label>

  <button type="submit">Salvar</button>
  <a class="btn claro" href="obras.php">Cancelar</a>
</form>

<?php
else:
    $busca = isset($_GET["q"]) && is_string($_GET["q"]) ? trim($_GET["q"]) : "";

    if ($busca !== "") {
        $st = $pdo->prepare(
            "SELECT o.id, o.titulo, o.autor, c.nome AS categoria, o.ano
             FROM obras o JOIN categorias c ON c.id = o.id_categoria
             WHERE o.titulo LIKE ? OR o.autor LIKE ? ORDER BY o.id DESC"
        );
        $st->execute(["%" . $busca . "%", "%" . $busca . "%"]);
    } else {
        $st = $pdo->query(
            "SELECT o.id, o.titulo, o.autor, c.nome AS categoria, o.ano
             FROM obras o JOIN categorias c ON c.id = o.id_categoria
             ORDER BY o.id DESC"
        );
    }
    $linhas = $st->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Obras</h1>
    <p class="sub" style="margin:0">Filmes, livros e outras obras da biblioteca.</p>
  </div>
  <a class="btn" href="obras.php?acao=novo">+ Nova obra</a>
</div>

<form method="get" action="obras.php" class="barra" style="margin-top:0">
  <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por título ou autor" style="max-width:340px;margin:0">
  <button class="claro" type="submit">Buscar</button>
  <?php if ($busca !== ""): ?><a href="obras.php">Limpar busca</a><?php endif; ?>
</form>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhuma obra encontrada.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Título</th><th>Autor</th><th>Categoria</th><th>Ano</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["titulo"]) ?></td>
      <td><?= e($l["autor"]) ?></td>
      <td><?= e($l["categoria"]) ?></td>
      <td><?= e($l["ano"]) ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="obras.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <form method="post" action="obras.php" onsubmit="return confirm('Excluir esta obra?');">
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
