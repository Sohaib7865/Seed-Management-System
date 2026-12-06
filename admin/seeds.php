<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$seeds = $func->getAllSeeds();

$success = '';
$error = '';

if(isset($_GET['delete']) && !empty($_GET['delete'])){
    $item_id = $_GET['delete'];
    if($func->deleteSeed($item_id)){
        $success = 'Seed deleted successfully';
        $seeds = $func->getAllSeeds(); // Refresh the list
    } else {
        $error = 'Failed to delete seed';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seed Trade Admin - Seeds</title>

    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Preloader removed for faster loading -->

    <!-- Navbar -->
    <?php include "includes/header.php"; ?>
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
                        <h1 class="m-0">Seeds</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Seeds</li>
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
                                <h3 class="card-title">All Seeds</h3>
                                <a href="add-seed.php" class="btn btn-primary float-right">Add New Seed</a>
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
                                
                                <table id="seeds-table" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Image</th>
                                            <th>Name</th>
                                            <th>Price</th>
                                            <th>Stock</th>
                                            <th>Category</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($seeds): ?>
                                            <?php foreach($seeds as $seed): ?>
                                                <tr>
                                                    <td><?php echo $seed['id']; ?></td>
                                                    <td>
                                                        <?php if($seed['image_path']): ?>
                                                            <img src="../<?php echo $seed['image_path']; ?>" alt="<?php echo $seed['name']; ?>" width="50">
                                                        <?php else: ?>
                                                            No Image
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $seed['name']; ?></td>
                                                    <td>$ <?php echo number_format($seed['price'], 2); ?></td>
                                                    <td><?php echo isset($seed['stock_quantity']) ? $seed['stock_quantity'] : '0'; ?></td>
                                                    <td><?php echo $seed['category_name']; ?></td>
                                                    <td>
                                                        <a href="edit-seed.php?id=<?php echo $seed['id']; ?>" class="btn btn-info btn-sm">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                        <a href="seeds.php?delete=<?php echo $seed['id']; ?>" class="btn btn-danger btn-sm delete-item">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7">No seeds found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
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

    <?php include "includes/footer.php"; ?>
</div>
<!-- ./wrapper -->

<script>
  $(document).ready(function () {
    // Initialize DataTable for seeds
    $("#seeds-table").DataTable({
      "responsive": true, 
      "lengthChange": false, 
      "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#seeds-table_wrapper .col-md-6:eq(0)');
    
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // SweetAlert for delete confirmation
    $(document).on('click', '.delete-item', function(e) {
      e.preventDefault();
      var deleteUrl = $(this).attr('href');
      
      Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = deleteUrl;
        }
      });
    });
  });
</script>
</body>
</html>