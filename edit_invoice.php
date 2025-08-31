<?php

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customer_name = $_POST['customer_name'];
    $customer_address = $_POST['customer_address'];
    $invoice_date = $_POST['invoice_date'];
    $subtotal = $_POST['subtotal'];
    $gst = $_POST['gst'];
    $discount_percentage = $_POST['discount_percentage'];
    $total_amount = $_POST['total_amount'];
    

  
    $update_sql = "UPDATE invoices SET customer_name=?, customer_address=?, invoice_date=?, subtotal=?, gst=?, discount_percentage=?, total_amount=? WHERE invoice_id=?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssddddi", $customer_name, $customer_address, $invoice_date, $subtotal, $gst,  $discount_percentage, $total_amount, $invoice_id);
    
    if ($update_stmt->execute()) {
        header("Location: summary.php"); 
        exit();
    } else {
        echo "Error updating invoice: " . $conn->error;
    }
}



$stmt = $conn->prepare("SELECT profile_image FROM login WHERE id = ?");


$userId = 1;
$stmt->bind_param('i', $userId);


$stmt->execute();


$stmt->bind_result($profileImage);


$stmt->fetch();


$stmt->close();

$profileImage = !empty($profileImage) ? $profileImage : 'default.jpg';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="Assets/images/logo.png" type="image/jpg">
    <title>Edit Invoice #<?php echo $invoice_id; ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
<?php include 'sidenav.php'; ?>
<?php include 'header.php'; ?>
    <div class="container mt-5">
        <h1>Edit Invoice #<?php echo $invoice_id; ?></h1>
        <form action="" method="POST">
            <div class="form-group">
                <label>Customer Name</label>
                <input type="text" name="customer_name" class="form-control" value="<?php echo $invoice['customer_name']; ?>" required>
            </div>
            <div class="form-group">
                <label>Customer Address</label>
                <textarea name="customer_address" class="form-control" required><?php echo $invoice['customer_address']; ?></textarea>
            </div>
            <div class="form-group">
                <label>Invoice Date</label>
                <input type="date" name="invoice_date" class="form-control" value="<?php echo $invoice['invoice_date']; ?>" required>
            </div>
            <div class="form-group">
                <label>Subtotal</label>
                <input type="number" name="subtotal" class="form-control" value="<?php echo $invoice['subtotal']; ?>" step="0.01" required>
            </div>
            <div class="form-group">
                <label>GST</label>
                <input type="number" name="gst" class="form-control" value="<?php echo $invoice['gst']; ?>" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="discount_percentage">Discount Percentage</label>
                <input type="number" class="form-control" id="discount_percentage" name="discount_percentage" value="<?php echo htmlspecialchars($invoice['discount_percentage']); ?>" step="0.01" required>
            </div>
            <div class="form-group">
                <label>Total Amount</label>
                <input type="number" name="total_amount" class="form-control" value="<?php echo $invoice['total_amount']; ?>" step="0.01" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Invoice</button>
            <a href="invoice_summary.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>

<?php
$conn->close();
?>
