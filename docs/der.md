# Modelo do banco de dados (DER)

Script de criação e carga inicial: [`banco/database.sql`](../banco/database.sql).

## Diagrama Entidade-Relacionamento

```mermaid
erDiagram
    USUARIOS  ||--o{ RESULTADOS : realiza
    QUIZZES   ||--o{ RESULTADOS : "recebe"
    QUIZZES   ||--|{ PERGUNTAS : contem
    PERGUNTAS ||--|{ ALTERNATIVAS : tem
    GUERRAS   ||--o{ FONTES : "cita"
    GUERRAS   ||--|{ GUERRAS_SECULOS : "ocorre em"
    SECULOS   ||--o{ GUERRAS_SECULOS : "inclui"
    GUERRAS   |o--o{ VIDEOS : ilustra
    GUERRAS   |o--o{ QUIZZES : "tema de"
    GUERRAS   |o--o{ PERGUNTAS : "tema de"
    CATEGORIAS ||--o{ OBRAS : classifica

    USUARIOS { int id PK  varchar nome  varchar email  varchar senha  enum tipo  timestamp criado_em }
    SECULOS { int id PK  varchar nome }
    GUERRAS { int id PK  varchar nome  varchar titulo  varchar periodo  text descricao  text causas  text consequencias  mediumtext texto  varchar imagem }
    GUERRAS_SECULOS { int id_guerra PK,FK  int id_seculo PK,FK }
    FONTES { int id PK  int id_guerra FK  varchar titulo  varchar url  int ordem }
    VIDEOS { int id PK  varchar titulo  text descricao  varchar url  int id_guerra FK }
    CATEGORIAS { int id PK  varchar slug  varchar nome }
    OBRAS { int id PK  varchar titulo  varchar autor  int id_categoria FK  varchar ano  text descricao  varchar imagem  varchar link }
    QUIZZES { int id PK  varchar titulo  text descricao  int id_guerra FK }
    PERGUNTAS { int id PK  int id_quiz FK  int id_guerra FK  text enunciado  text explicacao }
    ALTERNATIVAS { int id PK  int id_pergunta FK  text texto  tinyint correta }
    RESULTADOS { int id PK  int id_usuario FK  int id_quiz FK  int pontuacao  int total_perguntas  timestamp data_realizacao }
```

## Relacionamentos

| Relação | Tipo | Regra de exclusão |
|---|---|---|
| guerras → fontes | 1:N | apagar a guerra apaga as fontes (CASCADE) |
| guerras ↔ seculos | N:N (`guerras_seculos`) | CASCADE |
| categorias → obras | 1:N | **RESTRICT**: não apaga categoria que tenha obras |
| guerras → videos, quizzes, perguntas | 1:N opcional | SET NULL (o vídeo/quiz continua, sem tema) |
| quizzes → perguntas → alternativas | 1:N : 1:N | CASCADE |
| usuarios → resultados ← quizzes | 1:N | CASCADE |

## Normalização aplicada

- **1ª forma normal:** nenhum campo guarda lista. Os séculos (antes `"20,21"`) e as fontes
  (antes várias linhas num texto) viraram tabelas próprias.
- **2ª forma normal:** `guerras_seculos` tem chave composta e nenhum outro atributo, então não há
  dependência parcial. As demais tabelas têm chave simples.
- **3ª forma normal:** o nome da categoria existe uma única vez (`categorias`); `obras` guarda só
  `id_categoria`. Nada depende de campos que não sejam a chave.
- Campos de texto longo (`guerras.texto`, `perguntas.enunciado`) são documentos, não listas de
  dados; por isso permanecem como um campo.

## Dicionário de dados (resumo)

| Tabela | Finalidade | Campos principais |
|---|---|---|
| usuarios | contas de acesso | `email` único, `senha` (hash), `tipo` (admin/usuario) |
| seculos | séculos 20 e 21 | `id` = número do século |
| guerras | acervo de conflitos | `nome`, `periodo`, `texto` (parágrafos separados por linha em branco) |
| guerras_seculos | liga guerra a século | chave composta |
| fontes | referências de cada guerra | `titulo`, `url`, `ordem` |
| categorias | agrupam obras | `slug` único (usado nos filtros do site) |
| obras | filmes, livros e outras obras | `id_categoria`, `ano` (texto: aceita "séc. IV a.C.") |
| videos | vídeos | sem guerra = vídeo da página inicial |
| quizzes / perguntas / alternativas | quiz | uma alternativa correta por pergunta |
| resultados | pontuação de usuários logados | `pontuacao`, `total_perguntas`, `data_realizacao` |

## Operações SQL usadas

- **INSERT / UPDATE / DELETE:** formulários do painel (`backend/admin/*.php`) e `api/resultado.php`.
- **SELECT com JOIN e subconsulta:** listagens do painel e `api/dados.php`.
- Todas com parâmetros (`?`), via PDO.
