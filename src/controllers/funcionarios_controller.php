<?php
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==============================
// PROTEÇÃO
// ==============================

if (!isset($_SESSION['user'])) {
    header("Location: /login");
    exit;
}

$usuario_id = (int) $_SESSION['user']['id'];

// ==============================
// AÇÕES (POST)
// ==============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao = $_POST['acao'] ?? '';

    // ==========================
    // CADASTRAR FUNCIONÁRIO
    // ==========================

    if ($acao === 'cadastrar') {

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $celular = trim($_POST['celular'] ?? '');

        $email = $email === '' ? null : $email;
        $celular = $celular === '' ? null : $celular;

        if (
            $nome !== '' &&
            mb_strlen($nome) <= 100 &&
            ($email === null || (
                filter_var($email, FILTER_VALIDATE_EMAIL) &&
                mb_strlen($email) <= 100
            )) &&
            ($celular === null || mb_strlen($celular) <= 20)
        ) {

            $sql = "INSERT INTO funcionarios
                    (usuario_id, nome, email, celular)
                    VALUES (?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $usuario_id,
                $nome,
                $email,
                $celular
            ]);

            header("Location: /funcionarios.php?sucesso=1");
            exit;
        }

        header("Location: /funcionarios.php?erro=dados_invalidos");
        exit;
    }

    // ==========================
    // EDITAR FUNCIONÁRIO
    // ==========================

    if ($acao === 'editar') {

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $celular = trim($_POST['celular'] ?? '');

        $email = $email === '' ? null : $email;
        $celular = $celular === '' ? null : $celular;

        if (
            $id !== false &&
            $id !== null &&
            $id > 0 &&
            $nome !== '' &&
            mb_strlen($nome) <= 100 &&
            ($email === null || (
                filter_var($email, FILTER_VALIDATE_EMAIL) &&
                mb_strlen($email) <= 100
            )) &&
            ($celular === null || mb_strlen($celular) <= 20)
        ) {

            $sql = "UPDATE funcionarios
                    SET nome = ?,
                        email = ?,
                        celular = ?
                    WHERE id = ?
                    AND usuario_id = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $nome,
                $email,
                $celular,
                $id,
                $usuario_id
            ]);

            header("Location: /funcionarios.php?editado=1");
            exit;
        }

        header("Location: /funcionarios.php?erro=dados_invalidos");
        exit;
    }

    // ==========================
    // ATIVAR / INATIVAR
    // ==========================

    if ($acao === 'toggle_status') {

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        if (
            $id !== false &&
            $id !== null &&
            $id > 0 &&
            in_array($status, ['0', '1'], true)
        ) {

            $sql = "UPDATE funcionarios
                    SET ativo = ?
                    WHERE id = ?
                    AND usuario_id = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                (int) $status,
                $id,
                $usuario_id
            ]);
        }

        header("Location: /funcionarios.php");
        exit;
    }

    // Ação desconhecida
    header("Location: /funcionarios.php");
    exit;
}

// ==============================
// LISTAGEM + FILTROS
// ==============================

$busca = trim($_GET['search'] ?? '');
$filtroStatus = $_GET['status'] ?? 'todos';

if (!in_array($filtroStatus, ['todos', 'ativos', 'inativos'], true)) {
    $filtroStatus = 'todos';
}

$sql = "SELECT *
        FROM funcionarios
        WHERE usuario_id = ?";

$params = [$usuario_id];

// Busca por nome, email ou celular
if ($busca !== '') {

    $sql .= " AND (
                nome LIKE ?
                OR email LIKE ?
                OR celular LIKE ?
              )";

    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
    $params[] = "%{$busca}%";
}

// Filtro de status
if ($filtroStatus === 'ativos') {

    $sql .= " AND ativo = 1";

} elseif ($filtroStatus === 'inativos') {

    $sql .= " AND ativo = 0";
}

// Ordenação
$sql .= " ORDER BY ativo DESC, nome ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$funcionarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
