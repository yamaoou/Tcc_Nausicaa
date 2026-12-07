# Nausicaä Desktop (Windows)

Este diretório contém o invólucro Electron para abrir o Nausicaä em uma janela própria do Windows. A interface, as páginas PHP e o script SQL são empacotados junto com o aplicativo.

## Requisitos para executar

- Windows 10/11 64-bit.
- XAMPP instalado em `C:\xampp` (ou variável `NAUSICAA_PHP` apontando para `php.exe`).
- Extensão `pdo_mysql` habilitada no PHP do XAMPP.
- MySQL do XAMPP iniciado pelo XAMPP Control Panel.

**Importante:** esta primeira versão gera um aplicativo desktop, mas usa o MySQL do XAMPP como serviço local. Não é um pacote totalmente independente do XAMPP. Isso preserva o PHP/PDO/MySQL que o projeto já utiliza, sem migrar o banco ou reescrever o back-end.

## Primeira configuração

1. Instale o XAMPP e inicie o serviço MySQL no XAMPP Control Panel.
2. Abra `http://localhost/phpmyadmin` no navegador.
3. Importe `banco/database.sql` do projeto. Atenção: o script recria as tabelas e apaga os dados anteriores dessas tabelas.
4. Execute o aplicativo. Na primeira abertura, ele copia `frontend/`, `backend/` e `banco/` para a pasta de dados do usuário e cria `backend/config/config.php` a partir do exemplo.
5. A configuração padrão do exemplo usa MySQL em localhost, banco `nausicaa`, usuário `root` e senha vazia (padrão comum do XAMPP). Se sua instalação usar outra senha, edite o arquivo `config.php` criado na pasta de dados do aplicativo.

## Desenvolvimento e geração do instalador

No terminal, dentro desta pasta:

```powershell
npm install
npm start
```

Para gerar o instalador e a versão portátil:

```powershell
npm run build:win
```

Os arquivos serão criados em `desktop/dist/`.

## Observações técnicas

- O PHP é iniciado pelo próprio aplicativo usando o servidor embutido do PHP, limitado a `127.0.0.1`.
- O Electron abre `/frontend/index.html`; a API e as telas PHP usam a mesma origem local, permitindo que sessões por cookie funcionem.
- A pasta de dados do aplicativo é uma cópia separada do repositório. Atualizações do GitHub não substituem automaticamente essa cópia.
- O aplicativo não deve ser exposto à rede: o servidor local fica vinculado ao endereço de loopback.
- Esta é a primeira etapa desktop. Empacotar e iniciar automaticamente um serviço MariaDB próprio, sem XAMPP, exigirá uma etapa adicional de distribuição e configuração do banco.
