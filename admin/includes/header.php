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
        <!-- Messages Dropdown Menu -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="far fa-envelope"></i>
                <?php 
                $unread_count = $func->getUnreadContactsCount();
                if($unread_count > 0): 
                ?>
                <span class="badge badge-danger navbar-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <?php 
                $recent_contacts = $func->getRecentContacts(5);
                if(is_array($recent_contacts) && count($recent_contacts) > 0):
                    foreach($recent_contacts as $contact):
                        if(is_array($contact)):
                ?>
                <a href="contacts.php" class="dropdown-item">
                    <!-- Message Start -->
                    <div class="media">
                        <div class="media-body">
                            <h3 class="dropdown-item-title">
                                <?php echo $contact['name']; ?>
                                <?php if($contact['status'] == 'unread'): ?>
                                <span class="float-right text-sm text-danger"><i class="fas fa-star"></i></span>
                                <?php endif; ?>
                            </h3>
                            <p class="text-sm"><?php echo substr($contact['subject'], 0, 30) . (strlen($contact['subject']) > 30 ? '...' : ''); ?></p>
                            <p class="text-sm text-muted"><i class="far fa-clock mr-1"></i> <?php echo date('d M Y', strtotime($contact['created_at'])); ?></p>
                        </div>
                    </div>
                    <!-- Message End -->
                </a>
                <div class="dropdown-divider"></div>
                <?php endif; ?>
                <?php 
                    endforeach;
                else:
                ?>
                <a href="#" class="dropdown-item">
                    <div class="media">
                        <div class="media-body">
                            <p class="text-sm">No new messages</p>
                        </div>
                    </div>
                </a>
                <?php endif; ?>
                <a href="contacts.php" class="dropdown-item dropdown-footer">See All Messages</a>
            </div>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                <i class="fas fa-expand-arrows-alt"></i>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="logout.php" role="button" data-toggle="tooltip" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </li>
    </ul>
</nav>