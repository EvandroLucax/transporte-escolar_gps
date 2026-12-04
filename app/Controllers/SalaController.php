<?php
declare(strict_types=1);

final class SalaController {
    public function __construct(private PDO $db) {}

    public function executar(array $user,string $method): void {
        $sala=new Sala($this->db);
        $rotas=$sala->rotas($user);

        $rotaId=isset($_GET['rota'])
            ? positive_id($_GET['rota'])
            : (int)($rotas[0]['id'] ?? 0);

        $permitidas=array_column($rotas,null,'id');

        if (isset($_GET['rota']) && !isset($permitidas[$rotaId])) {
            throw new HttpErro(403,'Você não tem acesso a esta sala.');
        }

        $rota=$permitidas[$rotaId] ?? null;
        $errors=[];
        $texto='';

        if ($method==='POST' && $rota) {
            $texto=is_string($_POST['texto'] ?? null)
                ? trim($_POST['texto'])
                : '';

            if ($texto==='' || mb_strlen($texto)>1000) {
                $errors['texto']='Escreva de 1 a 1.000 caracteres.';
                http_response_code(422);

            } elseif ((int)$user['id']===0) {
                if (!isset($_SESSION['demo_mensagens'])) {
                    $_SESSION['demo_mensagens']=[];
                }

                $fixar=isset($_POST['fixar']);

                if ($fixar) {
                    foreach ($_SESSION['demo_mensagens'][$rotaId] ?? [] as &$mensagem) {
                        $mensagem['fixada']=null;
                    }
                    unset($mensagem);
                }

                $_SESSION['demo_mensagens'][$rotaId][]=[
                    'texto'=>$texto,
                    'criada_em'=>date('Y-m-d H:i:s'),
                    'fixada'=>$fixar ? 1 : null,
                    'nome'=>$user['nome'],
                    'perfil'=>$user['perfil']
                ];

                ir(url_tei('avisos',['rota'=>$rotaId]));

            } else {
                try {
                    $sala->publicar(
                        $user,
                        $rotaId,
                        $texto,
                        isset($_POST['fixar'])
                    );

                    ir(url_tei('avisos',['rota'=>$rotaId]));

                } catch (ValidationException $e) {
                    $errors=$e->errors;
                    http_response_code(422);
                }
            }
        }

        if ((int)$user['id']===0) {
            $mensagens=$_SESSION['demo_mensagens'][$rotaId] ?? [];
        } else {
            $mensagens=$rota ? $sala->mensagens($rotaId) : [];
        }

        pagina(
            'sala',
            'Sala do motorista',
            'avisos',
            compact('user','rotas','rota','rotaId','mensagens','texto','errors')
        );
    }
}
