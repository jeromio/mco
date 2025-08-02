<?php
include 'main.php';
if ($account['role'] != 'Admin') {
    exit('Invalid request!');
}

// TODO: Model this like the settlement.php so that fees, and optional promoter "share" fees are dynamic
// Get all events
$stmt = $pdo->query('SELECT * FROM ' . events_table . ' ORDER BY title ASC');
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Default ticket values
$event_id = $_GET['event_id'] ?? '';
$ticket = [
    'event_id' => $event_id,
    'name' => 'Advance',
    'price' => '',
    'description' => 'General Admission',
    'password' => null,
    'limit' => '450',
    'sold_count' => '',
    'fee_promoter' => '',
    'fee_house' => '2',
    'revenue' => '',
    'fees_revenue' => '',
    'start_date' => date('Y-m-d\TH:i'),
    'end_date' => date('Y-m-d\TH:i'),
    'edit_date' => date('Y-m-d\TH:i')
];

// Check if the ticket ID param exists
if (isset($_GET['id'])) {
    // Retrieve the ticket from the database
    $stmt = $pdo->prepare(
        'SELECT t.* FROM ' . tickets_table . ' t WHERE t.id = ?
        ');
    $stmt->execute([ $_GET['id'] ]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    // Retrieve the fees from the database
    $stmt = $pdo->prepare(
        'SELECT fees.*
        from  mco_fee fees
            inner join mco_ticket_type_fee tf on
            tf.ticket_type_id = ?
        where fees.id = tf.fee_id
        ');
    $stmt->execute([ $_GET['id'] ]);
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // ID param exists, edit an existing ticket
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $limit = $_POST['limit'] ?: null;
        $price = $_POST['price'] ?: null;
        $stmt = $pdo->prepare('UPDATE ' . tickets_table . ' SET event_id = ?, `name` = ?, price = ?
            , `description` = ?, `password` = ?, `limit` = ?, start_date = ?, end_date = ?, edit_date = ? WHERE id = ?');
        $stmt->execute([ 
            $_POST['event_id'],
            $_POST['name'],
            $price,
            $_POST['description'],
            $_POST['password'],
            $limit,
            $_POST['start_date'],
            $_POST['end_date'],
            $_POST['edit_date'],
            $_GET['id']
        ]);
        $stmt = $pdo->prepare('UPDATE ' . fees_table . ' SET type = ?, value = ?, name = ?');
        $stmt->execute([
            $_POST['type'],
            $_POST['value'],
            $_POST['name']
        ]);
        header('Location: tickets.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete ticket
        header('Location: tickets.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Create a new ticket
    $page = 'Create';
    if (isset($_POST['submit'])) {
        $limit = $_POST['limit'] ?: 450;
        $price = $_POST['price'] ?: null;
        $stmt = $pdo->prepare('INSERT INTO event_tickets (event_id, `name`, price, `description`, `password`, `limit`, start_date, end_date, edit_date) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([ 
            $_POST['event_id'],
            $_POST['name'],
            $price,
            $_POST['description'],
            $_POST['password'],
            $limit,
            $_POST['start_date'],
            $_POST['end_date'],
            $_POST['edit_date'],
        ]);
        header('Location: tickets.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Ticket', 'tickets', 'manage')?>

<form action="" method="post">

    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Ticket</h2>
        <a href="tickets.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this ticket?')">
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

            <label for="event_id"><span class="required">*</span> Event</label>
            <select id="event_id" name="event_id" required>
                <option value="">Select Event</option>
                <?php foreach ($events as $event): ?>
                <option value="<?=$event['id']?>" <?=$event['id'] == $ticket['event_id'] ? 'selected' : ''?>>[<?=$event['id']?>] <?=$event['title']?></option>
                <?php
                    //$ticket['end_date'] = $event['id'] == $ticket['event_id'] ? ( date_format(date_create($event['start_date_time']),"Y-m-d") . ' 00:00:00' ) : null;
                    if($event['id'] == $ticket['event_id']) {
                        $ticket['end_date_time'] = date_format(date_create($event['start_date_time']), "Y-m-d") . ' 00:00:00';
                        $ticket['name'] = $event['title'] . " - Advance";
                    }
                endforeach; ?>
            </select>

            <label for="name"><span class="required">*</span> Name</label>
            <input id="name" type="text" name="name" placeholder="Name" value="<?=htmlspecialchars($ticket['name'], ENT_QUOTES)?>" required>

            <label for="price"><span class="required">*</span> Price</label>
            <input id="price" type="number" name="price" placeholder="Price" value="<?=htmlspecialchars($ticket['price'], ENT_QUOTES)?>" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="Description"><?=htmlspecialchars($ticket['description'], ENT_QUOTES)?></textarea>
            <label for="password">Password</label>
            <input id="password" type="text" name="password" placeholder="password"><?=htmlspecialchars($ticket['password'], ENT_QUOTES)?></input>

            <label for="limit">Limit</label>
            <input id="limit" type="number" name="limit" placeholder="Limit" value="<?=htmlspecialchars($ticket['limit'], ENT_QUOTES)?>" step="1">

            <label for="sold_count">Sold Count</label>
            <input id="sold_count" type="number" name="sold_count" placeholder="Sold Count" value="<?=htmlspecialchars($ticket['quantity_sold'], ENT_QUOTES)?>" step="1">
            <label for="revenue">Revenue</label>
            <input id="revenue" type="number" name="revenue" placeholder="Revenue" value="<?=htmlspecialchars($ticket['quantity_sold']*$ticket['price'], ENT_QUOTES)?>" step="0.01">

            <?php foreach($fees as $fee) {
            $fee_types = array('fixed', 'percentage');//todo this should be somplace else
            $i++; ?>
            <label for="feename_<?=$i?>">Fee <?=$i?> Name</label>
            <input id="feename_<?=$i?>" type="text" name="feename_<?=$i?>" placeholder="Fee <?=$i?>" value="<?=htmlspecialchars($fee['name'], ENT_QUOTES)?>" >
            <label for="feetype_<?=$i?>">Fee <?=$i?> Type</label>
            <select id="feetype_<?=$i?>" name="feetype_<?=$i?>" style="margin-bottom: 30px;">
                <option value="<?=$fee['type']?>"<?=$fee['type']==$fee_types[0]?' selected':''?>><?=$fee_types[0]?></option>
                <option value="<?=$fee['type']?>"<?=$fee['type']==$fee_types[1]?' selected':''?>><?=$fee_types[1]?></option>
            </select>
            <label for="feevalue_<?=$i?>">Fee <?=$i?> Value</label>
            <input id="feevalue_<?=$i?>" type="number" name="feevalue_<?=$i?>" placeholder="3" value="<?=$fee['value']?>" step="0.01">
        <?php };?>
            <label for="fees_revenue">Fees Revenue (TODO)</label>
            <input id="fees_revenue" type="number" name="fees_revenue" placeholder="Fees Revenue" value="<?=htmlspecialchars($ticket['fees_revenue'], ENT_QUOTES)?>" step="0.01">

            <label for="start_date"><span class="required">*</span> Start Date</label>
            <input id="start_date" type="datetime-local" name="start_date" placeholder="Start Date" value="<?=htmlspecialchars($ticket['start_date_time'], ENT_QUOTES)?>" required>

            <label for="end_date"><span class="required">*</span> End Date</label>
            <input id="end_date" type="datetime-local" name="end_date" placeholder="End Date" value="<?=htmlspecialchars($ticket['end_date_time'], ENT_QUOTES)?>" required>

            <label for="edit_date"><span class="required">*</span> Edit Date (TODO)</label>
            <input id="edit_date" type="datetime-local" name="edit_date" placeholder="Edit Date" value="<?=htmlspecialchars($ticket['edit_date_time'], ENT_QUOTES)?>" required>

        </div>
    
    </div>

</form>
    <div class="add-expense-modal-wrapper">
        <div class="add-expense-modal">
            <div class="add-expense tab active">
                <h2>Add Ticket Fee</h2>
                <form method="post" enctype="multipart/form-data">
                    <div class="expense-select">
                        <input type="text" id="expense_name" name="expense_name" class="expense_name" placeholder="Search Fees">
                        <a href="#" class="add-new-expense" title="Add New Ticket Fee"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                    </div>
                    <div class="expenses">
                        <?php foreach ($fee_types as $e): //TODO add input boxes for notes and value ?>
                            <div class="expenses-list-item" data-id="<?=$e['id']?>">
                                <div class="expenses-list-item-name"><?=htmlspecialchars($e['name'], ENT_QUOTES)?></div>
                            </div>
                        <?php endforeach; ?>
                    </div><BR>
                    <div class="mar-bot-3 expense-select">
                        <input type="number" id="value" name="value" placeholder="Value"></input>
                        <a href="#" class="add-new-genre" title="Add Ticket Fee"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                    </div>

                    <div class="mar-bot-3 expense-select">
                        <input type="text" id="type" name="type" placeholder="type"></input>
                        <a href="#" class="add-new-contact" title="Add Type"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                    </div>
                </form>

                <div id="msg"></div>

            </div>
            <div class="add-event-buttons">
                <button type="submit" class="btn add">Add Fee</button>
                <button type="button" class="btn alt cancel">Cancel</button>
            </div>
        </div>
    </div>

    <div class="add-new-expense-modal-wrapper">
        <div class="add-new-expense-modal">
            <div class="add-new-expense tab active">

                <h2>Add New Ticket Fee</h2>

                <form method="post" enctype="multipart/form-data">
                    <input type="text" id="name" name="name" placeholder="Name" required>
                    <input type="number" id="value" name="value" placeholder="Value" required>
                    <input type="text" id="type" name="type" placeholder="Type">
                </form>

                <div id="msg"></div>

            </div>

            <div class="add-event-buttons">
                <button type="submit" class="btn add">Add New Expense</button>
                <button type="button" class="btn alt cancel">Cancel</button>
            </div>
        </div>
    </div>
    <script>
        // handle tabs
        document.querySelectorAll('.view-event-tab').forEach(function(tab) {//TODO
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector('.view-event-tab.active').classList.remove('active');
                this.classList.add('active');
                document.querySelector('.tab.active').classList.remove('active');
                document.querySelector('.tab.' + this.dataset.tab).classList.add('active');
            });
        });
        document.querySelector('.add-expense-btn').onclick = ticket => {
            ticket.preventDefault();
            document.querySelector('.add-expense-modal-wrapper form').reset();
            document.querySelector('.add-expense-modal-wrapper').getBoundingClientRect();
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').getBoundingClientRect();
            document.querySelector('.add-expense-modal-wrapper').classList.add('show');
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').getBoundingClientRect();
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(100%)';
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transition = 'transform .3s ease';
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(0%)';
        };
        document.querySelector('.add-expense-modal-wrapper .cancel').onclick = ticket => {
            ticket.preventDefault();
            document.querySelector('.add-expense-modal-wrapper').classList.remove('show');
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(100%)';
            document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transition = 'none';
        };
        document.querySelector('.add-new-expense-modal .add').onclick = ticket => {
            ticket.preventDefault();
            if (!document.querySelector('.add-new-expense-modal-wrapper form').checkValidity()) {
                document.querySelector('.add-new-expense-modal-wrapper form').reportValidity();
                return false;
            }
            document.querySelector('.add-new-expense-modal .add').disabled = true;
            let formData = new FormData(document.querySelector('.add-new-expense-modal-wrapper form'));
            formData.append('expense2', 'add');
            fetch('ticket.php?id=<?=$ticket['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
                document.querySelector('.add-new-expense-modal .add').disabled = false;
                if (!data.includes('error')) {
                    document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => expense.classList.remove('selected'));
                    document.querySelector('.add-expense-modal .expenses').insertAdjacentHTML('beforeend', `<div class="expenses-list-item selected" data-id="${data}">

                <div class="expenses-list-item-name">${document.querySelector('.add-new-expense-modal-wrapper #name').value}</div>
                <div class="expenses-list-item-amount"></div>
            </div>`);
                    document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => {
                        expense.onclick = settlement => {
                            document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => expense.classList.remove('selected'));
                            expense.classList.add('selected');
                        };
                    });
                    // scroll into view
                    const expense = document.querySelector(`.expenses-list-item[data-id="${data}"]`);
                    expense.scrollIntoView({ block: 'center' });
                    document.querySelector('.add-new-expense-modal-wrapper').classList.remove('show');
                    document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transform = 'translateX(100%)';
                    document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transition = 'none';
                } else {
                    document.querySelector('.add-new-expense-modal-wrapper #msg').innerHTML = data;
                }
            });
        };
        document.querySelector('.add-expense-modal .add').onclick = settlement => {
            settlement.preventDefault();
            if (!document.querySelector('.add-expense-modal-wrapper form').checkValidity()) {
                document.querySelector('.add-expense-modal-wrapper form').reportValidity();
                return false;
            }
            if (!document.querySelector('.add-expense-modal .expenses-list-item.selected')) {
                document.querySelector('.add-expense-modal-wrapper #msg').innerHTML = 'Please select an expense!';
                return false;
            }
            document.querySelector('.add-expense-modal .add').disabled = true;
            let formData = new FormData(document.querySelector('.add-expense-modal-wrapper form'));
            formData.append('expense', 'add');
            formData.append('expense_name', document.querySelector('.add-expense-modal .expenses-list-item.selected').dataset.id);
            fetch('settlement.php?id=<?=$settlement['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
                if (!data.includes('error')) {
                    location.reload();
                } else {
                    document.querySelector('.add-expense-modal .add').disabled = false;
                    document.querySelector('.add-expense-modal-wrapper #msg').innerHTML = data;
                }
            })
                .catch(function(error) {
                    console.log(error);
                });
        };
        document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => {
            expense.onclick = settlement => {
                document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => expense.classList.remove('selected'));
                expense.classList.add('selected');
                if (expense.dataset.amount) {

                }
                if (expense.dataset.notes) {

                }
            };
        });
        document.querySelector('.expense_name').onkeyup = settlement => {
            // filter expenses
            const expenseName = settlement.currentTarget.value;
            const expenses = document.querySelectorAll('.expenses-list-item');
            expenses.forEach(expense => {
                const expenseNameElement = expense.querySelector('.expenses-list-item-name');
                if (expenseNameElement.textContent.toLowerCase().includes(expenseName.toLowerCase())) {
                    expense.classList.remove('hidden');
                } else {
                    expense.classList.add('hidden');
                }
            });
        };
    </script>
<?=template_admin_footer()?>