
<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$contacts = $func->getAllContacts();
$success = '';
$error = '';

// Handle contact deletion
if(isset($_GET['delete']) && !empty($_GET['delete'])){
    $contact_id = $_GET['delete'];
    
    if($func->deleteContact($contact_id)){
        $success = 'Contact message deleted successfully';
        $contacts = $func->getAllContacts(); // Refresh contacts list
    } else {
        $error = 'Failed to delete contact message';
    }
}

// Handle contact status update (read/unread)
if(isset($_GET['mark_read']) && !empty($_GET['mark_read'])){
    $contact_id = $_GET['mark_read'];
    
    if($func->markContactAsRead($contact_id)){
        $success = 'Contact message marked as read';
        $contacts = $func->getAllContacts(); // Refresh contacts list
    } else {
        $error = 'Failed to update contact message status';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Messages</title>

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
                        <h1 class="m-0">Contact Messages</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Contact Messages</li>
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
                                <h3 class="card-title">All Contact Messages</h3>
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
                                
                                <table id="contactsTable" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Subject</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($contacts as $contact): ?>
                                            <tr>
                                                <td><?php echo $contact['id']; ?></td>
                                                <td><?php echo $contact['name']; ?></td>
                                                <td><?php echo $contact['email']; ?></td>
                                                <td><?php echo $contact['subject']; ?></td>
                                                <td><?php echo date('M d, Y H:i', strtotime($contact['created_at'])); ?></td>
                                                <td>
                                                    <?php if(isset($contact['is_read']) && $contact['is_read'] == 0): ?>
                                                        <span class="badge badge-warning">Unread</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">Read</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-info view-contact" data-toggle="modal" data-target="#modal<?php echo $contact['id']; ?>" data-id="<?php echo $contact['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <?php if(isset($contact['is_read']) && $contact['is_read'] == 0): ?>
                                                        <a href="contacts.php?mark_read=<?php echo $contact['id']; ?>" class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i> Mark as Read
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="contacts.php?delete=<?php echo $contact['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this message?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Subject</th>
                                            <th>Date</th>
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
        <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="../index.php">SALMAN</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>
</div>
<!-- ./wrapper -->

<!-- Contact Details Modal -->
<?php foreach ($contacts as $contact): ?>
<div class="modal fade" id="modal<?php echo $contact['id']; ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Contact Message</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <?php echo nl2br(htmlspecialchars($contact['message'])); ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include "includes/dashboard-scripts.php"; ?>

<script>
$(function () {
    // Initialize DataTable
    $("#contactsTable").DataTable({
        "responsive": true, 
        "lengthChange": false, 
        "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#contactsTable_wrapper .col-md-6:eq(0)');
    
    // View Contact Details
    $('.view-contact').click(function() {
        var contactId = $(this).data('id');
        $('#contactDetailsContent').html('<div class="text-center"><div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div></div>');
        
        // AJAX call to get contact details
        $.ajax({
            url: 'get-contact-details.php',
            type: 'GET',
            data: {contact_id: contactId},
            success: function(response) {
                $('#contactDetailsContent').html(response);
            },
            error: function() {
                $('#contactDetailsContent').html('<div class="alert alert-danger">Failed to load contact details</div>');
            }
        });
    });
});
</script>
</body>
</html>