<?php
// Conexão com o MySQL (PDO).
// Os dados de acesso ficam em ../config/config.php, que NÃO vai para o GitHub.

$arquivoConfig = __DIR__ . "/../config/config.php";

if (!is_file($arquivoConfig)) {
    http_response_code(500);
    die("Configuração ausente: copie backend/config/config.exemplo.php para backend/config/config.php e preencha os dados do MySQL.");
}

$config = require $arquivoConfig;

try {
    $pdo = new PDO(
        "mysql:host=" . $config["host"] . ";dbname=" . $config["banco"] . ";charset=utf8mb4",
        $config["usuario"],
        $config["senha"],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log("[nausicaa] Falha na conexão: " . $e->getMessage());

    if (defined("MODO_TESTE")) {   // o teste.php quer ver o motivo
        throw $e;
    }

    http_response_code(500);
    die("Erro ao conectar com o banco de dados. Abra backend/teste.php para ver o motivo.");
}

unset($config);   // a senha não fica guardada em variável depois de conectar
