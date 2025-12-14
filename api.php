<?php
require_once 'db.php';
session_start();

header('Content-Type: application/json');

// Determine the requested action and method once for all handlers below
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Decode JSON body into an array
function getJsonInput() {
    return json_decode(file_get_contents('php://input'), true);
}

// Guard endpoints that require a logged-in user
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    return $_SESSION['user_id'];
}

// Register a new user
if ($method === 'POST' && $action === 'register') {
    $data = getJsonInput();
    if (!isset($data['username'], $data['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->execute([$data['username'], password_hash($data['password'], PASSWORD_DEFAULT)]);
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['username'] = $data['username'];
        echo json_encode(['success' => true, 'user' => ['username' => $data['username']]]);
    } catch (Exception $e) {
        http_response_code(400); // Likely duplicate username
        echo json_encode(['error' => 'Username already exists']);
    }

// Login existing user
} elseif ($method === 'POST' && $action === 'login') {
    $data = getJsonInput();
    if (!isset($data['username'], $data['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing fields']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch();

    if ($user && password_verify($data['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        echo json_encode(['success' => true, 'user' => ['username' => $user['username']]]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }

// End session
} elseif ($method === 'POST' && $action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);

// Report current auth status
} elseif ($method === 'GET' && $action === 'check_auth') {
    if (isset($_SESSION['user_id'])) {
        echo json_encode(['authenticated' => true, 'user' => ['username' => $_SESSION['username']]]);
    } else {
        echo json_encode(['authenticated' => false]);
    }

// Fetch all places with aggregated ratings
} elseif ($method === 'GET' && $action === 'get_places') {
    try {
        $stmt = $pdo->query("
            SELECT p.*, u.username as created_by,
                   COALESCE(AVG(r.rating), 0) as avg_rating, 
                   COUNT(r.id) as rating_count 
            FROM places p 
            LEFT JOIN ratings r ON p.id = r.place_id 
            LEFT JOIN users u ON p.user_id = u.id
            GROUP BY p.id
        ");
        $places = $stmt->fetchAll();
        echo json_encode($places);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }

// Add a new place for the logged-in user
} elseif ($method === 'POST' && $action === 'add_place') {
    $userId = requireAuth();
    $data = getJsonInput();
    
    if (!isset($data['name'], $data['lat'], $data['lng'], $data['category'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO places (user_id, name, category, lat, lng, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $data['name'],
            $data['category'],
            $data['lat'],
            $data['lng'],
            $data['description'] ?? ''
        ]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }

// Create or update a rating for a place by the logged-in user
} elseif ($method === 'POST' && $action === 'rate_place') {
    $userId = requireAuth();
    $data = getJsonInput();

    if (!isset($data['place_id'], $data['rating'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    try {
        // Check if user already rated
        $stmt = $pdo->prepare("INSERT INTO ratings (place_id, user_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
        $stmt->execute([$data['place_id'], $userId, $data['rating'], $data['rating']]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }

} else {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
}
?>
