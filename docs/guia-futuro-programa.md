# Guia: transformar o site em um programa

## 1. Mapa: onde mexer para cada mudança

| Quero... | Arquivo |
|---|---|
| mudar um texto fixo (menu, abas, rodapé) | `frontend/js/dados.js` → `TEXTOS` |
| cadastrar/editar guerra, obra, vídeo, quiz | painel (`backend/admin/`) |
| mudar cores ou espaçamentos | `frontend/css/style.css` (variáveis no topo; temas por aba em "TEMAS POR ABA") |
| mudar como uma página é montada | `frontend/js/script.js` (uma função por parte da página) |
| mudar a aba Soluções | `frontend/js/solucoes.js` (e o texto em `dados.js` → `TEXTOS.solucoes`) |
| trocar o endereço do back-end | primeira linha de configuração de `frontend/js/api.js` (`BACKEND`) |
| trocar senha/usuário do MySQL | `backend/config/config.php` |
| criar nova tabela | `banco/database.sql` + página em `backend/admin/` (copie `categorias.php`, a mais simples) |
| criar novo dado para o site | `backend/api/dados.php` (devolve JSON) e `frontend/js/api.js` (aplica) |

## 2. API disponível hoje

| Endereço (`backend/api/`) | Método | Função |
|---|---|---|
| `dados.php` | GET | acervo, obras, categorias, quiz e vídeo em JSON (público) |
| `sessao.php` | GET | informa se há usuário logado |
| `resultado.php` | POST (JSON) | grava a pontuação do quiz (exige login) |

Contrato do `dados.php`: devolve as mesmas estruturas do `dados.js` (`ACERVO`, `OBRAS`, `QUIZ`,
`CATEGORIAS`, `VIDEO`), mais `QUIZ_ID`. Por isso qualquer cliente novo (app, outro site) pode usá-lo
sem mudar o formato.

## 3. Caminhos para virar "programa"

| Opção | O que é | Esforço | Quando escolher |
|---|---|---|---|
| **PWA** | o próprio site instalável no celular/PC (manifest + service worker) | baixo; não reescreve nada | **melhor primeiro passo**: funciona offline e vira ícone |
| **Capacitor** | empacota o site como app Android/iOS | médio | publicar em loja de aplicativos |
| **Tauri ou Electron** | empacota o site como programa de computador | médio | versão desktop |
| **App nativo** (Flutter, Kotlin) | reescrever a interface | alto | só se precisar de recursos nativos |

Recomendação: **PWA → Capacitor/Tauri**, reaproveitando todo o `frontend/`.

## 4. O que preparar antes

1. **API JSON de escrita.** Hoje o CRUD é por formulários PHP (bom para o painel). Um app precisa
   de endpoints JSON (`POST/PUT/DELETE`) para guerras, obras e quizzes. Os arquivos de `backend/admin/`
   já têm toda a validação: basta extrair para funções e expor em `backend/api/`.
2. **Autenticação.** Hoje usa sessão por cookie. Para app mobile use token (por exemplo JWT) e
   configure CORS no PHP se o front ficar em outro endereço.
3. **Endereço do back-end.** Já está centralizado em `api.js` (`BACKEND`). Num app empacotado,
   troque por `https://seu-dominio/backend/`.
4. **Imagens locais.** Em app empacotado, as imagens de `frontend/img/` vão dentro do pacote;
   as capas externas dependem de internet (ver `analise-estrutural.md`).
5. **Favoritos.** Mover do `localStorage` para uma tabela `favoritos` ligada ao usuário.
6. **Modo offline.** O `dados.js` já funciona como reserva; no PWA o service worker pode guardar
   a última resposta do `dados.php`.
7. **Separar o `script.js`.** Quando o código crescer, dividir por responsabilidade (busca, quiz,
   obras, favoritos) mantendo cada função com um único trabalho.

## 5. PWA já preparado no front-end

O front-end agora inclui `manifest.webmanifest`, `sw.js` e registro automático do service worker em HTTPS. O cache armazena somente páginas e arquivos estáticos; não armazena credenciais nem dados privados. Para instalar, publique a pasta `frontend/` em HTTPS e use o comando Instalar do navegador.

## 6. Passo a passo para evoluir para aplicativo nativo (futuro)

1. Para um aplicativo Android/iOS empacotado, avalie Capacitor.
2. Configure o endereço de uma API segura para autenticação e dados.
3. Teste em aparelhos reais e prepare os ícones finais.
4. Gere o pacote de instalação com o fluxo de build do Capacitor.
