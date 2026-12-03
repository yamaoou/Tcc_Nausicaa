# Publicação do site (Vercel e hospedagem PHP)

## Resposta curta

- **O visitante não precisa de login** para ver o site. Login existe só para o **painel (administrador)** e para
  **guardar a pontuação do quiz**. Ambos dependem do back-end (PHP + MySQL).
- O **Vercel** hospeda muito bem o **front-end** (pasta `frontend/`), mas **não roda PHP nativamente** e **não
  tem MySQL**. Sem back-end, o site funciona em "modo vitrine" (conteúdo do `js/dados.js`), sem painel e sem login.

## Três formas de publicar

| Opção | Onde fica cada parte | Login/painel | Esforço |
|---|---|---|---|
| **A. Tudo em hospedagem com PHP + MySQL** (recomendada para o TCC) | site + PHP + banco no mesmo lugar | funciona | baixo |
| **B. Só o front-end no Vercel ("vitrine")** | `frontend/` no Vercel | **não** funciona | muito baixo |
| **C. Front no Vercel + back-end em outra hospedagem** | dois endereços diferentes | funciona, com ajustes | alto |

**A.** Envie o projeto inteiro por FTP/gerenciador de arquivos da hospedagem, importe `banco/database.sql` pelo
phpMyAdmin da hospedagem, crie `backend/config/config.php` com os dados do MySQL de lá e crie a sua conta
de administrador. O `BACKEND` do `api.js` continua `'../backend/'`.

**B.** No Vercel, importe o repositório e defina **Root Directory = `frontend`**. No `frontend/js/api.js`
deixe `var BACKEND = '';`. Não é preciso `vercel.json`.

**C.** Exige: `BACKEND` com o endereço completo (`https://seu-backend/backend/`), CORS no PHP e cookies de sessão
com `SameSite=None; Secure` em HTTPS. Navegadores costumam bloquear cookies entre domínios diferentes, então o login
pode falhar. Só escolha esta opção se for necessário.

## Sobre o PHP no Vercel

Os ambientes oficiais do Vercel para funções são Node.js, Bun, Python, Go, Ruby, Rust e Wasm. PHP só existe
por runtime comunitário (`vercel-php`), as funções têm sistema de arquivos somente leitura (só `/tmp` é gravável)
e o Vercel não oferece MySQL. Por isso as sessões de login do PHP e o banco não são uma boa combinação com ele.

## "Login do Vercel" (outra coisa)

O Vercel tem a *Deployment Protection*, uma tela de login **da própria plataforma** que protege os endereços de
**pré-visualização** (previews) e só deixa entrar quem tem conta no projeto. No plano gratuito o endereço de produção
fica público. Se um colega abrir um preview e cair numa tela de login do Vercel, é isso: não é o login do site.

## Checklist de segurança antes de publicar

- [ ] `backend/config/config.php` **não** está no GitHub (confira em github.com → pasta `backend/config`).
- [ ] Trocar a senha do MySQL (a do XAMPP é vazia: não use em servidor público).
- [ ] **Criar a conta de administrador logo após importar o banco**, antes de divulgar o endereço
      (o primeiro cadastro vira administrador).
- [ ] Apagar `backend/teste.php` do servidor.
- [ ] Usar HTTPS.
- [ ] Desligar a exibição de erros do PHP (`display_errors = Off`); os erros ficam no log do servidor.
- [ ] Conferir `git status` antes de cada commit: nada de senha, `.env`, backup ou `.mp4`.

## Se uma senha já foi enviada ao GitHub

1. **Troque a senha imediatamente** (apagar o arquivo depois não basta: ele fica no histórico).
2. `git rm --cached backend/config/config.php` e faça um novo commit.
3. Se o repositório for público, considere reescrever o histórico ou criar um repositório novo.
