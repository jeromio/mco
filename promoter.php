<?php
include 'main.php';
if ($account['role'] != 'Admin') {
    exit('Invalid request!');
}
// Default promoter values
$promoter = [
    'name' => '',
    'contact_id' => ''
];
$contacts = isset($_POST['contacts']) ? implode(',', $_POST['contacts']) : null;
$contacts = empty($contacts) ? null : $contacts;
// Check if the ID param exists
if (isset($_GET['id'])) {
    // Retrieve the promoter from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . promoter_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $promoter = $stmt->fetch(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing promoter
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('UPDATE ' . promoter_table . ' SET name = ? WHERE id = ?');
        $stmt->execute([ $_POST['name'], $_GET['id'] ]);
        // delete terms from promoter terms table
        $stmt = $pdo->prepare('DELETE FROM promoter_terms WHERE promoter_id = ?');
        $stmt->execute([ $_GET['id'] ]);
        // add terms to promoter terms table
        if (isset($_POST['terms'])) {
            foreach ($_POST['terms'] as $term) {
                $stmt = $pdo->prepare('INSERT INTO ' . promoter_terms_table . ' (promoter_id, terms_id) VALUES (?,?)');
                $stmt->execute([ $_GET['id'], $term ]);
            }
        }
        // delete contacts from promoter contacts table
        $stmt = $pdo->prepare('DELETE FROM promoter_contacts WHERE promoter_id = ?');
        $stmt->execute([ $_GET['id'] ]);
        foreach( $_POST['contacts'] as $contact) {
            $stmt = $pdo->prepare('INSERT INTO ' . promoter_contacts_table . ' (promoter_id, contact_id) VALUES (?,?)');
            $stmt->execute([ $_GET['id'], $contact ]);
        }
        header('Location: promoters.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete promoter
        header('Location: promoters.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Create a new promoter
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO ' . promoter_table . ' (name) VALUES (?)');
        $stmt->execute([ $_POST['name'] ]);
        // get last insert id
        $promoter_id = $pdo->lastInsertId();
        // add terms to promoter terms table
        if (isset($_POST['terms'])) {
            foreach ($_POST['terms'] as $term) {
                $stmt = $pdo->prepare('INSERT INTO ' . promoter_terms_table . ' (promoter_id, terms_id) VALUES (?,?)');
                $stmt->execute([ $promoter_id, $term ]);
            }
        }
        foreach( $_POST['contacts'] as $contact) {
            $stmt = $pdo->prepare('INSERT INTO ' . promoter_contacts_table . ' (promoter_id, contact_id) VALUES (?,?)');
            $stmt->execute([ $_GET['id'], $contact ]);
        }
        header('Location: promoters.php?success_msg=1');
        exit;
    }
}
// Get contacts from database
$stmt = $pdo->prepare('SELECT * FROM ' . contacts_table . ' ORDER BY first_name ASC');
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
// get terms from database
$stmt = $pdo->prepare('SELECT * FROM terms ORDER BY name ASC');
$stmt->execute();
$terms = $stmt->fetchAll(PDO::FETCH_ASSOC);
// get promoter terms from database
if (!isset($_GET['id'])) {
    $promoter_terms = [];
} else {
    $stmt = $pdo->prepare('SELECT terms_id FROM promoter_terms WHERE promoter_id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $promoter_terms = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<?=template_admin_header($page . ' Promoter', 'promoters', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Promoter</h2>
        <a href="promoters.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this promoter?')">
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

            <label for="name"><span class="required">*</span> Promoter Name</label>
            <input id="name" type="text" name="name" placeholder="Promoter Name" value="<?=htmlspecialchars($promoter['name'], ENT_QUOTES)?>" required>

            <label for="contacts" class="mar-bot-2">Contacts</label>
            <select id="contacts" name="contacts"></select>

            <label for="terms" class="mar-bot-2 mar-top-5">Terms</label>
            <select id="terms" name="terms"></select>

        </div>
    
    </div>

</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    window.contacts = new MultiSelect('#contacts', {
        data: [
            <?php foreach ($contacts as $contact): ?>
            {
                value: <?=$contact['id']?>,
                text: '<?=htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name'], ENT_QUOTES)?>',
                selected: <?=in_array($contact['id'], explode(',', $promoter['contact_id']))?'true':'false'?>
            },
            <?php endforeach; ?>
        ],
        placeholder: 'Select contacts',
        search: true,
        selectAll: true,
        listAll: true
    });
    window.terms = new MultiSelect('#terms', {
        data: [
            <?php foreach ($terms as $term): ?>
            {
                value: <?=$term['id']?>,
                text: '<?=$term['name']?>',
                selected: <?=in_array($term['id'], $promoter_terms)?'true':'false'?>
            },
            <?php endforeach; ?>
        ],
        placeholder: 'Select terms',
        search: true,
        selectAll: true,
        listAll: true
    });
});
</script>

<?=template_admin_footer()?>