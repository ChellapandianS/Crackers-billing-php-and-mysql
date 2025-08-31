<?php

$servername = "localhost:3306";
$dbname = "crackersbilling";
$username = "root";
$password = "";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$search = '';
$from_date = '';
$to_date = '';
$limit = 10; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search = isset($_POST['search']) ? $_POST['search'] : '';
    $from_date = isset($_POST['from_date']) ? $_POST['from_date'] : '';
    $to_date = isset($_POST['to_date']) ? $_POST['to_date'] : '';
}

$sql = "
    SELECT 
        i.invoice_id,
        i.customer_name,
        i.customer_address,
        i.invoice_date,
        i.subtotal,
        i.gst,
        i.total_amount,
        i.discount_percentage,
        GROUP_CONCAT(CONCAT_WS(' ', it.product_name, '(Size:', it.product_size, ', Qty:', it.quantity, ')') SEPARATOR '<br>') AS product_details
    FROM invoices i
    LEFT JOIN invoice_items it ON i.invoice_id = it.invoice_id
";

$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " WHERE i.customer_name LIKE ? OR it.product_name LIKE ?";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam; 
    $params[] = $searchParam;
    $types .= 'ss';
}

if (!empty($from_date) && !empty($to_date)) {
    $sql .= (empty($search) ? " WHERE " : " AND ") . "i.invoice_date BETWEEN ? AND ?";
    $params[] = $from_date; 
    $params[] = $to_date;   
    $types .= 'ss'; 
}

$sql .= " GROUP BY i.invoice_id ORDER BY i.invoice_id DESC LIMIT ? OFFSET ?";
$params[] = $limit;  
$params[] = $offset; 
$types .= 'ii'; 

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
}

if (!empty($params)) {
    $bindParams = []; 
    foreach ($params as $key => $param) {
        $bindParams[$key] = &$params[$key]; 
    }
    array_unshift($bindParams, $types); 
    call_user_func_array([$stmt, 'bind_param'], $bindParams); 
}

$stmt->execute();
$result = $stmt->get_result();

if ($stmt) {
    $stmt->close();
}

$count_sql = "SELECT COUNT(DISTINCT i.invoice_id) AS total FROM invoices i LEFT JOIN invoice_items it ON i.invoice_id = it.invoice_id";
if (!empty($search)) {
    $count_sql .= " WHERE i.customer_name LIKE ? OR it.product_name LIKE ?";
}

$count_stmt = $conn->prepare($count_sql);
if ($count_stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
}

$searchTerm = '%' . $search . '%'; 

if (!empty($search)) {
    $count_stmt->bind_param('ss', $searchTerm, $searchTerm); 
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

$image_stmt = $conn->prepare("SELECT profile_image FROM login WHERE id = ?");
$userId = 1;
$image_stmt->bind_param('i', $userId);
$image_stmt->execute();
$image_stmt->bind_result($profileImage);
$image_stmt->fetch();
$image_stmt->close(); 

if (!empty($profileImage)) {
    $profileImage = $profileImage;
} else {
    $profileImage = 'default.jpg';
}
if (isset($_POST['download_pdf'])) {
    require('fpdf186/fpdf.php');

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(190, 10, 'Invoice Report', 0, 1, 'C'); 

    

    $pdf->Ln();
    $pdf->SetFont('Arial', 'B', 10);

    $widths = [
        'invoice_id' => 20,
        'customer_name' => 30,
        'invoice_date' => 30,
        'products' => 50,
        'subtotal' => 20,
        'gst' => 20,
        'total_amount' => 20
    ];



   $pdf->Cell($widths['invoice_id'], 10, 'Invoice ID', 1);
    $pdf->Cell($widths['customer_name'], 10, 'Customer Name', 1);
    $pdf->Cell($widths['invoice_date'], 10, 'Date', 1);
    $pdf->Cell($widths['products'], 10, 'Products', 1);
    $pdf->Cell($widths['subtotal'], 10, 'Subtotal', 1);
    $pdf->Cell($widths['gst'], 10, 'GST', 1);
    $pdf->Cell($widths['total_amount'], 10, 'Total', 1);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 10);
    


    $query = "
        SELECT 
            i.invoice_id, i.customer_name, i.invoice_date, i.subtotal, i.gst, i.total_amount, 
            GROUP_CONCAT(CONCAT_WS(' ', it.product_name, '(Size:', it.product_size, ', Qty:', it.quantity, ')') SEPARATOR '\n') AS product_details
        FROM invoices i
        LEFT JOIN invoice_items it ON i.invoice_id = it.invoice_id
    ";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " WHERE i.customer_name LIKE ? OR it.product_name LIKE ?";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam; 
    $params[] = $searchParam;
    $types .= 'ss';
}

if (!empty($from_date) && !empty($to_date)) {
    
    if (!empty($search)) {
        $query .= " AND i.invoice_date BETWEEN ? AND ?";
    } else {
        $query .= " WHERE i.invoice_date BETWEEN ? AND ?";
    }
    $params[] = $from_date; 
    $params[] = $to_date;   
    $types .= 'ss'; 
}

$query .= " GROUP BY i.invoice_id ORDER BY i.invoice_id DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $bindParams = [];
    foreach ($params as $key => $param) {
        $bindParams[$key] = &$params[$key];
    }
    array_unshift($bindParams, $types);
    call_user_func_array([$stmt, 'bind_param'], $bindParams);
}
$stmt->execute();
$result = $stmt->get_result();






while ($row = $result->fetch_assoc()) {
    
    $lineHeight = 8; 
    $cellWidth = $widths['products'];


    $lineCount = ceil($pdf->GetStringWidth($row['product_details']) / $cellWidth);
    $cellHeight = max($lineCount, 1) * $lineHeight; 

        
    $pdf->Cell($widths['invoice_id'], $cellHeight, $row['invoice_id'], 1);
    $pdf->Cell($widths['customer_name'], $cellHeight, $row['customer_name'], 1);
    $pdf->Cell($widths['invoice_date'], $cellHeight, date("d/m/Y", strtotime($row['invoice_date'])), 1);


    $x = $pdf->GetX(); 
    $y = $pdf->GetY(); 


    $pdf->MultiCell($cellWidth, $lineHeight, $row['product_details'], 1);
    
    
    $multiCellHeight = $pdf->GetY() - $y; 

    
    $pdf->SetXY($x + $cellWidth, $y); 
    $pdf->Cell($widths['subtotal'], $multiCellHeight, 'Rs.' . number_format($row['subtotal'], 2), 1);
    $pdf->Cell($widths['gst'], $multiCellHeight, 'Rs.' . number_format($row['gst'], 2), 1);
    $pdf->Cell($widths['total_amount'], $multiCellHeight, 'Rs.' . number_format($row['total_amount'], 2), 1);

    
    $pdf->Ln(max($cellHeight, $multiCellHeight)); 
}


$pdf->Output('D', 'Invoice_Report_' . date('Ymd') . '.pdf');
exit; 
}
$count_stmt->close();
$conn->close(); 
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="Assets/images/logo.png" type="image/jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-faf9d9675135708740834769d559d90807309968716651d9e756d33277107337" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Crackers Billing</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    
   
    <style>
        .action-icons {
            display: flex;
            justify-content: center;
        }
        .action-icons a {
            margin: 0 5px; 
        }
        .pagination {
            justify-content: center;
        }
         
        tr:hover {
    background-color: #f1f1f1; 
}
   
   
    </style>
</head>
<body>
<?php include 'sidenav.php'; ?>

    <div class="container mt-5">
        <h1>Invoice Summary</h1>


        <form method="POST" class="mb-4">
    <div class="form-row">
        <div class="col">
            <input type="text" name="search" id="search" class="form-control" placeholder="Search by customer name or product" value="<?php echo htmlspecialchars($search); ?>">
            <div id="suggestions" style="border: 1px solid #ccc; display: none; position: absolute; background: white; z-index: 1000;"></div>
        </div>
        <div class="col">
            <input type="text" id="from_date" name="from_date" class="form-control" placeholder="From Date" value="<?php echo htmlspecialchars($from_date); ?>">
        </div>
        <div class="col">
            <input type="text" id="to_date" name="to_date" class="form-control" placeholder="To Date" value="<?php echo htmlspecialchars($to_date); ?>">
        </div>
        <div class="col">
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
        <div class="col">
    <button type="submit" name="download_pdf" class="fa fa-file-pdf-o" style="font-size:28px; color:red">⤓</button>
    <a href="export_excel.php?search=<?php echo urlencode($search); ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" class="fa fa-file-excel" style="font-size:28px; color:green" title="Export to Excel"> ⤓</a>
</div>

    </div>
</form>


      
        <table class="table table-bordered">
            
                <thead>
    <tr>
        <th>Invoice ID</th>
        <th>Customer Name</th>
        <th>Customer Address</th>
        <th>Invoice Date</th>
        <th>Product Details</th>
        <th>Subtotal</th>
        <th>GST</th>
        <th>Discount Percentage</th>
        <th>Total Amount</th>
        <th>Action</th>
    </tr>
</thead>

<tbody>
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['invoice_id']; ?></td>
                <td><?php echo $row['customer_name']; ?></td>
                <td><?php echo htmlspecialchars($row['customer_address']); ?></td>
                <td><?php echo date("d/m/Y", strtotime($row['invoice_date'])); ?></td>
                <td><?php echo $row['product_details']; ?></td>
                <td>₹<?php echo number_format($row['subtotal'], 2); ?></td>
                <td>₹<?php echo number_format($row['gst'], 2); ?></td>
                <td><?php echo number_format($row['discount_percentage'], 2); ?>%</td>
                <td>₹<?php echo number_format($row['total_amount'], 2); ?></td>
                <td class="action-icons">
                    <a href="view_invoice.php?id=<?php echo $row['invoice_id']; ?>" title="View Invoice">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="edit_invoice.php?id=<?php echo $row['invoice_id']; ?>" title="Edit Invoice">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="delete_invoice.php" method="POST" style="display:inline;">
                        <input type="hidden" name="invoice_id" value="<?php echo $row['invoice_id']; ?>">
                        <button type="submit" class="btn btn-link text-danger" onclick="return confirm('Are you sure you want to delete this invoice?');" title="Delete Invoice" style="border: none; background: none; padding: 0;">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
        
            <td colspan="11">No invoices found.</td>
        </tr>
    <?php endif; ?>
</tbody>


       
<nav>
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php if (!empty($search)) echo '&search=' . urlencode($search); ?><?php if (!empty($from_date)) echo '&from_date=' . urlencode($from_date); ?><?php if (!empty($to_date)) echo '&to_date=' . urlencode($to_date); ?>">Previous</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php if (!empty($search)) echo '&search=' . urlencode($search); ?><?php if (!empty($from_date)) echo '&from_date=' . urlencode($from_date); ?><?php if (!empty($to_date)) echo '&to_date=' . urlencode($to_date); ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php if (!empty($search)) echo '&search=' . urlencode($search); ?><?php if (!empty($from_date)) echo '&from_date=' . urlencode($from_date); ?><?php if (!empty($to_date)) echo '&to_date=' . urlencode($to_date); ?>">Next</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

   

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
$(document).ready(function() {
    $('#search').on('keyup', function() {
        var searchTerm = $(this).val();
        
        if (searchTerm.length > 2) { 
            $.ajax({
                url: 'suggest.php',
                type: 'GET',
                data: { term: searchTerm },
                success: function(data) {
                    var suggestions = JSON.parse(data);
                    var suggestionBox = $('#suggestions');
                    
                    if (suggestions.length > 0) {
                        suggestionBox.empty().show();
                        
                        suggestions.forEach(function(suggestion) {
                            suggestionBox.append('<div class="suggestion-item">' + suggestion + '</div>');
                        });
                    } else {
                        suggestionBox.hide();
                    }
                }
            });
        } else {
            $('#suggestions').hide();
        }
    });
    

    $(document).on('click', '.suggestion-item', function() {
        $('#search').val($(this).text());
        $('#suggestions').hide();
    });
    
    
    $(document).click(function(e) {
        if (!$(e.target).closest('#search').length) {
            $('#suggestions').hide();
        }
    });
});
</script>
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
        $(function() {
            $("#from_date").datepicker({ dateFormat: 'yy-mm-dd' });
            $("#to_date").datepicker({ dateFormat: 'yy-mm-dd' });
        });
    </script>

    
</body>
</html>


