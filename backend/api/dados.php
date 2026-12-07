<?php
require_once __DIR__ . "/../includes/conexao.php";

// Entrega ao site (js/api.js) o que está no banco, no mesmo formato do js/dados.js:
//   ACERVO  <- tabelas guerras + guerras_seculos + fontes  (id do site = "a" + id do banco, ex.: a3)
//   OBRAS   <- tabelas obras + categorias                   (id do site = "o" + id do banco)
//   CATEGORIAS <- tabela categorias
//   QUIZ    <- primeiro quiz, com perguntas e alternativas
//   VIDEO   <- primeiro vídeo sem guerra vinculada
// Tudo o que não vem daqui (textos, carrossel, categorias) continua no dados.js.

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

// Quebra um texto em parágrafos (separados por linha em branco)
function paragrafos($texto)
{
    $texto = str_replace(["\r\n", "\r"], "\n", (string) $texto);
    $saida = [];
    foreach (preg_split('/\n[ \t]*\n+/', $texto) as $p) {
        $p = trim($p);
        if ($p !== "") {
            $saida[] = $p;
        }
    }
    return $saida;
}

function txt($valor)
{
    return $valor === null ? "" : (string) $valor;
}

try {

    $saida = [];

    /* ---------- ACERVO (guerras) ---------- */
    $acervo = [];
    $indice = 0;

    // séculos e fontes de todas as guerras (2 consultas, agrupadas por guerra)
    $seculosPorGuerra = [];
    foreach ($pdo->query("SELECT id_guerra, id_seculo FROM guerras_seculos ORDER BY id_seculo")->fetchAll() as $r) {
        $seculosPorGuerra[$r["id_guerra"]][] = (int) $r["id_seculo"];
    }

    $fontesPorGuerra = [];
    foreach ($pdo->query("SELECT id_guerra, titulo, url FROM fontes ORDER BY id_guerra, ordem, id")->fetchAll() as $r) {
        $fontesPorGuerra[$r["id_guerra"]][] = ["titulo" => $r["titulo"], "url" => $r["url"]];
    }

    foreach ($pdo->query("SELECT * FROM guerras ORDER BY id")->fetchAll() as $g) {

        $secs = isset($seculosPorGuerra[$g["id"]]) ? $seculosPorGuerra[$g["id"]] : [21];

        $corpo = paragrafos($g["texto"]);
        if (txt($g["causas"]) !== "") {
            $corpo[] = "Causas: " . trim($g["causas"]);
        }
        if (txt($g["consequencias"]) !== "") {
            $corpo[] = "Consequências: " . trim($g["consequencias"]);
        }
        if (!$corpo && txt($g["descricao"]) !== "") {
            $corpo[] = $g["descricao"];
        }

        $acervo[] = [
            "id"        => "a" . $g["id"],
            "nucleo"    => chr(65 + ($indice % 26)),
            "nome"      => $g["nome"],
            "secs"      => $secs,
            "titulo"    => txt($g["titulo"]) !== "" ? $g["titulo"] : $g["nome"],
            "periodo"   => txt($g["periodo"]),
            "descricao" => txt($g["descricao"]),
            "imagem"    => txt($g["imagem"]),
            "corpo"     => $corpo,
            "fontes"    => isset($fontesPorGuerra[$g["id"]]) ? $fontesPorGuerra[$g["id"]] : [],
            "materiais" => [],
        ];
        $indice++;
    }

    if ($acervo) {
        $saida["ACERVO"] = $acervo;
    }

    /* ---------- OBRAS ---------- */
    $obras = [];

    foreach ($pdo->query(
        "SELECT o.*, c.slug FROM obras o JOIN categorias c ON c.id = o.id_categoria ORDER BY o.id"
    )->fetchAll() as $o) {
        $obras[] = [
            "id"        => "o" . $o["id"],
            "categoria" => $o["slug"],
            "titulo"    => $o["titulo"],
            "autor"     => txt($o["autor"]),
            "ano"       => txt($o["ano"]),
            "descricao" => txt($o["descricao"]),
            "imagem"    => ((int) $o["id"] === 1) ? "https://filmartgallery.com/cdn/shop/products/Schindlers-List-Vintage-Movie-Poster-Original_63433963_5000x.jpg?v=1771934261" : (((int) $o["id"] === 2) ? "https://sothebys-md.brightspotcdn.com/dims4/default/68eb9b7/2147483647/strip/true/crop/2400x2400%2B0%2B0/resize/800x800%21/quality/90/?url=http%3A%2F%2Fsothebys-brightspot.s3.amazonaws.com%2Fmedia-desk%2Fc6%2F22%2F54e9fed8400d8f383ab541dff1a0%2Fdr-strangelove.jpg" : txt($o["imagem"])),
            "link"      => txt($o["link"]),
        ];
    }

    if ($obras) {
        $saida["OBRAS"] = $obras;
    }

    /* ---------- CATEGORIAS ---------- */
    $categorias = [];
    foreach ($pdo->query("SELECT slug, nome FROM categorias ORDER BY id")->fetchAll() as $c) {
        $categorias[] = ["id" => $c["slug"], "nome" => $c["nome"]];
    }
    if ($categorias) {
        $saida["CATEGORIAS"] = $categorias;
    }

    /* ---------- QUIZ (o primeiro) ---------- */
    $quiz = $pdo->query("SELECT id FROM quizzes ORDER BY id LIMIT 1")->fetch();

    if ($quiz) {

        $saida["QUIZ_ID"] = (int) $quiz["id"];   // usado para guardar o resultado do usuário

        $st = $pdo->prepare("SELECT * FROM perguntas WHERE id_quiz = ? ORDER BY id");
        $st->execute([$quiz["id"]]);
        $lista = [];

        foreach ($st->fetchAll() as $p) {

            $sa = $pdo->prepare("SELECT texto, correta FROM alternativas WHERE id_pergunta = ? ORDER BY id");
            $sa->execute([$p["id"]]);

            $opcoes  = [];
            $correta = -1;

            foreach ($sa->fetchAll() as $k => $a) {
                $opcoes[] = $a["texto"];
                if ($correta < 0 && (int) $a["correta"] === 1) {
                    $correta = $k;
                }
            }

            // pergunta sem alternativa correta não entra no quiz do site
            if (count($opcoes) < 2 || $correta < 0) {
                continue;
            }

            $item = [
                "pergunta"   => $p["enunciado"],
                "opcoes"     => $opcoes,
                "correta"    => $correta,
                "explicacao" => txt($p["explicacao"]),
            ];

            if ($p["id_guerra"] !== null) {
                $item["tema"] = "a" . $p["id_guerra"];
            }

            $lista[] = $item;
        }

        if ($lista) {
            $saida["QUIZ"] = $lista;
        }
    }

    /* ---------- VÍDEO da página inicial ---------- */
    $video = $pdo->query("SELECT descricao, url FROM videos WHERE id_guerra IS NULL ORDER BY id LIMIT 1")->fetch();

    if ($video) {
        $saida["VIDEO"] = ["src" => $video["url"], "legenda" => txt($video["descricao"])];
    }

    echo json_encode((object) $saida, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    error_log("[nausicaa] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao carregar os dados"]);
}
