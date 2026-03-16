<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db   = getDB();
$type = $_GET['type'] ?? '';

switch ($type) {

    case 'orders':
        $rows = $db->query("
            SELECT o.order_number, COALESCE(CONCAT(c.first_name,' ',c.last_name),o.shipping_name) customer,
                   o.shipping_email, o.shipping_phone, o.shipping_address,
                   o.subtotal, o.shipping_fee, o.total, o.payment_method, o.status,
                   DATE_FORMAT(o.created_at,'%Y-%m-%d %H:%i') created
            FROM orders o LEFT JOIN customers c ON o.customer_id=c.id
            ORDER BY o.created_at DESC
        ")->fetchAll();
        exportCSV($rows, 'glowelle-orders-'.date('Ymd').'.csv', [
            'Order #','Customer','Email','Phone','Address','Subtotal','Shipping','Total','Payment','Status','Date'
        ]);
        break;

    case 'bookings':
        $rows = $db->query("
            SELECT a.id, a.customer_name, a.customer_email, a.customer_phone,
                   t.name treatment, a.appointment_date, a.appointment_time,
                   a.total_price, a.status, DATE_FORMAT(a.created_at,'%Y-%m-%d') booked_on
            FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ")->fetchAll();
        exportCSV($rows, 'glowelle-bookings-'.date('Ymd').'.csv', [
            'ID','Client','Email','Phone','Treatment','Date','Time','Price','Status','Booked On'
        ]);
        break;

    case 'products':
        $rows = $db->query("
            SELECT p.name, c.name category, p.sku, p.price, p.sale_price,
                   p.stock_qty, p.is_featured, p.is_bestseller, p.is_active,
                   p.rating, p.review_count, DATE_FORMAT(p.created_at,'%Y-%m-%d') created
            FROM products p LEFT JOIN categories c ON p.category_id=c.id
            ORDER BY p.name
        ")->fetchAll();
        exportCSV($rows, 'glowelle-products-'.date('Ymd').'.csv', [
            'Name','Category','SKU','Price','Sale Price','Stock','Featured','Bestseller','Active','Rating','Reviews','Created'
        ]);
        break;

    case 'customers':
        $rows = $db->query("
            SELECT CONCAT(c.first_name,' ',c.last_name) name, c.email, c.phone, c.city,
                   COUNT(DISTINCT o.id) orders, COALESCE(SUM(o.total),0) spent,
                   DATE_FORMAT(c.created_at,'%Y-%m-%d') joined
            FROM customers c LEFT JOIN orders o ON c.id=o.customer_id AND o.status!='cancelled'
            GROUP BY c.id ORDER BY c.created_at DESC
        ")->fetchAll();
        exportCSV($rows, 'glowelle-customers-'.date('Ymd').'.csv', [
            'Name','Email','Phone','City','Total Orders','Total Spent','Joined'
        ]);
        break;

    default:
        http_response_code(404);
        echo 'Unknown export type';
}
