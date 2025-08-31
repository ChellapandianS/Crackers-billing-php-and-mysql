<?php

$servername = "localhost";
$dbname = "crackersbilling";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $totalProductsStmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $totalProducts = $totalProductsStmt->fetch(PDO::FETCH_ASSOC)['total'];


    $latestProductsStmt = $conn->query("SELECT id, name, image, size, amount FROM products ORDER BY id DESC LIMIT 5");
    $latestProducts = $latestProductsStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}


$totalInvoicesStmt = $conn->query("SELECT COUNT(*) as total FROM invoices"); 
$totalInvoices = $totalInvoicesStmt->fetch(PDO::FETCH_ASSOC)['total'];



$userId = 1; 
$stmt = $conn->prepare("SELECT profile_image FROM login WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$profileImage = !empty($user['profile_image']) ? $user['profile_image'] : 'logo.png';


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="Assets/images/favion.jpg" type="image/jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-faf9d9675135708740834769d559d90807309968716651d9e756d33277107337" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Crackers Billing</title>
 
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
   
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>


<style>
  
        .summary-cards {
            display: flex;
            justify-content: space-around;
            margin: 20px 0;
        }
        .card {
            border: 1px solid #ccc;
            /* padding: 20px; */
            text-align: center;
            flex: 1;
            margin: 0 10px;
        }
        
       
        table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    font-size: 16px;
    background-color: #f9f9f9;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background-color: #212545; 
    color: white; 
}

tr:hover {
    background-color: #f1f1f1; 
}

img {
    border-radius: 5px; 
    max-width: 100px; 
    height: auto; 
}

.btn-link {
    display: inline-block;
    margin-top: 20px;
    padding: 10px 15px;
    background-color: #4CAF50;
    color: white; 
    text-decoration: none;
    border-radius: 5px;
}

.btn-link:hover {
    background-color: #45a049; 
}


</style>
</head>
<body>
<?php include 'sidenav.php'; ?>
<?php include 'header.php'; ?>
<br>
<br>
        <div class="summary-cards ">
            <div class="card">
                <h2><a href="products.php">Total Products</a></h2>
                <p><?php echo $totalProducts; ?></p>
            </div>
            <div class="card">
                <h2><a href="summary.php">Total Bills</a></h2>
                <p><?php echo $totalInvoices; ?></p>
              
            </div>
            <div class="card">
                <h2><a href="summary.php">Total Sales</a></h2>
                <p><?php echo $totalInvoices; ?></p> 
            </div>
        </div>



    <?php include_once('config.php'); ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Image</th>
            <th>Size</th>
            <th>Amount</th>
        </tr>
    </thead>
    <tbody>
        <?php
       
        if (!empty($latestProducts)) {
            foreach ($latestProducts as $product) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($product['id']) . "</td>"; 
                echo "<td>" . htmlspecialchars($product['name']) . "</td>"; 
                echo "<td>";
                
   
                $imagePath = 'image/' . htmlspecialchars($product['image']);
                
               
                if (file_exists($imagePath)) {
                    echo "<img src='$imagePath' alt='Product Image' width='100'>";
                } else {
                    echo "No Image Available";
                }
                
                echo "</td>";
                echo "<td>" . htmlspecialchars($product['size']) . "</td>";
                echo "<td>" . htmlspecialchars($product['amount']) . "</td>"; 
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No latest products found.</td></tr>";
        }
        
           
        ?>
    </tbody>
</table>

                        <a href="products.php" class="btn btn-link">View More</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="footer_part">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="footer_iner text-center ">
                    <span class="mr-1"><script>document.write(new Date().getFullYear())</script>©</span> <a href="http://shwasthik.com/" class="" target="_blank">Shwasthik Technologies</a>
                </div>
            </div>
        </div>
    </div>
</div>
</section>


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


