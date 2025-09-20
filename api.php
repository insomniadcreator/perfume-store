<?php
session_start();

header('Content-Type: application/json');

$products = json_decode(file_get_contents('products.json'), true);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? null;

switch ($action) {
    case 'getProducts':
        echo json_encode($products);
        break;

    case 'getProduct':
        $id = (int)($_GET['id'] ?? 0);
        $foundProduct = null;
        foreach ($products as $product) {
            if ($product['id'] === $id) {
                $foundProduct = $product;
                break;
            }
        }
        if ($foundProduct) {
            echo json_encode($foundProduct);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Product not found']);
        }
        break;

    case 'getCart':
        echo json_encode(array_values($_SESSION['cart']));
        break;

    case 'manageCart':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $productId = (int)($data['productId'] ?? 0);
            
            $productToAdd = null;
            foreach ($products as $p) {
                if ($p['id'] === $productId) {
                    $productToAdd = $p;
                    break;
                }
            }

            if (!$productToAdd) {
                http_response_code(404);
                echo json_encode(['error' => 'Product not found']);
                exit;
            }
            
            $operation = $data['operation'] ?? 'add';
            
            switch ($operation) {
                case 'add':
                    if (isset($_SESSION['cart'][$productId])) {
                        $_SESSION['cart'][$productId]['quantity']++;
                    } else {
                        $_SESSION['cart'][$productId] = $productToAdd;
                        $_SESSION['cart'][$productId]['quantity'] = 1;
                    }
                    break;

                case 'update':
                    $change = (int)($data['change'] ?? 0);
                    if (isset($_SESSION['cart'][$productId])) {
                        $_SESSION['cart'][$productId]['quantity'] += $change;
                        if ($_SESSION['cart'][$productId]['quantity'] <= 0) {
                            unset($_SESSION['cart'][$productId]);
                        }
                    }
                    break;

                case 'remove':
                    if (isset($_SESSION['cart'][$productId])) {
                        unset($_SESSION['cart'][$productId]);
                    }
                    break;
            }
        }
        echo json_encode(array_values($_SESSION['cart']));
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action specified']);
        break;
}
?>
