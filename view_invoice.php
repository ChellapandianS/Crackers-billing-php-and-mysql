<?php
require('fpdf186/fpdf.php');


$servername = "localhost:3306";
$dbname = "crackersbilling";
$username = "root";
$password = "";


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$invoice_id = $_GET['id'];
$invoice_sql = "SELECT * FROM invoices WHERE invoice_id = ?";
$stmt = $conn->prepare($invoice_sql);
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice_result = $stmt->get_result();
$invoice = $invoice_result->fetch_assoc();

$items_sql = "SELECT * FROM invoice_items WHERE invoice_id = ?";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $invoice_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();

$total_amount = 0;
$subtotal = 0;
$gst_percentage = 5; 
$discount_percentage = $invoice['discount_percentage'] ?? 0;
$gst = 0;
$discount_amount = 0;


while ($item = $items_result->fetch_assoc()) {
    $item_total = $item['quantity'] * $item['price'];
    $subtotal += $item_total; 
}


$discount_amount = ($subtotal * $discount_percentage) / 100;


$subtotal_after_discount = $subtotal - $discount_amount;


$gst = ($subtotal_after_discount * $gst_percentage) / 100;

$total_amount = $subtotal_after_discount + $gst;

if (isset($_GET['pdf'])) {
    
    $pdf = new FPDF();
    $pdf->AddPage();

    
    $pdf->SetFont('courier', 'B', 16);
    

    $pdf->Cell(0, 10, 'Shwasthik Technologies', 0, 1, 'C');
    $pdf->SetFont('courier', '', 12);
    $pdf->Cell(0, 10, 'Kamrajar 4th street, Chinna Chokkikulam, Opposite to Greentrends, Madurai, Tamil Nadu 625001', 0, 1, 'C');
    $pdf->Cell(0, 10, 'Phone: 90033 60242', 0, 1, 'C');

    
    $pdf->Ln();
    $pdf->SetFont('courier', 'B', 12);
    $pdf->Cell(0, 10, 'Invoice Details:', 0, 1);
    $pdf->SetFont('courier', '', 12);
    $pdf->Cell(0, 10, 'Invoice Number: #' . $invoice['invoice_id'], 0, 1);
    $pdf->Cell(0, 10, 'Invoice Date: ' . date("d/m/Y", strtotime($invoice['invoice_date'])), 0, 1);
    
    $pdf->Ln();
    $pdf->Cell(0, 10, 'Invoice To:', 0, 1);
    $pdf->Cell(0, 10, $invoice['customer_name'], 0, 1);
    $pdf->MultiCell(0, 10, $invoice['customer_address'], 0, 'L');

    
    $pdf->Ln();
    $pdf->SetFont('courier', 'B', 12);
    $pdf->Cell(10, 10, 'S.No', 1, 0, 'C');
    $pdf->Cell(70, 10, 'Product Name', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Size', 1, 0, 'C');
    $pdf->Cell(20, 10, 'Quantity', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Price (₹)', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Total (₹)', 1, 1, 'C');
    
    
    $i = 1;
    $items_result->data_seek(0);
    while ($item = $items_result->fetch_assoc()) {
        $item_total = $item['quantity'] * $item['price'];
        $pdf->Cell(10, 10, $i++, 1, 0, 'C');
        $pdf->Cell(70, 10, $item['product_name'], 1, 0, 'C');
        $pdf->Cell(30, 10, $item['product_size'], 1, 0, 'C');
        $pdf->Cell(20, 10, $item['quantity'], 1, 0, 'C');
        $pdf->Cell(30, 10, number_format($item['price'], 2), 1, 0, 'C');
        $pdf->Cell(30, 10, number_format($item_total, 2), 1, 1, 'C');
    }

    $pdf->Ln();
    $pdf->Cell(150, 10, 'Subtotal', 1);
    $pdf->Cell(30, 10, '₹' . number_format($subtotal, 2), 1);
    $pdf->Ln();
    $pdf->Cell(150, 10, 'GST (5%)', 1);
    $pdf->Cell(30, 10, '₹' . number_format($gst, 2), 1);
    $pdf->Ln();
    $pdf->Cell(150, 10, 'Discount (' . number_format($discount_percentage, 2) . '%)', 1);
    $pdf->Cell(30, 10, '₹' . number_format($discount_amount, 2), 1);
    $pdf->Ln();
    $pdf->Cell(150, 10, 'Total Amount', 1);
    $pdf->Cell(30, 10, '₹' . number_format($total_amount, 2), 1);

    
    $pdf->Ln(10);
    $pdf->SetFont('courier', 'I', 10);
    $pdf->MultiCell(0, 10, 'Terms and Conditions Apply.', 0, 'C');
    
    
    $pdf->Output('I', 'invoice_' . $invoice['invoice_id'] . '.pdf');
    
    exit;
}


$invoice_message = "Invoice Details:\n";
$invoice_message .= "Invoice Number: #" . $invoice['invoice_id'] . "\n";
$invoice_message .= "Invoice Date: " . date("d/m/Y", strtotime($invoice['invoice_date'])) . "\n";
$invoice_message .= "Customer Name: " . $invoice['customer_name'] . "\n\n";
$invoice_message .= "Items:\n";
$invoice_message .= "---------------------------------------\n";
$invoice_message .= "S.No | Product | Qty | Price | Total\n";
$invoice_message .= "---------------------------------------\n";

$i = 1;
$items_result->data_seek(0);
while ($item = $items_result->fetch_assoc()) {
    $item_total = $item['quantity'] * $item['price'];
    $invoice_message .= sprintf(
        "%d. %s | %d | ₹%.2f | ₹%.2f\n",
        $i++,
        $item['product_name'],
        $item['quantity'],
        $item['price'],
        $item_total
    );
}

$invoice_message .= "\n";
$invoice_message .= "Subtotal: ₹" . number_format($subtotal, 2) . "\n";
$invoice_message .= "Discount (" . number_format($discount_percentage, 2) . "%): ₹" . number_format($discount_amount, 2) . "\n";
$invoice_message .= "GST (" . number_format($gst_percentage, 2) . "%): ₹" . number_format($gst, 2) . "\n";
$invoice_message .= "Total Amount: ₹" . number_format($total_amount, 2) . "\n";

$whatsapp_message = urlencode($invoice_message);
$whatsapp_number = "9003360242";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $invoice['invoice_id']; ?></title>
    <link rel="icon" href="Assets/images/logo.png" type="image/jpg">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        .invoice-container {
            padding: 20px;
            background-color: #f7f7f7;
        }
        .company-info, .customer-info, .invoice-details {
            margin-bottom: 20px;
        }
        .table th, .table td {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .invoice-total {
            font-weight: bold;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .print-area, .print-area * {
                visibility: visible;
            }
            .print-area {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
<?php include 'sidenav.php'; ?>

<div class="container invoice-container print-area">

    <div class="row">
        <div class="col-md-6">
            <div class="company-info">
                <h3>Shwasthik Technologies</h3>
                <p>Kamrajar 4th street,<br>Chinna Chokkikulam,<br> Opposite to Greentrends,<br>Madurai, Tamil Nadu 625001</p>
               <strong> <p>Phone: 9003360242</p></strong>
            </div>
        </div>
        <div class="col-md-6 text-right">
            <img src="Assets/images/logo.png" alt="Company Logo" style="max-width: 150px;">
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="customer-info">
                <h4>Invoice To:</h4>
                <p>
                    <strong><?php echo $invoice['customer_name']; ?></strong><br>
                    <?php echo nl2br($invoice['customer_address']); ?><br>
                </p>
            </div>
        </div>
        <div class="col-md-6 text-right">
            <div class="invoice-details">
                <h5>Invoice Details:</h5>
                <p>
                    Invoice Number: <strong>#<?php echo $invoice['invoice_id']; ?></strong><br>
                    Invoice Date: <strong><?php echo date("d/m/Y", strtotime($invoice['invoice_date'])); ?></strong>
                </p>
            </div>
        </div>
    </div>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>S.No</th>
                <th>Product Name</th>
                <th>Size</th>
                <th>Quantity</th>
                <th>Price (₹)</th>
                <th>Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 1;
            $items_result->data_seek(0);
            while ($item = $items_result->fetch_assoc()): 
                $item_total = $item['quantity'] * $item['price'];
            ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo $item['product_name']; ?></td>
                    <td><?php echo $item['product_size']; ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'], 2); ?></td>
                    <td><?php echo number_format($item_total, 2); ?></td>
                    
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="row">
        <div class="col-md-6"></div> 
        <div class="col-md-6 text-right">
            <p><strong>Subtotal:</strong> ₹<?php echo number_format($subtotal, 2); ?></p>
            <p><strong>GST (5%):</strong> ₹<?php echo number_format($gst, 2); ?></p>
            <p><strong>Discount (<?php echo number_format($discount_percentage, 2); ?>%):</strong> ₹<?php echo number_format($discount_amount, 2); ?></p>
            <p class="invoice-total"><strong>Total Amount:</strong> ₹<?php echo number_format($total_amount, 2); ?></p>
            <p class="text-center"> Terms & conditions are Applicable</p>
        </div>
    </div>
   
    <div class="row mt-3 no-print">
    <div class="col-md-12 d-flex justify-content-around text-right">
        
        <i onclick="window.print()" class="fa fa-print" style="font-size:42px; color:gray;cursor:pointer;"></i>
        
        <a href="invoice.php?id=<?php echo $invoice['invoice_id']; ?>&pdf=true">
            <i class="fas fa-file-pdf" style="font-size:42px;color:red;"></i>
        </a>

        <a href="https://api.whatsapp.com/send?phone=<?php echo $whatsapp_number; ?>&text=<?php echo $whatsapp_message; ?>" 
           target="_blank" style="text-decoration: none; color: green;">
           <i class="fab fa-whatsapp-square" style="font-size:42px;color:green;"></i>
        </a>
    </div>
</div>



</div>


</body>
</html>
