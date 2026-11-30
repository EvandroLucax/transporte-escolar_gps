# Protótipos das telas

## Login (funcionalidade planejada)

![Protótipo da tela de login](00-login.svg)

O login representa uma proposta visual. A autenticação ainda não está implementada na aplicação PHP.

Depois de baixar o projeto, abra [index.html](index.html) para explorar a galeria. Os botões principais das imagens possuem links entre as telas. No GitHub, as imagens estão abaixo.

## Início

![Página inicial](01-inicio.svg)

## Acompanhamento

![Seleção de rota, ponto e previsão simulada](02-acompanhamento.svg)

## Rotas

![Listagem de rotas](03-rotas.svg)

![Cadastro e edição de rota](04-formulario-rota.svg)

## Pontos

![Listagem de pontos](05-pontos.svg)

![Cadastro e edição de ponto](06-formulario-ponto.svg)

## Ônibus

![Listagem de ônibus](07-onibus.svg)

![Cadastro e edição de ônibus](08-formulario-onibus.svg)

## Estados de interação

![Validação de campos](09-validacao.svg)

![Confirmação de exclusão](10-confirmacao-exclusao.svg)

![Lista sem registros](11-lista-vazia.svg)

## Ampliação dos protótipos

Estas quatro telas representam funcionalidades planejadas, ainda sem implementação no backend PHP.

![Sala do motorista com conversas e publicação de avisos](12-sala-motorista.svg)

![Cadastro ampliado de veículo](13-cadastro-veiculo.svg)

![Cadastro de motorista](14-cadastro-motorista.svg)

![Cadastro de aluno](15-cadastro-aluno.svg)

O menu dos protótipos inclui Avisos, Veículos, Motoristas e Alunos. Os novos formulários permitem representar o vínculo do veículo com o motorista e a rota, e do aluno com a rota e o ponto de embarque.

## Navegação

O menu dos protótipos leva a Início, Acompanhar, Rotas, Pontos, Ônibus, Avisos, Veículos, Motoristas e Alunos. As novas opções abrem a sala ou o formulário correspondente. As listagens existentes abrem os formulários de cadastro e edição. Salvar e Cancelar representam o retorno ao cadastro ou à página anterior; os dados não são gravados no protótipo. Erros mantêm os campos para correção. Excluir pede confirmação e retorna à lista.

Cadastro e edição compartilham campos; a edição preenche os dados existentes e muda o título. Os controles dos SVGs são representações gráficas; os formulários funcionais estão na aplicação PHP.

Arquivo editável: [navegacao.drawio](navegacao.drawio). Abra em https://app.diagrams.net usando Arquivo → Abrir de → Dispositivo.

Para regenerar os SVGs, execute python scripts/gerar_prototipos.py.
