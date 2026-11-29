<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: /login");
    exit;
}

require_once '../src/controllers/agendamentos_controller.php';

$page = 'agendamentos';

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Agendamentos - Zzafrir Sistema</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="bg-gray-100 flex h-screen overflow-hidden">

    <?php include '../src/includes/layout/sidebar.php'; ?>

    <div
        class="flex-1 flex flex-col min-w-0 overflow-hidden"
        x-data="{
            modalNovo: false,
            editando: false,
            agendamentoId: '',
            clienteId: '',
            servicoId: '',
            funcionarioId: '',
            dataHorario: '',

            novoAgendamento() {
                this.editando = false;
                this.agendamentoId = '';
                this.clienteId = '';
                this.servicoId = '';
                this.funcionarioId = '';
                this.dataHorario = '';
                this.modalNovo = true;
            },

            editarAgendamento(item) {
                this.editando = true;
                this.agendamentoId = item.id;
                this.clienteId = item.cliente_id;
                this.servicoId = item.servico_id;
                this.funcionarioId = item.funcionario_id || '';
                this.dataHorario = item.data_horario.replace(' ', 'T').substring(0, 16);
                this.modalNovo = true;
            }
        }"
    >

        <?php include '../src/includes/layout/navbar.php'; ?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-4 lg:p-8">

            <!-- CABEÇALHO -->

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">

                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Gestão de Agendamentos
                    </h1>

                    <p class="text-sm text-gray-500">
                        Cadastre e gerencie seus agendamentos
                    </p>
                </div>

                <button
                    type="button"
                    @click="novoAgendamento()"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold shadow-md"
                >
                    + Novo Agendamento
                </button>

            </div>

            <!-- MENSAGENS -->

            <?php if (isset($_GET['sucesso'])): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-4">
                    Agendamento cadastrado com sucesso!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['editado'])): ?>
                <div class="bg-blue-100 text-blue-700 p-3 rounded-lg mb-4">
                    Agendamento atualizado com sucesso!
                </div>
            <?php endif; ?>

            <?php if (($_GET['erro'] ?? '') === 'dados_invalidos'): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                    Verifique os dados informados e tente novamente.
                </div>
            <?php endif; ?>

            <!-- BUSCA E FILTROS -->

            <div class="bg-white p-4 rounded-xl shadow-sm mb-6">

                <form method="GET" class="flex flex-col md:flex-row gap-4">

                    <input
                        type="text"
                        name="search"
                        value="<?= h($busca) ?>"
                        placeholder="Buscar por cliente, serviço ou funcionário..."
                        class="flex-1 border rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    >

                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="border rounded-lg px-4 py-2"
                    >
                        <option value="todos" <?= $filtroStatus === 'todos' ? 'selected' : '' ?>>
                            Todos os status
                        </option>

                        <option value="agendado" <?= $filtroStatus === 'agendado' ? 'selected' : '' ?>>
                            Agendados
                        </option>

                        <option value="concluido" <?= $filtroStatus === 'concluido' ? 'selected' : '' ?>>
                            Concluídos
                        </option>

                        <option value="cancelado" <?= $filtroStatus === 'cancelado' ? 'selected' : '' ?>>
                            Cancelados
                        </option>
                    </select>

                    <button
                        type="submit"
                        class="bg-gray-800 hover:bg-gray-900 text-white px-5 py-2 rounded-lg"
                    >
                        Buscar
                    </button>

                </form>

            </div>

            <!-- TABELA -->

            <div class="bg-white rounded-xl shadow-sm overflow-x-auto border">

                <table class="w-full text-left">

                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                        <tr>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">Serviço</th>
                            <th class="px-6 py-4">Funcionário</th>
                            <th class="px-6 py-4">Data e horário</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-center">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y text-gray-700">

                        <?php if (empty($agendamentos)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-400">
                                    Nenhum agendamento encontrado.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($agendamentos as $agendamento): ?>

                            <tr class="hover:bg-gray-50">

                                <td class="px-6 py-4 font-medium">
                                    <?= h($agendamento['cliente_nome']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm">
                                    <?= h($agendamento['servico_nome']) ?>
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= h($agendamento['funcionario_nome'] ?? 'Não definido') ?>
                                </td>

                                <td class="px-6 py-4 text-sm">
                                    <?= date('d/m/Y H:i', strtotime($agendamento['data_horario'])) ?>
                                </td>

                                <td class="px-6 py-4">

                                    <?php
                                    $statusClasses = [
                                        'agendado' => 'text-blue-600',
                                        'concluido' => 'text-green-600',
                                        'cancelado' => 'text-red-500'
                                    ];

                                    $statusNomes = [
                                        'agendado' => 'Agendado',
                                        'concluido' => 'Concluído',
                                        'cancelado' => 'Cancelado'
                                    ];
                                    ?>

                                    <span class="font-semibold <?= $statusClasses[$agendamento['status']] ?? '' ?>">
                                        <?= $statusNomes[$agendamento['status']] ?? h($agendamento['status']) ?>
                                    </span>

                                </td>

                                <td class="px-6 py-4 text-center whitespace-nowrap">

                                    <button
                                        type="button"
                                        @click='editarAgendamento(<?= h(json_encode([
                                            'id' => $agendamento['id'],
                                            'cliente_id' => $agendamento['cliente_id'],
                                            'servico_id' => $agendamento['servico_id'],
                                            'funcionario_id' => $agendamento['funcionario_id'],
                                            'data_horario' => $agendamento['data_horario']
                                        ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)'
                                        class="text-blue-600 hover:text-blue-800 mr-3 font-semibold text-sm"
                                    >
                                        Editar
                                    </button>

                                    <?php if ($agendamento['status'] === 'agendado'): ?>

                                        <form method="POST" class="inline">
                                            <input type="hidden" name="acao" value="alterar_status">
                                            <input type="hidden" name="id" value="<?= (int) $agendamento['id'] ?>">
                                            <input type="hidden" name="status" value="concluido">

                                            <button
                                                type="submit"
                                                class="text-green-600 hover:text-green-800 font-semibold text-sm mr-2"
                                            >
                                                Concluir
                                            </button>
                                        </form>

                                        <form method="POST" class="inline">
                                            <input type="hidden" name="acao" value="alterar_status">
                                            <input type="hidden" name="id" value="<?= (int) $agendamento['id'] ?>">
                                            <input type="hidden" name="status" value="cancelado">

                                            <button
                                                type="submit"
                                                class="text-red-500 hover:text-red-700 font-semibold text-sm"
                                            >
                                                Cancelar
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- MODAL CADASTRO / EDIÇÃO -->

            <div
                x-show="modalNovo"
                x-cloak
                x-transition.opacity
                @keydown.escape.window="modalNovo = false"
                @click.self="modalNovo = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >

                <div class="bg-white rounded-xl p-6 w-full max-w-lg shadow-2xl">

                    <h3
                        class="text-lg font-bold mb-5 text-gray-800"
                        x-text="editando ? 'Editar Agendamento' : 'Novo Agendamento'"
                    ></h3>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="acao"
                            :value="editando ? 'editar' : 'cadastrar'"
                        >

                        <input type="hidden" name="id" :value="agendamentoId">

                        <!-- CLIENTE -->

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Cliente
                        </label>

                        <select
                            name="cliente_id"
                            x-model="clienteId"
                            required
                            class="w-full border rounded-lg px-3 py-2 mb-4"
                        >
                            <option value="">Selecione um cliente</option>

                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?= (int) $cliente['id'] ?>">
                                    <?= h($cliente['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- SERVIÇO -->

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Serviço
                        </label>

                        <select
                            name="servico_id"
                            x-model="servicoId"
                            required
                            class="w-full border rounded-lg px-3 py-2 mb-4"
                        >
                            <option value="">Selecione um serviço</option>

                            <?php foreach ($servicos as $servico): ?>
                                <option value="<?= (int) $servico['id'] ?>">
                                    <?= h($servico['nome']) ?>
                                    - R$ <?= number_format($servico['preco'], 2, ',', '.') ?>
                                    (<?= (int) $servico['duracao_minutos'] ?> min)
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- FUNCIONÁRIO -->

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Funcionário
                        </label>

                        <select
                            name="funcionario_id"
                            x-model="funcionarioId"
                            class="w-full border rounded-lg px-3 py-2 mb-4"
                        >
                            <option value="">Não definido</option>

                            <?php foreach ($funcionarios as $funcionario): ?>
                                <option value="<?= (int) $funcionario['id'] ?>">
                                    <?= h($funcionario['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- DATA E HORÁRIO -->

                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Data e horário
                        </label>

                        <input
                            type="datetime-local"
                            name="data_horario"
                            x-model="dataHorario"
                            required
                            class="w-full border rounded-lg px-3 py-2 mb-5"
                        >

                        <!-- BOTÕES -->

                        <div class="flex justify-end gap-3">

                            <button
                                type="button"
                                @click="modalNovo = false"
                                class="px-4 py-2 text-gray-600 hover:text-gray-900"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg font-semibold"
                            >
                                Salvar
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </main>

    </div>

    <script src="assets/js/sidebar.js"></script>

</body>
</html>
