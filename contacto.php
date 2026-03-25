<?php
// ============================================
//  contacto.php — Gravar mensagem na BD
//  Chamado via fetch() do index.php
// ============================================
header('Content-Type: application/json');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'erro' => 'Método inválido']);
    exit;
}

$nome     = trim($_POST['nome'] ?? '');
$email    = trim($_POST['email'] ?? '');
$mensagem = trim($_POST['mensagem'] ?? '');

if (!$nome || !$email || !$mensagem) {
    echo json_encode(['ok' => false, 'erro' => 'Preenche todos os campos.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'erro' => 'Email inválido.']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO contactos (nome, email, mensagem) VALUES (?, ?, ?)");
$stmt->execute([$nome, $email, $mensagem]);

echo json_encode(['ok' => true, 'msg' => 'Mensagem enviada! Responderemos em breve.']);