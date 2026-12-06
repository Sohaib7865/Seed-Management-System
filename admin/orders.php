<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$orders = $func->getAllOrders();

$success = '';
$error = '';

// Handle order status update
if(isset($_POST['update_status'])){
    // Check if this is an AJAX request
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    // Dump all POST data for debugging
    error_log("Full POST data: " . print_r($_POST, true));
    error_log("Is AJAX request: " . ($is_ajax ? 'Yes' : 'No'));
    
    // Get and validate order_id - try multiple sources
    $order_id = isset($_POST['order_id']) ? trim($_POST['order_id']) : '';
    
    // If order_id is empty, try backup fields
    if (empty($order_id) && isset($_POST['backup_order_id'])) {
        $order_id = trim($_POST['backup_order_id']);
        error_log("Using backup_order_id: " . $order_id);
    }
    
    if (empty($order_id) && isset($_POST['form_order_id'])) {
        $order_id = trim($_POST['form_order_id']);
        error_log("Using form_order_id: " . $order_id);
    }
    
    if (empty($order_id) && isset($_POST['stored_order_id'])) {
        $order_id = trim($_POST['stored_order_id']);
        error_log("Using stored_order_id: " . $order_id);
    }
    
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    
    // Debug information
    error_log("Attempting to update order - ID: '" . $order_id . "', Status: '" . $status . "'");
    
    // Prepare response data
    $response = array();
    
    // Validate inputs
    if(empty($order_id)) {
        $error_msg = 'Order ID is missing. Please select an order to update.';
        error_log("ERROR: Empty order ID in form submission");
        
        if($is_ajax) {
            $response['error'] = $error_msg;
        } else {
            $error = $error_msg;
        }
    } 
    else if(empty($status)) {
        $error_msg = 'Status is missing. Please select a status.';
        error_log("ERROR: Empty status in form submission");
        
        if($is_ajax) {
            $response['error'] = $error_msg;
        } else {
            $error = $error_msg;
        }
    }
    else {
        // Attempt to update with validated inputs
        $update_result = $func->updateOrderStatus($order_id, $status);
        error_log("Update function result: " . ($update_result ? 'Success' : 'Failed'));
        
        if($update_result) {
            $success_msg = 'Order #' . $order_id . ' status updated to "' . ucfirst($status) . '" successfully';
            
            if($is_ajax) {
                $response['success'] = true;
                $response['message'] = $success_msg;
            } else {
                $success = $success_msg;
            }
            
            $orders = $func->getAllOrders(); // Refresh orders list
        } else {
            $error_msg = 'Technical error: Failed to update order status in database.';
            error_log("Database update failed for order ID: " . $order_id);
            
            if($is_ajax) {
                $response['error'] = $error_msg;
            } else {
                $error = $error_msg;
            }
        }
    }
    
    // Send JSON response for AJAX requests
    if($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

// Handle order deletion
if(isset($_GET['delete']) && !empty($_GET['delete'])){
    $order_id = $_GET['delete'];
    
    if($func->deleteOrder($order_id)){
        $success = 'Order deleted successfully';
        $orders = $func->getAllOrders(); // Refresh orders list
    } else {
        $error = 'Failed to delete order';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orders</title>

    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Preloader removed for faster loading -->

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="index.php" class="nav-link">Home</a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="../index.php" target="_blank" class="nav-link">View Website</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="logout.php" role="button">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <?php include "includes/sidebar.php"; ?>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Orders</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Orders</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">All Orders</h3>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body">
                                <?php if($success != ''): ?>
                                    <div class="alert alert-success">
                                        <?php echo $success; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($error != ''): ?>
                                    <div class="alert alert-danger">
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <table id="ordersTable" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Customer</th>
                                            <th>Order Date</th>
                                            <th>Total Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($orders as $order): ?>
                                            <tr>
                                                <td><?php echo $order['id']; ?></td>
                                                <td><?php echo isset($order['user_name']) ? $order['user_name'] : 'Unknown'; ?></td>
                                                <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php 
                                                        if($order['status'] == 'pending') echo 'badge-warning';
                                                        elseif($order['status'] == 'processing') echo 'badge-info';
                                                        elseif($order['status'] == 'shipped') echo 'badge-primary';
                                                        elseif($order['status'] == 'delivered') echo 'badge-success';
                                                        elseif($order['status'] == 'cancelled') echo 'badge-danger';
                                                        else echo 'badge-secondary';
                                                    ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-info view-order" data-id="<?php echo $order['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-primary update-status" data-toggle="modal" data-target="#updateStatusModal" data-id="<?php echo $order['id']; ?>" data-status="<?php echo $order['status']; ?>" onclick="setOrderId('<?php echo $order['id']; ?>', '<?php echo $order['status']; ?>')">
                                                        <i class="fas fa-edit"></i> Status
                                                    </button>
                                                    <a href="orders.php?delete=<?php echo $order['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this order?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>ID</th>
                                            <th>Customer</th>
                                            <th>Order Date</th>
                                            <th>Total Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <!-- /.card-body -->
                        </div>
                        <!-- /.card -->
                    </div>
                    <!-- /.col -->
                </div>
                <!-- /.row -->
            </div><!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <footer class="main-footer">
        <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="../index.php">Seed Trade</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>
</div>
<!-- ./wrapper -->

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" role="dialog" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="updateStatusModalLabel">Update Order Status</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="orders.php" method="post" id="updateStatusForm" data-order-id="">
                <div class="modal-body">
                    <input type="hidden" name="order_id" id="order_id">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" name="update_status" class="btn btn-primary" id="submitStatusUpdate">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Order Details Modals -->
<?php foreach($orders as $order): ?>
<div class="modal fade" id="modal<?php echo $order['id']; ?>" tabindex="-1" role="dialog" aria-labelledby="orderDetailsModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailsModalLabel<?php echo $order['id']; ?>">Order #<?php echo $order['id']; ?> Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="orderDetailsContent<?php echo $order['id']; ?>">
                <?php 
                $order_details = $func->getOrderById($order['id']);
                $order_items = $func->getOrderItems($order['id']);
                $customer = $func->getCustomerById($order['customer_id']);
                
                // Make sure we have order data in the expected format
                if (!is_array($order_details) || empty($order_details)) {
                    echo '<div class="alert alert-danger">Error: Order data is not in expected format</div>';
                } else {
                    // Get the first order record if it's a multi-dimensional array
                    if (isset($order_details[0]) && is_array($order_details[0])) {
                        $orderData = $order_details[0];
                    } else {
                        $orderData = $order_details;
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
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo intval($item['quantity']); ?></td>
                                <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-right">Subtotal</th>
                            <td>$<?php echo number_format(isset($orderData['subtotal']) ? $orderData['subtotal'] : $orderData['total_amount'], 2); ?></td>
                        </tr>
                        <?php if(isset($orderData['tax']) && $orderData['tax'] > 0): ?>
                        <tr>
                            <th colspan="3" class="text-right">Tax</th>
                            <td>$<?php echo number_format($orderData['tax'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if(isset($orderData['delivery_fee']) && $orderData['delivery_fee'] > 0): ?>
                        <tr>
                            <th colspan="3" class="text-right">Delivery Fee</th>
                            <td>$<?php echo number_format($orderData['delivery_fee'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th colspan="3" class="text-right">Total</th>
                            <td>$<?php echo number_format($orderData['total_amount'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
                <?php else: ?>
                <div class="alert alert-info">No order items found.</div>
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
                <?php } // End of else for order data check ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include "includes/dashboard-scripts.php"; ?>

<script>
// Function to set order ID in multiple locations for redundancy
function setOrderId(id, status) {
    console.log('setOrderId called with ID:', id, 'Status:', status);
    
    // Store in global variables
    selectedOrderId = id;
    selectedStatus = status;
    
    // Store in form data attribute
    $('#updateStatusForm').attr('data-order-id', id);
    
    // Store in hidden input
    $('#order_id').val(id);
    
    // Store in localStorage as backup
    localStorage.setItem('selectedOrderId', id);
    localStorage.setItem('selectedStatus', status);
    
    console.log('Order ID stored in multiple locations');
}

$(function () {
    // Temporarily disable DataTable initialization to focus on view button functionality
    // $("#ordersTable").DataTable({
    //     "responsive": true,
    //     "lengthChange": false,
    //     "autoWidth": false,
    //     "drawCallback": function() {
    //         // Ensure event handlers are reattached after DataTable redraws
    //         $('.update-status').each(function() {
    //             var $btn = $(this);
    //             var orderId = $btn.data('id');
    //             var status = $btn.data('status');
    //             console.log('Button reinitialized with Order ID:', orderId, 'Status:', status);
    //         });
    //     }
    // });
    
    // Store the selected order ID globally
    var selectedOrderId = null;
    var selectedStatus = null;
    
    // Update Status Modal
    $(document).on('click', '.update-status', function() {
        var id = $(this).data('id');
        var status = $(this).data('status').toLowerCase();
        
        // Use the setOrderId function to ensure consistent storage
        setOrderId(id, status);
        
        // Set the status dropdown to the current status
        $('#status').val(status);
    });
    
    // Use AJAX for form submission to ensure order ID is properly passed
    $('#updateStatusForm').on('submit', function(e) {
        e.preventDefault(); // Prevent normal form submission
        
        // Try to get order ID from multiple sources to ensure it's not lost
        var orderId = selectedOrderId;
        
        // If global variable is empty, try to get from form input
        if (!orderId) {
            orderId = $('#order_id').val();
            console.log('Retrieved order ID from input field:', orderId);
        }
        
        // If still empty, try to get from form data attribute
        if (!orderId) {
            orderId = $(this).attr('data-order-id');
            console.log('Retrieved order ID from form data attribute:', orderId);
        }
        
        // If still empty, try to get from localStorage
        if (!orderId) {
            orderId = localStorage.getItem('selectedOrderId');
            console.log('Retrieved order ID from localStorage:', orderId);
        }
        
        var status = $('#status').val();
        
        if (!orderId) {
            alert('Error: Order ID is missing. Please try again by selecting an order first.');
            return false;
        }
        
        console.log('Submitting with AJAX - Order ID:', orderId, 'Status:', status);
        
        console.log('Debug - Before AJAX - Order ID:', orderId, 'Status:', status);
        
        // Use AJAX to submit the form
        $.ajax({
            type: 'POST',
            url: 'orders.php?_=' + new Date().getTime(), // Add cache-busting parameter
            data: function() {
                // Create a data object with all possible sources of order ID
                var formData = {
                    update_status: true,
                    order_id: orderId,
                    status: status,
                    // Include backup order ID fields in case the main one is lost
                    backup_order_id: $('#updateStatusForm').attr('data-order-id'),
                    form_order_id: $('#order_id').val(),
                    stored_order_id: localStorage.getItem('selectedOrderId')
                };
                
                console.log('Final AJAX data:', formData);
                return formData;
            }(),
            headers: {
                'X-Requested-With': 'XMLHttpRequest' // Ensure server recognizes as AJAX
            },
            beforeSend: function(xhr) {
                console.log('Debug - AJAX beforeSend - Order ID:', orderId);
                // Double check that order ID is set
                if (!orderId) {
                    console.error('Order ID is still empty before sending AJAX request!');
                    return false;
                }
            },
            dataType: 'json',
            success: function(response) {
                // Close the modal
                $('#updateStatusModal').modal('hide');
                
                // Check if we got a JSON response with success/error flags
                if (response && typeof response === 'object') {
                    if (response.success) {
                        // Show success message
                        showAlert('success', 'Order #' + orderId + ' status updated to "' + status + '" successfully');
                        
                        // Update the status badge in the table without page reload
                        updateStatusBadge(orderId, status);
                    } else if (response.error) {
                        // Show error message from server
                        showAlert('danger', response.error);
                    }
                } else {
                    // Default success behavior if not JSON response
                    showAlert('success', 'Order #' + orderId + ' status updated to "' + status + '" successfully');
                    updateStatusBadge(orderId, status);
                }
            },
            error: function(xhr, status, error) {
                showAlert('danger', 'Error updating order status: ' + error);
            }
        });
        
        // Helper function to show alerts
        function showAlert(type, message) {
            $('<div class="alert alert-' + type + ' alert-dismissible fade show">' +
              '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
              message +
              '</div>').prependTo('.card-body').delay(5000).fadeOut(function() {
                $(this).remove();
              });
        }
        
        // Helper function to update status badge
        function updateStatusBadge(orderId, status) {
            var statusClass = '';
            if(status == 'pending') statusClass = 'badge-warning';
            else if(status == 'processing') statusClass = 'badge-info';
            else if(status == 'shipped') statusClass = 'badge-primary';
            else if(status == 'delivered') statusClass = 'badge-success';
            else if(status == 'cancelled') statusClass = 'badge-danger';
            else statusClass = 'badge-secondary';
            
            // Find and update the status badge for this order
            $('button.update-status[data-id="' + orderId + '"]')
                .closest('tr')
                .find('td:nth-child(5) span')
                .attr('class', 'badge ' + statusClass)
                .text(status.charAt(0).toUpperCase() + status.slice(1));
            
            // Update the data-status attribute on the button
             $('button.update-status[data-id="' + orderId + '"]').attr('data-status', status);
         }
        
        return false; // Prevent normal form submission
    });
    
    // Ensure order ID is set when modal is shown
    $('#updateStatusModal').on('show.bs.modal', function() {
        $('#order_id').val(selectedOrderId);
        $('#status').val(selectedStatus);
        console.log('Modal shown - Order ID:', selectedOrderId, 'Status:', selectedStatus);
        
        // Double-check that values are set in all locations
        if (selectedOrderId) {
            setOrderId(selectedOrderId, selectedStatus);
            $('#status').val(selectedStatus);
        } else {
            // Try to recover from localStorage if global variable is empty
            var storedId = localStorage.getItem('selectedOrderId');
            var storedStatus = localStorage.getItem('selectedStatus');
            
            if (storedId) {
                console.log('Recovered order ID from localStorage:', storedId);
                setOrderId(storedId, storedStatus);
                $('#status').val(storedStatus);
            } else {
                console.error('No order ID available in any storage location');
            }
        }
    });
    
    // View Order Details
    $(document).on('click', '.view-order', function() {
        var orderId = $(this).data('id');
        console.log('Order ID clicked:', orderId);
        
        // Show the modal for this order
        $('#modal' + orderId).modal('show');
    });
    });
    
    // Log modal events for debugging
    $('.modal').on('shown.bs.modal', function () {
        console.log('Modal shown: ' + this.id);
    });
    
    $('.modal').on('hidden.bs.modal', function () {
        console.log('Modal hidden: ' + this.id);
    });
</script>
</body>
</html>