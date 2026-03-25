<?php
// ============================================
//  index.php — Site principal VooMundo (com BD)
// ============================================
session_start();
require_once 'config.php';

// Carrega pacotes ativos da BD
$pacotes = $pdo->query("SELECT * FROM pacotes WHERE ativo = 1 ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VooMundo - Agência de Viagens</title>
<style>
    :root {
        --primary: #0077b6;
        --secondary: #90e0ef;
        --yellow: #ffd166;
    }
    body { margin:0; font-family:"Segoe UI",Arial,sans-serif; color:#333; scroll-behavior:smooth; background-color:#f0f8ff; }

    /* MENU */
    header { background:var(--primary); color:white; padding:15px 35px; display:flex; justify-content:space-between; align-items:center; position:fixed; width:100%; top:0; z-index:1000; box-shadow:0 3px 6px rgba(0,0,0,0.25); box-sizing:border-box; }
    header .logo { font-size:1.8em; font-weight:bold; }
    header ul { list-style:none; display:flex; gap:18px; margin:0; padding-right:20px; }
    header a { text-decoration:none; color:white; font-weight:bold; }
    header a:hover { color:var(--yellow); }
    .header-right { display:flex; align-items:center; gap:16px; }
    .user-badge { background:rgba(255,255,255,0.15); border-radius:20px; padding:6px 14px; font-size:.85rem; }
    .btn-login { background:var(--yellow); color:black; padding:7px 16px; border-radius:8px; font-size:.85rem; font-weight:bold; text-decoration:none; transition:.2s; }
    .btn-login:hover { background:#e0b000; color:white; }

    /* HERO */
    .hero { margin-top:70px; position:relative; text-align:center; color:white; height:600px; overflow:hidden; }
    .hero video { width:100%; height:100%; object-fit:cover; }
    .hero-text { position:absolute; top:45%; left:50%; transform:translate(-50%,-50%); }
    .hero-text h1 { font-size:3.5em; margin:0; text-shadow:2px 2px 5px black; }
    .hero-text p { font-size:1.3em; margin-bottom:20px; text-shadow:2px 2px 4px black; }
    .btn { background:var(--yellow); padding:14px 28px; text-decoration:none; color:black; border-radius:8px; font-weight:bold; transition:.3s; }
    .btn:hover { background:#e0b000; color:white; }

    /* SEÇÕES */
    .section { padding:90px 30px; text-align:center; }
    .gray { background:#f1f1f1; }

    /* DESTINOS */
    .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(270px,1fr)); gap:30px; margin-top:40px; }
    .card { background:white; border-radius:15px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.2); transition:.3s; }
    .card:hover { transform:scale(1.03); }
    .card img { width:100%; height:190px; object-fit:cover; }
    .card h3 { margin:10px; }

    /* PACOTES */
    .pacote { width:70%; margin:25px auto; padding:25px; background:white; border-radius:12px; border-left:6px solid var(--primary); box-shadow:0 2px 8px rgba(0,0,0,0.2); text-align:left; }
    .preco { color:var(--primary); font-size:22px; font-weight:bold; }

    /* FORMULÁRIOS */
    form { max-width:420px; margin:auto; display:flex; flex-direction:column; gap:15px; }
    form input, form textarea, form select { padding:14px; border-radius:8px; border:1px solid #ccc; font-size:1em; }
    form button { background:var(--primary); color:white; padding:14px; border-radius:8px; border:none; font-size:1.1em; font-weight:bold; cursor:pointer; }
    form button:hover { background:var(--yellow); color:black; }

    /* FEEDBACK MENSAGENS */
    .feedback { padding:12px 18px; border-radius:8px; text-align:center; font-weight:500; display:none; margin-top:10px; }
    .feedback.ok   { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
    .feedback.erro { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }

    /* FOOTER */
    footer { background:var(--primary); color:white; padding:25px; text-align:center; margin-top:50px; }
</style>
</head>
<body>

<!-- MENU -->
<header>
    <div class="logo">VooMundo</div>
    <nav>
        <ul>
            <li><a href="#inicio">Início</a></li>
            <li><a href="#destinos">Destinos</a></li>
            <li><a href="#pacotes">Pacotes</a></li>
            <li><a href="#sobre">Sobre Nós</a></li>
            <li><a href="#contacto">Contacto</a></li>
            <li><a href="#reserva">Reservas</a></li>
        </ul>
    </nav>
    <div class="header-right">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user_nome']) ?></span>
            <?php if ($_SESSION['user_tipo'] === 'admin'): ?>
                <a href="admin.php" class="btn-login">Painel Admin</a>
            <?php endif; ?>
            <a href="login.php?logout" class="btn-login">Sair</a>
        <?php else: ?>
            <a href="login.php" class="btn-login">Entrar / Registar</a>
        <?php endif; ?>
    </div>
</header>

<!-- HERO -->
<section id="inicio" class="hero">
    <video autoplay muted loop>
        <source src="mar.mp4" type="video/mp4">
        O seu navegador não suporta vídeo.
    </video>
    <div class="hero-text">
        <h1>Explora o Mundo</h1>
        <p>Descobre destinos incríveis ao melhor preço.</p>
        <a href="#pacotes" class="btn">Ver Pacotes</a>
    </div>
</section>

<!-- DESTINOS -->
<section id="destinos" class="section">
    <h2>Destinos Populares</h2>
    <div class="grid">
        <div class="card">
            <a href="#pacotes"><img src="paris.jpg" alt="Paris"></a>
            <h3>Paris</h3>
            <p>Paris espera por si: romance, arte e experiências únicas.</p>
        </div>
        <div class="card">
            <a href="#pacotes"><img src="riojanneiro.jpg" alt="Rio de Janeiro"></a>
            <h3>Rio de Janeiro</h3>
            <p>Sinta a emoção do Rio: sol, praia e diversão sem fim.</p>
        </div>
        <div class="card">
            <a href="#pacotes"><img src="santorini.jpg" alt="Santorini"></a>
            <h3>Santorini</h3>
            <p>Praias deslumbrantes e vilas brancas de sonho.</p>
        </div>
    </div>
</section>

<!-- PACOTES (carregados da BD) -->
<section id="pacotes" class="section gray">
    <h2>Pacotes Especiais</h2>
    <?php foreach ($pacotes as $p): ?>
    <article class="pacote">
        <h3><?= htmlspecialchars($p['nome']) ?> <?= $p['duracao'] ? '— '.$p['duracao'] : '' ?></h3>
        <p><?= htmlspecialchars($p['descricao']) ?></p>
        <span class="preco">€<?= number_format($p['preco'], 2, ',', '.') ?></span>
    </article>
    <?php endforeach; ?>
</section>

<!-- SOBRE -->
<section id="sobre" class="section">
    <h2>Sobre Nós</h2>
    <p>O VooMundo dedica-se à criação de experiências de viagem únicas, oferecendo pacotes personalizados e apoio total desde o planeamento até ao regresso.</p>
    <h3>Como funciona a nossa agência</h3>
    <ol style="max-width:600px;margin:20px auto;text-align:left;">
        <li>Escolha do destino ideal</li>
        <li>Seleção do pacote de viagem</li>
        <li>Confirmação e pagamento</li>
        <li>Acompanhamento até ao regresso</li>
    </ol>
    <h3 style="margin-top:40px">Onde Estamos</h3>
    <p style="color:black;font-weight:bold">Rua Teixeira de Pascoais, 4800-123, Guimarães, Portugal</p>
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3104.0213748419993!2d-8.297790384656605!3d41.44678957926586!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xd24f44e25c0d2d3%3A0x82c416ab5df2304c!2sRua%20do%20Est%C3%A1dio%2C%20Guimar%C3%A3es!5e0!3m2!1spt-PT!2spt!4v1698025062345!5m2!1spt-PT!2spt"
        width="600" height="450" style="border:0;display:block;margin:20px auto" allowfullscreen loading="lazy"></iframe>
    <h3 style="margin-top:30px">Vídeo da Nossa Agência</h3>
    <video controls width="600" style="display:block;margin:0 auto">
        <source src="agencia.mp4" type="video/mp4">
    </video>
    <h3 style="margin-top:30px">Áudio Institucional</h3>
    <audio controls style="display:block;margin:0 auto">
        <source src="audio.mp3" type="audio/mp3">
    </audio>
</section>

<!-- CONTACTO -->
<section id="contacto" class="section gray">
    <h2>Contacto</h2>
    <form id="contact-form">
        <input type="text"  id="c-nome"     placeholder="Nome" required>
        <input type="email" id="c-email"    placeholder="Email" required>
        <textarea           id="c-mensagem" placeholder="Mensagem" required rows="4"></textarea>
        <button type="submit">Enviar</button>
    </form>
    <div class="feedback" id="contact-fb"></div>
</section>

<!-- RESERVAS -->
<section id="reserva" class="section">
    <h2>Reservas</h2>
    <form id="reserva-form">
        <input type="text"  id="r-nome"  placeholder="Nome Completo" required>
        <input type="email" id="r-email" placeholder="Email" required>
        <select id="r-pacote" required>
            <option disabled selected>Escolhe o Pacote</option>
            <?php foreach ($pacotes as $p): ?>
            <option value="<?= htmlspecialchars($p['nome']) ?>"><?= htmlspecialchars($p['nome']) ?> — €<?= number_format($p['preco'],0,',','.') ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" id="r-data" required>
        <button type="submit">Confirmar Reserva</button>
    </form>
    <div class="feedback" id="reserva-fb"></div>
</section>

<footer>
    © 2026 VooMundo | Todos os direitos reservados
    <?php if (isset($_SESSION['user_id'])): ?>
        | <a href="admin.php" style="color:var(--yellow)">Painel Admin</a>
    <?php endif; ?>
</footer>

<script>
// ---------- Formulário de Contacto ----------
document.getElementById('contact-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const fb = document.getElementById('contact-fb');
    const data = new FormData();
    data.append('nome',     document.getElementById('c-nome').value);
    data.append('email',    document.getElementById('c-email').value);
    data.append('mensagem', document.getElementById('c-mensagem').value);

    try {
        const res  = await fetch('contacto.php', { method:'POST', body: data });
        const json = await res.json();
        fb.textContent = json.msg || json.erro;
        fb.className   = 'feedback ' + (json.ok ? 'ok' : 'erro');
        fb.style.display = 'block';
        if (json.ok) this.reset();
    } catch(err) {
        fb.textContent = 'Erro de ligação. Tenta novamente.';
        fb.className   = 'feedback erro';
        fb.style.display = 'block';
    }
});

// ---------- Formulário de Reservas ----------
document.getElementById('reserva-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const fb = document.getElementById('reserva-fb');
    const data = new FormData();
    data.append('nome',   document.getElementById('r-nome').value);
    data.append('email',  document.getElementById('r-email').value);
    data.append('pacote', document.getElementById('r-pacote').value);
    data.append('data',   document.getElementById('r-data').value);

    try {
        const res  = await fetch('reserva.php', { method:'POST', body: data });
        const json = await res.json();
        fb.textContent = json.msg || json.erro;
        fb.className   = 'feedback ' + (json.ok ? 'ok' : 'erro');
        fb.style.display = 'block';
        if (json.ok) this.reset();
    } catch(err) {
        fb.textContent = 'Erro de ligação. Tenta novamente.';
        fb.className   = 'feedback erro';
        fb.style.display = 'block';
    }
});
</script>

</body>
</html>