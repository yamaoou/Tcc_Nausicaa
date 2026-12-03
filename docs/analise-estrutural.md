# Análise estrutural do site

## 1. Como o site funciona hoje

```
Visitante ──► frontend (HTML + CSS + JS)
                 │  js/api.js: fetch("../backend/api/dados.php")
                 ▼
              backend/api (PHP + PDO) ──► MySQL (banco "nausicaa")
                 ▲
Administrador ──► backend/admin (formulários PHP: CRUD) ──┘
```

- As páginas HTML são "cascas": o conteúdo é montado pelo `script.js` a partir do objeto
  `window.DADOS`.
- `js/dados.js` guarda os textos fixos (menus, textos das abas, carrossel) e uma cópia do conteúdo.
- `js/api.js` troca guerras, obras, categorias, quiz e vídeo pelos dados do banco antes de iniciar
  o `script.js`. Se o banco não responder, o site usa o `dados.js` (modo reserva).

## 2. Inventário

| Arquivo | Linhas | Função |
|---|---|---|
| `frontend/js/script.js` | 568 | comportamento de todas as páginas |
| `frontend/js/dados.js` | 552 | textos e conteúdo de reserva |
| `frontend/js/solucoes.js` | 160 | monta a aba Soluções |
| `frontend/js/api.js` | 103 | liga o site ao back-end |
| `frontend/css/style.css` | 493 | todos os estilos |
| `backend/api/dados.php` | 183 | entrega o banco ao site em JSON |
| `banco/database.sql` | 345 | tabelas e conteúdo inicial |

## 3. O site usa alguma API de IA?

**Não.** Foi feita busca em todos os arquivos (`dados.js`, `script.js`, `solucoes.js`, `style.css`
e os 6 HTML) por OpenAI, Anthropic/Claude, Gemini, ChatGPT, GPT, LLM, chaves de API, tokens,
`Bearer` e similares. Os únicos resultados foram palavras comuns ("Secretaria", "Agente Secreto").

O código **não faz nenhuma chamada de rede** (`fetch`, `XMLHttpRequest`) além da introduzida agora
pelo `api.js` para o próprio back-end. As únicas conexões externas são:

| Recurso | Uso | Observação |
|---|---|---|
| Google Fonts | fontes Archivo e Newsreader | depende de internet; envia IP do visitante ao Google (LGPD) |
| Imagens de outros sites (Amazon, Letterboxd, Google/gstatic, Wikimedia) | capas das 48 obras | podem sair do ar; ver item 4.4 |
| YouTube (iframe) | vídeo do projeto | link, sem arquivo pesado |

Não há chaves, senhas ou tokens no código do front-end.

## 4. Achados e recomendações

### 4.1 Corrigidos nesta versão

| # | Achado | Solução |
|---|---|---|
| 1 | Três obras com o mesmo id `o46` no `dados.js` (Tempos Modernos, A Idade da Terra e Plataforma): ao favoritar uma, as três eram marcadas | ids corrigidos para `o46`, `o47` e `o48` no `dados.js` e no banco; o `api.js` avisa no console se algum id voltar a repetir |
| 2 | `solucoes.html` terminava com um `s` solto depois de `</html>` | removido |
| 3 | Aba Soluções com layout diferente das demais (hero, menu fixo, cartões, 7 estilos de bloco) | refeita no padrão das outras abas (cabeçalho + coluna de leitura); CSS dessa aba caiu de 156 para 49 linhas |
| 4 | Fontes e séculos guardados como lista dentro de um campo (fere a 1ª forma normal) | tabelas `fontes` e `guerras_seculos` |
| 5 | Senha do banco escrita no código | `backend/config/config.php` fora do Git |
| 6 | Tabela `resultados` sem uso | o quiz grava a pontuação de quem estiver logado |
| 7 | Arquivos misturados na mesma pasta | separados em `frontend/`, `backend/`, `banco/`, `docs/` |

### 4.2 Pendências de conteúdo (você precisa preencher)

| Onde | O que falta |
|---|---|
| `dados.js` → Sobre → "Créditos das imagens" | texto de preenchimento: informar autor, fonte e licença de cada imagem |
| `dados.js` → Soluções → caso → `fonte` | `[Indicar título, autor e ano do material didático usado]` aparece na página |
| `index`, `obras`, `conteudo`, `sobre`, `solucoes` | `<meta name="description">` com texto entre colchetes (afeta Google e compartilhamento) |
| `frontend/img/` | as imagens locais precisam ser colocadas nessa pasta |

### 4.3 Pontos fortes

- Acessibilidade bem cuidada: link "pular para o conteúdo", `aria-live`, `aria-pressed`, `lang="pt-BR"`,
  respeito a `prefers-reduced-motion`.
- Todo texto inserido na página passa por escape (`esc()`), reduzindo risco de XSS.
- Separação clara entre dados (`dados.js`) e apresentação (`script.js`), o que facilitou ligar o banco.
- Tema por aba com variáveis CSS (`data-tema`), sem repetir regras.

### 4.4 Riscos e melhorias recomendadas

| Prioridade | Item | Recomendação |
|---|---|---|
| Alta | Capas das obras vêm de sites de terceiros (algumas são miniaturas do Google) | baixar e otimizar as capas para `frontend/img/obras/` (ou usar a API da Wikimedia/Open Library) |
| Alta | Favoritos ficam só no navegador (`localStorage`) | tabela `favoritos` por usuário, para sincronizar entre aparelhos |
| Média | `script.js` concentra todas as páginas | separar em módulos (busca, quiz, obras, favoritos) quando o site virar programa |
| Média | Painel gera HTML no servidor; não há API JSON de escrita | criar endpoints JSON de CRUD antes de fazer app mobile/desktop |
| Média | Imagens e vídeo por caminho/link digitado | upload de arquivo no painel, com validação de tipo e tamanho |
| Baixa | Google Fonts externo | hospedar as fontes no projeto |
| Baixa | Sem paginação nas listas do painel | só necessário se o acervo crescer muito |

## 5. Mudança na aba Soluções

Antes: banner com ilustração, menu fixo em pílulas, 4 cartões com ícone, abas de etapas com barra de
progresso, cartões coloridos por método, bloco preto de citação.
Depois: cabeçalho idêntico ao de Sobre e Obras, coluna de leitura única e listas numeradas no mesmo
estilo da lista "Reflexão" da página inicial. Etapas e cenários abrem e fecham (`<details>`, sem
JavaScript). O **conteúdo não mudou**: todo o texto continua vindo do `dados.js`.
