
<html>

<style>
   

   
.sidebar {
    background-color: #212545;
    height: 100vh;
    width: 200px;
    position: fixed;
    top: 0;
    left: 0;
    transition: all 0.3s ease;
    z-index: 1000;
}

.sidebar.active {
    left: -250px;
}

.sidebar .logo {
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.sidebar .logo a img {
    height: 50px;
    width: 50px;
}

#sidebar_menu {
    padding: 0;
    margin-top: 30px;
}

#sidebar_menu li {
    list-style-type: none;
    padding: 10px 20px;
    display: flex;
    align-items: center;
}

#sidebar_menu li:hover, #sidebar_menu li.active {
    background: none repeat scroll 0 0 #A9A9A9;
  line-height: 1.5rem;
}


#sidebar_menu li{
    color: #fff;
    padding: 5px 10px;
}

#sidebar_menu li a {
    text-decoration: none;
    color: #ecf0f1;
    display: flex;
    align-items: center;
}

#sidebar_menu li a img {
    margin-right: 15px;
    height: 40px;
}

.sidebar_close_icon {
    font-size: 20px;
    color: white;
    cursor: pointer;
}


#sidebarToggler {
    display: none;
    position: fixed;
    top: 1px;
    left: 15px;
    background-color: #212545;
    color: white;
    padding: 5px;
    cursor: pointer;
    z-index: 1100;
    border-radius: 50%;
}


@media (max-width: 992px) {
    #sidebarToggler {
        display: block;
    }

    .sidebar {
        left: -250px;
    }

    .sidebar.active {
        left: 0;
    }
}

body {
    margin-left: 250px;
    transition: all 0.3s ease;
}

@media (max-width: 992px) {
    body {
        margin-left: 0;
    }
}

    </style>
<nav class="sidebar" id="sidebar">
    <div class="logo d-flex justify-content-between">
        <a href="#">
            <img src="Assets/images/logo.png" alt="Logo" style="height: 130px; width: 120px;">
        </a>
        <div class="sidebar_close_icon d-lg-none" id="sidebarCloseIcon">
        <i class="fa-solid fa-x"></i>
        </div>
        
    </div>
    <ul id="sidebar_menu">
        <li class="mm-active">
            <a href="dashboard.php" aria-expanded="true">
                <img src="Assets/images/home1.png" alt="Home Icon" style="height: 30px; width: 30px;">
                <span>Home</span>
            </a>
        </li>
        <br><br>
        <li>
            <a href="products.php" aria-expanded="false">
                <img src="Assets/images/product1.png" alt="Products Icon" style="height: 30px; width: 30px;">
                <span>Products</span>
            </a>
        </li>
        <br><br>
        <li>
            <a href="billing.php" aria-expanded="false">
                <img src="Assets/images/bill1.png" alt="Billing Icon" style="height: 30px; width: 30px;">
                <span>Billing</span>
            </a>
        </li>
        <br><br>
        <li>
            <a href="summary.php" aria-expanded="false">
                <img src="Assets/images/summary1.png" alt="Summary Icon" style="height: 30px; width: 30px;">
                <span>Summary</span>
            </a>
        </li>
    </ul>
</nav>


<div id="sidebarToggler">
    <i class="fas fa-bars"></i>
    
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggler = document.getElementById('sidebarToggler');
    const sidebarCloseIcon = document.getElementById('sidebarCloseIcon');

    
    sidebarToggler.addEventListener('click', function () {
        sidebar.classList.toggle('active');
    });

    
    sidebarCloseIcon.addEventListener('click', function () {
        sidebar.classList.remove('active');
    });
});

    </script>



</html>







