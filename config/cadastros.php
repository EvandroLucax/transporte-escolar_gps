<?php
// Apenas chaves declaradas aqui podem selecionar Models, formulários ou colunas.
return [
    'rotas'=>[
        'model'=>Rota::class,'titulo'=>'Rotas','singular'=>'rota',
        'colunas'=>['nome'=>'Nome','regiao'=>'Região','duracao_min'=>'Duração','total_pontos'=>'Pontos','total_onibus'=>'Ônibus'],
        'campos'=>['nome'=>['Nome da rota','text',100],'regiao'=>['Região','text',80],
            'duracao_min'=>['Duração do circuito (minutos)','number',1,180]],
    ],
    'pontos'=>[
        'model'=>Ponto::class,'titulo'=>'Pontos de embarque','singular'=>'ponto',
        'colunas'=>['nome'=>'Nome','rota_nome'=>'Rota','ordem'=>'Ordem','referencia'=>'Referência'],
        'campos'=>['nome'=>['Nome do ponto','text',100],'referencia'=>['Referência (opcional)','text',160],
            'ordem'=>['Ordem no circuito','number',1,99],'rota_id'=>['Rota','select']],
        'opcionais'=>['referencia'],
    ],
    'onibus'=>[
        'model'=>Onibus::class,'titulo'=>'Ônibus','singular'=>'ônibus',
        'colunas'=>['codigo'=>'Código','rota_nome'=>'Rota','capacidade'=>'Capacidade'],
        'campos'=>['codigo'=>['Código do ônibus','text',30],'capacidade'=>['Capacidade (passageiros)','number',1,100],
            'rota_id'=>['Rota','select']],
    ],
    'veiculos'=>[
        'model'=>Veiculo::class,'titulo'=>'Veículos','singular'=>'veículo','ampliado'=>true,
        'colunas'=>['placa'=>'Placa','modelo'=>'Modelo','rota_nome'=>'Rota','motorista_nome'=>'Motorista','situacao'=>'Situação'],
        'campos'=>['placa'=>['Placa','text',8],'modelo'=>['Modelo','text',100],
            'ano'=>['Ano de fabricação','number',1900,(int)date('Y')+1],'capacidade'=>['Capacidade de passageiros','number',1,100],
            'tipo'=>['Tipo de veículo','select'],'rota_id'=>['Rota','select'],
            'motorista_id'=>['Motorista responsável','select'],'situacao'=>['Situação','select']],
    ],
    'motoristas'=>[
        'model'=>Motorista::class,'titulo'=>'Motoristas','singular'=>'motorista','ampliado'=>true,
        'colunas'=>['id'=>'ID','nome'=>'Nome','email'=>'E-mail','rota_nome'=>'Rota','codigo'=>'Veículo'],
        'campos'=>['nome'=>['Nome completo','text',100],'telefone'=>['Telefone','tel',25],'email'=>['E-mail','email',190],
            'cnh'=>['Número da CNH','text',11],'categoria'=>['Categoria da CNH','select'],'validade'=>['Validade da CNH','date'],
            'onibus_id'=>['Veículo','select'],'rota_id'=>['Rota','select']],
        'opcionais'=>['onibus_id'],
    ],
    'alunos'=>[
        'model'=>Aluno::class,'titulo'=>'Alunos','singular'=>'aluno','ampliado'=>true,
        'colunas'=>['id'=>'ID','nome'=>'Nome','matricula'=>'Matrícula','escola'=>'Escola','rota_nome'=>'Rota','ponto_nome'=>'Ponto'],
        'campos'=>['nome'=>['Nome completo do aluno','text',100],'matricula'=>['Matrícula','text',40],
            'escola'=>['Escola','text',100],'turma'=>['Turma / turno','text',80],'responsavel'=>['Nome do responsável','text',100],
            'telefone'=>['Telefone de contato','tel',25],'rota_id'=>['Rota','select'],'ponto_id'=>['Ponto de embarque','select']],
        'opcionais'=>['responsavel'],
    ],
];
