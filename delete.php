<?php
include 'main.php';
// delete expense from settlement
if( isset($_GET['delete_expense'])) {
    $expense_id = isset($_GET['id']) ? $_GET['id'] : 0;
    if($expense_id > 0){
        //check if this as a one-off expense type and kill it off if so
        $q = 'SELECT * FROM ' . expenses_table . ' e INNER JOIN ' . expense_types_table . ' et on e.type_id = et.id WHERE e.id = ?';
        $stmt = $pdo->prepare($q);
        $stmt->execute([$expense_id]);
        $expense_of_same_type = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if( 1 == count($expense_of_same_type) ){
            //this is the only one
            $q = 'DELETE FROM ' . expense_types_table . ' WHERE id = ?';
            $stmt = $pdo->prepare($q);
            $stmt->execute([$expense_of_same_type[0]['type_id']]);
        }
        $q = 'DELETE FROM ' . expenses_table . ' WHERE id = '.$expense_id;
        $stmt = $pdo->prepare($q);
        $stmt->execute();
    } else {
        //error
        echo "Error: No expense_id was provided for deletion.";
    }
    //header('Location: settlement.php?success_msg=2');
    //echo 0;

}
?>