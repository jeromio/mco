<?php
include 'main.php';
// Include the calendar class
include 'Calendar.class.php';
// Get the current date (if specified); default is null
$current_date = isset($_GET['current_date']) && strtotime($_GET['current_date']) ? $_GET['current_date'] : null;
// Get the unique id (if specified); default is 0
$uid = isset($_GET['uid']) ? $_GET['uid'] : 1;
// Alternative to the above, but using sessions instead
// session_start();
// $uid = isset($_SESSION['uid']) ? $_SESSION['uid'] : 0;
// Get display calendar parameter (if specified); default is true
$display_calendar = true;
// Get expanded list parameter (if specified); default is false
$expanded_list = isset($_GET['expanded_list']) ? $_GET['expanded_list'] : false;
// Create a new calendar instance
$calendar = new Calendar($current_date, $uid, $expanded_list, $display_calendar);
// Connect to the calendar database using the constants declared in the config.php file
$calendar->connect_to_database(db_host, db_user, db_pass, db_name);
// Update hold rank
if (isset($_GET['action']) && $_GET['action'] == 'change_hold_rank') {
    $event_id = $_GET['event_id'];
    $hold_rank = $_GET['hold_rank'];
    // Get the event from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
    $stmt->execute([ $event_id ]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$event) {
        exit('Event not found!');
    }
    $start_date = date('Y-m-d', strtotime($event['start_date_time']));
    // Get all events for this day
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE DATE(start_date_time) = DATE(?) AND id != ?');
    $stmt->execute([ $start_date, $event_id ]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // get event at current hold position if any
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE DATE(start_date_time) = DATE(?) AND hold_rank = ?');
    $stmt->execute([ $start_date, $hold_rank ]);
    $current_event = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($current_event) {
        // get the next available hold rank
        $new_rank = $calendar->get_available_hold_rank($events, $start_date, $start_date);
        // move the old hold rank to the next available hold rank
        $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = ? WHERE id = ?');
        $stmt->execute([ $new_rank, $current_event['id'] ]);
    }
    // move the event to the new hold rank
    $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = ? WHERE id = ?');
    $stmt->execute([ $hold_rank, $event_id ]);
    exit('success');
}
if (isset($_GET['action']) && $_GET['action'] == 'release_hold') {
    $event_id = $_GET['event_id'];
    $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = 0 WHERE id = ?');
    $stmt->execute([ $event_id ]);
    exit('success');
}
if (isset($_GET['action']) && $_GET['action'] == 'confirm_release_holds') {
    $event_id = $_GET['event_id'];
    $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = 0, status = "publish" WHERE id = ?');
    $stmt->execute([ $event_id ]);
    exit('success');
}

if (isset($_GET['action']) && $_GET['action'] == 'cancel_event') {
    $event_id = $_GET['event_id'];
    // get event from database
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
    $stmt->execute([ $event_id ]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$event) {
        exit('Event not found!');
    }
    // Get all events with the same title
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE title = ?');
    $stmt->execute([ $event['title'] ]);
    $other_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($other_events as $other_event) {
        // get events on the same day as the current event
        $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE DATE(start_date_time) = DATE(?) AND id != ? ORDER BY hold_rank ASC');
        $stmt->execute([ $other_event['start_date_time'], $other_event['id'] ]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Resort hold ranks for events
        foreach ($events as $e) {
            $e['hold_rank'] = $calendar->get_available_hold_rank($events, $e['start_date_time'], $e['start_date_time']);
            $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = ? WHERE id = ?');
            $stmt->execute([ $e['hold_rank'], $e['id'] ]);
        }
    }
    // Delete all events with same title
    $stmt = $pdo->prepare('DELETE FROM ' . events_table . ' WHERE title = ?');
    $stmt->execute([ $event['title'] ]);
    exit('success');
}

// Add event
if (isset($_POST['event']) && $_POST['event'] == 'add') {
    // get post variables
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $starttime = $_POST['starttime'] ?? '';
    $endtime = $_POST['endtime'] ?? '';
    $all_day_event = isset($_POST['all_day_event']) ? 1 : 0;
    $promoter = $_POST['promoter'] ?? '';
    if ($account['role'] != 'Admin') {
        // make sure promoter belongs to user
        $stmt = $pdo->prepare('SELECT * FROM ' . promoter_table . ' WHERE FIND_IN_SET(?, contact_id) AND id = ? ORDER BY name ASC');
        $stmt->execute([ $account['contact_id'], $promoter ]);
        $promoters = $stmt->fetchAll(PDO::FETCH_ASSOC);  
        if (!$promoters) {
            exit('Promoter not found!');
        }
    }
    foreach ($_POST['hold_items'] as $hold_item) {
        $hold_items = json_decode($hold_item, true);
        $hold = $hold_items['hold'] ?? '';
        $hold_date = $hold_items['date'] ?? '';
        // if hold rank and date already exist in the database, move the old hold rank to the next available hold rank
        $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE DATE(start_date_time) = DATE(?)');
        $stmt->execute([ date('Y-m-d', strtotime($hold_date)) ]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as $event) {
            if ($event['hold_rank'] == $hold) {
                $new_rank = $calendar->get_available_hold_rank($events, date('Y-m-d', strtotime($hold_date)), date('Y-m-d', strtotime($hold_date)));
                // move the old hold rank to the next available hold rank
                $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET hold_rank = ? WHERE id = ?');
                $stmt->execute([ $new_rank, $event['id'] ]);
            }
        }
        // Add the event to the database
        $stmt = $pdo->prepare('INSERT INTO ' . events_table . ' (title, description, start_date_time, end_date_time, submit_date, recurring, hold_rank, all_day_event, promoter_id) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $title,
            $description,
            date('Y-m-d H:i:s', strtotime(date('Y-m-d', strtotime($hold_date)) . ' ' . $starttime)),
            date('Y-m-d H:i:s', strtotime(date('Y-m-d', strtotime($hold_date)) . ' ' . $endtime)),
            date('Y-m-d H:i:s'),
            $_POST['recurring'] ?? 0,
            $hold,
            $all_day_event,
            $promoter
        ]);
    }
    exit('success');
}
// Retrieve events list in HTML format
if (isset($_GET['events_list'])) {
    $events_list = $calendar->list_events_by_date_html($_GET['events_list']);
    if ($events_list) {
        echo $events_list;
    } else {
        echo '<div class="events"><span class="no-events">There are no events.</span></div>';
    }
    exit;
}
// Get list of promoters from database
if ($account['role'] == 'Admin') {
    $stmt = $pdo->prepare('SELECT * FROM ' . promoter_table . ' ORDER BY name ASC');
    $stmt->execute();
    $promoters = $stmt->fetchAll(PDO::FETCH_ASSOC);   
} else {
    $stmt = $pdo->prepare('SELECT * FROM ' . promoter_table . ' WHERE FIND_IN_SET(?, contact_id) ORDER BY name ASC');
    $stmt->execute([ $account['contact_id'] ]);
    $promoters = $stmt->fetchAll(PDO::FETCH_ASSOC);       
}
?>
<?=template_admin_header('Calendar', 'calendar', 'view')?>

<div class="calendar-container">
    <?=$calendar?>
</div>

<div class="add-event-modal-wrapper">
    <div class="add-event-modal">
        <div class="add-event-tabs">
            <a href="#" class="add-event-tab active" data-tab="add-event">Event</a>
            <a href="#" class="add-event-tab" data-tab="add-blackout">Blackout</a>
            <a href="#" class="add-event-tab" data-tab="add-note">Note</a>
        </div>
        <div class="add-event tab active">

            <h2>Add an Event</h2>

            <form method="post" enctype="multipart/form-data">

                <input type="text" id="title" name="title" placeholder="Title" required>

                <textarea id="description" name="description" placeholder="Description"></textarea>

                <select id="promoter" name="promoter" required>
                    <option value="" disabled selected>- Select Promoter -</option>
                    <?php foreach ($promoters as $promoter): ?>
                    <option value="<?=$promoter['id']?>"><?=$promoter['name']?></option>
                    <?php endforeach; ?>
                </select>

                <select id="hold" name="hold">
                    <option value="next_available">Next available hold</option>
                </select>

                <div class="hold-list">
                    Loading...
                </div>

                <label class="checkbox" for="all_day_event">
                    <input type="checkbox" id="all_day_event" name="all_day_event" checked>
                    <span class="checkmark"></span>
                    All day event
                </label>

                <div class="date-time">
                    <label for="starttime">Start Time:</label>
                    <input type="time" id="starttime" name="starttime">
                    <label for="endtime">End Time:</label>
                    <input type="time" id="endtime" name="endtime">
                </div>


            </form>

            <div id="msg"></div>

        </div>
        <div class="add-blackout tab">
            <h2>Blackout</h2>
        </div>
        <div class="add-note tab">
            <h2>Note</h2>
        </div>
        <div class="add-event-buttons">
            <button type="submit" class="btn add">Add Event</button>
            <button type="button" class="btn alt cancel">Cancel</button>
            <button type="button" class="btn alt copy">Copy Dates<svg width="16" height="16" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M208 0L332.1 0c12.7 0 24.9 5.1 33.9 14.1l67.9 67.9c9 9 14.1 21.2 14.1 33.9L448 336c0 26.5-21.5 48-48 48l-192 0c-26.5 0-48-21.5-48-48l0-288c0-26.5 21.5-48 48-48zM48 128l80 0 0 64-64 0 0 256 192 0 0-32 64 0 0 48c0 26.5-21.5 48-48 48L48 512c-26.5 0-48-21.5-48-48L0 176c0-26.5 21.5-48 48-48z"/></svg></button>
        </div>
    </div>
</div>

<script src="Calendar.js"></script>
<script>
new Calendar({
    // Unique ID - each page should have a unique ID
    uid: 1,
    // Size of the calendar - normal | mini | auto
    size: 'auto',
    // Display calendar - true | false
    display_calendar: true,
    // Expanded list - true | false
    expanded_list: true
});
</script>

<?=template_admin_footer()?>