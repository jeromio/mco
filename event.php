<?php
include 'main.php';
// Default event values
$event = [
    'title' => '',
    'description' => '',
    'start_date_time' => date('Y-m-d\TH:i'),
    'end_date_time' => date('Y-m-d\TH:i'),
    'submit_date' => date('Y-m-d\TH:i'),
    'recurring' => '',
    'hold_rank' => 0,
    'all_day_event' => 0,
    'status' => 'draft',
    'promoter_id' => ''
];
$promoters = $pdo->query('SELECT * FROM ' . promoter_table . ' ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

// Check if the ID param exists
if (isset($_GET['id'])) {
    // Retrieve the event from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing event
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET title = ?, description = ?, start_date_time = ?, end_date_time = ?, submit_date = ?, recurring = ?, hold_rank = ?, all_day_event = ?,  status = ?, promoter_id = ? WHERE id = ?');
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['start_date_time'],
            $_POST['end_date_time'],
            $_POST['submit_date'],
            $_POST['recurring'] ?? 'never',
            $_POST['hold_rank'] ?? 0,
            isset($_POST['all_day_event']) ? 1 : 0,
            $_POST['status'] ?? 'draft',
            $_POST['promoter_id'] ?? '',
            $_GET['id']
        ]);
        header('Location: event_details.php?id=' . $_GET['id']);
        exit;
    }
    if (isset($_POST['delete'])) {
        // delete event
        $stmt = $pdo->prepare('DELETE FROM ' . events_table . ' WHERE id = ?');
        $stmt->execute([ $_GET['id'] ]);
        // Redirect and delete event
        header('Location: calendar.php');
        exit;
    }
} else {
    // Create a new event
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO ' . events_table . ' (title, description, start_date_time, end_date_time, submit_date, recurring, hold_rank, all_day_event, status, promoter_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([ 
            $_POST['title'],
            $_POST['description'],
            $_POST['start_date_time'],
            $_POST['end_date_time'],
            $_POST['submit_date'],
            $_POST['recurring'] ?? 'never',
            $_POST['hold_rank'] ?? 0,
            isset($_POST['all_day_event']) ? 1 : 0,
            $_POST['status'] ?? 'draft',
            $_POST['promoter_id'] ?? ''
        ]);
        header('Location: events.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Event', 'events', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Event</h2>
        <a href="event_details.php?id=<?=$event['id']?>" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this event?')">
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

            <label for="title"><span class="required">*</span> Title</label>
            <input id="title" type="text" name="title" placeholder="Title" value="<?=htmlspecialchars($event['title'], ENT_QUOTES)?>" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Description"><?=htmlspecialchars($event['description'], ENT_QUOTES)?></textarea>

            <label for="start_date_time"><span class="required">*</span> Start Date & Time</label>
            <input id="start_date_time" type="datetime-local" name="start_date_time" value="<?=htmlspecialchars($event['start_date_time'], ENT_QUOTES)?>" required>

            <label for="end_date_time"><span class="required">*</span> End Date & Time</label>
            <input id="end_date_time" type="datetime-local" name="end_date_time" value="<?=htmlspecialchars($event['end_date_time'], ENT_QUOTES)?>" required>

            <label for="submit_date">Submit Date & Time</label>
            <input id="submit_date" type="datetime-local" name="submit_date" value="<?=htmlspecialchars($event['submit_date'], ENT_QUOTES)?>">

            <label for="recurring">Recurring</label>
            <select id="recurring" name="recurring" style="margin-bottom: 30px;">
                <option value="never"<?=$event['recurring'] == 'never' ? ' selected' : ''?>>Never</option>
                <option value="daily"<?=$event['recurring'] == 'daily' ? ' selected' : ''?>>Daily</option>
                <option value="weekly"<?=$event['recurring'] == 'weekly' ? ' selected' : ''?>>Weekly</option>
                <option value="monthly"<?=$event['recurring'] == 'monthly' ? ' selected' : ''?>>Monthly</option>
                <option value="yearly"<?=$event['recurring'] == 'yearly' ? ' selected' : ''?>>Yearly</option>
            </select>

            <label for="hold_rank">Hold Rank</label>
            <input id="hold_rank" type="number" name="hold_rank" placeholder="Hold Rank" value="<?=htmlspecialchars($event['hold_rank'], ENT_QUOTES)?>" step="1">

            <label for="all_day_event">All Day Event</label>
            <input id="all_day_event" type="checkbox" name="all_day_event" value="1"<?=$event['all_day_event'] ? ' checked' : ''?>>


            <label for="status">Event Status</label>
            <select id="status" name="status" style="margin-bottom: 30px;">
                <option value="draft"<?=$event['status'] == 'draft' ? ' selected' : ''?>>draft</option>
                <option value="publish"<?=$event['status'] == 'publish' ? ' selected' : ''?>>publish</option>
                <option value="Cancelled"<?=$event['status'] == 'Cancelled' ? ' selected' : ''?>>Cancelled</option>
                <option value="Postponed"<?=$event['status'] == 'Postponed' ? ' selected' : ''?>>Postponed</option>
                <option value="Rescheduled"<?=$event['status'] == 'Rescheduled' ? ' selected' : ''?>>Rescheduled</option>
            </select>

            <label for="promoter_id">Promoter</label>
            <select id="promoter_id" name="promoter_id" style="margin-bottom: 30px;">
                <option value="">Select Promoter</option>
                <?php foreach ($promoters as $promoter): ?>
                <option value="<?=$promoter['id']?>"<?=$promoter['id'] == $event['promoter_id'] ? ' selected' : ''?>>[<?=$promoter['id']?>] <?=$promoter['name']?></option>
                <?php endforeach; ?>
            </select>

        </div>
    
    </div>

</form>

<?=template_admin_footer()?>