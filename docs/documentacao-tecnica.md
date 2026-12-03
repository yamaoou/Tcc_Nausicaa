# Documentação técnica — Nausicaä: Biblioteca dos Conflitos

> Modelo com as 16 seções exigidas no planejamento do TCC. O que está entre `[PREENCHER]` depende
> de informação do grupo (prints, testes executados, aprovação do professor). Atualize este arquivo
> durante o desenvolvimento, não só no final.

## 1. Capa e identificação dos integrantes

- Curso: Desenvolvimento de Sistemas — Proz Educação, turma 251BTTDS 03
- Projeto: Nausicaä: Biblioteca dos Conflitos
- Integrantes (Grupo 4): Arthur Barbosa, João Gabriel, Kaio Henrique, Mariana Prates e Victoria
- Professor/orientador: `[PREENCHER]` · Data: `[PREENCHER]`

## 2. Introdução e apresentação do projeto

Nausicaä: Biblioteca dos Conflitos é um site educativo que reúne um acervo de guerras e crises dos
séculos XX e XXI, obras recomendadas, um quiz e um guia de resolução de conflitos. O nome homenageia
o filme *Nausicaä do Vale do Vento* (1984), em que a protagonista busca compreender em vez de destruir.
O conteúdo é administrado por um painel que grava tudo em um banco de dados relacional.

## 3. Problema identificado e justificativa

Conflitos históricos costumam ser estudados de forma isolada e distante da realidade dos estudantes.
O projeto parte da ideia de "do macro ao micro": os mesmos ingredientes das grandes guerras
(interesses opostos, desinformação, discriminação, falta de diálogo) aparecem nas brigas do dia a dia.
Reunir fontes confiáveis, atividades interativas e métodos de mediação em um só lugar ajuda a
aprender com o passado e a lidar com conflitos de forma pacífica.
`[AJUSTAR com o texto aprovado pelo professor]`

## 4. Objetivos

**Geral:** desenvolver um sistema web completo que integre front-end, back-end, API e banco de dados
para ensinar sobre conflitos históricos e sua resolução pacífica.

**Específicos:**
- construir interface em HTML semântico, CSS e JavaScript, responsiva e acessível;
- implementar back-end em PHP com CRUD completo e validação no servidor;
- modelar e implementar banco relacional normalizado (12 tabelas) com script SQL e DER;
- disponibilizar API JSON consumida pelo site;
- aplicar segurança básica (consultas parametrizadas, hash de senha, CSRF, escape de saída);
- versionar com Git/GitHub e documentar tecnicamente.

## 5. Público-alvo

Estudantes do ensino médio e de cursos técnicos, professores que buscam material de apoio e pessoas
interessadas em história e cultura de paz. Administradores: a equipe que mantém o conteúdo.
`[CONFIRMAR]`

## 6. Requisitos

**Funcionais**
- RF01 Consultar acervo de guerras, com texto, fontes e imagem.
- RF02 Filtrar o acervo por século e buscar por termo.
- RF03 Consultar obras com filtro por categoria e busca.
- RF04 Responder a um quiz e ver explicações; guardar a pontuação de usuário logado.
- RF05 Guia de resolução de conflitos (etapas, métodos, simulador de cenários).
- RF06 Salvar favoritos no navegador.
- RF07 Cadastro, login e logout de usuários.
- RF08 Painel do administrador com cadastro, consulta, alteração e exclusão (CRUD) de guerras, obras,
  categorias, vídeos, quizzes e usuários; consulta e exclusão de resultados.

**Não funcionais**
- RNF01 Acessibilidade (navegação por teclado, `aria-*`, respeito a movimento reduzido).
- RNF02 Responsividade (celular e desktop).
- RNF03 Segurança (ver seção 8).
- RNF04 Disponibilidade: se o banco falhar, o site continua com o conteúdo de reserva (`dados.js`).
- RNF05 Manutenibilidade: pastas separadas por responsabilidade e código comentado.
- RNF06 Compatibilidade: PHP 7.3+, MySQL/MariaDB, navegadores atuais.

## 7. Tecnologias utilizadas

HTML5, CSS3, JavaScript (ES2020, sem frameworks), PHP 7.3+ com PDO, MySQL/MariaDB, XAMPP, Git e
GitHub, phpMyAdmin, Mermaid (diagramas em Markdown).

## 8. Arquitetura do sistema

Front-end / aplicação → Back-end / API → Banco de dados.

```
frontend (HTML/CSS/JS) ──fetch JSON──► backend/api (PHP) ──PDO──► MySQL
                                           ▲
painel administrativo (backend/admin) ─────┘
```

- **frontend/**: o que o visitante vê. `js/api.js` busca os dados e inicia o site.
- **backend/api/**: JSON para o site (`dados.php`, `sessao.php`, `resultado.php`).
- **backend/admin/**: CRUD por formulários, restrito a administradores.
- **backend/acesso/**: login, cadastro, sair.
- **backend/includes/** e **backend/config/**: conexão, funções comuns e credenciais (fora do Git).
- **banco/**: script SQL.

**Segurança aplicada:** consultas parametrizadas; `password_hash`; credenciais em arquivo ignorado
pelo Git; validação no servidor; mensagens de erro sem detalhes técnicos (detalhes vão ao log);
proteção CSRF; escape de saída (XSS); verificação de administrador no banco a cada página; links
de imagem/vídeo restritos a `http(s)` ou caminho.

**Decisão justificada:** o painel usa páginas PHP renderizadas no servidor (simples, seguras e
suficientes para o CRUD); o site público consome uma API JSON. Para um futuro app, os endpoints de
escrita em JSON são o próximo passo (ver `guia-futuro-programa.md`).

## 9. Modelo do banco de dados (DER)

Ver [`der.md`](der.md): diagrama, relacionamentos, regras de exclusão, normalização (1FN, 2FN, 3FN)
e dicionário de dados. Script: [`../banco/database.sql`](../banco/database.sql).

## 10. Principais funcionalidades

| Funcionalidade | Onde |
|---|---|
| Acervo de guerras com filtro e busca | `frontend/index.html`, `conteudo.html` |
| Obras com categorias e busca | `frontend/obras.html` |
| Quiz com explicação e resultado salvo | `frontend/index.html` + `backend/api/resultado.php` |
| Guia de soluções (etapas, métodos, simulador) | `frontend/solucoes.html` |
| Favoritos | `frontend/favoritos.html` |
| CRUD de guerras, obras, categorias, vídeos, quizzes, usuários | `backend/admin/` |
| Cadastro e login | `backend/acesso/` |
| Diagnóstico do ambiente | `backend/teste.php` |

## 11. Imagens das interfaces

`[PREENCHER]` Inserir prints (salvar em `docs/prints/`): página inicial, acervo, conteúdo de uma
guerra, obras, soluções, login, painel, formulário de guerra, formulário de quiz, resultados.

## 12. Instruções de instalação e execução

Ver o [README](../README.md#instalação-windows--xampp).

## 13. Testes realizados

Roteiro com 34 casos em [`roteiro-de-testes.md`](roteiro-de-testes.md).
`[PREENCHER]` com o resultado de cada teste e a data de execução.

## 14. Dificuldades encontradas e soluções adotadas

*(rascunho — ajuste com a experiência real do grupo)*

| Dificuldade | Solução |
|---|---|
| Para cada guerra nova era preciso editar o `dados.js` e conectar ao HTML | criado o painel com CRUD; o site passou a ler os dados do banco via API |
| Estrutura de arquivos misturada | separação em `frontend/`, `backend/`, `banco/`, `docs/` |
| Ao favoritar uma obra, outras eram marcadas junto (ids de obras repetidos: `o46` três vezes) | ids únicos no `dados.js` e no banco; aviso automático no console se um id se repetir |
| Campos com listas dentro (séculos, fontes) | normalização: tabelas `guerras_seculos` e `fontes` |
| Senha do banco no código | arquivo `config.php` ignorado pelo Git |
| Imagens pesadas para enviar ao GitHub | otimização (`.webp`), envio por Git (não pelo navegador), capas das obras por link |
| Aba Soluções com aparência diferente das demais | redesenhada no mesmo padrão das outras abas |

## 15. Possibilidades de melhorias futuras

- API JSON de escrita (CRUD) para aplicativo móvel/desktop.
- Transformar em PWA e, depois, empacotar com Capacitor ou Tauri.
- Upload de imagens no painel; hospedar as capas das obras no projeto.
- Favoritos por usuário no banco; recuperação de senha por e-mail.
- Paginação e busca no painel; testes automatizados.

## 16. Conclusão

`[PREENCHER]` Resumir o que foi entregue, os conhecimentos aplicados do curso e os aprendizados do grupo.
