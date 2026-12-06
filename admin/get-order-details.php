<?php
require_once 'includes/functions.php';
require_once 'includes/check-login.php';

// Debug function
function logDebug($message) {
    $logFile = __DIR__ . '/order_details_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

logDebug("get-order-details.php script started");
logDebug("REQUEST: " . json_encode($_REQUEST));
logDebug("GET: " . json_encode($_GET));

// Set proper content type for AJAX response
header('Content-Type: text/html; charset=utf-8');

// Check if order_id is provided
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    logDebug("Error: No order_id provided");
    echo '<div class="alert alert-danger">Invalid order ID</div>';
    exit();
}

$order_id = intval($_GET['order_id']);
logDebug("Processing order_id: $order_id");

$func = new Functions();

// Get order details
logDebug("Fetching order details for ID: $order_id");
$order = $func->getOrderById($order_id);

if (!$order) {
    logDebug("Error: Order not found for ID: $order_id");
    echo '<div class="alert alert-danger">Order not found</div>';
    exit();
}

logDebug("Order found: " . json_encode($order));

// Get order items
logDebug("Fetching order items for order ID: $order_id");
$order_items = $func->getOrderItems($order_id);
logDebug("Order items found: " . (is_array($order_items) ? count($order_items) : 'none'));

// Get customer details
logDebug("Fetching customer details for ID: {$order[0]['customer_id']}");
// Attempt to fetch customer details using available method
// If getCustomerById doesn't exist, try getUserById or fetch from orders directly
if (method_exists($func, 'getCustomerById')) {
    $customer = $func->getCustomerById($order[0]['customer_id']);
} elseif (method_exists($func, 'getUserById')) {
    $customer = $func->getUserById($order[0]['customer_id']);
} else {
    // Fallback: extract customer info from order data if available
    // Note: getOrderById returns 'user_name' not 'customer_name'
    $customer = [
        'name'    => isset($order[0]['user_name'])        ? $order[0]['user_name']        : (isset($order[0]['customer_name']) ? $order[0]['customer_name'] : 'N/A'),
        'email'   => isset($order[0]['user_email'])       ? $order[0]['user_email']       : (isset($order[0]['customer_email']) ? $order[0]['customer_email'] : 'N/A'),
        'phone'   => isset($order[0]['user_phone'])       ? $order[0]['user_phone']       : (isset($order[0]['customer_phone']) ? $order[0]['customer_phone'] : 'N/A'),
        'address' => isset($order[0]['delivery_address']) ? $order[0]['delivery_address'] : (isset($order[0]['customer_address']) ? $order[0]['customer_address'] : 'N/A')
    ];
}
logDebug("Customer found: " . json_encode($customer));
?>

<?php
// Make sure we have order data in the expected format
if (!is_array($order) || empty($order)) {
    logDebug("Error: Order data is not in expected format");
    echo '<div class="alert alert-danger">Error: Order data is not in expected format</div>';
    exit();
}

// Get the first order record if it's a multi-dimensional array
if (isset($order[0]) && is_array($order[0])) {
    $orderData = $order[0];
    logDebug("Using first element of order array");
} else {
    $orderData = $order;
    logDebug("Using order array directly");
}
?>

<div class="row">
    <div class="col-md-6">
        <h5>Order Information</h5>
        <table class="table table-bordered">
            <tr>
                <th>Order ID</th>
                <td>#<?php echo htmlspecialchars($orderData['id']); ?></td>
            </tr>
            <tr>
                <th>Order Date</th>
                <td><?php echo date('M d, Y H:i', strtotime($orderData['order_date'])); ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <span class="badge <?php 
                        if($orderData['status'] == 'Pending') echo 'badge-warning';
                        elseif($orderData['status'] == 'Processing') echo 'badge-info';
                        elseif($orderData['status'] == 'Completed') echo 'badge-success';
                        elseif($orderData['status'] == 'Cancelled') echo 'badge-danger';
                        else echo 'badge-secondary';
                    ?>">
                        <?php echo htmlspecialchars($orderData['status']); ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th>Payment Method</th>
                <td><?php echo isset($orderData['payment_method']) ? htmlspecialchars($orderData['payment_method']) : 'N/A'; ?></td>
            </tr>
            <tr>
                <th>Payment Status</th>
                <td>
                    <span class="badge <?php echo (isset($orderData['payment_status']) && $orderData['payment_status'] == 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                        <?php echo isset($orderData['payment_status']) ? htmlspecialchars($orderData['payment_status']) : 'Pending'; ?>
                    </span>
                </td>
            </tr>
        </table>
    </div>
    <div class="col-md-6">
        <h5>Customer Information</h5>
        <table class="table table-bordered">
            <tr>
                <th>Name</th>
                <td><?php echo htmlspecialchars($customer['name']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo htmlspecialchars($customer['email']); ?></td>
            </tr>
            <tr>
                <th>Phone</th>
                <td><?php echo htmlspecialchars($customer['phone']); ?></td>
            </tr>
            <tr>
                <th>Address</th>
                <td><?php echo htmlspecialchars($customer['address']); ?></td>
            </tr>
        </table>
    </div>
</div>

<h5>Order Items</h5>
<?php if (is_array($order_items) && !empty($order_items)): ?>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Item</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($order_items as $item): ?>
            <tr>
                <td>
                    <?php if(isset($item['image_path']) && !empty($item['image_path'])): ?>
                        <img src="../<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['seed_name']); ?>" width="50" class="mr-2">
                    <?php endif; ?>
                    <?php echo htmlspecialchars($item['seed_name']); ?>
                </td>
                <td>$ <?php echo number_format($item['price'], 2); ?></td>
                <td><?php echo intval($item['quantity']); ?></td>
                <td>$ <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="3" class="text-right">Subtotal</th>
            <td>$ <?php echo number_format(isset($order[0]['subtotal']) ? $order[0]['subtotal'] : $order[0]['total_amount'], 2); ?></td>
        </tr>
        <?php if(isset($order[0]['tax']) && $order[0]['tax'] > 0): ?>
        <tr>
            <th colspan="3" class="text-right">Tax</th>
            <td>$ <?php echo number_format($order[0]['tax'], 2); ?></td>
        </tr>
        <?php endif; ?>
        <?php if(isset($order[0]['delivery_fee']) && $order[0]['delivery_fee'] > 0): ?>
        <tr>
            <th colspan="3" class="text-right">Delivery Fee</th>
            <td>$ <?php echo number_format($order[0]['delivery_fee'], 2); ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <th colspan="3" class="text-right">Total</th>
            <td>$ <?php echo number_format($order[0]['total_amount'], 2); ?></td>
        </tr>
    </tfoot>
</table>
<?php else: ?>
<div class="alert alert-info">No order items found.</div>
<?php logDebug("No order items found for order ID: " . $order_id); ?>
<?php endif; ?>

<?php if(isset($orderData['notes']) && !empty($orderData['notes'])): ?>
<div class="row mt-4">
    <div class="col-12">
        <h5>Order Notes</h5>
        <div class="card">
            <div class="card-body">
                <?php echo nl2br(htmlspecialchars($orderData['notes'])); ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>