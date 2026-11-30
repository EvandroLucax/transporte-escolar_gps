# Acompanhamento e simulação — parte de Lucas

## Executar

Após configurar o banco conforme [BANCO.md](BANCO.md), coloque a pasta do projeto dentro do `htdocs` do XAMPP e abra `http://localhost/transporte-escolar/acompanhamento.php`. A entrada está separada da demonstração estática em `src/index.html` para permitir a integração com o trabalho dos outros integrantes.

Para usar o servidor de desenvolvimento do PHP na raiz do projeto:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
```

Abra `http://127.0.0.1:8080/acompanhamento.php`. O MariaDB precisa estar iniciado e configurado. O Bootstrap é carregado por CDN; o CSS específico mantém a página utilizável sem a CDN.

## Fluxo e dados

`AcompanhamentoController::index($query)` usa `Rota::all()` para a escolha de rota e `Ponto::forRoute($id)` / `Onibus::forRoute($id)` para consultar somente os registros do circuito selecionado. Pontos seguem a ordem numérica cadastrada, mesmo que os números não sejam consecutivos. O tempo de uma volta é `rotas.duracao_min`.

O Controller retorna `['view' => 'acompanhamento', 'data' => ['rotas' => [...], 'rotaId' => ..., 'dados' => [...]]]`. O payload da simulação contém uma rota, sua duração, pontos e ônibus. A View faz a serialização segura como JSON, e o JavaScript usa esses registros para desenhar o circuito. Nenhum trajeto é gravado no banco.

O motor em `assets/js/simulacao-core.js` concentra posições, previsão e relógio. `assets/js/simulacao.js` conecta o motor aos controles e ao SVG.

- Os ônibus começam distribuídos igualmente ao longo do circuito.
- Cada segundo do temporizador avança 15 segundos fictícios, com velocidade constante.
- A previsão considera o próximo encontro com o ponto escolhido e arredonda para cima em minutos. Na chegada, mostra **No ponto**; após passar, considera a próxima volta.
- Trocar o ponto recalcula a previsão sem reiniciar o relógio.
- Pausar preserva o tempo e as posições; retomar continua. Reiniciar zera o relógio e retoma o movimento, mantendo o ponto escolhido.
- Trocar a rota consulta novamente o banco e inicia uma nova simulação no tempo zero. Alterações em cadastros aparecem ao recarregar a página.
- Sem rota, ponto ou ônibus, a página informa o que falta; não calcula previsões inválidas.
- Sem JavaScript, a página informa a necessidade de ativá-lo. Se o banco falhar, retorna HTTP 503 com orientação, sem expor credenciais.

O circuito não tem escala geográfica nem GPS. A simulação ocorre separadamente no navegador de cada pessoa e não representa a localização de um ônibus real.

## Integração com o restante do grupo

O arquivo `acompanhamento.php` é um ponto de entrada provisório para demonstrar e testar esta contribuição. Para integrar ao roteador de Paulo, chame `AcompanhamentoController::index($_GET)` e passe `data` à View. A View atual contém o documento HTML completo e os estilos específicos; Daniel pode integrar seu conteúdo principal ao layout compartilhado, mantendo os IDs dos controles, o bloco `tracking-data` e a ordem de carregamento dos dois scripts. Ajuste a ação do formulário `route-form` à URL usada pelo roteador.

Essa contribuição não cria telas ou Controllers de cadastro, autenticação ou avisos. Os Models estão disponíveis para os Controllers dos cadastros.

## Verificações

Na raiz do projeto:

```powershell
& 'C:\xampp\php\php.exe' tests/acompanhamento.php
node tests/simulacao.cjs
```

O teste PHP usa SQLite em memória e os dados fictícios do `seed.sql`, sem alterar o MariaDB. Verifica o contrato Controller/Models/View, seleção, ordenação, isolamento de rotas, alterações de cadastros, vazios e escape de HTML/JSON. O teste JavaScript cobre cálculos, passagem pelo ponto e volta completa, duração da rota, relógio, pausa, retomada, reinício, seleção, mudança de rota e vazios. A execução no MariaDB e a conferência visual no navegador complementam esses testes.
