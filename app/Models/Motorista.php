<?php
declare(strict_types=1);

final class Motorista extends CadastroPessoa {
    protected string $table = 'motoristas';

    protected array $columns = [
        'nome',
        'foto_url',
        'telefone',
        'email',
        'cnh',
        'categoria',
        'validade',
        'rota_id',
        'onibus_id'
    ];

    public const CATEGORIAS = ['A','B','C','D','E','AB','AC','AD','AE'];

    public function all(): array {
        return $this->db->query('SELECT m.*, r.nome AS rota_nome, o.codigo FROM motoristas m
            JOIN rotas r ON r.id=m.rota_id
            LEFT JOIN onibus o ON o.id=m.onibus_id
            ORDER BY m.nome, m.id')->fetchAll();
    }

    protected function validate(array $input, int $id): array {
        $errors = [];

        $nome = $this->text($input,'nome',100,$errors);
        $telefone = $this->telefone($input,$errors);
        $email = $this->text($input,'email',190,$errors);

        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) {
            $errors['email']='Informe um e-mail válido.';
        }

        $cnh = $this->text($input,'cnh',11,$errors);

        if (!preg_match('/^\d{11}$/D',$cnh)) {
            $errors['cnh']='Informe os 11 dígitos da CNH.';
        }

        $categoria = $input['categoria'] ?? '';

        if (!in_array($categoria,self::CATEGORIAS,true)) {
            $errors['categoria']='Escolha a categoria.';
        }

        $validade = $this->text($input,'validade',10,$errors);
        $data = DateTimeImmutable::createFromFormat('!Y-m-d',$validade);

        if (!$data || $data->format('Y-m-d')!==$validade || $data->format('Y') < 1000) {
            $errors['validade']='Informe uma data válida.';
        }

        $rota_id = $this->routeId($input,$errors);
        $onibus_id = positive_id($input['onibus_id'] ?? null) ?: null;

        if (($input['onibus_id'] ?? '') !== '') {
            $bus = (new Onibus($this->db))->find($onibus_id ?? 0);

            if (!$bus || (int)$bus['rota_id'] !== $rota_id) {
                $errors['onibus_id']='Escolha um veículo desta rota.';
            }
        }

        if ($id) {
            $atual=$this->find($id);
            $anterior=(int)($atual['onibus_id'] ?? 0);

            if ($anterior && $anterior!==$onibus_id && (new Veiculo($this->db))->find($anterior)) {
                $errors['onibus_id']='Altere primeiro o responsável no cadastro ampliado do veículo.';
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        $foto_url = $input['foto_url'] ?? '';

        return compact(
            'nome',
            'foto_url',
            'telefone',
            'email',
            'cnh',
            'categoria',
            'validade',
            'rota_id',
            'onibus_id'
        );
    }

    public function save(array $input, int $id = 0): int {
        $atual = $id ? $this->find($id) : null;

        if ($id && !$atual) {
            throw new ValidationException(['geral' => 'Motorista não encontrado.']);
        }

        $foto_url = $atual['foto_url'] ?? null;
        $arquivo = $_FILES['foto'] ?? null;
        $novaFoto = null;

        if ($arquivo && $arquivo['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($arquivo['error'] !== UPLOAD_ERR_OK) {
                throw new ValidationException(['foto' => 'Não foi possível enviar a imagem.']);
            }

            if ($arquivo['size'] > 2 * 1024 * 1024) {
                throw new ValidationException(['foto' => 'A imagem deve ter no máximo 2 MB.']);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($arquivo['tmp_name']);

            $tipos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($tipos[$mime])) {
                throw new ValidationException(['foto' => 'Envie uma imagem JPG, PNG ou WebP.']);
            }

            $pasta = ROOT_PATH . '/uploads';

            if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
                throw new ValidationException(['foto' => 'Não foi possível criar a pasta de imagens.']);
            }

            $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $tipos[$mime];
            $destino = $pasta . '/' . $nomeArquivo;

            if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
                throw new ValidationException(['foto' => 'Não foi possível salvar a imagem.']);
            }

            $novaFoto = $destino;
            $foto_url = 'uploads/' . $nomeArquivo;
        }

        $input['foto_url'] = $foto_url ?? '';

        try {
            $resultado = parent::save($input, $id);
        } catch (Throwable $e) {
            if ($novaFoto && is_file($novaFoto)) {
                unlink($novaFoto);
            }

            throw $e;
        }

        if ($novaFoto && !empty($atual['foto_url'])) {
            $antiga = ROOT_PATH . '/' . ltrim($atual['foto_url'], '/');

            if (is_file($antiga)) {
                unlink($antiga);
            }
        }

        return $resultado;
    }

    public function delete(int $id): void {
        $motorista=$this->find($id);
        $veiculo=(int)($motorista['onibus_id'] ?? 0);

        if ($veiculo && (new Veiculo($this->db))->find($veiculo)) {
            throw new ValidationException(['geral'=>'Transfira o veículo para outro motorista antes de excluir.']);
        }

        parent::delete($id);
    }
}