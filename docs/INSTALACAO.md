# Instalação em cada máquina

Cada clone usa seu próprio banco e sua própria conta. O Git distribui código, estrutura SQL e exemplos. Se a turma precisar ver exatamente os mesmos cadastros, todos podem usar a mesma instalação web administrada pela equipe. O navegador dos colegas acessa o servidor web e somente o PHP precisa de acesso ao banco.

## Requisitos

Use PHP 8.0 ou superior com PDO, `pdo_mysql`, `mbstring` e sessões, e MySQL 8.0.16+ ou MariaDB 10.4+ com InnoDB. A integração foi exercitada no MariaDB 10.4 do XAMPP. Para os testes isolados de PHP, ative também `pdo_sqlite`. Os recursos visuais e a simulação são locais e funcionam sem instalar pacotes npm ou Composer.

## Windows com XAMPP

1. No painel do XAMPP, inicie Apache e MySQL. Anote a porta indicada na linha do **MySQL**. Na máquina do Lucas é **3307**. A porta 80 do Apache serve as páginas no navegador.
2. Em uma máquina nova, abra o PowerShell em `C:\xampp\htdocs` e clone o repositório. Se já tem o projeto, abra o terminal na pasta com `index.php`.

   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/silvaruok62/transporte-escolar.git
   cd transporte-escolar
   ```

   Enquanto a mudança estiver em revisão, selecione `git switch feat/telas-integradas` depois de buscar a branch publicada. Também é possível extrair uma cópia desta versão em `htdocs\transporte-escolar`.

3. No phpMyAdmin conectado à porta correta, use a aba SQL para criar a base. Também é possível executar o comando em um cliente MySQL.

   ```sql
   CREATE DATABASE IF NOT EXISTS transporte_escolar
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Em um clone novo, copie o exemplo. Se já tiver configuração local, abra a cópia existente.

   ```powershell
   if (!(Test-Path config/database.local.php)) {
       Copy-Item config/database.example.php config/database.local.php
   }
   ```

   Ajuste `host`, `port`, `database`, `username` e `password` no arquivo local. Exemplo de porta para um XAMPP com conflito na 3306:

   ```php
   'host' => '127.0.0.1',
   'port' => '3307',
   ```

5. Confira o PHP que o terminal usa e monte as tabelas. O instalador aceita um banco existente e preserva seus registros. A opção de exemplos adiciona três rotas, doze pontos e seis ônibus somente se os três cadastros estiverem vazios.

   ```powershell
   & C:\xampp\php\php.exe -v
   & C:\xampp\php\php.exe -m
   & C:\xampp\php\php.exe scripts/instalar.php --exemplos
   & C:\xampp\php\php.exe scripts/criar-usuario.php
   ```

   Para a primeira conta, digite **gestao**, o nome, um e-mail e uma senha de 12 a 72 bytes. Digite a senha e pressione Enter. O terminal oculta os caracteres. Cada colega escolhe suas próprias credenciais.

6. Abra a página inicial, clique em **Entrar** e cadastre uma rota. Se o Apache estiver em outra porta, inclua essa porta na URL, por exemplo `http://localhost:8081/transporte-escolar/`. [Abrir o portal no XAMPP](http://localhost/transporte-escolar/)

## Linux, macOS ou PHP fora do XAMPP

Instale o PHP CLI com as extensões acima e inicie seu serviço MySQL/MariaDB. Clone a mesma revisão da equipe e execute na raiz do projeto. Use `mysql` ou `mariadb` conforme o cliente instalado.

```sh
mysql -h 127.0.0.1 -P 3306 -u root -p
```

Crie a base com o SQL do passo 3 e saia do cliente com `exit`. Depois configure a conexão e inicie o servidor local:

```sh
cp -n config/database.example.php config/database.local.php
# Ajuste host, porta, base e credenciais na cópia local.
php scripts/instalar.php --exemplos
php scripts/criar-usuario.php
php -S 127.0.0.1:8080 scripts/servidor.php
```

O roteador libera as páginas e arquivos públicos. Abra a [página inicial](http://127.0.0.1:8080/). Encerre o servidor de desenvolvimento com Ctrl+C.

## Opções por ambiente

O exemplo fornece os padrões. A cópia local prevalece sobre o exemplo. Variáveis de ambiente prevalecem sobre ambos, inclusive para testes ou uma base com nome diferente.

| Opção no PHP | Variável |
|---|---|
| `host` | `TEI_DB_HOST` |
| `port` | `TEI_DB_PORT` |
| `database` | `TEI_DB_DATABASE` |
| `username` | `TEI_DB_USERNAME` |
| `password` | `TEI_DB_PASSWORD` |

Configure essas variáveis no processo que executa o PHP. Uma variável definida só no terminal afeta o servidor iniciado nesse terminal. O Apache iniciado pelo painel pode usar `config/database.local.php`. O PHP CLI e o PHP do servidor precisam enxergar a mesma base.

## Atualizar uma instalação

1. Faça uma cópia de segurança do banco fora de `htdocs` e da árvore do Git.
2. Confira suas mudanças locais com `git status`, atualize o código na branch combinada e rode `php scripts/instalar.php`.
3. O instalador cria os objetos adicionais de `database/portal.sql`. O primeiro upgrade precisa de permissão para criar tabelas e adicionar um índice em `onibus`. Para o funcionamento diário, o usuário da aplicação usa SELECT, INSERT, UPDATE e DELETE.
4. Entre com a conta de gestão, confira se as rotas anteriores aparecem e abra **Acompanhar**. Depois teste um cadastro fictício e a sala da rota.

## Se algo falhar

| Sintoma | O que conferir |
|---|---|
| 404 no XAMPP | A URL deve acompanhar o nome da pasta dentro de `htdocs`. O arquivo `index.php` fica diretamente nessa pasta |
| 503 ou falha de instalação | Serviço MySQL ativo, porta TCP, credenciais, banco criado e instalador executado |
| “could not find driver” | Use `php --ini` e `php -m` no terminal. Habilite `pdo_mysql` no PHP usado e reinicie o Apache se alterou o php.ini dele |
| Erro de validação no VS Code | Nas configurações locais do editor, aponte `php.validate.executablePath` para o executável desta máquina |
| Formulário volta ao login | Crie a primeira conta pelo terminal e habilite cookies. A sessão expira após uma hora de inatividade |
| Lista de motoristas ou pontos vazia no formulário | Cadastre a rota e seus vínculos primeiro. O seletor mostra opções da rota escolhida |
