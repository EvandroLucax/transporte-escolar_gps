<?php
declare(strict_types=1);

// A ficha ampliada compartilha o ID, a capacidade e a rota do cadastro simplificado.
final class Veiculo extends CatalogModel {
    protected string $table='veiculos';
    protected array $columns=['placa','modelo','ano','tipo','situacao'];
    public const TIPOS=['Ônibus','Micro-ônibus','Van'];
    public const SITUACOES=['Ativo','Manutenção','Inativo'];
    private const CONSULTA='SELECT v.*, o.capacidade,o.rota_id, r.nome AS rota_nome,
        m.id AS motorista_id,m.nome AS motorista_nome FROM veiculos v JOIN onibus o ON o.id=v.id
        JOIN rotas r ON r.id=o.rota_id LEFT JOIN motoristas m ON m.onibus_id=o.id';
    public function all(): array {
        return $this->db->query(self::CONSULTA . ' ORDER BY v.placa')->fetchAll();
    }
    public function find(int $id): ?array {
        $s=$this->db->prepare(self::CONSULTA . ' WHERE v.id=?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }
    protected function validate(array $input,int $id): array {
        $errors=[];
        $placa=strtoupper(str_replace('-','',$this->text($input,'placa',8,$errors)));
        if (!preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/D',$placa)) { $errors['placa']='Use uma placa como ABC1D23 ou ABC1234.'; }
        $modelo=$this->text($input,'modelo',100,$errors);
        $ano=$this->integer($input,'ano',1900,(int)date('Y')+1,$errors);
        $capacidade=$this->integer($input,'capacidade',1,100,$errors);
        $rota_id=$this->routeId($input,$errors);
        $tipo=$input['tipo'] ?? '';
        $situacao=$input['situacao'] ?? '';
        if (!in_array($tipo,self::TIPOS,true)) { $errors['tipo']='Selecione o tipo.'; }
        if (!in_array($situacao,self::SITUACOES,true)) { $errors['situacao']='Selecione a situação.'; }
        $motorista_id=positive_id($input['motorista_id'] ?? null);
        $s=$this->db->prepare('SELECT rota_id,onibus_id FROM motoristas WHERE id=? FOR UPDATE');
        $s->execute([$motorista_id]);
        $motorista=$s->fetch();
        $vinculo=(int)($motorista['onibus_id'] ?? 0);
        if (!$motorista || (int)$motorista['rota_id']!==$rota_id) {
            $errors['motorista_id']='Escolha um motorista cadastrado nesta rota.';
        } elseif ($vinculo && $vinculo!==$id && ($id || $this->find($vinculo))) {
            $errors['motorista_id']='Este motorista já responde por outro veículo.';
        }
        if ($errors) { throw new ValidationException($errors); }
        return compact('placa','modelo','ano','capacidade','rota_id','tipo','situacao','motorista_id','vinculo');
    }
    public function save(array $input,int $id=0): int {
        $this->db->beginTransaction();
        try {
            $v=$this->validate($input,$id);
            $existing=$id ? $this->find($id) : null;
            if ($id && !$existing) { throw new ValidationException(['geral'=>'Veículo não encontrado.']); }
            $bus=new Onibus($this->db);
            $busId=$id ?: $v['vinculo'];
            if ($existing) {
                $this->db->prepare('UPDATE motoristas SET onibus_id=NULL WHERE onibus_id=?')->execute([$id]);
            }
            $codigo=$busId ? $bus->find($busId)['codigo'] : $v['placa'];
            $id=$bus->save(['codigo'=>$codigo,'capacidade'=>$v['capacidade'],'rota_id'=>$v['rota_id']],$busId);
            $valores=[$v['placa'],$v['modelo'],$v['ano'],$v['tipo'],$v['situacao'],$id];
            $sql=$existing ? 'UPDATE veiculos SET placa=?,modelo=?,ano=?,tipo=?,situacao=? WHERE id=?'
                : 'INSERT INTO veiculos (placa,modelo,ano,tipo,situacao,id) VALUES (?,?,?,?,?,?)';
            $this->db->prepare($sql)->execute($valores);
            $this->db->prepare('UPDATE motoristas SET onibus_id=? WHERE id=?')->execute([$id,$v['motorista_id']]);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function delete(int $id): void {
        $this->db->beginTransaction();
        try {
            parent::delete($id);
            $this->db->prepare('UPDATE motoristas SET onibus_id=NULL WHERE onibus_id=?')->execute([$id]);
            (new Onibus($this->db))->delete($id);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
}
