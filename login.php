<?php
// ============================================
//  login.php — Registo e Login de Utilizadores
// ============================================
session_start();
require_once 'config.php';

$mensagem = '';
$tipo_msg = '';

// ---------- REGISTO ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'registar') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($nome && $email && $senha) {
        // Verifica se email já existe
        $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $mensagem = 'Este email já está registado.';
            $tipo_msg = 'erro';
        } else {
            $hash = password_hash($senha, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO utilizadores (nome, email, senha, tipo) VALUES (?, ?, ?, 'cliente')");
            $stmt->execute([$nome, $email, $hash]);
            $mensagem = 'Conta criada com sucesso! Podes fazer login.';
            $tipo_msg = 'ok';
        }
    } else {
        $mensagem = 'Preenche todos os campos.';
        $tipo_msg = 'erro';
    }
}

// ---------- LOGIN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'login') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email && $senha) {
        $stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_tipo'] = $user['tipo'];

            // Admin vai para painel, cliente vai para o site
            if ($user['tipo'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $mensagem = 'Email ou senha incorretos.';
            $tipo_msg = 'erro';
        }
    } else {
        $mensagem = 'Preenche todos os campos.';
        $tipo_msg = 'erro';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VooMundo — Entrar / Registar</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap');

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        min-height: 100vh;
        display: flex; align-items: center; justify-content: center;
        background: #0a1628;
        font-family: 'DM Sans', sans-serif;
        position: relative;
        overflow: hidden;
    }

    /* Fundo decorativo */
    body::before {
        content: '';
        position: fixed; inset: 0;
        background:
            radial-gradient(ellipse 80% 60% at 20% 80%, rgba(0,119,182,0.25) 0%, transparent 60%),
            radial-gradient(ellipse 60% 50% at 80% 20%, rgba(144,224,239,0.12) 0%, transparent 55%);
        pointer-events: none;
    }

    .card {
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.1);
        backdrop-filter: blur(20px);
        border-radius: 24px;
        width: 100%;
        max-width: 440px;
        padding: 48px 40px;
        position: relative;
        z-index: 1;
    }

    .logo {
        font-family: 'Playfair Display', serif;
        font-size: 2rem;
        color: #90e0ef;
        text-align: center;
        margin-bottom: 8px;
        letter-spacing: -0.5px;
    }

    .tagline {
        text-align: center;
        color: rgba(255,255,255,0.4);
        font-size: 0.85rem;
        margin-bottom: 36px;
        font-weight: 300;
        letter-spacing: 0.5px;
    }

    /* Tabs */
    .tabs {
        display: flex;
        background: rgba(255,255,255,0.05);
        border-radius: 12px;
        padding: 4px;
        margin-bottom: 28px;
        gap: 4px;
    }
    .tab {
        flex: 1; padding: 10px;
        border: none; background: transparent;
        color: rgba(255,255,255,0.45);
        border-radius: 9px;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.9rem; font-weight: 500;
        cursor: pointer; transition: all .2s;
    }
    .tab.active {
        background: #0077b6;
        color: white;
    }

    /* Forms */
    .form-section { display: none; }
    .form-section.active { display: block; }

    label {
        display: block;
        color: rgba(255,255,255,0.5);
        font-size: 0.78rem;
        font-weight: 500;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        margin-bottom: 6px;
        margin-top: 18px;
    }
    label:first-of-type { margin-top: 0; }

    input {
        width: 100%;
        padding: 13px 16px;
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 10px;
        color: white;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.95rem;
        transition: border-color .2s;
        outline: none;
    }
    input:focus { border-color: #0077b6; background: rgba(0,119,182,0.08); }
    input::placeholder { color: rgba(255,255,255,0.2); }

    button[type="submit"] {
        width: 100%;
        margin-top: 28px;
        padding: 14px;
        background: #0077b6;
        color: white;
        border: none;
        border-radius: 10px;
        font-family: 'DM Sans', sans-serif;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        transition: background .2s, transform .1s;
        letter-spacing: 0.3px;
    }
    button[type="submit"]:hover  { background: #005f92; }
    button[type="submit"]:active { transform: scale(0.98); }

    .msg {
        margin-top: 18px;
        padding: 12px 16px;
        border-radius: 10px;
        font-size: 0.88rem;
        text-align: center;
    }
    .msg.ok   { background: rgba(29,158,117,0.18); color: #5de8b8; border: 1px solid rgba(29,158,117,0.3); }
    .msg.erro { background: rgba(220,53,69,0.15);  color: #ff8a96; border: 1px solid rgba(220,53,69,0.25); }

    .voltar {
        display: block; text-align: center;
        margin-top: 22px;
        color: rgba(255,255,255,0.3);
        font-size: 0.83rem;
        text-decoration: none;
        transition: color .2s;
    }
    .voltar:hover { color: #90e0ef; }
</style>
</head>
<body>

<div class="card">
    <div class="logo">VooMundo</div>
    <p class="tagline">A tua próxima aventura começa aqui</p>

    <div class="tabs">
        <button class="tab active" onclick="mostrarTab('login', this)">Entrar</button>
        <button class="tab"        onclick="mostrarTab('registar', this)">Criar conta</button>
    </div>

    <!-- LOGIN -->
    <div class="form-section active" id="tab-login">
        <form method="POST">
            <input type="hidden" name="acao" value="login">
            <label>Email</label>
            <input type="email" name="email" placeholder="o_teu@email.com" required>
            <label>Senha</label>
            <input type="password" name="senha" placeholder="••••••••" required>
            <button type="submit">Entrar</button>
        </form>
    </div>

    <!-- REGISTAR -->
    <div class="form-section" id="tab-registar">
        <form method="POST">
            <input type="hidden" name="acao" value="registar">
            <label>Nome completo</label>
            <input type="text" name="nome" placeholder="O teu nome" required>
            <label>Email</label>
            <input type="email" name="email" placeholder="o_teu@email.com" required>
            <label>Senha</label>
            <input type="password" name="senha" placeholder="Mínimo 6 caracteres" required>
            <button type="submit">Criar conta</button>
        </form>
    </div>

    <?php if ($mensagem): ?>
        <div class="msg <?= $tipo_msg ?>"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <a class="voltar" href="index.php">← Voltar ao site</a>
</div>

<script>
function mostrarTab(id, btn) {
    document.querySelectorAll('.form-section').forEach(f => f.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + id).classList.add('active');
    btn.classList.add('active');
}

<?php if ($tipo_msg === 'ok'): ?>
    // Muda para tab login após registo bem-sucedido
    setTimeout(() => mostrarTab('login', document.querySelectorAll('.tab')[0]), 1500);
<?php endif; ?>
</script>
</body>
</html>