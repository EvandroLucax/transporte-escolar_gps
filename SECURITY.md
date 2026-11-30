# Segurança

Esta aplicação atende a uma demonstração acadêmica. Use identidades, contatos, matrículas, placas e habilitações fictícios nos testes e nas apresentações.

## Contas e dados

- Crie contas pelo terminal da instalação. A aplicação armazena hashes de senha com `password_hash` e verifica o login com `password_verify`.
- A gestão acessa os cadastros pessoais e todas as salas. Motoristas e alunos acessam a sala determinada pelo vínculo registrado no banco. Rotas, pontos, códigos dos ônibus e simulação são consultas públicas.
- As alterações exigem sessão autenticada, perfil autorizado, POST e token CSRF. A autenticação renova o ID da sessão. O cookie usa HttpOnly, SameSite=Lax e Secure quando o PHP atende em HTTPS.
- As Views escapam dados no HTML e no JSON da simulação. Os Models usam valores parametrizados nas consultas. O banco verifica vínculos e unicidade.
- Use um usuário de banco específico para a aplicação. Reserve criação de tabelas e alteração de índices para a instalação. Guarde senhas em `config/database.local.php` ou nas variáveis de ambiente do serviço.
- Coloque backups fora da pasta pública. No Apache local, habilite `mod_rewrite` e a leitura de `.htaccess` para bloquear pastas internas. No servidor de desenvolvimento do PHP, use `scripts/servidor.php`.

## Antes de disponibilizar fora do laboratório

Configure HTTPS, mantenha o PHP e o banco atualizados, desative a exibição pública de erros e restrinja o MySQL aos hosts da aplicação. Planeje limitação de tentativas de login no servidor, recuperação de contas, política de retenção e restauração de backups. Avalie quais listas podem ser consultadas publicamente antes de usar dados de uma escola real.

## Comunicar um problema

Avise um mantenedor do grupo em um canal privado. Informe a versão ou commit, o perfil usado e o comportamento observado com registros fictícios. Evite incluir senha, cookie de sessão, CNH, matrícula real ou cópia do banco em uma issue ou print. Se uma credencial chegar ao GitHub, revogue-a, troque-a na instalação e combine com os mantenedores a correção do histórico.
