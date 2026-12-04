<?php
declare(strict_types=1);

final class CadastroController {
    public function __construct(private PDO $db) {}

    private function opcoes(array $def): array {
        $listas=[];
        $campos=$def['campos'];

        foreach (['tipo'=>Veiculo::TIPOS,'situacao'=>Veiculo::SITUACOES,'categoria'=>Motorista::CATEGORIAS] as $key=>$opcoes) {
            if (isset($campos[$key])) {
                foreach ($opcoes as $valor) {
                    $listas[$key][]=[$valor,$valor,null];
                }
            }
        }

        if (isset($campos['rota_id'])) {
            foreach ((new Rota($this->db))->all() as $item) {
                $listas['rota_id'][]=[$item['id'],$item['nome'].' · '.$item['regiao'],null];
            }
        }

        foreach (['ponto_id'=>[Ponto::class,'nome'],'onibus_id'=>[Onibus::class,'codigo'],'motorista_id'=>[Motorista::class,'nome']] as $key=>[$classe,$campo]) {
            if (isset($campos[$key])) {
                foreach ((new $classe($this->db))->all() as $item) {
                    $listas[$key][]=[$item['id'],$item[$campo],$item['rota_id']];
                }
            }
        }

        return $listas;
    }

    public function executar(string $sec,array $def,?array $user,string $method): void {
        $acao=$_GET['acao'] ?? (!empty($def['ampliado']) ? 'novo' : 'listar');

        if (!in_array($acao,['listar','novo','editar','excluir'],true)) {
            throw new HttpErro(404,'Ação não encontrada.');
        }

        if ($acao!=='listar' || !empty($def['ampliado']) || $method==='POST') {
            exigir_perfil($user,true);
        }

        if ($method==='POST' && $acao==='listar') {
            throw new HttpErro(405,'Use o formulário da operação.');
        }

        $model=new $def['model']($this->db);
        $id=positive_id($_GET['id'] ?? null);
        $registro=[];
        $precisaId=in_array($acao,['editar','excluir'],true);

        if ($precisaId && (!$id || !($registro=$model->find($id)))) {
            throw new HttpErro(404,'Registro não encontrado.');
        }

        $errors=[];

        if ($method==='POST') {
            $input=array_filter($_POST,'is_string');

            try {
                if ($acao==='excluir') {
                    $model->delete($id);
                } else {
                    $model->save($input,$precisaId ? $id : 0);
                }

                $_SESSION['flash']=$acao==='excluir' ? 'Registro excluído.' : 'Cadastro salvo.';
                ir(url_tei($sec,['acao'=>'listar']));

            } catch (ValidationException $e) {
                $errors=$e->errors;

            } catch (PDOException $e) {
                $codigo=(int)($e->errorInfo[1] ?? 0);

                if (!in_array($codigo,[1062,1451,1452],true)) {
                    throw $e;
                }

                $errors['geral']=match ($codigo) {
                    1062=>'Um dos dados únicos já está cadastrado. Confira os identificadores e os vínculos.',
                    1451=>'Este registro tem vínculos. Transfira ou remova os vínculos antes de continuar.',
                    default=>'O vínculo selecionado mudou. Confira a rota e os cadastros relacionados.',
                };
            }

            if ($acao!=='excluir') {
                $registro=$input;

                if ($sec==='motoristas' && !empty($registro['foto_url'])) {
                    // Mantém a foto atual durante a edição.
                } elseif ($sec==='motoristas' && $precisaId) {
                    $atual=$model->find($id);
                    $registro['foto_url']=$atual['foto_url'] ?? '';
                }
            }

            http_response_code(422);
        }

        $lista=$acao==='listar' || $acao==='excluir' ? $model->all() : [];
        $opcoes=in_array($acao,['novo','editar'],true) ? $this->opcoes($def) : [];

        $titulo=match ($acao) {
            'novo'=>'Cadastrar '.$def['singular'],
            'editar'=>'Editar '.$def['singular'],
            default=>$def['titulo']
        };

        $view=in_array($acao,['listar','excluir'],true) ? 'cadastros/listar' : 'cadastros/formulario';

        pagina($view,$titulo,$sec,compact('user','sec','def','acao','registro','id','errors','lista','opcoes'));
    }
}
