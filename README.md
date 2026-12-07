# Nausicaä: Biblioteca dos Conflitos

Site educativo para aprender com os conflitos do passado e construir a paz no presente.
Reúne um acervo de guerras e crises (texto, fontes e imagens), obras recomendadas, um quiz,
um guia de resolução de conflitos (aba **Soluções**) e um **painel administrativo** para
cadastrar e editar todo esse conteúdo no banco de dados.

Projeto Integrador / TCC — Desenvolvimento de Sistemas.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Front-end | HTML5 semântico, CSS3, JavaScript (sem frameworks) |
| Back-end | PHP 7.3+ (PDO), páginas de CRUD e API JSON |
| Banco de dados | MySQL / MariaDB (12 tabelas relacionadas) |
| Servidor local | XAMPP (Apache + MySQL) |
| Versionamento | Git e GitHub |

Arquitetura: **Front-end (site) → API (PHP) → Banco de dados (MySQL)**.

## Estrutura de pastas

```
nausicaa/
├─ index.html              abre o site (redireciona para frontend/)
├─ frontend/               TUDO o que o visitante vê
│  ├─ index.html, obras.html, conteudo.html, favoritos.html, sobre.html, solucoes.html, conta.html
│  ├─ css/style.css        estilos (um arquivo; seções comentadas)
│  ├─ js/dados.js          textos e conteúdo de reserva (usado se o banco falhar)
│  ├─ js/script.js         comportamento do site (busca, carrossel, quiz, obras, favoritos)
│  ├─ js/solucoes.js       monta a aba Soluções
│  ├─ js/conta.js          perfil local demonstrativo do front-end
│  ├─ manifest.webmanifest, sw.js, icon.svg  instalação PWA e cache offline
│  ├─ js/api.js            liga o site ao back-end (única configuração: caminho do backend)
│  └─ img/                 imagens do site
├─ backend/                TUDO o que roda no servidor
│  ├─ config/              config.php (senha do banco, fora do Git) e config.exemplo.php
│  ├─ includes/            conexão com o banco, funções comuns, topo/rodapé do painel
│  ├─ acesso/              login, cadastro e sair
│  ├─ admin/               painel e CRUD (guerras, obras, categorias, vídeos, quizzes, resultados, usuários)
│  ├─ api/                 JSON para o site (dados.php, sessao.php, resultado.php)
│  ├─ assets/painel.css    estilo do painel
│  └─ teste.php            diagnóstico de PHP, MySQL e tabelas
├─ banco/database.sql      script de criação do banco + conteúdo inicial
└─ docs/                   documentação técnica, DER, análise, roteiro de testes
```

## Instalação (Windows + XAMPP)

1. Copie a pasta `nausicaa` para `C:\xampp\htdocs\`.
2. No painel do XAMPP, ligue **Apache** e **MySQL**.
3. Abra `http://localhost/phpmyadmin`, aba **Importar**, escolha `banco/database.sql` e execute.
   (Cria o banco `nausicaa` com as tabelas e o conteúdo inicial.)
4. Confira `backend/config/config.php`. O padrão do XAMPP (usuário `root`, senha vazia) já funciona.
   Se você baixou do GitHub, copie `config.exemplo.php` para `config.php` primeiro.
5. Abra `http://localhost/nausicaa/backend/teste.php`: tudo deve aparecer em verde.
6. Abra `http://localhost/nausicaa/` para ver o site.

## Publicação rápida no Vercel (front-end/PWA)

1. Importe este repositório no Vercel.
2. Em **Root Directory**, escolha `frontend`.
3. Em Framework Preset, selecione **Other**; deixe Build Command e Output Directory vazios.
4. Faça o Deploy. O site será publicado como PWA e poderá ser instalado pelo Chrome.
5. O login demonstrativo do front-end salva um perfil somente neste navegador. O painel PHP/MySQL não roda no Vercel; para login real, use hospedagem com PHP + MySQL.

## Como usar o painel

1. Acesse `http://localhost/nausicaa/backend/acesso/cadastro.php` e crie a sua conta.
   **O primeiro usuário cadastrado vira administrador.**
2. Entre em `http://localhost/nausicaa/backend/acesso/login.php`.
3. No painel cadastre, edite ou exclua guerras, obras, categorias, vídeos, quizzes e usuários.
   O que for salvo aparece sozinho no site.

Usuários comuns (não administradores) podem criar conta e entrar pelo quiz do site para guardar
a pontuação; o administrador vê esses dados em **Resultados**.

## Segurança

- Consultas parametrizadas (PDO, sem concatenar SQL) em todo o back-end.
- Senhas com `password_hash` / `password_verify`.
- Credenciais do banco em `backend/config/config.php`, listado no `.gitignore`.
- Validação no servidor de todos os formulários; erros mostrados sem detalhes técnicos.
- Proteção CSRF nos formulários do painel; texto escapado na tela (XSS).
- Painel restrito a administradores (verificado no banco a cada página).
- Links de imagem e vídeo aceitos só como `http(s)://` ou caminho de arquivo.
- `config/` e `includes/` bloqueadas para acesso direto pelo navegador (`.htaccess`); `teste.php` só responde no próprio computador.
- `.gitignore` reforçado: senhas, chaves, backups, logs e vídeos pesados não vão para o GitHub.

## Documentação

- [Documentação técnica](docs/documentacao-tecnica.md) (modelo com as 16 seções do TCC)
- [DER e dicionário de dados](docs/der.md)
- [Análise estrutural do site](docs/analise-estrutural.md)
- [Roteiro de testes](docs/roteiro-de-testes.md)
- [Aplicativo desktop para Windows](desktop/README.md) (Electron + PHP local + MySQL do XAMPP)
- [Guia para transformar o site em programa](docs/guia-futuro-programa.md)
- [Publicação (Vercel, hospedagem PHP) e checklist de segurança](docs/publicacao.md)

## Imagens e peso do repositório

Mantenha as imagens otimizadas (`.webp`, até 1600 px, 150–300 KB). Detalhes em `frontend/img/README.md`.

## Integrantes

Grupo 4 — Arthur Barbosa e João Gabriel.
