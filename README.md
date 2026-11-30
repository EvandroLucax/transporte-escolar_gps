# Transporte Escolar Inteligente 🚌

Projeto acadêmico de consulta de rotas, pontos de embarque e previsão **simulada** de chegada do transporte escolar.

Esta branch reúne as responsabilidades de **Lucas** (acompanhamento e integração da simulação com os dados) e **Thiago** (banco de dados e Models). Os commits usam a identidade Git configurada de quem realizou a integração.

## O que está disponível

- Banco MariaDB com rotas, pontos e ônibus relacionados por chaves estrangeiras.
- Dados fictícios iniciais: três rotas, doze pontos e seis ônibus.
- Models PHP com PDO para consultar, cadastrar, editar, excluir e validar os registros.
- Acompanhamento que consulta o banco, permite escolher rota e ponto e apresenta um circuito esquemático.
- Previsão individual por ônibus, próxima chegada, pausa, retomada e reinício.
- Tratamento de ausência de rotas, pontos e ônibus e de falha de conexão.

As telas de cadastro, o processamento HTTP desses formulários e o layout compartilhado serão integrados às partes de Daniel e Paulo. O módulo possui uma entrada própria, `acompanhamento.php`, para ser testado antes dessa integração. A demonstração estática anterior em `src/`, `css/` e `js/` permanece disponível e não consulta o banco.

## Tecnologias

PHP 8.0 ou superior, MariaDB, PDO MySQL, HTML, CSS, JavaScript e Bootstrap. O projeto usa MVC próprio, sem framework PHP. A tela carrega Bootstrap pela CDN e possui CSS local para continuar utilizável sem conexão. O layout compartilhado será integrado pela equipe responsável pelas telas.

## Executar no XAMPP

1. Coloque os arquivos do repositório em `C:\xampp\htdocs\transporte-escolar`.
2. Inicie Apache e MySQL no painel do XAMPP.
3. No phpMyAdmin, importe `database/schema.sql`. Ele cria o banco `transporte_escolar` e as tabelas sem apagar registros existentes.
4. Importe `database/seed.sql` **uma única vez em um banco novo** para adicionar os dados fictícios.
5. Confira `config/database.example.php`: padrão `127.0.0.1`, porta `3306`, usuário `root`, senha vazia. Se necessário, copie para `config/database.local.php` e ajuste a cópia, ignorada pelo Git.
6. Acesse [o acompanhamento no XAMPP](http://localhost/transporte-escolar/acompanhamento.php).

O PHP precisa das extensões `pdo_mysql` e `mbstring`. Abrir o arquivo PHP por duplo clique não executa o sistema.

Como alternativa ao Apache, com o banco configurado e iniciado, execute na raiz do repositório:

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8080
```

Abra [o acompanhamento no servidor de desenvolvimento](http://127.0.0.1:8080/acompanhamento.php).

## Organização e integração

| Caminho | Responsabilidade |
|---|---|
| `database/` | Estrutura relacional e dados fictícios |
| `config/` | Exemplo de configuração e substituição local |
| `app/Core/` | Conexão PDO e erros de validação |
| `app/Models/` | Consultas, persistência e regras dos dados |
| `app/Controllers/AcompanhamentoController.php` | Consulta dos Models para o acompanhamento |
| `app/Views/acompanhamento.php` | Tela específica do acompanhamento |
| `assets/` | Estilo local e simulação |
| `acompanhamento.php` | Entrada HTTP do módulo |
| `tests/` | Verificações de Models, integração e simulação |

As orientações dos cadastros estão em [docs/BANCO.md](docs/BANCO.md). O contrato do acompanhamento e seus limites estão em [docs/ACOMPANHAMENTO.md](docs/ACOMPANHAMENTO.md).

## Simulação

Os registros são consultados no banco a cada carregamento da página. A ordem cadastrada define a sequência dos pontos; a duração da rota define uma volta. Os ônibus se distribuem pelo circuito e avançam com velocidade fictícia constante: um segundo real equivale a quinze segundos simulados.

A previsão é arredondada para cima em minutos e indica **No ponto** na chegada. Depois da passagem, considera a próxima volta. Trocar a rota reinicia o relógio; trocar o ponto atualiza as previsões. Pausar preserva a posição e reiniciar retoma do início.

O circuito não tem escala geográfica. Não há GPS, trânsito real ou sincronização de posições entre dispositivos.

## Verificações automatizadas

Na raiz do repositório:

```powershell
& "C:\xampp\php\php.exe" tests/models.php
& "C:\xampp\php\php.exe" tests/acompanhamento.php
node tests/simulacao.cjs
```

Os testes PHP usam SQLite isolado e precisam de `pdo_sqlite`, além das extensões da aplicação. Node.js é necessário apenas para o teste JavaScript. A validação com MariaDB é descrita em `docs/BANCO.md`.

Na conferência manual, selecione outra rota e outro ponto, teste pausa, retomada e reinício, confira a versão móvel e as mensagens de rotas sem pontos ou ônibus.

## Trabalho em grupo

| Integrante | Responsabilidade |
|---|---|
| Lucas | Acompanhamento dos ônibus e integração da simulação com os dados |
| Daniel | Telas, Bootstrap e cabeçalho/menu/rodapé compartilhados |
| Thiago | Banco de dados e Models |
| Paulo | Controllers dos cadastros, formulários e validações HTTP |

Repositório: [silvaruok62/transporte-escolar](https://github.com/silvaruok62/transporte-escolar).

Cada integrante deve registrar suas contribuições reais. A divisão de responsabilidades não atribui autoria de commits a outra pessoa.
