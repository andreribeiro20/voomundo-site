<?php
// ============================================
//  admin.php — Painel de Administração
// ============================================
session_start();
require_once 'config.php';

// Protege: só admin pode aceder
if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// ---------- AÇÕES ----------

// Eliminar reserva
if (isset($_GET['del_reserva'])) {
    $stmt = $pdo->prepare("DELETE FROM reservas WHERE id = ?");
    $stmt->execute([(int)$_GET['del_reserva']]);
    header('Location: admin.php?tab=reservas&msg=deleted');
    exit;
}

// Alterar estado reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['estado_reserva'])) {
    $stmt = $pdo->prepare("UPDATE reservas SET estado = ? WHERE id = ?");
    $stmt->execute([$_POST['estado_reserva'], (int)$_POST['reserva_id']]);
    header('Location: admin.php?tab=reservas');
    exit;
}

// Marcar contacto como lido
if (isset($_GET['lido'])) {
    $stmt = $pdo->prepare("UPDATE contactos SET lido = 1 WHERE id = ?");
    $stmt->execute([(int)$_GET['lido']]);
    header('Location: admin.php?tab=contactos');
    exit;
}

// Eliminar contacto
if (isset($_GET['del_contacto'])) {
    $stmt = $pdo->prepare("DELETE FROM contactos WHERE id = ?");
    $stmt->execute([(int)$_GET['del_contacto']]);
    header('Location: admin.php?tab=contactos');
    exit;
}

// Guardar / editar pacote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_pacote'])) {
    $id       = (int)($_POST['pacote_id'] ?? 0);
    $nome     = trim($_POST['p_nome']);
    $desc     = trim($_POST['p_desc']);
    $preco    = (float)$_POST['p_preco'];
    $duracao  = trim($_POST['p_duracao']);
    $destino  = trim($_POST['p_destino']);
    $ativo    = isset($_POST['p_ativo']) ? 1 : 0;

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE pacotes SET nome=?,descricao=?,preco=?,duracao=?,destino=?,ativo=? WHERE id=?");
        $stmt->execute([$nome, $desc, $preco, $duracao, $destino, $ativo, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO pacotes (nome,descricao,preco,duracao,destino,ativo) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$nome, $desc, $preco, $duracao, $destino, $ativo]);
    }
    header('Location: admin.php?tab=pacotes&msg=saved');
    exit;
}

// Eliminar pacote
if (isset($_GET['del_pacote'])) {
    $stmt = $pdo->prepare("DELETE FROM pacotes WHERE id = ?");
    $stmt->execute([(int)$_GET['del_pacote']]);
    header('Location: admin.php?tab=pacotes');
    exit;
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// ---------- DADOS ----------
$tab = $_GET['tab'] ?? 'dashboard';

// FILTROS — Reservas
$filtro_nome   = trim($_GET['f_nome'] ?? '');
$filtro_estado = trim($_GET['f_estado'] ?? '');
$filtro_pacote = trim($_GET['f_pacote'] ?? '');

$where_res = []; $params_res = [];
if ($filtro_nome)   { $where_res[] = "(nome_cliente LIKE ? OR email_cliente LIKE ?)"; $params_res[] = "%$filtro_nome%"; $params_res[] = "%$filtro_nome%"; }
if ($filtro_estado) { $where_res[] = "estado = ?"; $params_res[] = $filtro_estado; }
if ($filtro_pacote) { $where_res[] = "pacote_nome LIKE ?"; $params_res[] = "%$filtro_pacote%"; }
$sql_res = "SELECT * FROM reservas" . ($where_res ? " WHERE ".implode(" AND ", $where_res) : "") . " ORDER BY criado_em DESC";
$stmt_res = $pdo->prepare($sql_res);
$stmt_res->execute($params_res);
$reservas = $stmt_res->fetchAll();

// FILTROS — Pacotes
$filtro_destino = trim($_GET['f_destino'] ?? '');
$filtro_preco   = trim($_GET['f_preco'] ?? '');

$where_pac = []; $params_pac = [];
if ($filtro_destino) { $where_pac[] = "destino LIKE ?"; $params_pac[] = "%$filtro_destino%"; }
if ($filtro_preco)   { $where_pac[] = "preco <= ?";     $params_pac[] = (float)$filtro_preco; }
$sql_pac = "SELECT * FROM pacotes" . ($where_pac ? " WHERE ".implode(" AND ", $where_pac) : "") . " ORDER BY id";
$stmt_pac = $pdo->prepare($sql_pac);
$stmt_pac->execute($params_pac);
$pacotes = $stmt_pac->fetchAll();

$contactos    = $pdo->query("SELECT * FROM contactos ORDER BY criado_em DESC")->fetchAll();
$utilizadores = $pdo->query("SELECT id, nome, email, tipo, criado_em FROM utilizadores ORDER BY criado_em DESC")->fetchAll();

$total_reservas   = count($reservas);
$total_contactos  = count(array_filter($contactos, fn($c) => !$c['lido']));
$total_pacotes    = count($pacotes);
$total_utilizadores = count($utilizadores);
$receita = array_sum(array_column(
    array_filter($reservas, fn($r) => $r['estado'] === 'confirmada'),
    'id'  // será substituído por preco na query abaixo
));

// Receita real via JOIN
$receita_stmt = $pdo->query("SELECT SUM(p.preco) as total FROM reservas r LEFT JOIN pacotes p ON r.pacote_id = p.id WHERE r.estado = 'confirmada'");
$receita = $receita_stmt->fetch()['total'] ?? 0;

// Pacote para editar (se solicitado)
$editar_pacote = null;
if (isset($_GET['editar_pacote'])) {
    $stmt = $pdo->prepare("SELECT * FROM pacotes WHERE id = ?");
    $stmt->execute([(int)$_GET['editar_pacote']]);
    $editar_pacote = $stmt->fetch();
    $tab = 'pacotes';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VooMundo — Painel Admin</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap');

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --bg: #0f1923;
        --surface: #1a2535;
        --surface2: #1f2d3d;
        --border: rgba(255,255,255,0.07);
        --accent: #0077b6;
        --accent2: #90e0ef;
        --text: #e8edf2;
        --muted: rgba(232,237,242,0.45);
        --success: #1D9E75;
        --warning: #f59e0b;
        --danger: #ef4444;
    }

    body { background: var(--bg); color: var(--text); font-family: 'DM Sans', sans-serif; min-height: 100vh; display: flex; }

    /* SIDEBAR */
    .sidebar {
        width: 220px; background: var(--surface); border-right: 1px solid var(--border);
        display: flex; flex-direction: column; padding: 24px 0;
        position: fixed; top: 0; left: 0; height: 100vh;
    }
    .sidebar-logo { font-size: 1.4rem; font-weight: 600; color: var(--accent2); padding: 0 24px 28px; letter-spacing: -0.3px; }
    .nav-item {
        display: flex; align-items: center; gap: 10px;
        padding: 11px 24px; color: var(--muted);
        text-decoration: none; font-size: 0.9rem; font-weight: 500;
        border-left: 3px solid transparent; transition: all .2s;
    }
    .nav-item:hover { color: var(--text); background: rgba(255,255,255,0.04); }
    .nav-item.active { color: var(--accent2); border-left-color: var(--accent2); background: rgba(144,224,239,0.06); }
    .nav-icon { font-size: 1rem; width: 20px; text-align: center; }
    .sidebar-bottom { margin-top: auto; padding: 0 24px; }
    .user-info { font-size: 0.8rem; color: var(--muted); padding-bottom: 12px; }
    .logout-btn {
        display: block; padding: 9px 14px;
        background: rgba(239,68,68,0.12); color: #ff8a96;
        border-radius: 8px; text-decoration: none;
        font-size: 0.85rem; text-align: center;
        transition: background .2s;
    }
    .logout-btn:hover { background: rgba(239,68,68,0.2); }

    /* MAIN */
    .main { margin-left: 220px; flex: 1; padding: 32px; min-height: 100vh; }

    .page-title { font-size: 1.5rem; font-weight: 600; margin-bottom: 24px; }

    /* STATS */
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 32px; }
    .stat-card {
        background: var(--surface); border: 1px solid var(--border);
        border-radius: 14px; padding: 20px;
    }
    .stat-label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 8px; }
    .stat-value { font-size: 1.9rem; font-weight: 600; }
    .stat-card.accent .stat-value { color: var(--accent2); }
    .stat-card.success .stat-value { color: #5de8b8; }
    .stat-card.warning .stat-value { color: #fbbf24; }

    /* TABELA */
    .table-wrap { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; }
    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
    th { background: var(--surface2); padding: 13px 16px; text-align: left; color: var(--muted); font-weight: 500; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.6px; }
    td { padding: 12px 16px; border-top: 1px solid var(--border); vertical-align: middle; }
    tr:hover td { background: rgba(255,255,255,0.02); }

    /* BADGES */
    .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
    .badge-pendente  { background: rgba(245,158,11,0.15); color: #fbbf24; }
    .badge-confirmada{ background: rgba(29,158,117,0.15); color: #5de8b8; }
    .badge-cancelada { background: rgba(239,68,68,0.15); color: #ff8a96; }
    .badge-admin     { background: rgba(144,224,239,0.15); color: var(--accent2); }
    .badge-cliente   { background: rgba(255,255,255,0.07); color: var(--muted); }

    /* BOTÕES */
    .btn-sm {
        padding: 5px 12px; border-radius: 7px; border: none;
        font-family: 'DM Sans', sans-serif; font-size: 0.8rem; font-weight: 500;
        cursor: pointer; text-decoration: none; display: inline-block; transition: .15s;
    }
    .btn-danger  { background: rgba(239,68,68,0.15); color: #ff8a96; }
    .btn-danger:hover  { background: rgba(239,68,68,0.28); }
    .btn-success { background: rgba(29,158,117,0.15); color: #5de8b8; }
    .btn-success:hover { background: rgba(29,158,117,0.28); }
    .btn-primary { background: var(--accent); color: white; }
    .btn-primary:hover { background: #005f92; }

    /* FORM PACOTE */
    .form-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; margin-bottom: 24px; }
    .form-card h3 { font-size: 1rem; font-weight: 500; margin-bottom: 18px; color: var(--accent2); }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group.full { grid-column: 1 / -1; }
    .form-group label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.6px; }
    .form-group input, .form-group textarea, .form-group select {
        background: var(--bg); border: 1px solid var(--border);
        border-radius: 8px; color: var(--text);
        padding: 10px 12px; font-family: 'DM Sans', sans-serif; font-size: 0.9rem;
        outline: none; transition: border-color .2s;
    }
    .form-group input:focus, .form-group textarea:focus { border-color: var(--accent); }
    .form-actions { display: flex; gap: 10px; margin-top: 16px; }

    .msg-ok   { background: rgba(29,158,117,.15); color: #5de8b8; padding: 10px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem; }
    .msg-del  { background: rgba(239,68,68,.12); color: #ff8a96; padding: 10px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem; }

    select.estado-sel { background: var(--bg); border: 1px solid var(--border); color: var(--text); border-radius: 6px; padding: 4px 8px; font-size: 0.82rem; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">✈ VooMundo</div>
    <nav>
        <a href="?tab=dashboard" class="nav-item <?= $tab==='dashboard' ? 'active':'' ?>"><span class="nav-icon">📊</span> Dashboard</a>
        <a href="?tab=reservas"  class="nav-item <?= $tab==='reservas'  ? 'active':'' ?>"><span class="nav-icon">🗓</span> Reservas</a>
        <a href="?tab=pacotes"   class="nav-item <?= $tab==='pacotes'   ? 'active':'' ?>"><span class="nav-icon">🌍</span> Pacotes</a>
        <a href="?tab=contactos" class="nav-item <?= $tab==='contactos' ? 'active':'' ?>">
            <span class="nav-icon">✉</span> Contactos
            <?php if ($total_contactos > 0): ?>
                <span style="background:var(--danger);color:white;border-radius:10px;font-size:0.7rem;padding:1px 7px;margin-left:auto"><?= $total_contactos ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=utilizadores" class="nav-item <?= $tab==='utilizadores' ? 'active':'' ?>"><span class="nav-icon">👤</span> Utilizadores</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="user-info">Sessão: <?= htmlspecialchars($_SESSION['user_nome']) ?></div>
        <a href="?logout" class="logout-btn">Terminar sessão</a>
    </div>
</aside>

<!-- MAIN -->
<main class="main">

<?php if ($tab === 'dashboard'): ?>
    <div class="page-title">Dashboard</div>
    <div class="stats">
        <div class="stat-card accent">
            <div class="stat-label">Reservas total</div>
            <div class="stat-value"><?= $total_reservas ?></div>
        </div>
        <div class="stat-card success">
            <div class="stat-label">Receita confirmada</div>
            <div class="stat-value">€<?= number_format($receita, 0, ',', '.') ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pacotes ativos</div>
            <div class="stat-value"><?= $total_pacotes ?></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-label">Msgs não lidas</div>
            <div class="stat-value"><?= $total_contactos ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Utilizadores</div>
            <div class="stat-value"><?= $total_utilizadores ?></div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Cliente</th><th>Pacote</th><th>Data viagem</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($reservas, 0, 8) as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['nome_cliente']) ?><br><span style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($r['email_cliente']) ?></span></td>
                <td><?= htmlspecialchars($r['pacote_nome']) ?></td>
                <td><?= $r['data_viagem'] ?></td>
                <td><span class="badge badge-<?= $r['estado'] ?>"><?= ucfirst($r['estado']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'reservas'): ?>
    <div class="page-title">Reservas</div>
    <?php if (isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
        <div class="msg-del">Reserva eliminada.</div>
    <?php endif; ?>

    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:flex-end">
        <input type="hidden" name="tab" value="reservas">
        <div style="display:flex;flex-direction:column;gap:4px">
            <label style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px">Nome / Email</label>
            <input type="text" name="f_nome" value="<?= htmlspecialchars($filtro_nome) ?>" placeholder="Pesquisar..." style="background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;font-size:.88rem;width:180px">
        </div>
        <div style="display:flex;flex-direction:column;gap:4px">
            <label style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px">Estado</label>
            <select name="f_estado" style="background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;font-size:.88rem">
                <option value="">Todos</option>
                <option value="pendente"   <?= $filtro_estado==='pendente'   ?'selected':'' ?>>Pendente</option>
                <option value="confirmada" <?= $filtro_estado==='confirmada' ?'selected':'' ?>>Confirmada</option>
                <option value="cancelada"  <?= $filtro_estado==='cancelada'  ?'selected':'' ?>>Cancelada</option>
            </select>
        </div>
        <div style="display:flex;flex-direction:column;gap:4px">
            <label style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px">Pacote</label>
            <input type="text" name="f_pacote" value="<?= htmlspecialchars($filtro_pacote) ?>" placeholder="Nome do pacote..." style="background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;font-size:.88rem;width:160px">
        </div>
        <button type="submit" class="btn-sm btn-primary" style="padding:9px 16px">Filtrar</button>
        <?php if ($filtro_nome || $filtro_estado || $filtro_pacote): ?>
            <a href="?tab=reservas" class="btn-sm btn-danger" style="padding:9px 16px">Limpar</a>
            <span style="font-size:.82rem;color:var(--muted);align-self:center"><?= count($reservas) ?> resultado(s)</span>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Cliente</th><th>Pacote</th><th>Data viagem</th><th>Estado</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($reservas as $r): ?>
            <tr>
                <td style="color:var(--muted)">#<?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['nome_cliente']) ?><br><span style="color:var(--muted);font-size:.8rem"><?= htmlspecialchars($r['email_cliente']) ?></span></td>
                <td><?= htmlspecialchars($r['pacote_nome']) ?></td>
                <td><?= $r['data_viagem'] ?></td>
                <td>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="reserva_id" value="<?= $r['id'] ?>">
                        <select name="estado_reserva" class="estado-sel" onchange="this.form.submit()">
                            <option value="pendente"   <?= $r['estado']==='pendente'   ?'selected':'' ?>>Pendente</option>
                            <option value="confirmada" <?= $r['estado']==='confirmada' ?'selected':'' ?>>Confirmada</option>
                            <option value="cancelada"  <?= $r['estado']==='cancelada'  ?'selected':'' ?>>Cancelada</option>
                        </select>
                    </form>
                </td>
                <td><a href="?del_reserva=<?= $r['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Eliminar reserva?')">Eliminar</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$reservas): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:32px">Sem reservas ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'pacotes'): ?>
    <div class="page-title">Pacotes de Viagem</div>
    <?php if (isset($_GET['msg']) && $_GET['msg']==='saved'): ?>
        <div class="msg-ok">Pacote guardado com sucesso.</div>
    <?php endif; ?>

    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:flex-end">
        <input type="hidden" name="tab" value="pacotes">
        <div style="display:flex;flex-direction:column;gap:4px">
            <label style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px">Destino</label>
            <input type="text" name="f_destino" value="<?= htmlspecialchars($filtro_destino) ?>" placeholder="ex: França..." style="background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;font-size:.88rem;width:160px">
        </div>
        <div style="display:flex;flex-direction:column;gap:4px">
            <label style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.6px">Preço máximo (€)</label>
            <input type="number" name="f_preco" value="<?= htmlspecialchars($filtro_preco) ?>" placeholder="ex: 1500" style="background:var(--bg);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:8px 12px;font-size:.88rem;width:140px">
        </div>
        <button type="submit" class="btn-sm btn-primary" style="padding:9px 16px">Filtrar</button>
        <?php if ($filtro_destino || $filtro_preco): ?>
            <a href="?tab=pacotes" class="btn-sm btn-danger" style="padding:9px 16px">Limpar</a>
            <span style="font-size:.82rem;color:var(--muted);align-self:center"><?= count($pacotes) ?> resultado(s)</span>
        <?php endif; ?>
    </form>

    <!-- Formulário novo/editar -->
    <div class="form-card">
        <h3><?= $editar_pacote ? '✏️ Editar pacote' : '＋ Novo pacote' ?></h3>
        <form method="POST">
            <input type="hidden" name="guardar_pacote" value="1">
            <input type="hidden" name="pacote_id" value="<?= $editar_pacote['id'] ?? 0 ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nome</label>
                    <input type="text" name="p_nome" required value="<?= htmlspecialchars($editar_pacote['nome'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Destino</label>
                    <input type="text" name="p_destino" value="<?= htmlspecialchars($editar_pacote['destino'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Preço (€)</label>
                    <input type="number" name="p_preco" step="0.01" required value="<?= $editar_pacote['preco'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Duração</label>
                    <input type="text" name="p_duracao" placeholder="ex: 7 dias" value="<?= htmlspecialchars($editar_pacote['duracao'] ?? '') ?>">
                </div>
                <div class="form-group full">
                    <label>Descrição</label>
                    <textarea name="p_desc" rows="3"><?= htmlspecialchars($editar_pacote['descricao'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-sm btn-primary">Guardar pacote</button>
                <?php if ($editar_pacote): ?>
                    <a href="?tab=pacotes" class="btn-sm btn-danger">Cancelar edição</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Destino</th><th>Preço</th><th>Duração</th><th>Ativo</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($pacotes as $p): ?>
            <tr>
                <td style="color:var(--muted)">#<?= $p['id'] ?></td>
                <td><?= htmlspecialchars($p['nome']) ?></td>
                <td><?= htmlspecialchars($p['destino']) ?></td>
                <td style="color:#5de8b8;font-weight:500">€<?= number_format($p['preco'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($p['duracao']) ?></td>
                <td><span class="badge <?= $p['ativo'] ? 'badge-confirmada':'badge-cancelada' ?>"><?= $p['ativo'] ? 'Sim':'Não' ?></span></td>
                <td style="display:flex;gap:6px">
                    <a href="?editar_pacote=<?= $p['id'] ?>" class="btn-sm btn-success">Editar</a>
                    <a href="?del_pacote=<?= $p['id'] ?>"    class="btn-sm btn-danger" onclick="return confirm('Eliminar pacote?')">Eliminar</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'contactos'): ?>
    <div class="page-title">Mensagens de Contacto</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nome</th><th>Email</th><th>Mensagem</th><th>Data</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($contactos as $c): ?>
            <tr style="<?= !$c['lido'] ? 'background:rgba(0,119,182,0.05)':'' ?>">
                <td><?= htmlspecialchars($c['nome']) ?><?= !$c['lido'] ? ' <span style="background:var(--accent);color:white;border-radius:8px;font-size:.7rem;padding:1px 6px">nova</span>':'' ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td style="max-width:300px"><?= htmlspecialchars(mb_substr($c['mensagem'],0,100)) ?>...</td>
                <td style="color:var(--muted);font-size:.82rem"><?= $c['criado_em'] ?></td>
                <td style="display:flex;gap:6px">
                    <?php if (!$c['lido']): ?>
                        <a href="?lido=<?= $c['id'] ?>" class="btn-sm btn-success">Marcar lida</a>
                    <?php endif; ?>
                    <a href="?del_contacto=<?= $c['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Eliminar mensagem?')">Eliminar</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$contactos): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:32px">Sem mensagens ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($tab === 'utilizadores'): ?>
    <div class="page-title">Utilizadores Registados</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th><th>Registado em</th></tr></thead>
            <tbody>
            <?php foreach ($utilizadores as $u): ?>
            <tr>
                <td style="color:var(--muted)">#<?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['nome']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge badge-<?= $u['tipo'] ?>"><?= ucfirst($u['tipo']) ?></span></td>
                <td style="color:var(--muted);font-size:.82rem"><?= $u['criado_em'] ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>
</main>

</body>
</html>