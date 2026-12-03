<?php
// Página de diagnóstico: abra  http://localhost/nausicaa/backend/teste.php
// Mostra se o PHP, o MySQL e as tabelas estão certos.
// Apague ou proteja este arquivo antes de publicar o site.

// Esta página mostra detalhes do servidor: só responde no próprio computador.
// Em um servidor publicado ela some (e deve ser apagada).
if (!in_array(isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "", ["127.0.0.1", "::1"], true)) {
    http_response_code(404);
    exit("Página não encontrada.");
}

define("MODO_TESTE", true);

$erroConexao = null;

try {
    require_once "includes/conexao.php";
} catch (PDOException $e) {
    $erroConexao = $e;
}

// tabela => colunas que o sistema usa
$esperado = [
    "usuarios"        => ["id", "nome", "email", "senha", "tipo"],
    "seculos"         => ["id", "nome"],
    "guerras"         => ["id", "nome", "titulo", "periodo", "descricao", "causas", "consequencias", "texto", "imagem"],
    "guerras_seculos" => ["id_guerra", "id_seculo"],
    "fontes"          => ["id", "id_guerra", "titulo", "url", "ordem"],
    "videos"          => ["id", "titulo", "descricao", "url", "id_guerra"],
    "categorias"      => ["id", "slug", "nome"],
    "obras"           => ["id", "titulo", "autor", "id_categoria", "ano", "descricao", "imagem", "link"],
    "quizzes"         => ["id", "titulo", "descricao", "id_guerra"],
    "perguntas"       => ["id", "id_quiz", "id_guerra", "enunciado", "explicacao"],
    "alternativas"    => ["id", "id_pergunta", "texto", "correta"],
    "resultados"      => ["id", "id_usuario", "id_quiz", "pontuacao", "total_perguntas"],
];

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
}

$local = in_array(isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "", ["127.0.0.1", "::1"], true);
$phpOk = version_compare(PHP_VERSION, "7.3.0", ">=");
$driverOk = in_array("mysql", PDO::getAvailableDrivers(), true);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Teste · Nausicaä</title>
<style>
    body { font-family: system-ui, sans-serif; max-width: 760px; margin: 32px auto; padding: 0 16px; line-height: 1.5; }
    .ok { color: #0a7a33; } .falha { color: #b00020; } .aviso { color: #9a6700; }
    li { margin: 2px 0; } code { background: #eee; padding: 1px 5px; border-radius: 4px; }
</style>
</head>
<body>

<h1>NAUSICAA</h1>

<ul>
    <li class="<?= $phpOk ? "ok" : "falha" ?>">PHP <?= h(PHP_VERSION) ?> <?= $phpOk ? "" : "(precisa ser 7.3 ou superior)" ?></li>
    <li class="<?= $driverOk ? "ok" : "falha" ?>">Extensão pdo_mysql: <?= $driverOk ? "ativa" : "NÃO ativa (habilite extension=pdo_mysql no php.ini)" ?></li>
</ul>

<?php if ($erroConexao): ?>

    <p class="falha"><strong>Não foi possível conectar ao banco de dados.</strong></p>

    <?php
    $codigo = (int) $erroConexao->getCode();
    $msg = $erroConexao->getMessage();

    if ($codigo === 1049 || stripos($msg, "Unknown database") !== false) {
        $dica = "O banco \"nausicaa\" não existe. Importe o arquivo banco/database.sql no phpMyAdmin.";
    } elseif ($codigo === 1045 || stripos($msg, "Access denied") !== false) {
        $dica = "Usuário ou senha do MySQL incorretos. Confira usuario e senha em config/config.php.";
    } elseif ($codigo === 2002 || stripos($msg, "refused") !== false || stripos($msg, "No such file") !== false) {
        $dica = "O MySQL não está respondendo. Ligue o MySQL no XAMPP e confira a porta (3306 ou 3307).";
    } elseif (stripos($msg, "could not find driver") !== false) {
        $dica = "Habilite a extensão pdo_mysql no php.ini e reinicie o Apache.";
    } else {
        $dica = "Veja a mensagem abaixo.";
    }
    ?>
    <p class="aviso"><?= h($dica) ?></p>

    <?php if ($local): ?>
        <p>Mensagem do servidor: <code><?= h($msg) ?></code></p>
    <?php else: ?>
        <p>Os detalhes só aparecem quando a página é aberta no próprio computador do servidor.</p>
    <?php endif; ?>

<?php else: ?>

    <p class="ok">Conexão com o banco de dados realizada com sucesso!</p>

    <h2>Tabelas</h2>
    <ul>
    <?php
    $problema = false;

    foreach ($esperado as $tabela => $colunas) {

        $st = $pdo->prepare(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
        );
        $st->execute([$tabela]);
        $existentes = array_column($st->fetchAll(), "COLUMN_NAME");

        if (!$existentes) {
            $problema = true;
            echo '<li class="falha">' . h($tabela) . ": tabela não existe</li>";
            continue;
        }

        $faltam = array_diff($colunas, $existentes);

        if ($faltam) {
            $problema = true;
            echo '<li class="falha">' . h($tabela) . ": faltam colunas → " . h(implode(", ", $faltam)) . "</li>";
            continue;
        }

        $total = (int) $pdo->query("SELECT COUNT(*) FROM `$tabela`")->fetchColumn();
        echo '<li class="ok">' . h($tabela) . ": ok (" . $total . " registro(s))</li>";
    }
    ?>
    </ul>

    <?php if ($problema): ?>
        <p class="aviso">Importe o arquivo <code>banco/database.sql</code> no phpMyAdmin (ele recria as tabelas do jeito certo).</p>
    <?php else: ?>
        <p class="ok">Tudo certo!</p>
        <p><a href="acesso/login.php">Entrar no painel</a> · <a href="acesso/cadastro.php">Criar conta</a> · <a href="api/dados.php">Ver o JSON que vai para o site</a></p>
    <?php endif; ?>

<?php endif; ?>

</body>
</html>
