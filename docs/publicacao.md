# Publicação do Nausicaä (Vercel + PWA)

## Publicar rapidamente no Vercel

1. Entre em https://vercel.com e escolha **Add New → Project**.
2. Importe o repositório `yamaoou/Tcc_Nausicaa`.
3. Em **Root Directory**, selecione `frontend`.
4. Em **Framework Preset**, selecione **Other**.
5. Deixe Build Command e Output Directory vazios (site estático).
6. Clique em **Deploy**.

O Vercel publica o front-end em HTTPS. O `api.js` desativa automaticamente as chamadas PHP fora do localhost. O service worker guarda arquivos estáticos para uso offline; não guarda senhas, sessões nem resultados privados.

## Login no front-end publicado

A página `conta.html` oferece um perfil demonstrativo local. Ele fica salvo no armazenamento do navegador em que foi criado. Não é uma conta real: não sincroniza entre dispositivos, não protege dados privados e pode ser apagado ao limpar os dados do site. A senha fica armazenada como hash local, mas isso não transforma a solução em autenticação segura de servidor.

## O que não funciona no Vercel estático

O Vercel não executa os arquivos PHP tradicionais deste repositório nem fornece o MySQL usado pelo painel. Portanto, o painel administrativo, o login PHP e a gravação dos resultados do quiz não funcionarão nessa publicação estática.

Para autenticação real e painel, hospede o projeto completo em um serviço com PHP + MySQL ou mantenha o front-end no Vercel e migre o back-end para uma API hospedada separadamente (com CORS e autenticação configurados).

## Atualizar o site

Depois de alterar arquivos e enviar um commit para a branch conectada ao Vercel, um novo deploy será feito automaticamente. Para atualizar manualmente, abra o projeto no Vercel e use **Deployments → Redeploy**.

## Instalar como programa (PWA)

1. Abra o endereço publicado no Chrome ou Edge.
2. Aguarde a primeira visita terminar para o cache inicial ser criado.
3. Clique no ícone **Instalar Nausicaä** na barra de endereço (ou menu ⋮ → **Instalar página como app**).
4. Confirme. O Nausicaä passa a abrir em uma janela própria e pode ser fixado na barra de tarefas.

No Android, abra no Chrome → menu ⋮ → **Instalar app** ou **Adicionar à tela inicial**.

O modo offline depende de uma primeira visita com internet. Páginas e arquivos estáticos já armazenados podem abrir sem conexão; recursos externos (fontes, vídeos e imagens hospedadas fora do projeto) podem continuar exigindo internet.

## Publicação com PHP + MySQL

Se precisar de login real, painel e resultados sincronizados, use hospedagem com PHP + MySQL. Importe `banco/database.sql`, configure `backend/config/config.php` com as credenciais do servidor e mantenha o back-end no mesmo domínio sempre que possível. Não publique as credenciais do banco no GitHub.
