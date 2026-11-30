# Transporte Escolar Inteligente

## Executar
Extraia a pasta e abra `index.html` em um navegador atual. Não exige instalação, internet, chave de API ou cadastro. Mantenha os três arquivos index.html, style.css e app.js juntos.

Opcional: com Python instalado, abra um terminal nesta pasta, execute `python -m http.server 8080` e acesse http://localhost:8080. Encerre com Ctrl+C.

## Experimentar
Escolha entre três regiões fictícias e quatro pontos por região. Dois ônibus percorrem cada circuito. Troque o ponto para comparar as previsões. Use Pausar/Retomar e Reiniciar para apresentar o projeto. A interface se adapta ao celular.

## Como a demonstração funciona
O desenho é esquemático e sem escala, não um mapa de ruas reais. Cada circuito leva oito minutos fictícios. Um segundo de relógio avança quinze segundos do trajeto. O tempo estimado usa a distância restante no circuito com velocidade constante, arredondado para cima em minutos. Depois de passar pelo ponto, a previsão representa a volta seguinte. Mudar de região reinicia o relógio. Não há GPS, servidor, coleta de dados pessoais ou conexão com ônibus reais.

## Próxima etapa
Validar regiões, rotas e pontos com a escola. Planejar integração autorizada de GPS, controles de acesso e proteção de dados. Depois testar previsões, conectividade e acessibilidade em um piloto supervisionado. Os benefícios apresentados são objetivos a validar, não resultados medidos.

Equipe: Lucas Almeida, Daniel Carvalho, Thiago Costa e Paulo André.
