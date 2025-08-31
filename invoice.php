<?php
require('fpdf186/fpdf.php');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "crackersbilling";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pdf_requested = isset($_GET['pdf']) && $_GET['pdf'] === 'true';

if ($invoice_id > 0) {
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

    
    $subtotal = 0;
    $discount_percentage = $invoice['discount_percentage'] ?? 0; 
    $gst_percentage = 5;
    $gst = 0;
    $discount_amount = 0;
    $total_amount = 0;

    if ($pdf_requested) {
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();

        
        $pdf->Image('Assets/images/logo.png', 170, 10, 30);
        $pdf->SetFont('Courier', 'B', 16);
        $pdf->Cell(0, 8, 'Shwasthik Technologies', 0, 1, 'C');
        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 8, 'Kamrajar 4th street, Chinna Chokkikulam', 0, 1, 'C');
        $pdf->Cell(0, 8, 'Opposite to Greentrends, Madurai', 0, 1, 'C');
        $pdf->Cell(0, 8, 'Tamil Nadu 625001', 0, 1, 'C');
        $pdf->Cell(0, 8, 'Phone: 90033 60242', 0, 1, 'C');
        $pdf->Ln(5);

        
        $pdf->SetFont('Courier', 'B', 14);
        $pdf->Cell(0, 10, 'Invoice Details', 0, 1, 'C');
        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 10, 'Invoice Number: #' . $invoice['invoice_id'], 0, 1);
        $pdf->Cell(0, 10, 'Invoice Date: ' . date("d/m/Y", strtotime($invoice['invoice_date'])), 0, 1);
        $pdf->Ln(5);

        
        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(0, 10, 'Customer Information:', 0, 1);
        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 10, 'Customer Name: ' . $invoice['customer_name'], 0, 1);
        $pdf->MultiCell(0, 10, 'Address: ' . $invoice['customer_address'], 0, 'L');
        $pdf->Ln(5);

   
        $pdf->SetFont('Courier', 'B', 12);
        $pdf->Cell(10, 10, 'S.No', 1, 0, 'C');
        $pdf->Cell(60, 10, 'Product Name', 1, 0, 'C');
        $pdf->Cell(30, 10, 'Size', 1, 0, 'C');
        $pdf->Cell(30, 10, 'Quantity', 1, 0, 'C');
        $pdf->Cell(30, 10, 'Price (RS)', 1, 0, 'C');
        $pdf->Cell(30, 10, 'Total (Rs)', 1, 1, 'C');

        
        $i = 1;
        while ($item = $items_result->fetch_assoc()) {
            $item_total = $item['quantity'] * $item['price'];
            $subtotal += $item_total;

            $pdf->SetFont('Courier', '', 12);
            $pdf->Cell(10, 10, $i++, 1, 0, 'C');
            $pdf->Cell(60, 10, $item['product_name'], 1, 0, 'C');
            $pdf->Cell(30, 10, $item['product_size'], 1, 0, 'C');
            $pdf->Cell(30, 10, $item['quantity'], 1, 0, 'C');
            $pdf->Cell(30, 10, number_format($item['price'], 2), 1, 0, 'C');
            $pdf->Cell(30, 10, number_format($item_total, 2), 1, 1, 'C');
        }

     
        $discount_amount = ($subtotal * $discount_percentage / 100);
        $subtotal_after_discount = $subtotal - $discount_amount;
        $gst = $subtotal_after_discount * ($gst_percentage / 100);
        $total_amount = $subtotal_after_discount + $gst;

        
        $pdf->Ln(5);
        $pdf->Cell(140, 10, 'Subtotal:', 1);
        $pdf->Cell(30, 10, number_format($subtotal, 2), 1, 1, 'C');
        $pdf->Cell(140, 10, 'Discount (' . number_format($discount_percentage, 2) . '%):', 1);
        $pdf->Cell(30, 10, number_format($discount_amount, 2), 1, 1, 'C');
        $pdf->Cell(140, 10, 'GST (5%):', 1);
        $pdf->Cell(30, 10, number_format($gst, 2), 1, 1, 'C');
        $pdf->Cell(140, 10, 'Total Amount:', 1);
        $pdf->Cell(30, 10, number_format($total_amount, 2), 1, 1, 'C');

    
        $pdf->Ln(10);
        $pdf->SetFont('Courier', 'I', 10);
        $pdf->Cell(0, 10, 'Terms and conditions apply.', 0, 1, 'C');

        $pdf->Output();
        exit; 
    }
} else {
    echo "Invalid Invoice ID.";
}

$conn->close();
?>
