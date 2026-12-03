# Roteiro de testes

Use este roteiro para a seção **13. Testes realizados** da documentação. Execute cada teste,
marque `[x]` quando passar e anote qualquer problema na coluna **Observação** (acrescente-a na sua cópia).

Ambiente de teste: XAMPP (Apache + MySQL), navegador `[PREENCHER]`, data `[PREENCHER]`.

| ID | Área | Passos | Resultado esperado | OK |
|---|---|---|---|---|
| T01 | Instalação | Importar `banco/database.sql` no phpMyAdmin | Banco `nausicaa` criado com 12 tabelas | [ ] |
| T02 | Instalação | Abrir `backend/teste.php` | Todas as linhas em verde; guerras com 8 registros e obras com 48 | [ ] |
| T03 | Instalação | Parar o MySQL e abrir `teste.php` | Mensagem "O MySQL não está respondendo" (sem expor senha) | [ ] |
| T04 | Acesso | Cadastrar o primeiro usuário em `acesso/cadastro.php` | Conta criada como administrador | [ ] |
| T05 | Acesso | Cadastrar com e-mail repetido, senha curta e senhas diferentes | Cada caso mostra uma mensagem de erro e não grava | [ ] |
| T06 | Acesso | Entrar com senha errada | "E-mail ou senha incorretos" | [ ] |
| T07 | Acesso | Abrir `admin/painel.php` sem login | Redireciona para o login | [ ] |
| T08 | Acesso | Entrar com usuário comum e abrir `admin/painel.php` | Acesso negado (403) | [ ] |
| T09 | Guerras | Cadastrar guerra com nome, séculos e fontes `Título | https://...` | Aparece na lista; fontes e séculos gravados em tabelas próprias | [ ] |
| T10 | Guerras | Salvar sem nome e sem século; fonte sem link | Mensagens de erro; nada é gravado; campos digitados continuam no formulário | [ ] |
| T11 | Guerras | Editar a guerra (trocar século, remover uma fonte) | Alteração refletida na lista e no site | [ ] |
| T12 | Guerras | Excluir a guerra | Some da lista; fontes e séculos também (CASCADE) | [ ] |
| T13 | Obras | Cadastrar obra com categoria | Aparece na lista e em `obras.html` | [ ] |
| T14 | Obras | Informar link `javascript:alert(1)` na obra | Rejeitado: "use um endereço http(s)" | [ ] |
| T15 | Obras | Buscar por título/autor na lista do painel | Mostra só os resultados | [ ] |
| T16 | Categorias | Excluir categoria que possui obras | Bloqueado: "existem obras nesta categoria" | [ ] |
| T17 | Categorias | Criar categoria com identificador repetido ou com maiúsculas/espaços | Mensagem de erro | [ ] |
| T18 | Vídeos | Cadastrar vídeo sem guerra e outro com guerra | Só o sem guerra vai para a página inicial | [ ] |
| T19 | Quizzes | Criar quiz com 2 perguntas e 4 alternativas cada | Quiz salvo com perguntas e alternativas | [ ] |
| T20 | Quizzes | Pergunta sem alternativa correta marcada | Mensagem de erro; nada é gravado (transação) | [ ] |
| T21 | Quizzes | Editar quiz: adicionar e remover pergunta | Lista reflete a mudança | [ ] |
| T22 | Usuários | Tentar excluir ou rebaixar a própria conta | Bloqueado | [ ] |
| T23 | Usuários | Criar usuário e depois alterar a senha na edição | Novo login funciona com a senha nova | [ ] |
| T24 | Integração | Cadastrar guerra no painel e abrir a página inicial | Guerra aparece no acervo e em `conteudo.html?id=aN` | [ ] |
| T25 | Integração | Abrir o console do navegador no site | Mensagem "conteúdo carregado de: banco de dados" | [ ] |
| T26 | Integração | Parar o MySQL e recarregar o site | Site continua funcionando com o `dados.js` ("arquivo") | [ ] |
| T27 | Integração | Terminar o quiz sem login | Aparece "entre na sua conta" com link | [ ] |
| T28 | Integração | Terminar o quiz logado e abrir `admin/resultados.php` | "Resultado salvo" e registro na lista | [ ] |
| T29 | Segurança | Enviar `<script>` no nome de uma guerra | Aparece como texto; nada executa | [ ] |
| T30 | Segurança | Enviar formulário do painel sem o token (editar o HTML) | "Requisição inválida" | [ ] |
| T31 | Segurança | Verificar no GitHub se `config.php` está ausente | Arquivo não aparece no repositório | [ ] |
| T32 | Front-end | Abrir o site em tela de celular (menos de 600 px) | Layout se reorganiza; aba Soluções legível | [ ] |
| T33 | Front-end | Aba Soluções: abrir etapas, escolher uma situação e uma opção do simulador | Respostas aparecem sem recarregar a página | [ ] |
| T34 | Favoritos | Favoritar "Plataforma" em `obras.html` e abrir `favoritos.html` | Só ela é marcada e listada (Tempos Modernos e A Idade da Terra não) | [ ] |

## Evidências

Para cada teste importante, guarde um print (nome do arquivo = ID do teste) em `docs/prints/`.
Eles servem também para a seção **11. Imagens das interfaces**.