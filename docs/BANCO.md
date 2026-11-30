# Banco de dados e Models

O módulo usa PHP 8+, PDO MySQL e MariaDB (XAMPP). Habilite também a extensão `mbstring`, usada para validar o tamanho de textos com acentos.

## Instalação no XAMPP

1. Inicie Apache e MySQL no painel do XAMPP.
2. No phpMyAdmin, importe `database/schema.sql`. O script cria o banco `transporte_escolar` e as tabelas se ainda não existirem; não apaga registros nem atualiza estruturas antigas.
3. Em um banco recém-criado, importe `database/seed.sql` uma única vez. São três rotas fictícias, quatro pontos e dois ônibus por rota. Não reimporte o seed em um banco que a equipe já editou.
4. A configuração padrão está em `config/database.example.php`: host `127.0.0.1`, porta `3306`, banco `transporte_escolar`, usuário `root` e senha vazia.
5. Se necessário, copie esse arquivo para `config/database.local.php` e ajuste somente a cópia. Esse arquivo é ignorado pelo Git.

O banco deve usar InnoDB e `utf8mb4`. As chaves estrangeiras impedem registros sem rota e bloqueiam a exclusão de uma rota que possui vínculos. O esquema usa a collation `utf8mb4_unicode_ci`; portanto códigos de ônibus que diferem apenas em maiúsculas e minúsculas também conflitam.

## Relações e regras

| Tabela | Campos e regras |
|---|---|
| `rotas` | `id`, `nome` (até 100 caracteres), `regiao` (até 80), `duracao_min` (inteiro de 1 a 180) |
| `pontos` | `id`, `nome` (até 100), `referencia` opcional (até 160), `ordem` (inteiro de 1 a 99), `rota_id` |
| `onibus` | `id`, `codigo` único (até 30), `capacidade` (inteiro de 1 a 100), `rota_id` |

Uma rota tem vários pontos e vários ônibus. Cada ponto e cada ônibus pertence a uma rota. A ordem de um ponto não pode se repetir dentro da mesma rota. Para excluir uma rota, remova ou transfira seus pontos e ônibus antes.

## Contrato para os Controllers

Carregue `app/bootstrap.php` uma vez no ponto de entrada da aplicação. Ele fornece o carregamento das classes, `ROOT_PATH`, `e()` para escapar HTML e `positive_id()` para converter identificadores válidos.

```php
require __DIR__ . '/app/bootstrap.php';
$db = Database::connect();
$rotas = new Rota($db);
$pontos = new Ponto($db);
$onibus = new Onibus($db);

$todasAsRotas = $rotas->all();
$rota = $rotas->find(1);
$pontosDaRota = $pontos->forRoute(1);
$onibusDaRota = $onibus->forRoute(1);
```

Os três Models oferecem `all(): array`, `find(int $id): ?array`, `save(array $input, int $id = 0): int` e `delete(int $id): void`. `save()` insere quando o ID é zero e atualiza quando recebe um ID existente. Seu retorno é o ID gravado.

- `Rota::all()` acrescenta `total_pontos` e `total_onibus` a cada registro.
- `Ponto::all()` e `Onibus::all()` acrescentam `rota_nome`.
- `Ponto::forRoute()` retorna somente os pontos da rota, ordenados por `ordem` e `id`.
- `Onibus::forRoute()` retorna somente os ônibus da rota, ordenados por `codigo` e `id`.
- `find()` retorna `null` se o registro não existir; consultas por rota retornam `[]` quando não há registros.
- Dados inválidos ou exclusão de rota vinculada lançam `ValidationException`. A propriedade pública `$errors` associa nomes de campos às mensagens; `geral` identifica erros do registro.

Os Controllers de cadastro devem capturar `ValidationException` e mostrar seus erros, preservar os campos preenchidos e definir a resposta HTTP. Falhas de conexão ou concorrência que gerem `PDOException` precisam ser tratadas na aplicação. Views não executam SQL. Todos os valores enviados às consultas dos Models usam parâmetros PDO.

## Verificação automatizada

Na raiz do projeto:

```powershell
& "C:\xampp\php\php.exe" tests/models.php
```

O teste usa `pdo_sqlite` e um banco em memória, sem acessar os dados do XAMPP. Ele importa o seed real e verifica criação, edição, exclusão, filtros por rota, ordenação, limites, duplicidade, vínculos e consultas parametrizadas. A estrutura SQLite é equivalente para essas regras, mas esse teste não comprova a importação do SQL MariaDB nem reproduz sua collation.

Para testar o schema e o seed reais em um servidor MariaDB de desenvolvimento, defina explicitamente uma conexão de teste. Exemplo para um servidor temporário na porta 3308:

```powershell
$env:TEST_DB_DSN = 'mysql:host=127.0.0.1;port=3308;dbname=transporte_escolar_test_models;charset=utf8mb4'
$env:TEST_DB_USER = 'root'
$env:TEST_DB_PASSWORD = ''
& "C:\xampp\php\php.exe" tests/mariadb.php
```

Esse teste exige um nome novo com prefixo `transporte_escolar_test_`, recusa bancos já existentes e não usa a configuração da aplicação. Ele adapta somente o nome do banco dos scripts em memória, importa sua estrutura e dados, verifica as chaves, `CHECK`, unicidade conforme a collation e os Models, e remove o banco que criou ao terminar. O usuário de teste precisa poder criar e remover esse banco. A conferência da tela completa no XAMPP continua necessária.

Login, motoristas, alunos, avisos e cadastro ampliado de veículos pertencem aos protótipos futuros; não fazem parte destas três tabelas.
