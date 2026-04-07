<?php

header("Content-Type: application/json");

// ==========================
// CONEXÃO COM BANCO (CORRIGIDA)
// ==========================
function getConnection() {
    $host = "mysql"; // nome do serviço no docker
    $db = "meu_banco";
    $user = "meu_usuario";
    $pass = "minha_senha";

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die(json_encode(["error" => "Erro na conexão: " . $e->getMessage()]));
    }
}

// ==========================
// ROTEAMENTO SIMPLES
// ==========================
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = explode('/', trim($_SERVER['REQUEST_URI'], '/'));

// remove index.php da URL se existir
if ($requestUri[0] == 'index.php') {
    array_shift($requestUri);
}

// ==========================
// ROTAS USERS (CRUD)
// ==========================

// GET /users
if ($method == 'GET' && count($requestUri) == 1 && $requestUri[0] == 'users') {
    $pdo = getConnection();
    $stmt = $pdo->query("SELECT * FROM users");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// POST /users
elseif ($method == 'POST' && count($requestUri) == 1 && $requestUri[0] == 'users') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['name']) || !isset($input['email'])) {
        echo json_encode(["error" => "Dados inválidos"]);
        exit;
    }

    $pdo = getConnection();

    $stmt = $pdo->prepare("INSERT INTO users (name, email) VALUES (:name, :email)");
    $stmt->execute([
        ':name' => $input['name'],
        ':email' => $input['email']
    ]);

    echo json_encode([
        "message" => "Usuário criado",
        "id" => $pdo->lastInsertId()
    ]);
}

// GET /users/{id}
elseif ($method == 'GET' && count($requestUri) == 2 && $requestUri[0] == 'users') {
    $pdo = getConnection();
    $id = $requestUri[1];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    echo $user ? json_encode($user) : json_encode(["error" => "Usuário não encontrado"]);
}

// PUT /users/{id}
elseif ($method == 'PUT' && count($requestUri) == 2 && $requestUri[0] == 'users') {
    $pdo = getConnection();
    $id = $requestUri[1];

    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['name']) || !isset($input['email'])) {
        echo json_encode(["error" => "Dados inválidos"]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id");
    $stmt->execute([
        ':name' => $input['name'],
        ':email' => $input['email'],
        ':id' => $id
    ]);

    echo json_encode(["message" => "Usuário atualizado"]);
}

// DELETE /users/{id}
elseif ($method == 'DELETE' && count($requestUri) == 2 && $requestUri[0] == 'users') {
    $pdo = getConnection();
    $id = $requestUri[1];

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode(["message" => "Usuário deletado"]);
}

// Rota inválida
else {
    echo json_encode(["error" => "Rota não encontrada"]);
}