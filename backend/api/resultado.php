<?php
require_once "../includes/funcoes.php";

// Salva o resultado de um quiz para o usuário logado.
// POST (JSON)  { "id_quiz": 1, "pontuacao": 6, "total": 8 }

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_resposta(["erro" => "Método não permitido"], 405);
}

// só aceita JSON (um formulário forjado de outro site não consegue enviar assim)
$tipoConteudo = isset($_SERVER["CONTENT_TYPE"]) ? $_SERVER["CONTENT_TYPE"] : "";
if (stripos($tipoConteudo, "application/json") !== 0) {
    json_resposta(["erro" => "Requisição inválida"], 415);
}

if (empty($_SESSION["usuario_id"])) {
    json_resposta(["erro" => "Faça login para salvar o resultado"], 401);
}

$dados = json_decode(file_get_contents("php://input"), true);
if (!is_array($dados)) {
    json_resposta(["erro" => "Dados inválidos"], 400);
}

$idQuiz    = isset($dados["id_quiz"])   ? (int) $dados["id_quiz"]   : 0;
$pontuacao = isset($dados["pontuacao"]) ? (int) $dados["pontuacao"] : -1;
$total     = isset($dados["total"])     ? (int) $dados["total"]     : 0;

if ($idQuiz <= 0 || $total <= 0 || $total > 100 || $pontuacao < 0 || $pontuacao > $total) {
    json_resposta(["erro" => "Dados do resultado inválidos"], 400);
}

try {
    $st = $pdo->prepare("SELECT id FROM quizzes WHERE id = ?");
    $st->execute([$idQuiz]);
    if (!$st->fetch()) {
        json_resposta(["erro" => "Quiz não encontrado"], 404);
    }

    $st = $pdo->prepare(
        "INSERT INTO resultados (id_usuario, id_quiz, pontuacao, total_perguntas) VALUES (?, ?, ?, ?)"
    );
    $st->execute([(int) $_SESSION["usuario_id"], $idQuiz, $pontuacao, $total]);

    json_resposta(["sucesso" => true], 201);

} catch (PDOException $e) {
    error_log("[nausicaa] " . $e->getMessage());
    json_resposta(["erro" => "Erro ao salvar o resultado"], 500);
}
