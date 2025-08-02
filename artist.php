<?php
include 'main.php';
// Default artist values
$artist = [
    'name' => '',
    'description' => '',
    'ig' => '',
    'fb' => '',
    'spotify' => '',
    'youtube' => '',
    'taxid' => '',
    'taxname' => '',
    'notes' => '',
    'picture' => '',
    'edit_date' => date('Y-m-d\TH:i'),
    'url' => ''
];
// Check if the ID param exists
if (isset($_GET['id'])) {
    // Retrieve the artist from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . artist_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $artist = $stmt->fetch(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing artist
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('UPDATE ' . artist_table . ' SET name = ?, description = ?, ig = ?, fb = ?, spotify = ?, youtube = ?, taxid = ?, taxname = ?, notes = ?, picture = ?, edit_date = ?, url = ? WHERE id = ?');
        $stmt->execute([ $_POST['name'], $_POST['description'], $_POST['ig'], $_POST['fb'], $_POST['spotify'], $_POST['youtube'], $_POST['taxid'], $_POST['taxname'], $_POST['notes'], $_POST['picture'], $_POST['edit_date'], $_POST['url'], $_GET['id'] ]);
        header('Location: artists.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete artist
        header('Location: artists.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Create a new artist
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO ' . artist_table . ' (name, description, ig, fb, spotify, youtube, taxid, taxname, notes, picture, edit_date, url) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([ $_POST['name'], $_POST['description'], $_POST['ig'], $_POST['fb'], $_POST['spotify'], $_POST['youtube'], $_POST['taxid'], $_POST['taxname'], $_POST['notes'], $_POST['picture'], $_POST['edit_date'], $_POST['url'] ]);
        header('Location: artists.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Artist', 'artists', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Artist</h2>
        <a href="artists.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this artist?')">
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

            <label for="name"><span class="required">*</span> Name</label>
            <input id="name" type="text" name="name" placeholder="Name" value="<?=htmlspecialchars($artist['name'], ENT_QUOTES)?>" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Description"><?=htmlspecialchars($artist['description'], ENT_QUOTES)?></textarea>

            <label for="ig">Instagram</label>
            <input id="ig" type="text" name="ig" placeholder="Instagram" value="<?=htmlspecialchars($artist['ig'], ENT_QUOTES)?>">

            <label for="fb">Facebook</label>
            <input id="fb" type="text" name="fb" placeholder="Facebook" value="<?=htmlspecialchars($artist['fb'], ENT_QUOTES)?>">

            <label for="spotify">Spotify</label>
            <input id="spotify" type="text" name="spotify" placeholder="Spotify" value="<?=htmlspecialchars($artist['spotify'], ENT_QUOTES)?>">

            <label for="youtube">YouTube</label>
            <input id="youtube" type="text" name="youtube" placeholder="YouTube" value="<?=htmlspecialchars($artist['youtube'], ENT_QUOTES)?>">

            <label for="taxid">Tax ID</label>
            <input id="taxid" type="text" name="taxid" placeholder="Tax ID" value="<?=htmlspecialchars($artist['taxid'], ENT_QUOTES)?>">

            <label for="taxname">Tax Name</label>
            <input id="taxname" type="text" name="taxname" placeholder="Tax Name" value="<?=htmlspecialchars($artist['taxname'], ENT_QUOTES)?>">

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" placeholder="Notes"><?=htmlspecialchars($artist['notes'], ENT_QUOTES)?></textarea>

            <label for="picture">Picture</label>
            <input id="picture" type="text" name="picture" placeholder="Picture" value="<?=htmlspecialchars($artist['picture'], ENT_QUOTES)?>">

            <label for="url">URL</label>
            <input id="url" type="text" name="url" placeholder="URL" value="<?=htmlspecialchars($artist['url'], ENT_QUOTES)?>">

            <label for="edit_date">Last Updated</label>
            <input id="edit_date" type="datetime-local" name="edit_date" value="<?=htmlspecialchars($artist['edit_date'], ENT_QUOTES)?>">

        </div>
    
    </div>

</form>

<?=template_admin_footer()?>