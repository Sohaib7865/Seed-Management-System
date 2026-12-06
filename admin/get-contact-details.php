<?php
include "includes/functions.php";
include "includes/check-login.php";

if(!isset($_GET['contact_id']) || empty($_GET['contact_id'])){
    echo '<div class="alert alert-danger">Invalid contact ID</div>';
    exit();
}

$contact_id = $_GET['contact_id'];
$func = new Functions();

$contact = $func->getContactById($contact_id);
if(!$contact){
    echo '<div class="alert alert-danger">Contact message not found</div>';
    exit();
}

// Mark as read if not already read
if($contact['is_read'] == 0){
    $func->markContactAsRead($contact_id);
}
?>

<div class="row">
    <div class="col-md-12">
        <table class="table table-bordered">
            <tr>
                <th width="20%">Name</th>
                <td><?php echo $contact['name']; ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo $contact['email']; ?></td>
            </tr>
            <tr>
                <th>Subject</th>
                <td><?php echo $contact['subject']; ?></td>
            </tr>
            <tr>
                <th>Date</th>
                <td><?php echo date('M d, Y H:i', strtotime($contact['created_at'])); ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <?php if($contact['is_read'] == 0): ?>
                        <span class="badge badge-warning">Unread</span>
                    <?php else: ?>
                        <span class="badge badge-success">Read</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Message</h5>
            </div>
            <div class="card-body">
                <?php echo nl2br($contact['message']); ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <a href="mailto:<?php echo $contact['email']; ?>" class="btn btn-primary">
            <i class="fas fa-reply"></i> Reply via Email
        </a>
        <a href="contacts.php?delete=<?php echo $contact['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this message?')">
            <i class="fas fa-trash"></i> Delete
        </a>
    </div>
</div>