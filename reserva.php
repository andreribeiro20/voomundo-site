<?php
// ============================================
//  reserva.php — Gravar reserva na BD
//  Chamado via fetch() do index.php
// ============================================
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'erro' => 'Método inválido']);
    exit;
}

$nome    = trim($_POST['nome'] ?? '');
$email   = trim($_POST['email'] ?? '');
$pacote  = trim($_POST['pacote'] ?? '');
$data    = trim($_POST['data'] ?? '');

if (!$nome || !$email || !$pacote || !$data) {
    echo json_encode(['ok' => false, 'erro' => 'Preenche todos os campos.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'erro' => 'Email inválido.']);
    exit;
}

// Encontra o id do pacote pelo nome
$stmt = $pdo->prepare("SELECT id FROM pacotes WHERE nome = ? AND ativo = 1");
$stmt->execute([$pacote]);
$pacote_row = $stmt->fetch();
$pacote_id  = $pacote_row ? $pacote_row['id'] : null;

$stmt = $pdo->prepare("INSERT INTO reservas (nome_cliente, email_cliente, pacote_id, pacote_nome, data_viagem) VALUES (?,?,?,?,?)");
$stmt->execute([$nome, $email, $pacote_id, $pacote, $data]);

echo json_encode(['ok' => true, 'msg' => 'Reserva confirmada! Entraremos em contacto brevemente.']);