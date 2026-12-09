# Transporte Escolar Inteligente (TEI)

Aplicação web acadêmica para apoiar o gerenciamento de informações do
transporte escolar, reunindo cadastros e uma interface de acompanhamento
visual de rotas e ônibus.

> **Importante --- acompanhamento simulado:** a posição do ônibus
> exibida no mapa é simulada por JavaScript no navegador. O projeto não
> recebe coordenadas de um GPS instalado no veículo e não realiza
> rastreamento real. O OSRM calcula o caminho viário entre os pontos
> cadastrados; ele não localiza o ônibus.

## Visão geral

O TEI organiza informações relacionadas a usuários, motoristas, ônibus,
rotas e pontos. A aplicação utiliza uma estrutura em camadas, separando
controladores, modelos, acesso a dados e telas.

### Principais recursos

-   Cadastros e consultas de informações relacionadas a usuários,
    motoristas, ônibus, rotas e pontos.
-   Associação de motoristas aos ônibus.
-   Registro e exibição de fotos nos cadastros.
-   Controle de acesso por perfil, incluindo gestão, motorista e aluno.
-   Tela de acompanhamento visual das rotas cadastradas.
-   Seleção de rota e de ponto de referência no mapa.

## Módulo de acompanhamento dos ônibus

O módulo de acompanhamento permite visualizar o percurso de um ônibus em
um mapa interativo e acompanhar uma movimentação demonstrativa ao longo
do trajeto.

### O que foi implementado

-   **Mapa interativo com Leaflet:** exibe o mapa, os marcadores dos
    pontos, a linha do percurso e o ícone visual do ônibus.
-   **Cálculo de caminho com OSRM:** envia, em sequência, as coordenadas
    dos pontos cadastrados e utiliza a geometria viária retornada pelo
    serviço. Assim, o percurso acompanha as ruas em vez de ligar os
    pontos somente por linhas retas.
-   **Pontos identificados:** apresenta os pontos de referência com seus
    nomes no mapa.
-   **Centralização do mapa:** ao selecionar um ponto, a visualização
    pode ser direcionada para a posição escolhida. Também há controle
    para centralizar o mapa na posição simulada do ônibus.
-   **Ícone do veículo:** utiliza uma imagem PNG para representar o
    ônibus no mapa.
-   **Movimentação simulada:** o JavaScript atualiza a posição do ícone
    ao longo da geometria do trajeto.
-   **Controles da simulação:** permite operar a movimentação, incluindo
    iniciar, pausar e reiniciar.
-   **Informações de acompanhamento:** a interface apresenta informações
    demonstrativas sobre o avanço do percurso, como estimativas e pontos
    alcançados/próximos, conforme os dados disponíveis na rota.

### Rotas trabalhadas

  Rota              Pontos de referência utilizados durante o desenvolvimento
  ----------------- -----------------------------------------------------------
  Centro (ID 1)     Ponte, Posto Zé Maria, Presídio, Paulo Ferraz e IFMA
  Canoeiro (ID 2)   Ponto da SAMU, UFMA, Ponto BR e IFMA

Os nomes e as coordenadas dos pontos são provenientes dos cadastros do
projeto. A geometria final depende das coordenadas informadas e da
resposta do serviço de roteamento.

### Como a simulação funciona

1.  O sistema disponibiliza à tela os dados cadastrados de ônibus, rotas
    e pontos.
2.  O JavaScript organiza os pontos na ordem definida para a rota.
3.  As coordenadas são enviadas ao serviço OSRM para obter um caminho
    pelas vias.
4.  A geometria retornada é utilizada para desenhar o percurso no
    Leaflet.
5.  O código relaciona os pontos cadastrados às posições correspondentes
    no trajeto.
6.  A simulação atualiza a posição do ícone do ônibus ao longo dessa
    geometria.

A velocidade e as estimativas apresentadas são demonstrativas. Elas não
representam a velocidade ou o horário real de um veículo em circulação.

## Tecnologias utilizadas

-   **PHP:** processamento no servidor e organização da aplicação.
-   **MariaDB/MySQL:** armazenamento dos dados.
-   **JavaScript:** interações da interface e lógica da simulação.
-   **HTML e CSS:** estrutura e apresentação das páginas.
-   **Leaflet:** biblioteca de mapas interativos.
-   **OSRM:** cálculo de trajetos viários entre coordenadas.
-   **Stadia Maps:** fornecimento da camada visual (tiles) do mapa.
-   **XAMPP:** ambiente local de desenvolvimento utilizado no projeto.
-   **Git e GitHub:** versionamento e hospedagem do código.

## Estrutura relacionada ao acompanhamento

  ------------------------------------------------------------------------------------
  Caminho                                          Responsabilidade
  ------------------------------------------------ -----------------------------------
  `acompanhamento.php`                             Página de entrada da funcionalidade
                                                   de acompanhamento.

  `app/Controllers/AcompanhamentoController.php`   Prepara os dados persistidos para a
                                                   tela, sem gerar localização GPS
                                                   real.

  `app/Models/Onibus.php`                          Acesso aos dados dos ônibus.

  `app/Models/Ponto.php`                           Acesso aos pontos cadastrados.

  `app/Views/acompanhamento.php`                   Interface da tela de
                                                   acompanhamento.

  `assets/js/simulacao-core.js`                    Funções auxiliares, normalização de
                                                   rotas, cálculos de distância e
                                                   estimativas.

  `assets/js/simulacao.js`                         Inicialização do mapa, carregamento
                                                   do trajeto, marcadores e
                                                   movimentação simulada.

  `assets/css/acompanhamento.css`                  Estilos específicos da tela de
                                                   acompanhamento.

  `assets/img/onibus.png`                          Imagem utilizada como ícone do
                                                   ônibus.

  `assets/vendor/leaflet/leaflet.css` e            Arquivos locais da biblioteca
  `assets/js/leaflet.js`                           Leaflet.
  ------------------------------------------------------------------------------------

## Como executar localmente

O projeto foi desenvolvido e testado em ambiente local com XAMPP.

1.  Instale e inicie o Apache e o MariaDB pelo XAMPP.
2.  Coloque a pasta do projeto no diretório `htdocs` do XAMPP.
3.  Crie o banco de dados utilizado pela aplicação e importe a
    estrutura/dados disponibilizados na pasta `database/`, conforme os
    arquivos existentes no projeto.
4.  Configure a conexão com o banco usando os arquivos de exemplo
    existentes em `config/`. Mantenha as credenciais e configurações
    específicas da máquina no arquivo local, sem publicá-las no
    repositório.
5.  Acesse a aplicação pelo navegador usando o endereço local
    correspondente à pasta do projeto.

### Configuração do banco

A aplicação utiliza PDO para conexão com MariaDB/MySQL. A configuração
pode ser definida pelos arquivos de configuração do projeto e pelas
variáveis de ambiente `TEI_DB_*`.

O arquivo `config/database.local.php`, quando utilizado, deve conter
somente as configurações locais da máquina e permanecer fora do
versionamento. Não publique senhas, credenciais ou configurações
pessoais no GitHub.

> Os nomes dos arquivos SQL e os dados iniciais podem variar conforme a
> versão do projeto. Consulte o conteúdo atual da pasta `database/`
> antes de importar o banco.

## Dependências externas e limitações

-   O cálculo de rotas depende da disponibilidade do serviço OSRM e de
    conexão com a internet.
-   A camada cartográfica depende do provedor de tiles configurado
    (Stadia Maps) e de conexão com a internet.
-   Restrições de segurança do navegador (CSP) e da rede podem impedir o
    carregamento desses serviços se os domínios necessários não
    estiverem autorizados.
-   A simulação não substitui um sistema de rastreamento GPS. Para obter
    localização real, seria necessária uma fonte de coordenadas do
    veículo, transmissão segura desses dados ao servidor e atualização
    da interface com as posições recebidas.

## Versionamento

O projeto utiliza Git e GitHub, com a branch principal `main`. Antes de
compartilhar alterações, confira os arquivos preparados para commit e
evite incluir configurações locais, senhas ou arquivos desnecessários.

## Contexto acadêmico

Projeto desenvolvido no contexto acadêmico do curso de Análise e
Desenvolvimento de Sistemas (ADS), com foco em aplicar conceitos de
desenvolvimento web, persistência de dados, organização em camadas,
integração com serviços externos e construção de interfaces interativas.

------------------------------------------------------------------------

**Transporte Escolar Inteligente (TEI)**\
Grajaú --- Maranhão
