<?php
$servername = "localhost:3306";
$dbname = "crackersbilling";
$username = "root";
$password = "";


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$alertMessage = '';
$alertType = '';


$productQuery = "SELECT id, name, size, amount FROM products";
$productResult = $conn->query($productQuery);
$products = [];

if ($productResult->num_rows > 0) {
    while ($row = $productResult->fetch_assoc()) {
        $products[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = $conn->real_escape_string(trim($_POST['customer_name']));
    $customer_address = $conn->real_escape_string(trim($_POST['customer_address']));
    $invoice_date = date('Y-m-d');
    $subtotal = floatval($_POST['subtotal']);
    $gst = floatval($_POST['gst']);
    $discount_percentage = floatval($_POST['discount_percentage']);


    if ($discount_percentage > 0) {
        $discount = ($subtotal * ($discount_percentage / 100));
    } else {
        $discount = $discount_amount;
    }

    $subtotalAfterDiscount = $subtotal - $discount;


    $gst = $subtotalAfterDiscount * 0.05;

    $total_amount = round($subtotalAfterDiscount + $gst, 2);


    $stmt = $conn->prepare("INSERT INTO invoices (customer_name, customer_address, invoice_date, subtotal, gst, total_amount, discount_percentage ) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdsss", $customer_name, $customer_address, $invoice_date, $subtotal, $gst, $total_amount, $discount_percentage );

    if ($stmt->execute()) {
        $invoice_id = $stmt->insert_id;

      
        $stmt_item = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, product_name, product_size, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?, ?)");

        foreach ($_POST['products'] as $product) {
            $product_id = intval($product['name']);
            $product_name = '';

            foreach ($products as $prod) {
                if ($prod['id'] == $product_id) {
                    $product_name = $prod['name'];
                    break;
                }
            }

            $product_size = $conn->real_escape_string(trim($product['size']));
            $quantity = intval($product['quantity']);
            $price = floatval($product['price']);
            $total = floatval($product['total']);

            $stmt_item->bind_param("iissddd", $invoice_id, $product_id, $product_name, $product_size, $quantity, $price, $total);
            $stmt_item->execute();
        }

        $stmt_item->close();
        $stmt->close();

        $alertMessage = 'Invoice has been generated successfully.';
        $alertType = 'success';
    } else {
        $alertMessage = 'Failed to generate invoice: ' . $stmt->error;
        $alertType = 'error';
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
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="Assets/images/logo.png" type="image/jpg">
    <title>Crackers Billing</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="./Assets/css/min.css">

    <style>
       
       .company-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .company-info img {
            max-width: 150px;
            height: auto;
        }

        @media (max-width: 768px) {
            .company-info {
                flex-direction: column;
                text-align: center;
            }

            .company-info img {
                position: absolute;
        right: 2px;
        top: 100px;
        margin-top: 15px;
        max-width: 80px;
    
            }
        }
    </style>
</head>

<body>
    <?php include 'sidenav.php'; ?>
    <?php include 'header.php'; ?>
    
    <div class="container mt-4">
        <h1>Invoice</h1>

        <div class="company-info">
            <div class="company-details">
                <h2>Shwasthik Technologies</h2>
                <p>Kamrajar 4th street, Chinna Chokkikulam, Madurai, TamilNadu 625001</p>
                <p>Phone: 9003360242</p>
            </div>
            <img src="Assets/images/logooo.png" alt="Company Logo">
        </div>

        <form method="POST" action="billing.php" id="invoiceForm">
            <div class="form-group">
                <h2>Invoice To:</h2>
                <label for="customer_name">Customer Name</label>
                <input type="text" class="form-control" id="customer_name" name="customer_name" required>
            </div>
            <div class="form-group">
                <label for="customer_address">Customer Address</label>
                <textarea class="form-control" id="customer_address" name="customer_address" required></textarea>
            </div>
            <table class="table table-bordered" id="productTable">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Product Size</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                 
                </tbody>
            </table>

            <button type="button" class="btn btn-success" id="addRow">
    <i class="fas fa-plus"></i> Add Product
</button>


            <div class="form-group">
                <label for="discount_percentage">Discount Percentage</label>
                <input type="number" class="form-control" id="discount_percentage" name="discount_percentage" value="0" step="0.01">
            </div>
      
            <div class="form-group">
                <label for="subtotal">Subtotal</label>
                <input type="text" class="form-control" id="subtotal" name="subtotal" readonly>
            </div>

            <div class="form-group">
                <label for="total_discount">Total Discount</label>
                <input type="text" class="form-control" id="total_discount" name="total_discount" readonly>
            </div>

            <div class="form-group">
                <label for="gst">GST (5%)</label>
                <input type="text" class="form-control" id="gst" name="gst" readonly>
            </div>

            <div class="form-group">
                <label for="total_amount">Total Amount (Rounded Off)</label>
                <input type="text" class="form-control" id="total_amount" name="total_amount" readonly>
            </div>

            <button type="submit" class="btn btn-success">Generate Invoice</button>
        </form>
    </div>

    <script>
        
        $(document).ready(function() {
            var counter = 0;

           
            $('#addRow').click(function() {
                counter++;
                var newRow = `
                    <tr>
                        <td>
                            <select class="form-control product-name" name="products[${counter}][name]" required>
                                <option value="">Select Product</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>" data-price="<?php echo $product['amount']; ?>" data-sizes="<?php echo $product['size']; ?>">
                                        <?php echo $product['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select class="form-control product-size" name="products[${counter}][size]" required>
                                <option value="">Select Size</option>
                            </select>
                        </td>
                        <td><input type="number" class="form-control" name="products[${counter}][quantity]" min="1" required></td>
                        <td><input type="number" class="form-control product-price" name="products[${counter}][price]" readonly></td>
                        <td><input type="number" class="form-control product-total" name="products[${counter}][total]" readonly></td>
                        <td><button type="button" class="btn btn-danger removeRow">Remove</button></td>
                    </tr>
                `;
                $('#productTable tbody').append(newRow);
            });

       
            $(document).on('click', '.removeRow', function() {
                $(this).closest('tr').remove();
                calculateTotals();
            });

          
            $(document).on('change', '.product-name', function() {
                var selectedProduct = $(this).find(':selected');
                var sizes = selectedProduct.data('sizes').split(',');
                var price = selectedProduct.data('price');
                var sizeSelect = $(this).closest('tr').find('.product-size');
                sizeSelect.empty();
                sizes.forEach(function(size) {
                    sizeSelect.append(`<option value="${size}">${size}</option>`);
                });
                $(this).closest('tr').find('.product-price').val(price);
            });

     
            $(document).on('input', '[name$="[quantity]"]', function() {
                var quantity = parseInt($(this).val()) || 0;
                var price = parseFloat($(this).closest('tr').find('.product-price').val()) || 0;
                var total = quantity * price;
                $(this).closest('tr').find('.product-total').val(total.toFixed(2));
                calculateTotals();
            });

          
            function calculateTotals() {
                let subtotal = 0;

             
                $('#productTable tbody tr').each(function() {
                    let total = parseFloat($(this).find('input[name$="[total]"]').val()) || 0;
                    subtotal += total;
                });

        
                let discountPercentage = parseFloat($('#discount_percentage').val()) || 0;
                let discountAmount = parseFloat($('#discount_amount').val()) || 0;

              
                let percentageDiscount = subtotal * (discountPercentage / 100);
                let totalDiscount = percentageDiscount + discountAmount;

    
                let subtotalAfterDiscount = subtotal - totalDiscount;

             
                let gst = subtotalAfterDiscount * 0.05;


                let totalAmount = subtotalAfterDiscount + gst;
                let roundedTotal = Math.round(totalAmount);

          
                $('#subtotal').val(subtotal.toFixed(2)); 
                $('#total_discount').val(totalDiscount.toFixed(2)); 
                $('#gst').val(gst.toFixed(2));  
                $('#total_amount').val(roundedTotal.toFixed(2)); 
            }

         
            $('#discount_percentage, #discount_amount').on('input', function() {
                calculateTotals();
            });
        });
    </script>

<script>

document.getElementById('logoutButton').addEventListener('click', function () {
    Swal.fire({
        title: 'Are you sure?',
        text: "You will be logged out of the session!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, log out!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'logout.php'; 
        }
    });
});

</script>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>
