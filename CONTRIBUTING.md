# Contribuir com o Transporte Escolar Inteligente

Abra uma branch para sua parte e combine a mudança com o grupo quando ela envolver a tabela ou o formulário de outro integrante. Use o nome e o e-mail de quem realmente realizou o trabalho.

1. Prepare um banco local com dados fictícios. [Instalação](docs/INSTALACAO.md)
2. Descreva um resultado observável para a mudança. Por exemplo, uma ordem repetida de ponto deve mostrar o erro e preservar o nome digitado.
3. Mantenha o SQL no Model, o fluxo HTTP no Controller e a marcação na View. Ao mudar o banco, inclua uma forma de atualizar a instalação de quem já tem registros. [Guia do backend](docs/BACKEND.md)
4. Teste o fluxo principal, um erro e a versão móvel. Para mudanças de acesso, use também um perfil de menor privilégio.
5. Faça commits pequenos ao longo do trabalho. Inclua apenas os arquivos da contribuição e atualize o guia afetado.
6. No pull request, descreva o que a pessoa revisora deve abrir, se precisa rodar o instalador e quais testes você executou. Use prints com exemplos fictícios. [Fluxo de Git](docs/GIT.md)

| Integrante | Frente de trabalho combinada pelo grupo |
|---|---|
| Lucas | Acompanhamento e integração da simulação |
| Thiago | Banco e Models |
| Daniel | Telas e layout compartilhado |
| Paulo | Controllers, cadastros e validações |
