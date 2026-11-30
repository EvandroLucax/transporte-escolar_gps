<?php
declare(strict_types=1);

final class SalaController {
    public function __construct(private PDO $db) {}
    public function executar(array $user,string $method): void {
        $sala=new Sala($this->db);
        $rotas=$sala->rotas($user);
        $rotaId=isset($_GET['rota']) ? positive_id($_GET['rota']) : (int)($rotas[0]['id'] ?? 0);
        $permitidas=array_column($rotas,null,'id');
        if (isset($_GET['rota']) && !isset($permitidas[$rotaId])) { throw new HttpErro(403,'Você não tem acesso a esta sala.'); }
        $rota=$permitidas[$rotaId] ?? null;
        $errors=[];
        $texto='';
        if ($method==='POST') {
            $texto=is_string($_POST['texto'] ?? null) ? $_POST['texto'] : '';
            try {
                $sala->publicar($user,$rotaId,$texto,isset($_POST['fixar']));
                ir(url_tei('avisos',['rota'=>$rotaId]));
            } catch (ValidationException $e) {
                $errors=$e->errors; http_response_code(422);
            }
        }
        $mensagens=$rota ? $sala->mensagens($rotaId) : [];
        pagina('sala','Sala do motorista','avisos',compact('user','rotas','rota','rotaId','mensagens','texto','errors'));
    }
}
