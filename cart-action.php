<?php
require_once 'includes/config.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'msg'=>'Bad request']); exit; }

$action = $_POST['action'] ?? '';
$db     = getDB();
$cid    = $_SESSION['cust_id'] ?? null;
$sid    = session_id();

function cartCount($db,$cid,$sid): int {
    if ($cid) { $s=$db->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE customer_id=?"); $s->execute([$cid]); }
    else       { $s=$db->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE session_id=?");   $s->execute([$sid]); }
    return (int)$s->fetchColumn();
}

switch ($action) {
    case 'add':
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $prod = $db->prepare("SELECT id,stock_qty FROM products WHERE id=? AND is_active=1");
        $prod->execute([$pid]); $prod = $prod->fetch();
        if (!$prod || $prod['stock_qty'] < $qty) { echo json_encode(['success'=>false,'msg'=>'Product unavailable']); exit; }
        // Check existing
        if ($cid) { $ex=$db->prepare("SELECT id,quantity FROM cart WHERE product_id=? AND customer_id=?"); $ex->execute([$pid,$cid]); }
        else       { $ex=$db->prepare("SELECT id,quantity FROM cart WHERE product_id=? AND session_id=?");   $ex->execute([$pid,$sid]); }
        $row = $ex->fetch();
        if ($row) {
            $db->prepare("UPDATE cart SET quantity=quantity+? WHERE id=?")->execute([$qty,$row['id']]);
        } else {
            if ($cid) $db->prepare("INSERT INTO cart(customer_id,product_id,quantity)VALUES(?,?,?)")->execute([$cid,$pid,$qty]);
            else       $db->prepare("INSERT INTO cart(session_id,product_id,quantity)VALUES(?,?,?)")->execute([$sid,$pid,$qty]);
        }
        echo json_encode(['success'=>true,'count'=>cartCount($db,$cid,$sid)]);
        break;

    case 'update':
        $cartId = (int)($_POST['cart_id'] ?? 0);
        $qty    = max(1, (int)($_POST['qty'] ?? 1));
        $db->prepare("UPDATE cart SET quantity=? WHERE id=?")->execute([$qty,$cartId]);
        echo json_encode(['success'=>true,'count'=>cartCount($db,$cid,$sid)]);
        break;

    case 'remove':
        $cartId = (int)($_POST['cart_id'] ?? 0);
        $db->prepare("DELETE FROM cart WHERE id=?")->execute([$cartId]);
        echo json_encode(['success'=>true,'count'=>cartCount($db,$cid,$sid)]);
        break;

    case 'clear':
        if ($cid) $db->prepare("DELETE FROM cart WHERE customer_id=?")->execute([$cid]);
        else       $db->prepare("DELETE FROM cart WHERE session_id=?")->execute([$sid]);
        echo json_encode(['success'=>true,'count'=>0]);
        break;

    default:
        echo json_encode(['success'=>false,'msg'=>'Unknown action']);
}
