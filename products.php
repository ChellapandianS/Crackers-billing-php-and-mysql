<?php
$servername = "localhost:3306";
$dbname = "crackersbilling";
$username = "root";
$password = "";


$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$limit = 10; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;


$search = isset($_POST['search']) ? $_POST['search'] : '';
$searchSql = !empty($search) ? " WHERE name LIKE '%$search%'" : '';


$sql = "SELECT * FROM products" . $searchSql . " ORDER BY id DESC LIMIT $start, $limit";
$result = $conn->query($sql);


$countSql = "SELECT COUNT(*) as total FROM products" . $searchSql;
$countResult = $conn->query($countSql);
$total = $countResult->fetch_assoc()['total'];
$totalPages = ceil($total / $limit);

$swalMessage = null;
$swalType = null;
$redirectNeeded = false;

if (isset($_POST['create'])) {
    $name = $_POST['name'];
    $size = $_POST['size'];
    $quantity = $_POST['quantity'];
    $amount = $_POST['amount'];
    $targetDir = "image/";

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }



    $checkDuplicateSql = "SELECT * FROM products WHERE name = '$name'";
    $checkDuplicateResult = $conn->query($checkDuplicateSql);

    if ($checkDuplicateResult->num_rows > 0) {
        $swalMessage = 'Product with this name already exists.';
        $swalType = 'error';
    } else {
       
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $image = $_FILES['image']['name'];
            $target = $targetDir . basename($image);

            if ($_FILES['image']['error'] === UPLOAD_ERR_OK && move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $sql = "INSERT INTO products (name, image, size, quantity, amount) VALUES ('$name', '$image', '$size', '$quantity', '$amount')";
                if ($conn->query($sql) === TRUE) {
                    $swalMessage = 'Product created successfully';
                    $swalType = 'success';
                    $redirectNeeded = true;
                } else {
                    $swalMessage = 'Error: ' . $conn->error;
                    $swalType = 'error';
                }
            } else {
                $swalMessage = 'Failed to upload image.';
                $swalType = 'error';
            }
        } else {
            $swalMessage = 'No file was uploaded.';
            $swalType = 'error';
        }
    }
}


if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $size = $_POST['size'];
    $quantity = $_POST['quantity'];
    $amount = $_POST['amount'];
    $image = $_FILES['image']['name'];
    $target = "image/" . basename($image);

    $checkDuplicateSql = "SELECT * FROM products WHERE name = '$name' AND id != $id";
    $checkDuplicateResult = $conn->query($checkDuplicateSql);

    if ($checkDuplicateResult->num_rows > 0) {
        $swalMessage = 'Another product with this name already exists.';
        $swalType = 'error';
    } else {
        if (!empty($image)) {
            move_uploaded_file($_FILES['image']['tmp_name'], $target);
            $sql = "UPDATE products SET name='$name', image='$image', size='$size', quantity='$quantity', amount='$amount' WHERE id=$id";
        } else {
            $sql = "UPDATE products SET name='$name', size='$size', quantity='$quantity', amount='$amount' WHERE id=$id";
        }

        if ($conn->query($sql) === TRUE) {
            $swalMessage = 'Product updated successfully';
            $swalType = 'success';
            $redirectNeeded = true;
        } else {
            $swalMessage = 'Error updating product: ' . $conn->error;
            $swalType = 'error';
        }
    }
}


if (isset($_POST['delete'])) {
    $id = $_POST['id'];
    $sql = "DELETE FROM products WHERE id=$id";
    if ($conn->query($sql) === TRUE) {
        $swalMessage = 'Product has been deleted.';
        $swalType = 'success';
        $redirectNeeded = true;
    } else {
        $swalMessage = 'Error deleting product: ' . $conn->error;
        $swalType = 'error';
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-faf9d9675135708740834769d559d90807309968716651d9e756d33277107337" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Crackers Billing</title>
 
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
   
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <style>

    
        .table img {
            width: 50px;
            height: auto;
        }
        @media(max-width: 768px) {
            .table {
                font-size: 14px;
            }
            .modal-dialog {
                max-width: 100%;
            }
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
<?php include 'header.php'; ?>
    <div class="container">
        <h1 class="text-center">Products</h1>

        
        <form method="POST" class="mb-3 no-print">
            <input type="text" name="search" class="form-control" placeholder="Search by Product Name" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary mt-2">Search</button>
        </form>


        <button type="button" class="btn btn-success mb-3" data-toggle="modal" data-target="#createModal">    <i class="fas fa-plus"></i> create Product</button>
     
        
        <table class="table table-striped mt-3  print-area">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Image</th>
                    <th>Size</th>
                    <th>Quantity</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "
        <tr>
            <td>{$row['id']}</td>
            <td>{$row['name']}</td>
            <td><img src='image/{$row['image']}' alt='Product Image'></td>
            <td>{$row['size']}</td>
            <td>{$row['quantity']}</td>
            <td>\${$row['amount']}</td>
            <td>
                <a href='#' class='text-warning' 
                   data-toggle='modal' 
                   data-target='#editModal{$row['id']}' 
                   onclick='confirmEdit(event, {$row['id']})'>
                   <i class='fas fa-edit'></i> <!-- Edit Icon -->
                </a>
                
                <a href='#' class='text-danger' 
                   onclick='confirmDelete(event, {$row['id']})'>
                   <i class='fas fa-trash-alt'></i> <!-- Delete Icon -->
                </a>
            </td>
        </tr>

        <!-- Edit Modal -->
        <div class='modal fade' id='editModal{$row['id']}' tabindex='-1'>
            <div class='modal-dialog'>
                <div class='modal-content'>
                    <div class='modal-header'>
                        <h5 class='modal-title'>Edit Product</h5>
                        <button type='button' class='close' data-dismiss='modal'>&times;</button>
                    </div>
                    <div class='modal-body'>
                        <form method='POST' enctype='multipart/form-data'>
                            <input type='hidden' name='id' value='{$row['id']}'>
                            <div class='form-group'>
                                <label>Product Name</label>
                                <input type='text' name='name' class='form-control' value='{$row['name']}' required>
                            </div>
                            <div class='form-group'>
                                <label>Product Size</label>
                                <input type='text' name='size' class='form-control' value='{$row['size']}' required>
                            </div>
                            <div class='form-group'>
                                <label>Quantity</label>
                                <input type='number' name='quantity' class='form-control' value='{$row['quantity']}' required>
                            </div>
                            <div class='form-group'>
                                <label>Amount</label>
                                <input type='number' step='0.01' name='amount' class='form-control' value='{$row['amount']}' required>
                            </div>
                            <div class='form-group'>
                                <label>Product Image</label>
                                <input type='file' name='image' class='form-control'>
                            </div>
                            <button type='submit' name='edit' class='btn btn-primary'>Update Product</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div class='modal fade' id='deleteModal{$row['id']}' tabindex='-1'>
            <div class='modal-dialog'>
                <div class='modal-content'>
                    <div class='modal-header'>
                        <h5 class='modal-title'>Delete Product</h5>
                        <button type='button' class='close' data-dismiss='modal'>&times;</button>
                    </div>
                    <div class='modal-body'>
                        <p>Are you sure you want to delete this product?</p>
                    </div>
                    <div class='modal-footer'>
                        <form method='POST'>
                            <input type='hidden' name='id' value='{$row['id']}'>
                            <button type='submit' name='delete' class='btn btn-danger'>Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>";
    }
} else {
    echo "<tr><td colspan='7'>No products found</td></tr>";
}
?>

            </tbody>
        </table>

  
        <nav aria-label="Page navigation">
            <ul class="pagination no-print">
                <li class="page-item <?php if($page <= 1){ echo 'disabled'; } ?>">
                    <a class="page-link" href="<?php if($page <= 1){ echo '#'; } else { echo "?page=".($page - 1); } ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?php if($page == $i){ echo 'active'; } ?>">
                        <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php if($page >= $totalPages){ echo 'disabled'; } ?>">
                    <a class="page-link" href="<?php if($page >= $totalPages){ echo '#'; } else { echo "?page=".($page + 1); } ?>">Next</a>
                </li>
            </ul>
        </nav>

        <div class="mb-3 no-print">
        <!-- <button id="printBtn" class="btn btn-info">Print</button> -->
        <i onclick="window.print()" class="fa fa-print" style="font-size:34px;color:dark;cursor:pointer;"></i>
            <i  id="pdfBtn" class="btn btn-danger fa-regular fa-file-pdf"></i>
        
        </div>
    </div>

    
    <div class="modal fade" id="createModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Product</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Product Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Product Size</label>
                            <input type="text" name="size" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="quantity" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Product Image</label>
                            <input type="file" name="image" class="form-control" required>
                        </div>
                        <button type="submit" name="create" class="btn btn-primary">Add Product</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div class="footer_part no-print">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="footer_iner text-center ">
                    <span class="mr-1"><script>document.write(new Date().getFullYear())</script>©</span> <a href="http://shwasthik.com/" class="" target="_blank">Shwasthik Technologies</a>.
                </div>
            </div>
        </div>
    </div>
</div>

    <script>


    function confirmEdit(event, productId) {
        event.preventDefault();
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to edit this product?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, edit it!',
            cancelButtonText: 'No, cancel!'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#editModal' + productId).modal('show');
            }
        });
    }

    function confirmDelete(event, productId) {
        event.preventDefault();
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to delete this product?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'No, cancel!'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type='hidden' name='id' value='${productId}'>
                                  <input type='hidden' name='delete' value='true'>`;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }





        // document.getElementById('printBtn').addEventListener('click', function() {
        //     window.print();
        // });


        document.getElementById('pdfBtn').addEventListener('click', function() {
    
    fetch('getAllProducts.php')
        .then(response => response.json())
        .then(data => {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.text("All Product List", 10, 10);
            let y = 20;

            data.forEach(product => {
                doc.text(`ID: ${product.id} | Name: ${product.name} | Size: ${product.size} | Quantity: ${product.quantity} | Amount: $${product.amount}`, 10, y);
                y += 10;
            });

            doc.save("all_products.pdf");
        })
        .catch(error => {
            console.error('Error fetching products:', error);
        });
});

    </script>

<script>
<?php if (!empty($swalMessage)): ?>
    Swal.fire({
        title: '<?= $swalType === 'success' ? 'Success!' : 'Error!' ?>',
        text: '<?= $swalMessage ?>',
        icon: '<?= $swalType ?>'
    }).then(() => {
        <?php if ($redirectNeeded): ?>
            window.location.href = window.location.href.split('?')[0]; 
        <?php endif; ?>
    });
<?php endif; ?>
</script>


<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

</body>
</html>
