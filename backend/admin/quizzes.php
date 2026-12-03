<?php
require_once "../includes/funcoes.php";
exigir_admin();

// CRUD de QUIZZES (com perguntas e alternativas):
//   ?acao=listar (padrão) | novo | editar&id=N

$acao  = isset($_GET["acao"]) ? $_GET["acao"] : "listar";
$id    = (int) (isset($_GET["id"]) ? $_GET["id"] : 0);
$erros = [];
$reg   = null;      // dados do quiz (título, descrição)
$form  = null;      // perguntas mostradas no formulário

$guerras = $pdo->query("SELECT id, nome FROM guerras ORDER BY nome")->fetchAll();

// Pergunta em branco (4 alternativas vazias)
function pergunta_vazia()
{
    return ["enunciado" => "", "explicacao" => "", "id_guerra" => "", "alt" => ["", "", "", ""], "correta" => 0];
}

// Desenha o bloco HTML de uma pergunta. $i é o número dela no formulário.
function bloco_pergunta($i, $p, $guerras)
{
?>
  <fieldset class="pergunta">
    <legend>Pergunta</legend>

    <label>Enunciado *
      <textarea name="p[<?= $i ?>][enunciado]" rows="2"><?= e($p["enunciado"]) ?></textarea>
    </label>

    <label>Explicação <small>(aparece depois que a pessoa responde)</small>
      <textarea name="p[<?= $i ?>][explicacao]" rows="2"><?= e($p["explicacao"]) ?></textarea>
    </label>

    <label>Tema <small>(guerra do botão "Saiba mais")</small>
      <select name="p[<?= $i ?>][id_guerra]">
        <option value="">— nenhum —</option>
        <?php foreach ($guerras as $g): ?>
          <option value="<?= (int) $g["id"] ?>" <?= (string) $p["id_guerra"] === (string) $g["id"] ? "selected" : "" ?>><?= e($g["nome"]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <p class="dica">Preencha pelo menos 2 alternativas e marque a bolinha da correta.</p>
    <?php for ($k = 0; $k < 4; $k++): ?>
      <div class="alt">
        <input type="radio" name="p[<?= $i ?>][correta]" value="<?= $k ?>" <?= (int) $p["correta"] === $k ? "checked" : "" ?> title="Marcar como correta">
        <input type="text" name="p[<?= $i ?>][alt][<?= $k ?>]" value="<?= e(isset($p["alt"][$k]) ? $p["alt"][$k] : "") ?>" placeholder="Alternativa <?= $k + 1 ?>">
      </div>
    <?php endfor; ?>

    <button type="button" class="btn-link remover">Remover esta pergunta</button>
  </fieldset>
<?php
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();
    $qual = isset($_POST["acao"]) ? $_POST["acao"] : "";

    /* ---------- EXCLUIR ---------- */
    if ($qual === "excluir") {
        try {
            $st = $pdo->prepare("DELETE FROM quizzes WHERE id = ?");
            $st->execute([(int) $_POST["id"]]);
            aviso_definir("Quiz excluído.");
        } catch (PDOException $ex) {
            error_log("[nausicaa] " . $ex->getMessage());
            aviso_definir("Não foi possível excluir este quiz.", "erro");
        }
        ir("quizzes.php");
    }

    /* ---------- SALVAR ---------- */
    if ($qual === "salvar") {

        $id = (int) (isset($_POST["id"]) ? $_POST["id"] : 0);

        $reg = [
            "titulo"    => texto_post("titulo"),
            "descricao" => texto_post("descricao"),
            "id_guerra" => texto_post("id_guerra"),
        ];

        if ($reg["titulo"] === "" || tamanho($reg["titulo"]) > 150) {
            $erros[] = "Informe o título do quiz (até 150 caracteres).";
        }

        $idGuerraQuiz = null;
        if ($reg["id_guerra"] !== "") {
            if (ctype_digit($reg["id_guerra"])) {
                $idGuerraQuiz = (int) $reg["id_guerra"];
            } else {
                $erros[] = "Guerra do quiz inválida.";
            }
        }

        // lê as perguntas enviadas
        $form = [];
        $validas = [];     // perguntas prontas para gravar

        $enviadas = (isset($_POST["p"]) && is_array($_POST["p"])) ? $_POST["p"] : [];

        foreach ($enviadas as $p) {

            if (!is_array($p)) {
                continue;
            }

            $item = pergunta_vazia();
            $item["enunciado"]  = (isset($p["enunciado"])  && is_string($p["enunciado"]))  ? trim($p["enunciado"])  : "";
            $item["explicacao"] = (isset($p["explicacao"]) && is_string($p["explicacao"])) ? trim($p["explicacao"]) : "";
            $item["id_guerra"]  = (isset($p["id_guerra"])  && is_string($p["id_guerra"]))  ? trim($p["id_guerra"])  : "";
            $item["correta"]    = isset($p["correta"]) ? (int) $p["correta"] : -1;

            for ($k = 0; $k < 4; $k++) {
                $item["alt"][$k] = (isset($p["alt"][$k]) && is_string($p["alt"][$k])) ? trim($p["alt"][$k]) : "";
            }

            $textos = array_values(array_filter($item["alt"], function ($t) { return $t !== ""; }));

            // bloco totalmente em branco: ignora
            if ($item["enunciado"] === "" && !$textos) {
                continue;
            }

            $form[] = $item;
            $n = count($form);

            // posição da alternativa correta entre as preenchidas
            $certa = -1;
            $pos = 0;
            for ($k = 0; $k < 4; $k++) {
                if ($item["alt"][$k] !== "") {
                    if ($k === $item["correta"]) {
                        $certa = $pos;
                    }
                    $pos++;
                }
            }

            $ok = true;
            if ($item["enunciado"] === "") {
                $erros[] = "Pergunta $n: informe o enunciado.";
                $ok = false;
            }
            if (count($textos) < 2) {
                $erros[] = "Pergunta $n: preencha pelo menos 2 alternativas.";
                $ok = false;
            } elseif ($certa < 0) {
                $erros[] = "Pergunta $n: marque a alternativa correta.";
                $ok = false;
            }
            if ($item["id_guerra"] !== "" && !ctype_digit($item["id_guerra"])) {
                $erros[] = "Pergunta $n: tema inválido.";
                $ok = false;
            }

            if ($ok) {
                $validas[] = [
                    "enunciado"  => $item["enunciado"],
                    "explicacao" => $item["explicacao"],
                    "id_guerra"  => $item["id_guerra"] === "" ? null : (int) $item["id_guerra"],
                    "textos"     => $textos,
                    "certa"      => $certa,
                ];
            }
        }

        if (!$form) {
            $erros[] = "Cadastre pelo menos uma pergunta.";
        }

        if (!$erros) {
            try {
                $pdo->beginTransaction();

                if ($id > 0) {
                    $st = $pdo->prepare("UPDATE quizzes SET titulo = ?, descricao = ?, id_guerra = ? WHERE id = ?");
                    $st->execute([$reg["titulo"], ou_nulo($reg["descricao"]), $idGuerraQuiz, $id]);

                    // apaga as perguntas antigas (as alternativas saem junto) e grava de novo
                    $st = $pdo->prepare("DELETE FROM perguntas WHERE id_quiz = ?");
                    $st->execute([$id]);
                } else {
                    $st = $pdo->prepare("INSERT INTO quizzes (titulo, descricao, id_guerra) VALUES (?, ?, ?)");
                    $st->execute([$reg["titulo"], ou_nulo($reg["descricao"]), $idGuerraQuiz]);
                    $id = (int) $pdo->lastInsertId();
                }

                $stP = $pdo->prepare("INSERT INTO perguntas (id_quiz, id_guerra, enunciado, explicacao) VALUES (?, ?, ?, ?)");
                $stA = $pdo->prepare("INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (?, ?, ?)");

                foreach ($validas as $v) {
                    $stP->execute([$id, $v["id_guerra"], $v["enunciado"], ou_nulo($v["explicacao"])]);
                    $idPergunta = (int) $pdo->lastInsertId();

                    foreach ($v["textos"] as $pos => $texto) {
                        $stA->execute([$idPergunta, $texto, $pos === $v["certa"] ? 1 : 0]);
                    }
                }

                $pdo->commit();

                aviso_definir("Quiz salvo.");
                ir("quizzes.php");

            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("[nausicaa] " . $ex->getMessage());
                $erros[] = "Não foi possível salvar. Confira os campos e tente de novo.";
            }
        }

        $acao = $id > 0 ? "editar" : "novo";
    }
}

/* ---------- carregar dados para o formulário ---------- */
if ($acao === "editar" && $reg === null) {

    $st = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
    $st->execute([$id]);
    $reg = $st->fetch();

    if (!$reg) {
        aviso_definir("Quiz não encontrado.", "erro");
        ir("quizzes.php");
    }

    $form = [];
    $st = $pdo->prepare("SELECT * FROM perguntas WHERE id_quiz = ? ORDER BY id");
    $st->execute([$id]);

    foreach ($st->fetchAll() as $p) {
        $item = pergunta_vazia();
        $item["enunciado"]  = (string) $p["enunciado"];
        $item["explicacao"] = (string) $p["explicacao"];
        $item["id_guerra"]  = $p["id_guerra"] === null ? "" : (string) $p["id_guerra"];

        $sa = $pdo->prepare("SELECT texto, correta FROM alternativas WHERE id_pergunta = ? ORDER BY id");
        $sa->execute([$p["id"]]);
        foreach (array_slice($sa->fetchAll(), 0, 4) as $k => $a) {
            $item["alt"][$k] = (string) $a["texto"];
            if ((int) $a["correta"] === 1) {
                $item["correta"] = $k;
            }
        }
        $form[] = $item;
    }
}
if ($acao === "novo" && $reg === null) {
    $reg  = ["titulo" => "", "descricao" => "", "id_guerra" => ""];
    $form = [];
}
if (($acao === "novo" || $acao === "editar") && !$form) {
    $form = [pergunta_vazia()];
}

$titulo = "Quizzes";
require "../includes/topo.php";

if ($acao === "novo" || $acao === "editar"):
?>
<h1><?= $acao === "novo" ? "Novo quiz" : "Editar quiz" ?></h1>
<p class="sub"><a href="quizzes.php">← Voltar para a lista</a></p>

<?php if ($erros): ?>
  <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form class="cartao" method="post" action="quizzes.php" id="form-quiz">
  <?= campo_token() ?>
  <input type="hidden" name="acao" value="salvar">
  <input type="hidden" name="id" value="<?= $acao === "editar" ? (int) $id : 0 ?>">

  <label>Título *
    <input type="text" name="titulo" maxlength="150" value="<?= e($reg["titulo"]) ?>" required>
  </label>

  <label>Descrição
    <textarea name="descricao" rows="2"><?= e($reg["descricao"]) ?></textarea>
  </label>

  <label>Guerra do quiz <small>(opcional)</small>
    <select name="id_guerra">
      <option value="">— nenhuma —</option>
      <?php foreach ($guerras as $g): ?>
        <option value="<?= (int) $g["id"] ?>" <?= (string) $reg["id_guerra"] === (string) $g["id"] ? "selected" : "" ?>><?= e($g["nome"]) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <h2>Perguntas</h2>
  <div id="perguntas">
    <?php foreach ($form as $i => $p) { bloco_pergunta($i, $p, $guerras); } ?>
  </div>

  <p><button type="button" class="claro" id="mais">+ Adicionar pergunta</button></p>

  <button type="submit">Salvar quiz</button>
  <a class="btn claro" href="quizzes.php">Cancelar</a>
</form>

<template id="modelo"><?php bloco_pergunta("__N__", pergunta_vazia(), $guerras); ?></template>

<script>
(function () {
  var caixa = document.getElementById("perguntas");
  var proximo = caixa.querySelectorAll(".pergunta").length;

  document.getElementById("mais").addEventListener("click", function () {
    var html = document.getElementById("modelo").innerHTML.replace(/__N__/g, proximo++);
    caixa.insertAdjacentHTML("beforeend", html);
  });

  caixa.addEventListener("click", function (ev) {
    if (ev.target.classList.contains("remover")) {
      ev.target.closest(".pergunta").remove();
    }
  });
})();
</script>

<?php
else:
    $linhas = $pdo->query(
        "SELECT q.id, q.titulo, g.nome AS guerra,
                (SELECT COUNT(*) FROM perguntas p WHERE p.id_quiz = q.id) AS total
         FROM quizzes q LEFT JOIN guerras g ON g.id = q.id_guerra
         ORDER BY q.id"
    )->fetchAll();
?>
<div class="barra">
  <div>
    <h1>Quizzes</h1>
    <p class="sub" style="margin:0">O primeiro quiz da lista é o que aparece na página inicial.</p>
  </div>
  <a class="btn" href="quizzes.php?acao=novo">+ Novo quiz</a>
</div>

<?php if (!$linhas): ?>
  <p class="vazio">Nenhum quiz cadastrado ainda.</p>
<?php else: ?>
<table>
  <thead><tr><th>#</th><th>Título</th><th>Perguntas</th><th>Guerra</th><th>Ações</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l["id"] ?></td>
      <td><?= e($l["titulo"]) ?></td>
      <td><?= (int) $l["total"] ?></td>
      <td><?= e($l["guerra"]) ?></td>
      <td class="acoes">
        <a class="btn claro peq" href="quizzes.php?acao=editar&amp;id=<?= (int) $l["id"] ?>">Editar</a>
        <form method="post" action="quizzes.php" onsubmit="return confirm('Excluir este quiz e todas as perguntas?');">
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
