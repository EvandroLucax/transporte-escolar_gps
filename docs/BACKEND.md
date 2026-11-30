# Como desenvolver o backend

## Da tela ao banco

O navegador solicita `index.php?p=pontos&acao=novo`. A entrada inicia a sessão, resolve a seção na lista de cadastros permitidos e entrega o pedido ao Controller. O Controller confere o perfil, pede as opções aos Models e apresenta o formulário. Ao salvar, o token CSRF acompanha o POST, o Model valida os campos e usa PDO para persistir. O sucesso redireciona à lista com HTTP 303, que permite recarregá-la sem repetir a gravação. O erro de validação retorna 422 com os campos preenchidos.

| Camada | Onde trabalhar |
|---|---|
| Conexão | `app/Models/Database.php` lê os parâmetros do ambiente e cria a conexão PDO com utf8mb4 |
| Regra e consulta | `app/Models/`. O contrato dos catálogos oferece `all`, `find`, `save` e `delete` |
| Controle | `app/Controllers/CadastroController.php`, `SalaController.php` e `AcompanhamentoController.php` |
| Apresentação | `app/Views/cadastros/`, `app/Views/layout/` e as Views das páginas individuais |
| Descrição dos campos | `config/cadastros.php` associa uma seção conhecida ao Model, título, colunas e campos |
| Melhoria no navegador | `assets/js/portal.js` filtra opções, controla o menu móvel e o foco na confirmação. Os Models revalidam os vínculos |

## Ordem para testar todos os recursos

1. Crie a conta de gestão no terminal e entre. Com um banco vazio, cadastre uma **rota**, um **ponto** nessa rota e, se quiser identificar o ônibus por um código próprio, um **ônibus** simplificado.
2. Em **Motoristas**, cadastre uma pessoa fictícia, escolha a rota e selecione um ônibus ou **Vincular depois**. Esse campo é opcional para permitir o primeiro cadastro.
3. Em **Veículos**, preencha placa, modelo, ano, capacidade, tipo, rota, motorista e situação. Se o motorista já tiver um ônibus simplificado, o sistema amplia o registro. Se estiver livre, cria um ônibus. A operação que grava a ficha e atribui o responsável usa uma transação. Um veículo em manutenção ou inativo sai da simulação.
4. Cadastre um **aluno** fictício com uma matrícula, uma escola, um telefone e um ponto da rota. A rota do aluno deriva do ponto. Mover esse ponto para outra rota também muda a sala do aluno.
5. Abra a listagem de motoristas ou alunos e copie o ID. Rode `php scripts/criar-usuario.php` com o perfil `motorista` ou `aluno` e informe esse ID. O e-mail de acesso e a senha são definidos nesse passo.
6. Entre com cada perfil em um navegador ou sessão privada. **Avisos** abre a sala da rota vinculada. Gestão e motorista podem fixar um aviso por rota. O aluno pode ler e responder. As mensagens de terceiros aparecem ao atualizar a página.
7. Para testar exclusão, tente excluir uma rota com vínculos e depois uma rota fictícia vazia. A confirmação exibe o registro certo e o banco preserva as referências.

## Acrescentar um campo

1. Defina tipo, tamanho, obrigatoriedade, unicidade e tratamento de dados já cadastrados. Versione uma migração para bases existentes e atualize a instalação nova.
2. Altere o Model e sua validação. Se uma ação precisar alterar várias tabelas, envolva as gravações em uma transação.
3. Descreva o campo na configuração. Exponha apenas as colunas necessárias à listagem e valide no servidor qualquer ID escolhido no navegador.
4. Confira os fluxos de criação, edição, erro e exclusão com dois perfis. Atualize os testes e o guia se mudar o comportamento. [Fluxo de contribuição](../CONTRIBUTING.md)

## Verificação

Na raiz do projeto, com o PHP no PATH:

```sh
php tests/models.php
php tests/acompanhamento.php
node tests/simulacao.cjs
```

Os testes de Models e acompanhamento usam SQLite em memória. O teste de integração cria uma base MariaDB descartável com prefixo restrito e a remove ao terminar. As instruções e variáveis para ele estão no [guia do banco](BANCO.md).
