<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="index.php" class="brand-link">
        <img src="./dist/img/user2-160x160.jpg" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">Seed Trade Admin</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <!-- <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block"><?php echo $_SESSION['email']; ?></a>
            </div>
        </div> -->

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <a href="index.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="user-analytics.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'user-analytics.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>User Analytics</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="sales-performance.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'sales-performance.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-chart-line"></i>
                        <p>Sales Performance</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="seller_performance.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'seller_performance.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-chart-bar"></i>
                        <p>Seller Performance</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="seeds.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'seeds.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-seedling"></i>
                        <p>Seeds</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="categories.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-list"></i>
                        <p>Categories</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="orders.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-shopping-cart"></i>
                        <p>Orders</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php' && !isset($_GET['active'])) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Users</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php?active=1" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php' && isset($_GET['active'])) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-user-check"></i>
                        <p>Active Users</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="sellers.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'sellers.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-store"></i>
                        <p>Sellers</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="payouts.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'payouts.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-money-bill-wave"></i>
                        <p>Payout Requests</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="procurements.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'procurements.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-truck-loading"></i>
                        <p>Procurements</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../visitor/index.php" target="_blank" class="nav-link">
                        <i class="nav-icon fas fa-vr-cardboard"></i>
                        <p>Visitor 3D Space</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="contacts.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'contacts.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-envelope"></i>
                        <p>Contact Messages
                            <?php 
                            $unread_count = $func->getUnreadContactsCount();
                            if($unread_count > 0): 
                            ?>
                            <span class="badge badge-danger right"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="settings.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-cog"></i>
                        <p>Settings</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p>Logout</p>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>