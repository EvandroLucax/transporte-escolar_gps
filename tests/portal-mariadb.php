<?php
declare(strict_types=1);

// Executado dentro do banco descartável preparado por tests/mariadb.php.
function testarPortal(PDO $db): void {
    $motoristas=new Motorista($db);
    $veiculos=new Veiculo($db);
    $alunos=new Aluno($db);
    $contas=new Usuario($db);
    $sala=new Sala($db);
    $base=['nome'=>'Teste Motorista','telefone'=>'85999990000','email'=>'m@example.test','cnh'=>'00000000001',
        'categoria'=>'D','validade'=>'2032-02-29','rota_id'=>1,'onibus_id'=>1];
    invalid(fn()=>$motoristas->save(array_replace($base,['validade'=>'2031-02-29'])),'validade');
    invalid(fn()=>$motoristas->save(array_replace($base,['rota_id'=>2])),'onibus_id');
    $motorista=$motoristas->save($base);
    $ficha=['placa'=>'TES1A23','modelo'=>'Micro-ônibus','ano'=>2023,'capacidade'=>32,
        'tipo'=>'Micro-ônibus','situacao'=>'Ativo','motorista_id'=>$motorista,'rota_id'=>1];
    $v=$veiculos->save($ficha);
    check($v===1 && count((new Onibus($db))->all())===6,'ampliação reutiliza o ônibus simplificado');
    invalid(fn()=>$motoristas->save(array_replace($base,['onibus_id'=>'']),$motorista),'onibus_id');
    invalid(fn()=>$motoristas->delete($motorista),'geral');
    $veiculos->save(array_replace($ficha,['situacao'=>'Manutenção']),$v);
    check(count((new Onibus($db))->forRoute(1))===1,'manutenção exclui ônibus do circuito');
    $pessoa=['nome'=>'Teste Aluno','telefone'=>'85988880000','matricula'=>'E-1','escola'=>'Exemplo',
        'turma'=>'Manhã','rota_id'=>1,'ponto_id'=>1];
    invalid(fn()=>$alunos->save(array_replace($pessoa,['rota_id'=>2])),'ponto_id');
    $aluno=$alunos->save($pessoa);
    $senha=bin2hex(random_bytes(12));
    $contas->criar('Motorista','driver@example.test',$senha,'motorista',$motorista);
    $contas->criar('Aluno','student@example.test',$senha,'aluno',$aluno);
    $m=$contas->perfil($contas->autenticar('driver@example.test',$senha));
    $a=$contas->perfil($contas->autenticar('student@example.test',$senha));
    check($contas->autenticar('driver@example.test','incorreta')===0,'senha incorreta não inicia sessão');
    check(array_map('intval',array_column($sala->rotas($a),'id'))===[1],'aluno recebe apenas sua rota');
    $sala->publicar($m,1,'Primeiro aviso',true);
    $sala->publicar($m,1,'Aviso atual',true);
    $sala->publicar($a,1,'Mensagem de aluno',false);
    $mensagens=$sala->mensagens(1);
    check(count($mensagens)===3 && $mensagens[0]['texto']==='Aviso atual'
        && count(array_filter(array_column($mensagens,'fixada')))===1,'troca de aviso preserva histórico e fixa apenas um');
    foreach ([[2,false],[1,true]] as [$rota,$fixar]) {
        try { $sala->publicar($a,$rota,'Mensagem', $fixar); }
        catch (HttpErro $e) { check($e->status===403,'permissão da sala validada no servidor'); continue; }
        throw new RuntimeException('Publicação deveria ser recusada.');
    }
    $veiculos->delete($v);
    check($veiculos->find($v)===null && (new Onibus($db))->find($v)===null && !$motoristas->find($motorista)['onibus_id'],
        'exclusão libera o motorista e remove a ficha e o ônibus correspondente');
}
