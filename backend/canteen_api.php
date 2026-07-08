<?php
header('Content-Type: application/json');
include 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch($action) {
    case 'menuitems':
        fetchMenuItems($conn);
        break;
    case 'addtocart':
        addToCart($conn);
        break;
    case 'cart':
        fetchCartItems($conn);
        break;
    case 'checkout':
        handleCheckout($conn);
        break;
    case 'login':
        handleAdminLogin($conn);
        break;
    case 'additem':
        handleAddItem($conn);
        break;
    case 'edititem':
        handleEditItem($conn);
        break;
    case 'deleteitem':
        handleDeleteItem($conn);
        break;
    case 'orders':
        fetchOrders($conn);
        break;
    default:
        echo json_encode(["success" => false, "message" => "Invalid action"]);
}

$conn->close();

function fetchMenuItems($conn) {
    $sql = "SELECT * FROM items";
    $result = $conn->query($sql);

    $items = array();
    while($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    echo json_encode($items);
}

function addToCart($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    $itemId = $data['itemId'];

    $stmt = $conn->prepare("INSERT INTO cart (item_id, quantity) VALUES (?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1");
    $stmt->bind_param("i", $itemId);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}

function fetchCartItems($conn) {
    $sql = "SELECT items.id, items.name, items.description, items.price, cart.quantity
            FROM cart
            JOIN items ON cart.item_id = items.id";
    $result = $conn->query($sql);

    $cartItems = array();
    while($row = $result->fetch_assoc()) {
        $cartItems[] = $row;
    }

    echo json_encode($cartItems);
}

function handleCheckout($conn) {
    $sql = "SELECT SUM(items.price * cart.quantity) AS total_price
            FROM cart
            JOIN items ON cart.item_id = items.id";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $totalPrice = $row['total_price'];

    $stmt = $conn->prepare("INSERT INTO orders (total_price) VALUES (?)");
    $stmt->bind_param("d", $totalPrice);

    if ($stmt->execute()) {
        $orderId = $stmt->insert_id;

        $stmt = $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity) SELECT ?, item_id, quantity FROM cart");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        $conn->query("DELETE FROM cart");

        echo json_encode(["success" => true, "orderId" => $orderId]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}

function handleAdminLogin($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'];
    $password = $data['password'];

    // Replace with your own login logic, possibly using prepared statements
    if ($username == 'admin' && password_verify($password, '$2y$10$YOURHASHEDPASSWORD')) {
        session_start();
        $_SESSION['admin'] = true;
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid credentials"]);
    }
}

function handleAddItem($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = $data['name'];
    $price = $data['price'];
    $description = $data['description'];
    $image = $data['image'];

    $stmt = $conn->prepare("INSERT INTO items (name, price, description, image_url) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdss", $name, $price, $description, $image);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}

function handleEditItem($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'];
    $name = $data['name'];
    $price = $data['price'];
    $description = $data['description'];
    $image = $data['image'];

    $stmt = $conn->prepare("UPDATE items SET name=?, price=?, description=?, image_url=? WHERE id=?");
    $stmt->bind_param("sdssi", $name, $price, $description, $image, $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}

function handleDeleteItem($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'];

    $stmt = $conn->prepare("DELETE FROM items WHERE id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
}

function fetchOrders($conn) {
    $sql = "SELECT * FROM orders";
    $result = $conn->query($sql);

    $orders = array();
    while($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode($orders);
}
?>
