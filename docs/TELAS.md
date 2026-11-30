# Dos conceitos às páginas

Os SVGs editáveis usam uma prancha de 1440 × 1020 px, margens laterais de 60 px e área útil de 1320 px. A implementação recupera a paleta, o monograma TEI, os desenhos de ônibus, a hierarquia de títulos e a ordem dos campos. Cabeçalho, rodapé e controles são elementos HTML. As ilustrações de ônibus foram extraídas dos vetores originais.

| Prancha | Como abrir ou reproduzir no portal |
|---|---|
| 00 · Login | **Entrar** no cabeçalho |
| 01 · Início | Clique na marca TEI. Os três contadores consultam o banco |
| 02 · Acompanhamento | **Acompanhar**. Selecione uma rota, um ponto e teste a pausa |
| 03 e 04 · Rotas | **Rotas** → **Cadastrar rota** ou **Editar** |
| 05 e 06 · Pontos | **Pontos** → **Cadastrar ponto** ou **Editar** |
| 07 e 08 · Ônibus | **Ônibus** → **Cadastrar ônibus** ou **Editar** |
| 09 · Validação | Cadastre um ponto com uma ordem já usada na mesma rota |
| 10 · Confirmação | Clique em **Excluir** em uma linha e confira o nome antes de confirmar |
| 11 · Lista vazia | Abra uma categoria que ainda não recebeu cadastros |
| 12 · Sala do motorista | Entre com uma conta vinculada a uma rota e abra **Avisos** |
| 13 · Veículo | **Veículos** abre a ficha ampliada. **Voltar à listagem** mostra as fichas salvas |
| 14 · Motorista | **Motoristas** abre a ficha e o vínculo com a rota e o veículo |
| 15 · Aluno | **Alunos** abre a ficha, com opções de ponto filtradas pela rota |

Em telas estreitas os formulários passam para uma coluna. O menu se recolhe e a rolagem horizontal das tabelas fica dentro da listagem. A folha de estilo compartilhada está em `assets/css/portal.css`. Os originais podem ser explorados no navegador. [Galeria dos conceitos](concepts/prototipos-editaveis/index.html)

## Capturas do portal em execução

As capturas foram feitas no navegador, em um banco isolado com cadastros fictícios. A primeira mostra as contagens lidas do banco. A segunda mostra um veículo persistido aberto para edição. A terceira reproduz a validação da ordem de embarque no servidor.

![Página inicial com os totais do banco de demonstração](telas/inicio.png)

![Ficha de edição de veículo com rota e motorista selecionados](telas/veiculo.png)

![Validação de ponto ao repetir uma ordem na mesma rota](telas/validacao.png)
