<?php
include 'main.php';
// Default genre values
$genre = [
    'name' => ''
];
// Check if the ID param exists
if (isset($_GET['id'])) {
    // Retrieve the genre from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . genre_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $genre = $stmt->fetch(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing genre
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('UPDATE ' . genre_table . ' SET name = ? WHERE id = ?');
        $stmt->execute([ $_POST['name'], $_GET['id'] ]);
        header('Location: genres.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete genre
        header('Location: genres.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Create a new genre
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO genre (name) VALUES (?)');
        $stmt->execute([ $_POST['name'] ]);
        header('Location: genres.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Genre', 'genres', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Genre</h2>
        <a href="genres.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this genre?')">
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
            <input id="name" type="text" name="name" placeholder="Name" value="<?=htmlspecialchars($genre['name'], ENT_QUOTES)?>" required>

        </div>
    
    </div>

</form>

<?=template_admin_footer()?>