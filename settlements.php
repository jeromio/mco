<?php
include 'main.php';
if ($account['role'] != 'Admin') {
    exit('Invalid request!');
}
// Retrieve the GET request parameters (if specified)
$pagination_page = isset($_GET['pagination_page']) ? $_GET['pagination_page'] : 1;
$search = isset($_GET['search_query']) ? $_GET['search_query'] : '';
// Order by column
$order = isset($_GET['order']) && $_GET['order'] == 'DESC' ? 'DESC' : 'ASC';
// Add/remove columns to the whitelist array
$order_by_whitelist = ['id','event_id','edit_date','advance_sold','advance_rev','day_of_sold','day_of_rev','walk_up_sold','walk_up_rev','total_expenses','total_fees','promoter_fees','promoter_id'];
$order_by = isset($_GET['order_by']) && in_array($_GET['order_by'], $order_by_whitelist) ? $_GET['order_by'] : 'id';
// Number of results per pagination pagination_page
$results_per_pagination_page = 20;
// settlements array
$settlements = [];
// Declare query param variables
$param1 = ($pagination_page - 1) * $results_per_pagination_page;
$param2 = $results_per_pagination_page;
$param3 = '%' . $search . '%';
// SQL where clause
$where = '';
$where .= $search ? 'WHERE (g.name LIKE :search) ' : '';
// Retrieve the total number of settlements
$stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM ' . settlements_table . ' s ' . $where);
if ($search) $stmt->bindParam('search', $param3, PDO::PARAM_STR);
$stmt->execute();
$total_settlements = $stmt->fetchColumn();
// Prepare settlements query
$stmt = $pdo->prepare('SELECT s.*, e.title, p.name FROM ' . settlements_table . ' s LEFT JOIN ' . events_table .
    ' e ON e.id = s.event_id LEFT JOIN ' . promoter_table . ' p ON p.id = s.promoter_id GROUP BY s.id ' . $where .
    ' ORDER BY ' . $order_by . ' ' . $order . ' LIMIT :start_results,:num_results');
$stmt->bindParam('start_results', $param1, PDO::PARAM_INT);
$stmt->bindParam('num_results', $param2, PDO::PARAM_INT);
if ($search) $stmt->bindParam('search', $param3, PDO::PARAM_STR);
$stmt->execute();
// Retrieve query results
$settlements = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Delete settlement
if (isset($_GET['delete']) && $account['role'] == 'Admin') {
    // Delete the settlement
    $stmt = $pdo->prepare('DELETE FROM ' . settlements_table . ' WHERE id = ?');
    $stmt->execute([ $_GET['delete'] ]);
    header('Location: settlements.php?success_msg=3');
    exit;
}
// Handle success messages
if (isset($_GET['success_msg'])) {
    if ($_GET['success_msg'] == 1) {
        $success_msg = 'Settlement created successfully!';
    }
    if ($_GET['success_msg'] == 2) {
        $success_msg = 'Settlement updated successfully!';
    }
    if ($_GET['success_msg'] == 3) {
        $success_msg = 'Settlement deleted successfully!';
    }
    if ($_GET['success_msg'] == 4) {
        $success_msg = 'Settlement(s) imported successfully! ' . $_GET['imported'] . ' settlement(s) were imported.';
    }
}
if (isset($_GET['download_pdf'])) {
    // Fetch the specific settlement for the PDF
    $stmt = $pdo->prepare('SELECT s.*, e.title AS event_title, e.start_date_time AS event_date, p.name FROM ' . settlements_table .
        ' s LEFT JOIN ' . events_table . ' e ON e.id = s.event_id LEFT JOIN ' . promoter_table . ' p ON p.id = s.promoter_id WHERE s.id = ?');
    $stmt->execute([$_GET['download_pdf']]);
    $settlement = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($settlement) {
        require('../lib/fpdf/fpdf.php');

        // Custom PDF class to create a branded header and footer
        class PDF extends FPDF
        {
            // Page header
            function Header()
            {
                // Logo (optional, uncomment to use)
                // $this->Image('path/to/your/logo.png',10,6,30);
                $this->SetFont('Arial', 'B', 20);
                $this->SetFillColor(240, 240, 240); // Light grey background
                $this->Cell(0, 15, 'Settlement Report', 0, 1, 'C', true);
                $this->Ln(10);
            }

            // Page footer
            function Footer()
            {
                $this->SetY(-15); // Position at 1.5 cm from bottom
                $this->SetFont('Arial', 'I', 8);
                $this->SetTextColor(128);
                // Page number
                $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
            }

            // Styled table for financial data
            function FinancialTable($header, $data)
            {
                // Colors, line width and bold font for header
                $this->SetFillColor(52, 152, 219); // Blue background
                $this->SetTextColor(255);
                $this->SetDrawColor(189, 195, 199); // Light border color
                $this->SetLineWidth(.3);
                $this->SetFont('', 'B');

                // Header
                $w = array(60, 40, 40, 45); // Column widths
                for ($i = 0; $i < count($header); $i++) {
                    $this->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
                }
                $this->Ln();

                // Color and font restoration for data
                $this->SetFillColor(224, 235, 255);
                $this->SetTextColor(0);
                $this->SetFont('');

                // Data rows
                $fill = false;
                foreach ($data as $row) {
                    $this->Cell($w[0], 6, $row[0], 'LR', 0, 'L', $fill);
                    $this->Cell($w[1], 6, number_format($row[1]), 'LR', 0, 'R', $fill);
                    $this->Cell($w[2], 6, '$' . number_format($row[2], 2), 'LR', 0, 'R', $fill);
                    $this->Cell($w[3], 6, '$' . number_format($row[3], 2), 'LR', 0, 'R', $fill);
                    $this->Ln();
                    $fill = !$fill;
                }
                // Closing line
                //$this->Cell(array_sum($w), 0, '', 'T');
            }
        }

        // --- PDF GENERATION ---

        $pdf = new PDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', '', 12);

        // --- Event & Promoter Details ---
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, htmlspecialchars_decode($settlement['event_title']), 0, 1);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(95, 6, 'Promoter: ' . htmlspecialchars_decode($settlement['name']), 0, 0);
        $pdf->Cell(95, 6, 'Event Date: ' . date('F j, Y', strtotime($settlement['event_date'])), 0, 1, 'R');
        $pdf->Cell(95, 6, 'Settlement ID: ' . $settlement['id'], 0, 0);
        $pdf->Cell(95, 6, 'Report Date: ' . date('F j, Y'), 0, 1, 'R');
        $pdf->Ln(10);


        // --- Revenue Table ---
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 8, 'Revenue Summary', 0, 1);

        $revenue_header = array('Ticket Type', 'Tickets Sold', 'Price/Unit (Avg)', 'Gross Revenue');
        $total_sold = $settlement['advance_sold'] + $settlement['day_of_sold'] + $settlement['walk_up_sold'];
        $gross_revenue = $settlement['advance_rev'] + $settlement['day_of_rev'] + $settlement['walk_up_rev'];

        $revenue_data = array(
            array('Advance Sales', $settlement['advance_sold'], $settlement['advance_sold'] > 0 ? $settlement['advance_rev'] / $settlement['advance_sold'] : 0, $settlement['advance_rev']),
            array('Day Of Show', $settlement['day_of_sold'], $settlement['day_of_sold'] > 0 ? $settlement['day_of_rev'] / $settlement['day_of_sold'] : 0, $settlement['day_of_rev']),
            array('Walk Up Sales', $settlement['walk_up_sold'], $settlement['walk_up_sold'] > 0 ? $settlement['walk_up_rev'] / $settlement['walk_up_sold'] : 0, $settlement['walk_up_rev'])
        );
        $pdf->FinancialTable($revenue_header, $revenue_data);
        
        // --- Totals Row for Revenue ---
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(60, 8, 'TOTALS', 1, 0, 'C');
        $pdf->Cell(40, 8, number_format($total_sold), 1, 0, 'R');
        $pdf->Cell(40, 8, '', 1, 0, 'R'); // Empty cell for avg price
        $pdf->SetFillColor(232, 245, 233); // Light green background for total
        $pdf->Cell(45, 8, '$' . number_format($gross_revenue, 2), 1, 1, 'R', true);
        $pdf->Ln(12);


        // --- Expenses & Final Payout Summary ---
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 8, 'Final Calculation', 0, 1);
        $pdf->SetFont('Arial', '', 11);
        $pdf->SetFillColor(245, 245, 245);

        // Row Generation
        $total_deductions = $settlement['total_expenses'] + $settlement['total_fees'];
        $items = [
            ['Gross Revenue', number_format($gross_revenue, 2)],
            ['Total Expenses', number_format($settlement['total_expenses'], 2)],
            ['Total Fees', number_format($settlement['total_fees'], 2)],
        ];

        foreach ($items as $item) {
            $pdf->Cell(95, 8, $item[0], 'B', 0, 'L');
            $pdf->Cell(95, 8, '$' . $item[1], 'B', 1, 'R');
        }

        // Final Payout Row
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetFillColor(52, 152, 219); // Blue
        $pdf->SetTextColor(255);
        $pdf->Cell(95, 10, 'PROMOTER PAYOUT', 0, 0, 'L', true);
        $pdf->Cell(95, 10, '$' . number_format($settlement['promoter_fees'], 2), 0, 1, 'R', true);

        // --- Final Output ---
        $pdf->Output('D', 'Settlement-Report-' . $settlement['id'] . '.pdf');
        exit;

    } else {
        exit('Settlement not found!');
    }
}
// Create URL
$url = 'settlements.php?search_query=' . $search;
?>
<?=template_admin_header('Settlements', 'settlements', 'view')?>

<div class="content-title">
    <div class="title">
        <div class="icon">
            <svg width="18" height="18" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M64 80c-8.8 0-16 7.2-16 16l0 320c0 8.8 7.2 16 16 16l448 0c8.8 0 16-7.2 16-16l0-320c0-8.8-7.2-16-16-16L64 80zM0 96C0 60.7 28.7 32 64 32l448 0c35.3 0 64 28.7 64 64l0 320c0 35.3-28.7 64-64 64L64 480c-35.3 0-64-28.7-64-64L0 96zm96 64a32 32 0 1 1 64 0 32 32 0 1 1 -64 0zm104 0c0-13.3 10.7-24 24-24l224 0c13.3 0 24 10.7 24 24s-10.7 24-24 24l-224 0c-13.3 0-24-10.7-24-24zm0 96c0-13.3 10.7-24 24-24l224 0c13.3 0 24 10.7 24 24s-10.7 24-24 24l-224 0c-13.3 0-24-10.7-24-24zm0 96c0-13.3 10.7-24 24-24l224 0c13.3 0 24 10.7 24 24s-10.7 24-24 24l-224 0c-13.3 0-24-10.7-24-24zm-72-64a32 32 0 1 1 0-64 32 32 0 1 1 0 64zM96 352a32 32 0 1 1 64 0 32 32 0 1 1 -64 0z"/></svg>
        </div>
        <div class="txt">
            <h2>Settlements</h2>
            <p>View, edit, and create settlements.</p>
        </div>
    </div>
</div>

<?php if (isset($success_msg)): ?>
<div class="msg success">
    <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM369 209L241 337c-9.4 9.4-24.6 9.4-33.9 0l-64-64c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l47 47L335 175c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9z"/></svg>
    <p><?=$success_msg?></p>
    <svg class="close" width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/></svg>
</div>
<?php endif; ?>

<div class="content-header responsive-flex-column pad-top-5">
    <a href="settlement.php" class="btn">
        <svg class="icon-left" width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M256 80c0-17.7-14.3-32-32-32s-32 14.3-32 32V224H48c-17.7 0-32 14.3-32 32s14.3 32 32 32H192V432c0 17.7 14.3 32 32 32s32-14.3 32-32V288H400c17.7 0 32-14.3 32-32s-14.3-32-32-32H256V80z"/></svg>
        Create Settlement
    </a>
    <form action="" method="get">
        <input type="hidden" name="page" value="settlements">
        <div class="search">
            <label for="search_query">
                <input id="search_query" type="text" name="search_query" placeholder="Search settlement..." value="<?=htmlspecialchars($search, ENT_QUOTES)?>" class="responsive-width-100">
                <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z"/></svg>
            </label>
        </div>
    </form>
</div>

<div class="filter-list">
    <?php if ($search != ''): ?>
    <div class="filter">
        <a href="<?=remove_url_param($url, 'search_query')?>"><svg width="12" height="12" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free --><path d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"/></svg></a>
        Search : <?=htmlspecialchars($search, ENT_QUOTES)?>
    </div>
    <?php endif; ?>   
</div>

<div class="content-block">
    <div class="table">
        <table>
            <thead>
                <tr>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=id'?>">#<?=$order_by=='id' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=title'?>">Event<?=$order_by=='title' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=name'?>">Promoter<?=$order_by=='name' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=advance_sold'?>">Advance Sold<?=$order_by=='advance_sold' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=advance_rev'?>">Advance Revenue<?=$order_by=='advance_rev' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=day_of_sold'?>">Day of Sold<?=$order_by=='day_of_sold' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=day_of_rev'?>">Day of Revenue<?=$order_by=='day_of_rev' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=walk_up_sold'?>">Walk up Sold<?=$order_by=='walk_up_sold' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=walk_up_rev'?>">Walk up Revenue<?=$order_by=='walk_up_rev' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=total_expenses'?>">Total Expenses<?=$order_by=='total_expenses' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=total_fees'?>">Total Fees<?=$order_by=='total_fees' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td><a href="<?=$url . '&order=' . ($order=='ASC'?'DESC':'ASC') . '&order_by=promoter_fees'?>">Promoter Fees<?=$order_by=='promoter_fees' ? $table_icons[strtolower($order)] : ''?></a></td>
                    <td class="align-center">Action</td>
                </tr>
            </thead>
            <tbody>
                <?php if (!$settlements): ?>
                <tr>
                    <td colspan="20" class="no-results">There are no settlements.</td>
                </tr>
                <?php endif; ?>
                <?php foreach ($settlements as $settlement): ?>
                <tr>
                    <td><?=$settlement['id']?></td>
                    <td><?=htmlspecialchars($settlement['title'], ENT_QUOTES)?></td>
                    <td><?=htmlspecialchars($settlement['name'], ENT_QUOTES)?></td>
                    <td><?=number_format($settlement['advance_sold'])?></td>
                    <td>$<?=number_format($settlement['advance_rev'], 2)?></td>
                    <td><?=number_format($settlement['day_of_sold'])?></td>
                    <td>$<?=number_format($settlement['day_of_rev'], 2)?></td>
                    <td><?=number_format($settlement['walk_up_sold'])?></td>
                    <td>$<?=number_format($settlement['walk_up_rev'], 2)?></td>
                    <td>$<?=number_format($settlement['total_expenses'], 2)?></td>
                    <td>$<?=number_format($settlement['total_fees'], 2)?></td>
                    <td>$<?=number_format($settlement['promoter_fees'], 2)?></td>
                    <td class="actions">
                        <?php if ($account['role'] == 'Admin'): ?>
                        <div class="table-dropdown">
                            <svg width="20" height="20" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M8 256a56 56 0 1 1 112 0A56 56 0 1 1 8 256zm160 0a56 56 0 1 1 112 0 56 56 0 1 1 -112 0zm216-56a56 56 0 1 1 0 112 56 56 0 1 1 0-112z"/></svg>
                            <div class="table-dropdown-items">
                                <a href="settlement.php?id=<?=$settlement['id']?>">
                                    <span class="icon">
                                        <svg width="12" height="12" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M471.6 21.7c-21.9-21.9-57.3-21.9-79.2 0L362.3 51.7l97.9 97.9 30.1-30.1c21.9-21.9 21.9-57.3 0-79.2L471.6 21.7zm-299.2 220c-6.1 6.1-10.8 13.6-13.5 21.9l-29.6 88.8c-2.9 8.6-.6 18.1 5.8 24.6s15.9 8.7 24.6 5.8l88.8-29.6c8.2-2.7 15.7-7.4 21.9-13.5L437.7 172.3 339.7 74.3 172.4 241.7zM96 64C43 64 0 107 0 160V416c0 53 43 96 96 96H352c53 0 96-43 96-96V320c0-17.7-14.3-32-32-32s-32 14.3-32 32v96c0 17.7-14.3 32-32 32H96c-17.7 0-32-14.3-32-32V160c0-17.7 14.3-32 32-32h96c17.7 0 32-14.3 32-32s-14.3-32-32-32H96z"/></svg>
                                    </span>
                                    Edit
                                </a>
                                <a class="red" href="settlements.php?delete=<?=$settlement['id']?>" onclick="return confirm('Are you sure you want to delete this settlement?')">
                                    <span class="icon">
                                        <svg width="12" height="12" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M135.2 17.7L128 32H32C14.3 32 0 46.3 0 64S14.3 96 32 96H416c17.7 0 32-14.3 32-32s-14.3-32-32-32H320l-7.2-14.3C307.4 6.8 296.3 0 284.2 0H163.8c-12.1 0-23.2 6.8-28.6 17.7zM416 128H32L53.2 467c1.6 25.3 22.6 45 47.9 45H346.9c25.3 0 46.3-19.7 47.9-45L416 128z"/></svg>
                                    </span>    
                                    Delete
                                </a>
                                <a href="settlements.php?download_pdf=<?=$settlement['id']?>">
                                    <span class="icon">
                                        <svg width="12" height="12" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"/></svg>
                                    </span>
                                    Download PDF
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="pagination">
    <?php if ($pagination_page > 1): ?>
    <a href="<?=$url?>&pagination_page=<?=$pagination_page-1?>&order=<?=$order?>&order_by=<?=$order_by?>">Prev</a>
    <?php endif; ?>
    <span>Page <?=$pagination_page?> of <?=ceil($total_settlements / $results_per_pagination_page) == 0 ? 1 : ceil($total_settlements / $results_per_pagination_page)?></span>
    <?php if ($pagination_page * $results_per_pagination_page < $total_settlements): ?>
    <a href="<?=$url?>&pagination_page=<?=$pagination_page+1?>&order=<?=$order?>&order_by=<?=$order_by?>">Next</a>
    <?php endif; ?>
</div>

<?=template_admin_footer()?>