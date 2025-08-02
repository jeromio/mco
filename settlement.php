<?php
include 'main.php';
if(isset($_GET['success_message'])) {
    echo $_GET['success_message'];
    exit;
}
if(isset($_POST['Submit'])){
    if( $_POST['Submit'] == 'Save'){
        $total_revenue = isset($_POST['walk_up_sold']) ? $_POST['walk_up_sold'] : 0;
        $total_revenue *= isset($_POST['walk_up_price']) ? $_POST['walk_up_price'] : 0;
        $total_revenue += isset($_POST['total_revenue']) ? $_POST['total_revenue'] : 0;
        $promoter_fee = isset($_POST['promoter_fee']) ? $_POST['promoter_fee'] : 0;
        $total_expenses = isset($_POST['total_expenses']) ? $_POST['total_expenses'] : 0;
    }
}

// Add new expense to database
if ( isset($_POST['expense']) || isset($_POST['expense2']) ) {
    //TODO This gets called twice sometimes bc random bullshit
    if ( $_POST['expense2'] == 'add' ) {
        //insert new expense type
        //TODO: Check for dupes
        $stmt = $pdo->prepare('INSERT INTO ' . expense_types_table . ' (name) VALUES (?)');
        $stmt->execute([$_POST['expense_name']]);
        $type_id = $pdo->lastInsertId();
    } else {
        //new expense, existing type
        $type_id = $_POST['expense_name'];
    }
    //TODO type_id is getting set to expense id
    if($type_id > 0) {
        $stmt = $pdo->prepare('INSERT INTO ' . expenses_table . ' (`settlement_id`, `amount`, `type_id`, `notes`) VALUES (?, ?, ?, ?)');
        $stmt->execute([$_GET['id'], $_POST['amount'], $type_id, $_POST['notes']]);
        // get last insert id
        $expense_id = $pdo->lastInsertId();
        echo $expense_id;
    } else {
        echo "Error: No expense type was provided.";
    }
    //header('Location: settlement.php?success_msg=3');
    exit();
}
$event_id = isset($_GET['event_id']) ? $_GET['event_id'] : 0;
// get all events
$maxtime = date('Y-m-d H:i:s', strtotime('+200 minutes'));
$events = $pdo->query('SELECT * FROM ' . events_table . ' where start_date_time <= "' . $maxtime . '" ORDER BY start_date_time DESC')->fetchAll(PDO::FETCH_ASSOC);
// get all promoters
$promoters = $pdo->query('SELECT * FROM ' . promoter_table . ' ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
//tickets:
$stmt = $pdo->prepare('SELECT * FROM ' . tickets_table . ' WHERE event_id = ?');
$stmt->execute([$event_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($tickets as $ticket) {
    $total_revenue+=$ticket['quantity_sold'] * $ticket['price'];
    $total_count+=$ticket['quantity_sold'];
}
//get all expense types
$expense_types = $pdo->query('SELECT * FROM ' . expense_types_table . ' ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
// Check if the settlement ID param exists
if ($event_id) {
    // Retrieve the settlement from the database
    $stmt = $pdo->prepare('SELECT * FROM ' . settlement_table . ' WHERE event_id = ?');
    if($stmt->execute([ $_GET['event_id'] ]) ) {
        $ret = $stmt->fetch(PDO::FETCH_ASSOC);
        $settlement = $ret ? $ret : $settlement;
    }
    // Get list of expenses from database
    if($settlement['id']) {
        $stmt = $pdo->prepare('SELECT 
            e.*, et.name from ' . expenses_table .
            ' e inner join ' . expense_types_table . ' et on e.type_id = et.id ' .
            'WHERE e.settlement_id = ?');
        try {
            $stmt->execute([$settlement['id']]);
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        //no settlement yet, need to create one
        if($event_id) {
            $event_title = $events[$event_id]['title'];
            // Default settlement values
            $settlement = [
                'event_id' => isset($_GET['event_id']) ? $_GET['event_id'] : 0,//todo bc if this is not set, that's bad
                'type_id' => isset($_GET['type_id']) ? $_GET['type_id'] : 1,
                'promoter_id' => isset($_GET['promoter_id']) ? $_GET['promoter_id'] : '',
                'edit_date' => date('Y-m-d\TH:i'),
                'revenue' => 0,
                'total_expenses' => 0,
                'title' => $event_title . ' ' . date('d-M-Y'),
                'promoter_fees' => 0,
                'total_fees' => 0,
                'payout' => 0
            ];
            $expenses = [];
            $marks = str_repeat('?,', count($settlement) - 1) . '?';
            $stmt = $pdo->prepare('INSERT INTO ' . settlement_table . '(' . rtrim(implode(',', array_keys($settlement)), ',')
                . ') VALUES (' . $marks . ')');
            $stmt->execute([implode(',', array_values($settlement))]);
            $settlement['id'] = $pdo->lastInsertId();
        } else {
            //TODO Error handling
        }
    }
    //TODO ID param exists, edit an existing settlement
    $page = 'Edit';
    if (isset($_POST['submit'])) {
        $update = 'UPDATE ' . settlement_table . ' Set ';
        foreach ($settlement as $key => $value) {
            $update .= $key . ' = ?, ';
        }
        $update +=    ' WHERE id = ?';
        $vals = array_values($settlement);
        $vals[] = $_GET['id'];
        $stmt->execute([

        ]);
        header('Location: settlements.php?success_msg=2');
        exit;
    }
    if (isset($_POST['delete'])) {
        // Redirect and delete settlement
        header('Location: settlement.php?delete=' . $_GET['id']);
        exit;
    }
} else {
    // Save settlement
    //convert data entered into storable stuffs
    $page = 'Create';
    $event_id = isset($_GET['event_id']) ? $_GET['event_id'] : ''; ;
    $edit_date = date('Y-m-d\TH:i');

    // Fees calc, based on actual ticket fees? For a certain kinda internal settlement, mebbe
    // "Promoter_Fee" here is really the bonus. That should be something like a fee, either percent or fixed, but only for settlement
    // keep this in the same table then? So have a table called mco_promoter.fee_id. But there's different fees for different tickets
    // eg, VIP for AMA is 1/2 the fixed fee, but normal shows are 10% of the price.
    if (isset($_POST['submit'])) {
        $stmt = $pdo->prepare('INSERT INTO ' . settlement_table . '(event_id, promoter_id, edit_date, 
        title, revenue, total_expenses, promoter_fees, total_fees ) 
        VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([ 
            $_POST['event_id'],
            $_POST['promoter_id'],
            $_POST['edit_date'],
            $_POST['title'],
            $total_revenue,
            $total_expenses,
            $_POST['promoter_fees'],
            $_POST['total_fees']
        ]);
        //header('Location: settlements.php?success_msg=1');
        exit;
    }
}
?>
<?=template_admin_header($page . ' Settlement', 'settlement', 'manage')?>
  <form method="post" action="settlement.php?id=<?=$settlement['id']?>" enctype="multipart/form-data">
    <div class="content-title responsive-flex-wrap responsive-pad-bot-3">
        <h2 class="responsive-width-100"><?=$page?> Settlement</h2>
        <a href="settlements.php" class="btn alt mar-right-2">Cancel</a>
        <?php if ($page == 'Edit'): ?>
        <input type="submit" name="delete" value="Delete" class="btn red mar-right-2" onclick="return confirm('Are you sure you want to delete this settlement?')">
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
    <div class="settlement">
        <div class="form responsive-width-100">
            <input type="hidden" name="settlement_id" value="<?=$settlement['id']?>">
            <label for="event_id"><span class="required">*</span> Event</label>
            <select id="event_id" name="event_id" required>
                <option value="">Select Event</option>
                <?php foreach ($events as $event): ?>
                <option value="<?=$event['id']?>" <?=$event['id'] == $settlement['event_id'] ? 'selected' : ''?>>[<?=$event['id']?>] <?=$event['title']?></option>
                <?php endforeach; ?>
            </select>

            <label for="promoter_id">Promoter</label>
            <select id="promoter_id" name="promoter_id">
                <option value="">Select Promoter</option>
                <?php foreach ($promoters as $promoter): ?>
                <option value="<?=$promoter['id']?>" <?=$promoter['id'] == $settlement['promoter_id'] ? 'selected' : ''?>>[<?=$promoter['id']?>] <?=$promoter['name']?></option>
                <?php endforeach; ?>
            </select>
            <table id="settlement-tickets" >
<!-- list out all the known ticket sales -->
                <TR><TH>Ticket</th><th>Quantity</th><th>Revenue</th></Tr>
            <?php $total_revenue = 0;
            foreach($tickets as $ticket) {
                $ticket_revenue = $ticket['quantity_sold'] * $ticket['price'];
                $total_revenue += $ticket_revenue;
                $total_count += $ticket['quantity_sold'];?>
                <TR><TD><?=$ticket['name']?></TD><td><?=$ticket['quantity_sold']?></td><td>$<?=$ticket_revenue?></td></TR>
            <?php }; ?>
                <tr><td>Totals:</td><td><?=$total_count?></td><td>$<?=$total_revenue?></td></tr>
            </table>
            <input type="hidden" name="total_revenue" value="<?=$total_revenue?>">
<!-- fancy ui for entering expenses as name=>value -->
            <div class="expenses-wrapper">
                <h2>Expenses</h2>
                <div class="expenses">
                    <div class="expenses-list">
                        <?php $total_expenses = 0;
                        foreach ($expenses as $e): ?>
                            <?php if (!$e['settlement_id']) continue; ?>
                            <div class="expenses-list-item" data-id="<?=$e['id']?>">
                                <div class="expenses-list-item-actions">
                                    <span data-id="<?=$e['id']?>" class="delete-expense" id="delete-expense" title="Delete expense" >
                                        <svg width="18" height="18" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,6.41L17.59,5L12,10.59L6.41,5L5,6.41L10.59,12L5,17.59L6.41,19L12,13.41L17.59,19L19,17.59L13.41,12L19,6.41Z" /></svg>
                                    </span>
                                </div>
                                <div class="expenses-list-item-name">
                                    <?=htmlspecialchars($e['name'], ENT_QUOTES)?>
                                </div>
                                <div class="expenses-list-item-notes"><?=htmlspecialchars($e['notes'], ENT_QUOTES)?></div>
                                <div class="expenses-list-item-amount"><?=($e['amount'])?></div>
                            </div>
                        <?php
                            $total_expenses += $e['amount'];
                        endforeach; ?>
                    </div>
                </div>
                <a href="#" class="add-expense-btn">Add Expense</a>
            </div>
            <input type="hidden" name="total_expenses" value="<?=$total_expenses?>">
<!-- end expenses -->
            <label for="walk_up_sold">Walk-up Sold</label>
            <input id="walk_up_sold" type="number" name="walk_up_sold" placeholder="walkups" value="<?=htmlspecialchars($settlement['walk_up_sold'], ENT_QUOTES)?>" step="1">

            <label for="walk_up_price">Walk-up Price</label>
            <input id="walk_up_price" type="number" name="walk_up_price" placeholder="door price" value="<?=htmlspecialchars($settlement['walk_up_price'], ENT_QUOTES)?>" step="0.01">

            <label for="promoter_fees">Promoter Fees</label>
            <input id="promoter_fees" type="number" name="promoter_fees" placeholder="Promoter Fees" value="<?=htmlspecialchars($settlement['promoter_fees'], ENT_QUOTES)?>" step="0.01">

            <label for="edit_date"><span class="required">*</span>  Date</label>
            <input id="edit_date" type="datetime-local" name="edit_date" value="<?=htmlspecialchars($settlement['edit_date'], ENT_QUOTES)?>" required>

        </div>
    </div>
  </form>
    <div class="add-expense-modal-wrapper">
        <div class="add-expense-modal">
            <div class="add-expense tab active">
                <h2>Add expense</h2>
                <form method="post" enctype="multipart/form-data">
                    <div class="expense-select">
                        <input type="text" id="expense_name" name="expense_name" class="expense_name" placeholder="Search expense">
                        <a href="#" class="add-new-expense" title="Add New expense"><svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z" /></svg></a>
                    </div>
                    <div class="expenses">
                        <?php foreach ($expense_types as $e): //TODO add input boxes for notes and value ?>
                            <div class="expenses-list-item" data-id="<?=$e['id']?>">
                                <div class="expenses-list-item-name"><?=htmlspecialchars($e['name'], ENT_QUOTES)?></div>
                            </div>
                        <?php endforeach; ?>
                    </div><BR>
                    <div class="mar-bot-3 expense-select">
                        <input type="number" id="amount" name="amount" placeholder="amount"></input>
                    </div>

                    <div class="mar-bot-3 expense-select">
                        <input type="text" id="notes" name="notes" placeholder="notes"></input>
                    </div>
                </form>

                <div id="msg"></div>

            </div>
            <div class="add-event-buttons">
                <button type="submit" class="btn add">Add Expense</button>
                <button type="button" class="btn alt cancel">Cancel</button>
            </div>
        </div>
    </div>

    <div class="add-new-expense-modal-wrapper">
        <div class="add-new-expense-modal">
            <div class="add-new-expense tab active">
                <h2>Add New Expense</h2>
                <form method="post" enctype="multipart/form-data">
                    <div class="expenses">
                        <input type="text" id="name" name="name" placeholder="Name" required>
                    </div><BR>
                    <div class="mar-bot-3 expense-select">
                        <input type="number" id="amount" name="amount" placeholder="amount"></input>
                    </div>

                    <div class="mar-bot-3 expense-select">
                        <input type="text" id="notes" name="notes" placeholder="notes"></input>
                    </div>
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
    document.querySelector('.add-expense-btn').onclick = settlement => {
        settlement.preventDefault();
        document.querySelector('.add-expense-modal-wrapper form').reset();
        document.querySelector('.add-expense-modal-wrapper').getBoundingClientRect();
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').getBoundingClientRect();
        document.querySelector('.add-expense-modal-wrapper').classList.add('show');
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').getBoundingClientRect();
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(100%)';
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transition = 'transform .3s ease';
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(0%)';
    };
    document.querySelectorAll('.expenses-list .expenses-list-item-actions ').forEach(function(delete-expense) {//TODO
        delete-expense.addEventListener('click', function(e) {
            e.preventDefault();
            //ask if this is ok
            if(confirm('Are you sure you want to delete this expense?')) {
                let deleteData = {delete_expense: document.querySelector('.expenses-list .expenses-list-item-actions .delete-expense').data.id};
                fetch('delete.php?delete_expense', { cache: 'no-store', method: 'POST', body: deleteData }).then(response => response.text()).then(data => {
                    //now remove that element somehow
                });
            } else {
                return false;
            }
        }
    }
    document.querySelector('.add-expense-modal-wrapper .cancel').onclick = settlement => {
        settlement.preventDefault();
        document.querySelector('.add-expense-modal-wrapper').classList.remove('show');
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transform = 'translateX(100%)';
        document.querySelector('.add-expense-modal-wrapper .add-expense-modal').style.transition = 'none';
    };
    document.querySelector('.add-new-expense-modal .add').onclick = settlement => {
        settlement.preventDefault();
        if (!document.querySelector('.add-new-expense-modal-wrapper form').checkValidity()) {
            document.querySelector('.add-new-expense-modal-wrapper form').reportValidity();
            return false;
        }
        document.querySelector('.add-new-expense-modal .add').disabled = true;
        let formData = new FormData(document.querySelector('.add-new-expense-modal-wrapper form'));
        formData.append('expense2', 'add');
        fetch('settlement.php?id=<?=$settlement['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
            document.querySelector('.add-new-expense-modal .add').disabled = false;
            if (!data.includes('error')) {
                document.querySelectorAll('.add-expense-modal .expenses-list-item').forEach(expense => expense.classList.remove('selected'));
                document.querySelector('.add-expense-modal .expenses').insertAdjacentHTML('beforeend',
                    `<div class="expenses-list-item selected" data-id="${data}">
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
                //location.reload();
            } else {
                document.querySelector('.add-new-expense-modal-wrapper #msg').innerHTML = data;
            }
        });
    };
    document.querySelector('.add-expense-modal .add').onclick = settlement => {
        settlement.preventDefault();
        let formData = new FormData(document.querySelector('.add-expense-modal-wrapper form'));
        if (!document.querySelector('.add-expense-modal-wrapper form').checkValidity()) {
            document.querySelector('.add-expense-modal-wrapper form').reportValidity();
            return false;
        }
        if (!document.querySelector('.add-expense-modal .expenses-list-item.selected')) {
            //document.querySelector('.add-expense-modal-wrapper #msg').innerHTML = 'Please select an expense!';
            if(confirm('Are you sure you want to add a new expense type?')) {
                //apparently don't hafta do anything here?
                formData.append('expense2', 'add');
            } else {
                return false;
            }
        }
        const expenses = document.querySelectorAll('.expenses-list-item');
        expenses.forEach(expense => {
            const expenseNameElement = expense.querySelector('.expenses-list-item-name');
            expense.classList.remove('hidden');
        });
        document.querySelector('.add-expense-modal .add').disabled = true;
        formData.append('expense', 'add');
        if(document.querySelector('.add-expense-modal .expenses-list-item.selected')) {
            formData.append('expense_name', document.querySelector('.add-expense-modal .expenses-list-item.selected').dataset.id);
        }
        fetch('settlement.php?id=<?=$settlement['id']?>', { cache: 'no-store', method: 'POST', body: formData }).then(response => response.text()).then(data => {
            document.querySelector('.add-expense-modal .add').disabled = false;
            if (!data.includes('error')) {
                //avoid thislocation.reload();
                let newExpenseItem = document.querySelector('div.expenses div.expenses-list').lastElementChild.clone(true, true);
                //edit newExpenseItem with data for new expense item:

            } else {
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
    document.querySelector('.add-new-expense').onclick = settlement => {
        settlement.preventDefault();
        document.querySelector('.add-new-expense-modal-wrapper').getBoundingClientRect();
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').getBoundingClientRect();
        document.querySelector('.add-new-expense-modal-wrapper').classList.add('show');
        try {
            document.querySelector('.add-new-expense-modal-wrapper .name').value
                = document.querySelector('.add-expense-modal-wrapper #expense_name').value;
        } catch (e) {
            console.error(e);
        }
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').getBoundingClientRect();
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transform = 'translateX(100%)';
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transition = 'transform .3s ease';
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transform = 'translateX(0%)';
    };
    document.querySelector('.add-new-expense-modal-wrapper .cancel').onclick = event => {
        event.preventDefault();
        document.querySelector('.add-new-expense-modal-wrapper').classList.remove('show');
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transform = 'translateX(100%)';
        document.querySelector('.add-new-expense-modal-wrapper .add-new-expense-modal').style.transition = 'none';
    };
</script>
<?=template_admin_footer()?>