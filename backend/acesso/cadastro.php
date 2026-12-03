<?php
require_once "../includes/funcoes.php";

$voltar = (isset($_GET["voltar"]) && $_GET["voltar"] === "site") ? "?voltar=site" : "";
$erros = [];
$nome = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    conferir_token();

    $nome  = texto_post("nome");
    $email = texto_post("email");
    $senha = isset($_POST["senha"]) && is_string($_POST["senha"]) ? $_POST["senha"] : "";
    $conf  = isset($_POST["confirma"]) && is_string($_POST["confirma"]) ? $_POST["confirma"] : "";

    if ($nome === "" || tamanho($nome) > 100) {
        $erros[] = "Informe o nome (até 100 caracteres).";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || tamanho($email) > 150) {
        $erros[] = "Informe um e-mail válido.";
    }
    if (strlen($senha) < 8) {
        $erros[] = "A senha deve ter pelo menos 8 caracteres.";
    }
    if ($senha !== $conf) {
        $erros[] = "As senhas não conferem.";
    }

    if (!$erros) {
        $st = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $st->execute([$email]);
        if ($st->fetch()) {
            $erros[] = "Este e-mail já está cadastrado.";
        }
    }

    if (!$erros) {
        // o primeiro usuário do sistema é o administrador
        $total = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
        $tipo  = $total === 0 ? "admin" : "usuario";

        $st = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, ?)");
        $st->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $tipo]);

        aviso_definir($tipo === "admin"
            ? "Conta de administrador criada! Entre para continuar."
            : "Cadastro realizado! Entre para continuar.");
        ir("login.php" . $voltar);
    }
}

$titulo = "Cadastro";
$semMenu = true;
require "../includes/topo.php";
?>
<div class="centro">
  <h1>Criar conta</h1>
  <p class="sub">O primeiro usuário cadastrado vira administrador.</p>

  <?php if ($erros): ?>
    <ul class="erros"><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>

  <form class="cartao" method="post" action="cadastro.php<?= e($voltar) ?>">
    <?= campo_token() ?>
    <label>Nome
      <input type="text" name="nome" value="<?= e($nome) ?>" maxlength="100" required autofocus>
    </label>
    <label>E-mail
      <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
    </label>
    <label>Senha <small>(mínimo 8 caracteres)</small>
      <input type="password" name="senha" minlength="8" required>
    </label>
    <label>Confirmar senha
      <input type="password" name="confirma" minlength="8" required>
    </label>
    <button type="submit">Cadastrar</button>
  </form>

  <p class="dica">Já tem conta? <a href="login.php<?= e($voltar) ?>">Entrar</a>.</p>
</div>
<?php require "../includes/rodape.php"; ?>
