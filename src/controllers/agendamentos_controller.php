<?php
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: /login");
    exit;
}

$usuario_id = (int) $_SESSION['user']['id'];

// Verifica se um registro pertence ao usuário e está ativo.
$registroAtivo = function ($tabela, $id) use ($pdo, $usuario_id) {
    $tabelasPermitidas = ['clientes', 'servicos', 'funcionarios'];

    if (!in_array($tabela, $tabelasPermitidas, true)) {
        return false;
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM {$tabela}
         WHERE id = ? AND usuario_id = ? AND ativo = 1"
    );

    $stmt->execute([$id, $usuario_id]);

    return (bool) $stmt->fetchColumn();
};

// ==============================
// AÇÕES POST
// ==============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao = $_POST['acao'] ?? '';

    // CADASTRAR
    if ($acao === 'cadastrar' || $acao === 'editar') {

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $cliente_id = filter_var($_POST['cliente_id'] ?? null, FILTER_VALIDATE_INT);
        $servico_id = filter_var($_POST['servico_id'] ?? null, FILTER_VALIDATE_INT);

        $funcionario_id = trim($_POST['funcionario_id'] ?? '');
        $funcionario_id = $funcionario_id === ''
            ? null
            : filter_var($funcionario_id, FILTER_VALIDATE_INT);

        $data_horario = trim($_POST['data_horario'] ?? '');

        $dataValida = DateTime::createFromFormat('Y-m-d\TH:i', $data_horario);

        $valido =
            $cliente_id !== false && $cliente_id > 0 &&
            $servico_id !== false && $servico_id > 0 &&
            ($funcionario_id === null || ($funcionario_id !== false && $funcionario_id > 0)) &&
            $dataValida !== false &&
            $dataValida->format('Y-m-d\TH:i') === $data_horario &&
            $registroAtivo('clientes', $cliente_id) &&
            $registroAtivo('servicos', $servico_id) &&
            ($funcionario_id === null || $registroAtivo('funcionarios', $funcionario_id));

        if ($acao === 'editar') {
            $valido = $valido && $id !== false && $id > 0;
        }

        if (!$valido) {
            header("Location: /agendamentos.php?erro=dados_invalidos");
            exit;
        }

        $data_sql = $dataValida->format('Y-m-d H:i:s');

        if ($acao === 'cadastrar') {

            $sql = "INSERT INTO agendamentos
                    (usuario_id, cliente_id, funcionario_id, servico_id, data_horario)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $usuario_id,
                $cliente_id,
                $funcionario_id,
                $servico_id,
                $data_sql
            ]);

            header("Location: /agendamentos.php?sucesso=1");
            exit;
        }

        // EDITAR
        $sql = "UPDATE agendamentos
                SET cliente_id = ?,
                    funcionario_id = ?,
                    servico_id = ?,
                    data_horario = ?
                WHERE id = ? AND usuario_id = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $cliente_id,
            $funcionario_id,
            $servico_id,
            $data_sql,
            $id,
            $usuario_id
        ]);

        header("Location: /agendamentos.php?editado=1");
        exit;
    }

    // ALTERAR STATUS
    if ($acao === 'alterar_status') {

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';

        if (
            $id !== false &&
            $id > 0 &&
            in_array($status, ['agendado', 'concluido', 'cancelado'], true)
        ) {
            $stmt = $pdo->prepare(
                "UPDATE agendamentos
                 SET status = ?
                 WHERE id = ? AND usuario_id = ?"
            );

            $stmt->execute([$status, $id, $usuario_id]);
        }

        header("Location: /agendamentos.php");
        exit;
    }

    header("Location: /agendamentos.php");
    exit;
}

// ==============================
// LISTAGEM E FILTROS
// ==============================

$busca = trim($_GET['search'] ?? '');
$filtroStatus = $_GET['status'] ?? 'todos';

if (!in_array($filtroStatus, ['todos', 'agendado', 'concluido', 'cancelado'], true)) {
    $filtroStatus = 'todos';
}

$sql = "SELECT
            a.*,
            c.nome AS cliente_nome,
            s.nome AS servico_nome,
            s.preco AS servico_preco,
            s.duracao_minutos,
            f.nome AS funcionario_nome
        FROM agendamentos a
        INNER JOIN clientes c ON c.id = a.cliente_id
        INNER JOIN servicos s ON s.id = a.servico_id
        LEFT JOIN funcionarios f ON f.id = a.funcionario_id
        WHERE a.usuario_id = ?
        AND a.ativo = 1";

$params = [$usuario_id];

if ($busca !== '') {
    $sql .= " AND (
                c.nome LIKE ?
                OR s.nome LIKE ?
                OR f.nome LIKE ?
            )";

    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
}

if ($filtroStatus !== 'todos') {
    $sql .= " AND a.status = ?";
    $params[] = $filtroStatus;
}

$sql .= " ORDER BY a.data_horario DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==============================
// DADOS PARA OS SELECTS
// ==============================

$stmt = $pdo->prepare(
    "SELECT id, nome FROM clientes
     WHERE usuario_id = ? AND ativo = 1
     ORDER BY nome"
);
$stmt->execute([$usuario_id]);
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT id, nome, preco, duracao_minutos FROM servicos
     WHERE usuario_id = ? AND ativo = 1
     ORDER BY nome"
);
$stmt->execute([$usuario_id]);
$servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT id, nome FROM funcionarios
     WHERE usuario_id = ? AND ativo = 1
     ORDER BY nome"
);
$stmt->execute([$usuario_id]);
$funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
