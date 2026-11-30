# Transporte Escolar Inteligente 🚌

Projeto acadêmico desenvolvido para facilitar a consulta de rotas e pontos de embarque do transporte escolar, com uma previsão simulada de chegada dos ônibus.

A proposta busca diminuir a incerteza durante a espera e melhorar o acesso às informações do trajeto. Esses benefícios são objetivos do projeto e ainda precisam ser avaliados com a comunidade escolar.

## Situação atual

A versão PHP foi preparada com organização MVC, banco relacional e cadastros de rotas, pontos e ônibus. O acompanhamento utiliza os registros do banco para apresentar um movimento simulado no navegador.

O teste completo no XAMPP local, a importação do banco e o envio das alterações preparadas ao GitHub ainda precisam ser concluídos pela equipe.

Login, sala do motorista com avisos e cadastros ampliados de veículo, motorista e aluno possuem protótipos visuais. Essas funcionalidades ainda não estão implementadas no backend PHP.

## Tecnologias utilizadas

| Tecnologia | Utilização no projeto |
|---|---|
| PHP | Processamento das solicitações, formulários, validações e acesso ao banco |
| MariaDB no XAMPP | Armazenamento dos dados e relacionamentos entre os cadastros |
| HTML | Estrutura das páginas e dos formulários |
| CSS | Aparência e ajustes visuais das telas |
| JavaScript | Simulação dos ônibus, previsão de chegada e interações no navegador |
| Bootstrap | Estilização e adaptação do layout a diferentes tamanhos de tela |
| PDO com driver MySQL | Comunicação entre PHP e MariaDB por consultas parametrizadas |
| Git e GitHub | Histórico das alterações e colaboração entre os integrantes |

O projeto utiliza MVC próprio, sem framework PHP. O Bootstrap é carregado por CDN e precisa de conexão com a internet para aplicar sua estilização completa.

## Funcionalidades da versão preparada

- Página inicial com apresentação do sistema.
- Cabeçalho, menu e rodapé compartilhados entre as páginas PHP.
- Listagem, cadastro, edição e exclusão de rotas.
- Listagem, cadastro, edição e exclusão de pontos de embarque.
- Listagem, cadastro, edição e exclusão de ônibus.
- Vínculo de cada ponto e de cada ônibus com uma rota.
- Validação dos dados no PHP e mensagens para corrigir os formulários.
- Confirmação antes da exclusão de registros.
- Bloqueio da exclusão de rotas que ainda possuem pontos ou ônibus vinculados.
- Seleção de rota e ponto para consultar a previsão simulada.
- Visualização de um circuito esquemático com movimento dos ônibus.
- Controles para pausar, retomar e reiniciar a simulação.
- Tratamento de listas vazias e de rotas sem pontos ou ônibus.
- Layout adaptável a computadores e celulares.

Os dados iniciais são fictícios: três rotas, quatro pontos por rota e dois ônibus por circuito. Os cadastros permitem alterar esses registros e criar outros.

## Funcionalidades planejadas

| Proposta | Situação |
|---|---|
| Login e autenticação de usuários | Protótipo visual; autenticação pendente |
| Sala do motorista por rota, com conversas, publicação e fixação de avisos | Protótipo visual; gravação e consulta dos avisos pendentes |
| Cadastro ampliado de veículo, com placa, modelo, ano e capacidade | Protótipo visual; ampliação do cadastro e do banco pendente |
| Cadastro de motorista, com contato, CNH, veículo e rota | Protótipo visual; cadastro funcional pendente |
| Cadastro de aluno, com matrícula, escola, contato, rota e ponto | Protótipo visual; cadastro funcional pendente |
| Localização real por GPS | Integração futura; a versão atual utiliza simulação |

O cadastro atual de ônibus contém código, capacidade e rota. Ele ainda não inclui todos os campos previstos no protótipo de veículo.

## Organização MVC

MVC separa o projeto em Model, View e Controller, deixando cada parte responsável por uma função.

| Pasta ou arquivo | Responsabilidade |
|---|---|
| `app/Models/` | Acesso ao banco, validações dos dados e regras dos cadastros |
| `app/Views/` | Páginas, formulários, tabelas e mensagens exibidas ao usuário |
| `app/Controllers/` | Receber as ações, chamar os Models e definir a resposta |
| `app/Views/layout/` | Cabeçalho, menu e rodapé reaproveitados nas páginas |
| `app/Core/` | Conexão com o banco, roteamento e renderização das Views |
| `app/bootstrap.php` | Carregamento das classes e funções compartilhadas |
| `config/` | Configuração da conexão com o banco |
| `database/` | Scripts SQL da estrutura e dos dados iniciais |
| `assets/css/` | Estilos próprios do projeto |
| `assets/js/` | Simulação e interações dos formulários |
| `docs/prototipos/` | Imagens das telas, galeria e diagrama de navegação |
| `docs/demonstracao-anterior/` | Arquivos da demonstração inicial em HTML, CSS e JavaScript |
| `tests/` | Verificações automatizadas de PHP e JavaScript |
| `index.php` | Entrada principal da aplicação |
| `router.php` | Roteador para o servidor de desenvolvimento do PHP |

Por exemplo: ao salvar um ponto, o Controller recebe o formulário, o Model verifica os dados e grava no banco, e a View apresenta a listagem atualizada ou as mensagens de validação.

O cabeçalho, o menu e o rodapé ficam nos arquivos de layout. Assim, as páginas reaproveitam essas partes.

## Banco de dados

O banco se chama `transporte_escolar` e utiliza três tabelas na versão atual.

| Tabela | Campos |
|---|---|
| `rotas` | `id`, `nome`, `regiao`, `duracao_min` |
| `pontos` | `id`, `nome`, `referencia`, `ordem`, `rota_id` |
| `onibus` | `id`, `codigo`, `capacidade`, `rota_id` |

Uma rota pode ter vários pontos e vários ônibus. Cada ponto e cada ônibus pertencem a uma rota, identificada pela chave estrangeira `rota_id`.

As principais regras são:

- A duração da rota deve ser um número inteiro entre 1 e 180 minutos.
- A ordem do ponto deve ser um número inteiro entre 1 e 99 e não pode se repetir na mesma rota.
- A referência do ponto é opcional.
- A capacidade do ônibus deve ser um número inteiro entre 1 e 100.
- O código do ônibus deve ser único.
- Pontos e ônibus precisam estar vinculados a uma rota existente.
- Uma rota com vínculos não pode ser excluída. Primeiro é preciso transferir ou remover seus pontos e ônibus.

As tabelas de usuários, motoristas, alunos e avisos fazem parte da ampliação planejada e ainda não estão incluídas no banco atual.

## Requisitos para executar

- XAMPP com Apache, PHP e MariaDB disponíveis.
- PHP 8.0 ou superior, com as extensões `PDO`, `pdo_mysql` e `mbstring` habilitadas.
- Navegador com JavaScript habilitado.
- Conexão com a internet para carregar o Bootstrap pela CDN.

Node.js é necessário apenas para executar o teste JavaScript. O teste PHP também utiliza as extensões `pdo_sqlite` e `dom`; elas não são necessárias para usar o banco MariaDB na aplicação.

## Como instalar e executar no XAMPP

### 1. Colocar os arquivos na pasta do servidor

Se já existir uma cópia local do repositório, utilize essa cópia como referência para o versionamento e preserve sua pasta `.git` ao integrar os arquivos preparados.

Para testar no XAMPP:

1. Coloque os arquivos da aplicação em `C:\xampp\htdocs\transporte-escolar`.
2. Confira se `index.php`, `app/`, `assets/`, `config/` e `database/` estão diretamente dentro dessa pasta.
3. Abra o painel do XAMPP.
4. Inicie **Apache** e **MySQL**. No XAMPP, o botão MySQL inicia o serviço de banco utilizado pelo projeto.

Se os arquivos foram recebidos dentro de uma pasta chamada `entrega-mvc`, copie o conteúdo dessa pasta para `transporte-escolar`, mantendo a estrutura interna.

### 2. Criar a estrutura do banco

1. Acesse [phpMyAdmin local](http://localhost/phpmyadmin).
2. Na página inicial do phpMyAdmin, abra a opção **Importar**.
3. Selecione `database/schema.sql` e execute a importação.

O script cria o banco `transporte_escolar` e suas tabelas, caso ainda não existam. Ele não apaga os dados existentes e não funciona como atualização automática de estruturas antigas.

### 3. Carregar os dados fictícios

1. Selecione o banco `transporte_escolar` no phpMyAdmin.
2. Abra **Importar**.
3. Selecione `database/seed.sql` e execute a importação.

Esse arquivo adiciona três rotas, doze pontos e seis ônibus. Importe-o uma única vez em um banco recém-criado. Repetir a importação pode gerar conflitos com os registros existentes.

### 4. Conferir a conexão

A configuração padrão de `config/database.example.php` utiliza:

| Configuração | Valor padrão local |
|---|---|
| Host | `127.0.0.1` |
| Porta | `3306` |
| Banco | `transporte_escolar` |
| Usuário | `root` |
| Senha | Vazia, se essa for a configuração do XAMPP local |

Se os dados do seu ambiente forem diferentes, abra o PowerShell na raiz do projeto e execute:

```powershell
Copy-Item config/database.example.php config/database.local.php
```

O comando cria uma cópia de configuração para o ambiente local. Se `database.local.php` já existir, edite o arquivo existente. Ajuste host, porta, banco, usuário e senha conforme seu XAMPP.

O arquivo `config/database.local.php` está no `.gitignore`, para manter a configuração particular fora dos commits. A aplicação lê o arquivo de exemplo e aplica os valores da configuração local, quando ela existe.

### 5. Abrir a aplicação

Acesse [Transporte Escolar Inteligente local](http://localhost/transporte-escolar/index.php).

O PHP precisa ser executado pelo servidor. Abrir `index.php` com duplo clique não executa a aplicação.

A orientação de abrir `index.html`, presente na demonstração anterior, corresponde à versão estática. A entrada da versão MVC é o `index.php` da raiz.

Se aparecer uma mensagem de falha ao carregar os dados, confira se o serviço MySQL está iniciado, se o banco foi importado e se os dados da conexão estão corretos.

## Como funciona a simulação

As rotas, os pontos e os ônibus são consultados no MariaDB. A partir desses registros, o JavaScript cria a representação do circuito e calcula posições e previsões no navegador.

- O circuito é fictício e desenhado sem escala geográfica.
- Os pontos são distribuídos pelo circuito seguindo a ordem cadastrada.
- Os ônibus da rota são distribuídos pelo circuito e avançam com velocidade constante na simulação.
- A duração cadastrada na rota define o tempo de uma volta completa.
- Cada segundo real avança 15 segundos de trajeto simulado.
- A previsão usa o tempo restante até o ponto escolhido e arredonda para cima em minutos.
- Quando o ônibus está no ponto, aparece a indicação **No ponto**.
- Depois de passar pelo ponto, a previsão considera a próxima volta.
- Trocar a rota reinicia a simulação; trocar o ponto atualiza a previsão.
- Pausar interrompe o avanço do tempo. Retomar continua a partir da posição atual.
- Reiniciar volta o relógio para zero e retoma o movimento.

Uma rota precisa ter pelo menos um ponto e um ônibus para simular as chegadas. Quando esses registros faltam, a tela informa o que precisa ser cadastrado.

As posições são geradas no navegador de cada usuário. Elas não representam a localização de um ônibus real e não são sincronizadas entre dispositivos.

## Protótipos das telas

Foram preparados 16 protótipos: login, início, acompanhamento, listagens e formulários de rotas, pontos e ônibus, validação, confirmação de exclusão, lista vazia, sala do motorista e cadastros ampliados de veículo, motorista e aluno.

- [Ver as imagens e a descrição dos protótipos](docs/prototipos/README.md).
- [Abrir a galeria HTML depois de baixar o projeto](docs/prototipos/index.html).
- [Abrir o arquivo editável de navegação](docs/prototipos/navegacao.drawio).

O arquivo `navegacao.drawio` pode ser aberto no [diagrams.net](https://app.diagrams.net). Os protótipos mostram a aparência e os fluxos propostos; eles não gravam os dados dos formulários.

## Equipe e divisão sugerida

| Integrante | Responsabilidade sugerida |
|---|---|
| Lucas Almeida | Acompanhamento, simulação dos ônibus e testes desse fluxo |
| Daniel Carvalho | Telas, layout compartilhado, Bootstrap e responsividade |
| Thiago Costa | Banco de dados, relacionamentos, scripts SQL e Models |
| Paulo André | Controllers, processamento dos formulários e tratamento das validações |

A divisão ainda precisa ser confirmada pela equipe. Os Models concentram as regras dos dados; os Controllers recebem as ações e encaminham as respostas. Thiago e Paulo devem alinhar essas partes durante a integração.

Cada integrante deve realizar, testar e registrar suas contribuições reais no Git. A tabela apresenta uma proposta de organização e não comprova a autoria das alterações já preparadas.

## Versionamento e colaboração

Repositório: [silvaruok62/transporte-escolar](https://github.com/silvaruok62/transporte-escolar).

Cada integrante deve trabalhar em uma branch, fazer commits relacionados ao que realmente alterou e abrir um Pull Request para revisão e integração.

Por exemplo, para registrar somente uma alteração no README, execute os comandos abaixo na pasta que contém o repositório Git, após conferir a branch de partida:

```powershell
git status
git switch -c docs/readme-completo
git add README.md
git diff --cached
git commit -m "Completa a documentacao do projeto"
git push -u origin docs/readme-completo
```

| Comando | O que faz |
|---|---|
| `git status` | Mostra a branch atual e os arquivos alterados |
| `git switch -c docs/readme-completo` | Cria uma branch para a atualização da documentação |
| `git add README.md` | Seleciona o README para o próximo commit |
| `git diff --cached` | Mostra todas as alterações já selecionadas; confira antes de confirmar |
| `git commit` | Registra as alterações selecionadas no histórico local |
| `git push -u origin docs/readme-completo` | Envia a branch ao remoto `origin` e configura seu acompanhamento |

Se já estiver usando uma branch apropriada, continue nela em vez de criar outra. Antes do commit, confirme que os arquivos selecionados correspondem à contribuição que será registrada. Depois do envio, abra o Pull Request no GitHub.

Listar nomes no README não substitui o histórico de contribuições. A participação de cada integrante deve aparecer nos commits e nas revisões reais do projeto.

## Testes automatizados disponíveis

Na raiz da aplicação, com PHP e Node.js disponíveis, execute:

```powershell
& "C:\xampp\php\php.exe" tests/run.php
node tests/simulacao.cjs
```

O primeiro comando usa o PHP do XAMPP para verificar cadastros, validações, vínculos, Controllers e renderização das Views em um banco SQLite em memória. Ele não altera o MariaDB local.

O segundo executa as verificações da simulação JavaScript, incluindo previsão, troca de ponto, pausa, retomada, reinício e ausência de pontos ou ônibus.

Esses testes não substituem a conferência da aplicação no navegador com Apache e MariaDB. A execução dos testes e a conferência no XAMPP devem ser confirmadas pela equipe.

## Roteiro de conferência no XAMPP

Depois de importar os scripts SQL e abrir o sistema:

- [ ] Conferir se a página inicial e o menu carregam.
- [ ] Verificar se aparecem as três rotas, os doze pontos e os seis ônibus iniciais.
- [ ] Cadastrar uma rota de teste e editar seus dados.
- [ ] Cadastrar um ponto e um ônibus vinculados à rota de teste.
- [ ] Conferir se os registros permanecem após recarregar a página.
- [ ] Testar campos obrigatórios, números inválidos, código de ônibus repetido e ordem de ponto repetida na mesma rota.
- [ ] Verificar o bloqueio ao tentar excluir uma rota que possui vínculos.
- [ ] Testar a confirmação de exclusão, incluindo a opção de cancelar.
- [ ] Selecionar a rota de teste no acompanhamento e conferir seus pontos e ônibus.
- [ ] Trocar o ponto e verificar a atualização da previsão.
- [ ] Testar pausa, retomada, reinício e troca de rota.
- [ ] Conferir as mensagens de uma rota sem pontos ou sem ônibus.
- [ ] Conferir a navegação e o layout em uma tela menor.
- [ ] Remover os registros de teste, excluindo primeiro os pontos e ônibus vinculados.

## Limitações e próximas etapas

A versão atual é uma demonstração acadêmica com dados fictícios, circuito esquemático e previsão simplificada. Ela ainda não considera trânsito, paradas reais, atrasos ou localização por GPS.

As próximas etapas são concluir a conferência no XAMPP, revisar e enviar os arquivos ao GitHub, registrar as contribuições da equipe e implementar as funcionalidades planejadas. A integração com GPS e a utilização de dados reais dependem de planejamento e validação com a comunidade escolar.
