<?php
include 'main.php';
if ($account['role'] != 'Admin') {
    exit('Invalid request!');
}
$allow_role_creation = true;
const DEFAULT_ROLE = 'Customer';
// Default contact values
$contact = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'edit_date' => date('Y-m-d\TH:i'),
    'url' => ''
];

// Check if the ID param exists
if (isset($_GET['id'])) {
    // Retrieve the contact from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . contacts_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing contact
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('UPDATE ' . contacts_table . ' SET first_name = ?, last_name = ?, email = ?, phone = ?, edit_date = ?, url = ?, role = ? WHERE id = ?');
        $stmt->execute([ $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['edit_date'], $_POST['url'], $_GET['id'] ]);
        header('Location: contacts.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete contact
        header('Location: contacts.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Create a new contact
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO contact (first_name, last_name, email, phone, edit_date, url) VALUES (?,?,?,?,?,?,?)');
        $ret = $stmt->execute([ $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['edit_date'], $_POST['url'] ]);
        if ($ret) {
            $contact_id = $pdo->lastInsertId();
        }
        $stmt = $pdo->prepare('SELECT * FROM roles WHERE role = ?');
        $ret = $stmt->execute([$_POST['role']]);
        if ($ret) {
            $role_id = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            if( $allow_role_creation ) {
                $stmt = $pdo->prepare('INSERT INTO roles (role) VALUES (?)');
                $ret = $stmt->execute([ $_POST['role'] ]);
                $role_id = $pdo->lastInsertId();
            } else {
                $role_id = DEFAULT_ROLE;
            }
        }
        $stmt = $pdo->prepare('INSERT INTO contact_roles(contact_id, role_id) values (?,?) WHERE id = ?');
        $stmt->execute([ $contact_id, $role_id ]);
        header('Location: contacts.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Contact', 'contacts', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Contact</h2>
        <a href="contacts.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this contact?')">
        <?php endif; ?>
        <input type="submit" name="submit" value="Save" class="btn">
    </div>

    <?php if (isset($error_msg)): ?>
    <div class="mar-top-4">
        <div class="msg error">
            <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zm0-384c13.3 0 24 10.7 24 24V264c0 13.3-10.7 24-24 24s-24-10.7-24-24V152c0-13.3 10.7-24 24-24zM224 352a32 32 0 1 1 64 0 32 32 0 1 1 -64 0z"/></svg>
            <p><?=$error_msg?></p>
            <svg class="close" width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/></svg>
        </div>
    </div>
    <?php endif; ?>

    <div class="content-block">
        
        <div class="form responsive-width-100">

            <label for="first_name"><span class="required">*</span> First Name</label>
            <input id="first_name" type="text" name="first_name" placeholder="First Name" value="<?=htmlspecialchars($contact['first_name'], ENT_QUOTES)?>" required>

            <label for="last_name"><span class="required">*</span> Last Name</label>
            <input id="last_name" type="text" name="last_name" placeholder="Last Name" value="<?=htmlspecialchars($contact['last_name'], ENT_QUOTES)?>" required>

            <label for="email"><span class="required">*</span> Email</label>
            <input id="email" type="email" name="email" placeholder="Email" value="<?=htmlspecialchars($contact['email'], ENT_QUOTES)?>" required>

            <label for="phone">Phone</label>
            <input id="phone" type="text" name="phone" placeholder="Phone" value="<?=htmlspecialchars($contact['phone'], ENT_QUOTES)?>">

            <label for="url">URL</label>
            <input id="url" type="text" name="url" placeholder="URL" value="<?=htmlspecialchars($contact['url'], ENT_QUOTES)?>">

            <label for="role">Role</label>
            <select id="role" name="role" style="margin-bottom: 30px;">
                <?php foreach ($roles_list as $role): ?>
                <option value="<?=$role?>"<?=$role==$contact['role']?' selected':''?>><?=$role?></option>
                <?php endforeach; ?>
            </select>

            <label for="edit_date">Last Updated</label>
            <input id="edit_date" type="datetime-local" name="edit_date" value="<?=htmlspecialchars($contact['edit_date'], ENT_QUOTES)?>">

        </div>
    
    </div>

</form>

<?=template_admin_footer()?>