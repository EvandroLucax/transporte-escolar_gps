# Transporte Escolar Inteligente 🚌

Aplicação acadêmica em PHP, MySQL/MariaDB e JavaScript para consultar o transporte escolar, organizar os cadastros e conversar na sala de cada rota. As telas HTML seguem as 16 pranchas de `docs/concepts/`. O acompanhamento usa os registros do banco para simular chegadas.

## Começar

1. Clone o repositório e abra a raiz que contém `index.php` no VS Code.
2. Inicie o banco, crie a base `transporte_escolar` e ajuste sua cópia de `config/database.local.php`.
3. Rode `php scripts/instalar.php --exemplos` para preparar as tabelas e os exemplos fictícios. Em uma instalação existente, rode `php scripts/instalar.php`.
4. Rode `php scripts/criar-usuario.php`, escolha o perfil `gestao` e defina seu próprio login.
5. No XAMPP, abra o portal em [localhost/transporte-escolar](http://localhost/transporte-escolar/). Com o PHP no terminal, rode `php -S 127.0.0.1:8080 scripts/servidor.php` e abra [127.0.0.1:8080](http://127.0.0.1:8080/).

Começando agora? Siga o [guia iniciante do banco local e das páginas](docs/GUIA_INICIANTE_BANCO_LOCAL.md). O [guia completo de instalação](docs/INSTALACAO.md) inclui os comandos com o caminho completo do PHP do XAMPP, a porta 3307, instalação em Linux/macOS e atualização de uma base existente.

## O que cada pessoa pode fazer

| Acesso | Recursos |
|---|---|
| Visitante | Início, contadores, listas de rotas, pontos e ônibus, acompanhamento com escolha de ponto, pausa e reinício |
| Gestão | Criar, consultar, editar e excluir rotas, pontos, ônibus, veículos, motoristas e alunos. Participar das salas de todas as rotas e fixar avisos |
| Motorista | Consultar o transporte, conversar e fixar avisos na sala da rota do seu cadastro |
| Aluno | Consultar o transporte, ler avisos e enviar mensagens na sala da rota do seu ponto de embarque |

As telas de formulário preservam os valores quando há erros. A exclusão exige confirmação e respeita os vínculos no banco. A previsão é fictícia, calculada no navegador, e o cadastro ampliado compartilha a frota do acompanhamento.

## Estrutura

| Pasta ou arquivo | Função |
|---|---|
| `index.php`, `acompanhamento.php` | Entradas HTTP do portal e da simulação |
| `app/Controllers/` | Ações HTTP, acesso e navegação entre telas |
| `app/Models/` | Conexão PDO, consultas, validações e transações |
| `app/Core/`, `app/bootstrap.php` | Sessão, CSRF, erros, escape de HTML e carregamento de classes |
| `app/Views/` | Páginas HTML renderizadas pelo PHP e layout compartilhado |
| `assets/` | CSS, JavaScript e ilustrações locais |
| `config/` | Configuração de exemplo e descrição dos campos de cada cadastro |
| `database/`, `scripts/` | SQL, instalação e criação de contas por terminal |
| `docs/concepts/`, `docs/` | Originais editáveis, PNGs e guias técnicos |
| `tests/` | Testes PHP e JavaScript |
| `src/`, `css/`, `js/` | Demonstração estática inicial |

## Guias da equipe

- Prepare e verifique o ambiente. [Instalação](docs/INSTALACAO.md)
- Entenda o percurso de uma requisição, as relações da frota e a ordem dos cadastros. [Backend](docs/BACKEND.md) · [Banco e Models](docs/BANCO.md)
- Localize a implementação de cada prancha. [Mapa das telas](docs/TELAS.md) · [Simulação](docs/ACOMPANHAMENTO.md)
- Desenvolva em uma branch, teste e envie sua revisão. [Contribuição](CONTRIBUTING.md) · [Guia de Git](docs/GIT.md)
- Cuide das credenciais e dos dados fictícios e saiba como comunicar um problema. [Segurança](SECURITY.md)

## Equipe

Lucas Almeida · Daniel Carvalho · Thiago Costa · Paulo André. A autoria das mudanças acompanha as contribuições registradas no Git. [Repositório do grupo](https://github.com/silvaruok62/transporte-escolar)

Equipe 2 – Desenvolvimento e melhorias do sistema

Função: Desenvolvimento e aprimoramento das funcionalidades do Transporte Escolar Inteligente (TEI), com foco no acompanhamento dos ônibus, integração dos dados de motoristas e veículos, cadastro e exibição de fotos dos motoristas e melhorias na interface do sistema.

Integrantes: Chirstiano Caragiu, Evandro, Davi, Fabricio