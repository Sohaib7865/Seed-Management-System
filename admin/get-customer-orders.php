<?php
require_once 'includes/functions.php';
require_once 'includes/check-login.php';

// Debug function
function logDebug($message, $data = null) {
    $logFile = __DIR__ . '/debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    if ($data !== null) {
        $logMessage .= " Data: " . print_r($data, true);
    }
    file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
}

logDebug("get-customer-orders.php script started");
logDebug("REQUEST: " . json_encode($_REQUEST));
logDebug("GET: " . json_encode($_GET));

// Set proper content type for AJAX response
header('Content-Type: text/html; charset=utf-8');

// Check if customer_id is provided
if (!isset($_GET['customer_id']) || empty($_GET['customer_id'])) {
    logDebug("Error: No customer_id provided");
    echo "<div class='alert alert-danger'>No customer ID provided</div>";
    exit;
}

$customerId = intval($_GET['customer_id']);
logDebug("Processing customer_id: $customerId");

$functions = new Functions();

// Get customer details
logDebug("Fetching customer details for ID: $customerId");
$customer = $functions->getCustomerById($customerId);

if (!$customer) {
    logDebug("Error: Customer not found for ID: $customerId");
    echo "<div class='alert alert-danger'>Customer not found</div>";
    exit;
}

logDebug("Customer found: " . json_encode($customer));

// Get customer orders
logDebug("Fetching orders for customer ID: $customerId");
$orders = $functions->getOrdersByCustomerId($customerId);
logDebug("Orders found: " . (is_array($orders) ? count($orders) : 'none'));
if (is_array($orders) && count($orders) > 0) {
    logDebug("First order: " . json_encode($orders[0]));
}

// Display customer details and orders
?>
<div class="row">
    <div class="col-md-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Customer Details</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($customer['name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($customer['address']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Order History</h3>
            </div>
            <div class="card-body">
                <?php if (!is_array($orders) || empty($orders)): ?>
                    <div class="alert alert-info">No orders found for this customer.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['id']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <?php 
                                            $statusClass = '';
                                            switch ($order['status']) {
                                                case 'Pending':
                                                    $statusClass = 'badge-warning';
                                                    break;
                                                case 'Processing':
                                                    $statusClass = 'badge-info';
                                                    break;
                                                case 'Completed':
                                                    $statusClass = 'badge-success';
                                                    break;
                                                case 'Cancelled':
                                                    $statusClass = 'badge-danger';
                                                    break;
                                                default:
                                                    $statusClass = 'badge-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($order['status']); ?></span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info view-order-items" data-id="<?php echo htmlspecialchars($order['id']); ?>">View Items</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>