<?php
// MODELO de configuração do banco de dados.
//
// Como usar:
//   1. Copie este arquivo e salve a cópia com o nome  config.php  (na mesma pasta).
//   2. Preencha com os dados do SEU MySQL.
//
// O arquivo config.php NÃO vai para o GitHub (está no .gitignore).
// Nunca coloque senhas neste arquivo de exemplo.

return [
    "host"    => "localhost",   // se o MySQL usa a porta 3307: "localhost;port=3307"
    "banco"   => "nausicaa",
    "usuario" => "root",        // padrão do XAMPP
    "senha"   => "",            // padrão do XAMPP é vazia
];
