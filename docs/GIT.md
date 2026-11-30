# Git em equipe

## Começar uma alteração

Configure sua identidade neste clone e confira a pasta e a branch atuais:

```sh
git config user.name "Seu Nome"
git config user.email "seu-email-no-github@example.com"
git status -sb
git remote -v
git fetch origin
```

Para começar a partir da principal publicada, com as alterações anteriores já guardadas:

```sh
git switch main
git pull --ff-only origin main
git switch -c feat/validar-ordem-ponto
```

Se a equipe estiver trabalhando a partir de uma branch de integração, use essa branch como ponto de partida. Preserve seu trabalho ao trocar de branch. Um commit na sua branch atual também permite retomá-lo depois.

## Registrar e publicar

Exemplo de uma mudança no Model de pontos:

```sh
git diff
git add -- app/Models/Ponto.php tests/models.php
git diff --cached
git commit -m "Valida a ordem do ponto dentro da rota"
git push -u origin feat/validar-ordem-ponto
```

Substitua a branch e os arquivos pelos da sua mudança. O push usa a conta GitHub autorizada para esse repositório. Cada colega faz seus próprios commits com sua identidade. Abra o pull request da branch de trabalho para a base combinada e registre como reproduzir o resultado.

## Integrar outra contribuição

Rode `git fetch origin` e examine `git log --oneline --graph --decorate --all`. Para incorporar mudanças da principal em uma branch compartilhada, use `git merge origin/main` na sua branch. Em conflitos, leia as duas versões, resolva o comportamento com o autor, adicione os arquivos resolvidos e execute os testes antes do commit de integração. Um force push em branch compartilhada pode remover o trabalho de colegas.

## O que acompanha o código

Versione SQL estrutural, exemplos fictícios, CSS, JavaScript, Views, testes e documentação da equipe. Mantenha configurações por máquina, senhas, cargas reais, backups e diretórios de dependências locais fora do commit. Confira os arquivos preparados com `git diff --cached --name-only` antes de publicar.
