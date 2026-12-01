# Guia iniciante: banco local e páginas do projeto

Este guia mostra como preparar uma cópia local do Transporte Escolar Inteligente para experimentar as páginas PHP e salvar dados em um banco MySQL/MariaDB. Os passos usam Windows com XAMPP; no fim há uma alternativa para servir as páginas pelo PHP.

> Use apenas dados fictícios. Este ambiente é para desenvolvimento local, não para publicar o sistema nem armazenar informações reais de alunos.

## O que você vai precisar

- Projeto aberto no VS Code, na pasta que contém `index.php`.
- XAMPP com PHP 8 ou superior e MySQL/MariaDB.
- Extensões PHP `pdo_mysql` e `mbstring` habilitadas.
- PowerShell e um navegador.

## 1. Inicie os serviços

Abra o **XAMPP Control Panel** e clique em **Start** para **MySQL** e **Apache**. Confira a porta mostrada na linha do MySQL: normalmente é `3306`, mas pode ser `3307` se houver conflito. A porta do Apache é separada e só é usada no endereço do navegador.

## 2. Crie o banco vazio

Abra o phpMyAdmin pelo botão **Admin** da linha do MySQL. Na aba **SQL**, execute:

```sql
CREATE DATABASE IF NOT EXISTS transporte_escolar
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Isso cria a base onde o projeto vai guardar os dados. Não é necessário importar os arquivos SQL manualmente: o instalador do próximo passo prepara as tabelas.

## 3. Configure a conexão local

Na raiz do projeto, abra o PowerShell e copie o exemplo de configuração:

```powershell
if (!(Test-Path config\database.local.php)) {
    Copy-Item config\database.example.php config\database.local.php
}
```

Abra `config/database.local.php` no VS Code e confirme os valores da sua instalação. Exemplo comum do XAMPP:

```php
'host' => '127.0.0.1',
'port' => '3307',
'database' => 'transporte_escolar',
'username' => 'root',
'password' => '',
```

Se o painel indicar outra porta, atualize `port`. Se a conta do MySQL tiver senha, informe-a em `password`. O arquivo `database.local.php` é ignorado pelo Git; não o adicione ao repositório nem compartilhe sua senha.

## 4. Instale as tabelas e dados de demonstração

Ainda na raiz do projeto, verifique o PHP do XAMPP e execute o instalador:

```powershell
& "C:\xampp\php\php.exe" -v
& "C:\xampp\php\php.exe" -m
& "C:\xampp\php\php.exe" scripts\instalar.php --exemplos
```

Na lista de módulos, confira se aparecem `mbstring` e `pdo_mysql`. Ao final, o instalador deve informar que a estrutura foi instalada e, com a opção `--exemplos`, que dados fictícios foram incluídos. Esses exemplos incluem rotas, pontos e ônibus para experimentar o acompanhamento.

Se não quiser dados de demonstração, omita `--exemplos`. Em um banco que já tem cadastros, o instalador preserva os registros; os exemplos só são inseridos quando rotas, pontos e ônibus estão todos vazios.

> Se o PHP estiver instalado em outro local, substitua `C:\xampp\php\php.exe` pelo caminho do executável PHP dessa instalação.

## 5. Crie seu acesso de gestão

Execute:

```powershell
& "C:\xampp\php\php.exe" scripts\criar-usuario.php
```

Quando solicitado, escolha o perfil `gestao` e informe seu nome, e-mail e uma senha de 12 a 72 bytes. A senha não aparece enquanto é digitada. Para evitar diferenças de contagem, use uma senha de teste com pelo menos 12 caracteres ASCII (letras e números sem acento). Guarde-a para entrar no portal.

## 6. Abra as páginas

Com Apache iniciado, abra no navegador:

```text
http://localhost/transporte-escolar/
```

Esse endereço considera que o projeto está em `C:\xampp\htdocs\transporte-escolar`. Se a pasta do projeto tiver outro nome, substitua `transporte-escolar` pelo nome usado dentro de `htdocs`. Se o Apache estiver em outra porta, inclua-a no endereço, por exemplo `http://localhost:8081/transporte-escolar/`.

Na página inicial, use **Entrar** para acessar com o e-mail e a senha da gestão. As páginas públicas permitem consultar rotas, pontos, ônibus e acompanhamento. Depois de entrar, você pode criar e editar cadastros. Para testar motoristas, alunos e veículos, use somente informações inventadas.

Os registros criados ficam no banco local e continuam lá depois de fechar o navegador. A demonstração estática em `src/index.html` não salva dados; use o portal PHP acima para testar a integração com o banco.

## Alternativa: iniciar as páginas pelo PHP

Se preferir não usar o Apache do XAMPP, mantenha o MySQL iniciado e, na raiz do projeto, execute:

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8080 scripts\servidor.php
```

Deixe o terminal aberto enquanto testa e acesse `http://127.0.0.1:8080/`. Para encerrar o servidor, volte ao terminal e pressione **Ctrl+C**. O PHP usado pelo servidor também precisa ter `pdo_mysql` habilitado e acessar a mesma configuração do banco.

## Se algo não funcionar

| O que acontece | O que conferir |
|---|---|
| Erro de conexão ou página 503 | MySQL está iniciado; `port`, banco, usuário e senha em `config/database.local.php` correspondem ao XAMPP |
| `could not find driver` | O PHP que executa os comandos e o PHP do Apache precisam ter `pdo_mysql` habilitado; confira `php -m` e reinicie o Apache após mudar a configuração |
| Página não encontrada (404) | O projeto está dentro de `htdocs` e o endereço usa o nome correto da pasta; confirme que `index.php` está nessa pasta |
| Instalador ou comando PHP não encontrado | O PowerShell está na raiz do projeto e o caminho `C:\xampp\php\php.exe` existe; ajuste-o se necessário |
| Não consigo entrar | Crie a conta de gestão pelo passo 5 e entre com o e-mail usado na criação |
| Não vejo exemplos | Confira se as tabelas de rotas, pontos e ônibus estavam vazias antes de executar `--exemplos` |

Para mais detalhes sobre outros sistemas operacionais, variáveis de ambiente e atualização de uma instalação, consulte o [guia completo de instalação](INSTALACAO.md). Para entender as tabelas e os testes do banco, consulte [Banco de dados e Models](BANCO.md).
