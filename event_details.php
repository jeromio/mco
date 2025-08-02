<?php
include 'main.php';
// Check if the ID param exists
if (!isset($_GET['id'])) {
    exit('No ID specified!');
}
// get event from database
$stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
$stmt->execute([ $_GET['id'] ]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$event) {
    exit('Event not found!');
}
if (isset($_POST['notes'])) {
    $stmt = $pdo->prepare('UPDATE ' . events_table . ' SET notes = ? WHERE id = ?');
    $stmt->execute([ $_POST['notes'], $_GET['id'] ]);
}
//get promoter
$stmt = $pdo->prepare('SELECT * FROM ' . promoter_table . ' WHERE id = ?');
$stmt->execute([ $event['promoter_id'] ]);
$promoter = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$promoter) {
    //problem todo: add error handling
}
// get event details
$stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
$stmt->execute([ $_GET['id'] ]);
$events = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$events) {
    // insert default event details
    $stmt = $pdo->prepare('INSERT INTO ' . events_table . ' (id, notes) VALUES (?, ?)');
    $stmt->execute([ $_GET['id'], '' ]);
    $events = [
        'id' => $_GET['id']
    ];
    // get event details again
    $stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $events = $stmt->fetch(PDO::FETCH_ASSOC);
}
// Add genre to database
if (isset($_POST['genre']) && $_POST['genre'] == 'add') {
    $stmt = $pdo->prepare('INSERT INTO genre (`name`) VALUES (?)');
    $stmt->execute([ $_POST['name'] ]);
    // get last insert id
    $genre_id = $pdo->lastInsertId();
    echo $genre_id;
    exit;
}
// Add contact to database
if (isset($_POST['contact']) && $_POST['contact'] == 'add') {
    $stmt = $pdo->prepare('INSERT INTO contact (`first_name`, `last_name`, `email`, `phone`, `role`, `url`, `edit_date`) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([ $_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['phone'], $_POST['role'], $_POST['url'], date('Y-m-d H:i:s') ]);
    // get last insert id
    $contact_id = $pdo->lastInsertId();
    echo $contact_id;
    exit;
}
// Add new artist to database
if (isset($_POST['artist']) && $_POST['artist'] == 'add') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $url = $_POST['url'] ? $_POST['url'] : null;
    $ig = $_POST['ig'] ? $_POST['ig'] : null;
    $facebook = $_POST['facebook'] ? $_POST['facebook'] : null;
    $spotify = $_POST['spotify'] ? $_POST['spotify'] : null;
    $youtube = $_POST['youtube'] ? $_POST['youtube'] : null;
    $taxid = $_POST['taxid'] ? $_POST['taxid'] : null;
    $taxname = $_POST['taxname'] ? $_POST['taxname'] : null;
    $notes = $_POST['notes'] ? $_POST['notes'] : null;
    $picture = $_POST['picture'] ? $_POST['picture'] : null;
    $stmt = $pdo->prepare('INSERT INTO ' . artist_table . ' (`name`, `description`, `url`, `ig`, `fb`, `spotify`, `youtube`, `taxid`, `taxname`, `notes`, `picture`, `edit_date`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([ $name, $description, $url, $ig, $facebook, $spotify, $youtube, $taxid, $taxname, $notes, $picture, date('Y-m-d H:i:s') ]);
    // get last insert id
    $performer_id = $pdo->lastInsertId();
    echo $performer_id;
    exit;
}
if (isset($_POST['artist2']) && $_POST['artist2'] == 'add') {
    // insert genres for artist but only if they don't already exist
    if (isset($_POST['genres'])) {
        $stmt = $pdo->prepare('DELETE FROM ' . artist_genre_table . ' WHERE performer_id = ?');
        $stmt->execute([ $_POST['artist'] ]);
        foreach ($_POST['genres'] as $genre) {
            $stmt = $pdo->prepare('INSERT INTO ' . artist_genre_table . ' (`performer_id`, `genre_id`) VALUES (?, ?)');
            $stmt->execute([ $_POST['artist'], $genre ]);
        }
    }
    // Insert contacts for artist but only if they don't already exist
    if (isset($_POST['contacts'])) {
        $stmt = $pdo->prepare('DELETE FROM ' . artist_contact_table . ' WHERE performer_id = ?');
        $stmt->execute([ $_POST['artist'] ]);
        foreach ($_POST['contacts'] as $contact) {
            $stmt = $pdo->prepare('INSERT INTO ' . artist_contact_table . ' (`performer_id`, `contact_id`) VALUES (?, ?)');
            $stmt->execute([ $_POST['artist'], $contact ]);
        }
    }
    // get all artist events
    $stmt = $pdo->prepare('SELECT * FROM ' . artist_event_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['id'] ]);
    $artist_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // get highest rank
    $rank = 1;
    foreach ($artist_events as $artist_event) {
        if ($artist_event['rank'] >= $rank) {
            $rank = $artist_event['rank'] + 1;
        }
    }
    $rank = $_POST['rank'] == 0 ? 0 : $rank;
    //TODO: Add duplicate prevention
    $stmt = $pdo->prepare('INSERT INTO ' . artist_event_table . ' (`performer_id`, `event_id`, `rank`) VALUES (?, ?, ?)');
    try{
        $stmt->execute([ $_POST['artist'], $_GET['id'], $rank ]);
    } catch(Exception $e) {
        echo $e->getMessage();
    }
    // get last insert id
    $performer_id = $pdo->lastInsertId();
    echo $performer_id;
    exit;
}
if (isset($_GET['delete_artist'])) {
    $stmt = $pdo->prepare('DELETE FROM ' . artist_event_table . ' WHERE performer_id = ? AND id = ?');
    $stmt->execute([ $_GET['delete_artist'], $_GET['id'] ]);
    header('Location: event_details.php?id=' . $_GET['id']);
    exit;
}
// Get all other events by the title
$stmt = $pdo->prepare('SELECT * FROM ' . events_table . ' WHERE title = ?');
$stmt->execute([ $event['title'] ]);
$other_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get list of tickets from database
$stmt = $pdo->prepare(
    'SELECT t.*
    FROM ' . tickets_table . '  t WHERE t.event_id = ? 
    ORDER BY t.start_date_time ASC');
try{
    $stmt->execute( [$_GET['id']] );
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($tickets as $ticket) {
    $tickets_sold += $ticket['quantity_sold'];
    $tickets_gross += $ticket['quantity_sold'] * $ticket['price'];
}
// Get list of artists from database
$stmt = $pdo->prepare('SELECT 
    a.*, 
    (SELECT GROUP_CONCAT(g.name SEPARATOR " / ") FROM ' . genre_table . ' g JOIN ' . artist_genre_table . ' ag ON g.id = ag.genre_id WHERE ag.performer_id = a.id) AS genres,
    (SELECT GROUP_CONCAT(g.id SEPARATOR ",") FROM ' . genre_table . ' g JOIN ' . artist_genre_table . ' ag ON g.id = ag.genre_id WHERE ag.performer_id = a.id) AS genres_ids,
    (SELECT GROUP_CONCAT(c.id SEPARATOR ",") FROM ' . contacts_table . ' c JOIN ' . artist_contact_table . '  ac ON c.id = ac.contact_id WHERE ac.performer_id = a.id) AS contacts_ids,
    (SELECT GROUP_CONCAT(ae.event_id SEPARATOR ",") FROM ' . artist_event_table . '  ae WHERE ae.performer_id = a.id AND ae.event_id = ?) AS events,
    (SELECT ae.rank FROM ' . artist_event_table . '  ae WHERE ae.performer_id = a.id AND ae.event_id = ?) AS event_rank
     FROM ' . artist_table . '  a ORDER BY a.name ASC');
try{
    $stmt->execute([ $_GET['id'], $_GET['id'] ]);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
$artists = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Get genres from database
$stmt = $pdo->prepare('SELECT * FROM ' . genre_table . ' ORDER BY name ASC');
$stmt->execute();
$genres = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Get contacts from database
$stmt = $pdo->prepare('SELECT * FROM ' . contacts_table . ' ORDER BY first_name ASC');
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?=template_admin_header($event['title'], 'event', 'view')?>

<div class="event-details">
    <div class="event-details-header">
        <div class="event-details-title">
            <h1><?=htmlspecialchars($event['title'], ENT_QUOTES)?></h1>
        </div>
        <div class="event-details-actions">
            <a href="event.php?id=<?=$event['id']?>" title="Edit">
                <svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20.71,7.04C21.1,6.65 21.1,6 20.71,5.63L18.37,3.29C18,2.9 17.35,2.9 16.96,3.29L15.12,5.12L18.87,8.87M3,17.25V21H6.75L17.81,9.93L14.06,6.18L3,17.25Z" /></svg>
            </a>
            <a href="calendar.php" title="Back to Calendar">
                <svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M20 6.91L17.09 4L12 9.09L6.91 4L4 6.91L9.09 12L4 17.09L6.91 20L12 14.91L17.09 20L20 17.09L14.91 12L20 6.91Z" /></svg>
            </a>
        </div>
    </div>
     <div class="view-event-tabs">
        <a href="#" class="view-event-tab active" data-tab="view-event">Event</a>
        <?php $num_contacts = 0; ?>
        <?php foreach ($artists as $a): ?>
        <?php if (!$a['events']) continue; ?>
        <?php foreach ($contacts as $c): ?>
        <?php if (!in_array($c['id'], explode(',', $a['contacts_ids']))) continue; ?>
        <?php $num_contacts++; ?>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <a href="#" class="view-event-tab" data-tab="view-contacts">Contacts (<?=$num_contacts?>)</a>
        <a href="#" class="view-event-tab" data-tab="view-notes">Notes (<?=$events['notes'] ? '1' : '0'?>)</a>
        <a href="#" class="view-event-tab" data-tab="view-files">Files (0)</a>
    </div>
    <div class="view-event tab active">
        <div class="publish">
            <?php if ($event['status'] == 'publish') : ?>
                <h2>publish</h2>
            <?php else: ?>
                <h2>Tentative</h2>
            <?php endif; ?>
            <H3><?=$promoter['name']?></H3>
            <div class="hold-list">
                <?php foreach ($other_events as $e): ?>
                <?php if ($e['status'] != 'publish') continue; ?>
                <div class="hold-item">
                    <div class="date"><?=date('l, F j, Y', strtotime($e['start_date_time']))?></div>
                    <div class="tickets-sold">
                        <span class="value"><?=$tickets_sold?></span>
                        <span class="label">Tickets Sold</span>
                    </div>
                    <div class="tickets-gross">
                        <span class="value">$<?=$tickets_gross?></span>
                        <span class="label">Gross</span>
                    </div>
                    <div class="action">
                        <svg width="18" height="18" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M18 15V18H15V20H18V23H20V20H23V18H20V15H18M13.26 20.74L12 22L10.5 20.5L9 22L7.5 20.5L6 22L4.5 20.5L3 22V2L4.5 3.5L6 2L7.5 3.5L9 2L10.5 3.5L12 2L13.5 3.5L15 2L16.5 3.5L18 2L19.5 3.5L21 2V13.35C20.37 13.13 19.7 13 19 13V5H5V19H13C13 19.57 13.1 20.22 13.26 20.74M14.54 15C14 15.58 13.61 16.25 13.35 17H6V15H14.54M6 11H18V13H6V11M6 7H18V9H6V7Z" /></svg>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="dates">
            <div class="dates-item">
                <svg width="16" height="16" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12,8H4A2,2 0 0,0 2,10V14A2,2 0 0,0 4,16H5V20A1,1 0 0,0 6,21H8A1,1 0 0,0 9,20V16H12L17,20V4L12,8M15,15.6L13,14H4V10H13L15,8.4V15.6M21.5,12C21.5,13.71 20.54,15.26 19,16V8C20.53,8.75 21.5,10.3 21.5,12Z" /></svg>
                Announce Date: <a href="#">set date</a>
            </div>
            <div class="dates-item">
                <svg width="16" height="16" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M14.8 8L16 9.2L9.2 16L8 14.8L14.8 8M4 4H20C21.11 4 22 4.89 22 6V10C20.9 10 20 10.9 20 12C20 13.11 20.9 14 22 14V18C22 19.11 21.11 20 20 20H4C2.9 20 2 19.11 2 18V14C3.11 14 4 13.11 4 12C4 10.9 3.11 10 2 10V6C2 4.89 2.9 4 4 4M4 6V8.54C5.24 9.26 6 10.57 6 12C6 13.43 5.24 14.75 4 15.46V18H20V15.46C18.76 14.75 18 13.43 18 12C18 10.57 18.76 9.26 20 8.54V6H4M9.5 8C10.33 8 11 8.67 11 9.5C11 10.33 10.33 11 9.5 11C8.67 11 8 10.33 8 9.5C8 8.67 8.67 8 9.5 8M14.5 13C15.33 13 16 13.67 16 14.5C16 15.33 15.33 16 14.5 16C13.67 16 13 15.33 13 14.5C13 13.67 13.67 13 14.5 13Z" /></svg>                    
                On Sale Date: <a href="#">set date</a>
            </div>
            <div class="description pad-top-2 pad-bot-3">
                <?=nl2br(htmlspecialchars($event['description'], ENT_QUOTES))?>
            </div>
            <?php if (!$event['description']): ?>
            <a href="event.php?id=<?=$event['id']?>" class="add-description">Add a Description</a>
            <?php else: ?>
            <a href="event.php?id=<?=$event['id']?>" class="edit-description">Edit Description</a>
            <?php endif; ?>
        </div>

        <div class="artists-wrapper">
            <h2>ARTISTS</h2>
            <div class="artists">
                <div class="artists-list">
                    <?php
                    $sorted_events_by_rank = $artists;
                    array_multisort(array_column($sorted_events_by_rank, 'event_rank'), $sorted_events_by_rank);
                    ?>
                    <?php foreach ($sorted_events_by_rank as $a): ?>
                    <?php if (!$a['events']) continue; ?>
                    <div class="artists-list-item" data-id="<?=$a['id']?>">
                        <div class="artists-list-item-picture">
                            <img src="<?=$a['picture'] ? $a['picture'] : 'artist-placeholder.png'?>" width="50" height="50" alt="<?=htmlspecialchars($a['name'], ENT_QUOTES)?>">
                        </div>
                        <div class="artists-list-item-name">
                            <?=htmlspecialchars($a['name'], ENT_QUOTES)?>
                            <span><?=$a['event_rank'] > 0 ? 'Support ' . $a['event_rank'] : 'Headliner'?></span>
                        </div>
                        <div class="artists-list-item-genres"><?=htmlspecialchars($a['genres'], ENT_QUOTES)?></div>
                        <div class="artists-list-item-actions">
                            <a href="?id=<?=$event['id']?>&delete_artist=<?=$a['id']?>" class="delete-artist" title="Delete Artist" onclick="return confirm('Are you sure you want to remove this artist?'); return false;">
                                <svg width="18" height="18" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,6.41L17.59,5L12,10.59L6.41,5L5,6.41L10.59,12L5,17.59L6.41,19L12,13.41L17.59,19L19,17.59L13.41,12L19,6.41Z" /></svg>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="#" class="add-artist-btn">Add Artist</a>
        </div>

        <div class="holds">
            <h2>
                HOLDS
                <a href="#" class="copy-holds" title="Copy Holds">
                    <span class="copy-icon">
                        <svg width="16" height="16" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M208 0L332.1 0c12.7 0 24.9 5.1 33.9 14.1l67.9 67.9c9 9 14.1 21.2 14.1 33.9L448 336c0 26.5-21.5 48-48 48l-192 0c-26.5 0-48-21.5-48-48l0-288c0-26.5 21.5-48 48-48zM48 128l80 0 0 64-64 0 0 256 192 0 0-32 64 0 0 48c0 26.5-21.5 48-48 48L48 512c-26.5 0-48-21.5-48-48L0 176c0-26.5 21.5-48 48-48z"/></svg>
                    </span>
                    <span class="feedback-text">Copied!</span>
                </a>
            </h2>
            <div class="hold-list pad-bot-5">
                <?php foreach ($other_events as $e): ?>
                <?php if ($e['status'] != 'publish'): ?>
                <div class="hold-item">
                    <div class="date" data-date="<?=date('M d D')?> - H<?=$e['hold_rank']?> @ <?=date('g:i A', strtotime($e['start_date_time']))?>"><?php if ($e['hold_rank'] == 0): ?>REL -<?php else: ?>H<?=$e['hold_rank']?> -<?php endif; ?><?=date('l, F j, Y', strtotime($e['start_date_time']))?></div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="artists-wrapper">
            <h2>Tickets</h2>
            <?php foreach ($tickets as $t): ?>
                <?php if (!$t['event_id']) continue; ?>
                <div class="tickets-list-item" data-id="<?=$t['id']?>">
                    <div class="tickets-list-item-name">
                        <a href="ticket.php?id=<?=$t['id']?>" class="edit-ticket"><span><?=$t['name']?> : <?=$t['quantity_sold']?></span></a>
                    </div>
                </div>
            <?php endforeach; ?>
            <br>
            <a href="ticket.php?event_id=<?=$event['id']?>" class="create-ticket">Create Ticket</a>
        </div>
        <div class="holds">
            <h2>Settlement</h2>
            <?php foreach ($settlements as $t): ?>
                <?php if (!$t['event_id']) continue; ?>
                <div class="tickets-list-item" data-id="<?=$t['id']?>">
                    <div class="tickets-list-item-name">
                        <a href="settlement.php?id=<?=$t['id']?>" class="edit-ticket"><span><?=$t['name']?> : <?=$t['payout']?></span></a>
                    </div>
                </div>
            <?php endforeach; ?>
            <a href="settlement.php?event_id=<?=$event['id']?>&promoter_id=<?=$event['promoter_id']?>" class="create-settlement">Create Settlement</a>

        </div>

    </div>
    <div class="view-contacts tab">
        <h2>Contacts</h2>
        <div class="artists-wrapper">
            <div class="artists">
                <div class="artists-list">
                    <?php foreach ($artists as $a): ?>
                    <?php if (!$a['events']) continue; ?>
                    <?php foreach ($contacts as $c): ?>
                    <?php if (!in_array($c['id'], explode(',', $a['contacts_ids']))) continue; ?>
                    <div class="artists-list-item" data-id="<?=$a['id']?>">
                        <div class="artists-list-item-picture">
                            <img src="artist-placeholder.png" width="50" height="50" alt="<?=htmlspecialchars($a['name'], ENT_QUOTES)?>">
                        </div>
                        <div class="artists-list-item-name">
                            <?=htmlspecialchars($c['first_name'] . ' ' . $c['last_name'], ENT_QUOTES)?> - <?=htmlspecialchars($c['email'], ENT_QUOTES)?> - <?=htmlspecialchars($c['phone'], ENT_QUOTES)?>
                            <span><?=$a['name']?> - <?=$a['event_rank'] > 0 ? 'Support ' . $a['event_rank'] : 'Headliner'?></span>
                        </div>
                        <div class="artists-list-item-genres"><?=htmlspecialchars($c['role'], ENT_QUOTES)?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="view-notes tab">
        <h2>Notes</h2>
        <form class="form" method="post" enctype="multipart/form-data">
            <textarea name="notes" placeholder="Add notes here..."><?=htmlspecialchars($events['notes'], ENT_QUOTES)?></textarea>
            <button type="submit" class="btn add">Save Notes</button>
        </form>
    </div>
    <div class="view-files tab">
        <h2>Files</h2>
    </div>

</div>

<div class="add-artist-modal-wrapper">
    <div class="add-artist-modal">
        <div class="add-artist tab active">
            <h2>Add Artist</h2>
            <form method="post" enctype="multipart/form-data">
                <div class="artist-select">
                    <input type="text" id="artist_name" name="artist_name" class="artist_name" placeholder="Search Artist">
                    <a href="#" class="add-new-artist" title="Add New Artist"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                </div>
                <div class="artists">
                    <?php foreach ($artists as $a): ?>
                    <div class="artists-list-item" data-id="<?=$a['id']?>" data-genres="<?=$a['genres_ids']?>" data-contacts="<?=$a['contacts_ids']?>">
                        <div class="artists-list-item-picture">
                            <img src="<?=$a['picture'] ? $a['picture'] : 'artist-placeholder.png'?>" width="50" height="50" alt="<?=htmlspecialchars($a['name'], ENT_QUOTES)?>">
                        </div>
                        <div class="artists-list-item-name"><?=htmlspecialchars($a['name'], ENT_QUOTES)?></div>
                        <div class="artists-list-item-genres"><?=htmlspecialchars($a['genres'], ENT_QUOTES)?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <select id="rank" name="rank">
                    <option value="0">Headliner</option>
                    <option value="1">Support</option>
                </select>

                <div class="mar-bot-3 artist-select">
                    <select id="genres" name="genres"></select>
                    <a href="#" class="add-new-genre" title="Add New Genre"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                </div>

                <div class="mar-bot-3 artist-select">
                    <select id="contacts" name="contacts"></select>
                    <a href="#" class="add-new-contact" title="Add New Contact"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                </div>

            </form>

            <div id="msg"></div>

        </div>
        <div class="add-event-buttons">
            <button type="submit" class="btn add">Add Artist</button>
            <button type="button" class="btn alt cancel">Cancel</button>
        </div>
    </div>
</div>

<div class="add-genre-modal-wrapper">
    <div class="add-genre-modal">
        <div class="add-genre tab active">

            <h2>Add Genre</h2>

            <form method="post" enctype="multipart/form-data">

                <input type="text" id="name" name="name" placeholder="Genre Name" required>

            </form>

            <div id="msg"></div>

        </div>
        <div class="add-event-buttons">
            <button type="submit" class="btn add">Add Genre</button>
            <button type="button" class="btn alt cancel">Cancel</button>
        </div>
    </div>
</div>

<div class="add-contact-modal-wrapper">
    <div class="add-contact-modal">
        <div class="add-contact tab active">

            <h2>Add Contact</h2>

            <form method="post" enctype="multipart/form-data">

                <input type="text" id="first_name" name="first_name" placeholder="First Name" required>

                <input type="text" id="last_name" name="last_name" placeholder="Last Name" required>

                <input type="email" id="email" name="email" placeholder="Email" required>

                <input type="text" id="phone" name="phone" placeholder="Phone">

                <input type="text" id="role" name="role" placeholder="Role">

                <input type="url" id="url" name="url" placeholder="URL">

            </form>

            <div id="msg"></div>

        </div>
        <div class="add-event-buttons">
            <button type="submit" class="btn add">Add Contact</button>
            <button type="button" class="btn alt cancel">Cancel</button>
        </div>
    </div>
</div>

<div class="add-new-artist-modal-wrapper">
    <div class="add-new-artist-modal">
        <div class="add-new-artist tab active">

            <h2>Add New Artist</h2>

            <form method="post" enctype="multipart/form-data">

                <input type="text" id="name" name="name" placeholder="Name" required>

                <textarea id="description" name="description" placeholder="Description"></textarea>

                <input type="url" id="url" name="url" placeholder="URL">

                <input type="text" id="ig" name="ig" placeholder="Instagram">

                <input type="text" id="facebook" name="facebook" placeholder="Facebook">

                <input type="text" id="spotify" name="spotify" placeholder="Spotify">

                <input type="text" id="youtube" name="youtube" placeholder="YouTube">

                <input type="text" id="taxid" name="taxid" placeholder="Tax ID">

                <input type="text" id="taxname" name="taxname" placeholder="Tax Name">

                <textarea id="notes" name="notes" placeholder="Notes"></textarea>

                <input type="url" id="picture" name="picture" placeholder="Picture">

            </form>

            <div id="msg"></div>

        </div>

        <div class="add-event-buttons">
            <button type="submit" class="btn add">Add Artist</button>
            <button type="button" class="btn alt cancel">Cancel</button>
        </div>
    </div>
</div>

<script>
// handle tabs
document.querySelectorAll('.view-event-tab').forEach(function(tab) {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector('.view-event-tab.active').classList.remove('active');
        this.classList.add('active');
        document.querySelector('.tab.active').classList.remove('active');
        document.querySelector('.tab.' + this.dataset.tab).classList.add('active');
    });
});
document.querySelector('.copy-holds').onclick = event => {
    event.preventDefault();
    const link = event.currentTarget;
    if (link.classList.contains('copied')) {
        return;
    }
    const venueNameElement = document.querySelector('.event-details-title span');
    const venueName = venueNameElement ? venueNameElement.textContent.replace('at ', '').trim() : 'Unknown Venue';
    const holdElements = document.querySelectorAll('.holds .hold-list .hold-item .date');
    if (holdElements.length === 0) {
        alert('There are no holds to copy.');
        return;
    }
    let textToCopy = '';
    holdElements.forEach(element => {
        const holdDataString = element.dataset.date;
        if (holdDataString) {
            textToCopy += `● ${holdDataString}\n`;
        }
    });
    navigator.clipboard.writeText(textToCopy.trim()).then(() => {
        link.classList.add('copied');
        setTimeout(() => {
            link.classList.remove('copied');
        }, 2000);
    }).catch(err => {
        console.error('Clipboard write failed: ', err);
        alert('Could not copy holds. This usually happens on non-secure (HTTP) pages or if clipboard permissions are denied by the user.');
    });
};
document.querySelector('.add-artist-btn').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-genre-modal-wrapper form').reset();
    document.querySelector('.add-artist-modal-wrapper').getBoundingClientRect();
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').getBoundingClientRect();
    document.querySelector('.add-artist-modal-wrapper').classList.add('show');
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').getBoundingClientRect();
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').style.transition = 'transform .3s ease';
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').style.transform = 'translateX(0%)';
};
document.querySelector('.add-artist-modal-wrapper .cancel').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-artist-modal-wrapper').classList.remove('show');
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-artist-modal-wrapper .add-artist-modal').style.transition = 'none';
};
document.querySelector('.add-genre-modal .add').onclick = event => {
    event.preventDefault();
    if (!document.querySelector('.add-genre-modal-wrapper form').checkValidity()) {
        document.querySelector('.add-genre-modal-wrapper form').reportValidity();
        return false;
    }
    document.querySelector('.add-genre-modal .add').disabled = true;
    let formData = new FormData(document.querySelector('.add-genre-modal-wrapper form'));
    formData.append('genre', 'add');
    fetch('event_details.php?id=<?=$event['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
        if (!data.includes('error')) {
            window.genres.addItem({ value: data, text: document.querySelector('.add-genre-modal-wrapper #name').value, selected: true });
            document.querySelector('.add-genre-modal-wrapper').classList.remove('show');
            document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transform = 'translateX(100%)';
            document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transition = 'none';
        } else {
            document.querySelector('.add-genre-modal .add').disabled = false;
            document.querySelector('.add-genre-modal-wrapper #msg').innerHTML = data;
        }
    });
};
document.querySelector('.add-contact-modal .add').onclick = event => {
    event.preventDefault();
    if (!document.querySelector('.add-contact-modal-wrapper form').checkValidity()) {
        document.querySelector('.add-contact-modal-wrapper form').reportValidity();
        return false;
    }
    document.querySelector('.add-contact-modal .add').disabled = true;
    let formData = new FormData(document.querySelector('.add-contact-modal-wrapper form'));
    formData.append('contact', 'add');
    fetch('event_details.php?id=<?=$event['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
        if (!data.includes('error')) {
            window.contacts.addItem({ value: data, text: document.querySelector('.add-contact-modal-wrapper #first_name').value + ' ' + document.querySelector('.add-contact-modal-wrapper #last_name').value, selected: true });
            document.querySelector('.add-contact-modal-wrapper').classList.remove('show');
            document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transform = 'translateX(100%)';
            document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transition = 'none';
        } else {
            document.querySelector('.add-contact-modal .add').disabled = false;
            document.querySelector('.add-contact-modal-wrapper #msg').innerHTML = data;
        }
    });
};
document.querySelector('.add-new-artist-modal .add').onclick = event => {
    event.preventDefault();
    if (!document.querySelector('.add-new-artist-modal-wrapper form').checkValidity()) {
        document.querySelector('.add-new-artist-modal-wrapper form').reportValidity();
        return false;
    }
    document.querySelector('.add-new-artist-modal .add').disabled = true;
    let formData = new FormData(document.querySelector('.add-new-artist-modal-wrapper form'));
    formData.append('artist', 'add');
    fetch('event_details.php?id=<?=$event['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
        document.querySelector('.add-new-artist-modal .add').disabled = false;
        if (!data.includes('error')) {
            document.querySelectorAll('.add-artist-modal .artists-list-item').forEach(artist => artist.classList.remove('selected'));
            document.querySelector('.add-artist-modal .artists').insertAdjacentHTML('beforeend', `<div class="artists-list-item selected" data-id="${data}">
                <div class="artists-list-item-picture">
                    <img src="artist-placeholder.png" width="50" height="50" alt="">
                </div>
                <div class="artists-list-item-name">${document.querySelector('.add-new-artist-modal-wrapper #name').value}</div>
                <div class="artists-list-item-genres"></div>
            </div>`);
            document.querySelectorAll('.add-artist-modal .artists-list-item').forEach(artist => {
                artist.onclick = event => {
                    document.querySelectorAll('.add-artist-modal .artists-list-item').forEach(artist => artist.classList.remove('selected'));
                    artist.classList.add('selected');
                };
            });
            // scroll into view
            const artist = document.querySelector(`.artists-list-item[data-id="${data}"]`);
            artist.scrollIntoView({ block: 'center' });
            document.querySelector('.add-new-artist-modal-wrapper').classList.remove('show');
            document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transform = 'translateX(100%)';
            document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transition = 'none';
        } else {
            document.querySelector('.add-new-artist-modal-wrapper #msg').innerHTML = data;
        }
    });
};
document.querySelector('.add-artist-modal .add').onclick = event => {
    event.preventDefault();
    if (!document.querySelector('.add-artist-modal-wrapper form').checkValidity()) {
        document.querySelector('.add-artist-modal-wrapper form').reportValidity();
        return false;
    }
    if (!document.querySelector('.add-artist-modal .artists-list-item.selected')) {
        document.querySelector('.add-artist-modal-wrapper #msg').innerHTML = 'Please select an artist!';
        return false;
    }
    document.querySelector('.add-artist-modal .add').disabled = true;
    let formData = new FormData(document.querySelector('.add-artist-modal-wrapper form'));
    formData.append('artist2', 'add');
    formData.append('artist', document.querySelector('.add-artist-modal .artists-list-item.selected').dataset.id);
    fetch('event_details.php?id=<?=$event['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
        if (!data.includes('error')) {
            location.reload();
        } else {
            document.querySelector('.add-artist-modal .add').disabled = false;
            document.querySelector('.add-artist-modal-wrapper #msg').innerHTML = data;
        }
    })
    .catch(function(error) {
        console.log(error);
    });
};
document.querySelectorAll('.add-artist-modal .artists-list-item').forEach(artist => {
    artist.onclick = event => {
        document.querySelectorAll('.add-artist-modal .artists-list-item').forEach(artist => artist.classList.remove('selected'));
        artist.classList.add('selected');
        if (artist.dataset.genres) {
            artist.dataset.genres.split(',').forEach(genre => {
                if (genre) {
                    window.genres.selectItemByValue(genre);
                }
            });
        }
        if (artist.dataset.contacts) {
            artist.dataset.contacts.split(',').forEach(contact => {
                if (contact) {
                    window.contacts.selectItemByValue(contact);
                }
            });
        }
    };
});
document.querySelector('.artist_name').onkeyup = event => {
    // filter artists
    const artistName = event.currentTarget.value;
    const artists = document.querySelectorAll('.artists-list-item');
    artists.forEach(artist => {
        const artistNameElement = artist.querySelector('.artists-list-item-name');
        if (artistNameElement.textContent.toLowerCase().includes(artistName.toLowerCase())) {
            artist.classList.remove('hidden');
        } else {
            artist.classList.add('hidden');
        }
    });
};
document.querySelector('.add-new-genre').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-genre-modal-wrapper').getBoundingClientRect();
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').getBoundingClientRect();
    document.querySelector('.add-genre-modal-wrapper').classList.add('show');
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').getBoundingClientRect();
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transition = 'transform .3s ease';
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transform = 'translateX(0%)';
};
document.querySelector('.add-genre-modal-wrapper .cancel').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-genre-modal-wrapper').classList.remove('show');
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-genre-modal-wrapper .add-genre-modal').style.transition = 'none';
};
document.querySelector('.add-new-contact').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-contact-modal-wrapper').getBoundingClientRect();
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').getBoundingClientRect();
    document.querySelector('.add-contact-modal-wrapper').classList.add('show');
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').getBoundingClientRect();
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transition = 'transform .3s ease';
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transform = 'translateX(0%)';
};
document.querySelector('.add-contact-modal-wrapper .cancel').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-contact-modal-wrapper').classList.remove('show');
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-contact-modal-wrapper .add-contact-modal').style.transition = 'none';
};
document.querySelector('.add-new-artist').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-new-artist-modal-wrapper').getBoundingClientRect();
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').getBoundingClientRect();
    try {
        document.querySelector('.add-new-artist-modal-wrapper .name').value =
            document.querySelector('.add-artist-modal-wrapper #artist_name').value;
    } catch (e) {
        console.error(e);
    }
    document.querySelector('.add-new-artist-modal-wrapper').classList.add('show');
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').getBoundingClientRect();
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transition = 'transform .3s ease';
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transform = 'translateX(0%)';
};
document.querySelector('.add-new-artist-modal-wrapper .cancel').onclick = event => {
    event.preventDefault();
    document.querySelector('.add-new-artist-modal-wrapper').classList.remove('show');
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transform = 'translateX(100%)';
    document.querySelector('.add-new-artist-modal-wrapper .add-new-artist-modal').style.transition = 'none';
};
document.addEventListener('DOMContentLoaded', () => {
    window.genres = new MultiSelect('#genres', {
        data: [
            <?php foreach ($genres as $genre): ?>
            {
                value: <?=$genre['id']?>,
                text: '<?=htmlspecialchars($genre['name'], ENT_QUOTES)?>'
            },
            <?php endforeach; ?>
        ],
        placeholder: 'Select genres',
        search: true,
        selectAll: true,
        listAll: true
    });
    window.contacts = new MultiSelect('#contacts', {
        data: [
            <?php foreach ($contacts as $contact): ?>
            {
                value: <?=$contact['id']?>,
                text: '<?=htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name'], ENT_QUOTES)?>'
            },
            <?php endforeach; ?>
        ],
        placeholder: 'Select contacts',
        search: true,
        selectAll: true,
        listAll: true
    });
});
</script>

<?=template_admin_footer()?>