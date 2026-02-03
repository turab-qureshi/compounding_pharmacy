<?php
session_start();
$servername = "localhost";
$username = "oswgzpd2_rx_compounding";
$password = "Pharma123!@#";
$database = "oswgzpd2_rx_compounding";
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['loginUsername'])) {
    $result = $conn->query("select * from users where username = '" . $_POST['loginUsername'] . "' and password = '" . hash('sha256', $_POST['loginPassword']) . "'");
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $role = $row["role"];
            $details = $row["details"];
            $accountx = $row["account_topical"];
        }
    } else {
        echo "<script>alert('Wrong login details');</script>";
    }
    if ($role == "customer") {
        $_SESSION['customer'] = $_POST['loginUsername'];
        $_SESSION['details'] = $details;
        $_SESSION['account'] = $accountx;
    }
    if ($role == "admin") {
        $_SESSION['admin'] = $_POST['loginUsername'];
        $_GET['subinput'] = "customer_orders";
        $_GET['subvalue'] = "undefined";
    }
}

if (isset($_GET['subinput']) && $_GET['subinput'] == "logout") {
    unset($_SESSION['customer']);
    unset($_SESSION['admin']);
}

function faxit($order, $conn){
    $result = $conn->query("select * from orders where id = '" . $order . "'");
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $order = $row;
            $result2 = $conn->query("select * from users where username = '".$row['customer']."'");
            if ($result2->num_rows > 0) {
                while($row2 = $result2->fetch_assoc()) {
                    $user = $row2;
                    break;
                }
            }
            break;
        }
    }
    $disp = "<b>Order Date: </b>" . date_format(date_create($order['order_date']),"D M d, Y");
    $disp .= "<br /><br />";
    $disp .= "<b>Account Number: </b>" . $user['account_topical'];
    $disp .= "<br /><br />";
    $disp .= "<b>Customer: </b>";
    $disp .= "<br />" . $user['name'];
    $disp .= "<br />" . $user['details'];
    $disp .= "<br />";
    $disp .= "<b>Tag: </b>" . $order['tag'];
    $disp .= "<br />";
    $disp .= "<b>Comments: </b>" . $order['comments'];
    $disp .= "<b>Compound Name: </b>" . $order['compound_name'];
    $disp .= "<table style='width: 100%;'>";
    $disp .= "<thead>";
    $disp .= "<tr>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Item Name</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Type</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Strength</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Qty</th>";
    $disp .= "</tr>";
    $disp .= "</thead>";
    $disp .= "<tbody>";
    $api = explode("_", $order['api']);
    $strn = explode("_", $order['strength']);
    $bs = 100;
    for($i = 0; $i < count($api) - 1; $i++){
        $disp .= "<tr>";
        if ($order['order_type'] == "prescription") {
            $link = "<a href='https://rxcompounding.ca/" . $order['api'] . "'>" . substr($order['api'], 8, strlen($order['api'])) . "</a>";
            $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$link."</td>";
        } else {
            $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$api[$i]."</td>";
        }
        $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>API</td>";
        $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$strn[$i]."</td>";
        if ($order['order_type'] == "bulk_order") {
            $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'></td>";
        } else {
            $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".($strn[$i] / 100) * $order['quantity']."</td>";    
        }
        $disp .= "</tr>";
        $bs -= intval($strn[$i]);
    }
    $disp .= "<tr>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$order['base']."</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Base</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$bs."%</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".($bs / 100) * $order['quantity']."</td>";
    $disp .= "</tr></tbody></table>";
    $disp .= "<table style='width: 100%;'>";
    $disp .= "<thead>";
    $disp .= "<tr>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Order ID</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Pkg</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Quantity</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Count</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Unit Price</th>";
    $disp .= "<th style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>Total Due</th>";
    $disp .= "</tr>";
    $disp .= "</thead>";
    $disp .= "<tbody>";
    $disp .= "<tr>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$order['id']."</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$order['packaging']."</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$order['quantity']."gm</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>".$order['order_count']."</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'>$".$order['base_price']."</td>";
    $disp .= "<td style='border-radius: 5px; padding: 3px; border: 1px solid #000;'><b>$".$order['price']."</b></td>";
    $disp .= "</tr></tbody></table>";
    if(isset($order['signature_license']) && $order['signature_license'] != ""){
        $disp .= "Pharmacist Name: " . $order['signature_name'] . "<br />";
        $disp .= "Signature Date: " . $order['signature_date'] . "<br />";
        $disp .= "Signature License: " . $order['signature_license'] . "<br />";
        $disp .= "Signature: <img src='https://rxcompounding.ca/uploads/" . $order['signature_data'] . "' style='width: 200px;' /><br />";
    }
    return $disp;
}

function send_fax($msg){
    
    $attachment = fopen("attachment.html", "w");
    fwrite($attachment, $msg);
    fclose($attachment);
    
    $curl_1 = curl_init();
    
    curl_setopt_array($curl_1, array(
      CURLOPT_URL => 'https://api.humblefax.com/tmpFax',
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 0,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_POSTFIELDS =>'{
             "toName": "Backoffice",
             "fromName": "Website",
             "subject": "Order Details",
             "message": "All order details are in the attachment",
             "companyInfo": "Rx Compounding Pharmacy",
             "fromNumber": 18259023025,
             "recipients": [
                 17807607713
             ],
             "resolution": "Fine",
             "pageSize": "Letter",
             "includeCoversheet": false,
             "uuid": "ABC-123"
         }',
      CURLOPT_HTTPHEADER => array(
        'Content-Type: application/json'
      ),
      CURLOPT_USERPWD => '61ce95373a4469c90245eb48:10bd7a4afc0368088e39b73b'
    ));
    
    $response_1 = curl_exec($curl_1);
    
    curl_close($curl_1);
    
    //echo $response_1;
    
    $response_1 = json_decode($response_1, true);
    
    $id = $response_1['data']['tmpFax']['id'];
    
    
    
    $curl_2 = curl_init();
    
    curl_setopt_array($curl_2, array(
      CURLOPT_URL => 'https://api.humblefax.com/attachment/' . $id,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 0,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_POSTFIELDS => array('attachment.html'=> new CURLFILE('attachment.html')),
      CURLOPT_USERPWD => '61ce95373a4469c90245eb48:10bd7a4afc0368088e39b73b'
    ));
    
    $response_2 = curl_exec($curl_2);
    
    curl_close($curl_2);
    
    //echo $response_2;

    
    
    
    $curl_3 = curl_init();
    
    curl_setopt_array($curl_3, array(
      CURLOPT_URL => 'https://api.humblefax.com/tmpFax/' . $id . '/send',
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 0,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_HTTPHEADER => array(
        'Content-Type: application/json'
      ),
      CURLOPT_USERPWD => '61ce95373a4469c90245eb48:10bd7a4afc0368088e39b73b'
    ));
    
    $response_3 = curl_exec($curl_3);
    
    curl_close($curl_3);
    
    //echo $response_3;
  
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <meta name="description" content="">
        <meta name="author" content="">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="manifest" href="/site.webmanifest">
        <title>Rx Compounding Pharmacy</title>
        <link rel="icon" href="logo.svg">
        <link href="bootstrap.min.css" rel="stylesheet">
        <link href="css/bootstrap-datepicker.min.css" rel="stylesheet">
        <link rel="stylesheet" type="text/css" href="DataTables-1.11.5/datatables.min.css"/>
        <link href="fa/css/all.min.css" rel="stylesheet" type="text/css">
        <link href="quill/quill.snow.css" rel="stylesheet" />
        <script src="quill/highlight.min.js"></script>
        <script src="quill/quill.js"></script>
        <link rel="stylesheet" href="quill/atom-one-dark.min.css" />
        <script src="quill/katex.min.js"></script>
        <link rel="stylesheet" href="quill/katex.min.css" />
        <style>
            @font-face {
                font-family: GibsonFont;
                src: url(gibson-font/Gibson-Regular.ttf);
            }
            html {
                font-size: 18px;
            }
            body {
                font-family: GibsonFont;
            }
            h2 {
                font-size: 25px;
                line-height: 30px;
            }
            .pad {
                padding-top: 140px;
                min-height: 90vh;
            }
            .pad-2 {
                padding-top: 80px;
                min-height: 100vh;
            }
            .pad-2 h2{
                text-align: center;
                margin: 20px;
            }
            .pad-sides {
                padding-left: 5%;
                padding-right: 5%;
            }
            .pad h2{
                text-align: center;
                margin: 20px;
            }
            .navbar {
                background-color: rgba(160, 160, 160, .8);
            }
            .nav-link {
                font-size: 20px;
                color: #fff;
            }
            .nav-item {
                padding-left: 15px;
                padding-right: 15px;
                text-align: center;
            }
            .bg {
                background-image: url('compounding.jpg');
                background-color: rgba(0,0,0,0.2);
                background-blend-mode: darken;
                color: #fff;
                background-repeat: no-repeat;
                background-size: 100% 100%;
            }
            .bg2 {
                background-color: #eee;
                color: #333;
            }
            
            .con {
                font-size: 25px;
            }
            .table {
                font-size: 12px;
            }
            .cup {
                border-bottom: 10px solid #41adfa;
                border-top: 10px solid #41adfa;
                border-radius: 30px;
                padding-top: 30px;
                padding-bottom: 30px;
                font-weight: bold;
                font-size: 30px;
            }
            .autocomplete {
                position: relative;
            }
            
            .autocomplete-items {
                position: absolute;
                z-index: 100;
                background-color: #fff;
                top: 100%;
                left: 0;
            }
            
            .autocomplete-items div:hover {
                background-color: #e9e9e9;
                cursor: pointer;
            }
            .autocomplete-active {
                background-color: DodgerBlue !important;
                color: #eee;
                cursor: pointer;
            }
            .os {
                font-size: 1.2rem;
            }
            input, button, textarea, select {
                margin-top: 5px;
                margin-bottom: 5px;
            }
            .tp {
                position: fixed;
                z-index:10;
                margin-top: 0px;
                width: 100%;
                border-bottom: 1px solid #ddd;
            }
            .tpe a{
                text-decoration: none;
                font-weight: bold;
                color: #222;
                font-size: 16px;
            }
            .tpe {
                text-align: center;
                padding-top: 16px;
                padding-bottom: 16px;
                background-color: #fff;
                opacity: 0.9;
            }
            .fl {
                text-align: center;
                background-color: #fff;
                opacity: 0.9;
            }
            .lf {
                text-align: left;
                background-color: #fff;
                opacity: 0.9;
            }
            .tooltip {
                position: relative;
                display: inline-block;
                border-bottom: 1px dotted black;
            }
            
            .tooltip .tooltiptext {
                visibility: hidden;
                width: 120px;
                background-color: #555;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px 0;
                position: absolute;
                z-index: 1;
                bottom: 125%;
                left: 50%;
                margin-left: -60px;
                opacity: 0;
                transition: opacity 0.3s;
            }
            
            .tooltip .tooltiptext::after {
                content: "";
                position: absolute;
                top: 100%;
                left: 50%;
                margin-left: -5px;
                border-width: 5px;
                border-style: solid;
                border-color: #555 transparent transparent transparent;
            }
            
            .tooltip:hover .tooltiptext {
                visibility: visible;
                opacity: 1;
            }
        </style>
        <script type="text/javascript" src="jquery.min.js"></script>
        <script type="text/javascript" src="bootstrap.min.js"></script>
        <script type="text/javascript" src="bootstrap.bundle.min.js"></script>
        <script type="text/javascript" src="DataTables-1.11.5/datatables.min.js"></script>
        <script type="text/javascript" src="js/bootstrap-datepicker.min.js"></script>
        <script type="text/javascript">
        
            $.fn.datepicker.defaults.format = "dd/mm/yyyy";
        
            $(document).ready(function(){
                var d = new Date();
                var n = d.getFullYear();
                $("#copyright").html("© Rx Compounding Pharmacy " + n);
                $("a").on('click', function(event) {
                    if (this.hash !== "") {
                        event.preventDefault();
                        var hash = this.hash;
                        $('html, body').animate({
                            scrollTop: $(hash).offset().top
                        }, 500, function(){
                            window.location.hash = hash;
                        });
                    }
                });
            });

            function subform(inp, val){
                document.getElementById("subinput").value = inp;
                document.getElementById("subvalue").value = val;
                document.getElementById("subform").submit();
            }

            function clone_group(){
                var $div = $('div[id^="topical_group_"]:last');
                var num = parseInt( $div.prop("id").match(/\d+/g), 10 ) + 1;
                var $klon = $div.clone().prop('id', 'topical_group_'+num);
                $klon.find(".active_ingredient").prop('id', 'active_ingredient_'+num);
                $klon.find(".active_ingredient_name").prop('id', 'active_ingredient_name_'+num);
                $klon.find(".favorite_constituents").prop('id', 'favorite_constituents_'+num);
                $klon.find(".add_fav").prop('id', 'add_fav_'+num);
                $klon.find(".rem_fav").prop('id', 'rem_fav_'+num);
                $klon.find(".strength").prop('id', 'strength_'+num);
                $klon.find("[data-type='per']").prop('id', 'strength_per_'+num);
                $klon.find(".del").css('visibility', 'visible');
                $klon.find(".add").css('visibility', 'hidden');
                $div.after($klon);
                document.getElementById('active_ingredient_name_'+num).value = "";
                document.getElementById('active_ingredient_'+num).value = "";
                document.getElementById('strength_'+num).value = "";
                autocomplete(document.getElementById('active_ingredient_name_'+num), names, ingreds, document.getElementById('active_ingredient_'+num), insur);
            }
            
            function goBack(){
                window.history.go(-2);
            }

            function autocomplete(inp, arr, arr2, inp2, arr3) {
                var currentFocus;
                inp.addEventListener("input", function(e) {
                    var a, b, i, val = this.value;
                    closeAllLists();
                    if (!val) {
                        return false;
                    }
                    currentFocus = -1;
                    a = document.createElement("DIV");
                    a.setAttribute("id", this.id + "autocomplete-list");
                    a.setAttribute("class", "autocomplete-items");
                    this.parentNode.appendChild(a);
                    var table = document.getElementById("insurance_table");
                    var row;
                    var cell;
                    for (i = 0; i < arr.length; i++) {
                        if (arr[i].substr(0, val.length).toUpperCase() == val.toUpperCase()) {
                            b = document.createElement("DIV");
                            b.innerHTML = "<strong>" + arr[i].substr(0, val.length) + "</strong>";
                            b.innerHTML += arr[i].substr(val.length);
                            b.innerHTML += "<input type='hidden' value='" + arr[i] + "'>";
                            b.innerHTML += "<input type='hidden' value='" + arr2[i] + "'>";
                            b.innerHTML += "<input type='hidden' value='" + arr3[i] + "'>";
                            b.addEventListener("click", function(e) {
                                inp.value = this.getElementsByTagName("input")[0].value;
                                inp2.value = this.getElementsByTagName("input")[1].value;
                                if (this.getElementsByTagName("input")[2].value != "" && this.getElementsByTagName("input")[2].value != null){
                                    row = table.insertRow(-1);
                                    cell = row.insertCell(0);
                                    cell.innerHTML = this.getElementsByTagName("input")[0].value;
                                    var arre = this.getElementsByTagName("input")[2].value.split('_');
                                    for (k = 0; k < arre.length - 1; k++) {
                                        cell = row.insertCell(k+1);
                                        cell.innerHTML = arre[k];
                                    }
                                }
                                closeAllLists();
                            });
                            a.appendChild(b);
                        }
                    }
                });
                inp.addEventListener("keydown", function(e) {
                    var x = document.getElementById(this.id + "autocomplete-list");
                    if (x) x = x.getElementsByTagName("div");
                    if (e.keyCode == 40) {
                        currentFocus++;
                        addActive(x);
                    } else if (e.keyCode == 38) {
                        currentFocus--;
                        addActive(x);
                    } else if (e.keyCode == 13) {
                        e.preventDefault();
                        if (currentFocus > -1) {
                            if (x) x[currentFocus].click();
                        }
                    }
                });

                function addActive(x) {
                    if (!x) return false;
                    removeActive(x);
                    if (currentFocus >= x.length) currentFocus = 0;
                    if (currentFocus < 0) currentFocus = (x.length - 1);
                    x[currentFocus].classList.add("autocomplete-active");
                }

                function removeActive(x) {
                    for (var i = 0; i < x.length; i++) {
                        x[i].classList.remove("autocomplete-active");
                    }
                }

                function closeAllLists(elmnt) {
                    var x = document.getElementsByClassName("autocomplete-items");
                    for (var i = 0; i < x.length; i++) {
                        if (elmnt != x[i] && elmnt != inp) {
                            x[i].parentNode.removeChild(x[i]);
                        }
                    }
                }
                document.addEventListener("click", function(e) {
                    closeAllLists(e.target);
                });
            }
            function putfav(inp)
            {
                var cur = inp.getAttribute('id');
                cur = cur.split("_")[2];
                document.getElementById('active_ingredient_name_'+cur).value = inp.value.split("_")[0];
                document.getElementById('active_ingredient_'+cur).value = inp.value;
            }
            function add_to_favorites(inp, cat, mix){
                var cur = inp.getAttribute('id');
                cur = cur.split("_")[2];
                var inp_name = document.getElementById('active_ingredient_name_'+cur).value;
                var inp_value = document.getElementById('active_ingredient_'+cur).value;
                $.get("ajax_2.php?nam=" + inp_name + "&val=" + inp_value + "&cat=" + cat + "&mix=" + mix, function(data){
                    if(data == "yes"){
                        alert("Favorite added");
                        document.getElementById('favorite_constituents_'+cur).value
                        var option = document.createElement("option");
                        option.text =  inp_name;
                        option.value = inp_value;
                        document.getElementById('favorite_constituents_'+cur).add(option);
                    }
                    if(data == "no"){
                        alert("Favorite already exists");
                    }
                });
            }
            function rem_favorite(inp, cat, mix){
                var cur = inp.getAttribute('id');
                cur = cur.split("_")[2];
                var inp_name = document.getElementById('favorite_constituents_'+cur).value.split("_")[0];
                var inp_value = document.getElementById('favorite_constituents_'+cur).value;
                $.get("ajax_3.php?nam=" + inp_name + "&val=" + inp_value + "&cat=" + cat + "&mix=" + mix, function(data){
                    if(data == "ok"){
                        alert("Favorite removed");
                        document.getElementById('favorite_constituents_'+cur).value = inp_value;
                        document.getElementById('favorite_constituents_'+cur).remove(document.getElementById('favorite_constituents_'+cur).selectedIndex);
                    } else {
                        alert("Something went wrong");
                    }
                });
            }
        </script>
        
    </head>

    <body id="page-top">
        <?php
            if (!isset($_SESSION['customer']) && !isset($_SESSION['admin'])) {
        ?>

       <div class="tp">
            <div class="lf">
                <a href="https://rxcompounding.ca"><img style="height: 60px; margin-top: 10px; margin-bottom: 10px; margin-left: 10px;" src="big_logo.svg" /></a>
            </div>
            <div class="fl" style="width: 100%;">
                <div class="tpe" style="display: inline-block; width: 15%;"><a href="#about-us">About Us</a></div>
                <div class="tpe" style="display: inline-block; width: 10%;"><a href="Agreement.pdf" target="_blank">Agreement</a></div>
                <div class="tpe" style="display: inline-block; width: 23%;"><a href="compound_order_form.pdf" target="_blank">Compound Order Form</a></div>
                <div class="tpe" style="display: inline-block; width: 23%;"><a href="Credit-Card-Authorization.pdf" target="_blank">Credit Card Authorization</a></div>
                <div class="tpe" style="display: inline-block; width: 10%;"><a href="#login">Login</a></div>
                <div class="tpe" style="display: inline-block; width: 15%;"><a href="#contact-us">Contact Us</a></div>
            </div>
        </div>

        <main role="main">
            <div class="text-center pad-2 col-md-12" style="padding-top: 140px;">
                <!-- <a class="btn btn-lg btn-outline-light" href="#login">Place an Order</a> -->
                <style>
                    .side-container{
                        border: 2px solid #777;
                        border-radius: 10px;
                        padding: 30px;
                        margin: 20px;
                        text-align: left;
                        font-size: 25px;
                        line-height: 50px;
                    }
                    .cap-head {
                        background-color: #ddd;
                        opacity: 0.7;
                    }
                    .carousel-inner {
                        padding-left: 35%;
                        padding-right: 35%;
                    }
                </style>
                <div class="row">
                    <div class="col-md-12">
                        <h2>Technological Resources</h2>
                        <div id="myCarousel" class="carousel slide carousel-dark" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                <div class="carousel-item active">
                                    <img class="d-block w-100" src="slider/image_1.png" alt="">
                                    <h5>Mortar Grinder RM 200</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_2.png" alt="">
                                    <h5>Samix Mixer</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_3.png" alt="">
                                    <h5>STS-7 Ointment tube sealer</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_4.png" alt="">
                                    <h5>MAZ Mixer</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_5.png" alt="">
                                    <h5>Profiller 3700 Capsule Filling Device</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_6.png" alt="">
                                    <h5>QuartetRx Machine</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_7.png" alt="">
                                    <h5>Promill Ointment Miller</h5>
                                </div>
                                <div class="carousel-item">
                                    <img class="d-block w-100" src="slider/image_8.png" alt="">
                                    <h5>Air Cushion Machine</h5>
                                </div>
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#myCarousel" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#myCarousel" data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pad-2 col-md-12 bg2" style="padding-top: 140px;" id="about-us">
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                        <h2>About Us</h2>
                        <p>
                            At Rx Compounding Pharmacy, we provide the highest quality medications customized to the needs of your patients.
                            Compounding facility, policies and procedures are adapted as per the requirements and standards provided by NAPRA and Alberta College of Pharmacy.
                        </p>
                        <p>
                            This state of the art, <b>COMPOUNDING-ONLY FACILITY</b> is newly built, where qualified and trained pharmacists perform quality assurance
                            and quality control at every step of compounding.
                        </p>
                        <p>
                            It is highly important for us to prepare <b>EFFECTIVE</b> medication that reaches <b>EFFICIENTLY</b> to your doorstep,
                            so that your patient's health needs are met <b>PROMPTLY</b>.
                        </p>
                        Following are some of the forms of our finished products:
                        <ul>
                            <li>
                                Creams, Gels, Lotions & Ointments
                            </li>
                            <li>
                                Transdermal Creams & Gels
                            </li>
                            <li>
                                Oral Solutions & Suspensions
                            </li>
                            <li>
                                Suppositories
                            </li>
                            <li>
                                Troches & Lozenges
                            </li>
                            <li>
                                Gummies & Lollipops
                            </li>
                            <li>
                                Capsules (Gelatin Based & Vegetarian Shells)
                            </li>
                        </ul>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
            <div class="pad-2 col-md-12 bg" style="padding-top: 140px;" id="login">
                <h2>Log In</h2>
                <div class="row">
                    <div class="col-md-4"></div>
                    <div class="col-md-4">
                        <form class="border rounded p-2" action="/#login" method="post">
                            <div class="form-group">
                                <label for="loginUsername">Username</label>
                                <input type="text" class="form-control form-control-sm" name="loginUsername" placeholder="Enter Username" required>
                            </div>
                            <div class="form-group">
                                <label for="loginPassword">Password</label>
                                <input type="password" class="form-control form-control-sm" name="loginPassword" placeholder="Enter Password" required>
                            </div>
                            <div class="mx-auto">
                                <button type="submit" class="btn btn-sm btn-primary">Log In</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-4"></div>
                </div>
            </div>
            <div class="pad-2 col-md-12" style="padding-top: 140px;" id="contact-us">
                <h2>Contact Us</h2>
                <div class="row">
                    <div class="col-md-1"></div>
                    <div class="col-md-3" style="text-align: center;">
                        <i class="fas fa-map-marker-alt con"></i><br />
                        Unit 208, 1803 91 Street SW<br />
                        Edmonton, Alberta, Canada<br />
                        T6X0W8<br /><br />
                        <i class="fas fa-phone con"></i><br />
                        Ph: 780-760-7712<br /><br />
                        <i class="fas fa-fax con"></i><br />
                        Fax: 780-760-7713<br /><br />
                        <!--
                        <i class="fas fa-mobile-alt con"></i><br />
                        Mob: 780-288-3916<br /><br />
                        -->
                        <i class="fas fa-envelope con"></i><br />
                        <span style="font-size: 90%;">rxcompoundingpharmacy@gmail.com</span>
                    </div>
                    <div class="col-md-2">
                        <b style="font-size: 24px;">Licensee</b><br />
                        Rabea Ijaz<br />
                        <?php
                            $result = $conn->query("select * from license");
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    if ($row['item'] == "name") { $license_file_name = $row['license']; }
                                    if ($row['item'] == "file") { $license_file_file = $row['license']; }
                                }
                                echo "ACP License: <b><a href='" . $license_file_file . "' target='_blank'>" . $license_file_name . "</a></b><br />";
                            }
                        ?>
                        Dealer's License: <b>6-1367</b><br /><br />
                    </div>
                    <div class="col-md-2">
                        <b style="font-size: 24px;">Business Hours</b> <small id="emailHelp" class="form-text text-muted">(Not for patients)*</small>
                        Monday - Friday<br />
                        9:00 AM - 5:00 PM<br />
                        Saturday - Sunday and Stat Holidays<br />
                        Closed<br /><br />
                        <small id="emailHelp" class="form-text text-muted">* We are non-community compounding pharmacy. For your compounding needs, please contact your community pharmacist.</small>
                    </div>
                    <div class="col-md-3">
                        <form action="/#contact-us" method="post">
                            <div class="form-group">
                                <label for="contactName">Name</label>
                                <input type="text" class="form-control form-control-sm" id="contactName" name="contactName" aria-describedby="emailHelp" placeholder="Enter name" required>
                            </div>
                            <div class="form-group">
                                <label for="contactEmail">Email address</label>
                                <input type="email" class="form-control form-control-sm" id="contactEmail" name="contactEmail" aria-describedby="emailHelp" placeholder="Enter email" required>
                                <small id="emailHelp" class="form-text text-muted">We'll never share your email with anyone else.</small>
                            </div>
                            <div class="form-group">
                                <label for="contactMessage">Message</label>
                                <textarea class="form-control form-control-sm" id="contactMessage" name="contactMessage" rows="4" required></textarea>
                            </div>
                            <div class="mx-auto">
                                <button type="submit" class="btn btn-sm btn-primary">Submit</button>
                            </div>
                        </form>
                        <?php
                            if (isset($_POST['contactName'])) {
                                $msg = "Name: " . $_POST['contactName'] . "\n";
                                $msg .= "Email: " . $_POST['contactEmail'] . "\n";
                                $msg .= "Message: " . $_POST['contactMessage'];
                                $headers = "From: admin@rxcompounding.ca" . "\r\n" .
                                "Reply-To: admin@rxcompounding.ca" . "\r\n" .
                                "X-Mailer: PHP/" . phpversion();
                                mail("pharmacyrxcompounding@gmail.com", "Contact Message", $msg, $headers);
                                echo "<script>alert('Your message has been sent to the support team.');</script>";
                            }
                        ?>
                    </div>
                    <div class="col-md-1"></div>
                </div>
                <div class="row">
                    <div class="col-md-1"></div>
                    <div class="col-md-10">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1188.9408287887463!2d-113.47907998688174!3d53.416942579627744!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x53a01c26f7913f91%3A0xc22002db54180570!2s1803%2091%20St%20SW%20%23208%2C%20Edmonton%2C%20AB%20T6X%200W8%2C%20Canada!5e0!3m2!1sen!2s!4v1632414613125!5m2!1sen!2s" style="border:0; position: relative; height: 300px; width: 100%; margin-top:10px;" allowfullscreen="" loading="lazy"></iframe>    
                    </div>
                    <div class="col-md-1"></div>
                </div>
            </div>
        </main>
        <?php
            }
            if (isset($_SESSION['customer'])) {
        ?>
        
        <div class="modal fade text-left" id="sectionDetailx" tabindex="-1" role="dialog" aria-labelledby="sectionDetailLabelx" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">My Profile</h5>
                    </div>
                    <div class="modal-body px-4">
                        <b>Account Number: </b><span><?php echo $_SESSION['account']; ?></span><br />
                        <b>Detail: </b><span><?php echo $_SESSION['details']; ?></span>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="modal fade text-left" id="sectionDetaily" tabindex="-1" role="dialog" aria-labelledby="sectionDetailLabely" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Support</h5>
                    </div>
                    <div class="modal-body px-4">
                        <b>Address: </b><span>Unit 208, 1803 91 Street SW, Edmonton, Alberta, Canada T6X0W8</span><br />
                        <b>Phone: </b><span>780-760-7712</span><br />
                        <b>Fax: </b><span>780-760-7713</span><br />
                        <b>Email: </b><span>rxcompoundingpharmacy@gmail.com</span>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="tp">
            <div class="lf">
                <a href="https://rxcompounding.ca"><img style="height: 60px; margin-top: 10px; margin-bottom: 10px; margin-left: 10px;" src="big_logo.svg" /></a>
            </div>
            <div style="position: absolute; top: 5px; right: 10vw; font-size: 17px;">
                <span>Welcome <?php echo $_SESSION['customer']; ?></span>&nbsp;&nbsp;|&nbsp;&nbsp;<a href="#" data-bs-toggle="modal" data-bs-target="#sectionDetailx">My Profile</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a href="#" data-bs-toggle="modal" data-bs-target="#sectionDetaily">Support</a>&nbsp;&nbsp;|&nbsp;&nbsp;<a href="#" onclick="subform('logout')">Logout</a>
            </div>
            <div class="fl" style="width: 100%;">
                <div class="tpe" style="width: 15%; display: inline-block"><a href="#" onclick="subform('about_us')">About Us</a></div>
                <div class="tpe" style="width: 20%; display: inline-block"><a href="#" onclick="showmen()">Place Order</a></div>
                <div class="tpe" style="width: 20%; display: inline-block"><a href="#" onclick="subform('list_orders')">Order History</a></div>
                <div class="tpe" style="width: 25%; display: inline-block"><a href="#" onclick="subform('list_completed_orders')">Completed Orders</a></div>
                <div class="tpe" style="width: 15%; display: inline-block"><a href="#" onclick="subform('receipts')">Receipts</a></div>
            </div>
        </div>

        <style>
            .hpbtn1, .hpbtn2, .hpbtn3, .hpbtn4, .hpbtn5, .hpbtn6, .hpbtn7, .hpbtn8 {
                color: #fff;
                padding: 15px;
                width: 200px;
                font-size: 18px;
                letter-spacing: 1px;
                border-radius: 10px;
                display: inline-block;
                margin: 10px;
                transition: all .2s ease-in-out;
                line-height: 1.5;
                font-family: GibsonFont;
                text-rendering: optimizeLegibility;
                cursor: pointer;
            }
            .hpbtnx {
                color: #000;
                padding: 12px;
                width: 100%;
                font-size: 16px;
                letter-spacing: 1px;
                border-radius: 10px;
                display: inline-block;
                margin: 8px;
                transition: all .2s ease-in-out;
                line-height: 1.3;
                font-family: GibsonFont;
                text-rendering: optimizeLegibility;
                cursor: pointer;
            }
            .hpbtn1 { background-color: #C700FF; }
            .hpbtn2 { background-color: #9C00FF; }
            .hpbtn3 { background-color: #7000FF; }
            .hpbtn4 { background-color: #3B00FF; }
            .hpbtn5 { background-color: #0050FF; }
            .hpbtn6 { background-color: #007BFF; }
            .hpbtn7 { background-color: #00A3FF; }
            .hpbtn8 { background-color: #00B8FF; }
            .hpbtn1:hover, .hpbtn2:hover, .hpbtn3:hover, .hpbtn4:hover, .hpbtn5:hover, .hpbtn6:hover, .hpbtn7:hover, .hpbtn8:hover {
                transform: scale(2);
                color: #fff;
            }
            #men {
                display: none;
                position: fixed;
                width: 100%;
                z-index: 11;
                margin-top: 15vh;
                text-align: center;
                padding-left: 20%;
                padding-right: 20%;
            }
        </style>
        <script>
            function showmen() {
                document.getElementById('men').style.display = "block";
            }
            function hidemen() {
                document.getElementById('men').style.display = "none";
            }
        </script>
        <div id="men">
            <div class="col-md-12" style="border: 2px solid #000; border-radius: 15px; background-color: #fff; padding-bottom: 20px;">
                <div style="height: 30px; text-align: right; width: 100%; padding-right: 10px; padding-top: 5px;">
                    <i class="fas fa-window-close" style="color: #000; font-size: 25px; cursor: pointer;" onclick="hidemen();"></i>
                </div>
                <h2>Place Order</h2>
                <?php
                    $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $allow_topical = $row['allow_topical'];
                            $allow_topical_hrt = $row['allow_topical_hrt'];
                            $allow_capsule = $row['allow_capsule'];
                            $allow_oral_liquid = $row['allow_oral_liquid'];
                            $allow_smla = $row['allow_smla'];
                            $allow_others = $row['allow_others'];
                            $allow_bulk_order = $row['allow_bulk_order'];
                            $allow_prescription = $row['allow_prescription'];
                        }
                    }
                ?>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8 text-center">
                        <?php if($allow_topical == 1){ ?><a href="#" class="hpbtn1" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><?php } ?>
                        <?php if($allow_smla == 1){ ?><a href="#" class="hpbtn2" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><?php } ?>
                        <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtn3" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><?php } ?>
                        <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtn4" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><?php } ?>
                        <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtn5" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><?php } ?>
                        <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtn6" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><?php } ?>
                        <?php if($allow_others == 1){ ?><a href="#" class="hpbtn7" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><?php } ?>
                        <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtn8" style="text-decoration: none;" onclick="subform('upload_prescription')">Upload Prescription</a><?php } ?>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </div>
        
        <?php if (!isset($_GET['subinput']) || (isset($_GET['subinput']) && $_GET['subinput'] == "about_us")) { ?>
            <main role="main">
                <div class="pad-2 col-md-12" style="padding-top: 140px;" id="about-us">
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <h2>About Us</h2>
                            <p>
                                At Rx Compounding Pharmacy, we provide the highest quality medications customized to the needs of your patients.
                                Compounding facility, policies and procedures are adapted as per the requirements and standards provided by NAPRA and Alberta College of Pharmacy.
                            </p>
                            <p>
                                This state of the art, <b>COMPOUNDING-ONLY FACILITY</b> is newly built, where qualified and trained pharmacists perform quality assurance
                                and quality control at every step of compounding.
                            </p>
                            <p>
                                It is highly important for us to prepare <b>EFFECTIVE</b> medication that reaches <b>EFFICIENTLY</b> to your doorstep,
                                so that your patient's health needs are met <b>PROMPTLY</b>.
                            </p>
                            Following are some of the forms of our finished products:
                            <ul>
                                <li>
                                    Creams, Gels, Lotions & Ointments
                                </li>
                                <li>
                                    Transdermal Creams & Gels
                                </li>
                                <li>
                                    Oral Solutions & Suspensions
                                </li>
                                <li>
                                    Suppositories
                                </li>
                                <li>
                                    Troches & Lozenges
                                </li>
                                <li>
                                    Gummies & Lollipops
                                </li>
                                <li>
                                    Capsules (Gelatin Based & Vegetarian Shells)
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
                <div class="pad-2 col-md-12" style="padding-top: 140px;" id="contact-us">
                    <h2>Contact Us</h2>
                    <div class="row">
                        <div class="col-md-1"></div>
                        <div class="col-md-3" style="text-align: center;">
                            <i class="fas fa-map-marker-alt con"></i><br />
                            Unit 208, 1803 91 Street SW<br />
                            Edmonton, Alberta, Canada<br />
                            T6X0W8<br /><br />
                            <i class="fas fa-phone con"></i><br />
                            Ph: 780-760-7712<br /><br />
                            <i class="fas fa-fax con"></i><br />
                            Fax: 780-760-7713<br /><br />
                            <!--
                            <i class="fas fa-mobile-alt con"></i><br />
                            Mob: 780-288-3916<br /><br />
                            -->
                            <i class="fas fa-envelope con"></i><br />
                            <span style="font-size: 90%;">rxcompoundingpharmacy@gmail.com</span>
                        </div>
                        <div class="col-md-2">
                            <b style="font-size: 24px;">Licensee</b><br />
                            Rabea Ijaz<br />
                            ACP License: <b>4008</b><br />
                            Dealer's License: <b>6-1367</b><br />
                        </div>
                        <div class="col-md-2">
                            <b style="font-size: 24px;">Open Hours</b> <small id="emailHelp" class="form-text text-muted">(Not for patients)*</small>
                            Monday - Friday<br />
                            9:00 AM - 5:00 PM<br />
                            Saturday - Sunday and Stat Holidays<br />
                            Closed<br /><br />
                            <small id="emailHelp" class="form-text text-muted">* We are non-community compounding pharmacy. For your compounding needs, please contact your community pharmacist.</small>
                        </div>
                        <div class="col-md-3">
                            <form action="/#contact-us" method="post">
                                <div class="form-group">
                                    <label for="contactName">Name</label>
                                    <input type="text" class="form-control form-control-sm" id="contactName" name="contactName" aria-describedby="emailHelp" placeholder="Enter name" required>
                                </div>
                                <div class="form-group">
                                    <label for="contactEmail">Email address</label>
                                    <input type="email" class="form-control form-control-sm" id="contactEmail" name="contactEmail" aria-describedby="emailHelp" placeholder="Enter email" required>
                                    <small id="emailHelp" class="form-text text-muted">We'll never share your email with anyone else.</small>
                                </div>
                                <div class="form-group">
                                    <label for="contactMessage">Message</label>
                                    <textarea class="form-control form-control-sm" id="contactMessage" name="contactMessage" rows="4" required></textarea>
                                </div>
                                <div class="mx-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">Submit</button>
                                </div>
                            </form>
                            <?php
                                if (isset($_POST['contactName'])) {
                                    $msg = "Name: " . $_POST['contactName'] . "\n";
                                    $msg .= "Email: " . $_POST['contactEmail'] . "\n";
                                    $msg .= "Message: " . $_POST['contactMessage'];
                                    $headers = "From: admin@rxcompounding.ca" . "\r\n" .
                                    "Reply-To: admin@rxcompounding.ca" . "\r\n" .
                                    "X-Mailer: PHP/" . phpversion();
                                    mail("pharmacyrxcompounding@gmail.com", "Contact Message", $msg, $headers);
                                    echo "<script>alert('Your message has been sent to the support team.');</script>";
                                }
                            ?>
                        </div>
                        <div class="col-md-1"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-1"></div>
                        <div class="col-md-10">
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1188.9408287887463!2d-113.47907998688174!3d53.416942579627744!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x53a01c26f7913f91%3A0xc22002db54180570!2s1803%2091%20St%20SW%20%23208%2C%20Edmonton%2C%20AB%20T6X%200W8%2C%20Canada!5e0!3m2!1sen!2s!4v1632414613125!5m2!1sen!2s" style="border:0; position: relative; height: 300px; width: 100%; margin-top:10px;" allowfullscreen="" loading="lazy"></iframe>    
                        </div>
                        <div class="col-md-1"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_topical") {
            if(isset($_GET['subvalue'])){
                $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $order = $row;
                        break;
                    }
                }
            }
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee_topical = $row["shipping_fee_topical"];
                    $dispensing_fee_topical = $row["dispensing_fee_topical"];
                    $markup_topical = $row["markup_topical"];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
        ?>
            <script>
                function calOrderTopical(){
                    if(
                        $('#topical_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var compound_name = $("#compound_name").val();
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'><br />";
                        summary += "<b>Compound Name:</b> " + compound_name + "<br />";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = parseInt($("#topical_quantity").val());
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0.0;
                        var apis = "";
                        var strn = "";
                        var tmprt = 0;
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "%_";
                            stren = parseFloat($('.strength')[i].value);
                            amt = ((parseFloat(stren) / 100) * quantity).toFixed(2);
                            rate = ((parseFloat(iter[1]) / parseFloat(iter[2])) * amt).toFixed(2);
                            tot += stren;
                            price += parseFloat(rate);
                            tmprt += parseFloat(rate);
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + "%</td><td>" + amt + "gm</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var base = $("#topical_base").val().split("_");
                        $("#base").val(base[0]);
                        var base_stren = 100 - tot;
                        var base_amt = (parseFloat((base_stren / 100) * quantity)).toFixed(2);
                        var base_rate = (parseFloat((base[1] / base[2]) * base_amt)).toFixed(2);
                        price += parseFloat(base_rate);
                        summary += "<tr><td>" + base[0] + "</td><td>Base</td><td>" + base_stren + "%</td><td>" + base_amt + "gm</td></tr>";
                        var packaging = $("#topical_packaging").val().split("_");
                        $("#packaging").val(packaging[0]);
                        //var pac_req = Math.ceil(quantity / packaging[2]);
                        //var pac_rate = pac_req * packaging[1];
                        var pac_rate = (parseFloat(packaging[1])).toFixed(2);
                        price += parseFloat(pac_rate);
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + "gm<br />";
                        //summary += "<b>Packaging:</b> " + packaging[0] + " --- " + pac_req + " pieces" + "<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + "<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var del = 0;
                        //if($('input[name="topical_delivery"]:checked').val() == "delivery"){
                            //del = 7;
                        //}
                        price += del;
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup = <?php echo $markup_topical; ?>;
                        var disp = <?php echo $dispensing_fee_topical; ?>;
                        var ship = <?php echo $shipping_fee_topical; ?>;
                        $.get("ajax.php?ing=" + ing + "&qty=" + quantity + "&mt=topical", function(data){
                            //alert("Ingredient Rate: " + tmprt + "\nBase Rate: " + base_rate + "\nPackaging Rate: " + pac_rate + "\nMarkup Percentage: " + markup + "\nMarkup: " + ((markup / 100) * price) + "\nDispensing Fee: " + disp + "\nShipping Fee: " + ship + "\nLabour Cost: " + data);
                            price = parseFloat(price) + parseFloat(data);
                            price += ((markup / 100) * price);
                            price += disp;
                            price += ship;
                            price = (parseFloat(price)).toFixed(2);
                            $('#topical_span').html(summary);
                            $('#topical_base_price').val(price);
                            $('#topical_price_span').html(price);
                            $('#topical_price').val(price);
                            var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                            rrp = (parseFloat(rrp)).toFixed(2);
                            $('#topical_rrp_span').html(rrp);
                            $('#topical_rrp').val(rrp);
                            $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                            if(tot >= 100){
                                alert("API concentration should be less than 100%");
                            } else {
                                showSummary();
                            }
                        });
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op){
                    var x = $("#orderCount").val();
                    if(op == "add")
                    {
                    $("#orderCount").val(+x + 1);
                    }
                    else if(op == "sub")
                    {
                    if(+x - 1 < 1)
                    {
                        return;
                    }
                    $("#orderCount").val(+x - 1);
                    }
                    orderCountChanged();
                }

                function orderCountChanged()
                {
                    var basePrice = $("#topical_base_price").val();
                    var orderCount = $("#orderCount").val();
                    basePrice = parseFloat(basePrice.replace(/,/g, ''));
                    orderCount = parseFloat(orderCount.replace(/,/g, ''));
                    var newPrice = basePrice * orderCount;
                    $("#topical_price_span").text(newPrice.toFixed(2));
                    $('#topical_price').val(newPrice.toFixed(2));
                }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['topical_submit'])) { ?>
                    <h2>Topicals</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #C700FF; color: #fff;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['topical_submit'])) { ?>
                            <form class="border rounded p-2" id="topical_form" action="" method="post">
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="contact_nam" class="font-weight-bold">Contact Name</label>
                                            <div class="input-group input-group-sm" id="contact_nam">
                                                <input class="form-control form-control-sm"
                                                name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="compound_nam" class="font-weight-bold">Compound Name</label>
                                            <div class="input-group input-group-sm" id="compound_nam">
                                                <input class="form-control form-control-sm"
                                                name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                            <div class="input-group input-group-sm" id="topical_quan">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">gm</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="final_for" class="font-weight-bold">Final Form</label>
                                            <div class="input-group input-group-sm" id="final_for">
                                                <select class="form-control form-control-sm" name="final_form_option" id="final_form_option">
                                                    <option value="">Select Final Form</option>
                                                    <option value="Cream" <?php if($order['final_form'] == "Cream"){echo "selected";} ?>>Cream</option>
                                                    <option value="Ointment" <?php if($order['final_form'] == "Ointment"){echo "selected";} ?>>Ointment</option>
                                                    <option value="Gel" <?php if($order['final_form'] == "Gel"){echo "selected";} ?>>Gel</option>
                                                    <option value="Lotion" <?php if($order['final_form'] == "Lotion"){echo "selected";} ?>>Lotion</option>
                                                    <option value="" onclick="cleartx();">Or Type Final Form</option>
                                                </select>
                                                <input style="display: none;" onchange="clearop();" class="form-control form-control-sm" name="final_form_text" id="final_form_text" placeholder="Or Type Final Form" 
                                                <?php if(isset($order) && $order['final_form'] != "Cream" && $order['final_form'] != "Ointment" && $order['final_form'] != "Gel" && $order['final_form'] != "Lotion"){echo "value=\"".$order['final_form']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        function clearop(){ if(document.getElementById("final_form_text").value == "") { document.getElementById("final_form_option").style.display = "block"; document.getElementById("final_form_text").style.display = "none"; document.getElementById("final_form_option").value = ""; } }
                                        function cleartx(){ document.getElementById("final_form_option").style.display = "none"; document.getElementById("final_form_text").style.display = "block"; document.getElementById("final_form_text").value = ""; }
                                    </script>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                    </div>
                                </div>
                                <div class="form-group row mn">
                                    <script>
                                        var ingreds = [];
                                        var names = [];
                                        var insur = [];
                                        <?php
                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                    ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                    ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                }
                                            }
                                        ?>
                                    </script>
                                    <?php
                                        if(isset($order)){
                                            $apis = explode("_", $order['api']);
                                            $strn = explode("_", $order['strength']);
                                            for($i = 0; $i < count($apis) - 1; $i++){
                                                $j = $i + 1;
                                                ?>
                                                <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                    <div class="col-md-4">
                                                        <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'];
                                                                }
                                                            }
                                                        }
                                                        ?>" required />
                                                        <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                }
                                                            }
                                                        }
                                                        ?>" />
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn[$i])."\""; ?>>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">%</span>
                                                            </div>&nbsp;
                                                            <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?> onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                            <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                <option value="">Favorites</option>
                                                                <?php
                                                                    $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'topical' and customer = '" . $_SESSION['customer'] . "'");
                                                                    if ($result->num_rows > 0) {
                                                                        while($row = $result->fetch_assoc()) {
                                                                            echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                        }
                                                                    }
                                                                ?>
                                                            </select>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'topical')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'topical')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <script>
                                                    autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                </script>
                                            <?php
                                            }
                                        }
                                        if(!isset($order)){
                                    ?>
                                    <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                        <div class="col-md-4">
                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                            <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                        </div>
                                        <div class="col-md-8">
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0" autocomplete="off" class=" form-control form-control-sm strength"
                                                    id="strength_1" placeholder="Strength" required>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">%</span>
                                                </div>&nbsp;
                                                <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                    <option value="">Favorites</option>
                                                    <?php
                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'topical' and customer = '" . $_SESSION['customer'] . "'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                            }
                                                        }
                                                    ?>
                                                </select>
                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'topical')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'topical')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"), insur);
                                    </script>
                                    <?php } ?>
                                </div>
                                <div class="row my-2 mn">
                                    <div class="col-md-8">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="topical_base_div" class="font-weight-bold">Base</label>
                                                <script>
                                                    var bases = [];
                                                    var base_names = [];
                                                    var insurb = [];
                                                    <?php
                                                        $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                ?> bases.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                                ?> base_names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                                ?> insurb.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                            }
                                                        }
                                                    ?>
                                                </script>
                                                <div class="input-group input-group-sm mb-2" id="topical_base_div">
                                                    <input type="text" autocomplete="off" class="form-control form-control-sm" id="topical_base_name"
                                                    value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if(isset($order) && $order['base'] == $row['name']){
                                                                        echo $row['name'];
                                                                    }
                                                                }   
                                                            }
                                                            ?>" required />
                                                    <input type="hidden" id="topical_base"
                                                    value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if(isset($order) && $order['base'] == $row['name']){
                                                                        echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                    }
                                                                }   
                                                            }
                                                            ?>" />
                                                    <script>
                                                        autocomplete(document.getElementById("topical_base_name"), base_names, bases, document.getElementById("topical_base"), insurb);
                                                    </script>
                                                </div>
                                            </div>
                                            <script>
                                                function chgImg(){
                                                    var inp = $("#topical_packaging").val().split("-|-");
                                                    inp = inp[1];
                                                    document.getElementById("chg").src = inp;
                                                }
                                            </script>
                                            <div class="col-md-6">
                                                <label for="topical_packaging_div" class="font-weight-bold">Packaging</label>
                                                <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                    <select class="form-control form-control-sm" id="topical_packaging"  onchange="chgImg()" required>
                                                        <option value="">Select Packaging</option>
                                                        <?php
                                                            $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                    if(isset($order) && $order['packaging'] == $row['name']){echo " selected=\"selected\" ";}
                                                                    echo ">" . $row['name'] . "</option>";
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                    <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                    <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                <br />
                                                <button type="button" class="btn btn-sm btn-primary" onclick="calOrderTopical();">Next <i class="fas fa-arrow-right"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <img style="width: 100%;" id="chg" src="" />
                                    </div>
                                </div>
                                <div class="row my-2 su" style="display: none;">
                                    <div class="col-md-12" style="font-size: 14px;">
                                        <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                        <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                        <input type="hidden" name="topical_price" id="topical_price" value="" />
                                        <input type="hidden" name="apis" id="apis" value="" />
                                        <input type="hidden" name="strn" id="strn" value="" />
                                        <input type="hidden" name="base" id="base" value="" />
                                        <input type="hidden" name="packaging" id="packaging" value="" />
                                        <input type="hidden" name="signature_data" id="signature_data">
                                        <span id="topical_span"></span>
                                        
                                        <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                            <span style=" font-weight: bold;">Patient Cost: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                            <span id="disp_span"></span><br /><br />
                                            <span style="color: #800000; font-weight: bold;">Pharmacy Cost: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                        </div>
                                        <br />
                                        <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                        </label>
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                        </label>
                                        <script>
                                            function toggleCheckbox(selected) {
                                                const yes = document.getElementById('yesBox');
                                                const no = document.getElementById('noBox');
                                                if (selected === 'yes') {
                                                    yes.checked = true;
                                                    no.checked = false;
                                                    document.getElementById('topical_submit').disabled = true;
                                                    document.getElementById('sig').style.display = 'inline';
                                                } else {
                                                    no.checked = true;
                                                    yes.checked = false;
                                                    document.getElementById('topical_submit').disabled = false;
                                                    document.getElementById('sig').style.display = 'none';
                                                }
                                            }
                                        </script>
                                        <div id="sig" style="display: none;">
                                            <br />
                                            Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                            Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                            License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                            Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                            <button type="button" onclick="clearCanvas()">Clear</button>
                                            <button type="button" onclick="prepareSignature()">Save</button>
                                            <script>
                                                const canvas = document.getElementById('signature-pad');
                                                const ctx = canvas.getContext('2d');
                                                let drawing = false;
                                                canvas.addEventListener('mousedown', (e) => {
                                                    drawing = true;
                                                    ctx.beginPath();
                                                    ctx.moveTo(e.offsetX, e.offsetY);
                                                });
                                                canvas.addEventListener('mousemove', (e) => {
                                                    if (drawing) {
                                                        ctx.lineTo(e.offsetX, e.offsetY);
                                                        ctx.stroke();
                                                    }
                                                });
                                                canvas.addEventListener('mouseup', () => drawing = false);
                                                canvas.addEventListener('mouseleave', () => drawing = false);
                                                function clearCanvas() {
                                                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                }
                                                function prepareSignature() {
                                                    const dataURL = canvas.toDataURL('image/png');
                                                    document.getElementById('signature_data').value = dataURL;
                                                    document.getElementById('topical_submit').disabled = false;
                                                }
                                            </script>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-10"></div>
                                            <div class="col-md-2">
                                                <div class="input-group mb-3 float-right">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                    </div>
                                                    <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number" id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                    </div>
                                                    <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                <button type="submit" id="topical_submit" name="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                        <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                        $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($order['base'] == $row['name']){
                                                                    $inval = explode("_", $row['insurance_value']);
                                                                    echo "<tr>";
                                                                    echo "<td>" . $row['name'] . "</td>";
                                                                    for($f = 0; $f < count($inval) - 1; $f++){
                                                                        echo "<td>" . $inval[$f] . "</td>";
                                                                    }
                                                                    echo "</tr>";
                                                                }
                                                            }   
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide="datepicker" /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['topical_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    if($_POST['final_form_text'] != "") { $final_form = $_POST['final_form_text']; } else { $final_form = $_POST['final_form_option']; }
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'topical',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '" . $_POST['base'] . "',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        '" . $final_form . "',
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'topical' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_simple_mixing_level_a") {
            if(isset($_GET['subvalue'])){
                $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $order = $row;
                        break;
                    }
                }
            }
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee_smla = $row['shipping_fee_smla'];
                    $dispensing_fee_smla = $row['dispensing_fee_smla'];
                    $markup_smla = $row['markup_smla'];
                    $account_smla = $row['account_smla'];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
        ?>
            <script>
                function calOrderSimpleMixA(){
                    if(
                        $('#topical_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var compound_name = $("#compound_name").val();
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'><br />";
                        summary += "<b>Compound Name:</b> " + compound_name + "<br />";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = parseInt($("#topical_quantity").val());
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0.0;
                        var apis = "";
                        var strn = "";
                        var tmprt = 0;
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "%_";
                            stren = parseFloat($('.strength')[i].value);
                            amt = ((parseFloat(stren) / 100) * quantity).toFixed(2);
                            rate = ((parseFloat(iter[1]) / parseFloat(iter[2])) * amt).toFixed(2);
                            tot += stren;
                            price += parseFloat(rate);
                            tmprt += parseFloat(rate);
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + "%</td><td>" + amt + "gm</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var base = $("#topical_base").val().split("_");
                        $("#base").val(base[0]);
                        var base_stren = 100 - tot;
                        var base_amt = (parseFloat((base_stren / 100) * quantity)).toFixed(2);
                        var base_rate = (parseFloat((base[1] / base[2]) * base_amt)).toFixed(2);
                        price += parseFloat(base_rate);
                        summary += "<tr><td>" + base[0] + "</td><td>Base</td><td>" + base_stren + "%</td><td>" + base_amt + "gm</td></tr>";
                        var packaging = $("#topical_packaging").val().split("_");
                        $("#packaging").val(packaging[0]);
                        //var pac_req = Math.ceil(quantity / packaging[2]);
                        //var pac_rate = pac_req * packaging[1];
                        var pac_rate = (parseFloat(packaging[1])).toFixed(2);
                        price += parseFloat(pac_rate);
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + "gm<br />";
                        //summary += "<b>Packaging:</b> " + packaging[0] + " --- " + pac_req + " pieces" + "<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + "<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup = <?php echo $markup_smla; ?>;
                        var disp = <?php echo $dispensing_fee_smla; ?>;
                        var ship = <?php echo $shipping_fee_smla; ?>;
                        price += disp;
                        price += ship;
                        price += ((markup / 100) * price);
                        price = (parseFloat(price)).toFixed(2);
                        //alert("Ingredient Rate: " + tmprt + "\nBase Rate: " + base_rate + "\nPackaging Rate: " + pac_rate + "\nMarkup Percentage: " + markup + "\nMarkup: " + ((markup / 100) * price) + "\nDispensing Fee: " + disp + "\nShipping Fee: " + ship);
                        $('#topical_span').html(summary);
                        $('#topical_base_price').val(price);
                        $('#topical_price_span').html(price);
                        $('#topical_price').val(price);
                        var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                        rrp = (parseFloat(rrp)).toFixed(2);
                        $('#topical_rrp_span').html(rrp);
                        $('#topical_rrp').val(rrp);
                        $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                        if(tot >= 100){
                            alert("API concentration should be less than 100%");
                        } else {
                            showSummary();
                        }
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op){
                    var x = $("#orderCount").val();
                    if(op == "add")
                    {
                    $("#orderCount").val(+x + 1);
                    }
                    else if(op == "sub")
                    {
                    if(+x - 1 < 1)
                    {
                        return;
                    }
                    $("#orderCount").val(+x - 1);
                    }
                    orderCountChanged();
                }

                function orderCountChanged()
                {
                    var basePrice = $("#topical_base_price").val();
                    var orderCount = $("#orderCount").val();
                    basePrice = parseFloat(basePrice.replace(/,/g, ''));
                    orderCount = parseFloat(orderCount.replace(/,/g, ''));
                    var newPrice = basePrice * orderCount;
                    $("#topical_price_span").text(newPrice.toFixed(2));
                    $('#topical_price').val(newPrice.toFixed(2));
                }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['topical_submit'])) { ?>
                    <h2>Simple Mixing (Level A)</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #C700FF; color: #fff;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['topical_submit'])) { ?>
                            <form class="border rounded p-2" id="topical_form" action="" method="post">
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="contact_nam" class="font-weight-bold">Contact Name</label>
                                            <div class="input-group input-group-sm" id="contact_nam">
                                                <input class="form-control form-control-sm"
                                                name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="compound_nam" class="font-weight-bold">Compound Name</label>
                                            <div class="input-group input-group-sm" id="compound_nam">
                                                <input class="form-control form-control-sm"
                                                name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                            <div class="input-group input-group-sm" id="topical_quan">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">gm</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="final_for" class="font-weight-bold">Final Form</label>
                                            <div class="input-group input-group-sm" id="final_for">
                                                <select onchange="cleartx();" class="form-control form-control-sm" name="final_form_option" id="final_form_option">
                                                    <option value="">Select Final Form</option>
                                                    <option value="Cream" <?php if($order['final_form'] == "Cream"){echo "selected";} ?>>Cream</option>
                                                    <option value="Ointment" <?php if($order['final_form'] == "Ointment"){echo "selected";} ?>>Ointment</option>
                                                    <option value="Gel" <?php if($order['final_form'] == "Gel"){echo "selected";} ?>>Gel</option>
                                                    <option value="Lotion" <?php if($order['final_form'] == "Lotion"){echo "selected";} ?>>Lotion</option>
                                                </select>
                                                <input onchange="clearop();" class="form-control form-control-sm" name="final_form_text" id="final_form_text" placeholder="Or Type Final Form" 
                                                <?php if(isset($order) && $order['final_form'] != "Cream" && $order['final_form'] != "Ointment" && $order['final_form'] != "Gel" && $order['final_form'] != "Lotion"){echo "value=\"".$order['final_form']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        function clearop(){ document.getElementById("final_form_option").value = ""; }
                                        function cleartx(){ document.getElementById("final_form_text").value = ""; }
                                    </script>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                    </div>
                                </div>
                                <div class="form-group row mn">
                                    <script>
                                        var ingreds = [];
                                        var names = [];
                                        var insur = [];
                                        <?php
                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                    ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                    ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                }
                                            }
                                        ?>
                                    </script>
                                    <?php
                                        if(isset($order)){
                                            $apis = explode("_", $order['api']);
                                            $strn = explode("_", $order['strength']);
                                            for($i = 0; $i < count($apis) - 1; $i++){
                                                $j = $i + 1;
                                                ?>
                                                <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                    <div class="col-md-4">
                                                        <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'];
                                                                }
                                                            }
                                                        }
                                                        ?>" required />
                                                        <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                }
                                                            }
                                                        }
                                                        ?>" />
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn[$i])."\""; ?>>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">%</span>
                                                            </div>&nbsp;
                                                            <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?> onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                            <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                <option value="">Favorites</option>
                                                                <?php
                                                                    $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'simple_mixing_level_a' and customer = '" . $_SESSION['customer'] . "'");
                                                                    if ($result->num_rows > 0) {
                                                                        while($row = $result->fetch_assoc()) {
                                                                            echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                        }
                                                                    }
                                                                ?>
                                                            </select>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'simple_mixing_level_a')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'simple_mixing_level_a')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <script>
                                                    autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                </script>
                                            <?php
                                            }
                                        }
                                        if(!isset($order)){
                                    ?>
                                    <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                        <div class="col-md-4">
                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                            <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                        </div>
                                        <div class="col-md-8">
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0" autocomplete="off" class=" form-control form-control-sm strength"
                                                    id="strength_1" placeholder="Strength" required>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">%</span>
                                                </div>&nbsp;
                                                <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                    <option value="">Favorites</option>
                                                    <?php
                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'simple_mixing_level_a' and customer = '" . $_SESSION['customer'] . "'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                            }
                                                        }
                                                    ?>
                                                </select>
                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'simple_mixing_level_a')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'simple_mixing_level_a')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"), insur);
                                    </script>
                                    <?php } ?>
                                </div>
                                <div class="row my-2 mn">
                                    <div class="col-md-8">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="topical_base_div" class="font-weight-bold">Base</label>
                                                <script>
                                                    var bases = [];
                                                    var base_names = [];
                                                    var insurb = [];
                                                    <?php
                                                        $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                ?> bases.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                                ?> base_names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                                ?> insurb.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                            }
                                                        }
                                                    ?>
                                                </script>
                                                <div class="input-group input-group-sm mb-2" id="topical_base_div">
                                                    <input type="text" autocomplete="off" class="form-control form-control-sm" id="topical_base_name"
                                                    value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if(isset($order) && $order['base'] == $row['name']){
                                                                        echo $row['name'];
                                                                    }
                                                                }   
                                                            }
                                                            ?>" required />
                                                    <input type="hidden" id="topical_base"
                                                    value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if(isset($order) && $order['base'] == $row['name']){
                                                                        echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                    }
                                                                }   
                                                            }
                                                            ?>" />
                                                    <script>
                                                        autocomplete(document.getElementById("topical_base_name"), base_names, bases, document.getElementById("topical_base"), insurb);
                                                    </script>
                                                </div>
                                            </div>
                                            <script>
                                                function chgImg(){
                                                    var inp = $("#topical_packaging").val().split("-|-");
                                                    inp = inp[1];
                                                    document.getElementById("chg").src = inp;
                                                }
                                            </script>
                                            <div class="col-md-6">
                                                <label for="topical_packaging_div" class="font-weight-bold">Packaging</label>
                                                <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                    <select class="form-control form-control-sm" id="topical_packaging"  onchange="chgImg()" required>
                                                        <option value="">Select Packaging</option>
                                                        <?php
                                                            $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                    if(isset($order) && $order['packaging'] == $row['name']){echo " selected=\"selected\" ";}
                                                                    echo ">" . $row['name'] . "</option>";
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                    <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                    <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                <br />
                                                <button type="button" class="btn btn-sm btn-primary" onclick="calOrderSimpleMixA();">Next <i class="fas fa-arrow-right"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <img style="width: 100%;" id="chg" src="" />
                                    </div>
                                </div>
                                <div class="row my-2 su" style="display: none;">
                                    <div class="col-md-12" style="font-size: 14px;">
                                        <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                        <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                        <input type="hidden" name="topical_price" id="topical_price" value="" />
                                        <input type="hidden" name="apis" id="apis" value="" />
                                        <input type="hidden" name="strn" id="strn" value="" />
                                        <input type="hidden" name="base" id="base" value="" />
                                        <input type="hidden" name="packaging" id="packaging" value="" />
                                        <input type="hidden" name="signature_data" id="signature_data">
                                        <span id="topical_span"></span>
                                        
                                        <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                            <span style=" font-weight: bold;">Patient Cost: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                            <span id="disp_span"></span><br /><br />
                                            <span style="color: #800000; font-weight: bold;">Pharmacy Cost: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                        </div>
                                        <br />
                                        <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                        </label>
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                        </label>
                                        <script>
                                            function toggleCheckbox(selected) {
                                                const yes = document.getElementById('yesBox');
                                                const no = document.getElementById('noBox');
                                                if (selected === 'yes') {
                                                    yes.checked = true;
                                                    no.checked = false;
                                                    document.getElementById('topical_submit').disabled = true;
                                                    document.getElementById('sig').style.display = 'inline';
                                                } else {
                                                    no.checked = true;
                                                    yes.checked = false;
                                                    document.getElementById('topical_submit').disabled = false;
                                                    document.getElementById('sig').style.display = 'none';
                                                }
                                            }
                                        </script>
                                        <div id="sig" style="display: none;">
                                            <br />
                                            Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                            Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                            License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                            Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                            <button type="button" onclick="clearCanvas()">Clear</button>
                                            <button type="button" onclick="prepareSignature()">Save</button>
                                            <script>
                                                const canvas = document.getElementById('signature-pad');
                                                const ctx = canvas.getContext('2d');
                                                let drawing = false;
                                                canvas.addEventListener('mousedown', (e) => {
                                                    drawing = true;
                                                    ctx.beginPath();
                                                    ctx.moveTo(e.offsetX, e.offsetY);
                                                });
                                                canvas.addEventListener('mousemove', (e) => {
                                                    if (drawing) {
                                                        ctx.lineTo(e.offsetX, e.offsetY);
                                                        ctx.stroke();
                                                    }
                                                });
                                                canvas.addEventListener('mouseup', () => drawing = false);
                                                canvas.addEventListener('mouseleave', () => drawing = false);
                                                function clearCanvas() {
                                                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                }
                                                function prepareSignature() {
                                                    const dataURL = canvas.toDataURL('image/png');
                                                    document.getElementById('signature_data').value = dataURL;
                                                    document.getElementById('topical_submit').disabled = false;
                                                }
                                            </script>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-10"></div>
                                            <div class="col-md-2">
                                                <div class="input-group mb-3 float-right">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                    </div>
                                                    <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number" id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                    </div>
                                                    <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                <button type="submit" name="topical_submit" id="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                        <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                        $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($order['base'] == $row['name']){
                                                                    $inval = explode("_", $row['insurance_value']);
                                                                    echo "<tr>";
                                                                    echo "<td>" . $row['name'] . "</td>";
                                                                    for($f = 0; $f < count($inval) - 1; $f++){
                                                                        echo "<td>" . $inval[$f] . "</td>";
                                                                    }
                                                                    echo "</tr>";
                                                                }
                                                            }   
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide="datepicker" /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['topical_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    if($_POST['final_form_text'] != "") { $final_form = $_POST['final_form_text']; } else { $final_form = $_POST['final_form_option']; }
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'simple_mixing_level_a',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '" . $_POST['base'] . "',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        '" . $final_form . "',
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'topical' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_topical_hrt") { ?>
            <?php
                if(isset($_GET['subvalue'])){
                    $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $order = $row;
                            break;
                        }
                    }
                }
            ?>
            <?php
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee = $row["shipping_fee_topical_hrt"];
                    $dispensing_fee = $row["dispensing_fee_topical_hrt"];
                    $markup = $row["markup_topical_hrt"];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
            ?>
            <script>
                function calOrderTopicalHrt(){
                    if(
                        $('#topical_hrt_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'>";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = $("#topical_quantity").val();
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0;
                        var apis = "";
                        var strn = "";
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "mg/";
                            strn += $('.strength_per')[i].value + "ml_";
                            stren = $('.strength')[i].value;
                            stren_per = $('.strength_per')[i].value;
                            amt = ((parseFloat(stren) / parseFloat(stren_per)) * parseFloat(quantity)) / 1000;
                            rate = (parseFloat(iter[1]) / parseFloat(iter[2])) * amt;
                            tot += parseFloat(stren);
                            price += rate;
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + "mg</td><td>" + amt + "gm</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var base = $("#topical_base").val().split("_");
                        $("#base").val(base[0]);
                        var base_stren = 100 - tot;
                        var base_amt = (base_stren / 100) * quantity;
                        var base_rate = (parseFloat(base[1]) / parseFloat(base[2])) * base_amt;
                        price += base_rate;
                        summary += "<tr><td>" + base[0] + "</td><td>Base</td><td>" + base_stren + "%</td><td>" + base_amt + "gm</td></tr>";
                        var packaging = $("#topical_packaging").val().split("_");
                        $("#packaging").val(packaging[0]);
                        //var pac_req = Math.ceil(quantity / packaging[2]);
                        //var pac_rate = pac_req * packaging[1];
                        var pac_rate = parseFloat(packaging[1]);
                        price += pac_rate;
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + "ml<br />";
                        //summary += "<b>Packaging:</b> " + packaging[0] + " --- " + pac_req + " pieces" + "<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + "<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var del = 0;
                        //if($('input[name="topical_delivery"]:checked').val() == "delivery"){
                            //del = 7;
                        //}
                        price += del;
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup = <?php echo $markup; ?>;
                        var disp = <?php echo $dispensing_fee; ?>;
                        var ship = <?php echo $shipping_fee; ?>;
                        $.get("ajax.php?ing=" + ing + "&qty=" + quantity + "&mt=topical_hrt", function(data){
                            price = parseFloat(price) + parseFloat(data);
                            price += ((markup / 100) * price);
                            price += disp;
                            price += ship;
                            price = (parseFloat(price)).toFixed(2);
                            $('#topical_span').html(summary);
                            $('#topical_base_price').val(price);
                            $('#topical_price_span').html(price);
                            $('#topical_price').val(price);
                            var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                            rrp = (parseFloat(rrp)).toFixed(2);
                            $('#topical_rrp_span').html(rrp);
                            $('#topical_rrp').val(rrp);
                            $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                            showSummary();
                        });
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op)
            {
                var x = $("#orderCount").val();
                if(op == "add")
                {
                $("#orderCount").val(+x + 1);
                }
                else if(op == "sub")
                {
                if(+x - 1 < 1)
                {
                    return;
                }
                $("#orderCount").val(+x - 1);
                }
                orderCountChanged();
            }

            function orderCountChanged()
            {
                var basePrice = $("#topical_base_price").val();
                var orderCount = $("#orderCount").val();
                basePrice = parseFloat(basePrice.replace(/,/g, ''));
                orderCount = parseFloat(orderCount.replace(/,/g, ''));
                var newPrice = basePrice * orderCount;
                $("#topical_price_span").text(newPrice.toFixed(2));
                $('#topical_price').val(newPrice.toFixed(2));
            }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['topical_hrt_submit'])) { ?>
                    <h2>Topical HRT</h2>
                    <?php } ?>  
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #9C00FF; color: #fff;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['topical_hrt_submit'])) { ?>
                                <form class="border rounded p-2" id="topical_hrt_form" action="" method="post">
                                    <div class="row mn">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Contact Name</label>
                                                <div class="input-group input-group-sm" id="contact_nam">
                                                    <input class="form-control form-control-sm"
                                                    name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Compound Name</label>
                                                <div class="input-group input-group-sm" id="compound_nam">
                                                    <input class="form-control form-control-sm"
                                                    name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mn">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                                <div class="input-group input-group-sm" id="topical_quan">
                                                    <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                    name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">ml</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="final_for" class="font-weight-bold">Final Form</label>
                                            <div class="input-group input-group-sm" id="final_for">
                                                <select class="form-control form-control-sm" name="final_form_option" id="final_form_option">
                                                    <option value="">Select Final Form</option>
                                                    <option value="Cream" <?php if($order['final_form'] == "Cream"){echo "selected";} ?>>Cream</option>
                                                    <option value="Ointment" <?php if($order['final_form'] == "Ointment"){echo "selected";} ?>>Ointment</option>
                                                    <option value="Gel" <?php if($order['final_form'] == "Gel"){echo "selected";} ?>>Gel</option>
                                                    <option value="Lotion" <?php if($order['final_form'] == "Lotion"){echo "selected";} ?>>Lotion</option>
                                                    <option value="" onclick="cleartx();">Or Type Final Form</option>
                                                </select>
                                                <input style="display: none;" onchange="clearop();" class="form-control form-control-sm" name="final_form_text" id="final_form_text" placeholder="Or Type Final Form" 
                                                <?php if(isset($order) && $order['final_form'] != "Cream" && $order['final_form'] != "Ointment" && $order['final_form'] != "Gel" && $order['final_form'] != "Lotion"){echo "value=\"".$order['final_form']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        function clearop(){ if(document.getElementById("final_form_text").value == "") { document.getElementById("final_form_option").style.display = "block"; document.getElementById("final_form_text").style.display = "none"; document.getElementById("final_form_option").value = ""; } }
                                        function cleartx(){ document.getElementById("final_form_option").style.display = "none"; document.getElementById("final_form_text").style.display = "block"; document.getElementById("final_form_text").value = ""; }
                                    </script>
                                    </div>
                                    <div class="row mn">
                                        <div class="col-md-12">
                                            <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                        </div>
                                    </div>
                                    <div class="form-group row mn">
                                        <script>
                                            var ingreds = [];
                                            var names = [];
                                            var insur = [];
                                            <?php
                                                $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical_hrt'");
                                                if ($result->num_rows > 0) {
                                                    while($row = $result->fetch_assoc()) {
                                                        ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                        ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                        ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                    }
                                                }
                                            ?>
                                        </script>
                                        <?php
                                            if(isset($order)){
                                                $apis = explode("_", $order['api']);
                                                $strn = explode("_", $order['strength']);
                                                for($i = 0; $i < count($apis) - 1; $i++){
                                                    $strn_val = explode("/", $strn[$i]);
                                                    $j = $i + 1;
                                                    ?>
                                                    <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                        <div class="col-md-4">
                                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                            value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical_hrt'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        echo $row['name'];
                                                                    }
                                                                }
                                                            }
                                                            ?>" required />
                                                            <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                            value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical_hrt'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                    }
                                                                }
                                                            }
                                                            ?>" />
                                                        </div>
                                                        <div class="col-md-8">
                                                            <div class="input-group input-group-sm">
                                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                    id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn_val[0])."\""; ?>>
                                                                <div class="input-group-append">
                                                                    <span class="input-group-text">mg</span>
                                                                </div>
                                                                <div class="input-group-append">
                                                                    <span class="input-group-text">/</span>
                                                                </div>
                                                                <select class="form-control form-control-sm strength_per" id="strength_per_<?php echo $j; ?>" data-type="per" required>
                                                                    <option value="0.05" <?php if(substr($strn_val[1], 0, 4) == "0.05"){echo "selected=\"selected\" ";} ?>>0.05</option>
                                                                    <option value="0.2" <?php if(substr($strn_val[1], 0, 3) == "0.2"){echo "selected=\"selected\" ";} ?>>0.2</option>
                                                                    <option value="0.25" <?php if(substr($strn_val[1], 0, 4) == "0.25"){echo "selected=\"selected\" ";} ?>>0.25</option>
                                                                    <option value="0.5" <?php if(substr($strn_val[1], 0, 3) == "0.5"){echo "selected=\"selected\" ";} ?>>0.5</option>
                                                                    <option value="1" <?php if(substr($strn_val[1], 0, 1) == "1"){echo "selected=\"selected\" ";} ?>>1</option>
                                                                </select>
                                                                <div class="input-group-append">
                                                                    <span class="input-group-text">ml</span>
                                                                </div>&nbsp;
                                                                <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                                <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?>
                                                                onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                    <option value="">Favorites</option>
                                                                    <?php
                                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'topical_hrt' and customer = '" . $_SESSION['customer'] . "'");
                                                                        if ($result->num_rows > 0) {
                                                                            while($row = $result->fetch_assoc()) {
                                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                            }
                                                                        }
                                                                    ?>
                                                                </select>
                                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'topical_hrt')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'topical_hrt')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <script>
                                                        autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                    </script>
                                                <?php
                                                }
                                            }
                                            if(!isset($order)){
                                        ?>
                                        <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                            <div class="col-md-4">
                                                <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                                <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                            </div>
                                            <div class="col-md-8">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                        id="strength_1" placeholder="Strength" required>
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">mg</span>
                                                    </div>
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">/</span>
                                                    </div>
                                                    <select class="form-control form-control-sm strength_per col-md-2"
                                                    id="strength_per_1" data-type="per" required>
                                                        <option value="0.05">0.05</option>
                                                        <option value="0.2">0.2</option>
                                                        <option value="0.25">0.25</option>
                                                        <option value="0.5">0.5</option>
                                                        <option value="1">1</option>
                                                    </select>
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">ml</span>
                                                    </div>&nbsp;
                                                    <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                    onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                    <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                    <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                        <option value="">Favorites</option>
                                                        <?php
                                                            $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'topical_hrt' and customer = '" . $_SESSION['customer'] . "'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                    <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'topical_hrt')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                    <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'topical_hrt')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                </div>
                                            </div>
                                        </div>
                                        <script>
                                            autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"), insur);
                                        </script>
                                        <?php } ?>
                                    </div>
                                    
                                    <div class="row my-2 mn">
                                        <div class="col-md-8">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label for="topical_base_div" class="font-weight-bold">Base</label>
                                                    <script>
                                                        var bases = [];
                                                        var base_names = [];
                                                        var insurb = [];
                                                        <?php
                                                            $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical_hrt'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    ?> bases.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                                    ?> base_names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                                    ?> insurb.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                                }
                                                            }
                                                        ?>
                                                    </script>
                                                    <div class="input-group input-group-sm mb-2" id="topical_base_div">
                                                        <input type="text" autocomplete="off" class="form-control form-control-sm" id="topical_base_name"
                                                        value="<?php
                                                                $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical_hrt'");
                                                                if ($result->num_rows > 0) {
                                                                    while($row = $result->fetch_assoc()) {
                                                                        if(isset($order) && $order['base'] == $row['name']){
                                                                            echo $row['name'];
                                                                        }
                                                                    }   
                                                                }
                                                                ?>" required />
                                                        <input type="hidden" id="topical_base"
                                                        value="<?php
                                                                $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical_hrt'");
                                                                if ($result->num_rows > 0) {
                                                                    while($row = $result->fetch_assoc()) {
                                                                        if(isset($order) && $order['base'] == $row['name']){
                                                                            echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                        }
                                                                    }   
                                                                }
                                                                ?>" />
                                                        <script>
                                                            autocomplete(document.getElementById("topical_base_name"), base_names, bases, document.getElementById("topical_base"), insurb);
                                                        </script>
                                                    </div>
                                                </div>
                                                <script>
                                                    function chgImg(){
                                                        var inp = $("#topical_packaging").val().split("-|-");
                                                        inp = inp[1];
                                                        document.getElementById("chg").src = inp;
                                                    }
                                                </script>
                                                <div class="col-md-6">
                                                    <label for="topical_packaging_div" class="font-weight-bold">Packaging</label>
                                                    <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                        <select class="form-control form-control-sm" id="topical_packaging"  onchange="chgImg()" required>
                                                            <option value="">Select Packaging</option>
                                                            <?php
                                                                $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'topical_hrt'");
                                                                if ($result->num_rows > 0) {
                                                                    while($row = $result->fetch_assoc()) {
                                                                        echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                        if(isset($order) && $order['packaging'] == $row['name']){echo " selected=\"selected\" ";}
                                                                        echo ">" . $row['name'] . "</option>";
                                                                    }
                                                                }
                                                            ?>
                                                        </select><br />
                                                        <span class="font-italic" style="color: red;">* Make sure packaging matches final volume and strength indicated above.</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                        <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                        <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                    <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                    <br />
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="calOrderTopicalHrt();">Next <i class="fas fa-arrow-right"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <img style="width: 100%;" id="chg" src="" />
                                        </div>
                                    </div>
                                    
                                    <div class="row my-2 su" style="display: none;">
                                        <div class="col-md-12" style="font-size: 14px;">
                                            <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                            <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                            <input type="hidden" name="topical_price" id="topical_price" value="" />
                                            <input type="hidden" name="apis" id="apis" value="" />
                                            <input type="hidden" name="strn" id="strn" value="" />
                                            <input type="hidden" name="base" id="base" value="" />
                                            <input type="hidden" name="packaging" id="packaging" value="" />
                                            <input type="hidden" name="signature_data" id="signature_data">
                                            <span id="topical_span"></span>
                                            
                                            <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                                <span style=" font-weight: bold;">RRP: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                                <span id="disp_span"></span><br /><br />
                                                <span style="color: #800000; font-weight: bold;">Total Price: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                            </div>
                                            <br />
                                            <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                            <label style="font-size: 16px; font-weight: bold;">
                                              <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                            </label>
                                            <label style="font-size: 16px; font-weight: bold;">
                                              <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                            </label>
                                            <script>
                                                function toggleCheckbox(selected) {
                                                    const yes = document.getElementById('yesBox');
                                                    const no = document.getElementById('noBox');
                                                    if (selected === 'yes') {
                                                        yes.checked = true;
                                                        no.checked = false;
                                                        document.getElementById('topical_submit').disabled = true;
                                                        document.getElementById('sig').style.display = 'inline';
                                                    } else {
                                                        no.checked = true;
                                                        yes.checked = false;
                                                        document.getElementById('topical_submit').disabled = false;
                                                        document.getElementById('sig').style.display = 'none';
                                                    }
                                                }
                                            </script>
                                            <div id="sig" style="display: none;">
                                                <br />
                                                Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                                Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                                License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                                Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                                <button type="button" onclick="clearCanvas()">Clear</button>
                                                <button type="button" onclick="prepareSignature()">Save</button>
                                                <script>
                                                    const canvas = document.getElementById('signature-pad');
                                                    const ctx = canvas.getContext('2d');
                                                    let drawing = false;
                                                    canvas.addEventListener('mousedown', (e) => {
                                                        drawing = true;
                                                        ctx.beginPath();
                                                        ctx.moveTo(e.offsetX, e.offsetY);
                                                    });
                                                    canvas.addEventListener('mousemove', (e) => {
                                                        if (drawing) {
                                                            ctx.lineTo(e.offsetX, e.offsetY);
                                                            ctx.stroke();
                                                        }
                                                    });
                                                    canvas.addEventListener('mouseup', () => drawing = false);
                                                    canvas.addEventListener('mouseleave', () => drawing = false);
                                                    function clearCanvas() {
                                                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                    }
                                                    function prepareSignature() {
                                                        const dataURL = canvas.toDataURL('image/png');
                                                        document.getElementById('signature_data').value = dataURL;
                                                        document.getElementById('topical_submit').disabled = false;
                                                    }
                                                </script>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-10"></div>
                                                <div class="col-md-2">
                                                    <div class="input-group mb-3 float-right">
                                                        <div class="input-group-append">
                                                            <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                        </div>
                                                        <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number"
                                                            id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                        <div class="input-group-append">
                                                            <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                        </div>
                                                        <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-12 text-center">
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                    <button type="submit" name="topical_hrt_submit" id="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                                </div>
                                            </div>
                                            
                                            <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'topical_hrt'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                        $result = $conn->query("select * from constituents where category = 'base' and mixture_type = 'topical_hrt'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($order['base'] == $row['name']){
                                                                    $inval = explode("_", $row['insurance_value']);
                                                                    echo "<tr>";
                                                                    echo "<td>" . $row['name'] . "</td>";
                                                                    for($f = 0; $f < count($inval) - 1; $f++){
                                                                        echo "<td>" . $inval[$f] . "</td>";
                                                                    }
                                                                    echo "</tr>";
                                                                }
                                                            }   
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide='datepicker' /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                            
                                        </div>
                                    </div>
                                </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['topical_hrt_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    if($_POST['final_form_text'] != "") { $final_form = $_POST['final_form_text']; } else { $final_form = $_POST['final_form_option']; }
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'topical_hrt',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '" . $_POST['base'] . "',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        '" . $final_form . "',
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'topical_hrt' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_oral_liquid") { ?>
            <?php
            if(isset($_GET['subvalue'])){
                $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $order = $row;
                        break;
                    }
                }
            }
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee_topical = $row["shipping_fee_oral_liquid"];
                    $dispensing_fee_topical = $row["dispensing_fee_oral_liquid"];
                    $markup_topical = $row["markup_oral_liquid"];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
            ?>
            <script>
                function calOrderOralLiquid(){
                    if(
                        $('#oral_liquid_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'>";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = $("#topical_quantity").val();
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0;
                        var apis = "";
                        var strn = "";
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "mg/";
                            strn += $('.strength_per')[i].value + "ml_";
                            stren = $('.strength')[i].value;
                            stren_per = $('.strength_per')[i].value;
                            amt = ((parseFloat(stren) / parseFloat(stren_per)) * parseFloat(quantity)) / 1000;
                            rate = (parseFloat(iter[1]) / parseFloat(iter[2])) * amt;
                            tot += parseFloat(stren);
                            price += rate;
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + "mg</td><td>" + amt + "gm</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var packaging = $("#topical_packaging").val().split("_");
                        var packaging_amt = $("#topical_syringe").val();
                        $("#packaging").val(packaging[0] + "_" + packaging_amt);
                        //var pac_req = Math.ceil(quantity / packaging[2]);
                        //var pac_rate = pac_req * packaging[1];
                        var pac_rate = parseFloat(packaging[1]);
                        price += pac_rate;
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + "ml<br />";
                        //summary += "<b>Packaging:</b> " + packaging[0] + " --- " + pac_req + " pieces (" + packaging_amt + " prefilled)<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + "(" + packaging_amt + " prefilled)<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var del = 0;
                        //if($('input[name="topical_delivery"]:checked').val() == "delivery"){
                            //del = 7;
                        //}
                        price += del;
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup = <?php echo $markup_topical; ?>;
                        var disp = <?php echo $dispensing_fee_topical; ?>;
                        var ship = <?php echo $shipping_fee_topical; ?>;
                        $.get("ajax.php?ing=" + ing + "&qty=" + quantity + "&mt=oral_liquid", function(data){
                            price = parseFloat(price) + parseFloat(data);
                            price += ((markup / 100) * price);
                            price += disp;
                            price += ship;
                            price = (parseFloat(price)).toFixed(2);
                            $('#topical_span').html(summary);
                            $('#topical_base_price').val(price);
                            $('#topical_price_span').html(price);
                            $('#topical_price').val(price);
                            var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                            rrp = (parseFloat(rrp)).toFixed(2);
                            $('#topical_rrp_span').html(rrp);
                            $('#topical_rrp').val(rrp);
                            $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                            showSummary();
                        });
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op){
                    var x = $("#orderCount").val();
                    if(op == "add")
                    {
                    $("#orderCount").val(+x + 1);
                    }
                    else if(op == "sub")
                    {
                    if(+x - 1 < 1)
                    {
                        return;
                    }
                    $("#orderCount").val(+x - 1);
                    }
                    orderCountChanged();
                }

                function orderCountChanged()
                {
                    var basePrice = $("#topical_base_price").val();
                    var orderCount = $("#orderCount").val();
                    basePrice = parseFloat(basePrice.replace(/,/g, ''));
                    orderCount = parseFloat(orderCount.replace(/,/g, ''));
                    var newPrice = basePrice * orderCount;
                    $("#topical_price_span").text(newPrice.toFixed(2));
                    $('#topical_price').val(newPrice.toFixed(2));
                }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['oral_liquid_submit'])) { ?>
                    <h2>Oral Liquids</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #7000FF; color: #fff;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['oral_liquid_submit'])) { ?>
                            <form class="border rounded p-2" id="oral_liquid_form" action="" method="post">
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Contact Name</label>
                                            <div class="input-group input-group-sm" id="contact_nam">
                                                <input class="form-control form-control-sm"
                                                name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Compound Name</label>
                                            <div class="input-group input-group-sm" id="compound_nam">
                                                <input class="form-control form-control-sm"
                                                name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                            <div class="input-group input-group-sm" id="topical_quan">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">ml</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6"></div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                    </div>
                                </div>
                                <div class="form-group row mn">
                                    <script>
                                        var ingreds = [];
                                        var names = [];
                                        var insur = [];
                                        <?php
                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'oral_liquid'");
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                    ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                    ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                }
                                            }
                                        ?>
                                    </script>
                                    <?php
                                        if(isset($order)){
                                            $apis = explode("_", $order['api']);
                                            $strn = explode("_", $order['strength']);
                                            for($i = 0; $i < count($apis) - 1; $i++){
                                                $strn_val = explode("/", $strn[$i]);
                                                $j = $i + 1;
                                                ?>
                                                <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                    <div class="col-md-4">
                                                        <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'oral_liquid'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'];
                                                                }
                                                            }
                                                        }
                                                        ?>" required />
                                                        <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'oral_liquid'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                }
                                                            }
                                                        }
                                                        ?>" />
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn_val[0])."\""; ?>>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">mg</span>
                                                            </div>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">/</span>
                                                            </div>
                                                            <select class="form-control form-control-sm strength_per col-md-2"
                                                            id="strength_per_<?php echo $j; ?>" data-type="per" required>
                                                                <option value="1" <?php if(substr($strn_val[1], 0, 1) == "1"){echo "selected=\"selected\" ";} ?>>1</option>
                                                                <option value="5" <?php if(substr($strn_val[1], 0, 1) == "5"){echo "selected=\"selected\" ";} ?>>5</option>
                                                                <option value="10" <?php if(substr($strn_val[1], 0, 2) == "10"){echo "selected=\"selected\" ";} ?>>10</option>
                                                                <option value="25" <?php if(substr($strn_val[1], 0, 2) == "25"){echo "selected=\"selected\" ";} ?>>25</option>
                                                                <option value="50" <?php if(substr($strn_val[1], 0, 2) == "50"){echo "selected=\"selected\" ";} ?>>50</option>
                                                            </select>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">ml</span>
                                                            </div>&nbsp;
                                                            <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                            <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                <option value="">Favorites</option>
                                                                <?php
                                                                    $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'oral_liquid' and customer = '" . $_SESSION['customer'] . "'");
                                                                    if ($result->num_rows > 0) {
                                                                        while($row = $result->fetch_assoc()) {
                                                                            echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                        }
                                                                    }
                                                                ?>
                                                            </select>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'oral_liquid')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'oral_liquid')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <script>
                                                    autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                </script>
                                            <?php
                                            }
                                        }
                                        if(!isset($order)){
                                    ?>
                                    <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                        <div class="col-md-4">
                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                            <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                        </div>
                                        <div class="col-md-8">
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                    id="strength_1" placeholder="Strength" required>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">mg</span>
                                                </div>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">/</span>
                                                </div>
                                                <select class="form-control form-control-sm strength_per col-md-2"
                                                id="strength_per_1" data-type="per" required>
                                                    <option value="1">1</option>
                                                    <option value="5">5</option>
                                                    <option value="10">10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                </select>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">ml</span>
                                                </div>&nbsp;
                                                <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                    <option value="">Favorites</option>
                                                    <?php
                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'oral_liquid' and customer = '" . $_SESSION['customer'] . "'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                            }
                                                        }
                                                    ?>
                                                </select>
                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'oral_liquid')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'oral_liquid')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                            </div>
                                        </div>
                                    </div>
                                        <script>
                                        autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"),  insur);
                                    </script>
                                    <?php } ?>
                                    
                                </div>
                                <!--<span class="font-italic mn" style="color: red;">* For the bracketed concentrations, mixtures are stable for at least 30 days under specific storage conditions.</span>-->
                                <script>
                                    function chgImg(){
                                        var inp = $("#topical_packaging").val().split("-|-");
                                        inp = inp[1];
                                        document.getElementById("chg").src = inp;
                                    }
                                </script>
                                <div class="row my-2 mn">
                                    <div class="col-md-8">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="topical_packaging_div" class="font-weight-bold">Purpose</label>
                                                <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                    <select class="form-control form-control-sm" id="topical_packaging" name="topical_packaging"  onchange="chgImg()" required>
                                                        <option value="">Select Packaging</option>
                                                        <?php
                                                            $pack = explode("_", $order['packaging']);
                                                            $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'oral_liquid'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                    if(isset($order) && $pack[0] == $row['name']){echo " selected=\"selected\" ";}
                                                                    echo ">" . $row['name'] . "</option>";
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="topical_syr" class="font-weight-bold">Prefilled Syringes</label>
                                                    <div class="input-group input-group-sm" id="topical_syr">
                                                        <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                        name="topical_syringe" id="topical_syringe" placeholder="Number of Syringes" <?php if(isset($order)){echo "value=\"".$pack[1]."\"";} ?>>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                    <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                    <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                <br />
                                                <button type="button" class="btn btn-sm btn-primary" onclick="calOrderOralLiquid();">Next <i class="fas fa-arrow-right"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <img style="width: 100%;" id="chg" src="" />
                                    </div>
                                </div>
                                <div class="row my-2 su" style="display: none;">
                                    <div class="col-md-12" style="font-size: 14px;">
                                        <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                        <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                        <input type="hidden" name="topical_price" id="topical_price" value="" />
                                        <input type="hidden" name="apis" id="apis" value="" />
                                        <input type="hidden" name="strn" id="strn" value="" />
                                        <input type="hidden" name="base" id="base" value="" />
                                        <input type="hidden" name="packaging" id="packaging" value="" />
                                        <input type="hidden" name="signature_data" id="signature_data">
                                        <span id="topical_span"></span>
                                        
                                        <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                            <span style=" font-weight: bold;">RRP: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                            <span id="disp_span"></span><br /><br />
                                            <span style="color: #800000; font-weight: bold;">Total Price: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                        </div>
                                        <br />
                                        <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                        </label>
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                        </label>
                                        <script>
                                            function toggleCheckbox(selected) {
                                                const yes = document.getElementById('yesBox');
                                                const no = document.getElementById('noBox');
                                                if (selected === 'yes') {
                                                    yes.checked = true;
                                                    no.checked = false;
                                                    document.getElementById('topical_submit').disabled = true;
                                                    document.getElementById('sig').style.display = 'inline';
                                                } else {
                                                    no.checked = true;
                                                    yes.checked = false;
                                                    document.getElementById('topical_submit').disabled = false;
                                                    document.getElementById('sig').style.display = 'none';
                                                }
                                            }
                                        </script>
                                        <div id="sig" style="display: none;">
                                            <br />
                                            Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                            Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                            License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                            Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                            <button type="button" onclick="clearCanvas()">Clear</button>
                                            <button type="button" onclick="prepareSignature()">Save</button>
                                            <script>
                                                const canvas = document.getElementById('signature-pad');
                                                const ctx = canvas.getContext('2d');
                                                let drawing = false;
                                                canvas.addEventListener('mousedown', (e) => {
                                                    drawing = true;
                                                    ctx.beginPath();
                                                    ctx.moveTo(e.offsetX, e.offsetY);
                                                });
                                                canvas.addEventListener('mousemove', (e) => {
                                                    if (drawing) {
                                                        ctx.lineTo(e.offsetX, e.offsetY);
                                                        ctx.stroke();
                                                    }
                                                });
                                                canvas.addEventListener('mouseup', () => drawing = false);
                                                canvas.addEventListener('mouseleave', () => drawing = false);
                                                function clearCanvas() {
                                                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                }
                                                function prepareSignature() {
                                                    const dataURL = canvas.toDataURL('image/png');
                                                    document.getElementById('signature_data').value = dataURL;
                                                    document.getElementById('topical_submit').disabled = false;
                                                }
                                            </script>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-10"></div>
                                            <div class="col-md-2">
                                                <div class="input-group mb-3 float-right">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                    </div>
                                                    <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number"
                                                        id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                    </div>
                                                    <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                <button type="submit" name="oral_liquid_submit" id="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                        <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'oral_liquid'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide='datepicker' /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['oral_liquid_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'oral_liquid',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '" . $_POST['base'] . "',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        null,
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'oral_liquid' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_capsule") { ?>
            <?php
                if(isset($_GET['subvalue'])){
                    $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $order = $row;
                            break;
                        }
                    }
                }
            ?>
            <?php
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee_topical = $row["shipping_fee_capsule"];
                    $dispensing_fee_topical = $row["dispensing_fee_capsule"];
                    $markup_topical = $row["markup_capsule"];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
            ?>
            <script>
                function calOrderCapsule(){
                    if(
                        $('#capsule_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'>";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = $("#topical_quantity").val();
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0;
                        var apis = "";
                        var strn = "";
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "mg_";
                            stren = $('.strength')[i].value;
                            amt = ((parseFloat(stren) / 1000) * quantity).toFixed(2);
                            rate = ((parseFloat(iter[1]) / parseFloat(iter[2])) * amt).toFixed(2);
                            tot += stren;
                            price += rate;
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + " mg</td><td>" + (stren/1000) + " GM</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var packaging = $("#topical_packaging").val().split("_");
                        $("#packaging").val(packaging[0]);
                        //price += Math.round((packaging[1] / packaging[2]) * (stren / 1000));
                        price = parseFloat(price);
                        price += parseFloat(packaging[1]);
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + " capsules<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + " --- " + quantity + " capsules" + "<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var del = 0;
                        //if($('input[name="topical_delivery"]:checked').val() == "delivery"){
                            //del = 7;
                        //}
                        price += del;
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup_topical = <?php echo $markup_topical; ?>;
                        var disp = <?php echo $dispensing_fee_topical; ?>;
                        var ship = <?php echo $shipping_fee_topical; ?>;
                        $.get("ajax.php?ing=" + ing + "&qty=" + quantity + "&mt=capsule", function(data){
                            price = parseFloat(price) + parseFloat(data);
                            price += ((markup_topical / 100) * price);
                            price += disp;
                            price += ship;
                            price = (parseFloat(price)).toFixed(2);
                            $('#topical_span').html(summary);
                            $('#topical_base_price').val(price);
                            $('#topical_price_span').html(price);
                            $('#topical_price').val(price);
                            var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                            rrp = (parseFloat(rrp)).toFixed(2);
                            $('#topical_rrp_span').html(rrp);
                            $('#topical_rrp').val(rrp);
                            $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                            showSummary();
                        });
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op){
                    var x = $("#orderCount").val();
                    if(op == "add"){
                        $("#orderCount").val(+x + 1);
                    }
                    else if(op == "sub"){
                        if(+x - 1 < 1){
                            return;
                        }
                        $("#orderCount").val(+x - 1);
                    }
                    orderCountChanged();
                }

                function orderCountChanged(){
                    var basePrice = $("#topical_base_price").val();
                    var orderCount = $("#orderCount").val();
                    basePrice = parseFloat(basePrice.replace(/,/g, ''));
                    orderCount = parseFloat(orderCount.replace(/,/g, ''));
                    var newPrice = basePrice * orderCount;
                    $("#topical_price_span").text(newPrice.toFixed(2));
                    $('#topical_price').val(newPrice.toFixed(2));
                }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['capsule_submit'])) { ?>
                        <h2>Capsules</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #3B00FF; color: #fff;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['capsule_submit'])) { ?>
                                <form class="border rounded p-2" id="capsule_form" action="" method="post">
                                    <div class="row mn">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Contact Name</label>
                                                <div class="input-group input-group-sm" id="contact_nam">
                                                    <input class="form-control form-control-sm"
                                                    name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Compound Name</label>
                                                <div class="input-group input-group-sm" id="compound_nam">
                                                    <input class="form-control form-control-sm"
                                                    name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mn">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                                <div class="input-group input-group-sm" id="topical_quan">
                                                    <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                    name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">capsules</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="topical_packaging_div" class="font-weight-bold">Capsule Type</label>
                                            <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                <select class="form-control form-control-sm" id="topical_packaging" name="topical_packaging" onchange="chgImg()" required>
                                                    <option value="">Select Capsule Type</option>
                                                    <?php
                                                        $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'capsule'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                if(isset($order) && $order['packaging'] == $row['name']){echo " selected=\"selected\" ";}
                                                                echo ">" . $row['name'] . "</option>";
                                                            }
                                                        }
                                                    ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mn">
                                        <div class="col-md-12">
                                            <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                        </div>
                                    </div>
                                    <div class="form-group row mn">
                                        <script>
                                            var ingreds = [];
                                            var names = [];
                                            var insur = [];
                                            <?php
                                                $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'capsule'");
                                                if ($result->num_rows > 0) {
                                                    while($row = $result->fetch_assoc()) {
                                                        ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                        ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                        ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                    }
                                                }
                                            ?>
                                        </script>
                                        <?php
                                            if(isset($order)){
                                                $apis = explode("_", $order['api']);
                                                $strn = explode("_", $order['strength']);
                                                for($i = 0; $i < count($apis) - 1; $i++){
                                                    $j = $i + 1;
                                                    ?>
                                                    <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                        <div class="col-md-4">
                                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                            value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'capsule'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        echo $row['name'];
                                                                    }
                                                                }
                                                            }
                                                            ?>" required />
                                                            <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                            value="<?php
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'capsule'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                    }
                                                                }
                                                            }
                                                            ?>" />
                                                        </div>
                                                        <div class="col-md-8">
                                                            <div class="input-group input-group-sm">
                                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                    id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn[$i])."\""; ?>>
                                                                <div class="input-group-append">
                                                                    <span class="input-group-text">mg</span>
                                                                </div>&nbsp;
                                                                <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                                <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?>
                                                                onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                    <option value="">Favorites</option>
                                                                    <?php
                                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'capsule' and customer = '" . $_SESSION['customer'] . "'");
                                                                        if ($result->num_rows > 0) {
                                                                            while($row = $result->fetch_assoc()) {
                                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                            }
                                                                        }
                                                                    ?>
                                                                </select>
                                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'capsule')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'capsule')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <script>
                                                        autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                    </script>
                                                <?php
                                                }
                                            }
                                            if(!isset($order)){
                                            ?>
                                            <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                                <div class="col-md-4">
                                                    <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                                    <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                            id="strength_1" placeholder="Strength" required>
                                                        <div class="input-group-append">
                                                            <span class="input-group-text">mg</span>
                                                        </div>&nbsp;
                                                        <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                        onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                        <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                        <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                            <option value="">Favorites</option>
                                                            <?php
                                                                $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'capsule' and customer = '" . $_SESSION['customer'] . "'");
                                                                if ($result->num_rows > 0) {
                                                                    while($row = $result->fetch_assoc()) {
                                                                        echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                    }
                                                                }
                                                            ?>
                                                        </select>
                                                        <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'capsule')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                        <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'capsule')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <script>
                                                autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"), insur);
                                            </script>
                                        <?php } ?>
                                    </div>
                                    <script>
                                        function chgImg(){
                                            var inp = $("#topical_packaging").val().split("-|-");
                                            inp = inp[1];
                                            document.getElementById("chg").src = inp;
                                        }
                                    </script>
                                    <div class="row my-2 mn">
                                        <div class="col-md-6">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                        <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                        <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                    <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                    <br />
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="calOrderCapsule();">Next <i class="fas fa-arrow-right"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <img style="width: 100%;" id="chg" src="" />
                                        </div>
                                        <div class="col-md-2"></div>
                                    </div>
                                    <div class="row my-2 su" style="display: none;">
                                        <div class="col-md-12" style="font-size: 14px;">
                                            <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                            <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                            <input type="hidden" name="topical_price" id="topical_price" value="" />
                                            <input type="hidden" name="apis" id="apis" value="" />
                                            <input type="hidden" name="strn" id="strn" value="" />
                                            <input type="hidden" name="packaging" id="packaging" value="" />
                                            <input type="hidden" name="signature_data" id="signature_data">
                                            <span id="topical_span"></span>
                                            
                                            <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                                <span style=" font-weight: bold;">RRP: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                                <span id="disp_span"></span><br /><br />
                                                <span style="color: #800000; font-weight: bold;">Total Price: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                            </div>
                                            <br />
                                            <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                            <label style="font-size: 16px; font-weight: bold;">
                                              <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                            </label>
                                            <label style="font-size: 16px; font-weight: bold;">
                                              <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                            </label>
                                            <script>
                                                function toggleCheckbox(selected) {
                                                    const yes = document.getElementById('yesBox');
                                                    const no = document.getElementById('noBox');
                                                    if (selected === 'yes') {
                                                        yes.checked = true;
                                                        no.checked = false;
                                                        document.getElementById('topical_submit').disabled = true;
                                                        document.getElementById('sig').style.display = 'inline';
                                                    } else {
                                                        no.checked = true;
                                                        yes.checked = false;
                                                        document.getElementById('topical_submit').disabled = false;
                                                        document.getElementById('sig').style.display = 'none';
                                                    }
                                                }
                                            </script>
                                            <div id="sig" style="display: none;">
                                                <br />
                                                Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                                Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                                License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                                Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                                <button type="button" onclick="clearCanvas()">Clear</button>
                                                <button type="button" onclick="prepareSignature()">Save</button>
                                                <script>
                                                    const canvas = document.getElementById('signature-pad');
                                                    const ctx = canvas.getContext('2d');
                                                    let drawing = false;
                                                    canvas.addEventListener('mousedown', (e) => {
                                                        drawing = true;
                                                        ctx.beginPath();
                                                        ctx.moveTo(e.offsetX, e.offsetY);
                                                    });
                                                    canvas.addEventListener('mousemove', (e) => {
                                                        if (drawing) {
                                                            ctx.lineTo(e.offsetX, e.offsetY);
                                                            ctx.stroke();
                                                        }
                                                    });
                                                    canvas.addEventListener('mouseup', () => drawing = false);
                                                    canvas.addEventListener('mouseleave', () => drawing = false);
                                                    function clearCanvas() {
                                                        ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                    }
                                                    function prepareSignature() {
                                                        const dataURL = canvas.toDataURL('image/png');
                                                        document.getElementById('signature_data').value = dataURL;
                                                        document.getElementById('topical_submit').disabled = false;
                                                    }
                                                </script>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-10"></div>
                                                <div class="col-md-2">
                                                    <div class="input-group mb-3 float-right">
                                                        <div class="input-group-append">
                                                            <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                        </div>
                                                        <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number"
                                                            id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                        <div class="input-group-append">
                                                            <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                        </div>
                                                        <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12 text-center">
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                    <button type="submit" name="capsule_submit" id="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                                </div>
                                            </div>
                                            
                                            <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'capsule'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide='datepicker' /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                            
                                        </div>
                                    </div>
                                </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['capsule_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'capsule',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        null,
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'capsule' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>

        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_other") { ?>
            <?php
                if(isset($_GET['subvalue'])){
                    $result = $conn->query("select * from orders where id = '" . $_GET['subvalue'] . "' order by id desc");
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $order = $row;
                            break;
                        }
                    }
                }
            ?>
            <?php
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $shipping_fee = $row["shipping_fee_others"];
                    $dispensing_fee = $row["dispensing_fee_others"];
                    $markup = $row["markup_others"];
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
            ?>
            <script>
                function calOrderOther(){
                    if(
                        $('#other_form')[0].checkValidity() == true
                    ){
                        var price = 0;
                        var summary = "<span class='os'>Order Summary</span>";
                        summary += "<table class='table table-striped' style='font-size: 14px'>";
                        summary += "<thead><tr><th>Item Name</th><th>Type</th><th>Strength</th><th>Qty</th></tr></thead><tbody>";
                        var quantity = $("#topical_quantity").val();
                        var iter = "";
                        var stren = 0;
                        var amt = 0;
                        var rate = 0;
                        var tot = 0;
                        var apis = "";
                        var strn = "";
                        for(var i = 0; i < $('.active_ingredient').length; i++){
                            iter = $('.active_ingredient')[i].value.split("_");
                            apis += iter[0] + "_";
                            strn += $('.strength')[i].value + "mg_";
                            stren = $('.strength')[i].value;
                            amt = ((parseFloat(stren) / 1000) * quantity).toFixed(2);
                            rate = ((parseFloat(iter[1]) / parseFloat(iter[2])) * amt).toFixed(2);
                            tot += stren;
                            price += rate;
                            summary += "<tr><td>" + iter[0] + "</td><td>API</td><td>" + stren + " mg</td><td>" + (stren/1000) + " GM</td></tr>";
                        }
                        $("#apis").val(apis);
                        $("#strn").val(strn);
                        var packaging = $("#topical_packaging").val().split("_");
                        $("#packaging").val(packaging[0]);
                        //price += Math.round((packaging[1] / packaging[2]) * (stren / 1000));
                        price = parseFloat(price);
                        price += parseFloat(packaging[1]);
                        summary += "</tbody></table><br /><br />";
                        summary += "<b>Quantity:</b> " + quantity + " capsules<br />";
                        summary += "<b>Packaging:</b> " + packaging[0] + " --- " + quantity + " pieces" + "<br />";
                        //summary += "<b>Tag:</b> " + $("#topical_tag").val() + "<br />";
                        summary += "<b>Comments:</b> " + $("textarea#topical_comments").val() + "<br />";
                        //summary += "<b>Shipping Info:</b> " + $('input[name="topical_delivery"]:checked').val() + "<br />";
                        summary += "<br />";
                        var del = 0;
                        //if($('input[name="topical_delivery"]:checked').val() == "delivery"){
                            //del = 7;
                        //}
                        price += del;
                        var lab = 0;
                        var ing = $('.active_ingredient').length + 1;
                        var markup = <?php echo $markup; ?>;
                        var disp = <?php echo $dispensing_fee; ?>;
                        var ship = <?php echo $shipping_fee; ?>;
                        $.get("ajax.php?ing=" + ing + "&qty=" + quantity + "&mt=other", function(data){
                            price = parseFloat(price) + parseFloat(data);
                            price += ((markup / 100) * price);
                            price += disp;
                            price += ship;
                            price = (parseFloat(price)).toFixed(2);
                            $('#topical_span').html(summary);
                            $('#topical_base_price').val(price);
                            $('#topical_price_span').html(price);
                            $('#topical_price').val(price);
                            var rrp = parseFloat(price) + parseFloat((7 / 100) * price) + parseFloat(12.15);
                            rrp = (parseFloat(rrp)).toFixed(2);
                            $('#topical_rrp_span').html(rrp);
                            $('#topical_rrp').val(rrp);
                            $('#disp_span').html("*(based on <br />7% mark up + $12.15 disp. fee)");
                            showSummary();
                        });
                    } else {
                        alert("Please fill all required fields");
                    }
                }
                function showSummary(){
                    $('.mn').hide();
                    $('.su').show();
                }
                function showMain(){
                    $('.su').hide();
                    $('.mn').show();
                }
                function changeOrderCount(op)
            {
                var x = $("#orderCount").val();
                if(op == "add")
                {
                $("#orderCount").val(+x + 1);
                }
                else if(op == "sub")
                {
                if(+x - 1 < 1)
                {
                    return;
                }
                $("#orderCount").val(+x - 1);
                }
                orderCountChanged();
            }

            function orderCountChanged()
            {
                var basePrice = $("#topical_base_price").val();
                var orderCount = $("#orderCount").val();
                basePrice = parseFloat(basePrice.replace(/,/g, ''));
                orderCount = parseFloat(orderCount.replace(/,/g, ''));
                var newPrice = basePrice * orderCount;
                $("#topical_price_span").text(newPrice.toFixed(2));
                $('#topical_price').val(newPrice.toFixed(2));
            }
            </script>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['other_submit'])) { ?>
                    <h2>Others</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #007BFF; color: #fff;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['other_submit'])) { ?>
                            <form class="border rounded p-2" id="other_form" action="" method="post">
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Contact Name</label>
                                            <div class="input-group input-group-sm" id="contact_nam">
                                                <input class="form-control form-control-sm"
                                                name="contact_name" id="contact_name" placeholder="Enter Contact Name" <?php if(isset($order)){echo "value=\"".$order['contact_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Compound Name</label>
                                            <div class="input-group input-group-sm" id="compound_nam">
                                                <input class="form-control form-control-sm"
                                                name="compound_name" id="compound_name" placeholder="Enter Compound Name" <?php if(isset($order)){echo "value=\"".$order['compound_name']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="topical_quan" class="font-weight-bold">Quantity</label>
                                            <div class="input-group input-group-sm" id="topical_quan">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm"
                                                name="topical_quantity" id="topical_quantity" placeholder="Enter Quantity" required <?php if(isset($order)){echo "value=\"".$order['quantity']."\"";} ?>>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">units</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="final_for" class="font-weight-bold">Final Form</label>
                                            <div class="input-group input-group-sm" id="final_for">
                                                <select class="form-control form-control-sm" name="final_form_option" id="final_form_option">
                                                    <option value="">Select Final Form</option>
                                                    <option value="Cream" <?php if($order['final_form'] == "Cream"){echo "selected";} ?>>Cream</option>
                                                    <option value="Ointment" <?php if($order['final_form'] == "Ointment"){echo "selected";} ?>>Ointment</option>
                                                    <option value="Gel" <?php if($order['final_form'] == "Gel"){echo "selected";} ?>>Gel</option>
                                                    <option value="Lotion" <?php if($order['final_form'] == "Lotion"){echo "selected";} ?>>Lotion</option>
                                                    <option value="" onclick="cleartx();">Or Type Final Form</option>
                                                </select>
                                                <input style="display: none;" onchange="clearop();" class="form-control form-control-sm" name="final_form_text" id="final_form_text" placeholder="Or Type Final Form" 
                                                <?php if(isset($order) && $order['final_form'] != "Cream" && $order['final_form'] != "Ointment" && $order['final_form'] != "Gel" && $order['final_form'] != "Lotion"){echo "value=\"".$order['final_form']."\"";} ?>>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        function clearop(){ if(document.getElementById("final_form_text").value == "") { document.getElementById("final_form_option").style.display = "block"; document.getElementById("final_form_text").style.display = "none"; document.getElementById("final_form_option").value = ""; } }
                                        function cleartx(){ document.getElementById("final_form_option").style.display = "none"; document.getElementById("final_form_text").style.display = "block"; document.getElementById("final_form_text").value = ""; }
                                    </script>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <label for="topical_group_1" class="font-weight-bold">Active Ingredients (API)</label>
                                    </div>
                                </div>
                                <div class="form-group row mn">
                                    <script>
                                        var ingreds = [];
                                        var names = [];
                                        var insur = [];
                                        <?php
                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'other'");
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    ?> ingreds.push(<?php echo "'" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "',"; ?>); <?php
                                                    ?> names.push(<?php echo "'" . $row['name'] . "',"; ?>); <?php
                                                    ?> insur.push(<?php echo "'" . $row['insurance_value'] . "',"; ?>); <?php
                                                }
                                            }
                                        ?>
                                    </script>
                                    <?php
                                        if(isset($order)){
                                            $apis = explode("_", $order['api']);
                                            $strn = explode("_", $order['strength']);
                                            for($i = 0; $i < count($apis) - 1; $i++){
                                                $j = $i + 1;
                                                ?>
                                                <div class="input-group input-group-sm mb-1" id="topical_group_<?php echo $j; ?>">
                                                    <div class="col-md-4">
                                                        <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'other'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'];
                                                                }
                                                            }
                                                        }
                                                        ?>" required />
                                                        <input type="hidden" class="active_ingredient" id="active_ingredient_<?php echo $j; ?>"
                                                        value="<?php
                                                        $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'other'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                if($apis[$i] == $row['name']){
                                                                    echo $row['name'] . "_" . $row['price'] . "_" . $row['amount'];
                                                                }
                                                            }
                                                        }
                                                        ?>" />
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                                id="strength_<?php echo $j; ?>" placeholder="Strength" required <?php echo "value=\"".intval($strn[$i])."\""; ?>>
                                                            <div class="input-group-append">
                                                                <span class="input-group-text">mg</span>
                                                            </div>&nbsp;
                                                            <button type="button" class="btn btn-sm btn-outline-danger del" <?php if($j == 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add" <?php if($j > 1){ ?> style="visibility: hidden;" <?php } ?>
                                                            onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                            <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_<?php echo $j; ?>" onchange="putfav(this)">
                                                                <option value="">Favorites</option>
                                                                <?php
                                                                    $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'other' and customer = '" . $_SESSION['customer'] . "'");
                                                                    if ($result->num_rows > 0) {
                                                                        while($row = $result->fetch_assoc()) {
                                                                            echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                                        }
                                                                    }
                                                                ?>
                                                            </select>
                                                            <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_<?php echo $j; ?>" onclick="add_to_favorites(this, 'active', 'other')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_<?php echo $j; ?>" onclick="rem_favorite(this, 'active', 'other')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <script>
                                                    autocomplete(document.getElementById("active_ingredient_name_<?php echo $j; ?>"), names, ingreds, document.getElementById("active_ingredient_<?php echo $j; ?>"), insur);
                                                </script>
                                            <?php
                                            }
                                        }
                                        if(!isset($order)){
                                    ?>
                                    <div class="input-group input-group-sm mb-1" id="topical_group_1">
                                        <div class="col-md-4">
                                            <input type="text" autocomplete="off" class="form-control form-control-sm active_ingredient_name" id="active_ingredient_name_1" required />
                                            <input type="hidden" class="active_ingredient" id="active_ingredient_1" />
                                        </div>
                                        <div class="col-md-8">
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0" autocomplete="off" class="form-control form-control-sm strength"
                                                    id="strength_1" placeholder="Strength" required>
                                                <div class="input-group-append">
                                                    <span class="input-group-text">mg</span>
                                                </div>&nbsp;
                                                <button type="button" class="btn btn-sm btn-outline-danger del" style="visibility: hidden;"
                                                onclick="$(this).parent().parent().parent().remove();" title="Delete Row"><i class="fas fa-trash-alt"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline-dark add" onclick="clone_group()" title="Add Row"><i class="fas fa-plus"></i></button>&nbsp;
                                                <select class="form-control form-control-sm favorite_constituents" id="favorite_constituents_1" onchange="putfav(this)">
                                                    <option value="">Favorites</option>
                                                    <?php
                                                        $result = $conn->query("select * from favorite_constituents where category = 'active' and mixture_type = 'other' and customer = '" . $_SESSION['customer'] . "'");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<option value='" . $row['value'] . "'>" . $row['name'] . "</option>";
                                                            }
                                                        }
                                                    ?>
                                                </select>
                                                <button type="button" class="btn btn-sm btn-outline-dark add_fav" id="add_fav_1" onclick="add_to_favorites(this, 'active', 'other')" title="Add to favorites"><i class="fas fa-plus"></i> Fav</button>
                                                <button type="button" class="btn btn-sm btn-outline-dark rem_fav" id="rem_fav_1" onclick="rem_favorite(this, 'active', 'other')" title="Remove from favorites"><i class="fas fa-minus"></i> Fav</button>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        autocomplete(document.getElementById("active_ingredient_name_1"), names, ingreds, document.getElementById("active_ingredient_1"), insur);
                                    </script>
                                    <?php } ?>
                                </div>
                                <script>
                                    function chgImg(){
                                        var inp = $("#topical_packaging").val().split("-|-");
                                        inp = inp[1];
                                        document.getElementById("chg").src = inp;
                                    }
                                </script>
                                <div class="row my-2 mn">
                                    <div class="col-md-6">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label for="topical_packaging_div" class="font-weight-bold">Dosage Form</label>
                                                <div class="input-group input-group-sm mb-2 text-center" id="topical_packaging_div">
                                                    <select class="form-control form-control-sm" id="topical_packaging" name="topical_packaging" onchange="chgImg()" required>
                                                        <option value="">Select Dosage Form</option>
                                                        <?php
                                                            $result = $conn->query("select * from constituents where category = 'packaging' and mixture_type = 'other'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<option value='" . $row['name'] . "_" . $row['price'] . "_" . $row['amount'] . "_-|-" . $row['image'] . "'";
                                                                    if(isset($order) && $order['packaging'] == $row['name']){echo " selected=\"selected\" ";}
                                                                    echo ">" . $row['name'] . "</option>";
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="purpose_of_use" class="font-weight-bold">Purpose of Use (optional)</label>
                                                    <input class="form-control form-control-sm" name="purpose_of_use" id="purpose_of_use" placeholder="This will help us selecting proper base and packaging" 
                                                    <?php if(isset($order) ){echo "value=\"".$order['purpose_of_use']."\"";} ?> />
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <label for="topical_comments" class="font-weight-bold">Comments</label>
                                                <textarea name="topical_comments" id="topical_comments" class="form-control form-control-sm" rows="5"> <?php if(isset($order)){echo $order['comments'];} ?></textarea>
                                                <br />
                                                <button type="button" class="btn btn-sm btn-primary" onclick="calOrderOther();">Next <i class="fas fa-arrow-right"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <img style="width: 100%;" id="chg" src="" />
                                    </div>
                                    <div class="col-md-2"></div>
                                </div>
                                <div class="row my-2 su" style="display: none;">
                                    <div class="col-md-12" style="font-size: 14px;">
                                        <input type="hidden" name="topical_rrp" id="topical_rrp" value="" />
                                        <input type="hidden" name="topical_base_price" id="topical_base_price" value="" />
                                        <input type="hidden" name="topical_price" id="topical_price" value="" />
                                        <input type="hidden" name="apis" id="apis" value="" />
                                        <input type="hidden" name="strn" id="strn" value="" />
                                        <input type="hidden" name="packaging" id="packaging" value="" />
                                        <input type="hidden" name="signature_data" id="signature_data">
                                        <span id="topical_span"></span>
                                        
                                        <div style="width: 350px; height: 140px; padding: 15px 5px 5px 28px; background-image: url('pt.webp');  background-position: left;  background-repeat: no-repeat;  background-size: cover;">
                                            <span style=" font-weight: bold;">RRP: $</span><span style="font-weight: bold;" id="topical_rrp_span"></span>*<br />
                                            <span id="disp_span"></span><br /><br />
                                            <span style="color: #800000; font-weight: bold;">Total Price: $</span><span style="color: #800000; font-weight: bold;" id="topical_price_span"></span>
                                        </div>
                                        <br />
                                        <span style="font-size: 16px; font-weight: bold;">Does this compound contain any Narcotic or Controlled substance?</span>&nbsp;&nbsp;
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="yesBox" onclick="toggleCheckbox('yes')"> Yes
                                        </label>
                                        <label style="font-size: 16px; font-weight: bold;">
                                          <input type="checkbox" id="noBox" onclick="toggleCheckbox('no')"> No
                                        </label>
                                        <script>
                                            function toggleCheckbox(selected) {
                                                const yes = document.getElementById('yesBox');
                                                const no = document.getElementById('noBox');
                                                if (selected === 'yes') {
                                                    yes.checked = true;
                                                    no.checked = false;
                                                    document.getElementById('topical_submit').disabled = true;
                                                    document.getElementById('sig').style.display = 'inline';
                                                } else {
                                                    no.checked = true;
                                                    yes.checked = false;
                                                    document.getElementById('topical_submit').disabled = false;
                                                    document.getElementById('sig').style.display = 'none';
                                                }
                                            }
                                        </script>
                                        <div id="sig" style="display: none;">
                                            <br />
                                            Pharmacist Name:<br /><input type="text" name="signature_name" name="signature_name" value="<?php echo $_SESSION['customer']; ?>" /><br />
                                            Date:<br /><input type="text" name="signature_date" name="signature_date" value="<?php echo date("Y-m-d H:i:s"); ?>" /><br />
                                            License Number:<br /><input type="text" name="signature_license" name="signature_license" value="" /><br />
                                            Signature:<br /><canvas id="signature-pad" width="400" height="200" style="border:1px solid black;"></canvas><br />
                                            <button type="button" onclick="clearCanvas()">Clear</button>
                                            <button type="button" onclick="prepareSignature()">Save</button>
                                            <script>
                                                const canvas = document.getElementById('signature-pad');
                                                const ctx = canvas.getContext('2d');
                                                let drawing = false;
                                                canvas.addEventListener('mousedown', (e) => {
                                                    drawing = true;
                                                    ctx.beginPath();
                                                    ctx.moveTo(e.offsetX, e.offsetY);
                                                });
                                                canvas.addEventListener('mousemove', (e) => {
                                                    if (drawing) {
                                                        ctx.lineTo(e.offsetX, e.offsetY);
                                                        ctx.stroke();
                                                    }
                                                });
                                                canvas.addEventListener('mouseup', () => drawing = false);
                                                canvas.addEventListener('mouseleave', () => drawing = false);
                                                function clearCanvas() {
                                                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                                                }
                                                function prepareSignature() {
                                                    const dataURL = canvas.toDataURL('image/png');
                                                    document.getElementById('signature_data').value = dataURL;
                                                    document.getElementById('topical_submit').disabled = false;
                                                }
                                            </script>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-10"></div>
                                            <div class="col-md-2">
                                                <div class="input-group mb-3 float-right">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('sub')" style="cursor: pointer;">-</span>
                                                    </div>
                                                    <input style="font-size: 14px;" class="form-control text-center pl-4" name="orderCount" type="number"
                                                        id="orderCount" step="any" min="1" max="1000000" autocomplete="off" value="1" required="" pattern="\d*" onchange="orderCountChanged()">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text" onclick="changeOrderCount('add')" style="cursor: pointer;">+</span>
                                                    </div>
                                                    <small class="col-12 text-center" style="color: #949596;">Count</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="showMain();">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                                <button type="submit" name="other_submit" id="topical_submit" class="btn btn-sm btn-primary" disabled>Place Order <i class="fas fa-cart-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                        <script>
                                            function checkins(){
                                                var allset = false;
                                                const elements = document.getElementsByClassName("ins");
                                                for (let i = 0; i < elements.length; i++) {
                                                    if(elements[i].value == ""){
                                                        allset = false;
                                                    } else {
                                                        allset = true;
                                                    }
                                                }
                                                if(allset == true){
                                                    alert(`Insurance saved!`);
                                                } else {
                                                    alert(`Please fill all insurance fields!`);
                                                }
                                            }
                                            function showInsurance(){
                                                document.getElementById("insurance_box").style.display = "block";
                                                document.getElementById("hide_insurance").style.display = "inline-block";
                                                document.getElementById("show_insurance").style.display = "none";
                                            }
                                            function hideInsurance(){
                                                document.getElementById("insurance_box").style.display = "none";
                                                document.getElementById("hide_insurance").style.display = "none";
                                                document.getElementById("show_insurance").style.display = "inline-block";
                                            }
                                            function addRow(){
                                                var table = document.getElementById("custom_insurance_table");
                                                var num = parseInt(document.getElementById("custom_insurance_table_rows").value);
                                                num = num + 1;
                                                document.getElementById("custom_insurance_table_rows").value = num;
                                                var row;
                                                var cell1;
                                                var cell2;
                                                var cell3;
                                                var cell4;
                                                var cell5;
                                                var cell6;
                                                var cell7;
                                                row = table.insertRow(-1);
                                                cell1 = row.insertCell(0);
                                                cell2 = row.insertCell(1);
                                                cell3 = row.insertCell(2);
                                                cell4 = row.insertCell(3);
                                                cell5 = row.insertCell(4);
                                                cell6 = row.insertCell(5);
                                                cell7 = row.insertCell(6);
                                                cell1.innerHTML = "<input type='text' name='com_" + num + "' class='form-control form-control-sm ins' />";
                                                cell2.innerHTML = "<input type='text' name='ins_" + num + "' class='form-control form-control-sm ins' />";
                                                cell3.innerHTML = "<input type='text' name='din_" + num + "' class='form-control form-control-sm ins' />";
                                                cell4.innerHTML = "<input type='text' name='ref_" + num + "' class='form-control form-control-sm ins' />";
                                                cell5.innerHTML = "<input type='text' name='val_" + num + "' class='form-control form-control-sm ins' data-provide='datepicker' />";
                                                cell6.innerHTML = "<button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button>";
                                                cell7.innerHTML = "<button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button>";
                                            }
                                        </script>
                                        
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <button type="button" id="show_insurance" class="btn btn-sm btn-primary" onclick="showInsurance();">Show Insurance <i class="fas fa-shield-alt"></i></button>
                                                <button type="button" id="hide_insurance" style="display: none;" class="btn btn-sm btn-primary" onclick="hideInsurance();">Hide Insurance <i class="fas fa-shield-alt"></i></button>
                                            </div>
                                        </div>
                                        
                                        <div class="row my-2" id="insurance_box" style="display: none;">
                                            <div class="col-md-12 text-right">
                                                <label class="font-weight-bold">Insurance</label>
                                                <table class="table table-striped table-bordered" id="insurance_table">
                                                    <tr>
                                                        <th>Compound</th>
                                                        <?php
                                                            $result = $conn->query("select * from insurance");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    echo "<th scope='row'>".$row['name']."</th>";
                                                                }
                                                            }
                                                        ?>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        for($i = 0; $i < count($apis); $i++){
                                                            $result = $conn->query("select * from constituents where category = 'active' and mixture_type = 'other'");
                                                            if ($result->num_rows > 0) {
                                                                while($row = $result->fetch_assoc()) {
                                                                    if($apis[$i] == $row['name']){
                                                                        $inval = explode("_", $row['insurance_value']);
                                                                        echo "<tr>";
                                                                        echo "<td>" . $row['name'] . "</td>";
                                                                        for($f = 0; $f < count($inval) - 1; $f++){
                                                                            echo "<td>" . $inval[$f] . "</td>";
                                                                        }
                                                                        echo "</tr>";
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                    ?>
                                                </table>
                                                <label class="font-weight-bold">Your Information</label>
                                                <table id="custom_insurance_table" class="table table-striped table-bordered">
                                                    <tr>
                                                        <th>Compound Name</th>
                                                        <th>Insurance</th>
                                                        <th>DIN</th>
                                                        <th>Reference</th>
                                                        <th>Validity</th>
                                                        <th></th>
                                                        <th></th>
                                                    </tr>
                                                    <?php
                                                    if(isset($order)){
                                                        $cus_ro = explode("|", $order['insurance']);
                                                        for($i = 1; $i < count($cus_ro); $i++){
                                                            $cus_ce = explode("_", $cus_ro[$i]);
                                                            echo "
                                                             <tr>
                                                                <td><input type='text' name='com_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[0] . "' /></td>
                                                                <td><input type='text' name='ins_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[1] . "' /></td>
                                                                <td><input type='text' name='din_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[2] . "' /></td>
                                                                <td><input type='text' name='ref_" . $i . "' class='form-control form-control-sm ins' value='" . $cus_ce[3] . "' /></td>
                                                                <td><input type='text' name='val_" . $i . "' class='form-control form-control-sm ins' data-provide='datepicker' value='" . $cus_ce[4] . "' /></td>
                                                                <td><button type='button' class='btn btn-sm btn-outline-danger del' onclick='$(this).parent().parent().remove();'><i class='fas fa-trash-alt'></i></button></td>
                                                                <td><button type='button' class='btn btn-sm btn-primary' onclick='checkins();'><span>Save</span></button></td>
                                                            </tr>
                                                            ";
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td><input type="text" name="com_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ins_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="din_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="ref_1" class="form-control form-control-sm ins" /></td>
                                                        <td><input type="text" name="val_1" class="form-control form-control-sm ins" data-provide='datepicker' /></td>
                                                        <td><button type="button" class="btn btn-sm btn-outline-danger del" onclick="$(this).parent().parent().remove();"><i class="fas fa-trash-alt"></i></button></td>
                                                        <td><button type="button" class="btn btn-sm btn-primary" onclick="checkins();"><span>Save</span></button></td>
                                                    </tr>
                                                    <?php } ?>
                                                </table>
                                                <?php
                                                    if(isset($order)){
                                                        echo "<input type='hidden' name='custom_insurance_table_rows' id='custom_insurance_table_rows' value='" . $i . "' />";
                                                    } else {
                                                ?>
                                                <input type="hidden" name="custom_insurance_table_rows" id="custom_insurance_table_rows" value="1"/>
                                                <?php
                                                    }
                                                ?>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="addRow();">Add Row <i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['other_submit'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $cus_ins = "";
                                    if($_POST['final_form_text'] != "") { $final_form = $_POST['final_form_text']; } else { $final_form = $_POST['final_form_option']; }
                                    for($i = 1; $i <= $_POST['custom_insurance_table_rows']; $i++){
                                        if($_POST['com_'.$i] != "" && $_POST['ins_'.$i] != "" && $_POST['din_'.$i] != "" && $_POST['ref_'.$i] != "" && $_POST['val_'.$i] != "" && $_POST['com_'.$i] != null && $_POST['ins_'.$i] != null && $_POST['din_'.$i] != null && $_POST['ref_'.$i] != null && $_POST['val_'.$i] != null){
                                            $cus_ins .= "|" . $_POST['com_'.$i] . "_" . $_POST['ins_'.$i] . "_" . $_POST['din_'.$i] . "_" . $_POST['ref_'.$i] . "_" . $_POST['val_'.$i];
                                        }
                                    }
                                    $filename = "";
                                    $path = "";
                                    if (isset($_POST['signature_data'])) {
                                        $da = $_POST['signature_data'];
                                        $da = str_replace('data:image/png;base64,', '', $da);
                                        $da = str_replace(' ', '+', $da);
                                        $de = base64_decode($da);
                                        $path = __DIR__ . '/uploads/signature_' . time() . '.png';
                                        $filename = 'signature_' . time() . '.png';
                                        file_put_contents($path, $de);
                                    }
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'other',
                                        '" . $_POST['topical_quantity'] . "',
                                        '" . $_POST['orderCount'] . "',
                                        '" . $_POST['strn'] . "',
                                        '" . $_POST['apis'] . "',
                                        '',
                                        '" . $_POST['packaging'] . "',
                                        null,
                                        '" . $_POST['topical_comments'] . "',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $_POST['topical_price'] . "',
                                        '" . $_POST['topical_base_price'] . "',
                                        '" . $_POST['topical_rrp'] . "',
                                        null,
                                        '" . $_POST['contact_name'] . "',
                                        '" . $_POST['compound_name'] . "',
                                        '" . $final_form . "',
                                        '" . $cus_ins . "',
                                        '" . $_POST['purpose_of_use'] . "',
                                        null,
                                        '" . $_POST['signature_name'] . "',
                                        '" . $_POST['signature_date'] . "',
                                        '" . $_POST['signature_license'] . "',
                                        '" . $filename . "'
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-3">
                            <b>Messages:</b><br />
                            
                            <?php
                                $result = $conn->query("select * from messages where category = 'other' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        echo "<span class='font-italic' style='font-size:14px;'>" . substr($row["date"], 0, 10) . "</span><br /><div class='ql-editor'>" . $row["message"] . "</div>";
                                    }
                                }
                            ?>
                            <script>
                                const elements = document.getElementsByClassName("ql-editor");
                                for (let i = 0; i < elements.length; i++) {
                                    elements[i].style.height = "auto";
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "order_type_bulk_order") { ?>
        <?php
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                    $customer_id = $row['id'];
                }
            }
        ?>
        <main role="main">
            <div class="pad col-md-12">
                <?php if (!isset($_POST['bulk_inputs'])) { ?><h2>Bulk Order</h2><?php } ?>
                <div class="row">
                    <div class="col-md-1">
                        <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                        <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                        <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                        <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                        <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                        <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #0050FF; color: #fff;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                        <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                        <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                    </div>
                    <div class="col-md-8">
                        <?php if (!isset($_POST['bulk_submit']) && !isset($_POST['bulk_inputs'])) { ?>
                            <form class="border rounded p-3" action="" method="post">
                                <div class="row mn">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Product</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Pack Size</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Quantity</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Price</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Per Quantity</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Total</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                    $result = $conn->query("select * from bulk_order order by id desc");
                                    if ($result->num_rows > 0) {
                                        $i = 1;
                                        while($row = $result->fetch_assoc()) {
                                            $prs = explode("_", $row['prices']);
                                            $price = "";
                                            for($j = 0; $j < count($prs); $j++){
                                                $ite = explode(":", $prs[$j]);
                                                if($ite[0] == $customer_id){
                                                    $price = floatval($ite[1]);
                                                }
                                            }
                                            $title = str_replace("\n", "<br />", $row['title']);
                                            echo "<input type='hidden' name='title_" . $i . "' value='" . $title . "' />";
                                            echo "<input type='hidden' name='pack_size_" . $i . "' value='" . $row['pack_size'] . "' />";
                                            echo "<input type='hidden' name='price_" . $i . "' value='" . $price . "' />";
                                            echo "<input type='hidden' name='per_quantity_" . $i . "' value='" . $row['per_quantity'] . "' />";
                                            echo "<input type='hidden' value='" . $_COOKIE['total_' . $i] . "' name='total_" . $i . "' id='total_" . $i . "' />";
                                            echo "<div class='row mn'>
                                                <div class='col-md-4 border rounded p-1'>" . $title . "</div>
                                                <div class='col-md-2 border rounded p-1'>" . $row['pack_size'] . "</div>
                                                <div class='col-md-2 border rounded p-1'><input type='number' min='1' style='width: 70%;' name='qty_" . $i . "' id='qty_" . $i . "' onchange='cal_ttl(`". $i . "`, `" . $price . "`);' onkeyup='cal_ttl(`". $i . "`, `" . $price . "`);' /></div>
                                                <div class='col-md-1 border rounded p-1'>" . $price . "</div>
                                                <div class='col-md-2 border rounded p-1'>" . $row['per_quantity'] . "</div>
                                                <div class='col-md-1 border rounded p-1'><span id='ttl_" . $i . "'></span></div>
                                            </div>";
                                            $i++;
                                        }
                                    }
                                ?>
                                <input type="hidden" name="total_rows" value="<?php echo $i - 1; ?>" />
                                <div class="row">
                                    <div class="col-md-12">
                                        <input type="hidden" name="bulk_submit" value="yes" />
                                        <button style="margin-top: 5px;" type="submit" name="prescription_submit" class="btn btn-sm btn-primary">Next <i class="fas fa-arrow-right"></i></button>
                                    </div>
                                </div>
                            </form>
                        <?php } ?>
                        <?php if (isset($_POST['bulk_submit']) && !isset($_POST['bulk_inputs'])) { ?>
                            <form class="border rounded p-3" action="" method="post">
                                <span class='os'>Order Summary</span>
                                <table class="table table-striped" style='font-size: 14px'>
                                    <thead>
                                        <tr>
                                            <th style='text-align: center;'>Product</th>
                                            <th style='text-align: center;'>Pack Size</th>
                                            <th style='text-align: center;'>Quantity</th>
                                            <th style='text-align: center;'>Price</th>
                                            <th style='text-align: center;'>Per Quantity</th>
                                            <th style='text-align: center;'>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $total_due = 0;
                                        for($i = 1; $i <= $_POST['total_rows']; $i++){
                                            if($_POST['qty_' . $i] != "") {
                                                echo "<tr>";
                                                echo "<td>" . $_POST['title_' . $i] . "</td>";
                                                echo "<td>" . $_POST['pack_size_' . $i] . "</td>";
                                                echo "<td style='text-align: center;'>" . $_POST['qty_' . $i] . "</td>";
                                                echo "<td style='text-align: center;'>$" . $_POST['price_' . $i] . "</td>";
                                                echo "<td style='text-align: center;'>" . $_POST['per_quantity_' . $i] . "</td>";
                                                echo "<td style='text-align: center;'>$" . $_POST['total_' . $i] . "</td>";
                                                echo "</tr>";
                                                $total_due += $_POST['total_' . $i];
                                            }
                                        }
                                        echo "<tr><td colspan=5 style='text-align: right; font-weight: bold;'>Total Due: </td><td style='text-align: center; font-weight: bold;'>$" . $total_due . "</td></tr>";
                                        ?>
                                    </tbody>
                                </table>
                                <div class="row">
                                    <div class="col-md-12 text-center">
                                        <input type="hidden" name="bulk_inputs" value='<?php echo json_encode($_POST); ?>' />
                                        <button type="button" class="btn btn-sm btn-primary" onclick="window.history.go(-1); return false;">Previous <i class="fas fa-arrow-left"></i></button>&nbsp;
                                        <button type="submit" name="topical_submit" class="btn btn-sm btn-primary">Place Order <i class="fas fa-cart-plus"></i></button>
                                    </div>
                                </div>
                            </form>
                        <?php } ?>
                            <?php
                                if (isset($_POST['bulk_inputs'])) {
                                    $inp = json_decode($_POST['bulk_inputs'], true);
                                    $total_due = 0;
                                    for($i = 1; $i <= $inp['total_rows']; $i++){
                                        if($inp['qty_' . $i] != "") {
                                            $total_due += $inp['total_' . $i];
                                        }
                                    }
                                    $inx = "";
                                    for($i = 1; $i <= $inp['total_rows']; $i++){
                                        if($inp['qty_' . $i] != "") {
                                            $inx .= "Product: " . $inp['title_' . $i] . " | Pack Size: " . $inp['pack_size_' . $i] . " | Quantity: " . $inp['qty_' . $i] . " | Price: " . $inp['price_' . $i] . " | Per Quantity: " . $inp['per_quantity_' . $i] . " | Total: " . $inp['total_' . $i] . "__";
                                        }
                                    }
                                    $time = date("Y-m-d H:i:s");
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'bulk_order',
                                        null,
                                        null,
                                        '',
                                        '" . $inx . "',
                                        null,
                                        null,
                                        null,
                                        '',
                                        '" . $_SESSION['customer'] . "',
                                        '" . $total_due . "',
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                    echo "<div style='width: 100%; text-align: center;'>";
                                    echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                    echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                    echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        <script>
                            function cal_ttl(i, prc) {
                                var qty_val = document.getElementById('qty_' + i).value;
                                var total = qty_val * prc;
                                document.cookie = "total_" + i + "=" + total;
                                document.getElementById('total_' + i).value = total;
                                document.getElementById('ttl_' + i).innerHTML = total;
                            }
                        </script>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </main>
        <?php } ?>

        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "upload_prescription") { ?>
        <?php
            $result = $conn->query("select * from users where username = '" . $_SESSION['customer'] . "'");
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $allow_topical = $row['allow_topical'];
                    $allow_topical_hrt = $row['allow_topical_hrt'];
                    $allow_capsule = $row['allow_capsule'];
                    $allow_oral_liquid = $row['allow_oral_liquid'];
                    $allow_smla = $row['allow_smla'];
                    $allow_others = $row['allow_others'];
                    $allow_bulk_order = $row['allow_bulk_order'];
                    $allow_prescription = $row['allow_prescription'];
                }
            }
        ?>
            <main role="main">
                <div class="pad col-md-12">
                    <?php if (!isset($_POST['prescription_submit'])) { ?>
                    <h2>Prescription Upload</h2>
                    <?php } ?>
                    <div class="row">
                        <div class="col-md-1">
                            <?php if($allow_topical == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical')">Topicals</a><br /><?php } ?>
                            <?php if($allow_smla == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_simple_mixing_level_a')">Simple Mixing<br />(Level A)</a><br /><?php } ?>
                            <?php if($allow_topical_hrt == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_topical_hrt')">Topical HRT</a><br /><?php } ?>
                            <?php if($allow_oral_liquid == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_oral_liquid')">Oral Liquids</a><br /><?php } ?>
                            <?php if($allow_capsule == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_capsule')">Capsules</a><br /><?php } ?>
                            <?php if($allow_bulk_order == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_bulk_order')">Bulk Order</a><br /><?php } ?>
                            <?php if($allow_others == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none;" onclick="subform('order_type_other')">Others</a><br /><?php } ?>
                            <?php if($allow_prescription == 1){ ?><a href="#" class="hpbtnx" style="text-decoration: none; background-color: #00A3FF; color: #fff;" onclick="subform('upload_prescription')">Prescription</a><?php } ?>
                        </div>
                        <div class="col-md-8">
                            <?php if (!isset($_POST['prescription_submit'])) { ?>
                            <form class="border rounded p-2" action="" enctype="multipart/form-data" method="post">
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <label class="font-weight-bold">Please select your prescription file:</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mn">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <div class="input-group input-group-sm">
                                                <input type="file" class="form-control form-control-sm" name="prescription_file" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 text-center">
                                        <button type="submit" name="prescription_submit" class="btn btn-sm btn-primary">Place Order <i class="fas fa-cart-plus"></i></button>
                                    </div>
                                </div>
                            </form>
                            <?php } ?>
                            <?php
                                if (isset($_POST['prescription_submit'])) {
                                    $info = pathinfo($_FILES['prescription_file']['name']);
                                    $ext = $info['extension'];
                                    $newname = date("Y-M-d_H:i:s") . "." . $ext;
                                    $target = 'uploads/'.$newname;
                                    move_uploaded_file($_FILES['prescription_file']['tmp_name'], $target);
                                    $time = date("Y-m-d H:i:s");
                                    $res = $conn->query("insert into orders values(
                                        null,
                                        null,
                                        '" . $time . "',
                                        'prescription',
                                        null,
                                        null,
                                        '',
                                        '" . $target . "',
                                        null,
                                        null,
                                        null,
                                        '',
                                        '" . $_SESSION['customer'] . "',
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null,
                                        null
                                    )");
                                    $last_id = $conn->insert_id;
                                    $msg = faxit($last_id, $conn);
                                    send_fax($msg);
                                    $from = "admin@rxcompounding.ca";
                                    $subject = "Rx Compounding Pharmacy";
                                    $headers = "From: $from"; 
                                    $headers .= "MIME-Version: 1.0\r\n";
                                    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                                    mail("17807607713@efaxsend.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    mail("pharmacyrxcompounding@gmail.com", "Rx Compounding Pharmacy", $msg, $headers, "-f " . $from);
                                    if ($res == TRUE) {
                                        echo "<div style='width: 100%; text-align: center;'>";
                                        echo "<h2>Thank you for your order (No. " . $last_id . ")</h2>";
                                        echo "<span style='font-size: 23px;'>You will soon receive confirmation of your order along with shipping date.</span>";
                                        echo "</div>";
                                    } else {
                                        echo "<script>alert('Error: " . $conn->error . "');</script>";
                                    }
                                }
                            ?>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "list_orders") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Your Orders</h2>
                    <div class="row">
                        <div class="col-md-12">
                            <table id="order-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Order Date</th>
                                        <th>Mixture Type</th>
                                        <th>Total Quantity</th>
                                        <th>Order Count</th>
                                        <th>Strength</th>
                                        <th>API(s)</th>
                                        <th>Base</th>
                                        <th>Packaging</th>
                                        <th>Comments</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Contact Name</th>
                                        <th>Compound Name</th>
                                        <th>Final Form</th>
                                        <th>Insurance</th>
                                        <th>Reorder</th>
                                        <th>Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from orders where customer = '".$_SESSION['customer']."' and (status <> 'Completed' or status is null)");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $api = str_replace("_", "turab", $row['api']);
                                                $api = str_replace(" ", "&nbsp;", $api);
                                                $api = str_replace("-", "&nbsp;", $api);
                                                $api = str_replace("turab", "<br />", $api);
                                                $arr = explode("_", $row['strength']);
                                                $stn = "";
                                                for($i = 0; $i < count($arr) - 1; $i++){
                                                    $stn .= ((intval($arr[$i]) / 100) * $row['quantity']) . "gm<br />";
                                                }
                                                echo "<tr>
                                                    <th scope='row'>".$row['id']."</th>
                                                    <td>".$row['order_date']."</td>
                                                    <td>".$row['order_type']."</td>
                                                    <td>".$row['quantity']."</td>
                                                    <td>".$row['order_count']."</td>
                                                    <td style='text-align: right;'>".$stn."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['api'] . "'>" . substr($row['api'], 8, strlen($row['api'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$api."</td>";
                                                    }
                                                    echo "
                                                    <td>".$row['base']."</td>
                                                    <td>".$row['packaging']."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['comments'] . "'>" . substr($row['comments'], 8, strlen($row['comments'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$row['comments']."</td>";
                                                    }
                                                echo "  
                                                    <td>".$row['price']."</td>
                                                    <td>".$row['status']."</td>
                                                    <td>".$row['contact_name']."</td>
                                                    <td>".$row['compound_name']."</td>
                                                    <td>".$row['final_form']."</td>
                                                    <td>".$row['insurance']."</td>
                                                    <td><a href='#' onclick='subform(`order_type_".$row['order_type']."`, `".$row['id']."`)'><i class='fas fa-shopping-cart'></i> reorder</a></td>
                                                    <td>";
                                                    if ($row['order_type'] != "prescription" && $row['order_type'] != "bulk_order") {
                                                        echo "<a href='./invoice.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    if ($row['order_type'] == "bulk_order") {
                                                        echo "<a href='./invoice_3.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    echo "</td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>
                                $('#order-table').DataTable({
                                    "order": [[ 0, "desc" ]]
                                });
                                function invoice(order){
                                    alert('Order ID: ' + order);
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "list_completed_orders") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Your Completed Orders</h2>
                    <div class="row">
                        <div class="col-md-12">
                            <table id="order-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Order Date</th>
                                        <th>Mixture Type</th>
                                        <th>Total Quantity</th>
                                        <th>Order Count</th>
                                        <th>Strength</th>
                                        <th>API(s)</th>
                                        <th>Base</th>
                                        <th>Packaging</th>
                                        <th>Comments</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Contact Name</th>
                                        <th>Compound Name</th>
                                        <th>Final Form</th>
                                        <th>Insurance</th>
                                        <th>Reorder</th>
                                        <th>Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from orders where customer = '".$_SESSION['customer']."' and status = 'Completed'");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $api = str_replace("_", "turab", $row['api']);
                                                $api = str_replace(" ", "&nbsp;", $api);
                                                $api = str_replace("-", "&nbsp;", $api);
                                                $api = str_replace("turab", "<br />", $api);
                                                $arr = explode("_", $row['strength']);
                                                $stn = "";
                                                for($i = 0; $i < count($arr) - 1; $i++){
                                                    $stn .= ((intval($arr[$i]) / 100) * $row['quantity']) . "gm<br />";
                                                }
                                                echo "<tr>
                                                    <th scope='row'>".$row['id']."</th>
                                                    <td>".$row['order_date']."</td>
                                                    <td>".$row['order_type']."</td>
                                                    <td>".$row['quantity']."</td>
                                                    <td>".$row['order_count']."</td>
                                                    <td style='text-align: right;'>".$stn."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['api'] . "'>" . substr($row['api'], 8, strlen($row['api'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$api."</td>";
                                                    }
                                                    echo "
                                                    <td>".$row['base']."</td>
                                                    <td>".$row['packaging']."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['comments'] . "'>" . substr($row['comments'], 8, strlen($row['comments'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$row['comments']."</td>";
                                                    }
                                                echo "  
                                                    <td>".$row['price']."</td>
                                                    <td>".$row['status']."</td>
                                                    <td>".$row['contact_name']."</td>
                                                    <td>".$row['compound_name']."</td>
                                                    <td>".$row['final_form']."</td>
                                                    <td>".$row['insurance']."</td>
                                                    <td><a href='#' onclick='subform(`order_type_".$row['order_type']."`, `".$row['id']."`)'><i class='fas fa-shopping-cart'></i> reorder</a></td>
                                                    <td>";
                                                    if ($row['order_type'] != "prescription" && $row['order_type'] != "bulk_order") {
                                                        echo "<a href='./invoice.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    if ($row['order_type'] == "bulk_order") {
                                                        echo "<a href='./invoice_3.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    echo "</td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>
                                $('#order-table').DataTable({
                                    "order": [[ 0, "desc" ]]
                                });
                                function invoice(order){
                                    alert('Order ID: ' + order);
                                }
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>

        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "receipts") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Receipts</h2>
                    <form action="./invoice_4.php" method="post" target="_blank"> 
                        <div class="row">
                            <div class="col-md-2"></div>
                            <div class="col-md-3">
                                <label for="date_range_start">Starting Date:</label><br />
                                <input type="date" name="date_range_start" id="date_range_start" style="width: 100%;" />
                            </div>
                            <div class="col-md-3">
                                <label for="date_range_end">Ending Date:</label><br />
                                <input type="date" name="date_range_end" id="date_range_end" style="width: 100%;" />
                            </div>
                            <div class="col-md-2">
                                <br />
                                <input type="submit" value="Generate Receipt Report" style="width: 100%;" />
                            </div>
                            <div class="col-md-2"></div>
                        </div>
                    </form>
                </div>
            </main>
        <?php } ?>

        <?php
            }
            if (isset($_SESSION['admin'])) {
        ?>
        
        <div class="tp">
            <div class="row lf">
                <a href="https://rxcompounding.ca"><img style="height: 60px; margin-top: 10px; margin-bottom: 10px; margin-left: 10px;" src="big_logo.svg" /></a>
            </div>
            <div style="position: absolute; top: 5px; right: 10vw; font-size: 17px;">
                <span>Welcome <?php echo $_SESSION['admin']; ?></span>&nbsp;&nbsp;|&nbsp;&nbsp;<a href="#" onclick="subform('logout')">Logout</a>
            </div>
            <div class="row fl">
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('customer_orders')">Orders</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('customer_completed_orders')">Completed Orders</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_users')">Users</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_constituents')">Constituents</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_insurance')">Insurance</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_labour')">Labour</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_bulk_order')">Bulk Order</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_license')">License</a></div>
                <div class="tpe" style="width: 10%; display: inline-block"><a href="#" onclick="subform('edit_message')">Messages</a></div>
            </div>
        </div>
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_users" || $_GET['subinput'] == "delete_user")) {
            if ($_GET['subinput'] == "delete_user") {
                $result = $conn->query("delete from users where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('User has been deleted');</script>";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
            ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Users</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_user')">Create User <i class="fas fa-plus"></i></button>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <table id="users-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Shipping Fee</th>
                                        <th>Dispensing Fee</th>
                                        <th>Markup</th>
                                        <th>Name</th>
                                        <th>Detail</th>
                                        <th>Account Number</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from users");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>
                                                    <td scope='row'>".$row['username']."</td>
                                                    <td scope='row'>".$row['role']."</td>
                                                    <td scope='row'>".$row['shipping_fee_topical']."</td>
                                                    <td scope='row'>".$row['dispensing_fee_topical']."</td>
                                                    <td scope='row'>".$row['markup_topical']."</td>
                                                    <td scope='row'>".$row['name']."</td>
                                                    <td scope='row'>".str_replace("\r\n", "<br />",$row['details'])."</td>
                                                    <td scope='row'>".$row['account_topical']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_user`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_user`, `".$row['id']."`)'></i></td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>$('#users-table').DataTable();</script>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_user") { ?>
        <main role="main">
            <div class="pad col-md-12">
                <h2>Edit User</h2>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                        <?php
                            if (isset($_POST['update_id'])) {
                                if (isset($_POST['updatePassword']) && strlen($_POST['updatePassword']) > 0) {
                                    $result = $conn->query("update users set 
                                        name = '".$_POST['updateName']."',
                                        username = '".$_POST['updateUsername']."',
                                        password = '".hash('sha256', $_POST['updatePassword'])."',
                                        role = '".$_POST['updateRole']."',
                                        shipping_fee_topical = '".$_POST['updateShippingFeeTopical']."',
                                        dispensing_fee_topical = '".$_POST['updateDispensingFeeTopical']."',
                                        markup_topical = '".$_POST['updateMarkupTopical']."',
                                        account_topical = '".$_POST['updateAccountTopical']."',
                                        shipping_fee_topical_hrt = '".$_POST['updateShippingFeeTopicalHRT']."',
                                        dispensing_fee_topical_hrt = '".$_POST['updateDispensingFeeTopicalHRT']."',
                                        markup_topical_hrt = '".$_POST['updateMarkupTopicalHRT']."',
                                        account_topical_hrt = '".$_POST['updateAccountTopicalHRT']."',
                                        shipping_fee_capsule = '".$_POST['updateShippingFeeCapsule']."',
                                        dispensing_fee_capsule = '".$_POST['updateDispensingFeeCapsule']."',
                                        markup_capsule = '".$_POST['updateMarkupCapsule']."',
                                        account_capsule = '".$_POST['updateAccountCapsule']."',
                                        shipping_fee_oral_liquid = '".$_POST['updateShippingFeeOralLiquid']."',
                                        dispensing_fee_oral_liquid = '".$_POST['updateDispensingOralLiquid']."',
                                        markup_oral_liquid = '".$_POST['updateMarkupOralLiquid']."',
                                        account_oral_liquid = '".$_POST['updateAccountOralLiquid']."',
                                        shipping_fee_smla = '".$_POST['updateShippingFeeSMLA']."',
                                        dispensing_fee_smla = '".$_POST['updateDispensingFeeSMLA']."',
                                        markup_smla = '".$_POST['updateMarkupSMLA']."',
                                        account_smla = '".$_POST['updateAccountSMLA']."',
                                        shipping_fee_others = '".$_POST['updateShippingFeeOthers']."',
                                        dispensing_fee_others = '".$_POST['updateDispensingFeeOthers']."',
                                        markup_others = '".$_POST['updateMarkupOthers']."',
                                        account_others = '".$_POST['updateAccountOthers']."',
                                        details = '".$_POST['updateDetails']."',
                                        allow_topical = '".$_POST['updateAllowTopical']."',
                                        allow_topical_hrt = '".$_POST['updateAllowTopicalHRT']."',
                                        allow_capsule = '".$_POST['updateAllowCapsule']."',
                                        allow_oral_liquid = '".$_POST['updateAllowOralLiquid']."',
                                        allow_smla = '".$_POST['updateAllowSMLA']."',
                                        allow_others = '".$_POST['updateAllowOthers']."',
                                        allow_bulk_order = '".$_POST['updateAllowBulkOrder']."',
                                        allow_prescription = '".$_POST['updateAllowPrescription']."'
                                        where id = '".$_POST['update_id']."'
                                    ");
                                } else {
                                    $result = $conn->query("update users set 
                                        username = '".$_POST['updateUsername']."',
                                        role = '".$_POST['updateRole']."',
                                        name = '".$_POST['updateName']."',
                                        shipping_fee_topical = '".$_POST['updateShippingFeeTopical']."',
                                        dispensing_fee_topical = '".$_POST['updateDispensingFeeTopical']."',
                                        markup_topical = '".$_POST['updateMarkupTopical']."',
                                        account_topical = '".$_POST['updateAccountTopical']."',
                                        shipping_fee_topical_hrt = '".$_POST['updateShippingFeeTopicalHRT']."',
                                        dispensing_fee_topical_hrt = '".$_POST['updateDispensingFeeTopicalHRT']."',
                                        markup_topical_hrt = '".$_POST['updateMarkupTopicalHRT']."',
                                        account_topical_hrt = '".$_POST['updateAccountTopicalHRT']."',
                                        shipping_fee_capsule = '".$_POST['updateShippingFeeCapsule']."',
                                        dispensing_fee_capsule = '".$_POST['updateDispensingFeeCapsule']."',
                                        markup_capsule = '".$_POST['updateMarkupCapsule']."',
                                        account_capsule = '".$_POST['updateAccountCapsule']."',
                                        shipping_fee_oral_liquid = '".$_POST['updateShippingFeeOralLiquid']."',
                                        dispensing_fee_oral_liquid = '".$_POST['updateDispensingFeeOralLiquid']."',
                                        markup_oral_liquid = '".$_POST['updateMarkupOralLiquid']."',
                                        account_oral_liquid = '".$_POST['updateAccountOralLiquid']."',
                                        shipping_fee_smla = '".$_POST['updateShippingFeeSMLA']."',
                                        dispensing_fee_smla = '".$_POST['updateDispensingFeeSMLA']."',
                                        markup_smla = '".$_POST['updateMarkupSMLA']."',
                                        account_smla = '".$_POST['updateAccountSMLA']."',
                                        shipping_fee_others = '".$_POST['updateShippingFeeOthers']."',
                                        dispensing_fee_others = '".$_POST['updateDispensingFeeOthers']."',
                                        markup_others = '".$_POST['updateMarkupOthers']."',
                                        account_others = '".$_POST['updateAccountOthers']."',
                                        details = '".$_POST['updateDetails']."',
                                        allow_topical = '".$_POST['updateAllowTopical']."',
                                        allow_topical_hrt = '".$_POST['updateAllowTopicalHRT']."',
                                        allow_capsule = '".$_POST['updateAllowCapsule']."',
                                        allow_oral_liquid = '".$_POST['updateAllowOralLiquid']."',
                                        allow_smla = '".$_POST['updateAllowSMLA']."',
                                        allow_others = '".$_POST['updateAllowOthers']."',
                                        allow_bulk_order = '".$_POST['updateAllowBulkOrder']."',
                                        allow_prescription = '".$_POST['updateAllowPrescription']."'
                                        where id = '".$_POST['update_id']."'
                                    ");
                                }
                                if ($result) {
                                    echo "<script>alert('User has been updated'); goBack();</script>";
                                } else {
                                    echo "<script>alert('An Error Occurred');</script>";
                                }
                            }
                        ?>
                        <?php
                            $result = $conn->query("select * from users where id = '".$_GET['subvalue']."'");
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $username = $row['username'];
                                    $name = $row['name'];
                                    $role = $row['role'];
                                    $shipping_fee_topical = $row['shipping_fee_topical'];
                                    $dispensing_fee_topical = $row['dispensing_fee_topical'];
                                    $markup_topical = $row['markup_topical'];
                                    $account_topical = $row['account_topical'];
                                    $shipping_fee_topical_hrt = $row['shipping_fee_topical_hrt'];
                                    $dispensing_fee_topical_hrt = $row['dispensing_fee_topical_hrt'];
                                    $markup_topical_hrt = $row['markup_topical_hrt'];
                                    $account_topical_hrt = $row['account_topical_hrt'];
                                    $shipping_fee_capsule = $row['shipping_fee_capsule'];
                                    $dispensing_fee_capsule = $row['dispensing_fee_capsule'];
                                    $markup_capsule = $row['markup_capsule'];
                                    $account_capsule = $row['account_capsule'];
                                    $shipping_fee_oral_liquid = $row['shipping_fee_oral_liquid'];
                                    $dispensing_fee_oral_liquid = $row['dispensing_fee_oral_liquid'];
                                    $markup_oral_liquid = $row['markup_oral_liquid'];
                                    $account_oral_liquid = $row['account_oral_liquid'];
                                    $shipping_fee_smla = $row['shipping_fee_smla'];
                                    $dispensing_fee_smla = $row['dispensing_fee_smla'];
                                    $markup_smla = $row['markup_smla'];
                                    $account_smla = $row['account_smla'];
                                    $shipping_fee_others = $row['shipping_fee_others'];
                                    $dispensing_fee_others = $row['dispensing_fee_others'];
                                    $markup_others = $row['markup_others'];
                                    $account_others = $row['account_others'];
                                    $details = $row['details'];
                                    $allow_topical = $row['allow_topical'];
                                    $allow_topical_hrt = $row['allow_topical_hrt'];
                                    $allow_capsule = $row['allow_capsule'];
                                    $allow_oral_liquid = $row['allow_oral_liquid'];
                                    $allow_smla = $row['allow_smla'];
                                    $allow_others = $row['allow_others'];
                                    $allow_bulk_order = $row['allow_bulk_order'];
                                    $allow_prescription = $row['allow_prescription'];
                                }
                            }
                        ?>
                        <form class="border rounded p-2" action="" method="post">
                            <div class="row my-2">
                                <div class="col-md-3">
                                    <label for="updateUsername" class="font-weight-bold">Username</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateUsername" name="updateUsername" placeholder="Enter New Username" value="<?php echo $username; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateName" class="font-weight-bold">Name</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateName" name="updateName" placeholder="Enter New Name" value="<?php echo $name; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updatePassword" class="font-weight-bold">Password</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updatePassword" name="updatePassword" placeholder="Enter New Password"><br />
                                        <span class="font-italic">*(Fill this field only if you wish to change the password, otherwise leave empty)</span>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateRole" class="font-weight-bold">Role</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <select class="form-control form-control-sm" id="updateRole" name="updateRole" required>
                                            <option value="customer" <?php if($role == "customer"){echo "selected";} ?>>customer</option>
                                            <option value="admin" <?php if($role == "admin"){echo "selected";} ?>>admin</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2 align-right">
                                    <label class="font-weight-bold" style="color: red;">Topical</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeTopical" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeTopical" name="updateShippingFeeTopical" placeholder="Enter New Fee Topical" value="<?php echo $shipping_fee_topical; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeTopical" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeTopical" name="updateDispensingFeeTopical" placeholder="Enter New Fee Topical" value="<?php echo $dispensing_fee_topical; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupTopical" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupTopical" name="updateMarkupTopical" placeholder="Enter New Markup Topical" value="<?php echo $markup_topical; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountTopical" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountTopical" name="updateAccountTopical" placeholder="Enter Account Topical" value="<?php echo $account_topical; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2">
                                    <label class="font-weight-bold" style="color: red;">Topical HRT</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeTopicalHRT" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeTopicalHRT" name="updateShippingFeeTopicalHRT" placeholder="Enter New Fee Topical HRT" value="<?php echo $shipping_fee_topical_hrt; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeTopicalHRT" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeTopicalHRT" name="updateDispensingFeeTopicalHRT" placeholder="Enter New Fee Topical HRT" value="<?php echo $dispensing_fee_topical_hrt; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupTopicalHRT" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupTopicalHRT" name="updateMarkupTopicalHRT" placeholder="Enter New Markup Topical" value="<?php echo $markup_topical_hrt; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountTopicalHRT" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountTopicalHRT" name="updateAccountTopicalHRT" placeholder="Enter Account Topical HRT" value="<?php echo $account_topical_hrt; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2">
                                    <label class="font-weight-bold" style="color: red;">Capsule</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeCapsule" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeCapsule" name="updateShippingFeeCapsule" placeholder="Enter New Fee Capsule" value="<?php echo $shipping_fee_capsule; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeCapsule" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeCapsule" name="updateDispensingFeeCapsule" placeholder="Enter New Fee Capsule" value="<?php echo $dispensing_fee_capsule; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupCapsule" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupCapsule" name="updateMarkupCapsule" placeholder="Enter New Markup Capsule" value="<?php echo $markup_capsule; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountCapsule" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountCapsule" name="updateAccountCapsule" placeholder="Enter Account Capsule" value="<?php echo $account_capsule; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2">
                                    <label class="font-weight-bold" style="color: red;">Oral Liquid</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeOralLiquid" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeOralLiquid" name="updateShippingFeeOralLiquid" placeholder="Enter New Fee OralLiquid" value="<?php echo $shipping_fee_oral_liquid; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeOralLiquid" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeOralLiquid" name="updateDispensingFeeOralLiquid" placeholder="Enter New Fee OralLiquid" value="<?php echo $dispensing_fee_oral_liquid; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupOralLiquid" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupOralLiquid" name="updateMarkupOralLiquid" placeholder="Enter New Markup Oral Liquid" value="<?php echo $markup_oral_liquid; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountOralLiquid" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountOralLiquid" name="updateAccountOralLiquid" placeholder="Enter Account Oral Liquid" value="<?php echo $account_oral_liquid; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2">
                                    <label class="font-weight-bold" style="color: red;">Simple Mixing Level A</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeSMLA" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeSMLA" name="updateShippingFeeSMLA" placeholder="Enter New Fee SMLA" value="<?php echo $shipping_fee_smla; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeSMLA" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeSMLA" name="updateDispensingFeeSMLA" placeholder="Enter New Fee SMLA" value="<?php echo $dispensing_fee_smla; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupSMLA" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupSMLA" name="updateMarkupSMLA" placeholder="Enter New Markup SMLA" value="<?php echo $markup_smla; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountSMLA" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountSMLA" name="updateAccountSMLA" placeholder="Enter Account SMLA" value="<?php echo $account_smla; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-2">
                                    <label class="font-weight-bold" style="color: red;">Others</label>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateShippingFeeOthers" class="font-weight-bold">Shipping Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateShippingFeeOthers" name="updateShippingFeeOthers" placeholder="Enter New Fee Others" value="<?php echo $shipping_fee_others; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="updateDispensingFeeOthers" class="font-weight-bold">Dispensing Fee</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateDispensingFeeOthers" name="updateDispensingFeeOthers" placeholder="Enter New Fee Others" value="<?php echo $dispensing_fee_others; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">$(CAD)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateMarkupOthers" class="font-weight-bold">Markup</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateMarkupOthers" name="updateMarkupOthers" placeholder="Enter New Markup Others" value="<?php echo $markup_others; ?>" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label for="updateAccountOthers" class="font-weight-bold">Account</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateAccountOthers" name="updateAccountOthers" placeholder="Enter Account Others" value="<?php echo $account_others; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-12">
                                    <label for="updateDetails" class="font-weight-bold">Details</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <textarea class="form-control form-control-sm" id="updateDetails" name="updateDetails" placeholder="Enter New Details" rows="6" required><?php echo $details; ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row my-2">
                                <div class="col-md-12">
                                    <b>Which Sections to Show to the User</b><br />
                                    <input type="checkbox" id="updateAllowTopical" name="updateAllowTopical" value="1" <?php if($allow_topical == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowTopical">Topical</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowTopicalHRT" name="updateAllowTopicalHRT" value="1" <?php if($allow_topical_hrt == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowTopicalHRT">Topical HRT</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowCapsule" name="updateAllowCapsule" value="1" <?php if($allow_capsule == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowCapsule">Capsule</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowOralLiquid" name="updateAllowOralLiquid" value="1" <?php if($allow_oral_liquid == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowOralLiquid">Oral Liquid</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowSMLA" name="updateAllowSMLA" value="1" <?php if($allow_smla == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowSMLA">Simple Mixing Level A</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowOthers" name="updateAllowOthers" value="1" <?php if($allow_others == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowOthers">Others</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowBulkOrder" name="updateAllowBulkOrder" value="1" <?php if($allow_bulk_order == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowBulkOrder">Bulk Order</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                    <input type="checkbox" id="updateAllowPrescription" name="updateAllowPrescription" value="1" <?php if($allow_prescription == '1'){ echo "checked";} ?>>&nbsp;<label for="updateAllowPrescription">Prescription</label>
                                </div>
                            </div>
                            <div class="mx-auto">
                                <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "create_user") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create User</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['createUsername'])) {
                                    $result = $conn->query("insert into users values(
                                        null,
                                        '".$_POST['createUsername']."',
                                        '".hash('sha256', $_POST['createPassword'])."',
                                        '".$_POST['createRole']."',
                                        '".$_POST['createName']."',
                                        '".$_POST['createDetails']."',
                                        '".$_POST['createShippingFeeTopical']."',
                                        '".$_POST['createDispensingFeeTopical']."',
                                        '".$_POST['createMarkupTopical']."',
                                        '".$_POST['createAccountTopical']."',
                                        '".$_POST['createShippingFeeTopicalHRT']."',
                                        '".$_POST['createDispensingFeeTopicalHRT']."',
                                        '".$_POST['createMarkupTopicalHRT']."',
                                        '".$_POST['createAccountTopicalHRT']."',
                                        '".$_POST['createShippingFeeCapsule']."',
                                        '".$_POST['createDispensingFeeCapsule']."',
                                        '".$_POST['createMarkupCapsule']."',
                                        '".$_POST['createAccountCapsule']."',
                                        '".$_POST['createShippingFeeOralLiquid']."',
                                        '".$_POST['createDispensingFeeOralLiquid']."',
                                        '".$_POST['createMarkupOralLiquid']."',
                                        '".$_POST['createAccountOralLiquid']."',
                                        '".$_POST['createShippingFeeSMLA']."',
                                        '".$_POST['createDispensingFeeSMLA']."',
                                        '".$_POST['createMarkupSMLA']."',
                                        '".$_POST['createAccountSMLA']."',
                                        '".$_POST['createShippingFeeOthers']."',
                                        '".$_POST['createDispensingFeeOthers']."',
                                        '".$_POST['createMarkupOthers']."',
                                        '".$_POST['createAccountOthers']."',
                                        '".$_POST['createAllowTopical']."',
                                        '".$_POST['createAllowTopicalHRT']."',
                                        '".$_POST['createAllowCapsule']."',
                                        '".$_POST['createAllowOralLiquid']."',
                                        '".$_POST['createAllowSMLA']."',
                                        '".$_POST['createAllowOthers']."',
                                        '".$_POST['createAllowBulkOrder']."',
                                        '".$_POST['createAllowPrescription']."'
                                        )
                                    ");
                                    if ($result) {
                                        echo "<script>alert('User has been created');</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-3">
                                        <label for="createUsername" class="font-weight-bold">Username</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createUsername" name="createUsername" placeholder="Enter Username" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createName" class="font-weight-bold">Name</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createName" name="createName" placeholder="Enter Name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createPassword" class="font-weight-bold">Password</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createPassword" name="createPassword" placeholder="Enter Password" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createRole" class="font-weight-bold">Role</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createRole" name="createRole" required>
                                                <option value="customer">customer</option>
                                                <option value="admin">admin</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2 align-right">
                                        <label class="font-weight-bold" style="color: red;">Topical</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeTopical" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeTopical" name="createShippingFeeTopical" placeholder="Enter New Fee Topical" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeTopical" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeTopical" name="createDispensingFeeTopical" placeholder="Enter New Fee Topical" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupTopical" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupTopical" name="createMarkupTopical" placeholder="Enter New Markup Topical" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountTopical" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountTopical" name="createAccountTopical" placeholder="Enter Account Topical" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2">
                                        <label class="font-weight-bold" style="color: red;">Topical HRT</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeTopicalHRT" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeTopicalHRT" name="createShippingFeeTopicalHRT" placeholder="Enter New Fee Topical HRT" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeTopicalHRT" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeTopicalHRT" name="createDispensingFeeTopicalHRT" placeholder="Enter New Fee Topical HRT" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupTopicalHRT" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupTopicalHRT" name="createMarkupTopicalHRT" placeholder="Enter New Markup Topical" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountTopicalHRT" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountTopicalHRT" name="createAccountTopicalHRT" placeholder="Enter Account Topical HRT" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2">
                                        <label class="font-weight-bold" style="color: red;">Capsule</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeCapsule" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeCapsule" name="createShippingFeeCapsule" placeholder="Enter New Fee Capsule" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeCapsule" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeCapsule" name="createDispensingFeeCapsule" placeholder="Enter New Fee Capsule" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupCapsule" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupCapsule" name="createMarkupCapsule" placeholder="Enter New Markup Capsule" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountCapsule" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountCapsule" name="createAccountCapsule" placeholder="Enter Account Capsule" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2">
                                        <label class="font-weight-bold" style="color: red;">Oral Liquid</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeOralLiquid" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeOralLiquid" name="createShippingFeeOralLiquid" placeholder="Enter New Fee OralLiquid" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeOralLiquid" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeOralLiquid" name="createDispensingFeeOralLiquid" placeholder="Enter New Fee OralLiquid" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupOralLiquid" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupOralLiquid" name="createMarkupOralLiquid" placeholder="Enter New Markup Oral Liquid" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountOralLiquid" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountOralLiquid" name="createAccountOralLiquid" placeholder="Enter Account Oral Liquid" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2">
                                        <label class="font-weight-bold" style="color: red;">Simple Mixing Level A</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeSMLA" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeSMLA" name="createShippingFeeSMLA" placeholder="Enter New Fee SMLA" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeSMLA" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeSMLA" name="createDispensingFeeSMLA" placeholder="Enter New Fee SMLA" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupSMLA" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupSMLA" name="createMarkupSMLA" placeholder="Enter New Markup SMLA" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountSMLA" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountSMLA" name="createAccountSMLA" placeholder="Enter Account SMLA" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-2">
                                        <label class="font-weight-bold" style="color: red;">Others</label>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createShippingFeeOthers" class="font-weight-bold">Shipping Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createShippingFeeOthers" name="createShippingFeeOthers" placeholder="Enter New Fee Others" value="7" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createDispensingFeeOthers" class="font-weight-bold">Dispensing Fee</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createDispensingFeeOthers" name="createDispensingFeeOthers" placeholder="Enter New Fee Others" value="18.15" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">$(CAD)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createMarkupOthers" class="font-weight-bold">Markup</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createMarkupOthers" name="createMarkupOthers" placeholder="Enter New Markup Others" value="7.25" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="createAccountOthers" class="font-weight-bold">Account</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createAccountOthers" name="createAccountOthers" placeholder="Enter Account Others" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label for="createDetails" class="font-weight-bold">Details</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <textarea class="form-control form-control-sm" id="createDetails" name="createDetails" placeholder="Enter Details" rows="6" required></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <b>Which Sections to Show to the User</b><br />
                                        <input type="checkbox" id="createAllowTopical" name="createAllowTopical" value="1" checked>&nbsp;<label for="createAllowTopical">Topical</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowTopicalHRT" name="createAllowTopicalHRT" value="1" checked>&nbsp;<label for="createAllowTopicalHRT">Topical HRT</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowCapsule" name="createAllowCapsule" value="1" checked>&nbsp;<label for="createAllowCapsule">Capsule</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowOralLiquid" name="createAllowOralLiquid" value="1" checked>&nbsp;<label for="createAllowOralLiquid">Oral Liquid</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowSMLA" name="createAllowSMLA" value="1" checked>&nbsp;<label for="createAllowSMLA">Simple Mixing Level A</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowOthers" name="createAllowOthers" value="1" checked>&nbsp;<label for="createAllowOthers">Others</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowBulkOrder" name="createAllowBulkOrder" value="1" checked>&nbsp;<label for="createAllowBulkOrder">Bulk Order</label>&nbsp;&nbsp;|&nbsp;&nbsp;
                                        <input type="checkbox" id="createAllowPrescription" name="createAllowPrescription" value="1" checked>&nbsp;<label for="createAllowPrescription">Prescription</label>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_constituents" || $_GET['subinput'] == "delete_constituents")) {
            if ($_GET['subinput'] == "delete_constituents") {
                $result = $conn->query("delete from constituents where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Constituent has been deleted');</script>";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
            ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Constituents</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_constituents')">Create Constituent <i class="fas fa-plus"></i></button>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <table id="constituents-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Danger</th>
                                        <th>Mixture Type</th>
                                        <th>Price</th>
                                        <th>Amount</th>
                                        <th>Unit</th>
                                        <th>Image</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from constituents");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>
                                                    <td scope='row'>".$row['name']."</td>
                                                    <td scope='row'>".ucwords($row['category'])."</td>
                                                    <td scope='row'>".($row['danger'] == 1 ? "Dangerous" : "Safe")."</td>
                                                    <td scope='row'>".ucwords(str_replace('hrt', 'HRT', (str_replace('_', ' ', $row['mixture_type']))))."</td>
                                                    <td scope='row'>".$row['price']."</td>
                                                    <td scope='row'>".$row['amount']."</td>
                                                    <td scope='row'>".$row['unit']."</td>";
                                                    if($row['image'] != null){ echo "<td scope='row'><a target='_blank' href='".$row['image']."'>image</a></td>"; } else { echo "<td scope='row'></td>"; }
                                                    echo "<td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_constituents`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_constituents`, `".$row['id']."`)'></i></td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>$('#constituents-table').DataTable();</script>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_constituents") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Edit Constituent</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['update_id'])) {
                                    $info = pathinfo($_FILES['updateImage']['name']);
                                    $ext = $info['extension'];
                                    $insurance_value="";
                                    for($j = 1; $j < $_POST['insurance_count']; $j++) {
                                        $insurance_value .= $_POST['insuranceValue_' . $j] . "_";
                                    }
                                    if ($ext != "" && $ext != null) {
                                        $newname = date("Y-M-d_H:i:s") . "_constituent_image." . $ext;
                                        $target = 'uploads/'.$newname;
                                        move_uploaded_file($_FILES['updateImage']['tmp_name'], $target);
                                        $result = $conn->query("update constituents set 
                                            name = '".$_POST['updateName']."',
                                            category = '".$_POST['updateCategory']."',
                                            danger = '".$_POST['updateDanger']."',
                                            mixture_type = '".$_POST['updateMixtureType']."',
                                            price = '".$_POST['updatePrice']."',
                                            amount = '".$_POST['updateWeight']."',
                                            unit = '".$_POST['updateUnit']."',
                                            image = '".$target."',
                                            insurance_value = '".$insurance_value."'
                                            where id = '".$_POST['update_id']."'
                                        ");
                                    } else {
                                        if (isset($_POST['deleteImage']) && $_POST['deleteImage'] != "") {
                                            unlink($_POST['deleteImage']);
                                            $conn->query("update constituents set 
                                                image = ''
                                                where id = '".$_POST['update_id']."'
                                            ");
                                        }
                                        $result = $conn->query("update constituents set 
                                            name = '".$_POST['updateName']."',
                                            category = '".$_POST['updateCategory']."',
                                            danger = '".$_POST['updateDanger']."',
                                            mixture_type = '".$_POST['updateMixtureType']."',
                                            price = '".$_POST['updatePrice']."',
                                            amount = '".$_POST['updateWeight']."',
                                            unit = '".$_POST['updateUnit']."',
                                            insurance_value = '".$insurance_value."'
                                            where id = '".$_POST['update_id']."'
                                        ");
                                    }
                                    if ($result) {
                                        echo "<script>alert('Constituent has been updated'); goBack();</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <?php
                                $result = $conn->query("select * from constituents where id = '".$_GET['subvalue']."'");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        $name = $row['name'];
                                        $category = $row['category'];
                                        $danger = $row['danger'];
                                        $mixture_type = $row['mixture_type'];
                                        $price = $row['price'];
                                        $amount = $row['amount'];
                                        $unit = $row['unit'];
                                        $image = $row['image'];
                                        $insurance_value = $row['insurance_value'];
                                    }
                                    $insurance_value = explode("_", $insurance_value);
                                }
                            ?>
                            <form class="border rounded p-2" action="" enctype="multipart/form-data" method="post">
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label for="updateName" class="font-weight-bold">Name</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="updateName" name="updateName" placeholder="Enter New Name" value="<?php echo $name; ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="updateCategory" class="font-weight-bold">Category</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateCategory" name="updateCategory" required>
                                                <option value="active" <?php if($category == "active"){echo "selected";} ?>>Active</option>
                                                <option value="base" <?php if($category == "base"){echo "selected";} ?>>Base</option>
                                                <option value="packaging" <?php if($category == "packaging"){echo "selected";} ?>>Packaging</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateDanger" class="font-weight-bold">Danger</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateDanger" name="updateDanger" required>
                                                <option value="0" <?php if($danger == 0){echo "selected";} ?>>Safe</option>
                                                <option value="1" <?php if($danger == 1){echo "selected";} ?>>Dangerous</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateMixtureType" class="font-weight-bold">Mixture Type</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateMixtureType" name="updateMixtureType" required>
                                                <option value="topical" <?php if($mixture_type == "topical"){echo "selected";} ?>>Topical</option>
                                                <option value="topical_hrt" <?php if($mixture_type == "topical_hrt"){echo "selected";} ?>>Topical HRT</option>
                                                <option value="oral_liquid" <?php if($mixture_type == "oral_liquid"){echo "selected";} ?>>Oral Liquid</option>
                                                <option value="capsule" <?php if($mixture_type == "capsule"){echo "selected";} ?>>Capsule</option>
                                                <option value="other" <?php if($mixture_type == "other"){echo "selected";} ?>>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="updatePrice" class="font-weight-bold">Price</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="any" class="form-control form-control-sm" id="updatePrice" name="updatePrice" placeholder="Enter New Price" value="<?php echo $price; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateWeight" class="font-weight-bold">Amount</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="any" class="form-control form-control-sm" id="updateWeight" name="updateWeight" placeholder="Enter New Amount" value="<?php echo $amount; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateUnit" class="font-weight-bold">Unit</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateUnit" name="updateUnit" required>
                                                <option value="gm">gm</option>
                                                <option value="ml">ml</option>
                                                <option value="each">each</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="updateImage" class="font-weight-bold">Image</label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" class="form-control form-control-sm" name="updateImage" />
                                        </div>
                                    </div>
                                    <div class="col-md-8 text-center">
                                        <img style="width: 20vw;" src="<?php echo $image; ?>" /><br />
                                        <?php if($image != ""){ ?> <input type="checkbox" id="deleteImage" name="deleteImage" value="<?php echo $image; ?>">&nbsp;<label for="deleteImage"> Delete Image</label> <?php } ?>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label class="font-weight-bold">Insurance</label>
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <?php
                                                        $result = $conn->query("select * from insurance");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<th scope='row'>".$row['name']."</th>";
                                                            }
                                                        }
                                                    ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <?php
                                                        $result = $conn->query("select * from insurance");
                                                        if ($result->num_rows > 0) {
                                                            $i = 1;
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<td><input type='text' class='form-control form-control-sm' name='insuranceValue_". $i ."' value='" . $insurance_value[$i - 1] . "' placeholder='Insurance Value' required></td>";
                                                                $i++;
                                                            }
                                                        }
                                                    ?>
                                                    <input type="hidden" name="insurance_count" value="<?php echo $i; ?>" />
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "create_constituents") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create Constituent</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['createName'])) {
                                    $insurance_value="";
                                    for($j = 1; $j < $_POST['insurance_count']; $j++) {
                                        $insurance_value .= $_POST['insuranceValue_' . $j] . "_";
                                    }
                                    $info = pathinfo($_FILES['createImage']['name']);
                                    $ext = $info['extension'];
                                    if ($ext != "" && $ext != null) {
                                        $newname = date("Y-M-d_H:i:s") . "_constituent_image." . $ext;
                                        $target = 'uploads/'.$newname;
                                        move_uploaded_file($_FILES['createImage']['tmp_name'], $target);
                                        $result = $conn->query("insert into constituents values(
                                            null,
                                            '".$_POST['createName']."',
                                            '".$_POST['createCategory']."',
                                            '".$_POST['createDanger']."',
                                            '".$_POST['createMixtureType']."',
                                            '".$_POST['createPrice']."',
                                            '".$_POST['createWeight']."',
                                            '".$_POST['createUnit']."',
                                            '".$target."',
                                            '".$insurance_value."'
                                            )
                                        ");
                                    } else {
                                        echo $insurance_value;
                                        $result = $conn->query("insert into constituents values(
                                            null,
                                            '".$_POST['createName']."',
                                            '".$_POST['createCategory']."',
                                            '".$_POST['createDanger']."',
                                            '".$_POST['createMixtureType']."',
                                            '".$_POST['createPrice']."',
                                            '".$_POST['createWeight']."',
                                            '".$_POST['createUnit']."',
                                            null,
                                            '".$insurance_value."'
                                            )
                                        ");
                                    }
                                    if ($result) {
                                        echo "<script>alert('Constituent has been created');</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" enctype="multipart/form-data" method="post">
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label for="createName" class="font-weight-bold">Name</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createName" name="createName" placeholder="Enter New Name" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="createCategory" class="font-weight-bold">Category</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createCategory" name="createCategory" required>
                                                <option value="active">Active</option>
                                                <option value="base">Base</option>
                                                <option value="packaging">Packaging</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createDanger" class="font-weight-bold">Danger</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createDanger" name="createDanger" required>
                                                <option value="0">Safe</option>
                                                <option value="1">Dangerous</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createMixtureType" class="font-weight-bold">Mixture Type</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createMixtureType" name="createMixtureType" required>
                                                <option value="topical">Topical</option>
                                                <option value="topical_hrt">Topical HRT</option>
                                                <option value="oral_liquid">Oral Liquid</option>
                                                <option value="capsule">Capsule</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="createPrice" class="font-weight-bold">Price</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="any" class="form-control form-control-sm" id="createPrice" name="createPrice" placeholder="Enter New Price" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createWeight" class="font-weight-bold">Amount</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="any" class="form-control form-control-sm" id="createWeight" name="createWeight" placeholder="Enter New Amount" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createUnit" class="font-weight-bold">Unit</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createUnit" name="createUnit" required>
                                                <option value="gm">gm</option>
                                                <option value="ml">ml</option>
                                                <option value="each">each</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label for="createImage" class="font-weight-bold">Image</label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" class="form-control form-control-sm" name="createImage" />
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label class="font-weight-bold">Insurance</label>
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <?php
                                                        $result = $conn->query("select * from insurance");
                                                        if ($result->num_rows > 0) {
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<th scope='row'>".$row['name']."</th>";
                                                            }
                                                        }
                                                    ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <?php
                                                        $result = $conn->query("select * from insurance");
                                                        if ($result->num_rows > 0) {
                                                            $i = 1;
                                                            while($row = $result->fetch_assoc()) {
                                                                echo "<td><input type='text' class='form-control form-control-sm' name='insuranceValue_". $i ."' placeholder='Insurance Value' required></td>";
                                                                $i++;
                                                            }
                                                        }
                                                    ?>
                                                    <input type="hidden" name="insurance_count" value="<?php echo $i; ?>" />
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_labour" || $_GET['subinput'] == "delete_labour")) { 
            if ($_GET['subinput'] == "delete_labour") {
                $result = $conn->query("delete from labour where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Labour has been deleted');</script>";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
            ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Labour</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_labour')">Create Labour Tier <i class="fas fa-plus"></i></button>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <table id="labour-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Ingredients From</th>
                                        <th>Ingredients To</th>
                                        <th>Quantity From</th>
                                        <th>Quantity To</th>
                                        <th>Required Time<br />(minutes)</th>
                                        <th>Labour Cost<br />(per minute)</th>
                                        <th>Mixture Type</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from labour");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>
                                                    <td scope='row'>".$row['id']."</td>
                                                    <td scope='row'>".$row['ingredients_from']."</td>
                                                    <td scope='row'>".$row['ingredients_to']."</td>
                                                    <td scope='row'>".$row['quantity_from']."</td>
                                                    <td scope='row'>".$row['quantity_to']."</td>
                                                    <td scope='row'>".$row['required_time']."</td>
                                                    <td scope='row'>".$row['cost']."</td>
                                                    <td scope='row'>".$row['mixture_type']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_labour`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_labour`, `".$row['id']."`)'></i></td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>$('#labour-table').DataTable();</script>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_labour") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Edit Labour</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['update_id'])) {
                                    $query = "update labour set
                                        ingredients_from = '".$_POST['updateIngredientsFrom']."',
                                        ingredients_to = '".$_POST['updateIngredientsTo']."',
                                        quantity_from = '".$_POST['updateQuantityFrom']."',
                                        quantity_to = '".$_POST['updateQuantityTo']."',
                                        required_time = '".$_POST['updateRequiredTime']."',
                                        cost = '".$_POST['updateCost']."',
                                        mixture_type = '".$_POST['updateMixtureType']."'
                                        where id = '".$_POST['update_id']."'
                                    ";
                                    $result = $conn->query($query);
                                    if ($result) {
                                        echo "<script>alert('Labour has been updated'); goBack();</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <?php
                                $result = $conn->query("select * from labour where id = '".$_GET['subvalue']."'");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        $ingredients_from = $row['ingredients_from'];
                                        $ingredients_to = $row['ingredients_to'];
                                        $quantity_from_gm = $row['quantity_from'];
                                        $quantity_to_gm = $row['quantity_to'];
                                        $required_time = $row['required_time'];
                                        $cost = $row['cost'];
                                        $mixture_type = $row['mixture_type'];
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-3">
                                        <label for="updateIngredientsFrom" class="font-weight-bold">Minimum Number of Ingredients</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="updateIngredientsFrom" name="updateIngredientsFrom" placeholder="Enter New Number" value="<?php echo $ingredients_from; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="updateIngredientsTo" class="font-weight-bold">Maximum Number of Ingredients</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="updateIngredientsTo" name="updateIngredientsTo" placeholder="Enter New Number" value="<?php echo $ingredients_to; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="updateQuantityFrom" class="font-weight-bold">Minimum Order Quantity</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="updateQuantityFrom" name="updateQuantityFrom" placeholder="Enter New Quantity" value="<?php echo $quantity_from_gm; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="updateQuantityTo" class="font-weight-bold">Maximum Order Quantity</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="updateQuantityTo" name="updateQuantityTo" placeholder="Enter New Quantity" value="<?php echo $quantity_to_gm; ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="updateRequiredTime" class="font-weight-bold">Required Time (Minutes)</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="updateRequiredTime" name="updateRequiredTime" placeholder="Enter New Time" value="<?php echo $required_time; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateCost" class="font-weight-bold">Labour Cost Per Minute</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="0.01" class="form-control form-control-sm" id="updateCost" name="updateCost" placeholder="Enter New Cost" value="<?php echo $cost; ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="updateMixtureType" class="font-weight-bold">Mixture Type</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateMixtureType" name="updateMixtureType" required>
                                                <option value="topical" <?php if($mixture_type == "topical"){echo "selected";} ?>>Topical</option>
                                                <option value="topical_hrt" <?php if($mixture_type == "topical_hrt"){echo "selected";} ?>>Topical HRT</option>
                                                <option value="oral_liquid" <?php if($mixture_type == "oral_liquid"){echo "selected";} ?>>Oral Liquid</option>
                                                <option value="capsule" <?php if($mixture_type == "capsule"){echo "selected";} ?>>Capsule</option>
                                                <option value="other" <?php if($mixture_type == "other"){echo "selected";} ?>>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "create_labour") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create Labour Tier</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['createCost'])) {
                                    $result = $conn->query("insert into labour values(
                                        null,
                                        '".$_POST['createIngredientsFrom']."',
                                        '".$_POST['createIngredientsTo']."',
                                        '".$_POST['createQuantityFrom']."',
                                        '".$_POST['createQuantityTo']."',
                                        '".$_POST['createRequiredTime']."',
                                        '".$_POST['createCost']."',
                                        '".$_POST['createMixtureType']."'
                                        )
                                    ");
                                    if ($result) {
                                        echo "<script>alert('Labour has been created');</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-3">
                                        <label for="createIngredientsFrom" class="font-weight-bold">Minimum Number of Ingredients</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="createIngredientsFrom" name="createIngredientsFrom" placeholder="Enter New Number" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createIngredientsTo" class="font-weight-bold">Maximum Number of Ingredients</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="createIngredientsTo" name="createIngredientsTo" placeholder="Enter New Number" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createQuantityFrom" class="font-weight-bold">Minimum Order Quantity</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="createQuantityFrom" name="createQuantityFrom" placeholder="Enter New Quantity" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="createQuantityTo" class="font-weight-bold">Maximum Order Quantity</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="createQuantityTo" name="createQuantityTo" placeholder="Enter New Quantity" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="createRequiredTime" class="font-weight-bold">Required Time (Minutes)</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" class="form-control form-control-sm" id="createRequiredTime" name="createRequiredTime" placeholder="Enter New Time" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createCost" class="font-weight-bold">Labour Cost Per Minute</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="number" step="0.01" class="form-control form-control-sm" id="createCost" name="createCost" placeholder="Enter New Cost" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="createMixtureType" class="font-weight-bold">Mixture Type</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="createMixtureType" name="createMixtureType" required>
                                                <option value="topical">Topical</option>
                                                <option value="topical_hrt">Topical HRT</option>
                                                <option value="oral_liquid">Oral Liquid</option>
                                                <option value="capsule">Capsule</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_license")) { ?>
        <main role="main">
            <div class="pad col-md-12">
                <h2>License Upload</h2>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                        <form class="border rounded p-2" action="" enctype="multipart/form-data" method="post">
                            <div class="row mn">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <div class="input-group input-group-sm">
                                            <label class="font-weight-bold">Please select your license file:</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mn">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="input-group input-group-sm">
                                            <input type="file" class="form-control form-control-sm" name="license_file" />
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="input-group input-group-sm">
                                            <input type="text" placeholder="License Name" class="form-control form-control-sm" name="license_name" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <button type="submit" name="license_submit" class="btn btn-sm btn-primary">Submit <i class="fas fa-upload"></i></button>
                                </div>
                            </div>
                        </form>
                        <?php
                            if (isset($_POST['license_submit'])) {
                                $info = pathinfo($_FILES['license_file']['name']);
                                $ext = $info['extension'];
                                $newname = date("Y-M-d_H:i:s") . "." . $ext;
                                $target = 'uploads/'.$newname;
                                move_uploaded_file($_FILES['license_file']['tmp_name'], $target);
                                $conn->query("update license set license = '" . $target . "' where item = 'file'");
                                $conn->query("update license set license = '" . $_POST['license_name'] . "' where item = 'name'");
                            }
                            $result = $conn->query("select * from license");
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    if ($row['item'] == "name") { echo "Current License Name: " . $row['license'] . "<br />"; }
                                    if ($row['item'] == "file") { echo "Current License File: " . $row['license'] . "<br />"; }
                                }
                            }
                        ?>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_message" || $_GET['subinput'] == "delete_message")) {
            if ($_GET['subinput'] == "delete_message") {
                $result = $conn->query("delete from messages where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Message has been deleted');</script>";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
            ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Messages</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_message')">Create Message <i class="fas fa-plus"></i></button>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <table id="messages-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Message</th>
                                        <th>Category</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from messages");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>
                                                    <td scope='row'>".$row['date']."</td>
                                                    <td scope='row'>".str_replace("\r\n", "<br />",$row['message'])."</td>
                                                    <td scope='row'>".$row['category']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_message`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_message`, `".$row['id']."`)'></i></td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>$('#messages-table').DataTable();</script>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_message") { ?>
        <main role="main">
            <div class="pad col-md-12">
                <h2>Edit Message</h2>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                        <?php
                            if (isset($_POST['update_id'])) {
                                $time = date("Y-m-d H:i:s");
                                $result = $conn->query("update messages set 
                                    date = '".$time."',
                                    message = '".$_POST['updateMessage']."',
                                    category = '".$_POST['updateCategory']."'
                                    where id = '".$_POST['update_id']."'
                                ");
                                if ($result) {
                                    echo "<script>alert('Message has been updated'); goBack();</script>";
                                } else {
                                    echo "<script>alert('An Error Occurred');</script>";
                                }
                            }
                        ?>
                        <?php
                            $result = $conn->query("select * from messages where id = '".$_GET['subvalue']."'");
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $date = $row['date'];
                                    $message = $row['message'];
                                    $category = $row['category'];
                                }
                            }
                        ?>
                        <script>
                            function subm(){
                                document.getElementById("updateMessage").value = document.getElementsByClassName("ql-editor")[0].innerHTML;
                                document.getElementById("form_subm").submit();
                            }
                        </script>
                        <form class="border rounded p-2" action="" method="post" id="form_subm">
                            
                            <label for="updateCategory" class="font-weight-bold">Category</label>
                            <div class="input-group input-group-sm mb-2">
                                <select class="form-control form-control-sm" id="updateCategory" name="updateCategory" required>
                                    <option value="topical" <?php if($category == "topical"){echo "selected";} ?>>Topical</option>
                                    <option value="topical_hrt" <?php if($category == "topical_hrt"){echo "selected";} ?>>Topical HRT</option>
                                    <option value="oral_liquid" <?php if($category == "oral_liquid"){echo "selected";} ?>>Oral Liquid</option>
                                    <option value="capsule" <?php if($category == "capsule"){echo "selected";} ?>>Capsule</option>
                                    <option value="other" <?php if($category == "other"){echo "selected";} ?>>Other</option>
                                </select>
                            </div>
                            
                            <br />
                        
                            <label for="updateMessage" class="font-weight-bold">Message</label>
                            <div id="toolbar-container">
                                <span class="ql-formats">
                                    <select class="ql-font"></select>
                                    <select class="ql-size"></select>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-bold"></button>
                                    <button class="ql-italic"></button>
                                    <button class="ql-underline"></button>
                                    <button class="ql-strike"></button>
                                </span>
                                <span class="ql-formats">
                                    <select class="ql-color"></select>
                                    <select class="ql-background"></select>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-script" value="sub"></button>
                                    <button class="ql-script" value="super"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-header" value="1"></button>
                                    <button class="ql-header" value="2"></button>
                                    <button class="ql-blockquote"></button>
                                    <button class="ql-code-block"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-list" value="ordered"></button>
                                    <button class="ql-list" value="bullet"></button>
                                    <button class="ql-indent" value="-1"></button>
                                    <button class="ql-indent" value="+1"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-direction" value="rtl"></button>
                                    <select class="ql-align"></select>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-clean"></button>
                                </span>
                            </div>
                            <div id="editor" style="height: 200px;"><?php echo $message; ?></div>
                            <input type="hidden" id="updateMessage" name="updateMessage" />
                            
                            <!-- Initialize Quill editor -->
                            <script>
                                const quill = new Quill('#editor', {
                                    modules: {
                                        syntax: true,
                                        toolbar: '#toolbar-container',
                                    },
                                    placeholder: 'Compose a message...',
                                    theme: 'snow',
                                });
                            </script>
                            <br />
                                    
                            <div class="mx-auto">
                                <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                <button onclick="subm()" class="btn btn-sm btn-primary">Update</button>
                            </div>
                        </form>
                        
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "create_message") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create Message</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['createMessage'])) {
                                    $time = date("Y-m-d H:i:s");
                                    $result = $conn->query("insert into messages values(
                                        null,
                                        '".$time."',
                                        '".$_POST['createMessage']."',
                                        '".$_POST['createCategory']."'
                                        )
                                    ");
                                    if ($result) {
                                        echo "<script>alert('Message has been created');</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <script>
                                function subm(){
                                    document.getElementById("createMessage").value = document.getElementsByClassName("ql-editor")[0].innerHTML;
                                    document.getElementById("form_subm").submit();
                                }
                            </script>
                            <form class="border rounded p-2" action="" method="post" id="form_subm">
                                
                                <label for="createCategory" class="font-weight-bold">Category</label>
                                <div class="input-group input-group-sm mb-2">
                                    <select class="form-control form-control-sm" id="createCategory" name="createCategory" required>
                                        <option value="topical">Topical</option>
                                        <option value="topical_hrt">Topical HRT</option>
                                        <option value="oral_liquid">Oral Liquid</option>
                                        <option value="capsule">Capsule</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                
                                <br />
                            
                                <label for="createMessage" class="font-weight-bold">Message</label>
                                
                                <div id="toolbar-container">
                                    <span class="ql-formats">
                                        <select class="ql-font"></select>
                                        <select class="ql-size"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-bold"></button>
                                        <button class="ql-italic"></button>
                                        <button class="ql-underline"></button>
                                        <button class="ql-strike"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <select class="ql-color"></select>
                                        <select class="ql-background"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-script" value="sub"></button>
                                        <button class="ql-script" value="super"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-header" value="1"></button>
                                        <button class="ql-header" value="2"></button>
                                        <button class="ql-blockquote"></button>
                                        <button class="ql-code-block"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-list" value="ordered"></button>
                                        <button class="ql-list" value="bullet"></button>
                                        <button class="ql-indent" value="-1"></button>
                                        <button class="ql-indent" value="+1"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-direction" value="rtl"></button>
                                        <select class="ql-align"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-clean"></button>
                                    </span>
                                </div>
                                <div id="editor" style="height: 200px;"></div>
                                <input type="hidden" id="createMessage" name="createMessage" />
                                
                                <!-- Initialize Quill editor -->
                                <script>
                                    const quill = new Quill('#editor', {
                                        modules: {
                                            syntax: true,
                                            toolbar: '#toolbar-container',
                                        },
                                        placeholder: 'Compose a message...',
                                        theme: 'snow',
                                    });
                                </script>
                                <br />
                                <div class="mx-auto">
                                    <button onclick="subm()" class="btn btn-sm btn-primary">Create</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        
        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_insurance" || $_GET['subinput'] == "delete_insurance")) {
            if ($_GET['subinput'] == "delete_insurance") {
                $result = $conn->query("delete from insurance where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Insurance has been deleted');</script>";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
            ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Insurance</h2>
                    <div class="row">
                        <div class="col-md-4"></div>
                        <div class="col-md-4 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_insurance')">Create Insurance <i class="fas fa-plus"></i></button>
                        </div>
                        <div class="col-md-4"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4"></div>
                        <div class="col-md-4">
                            <table id="insurance-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $result = $conn->query("select * from insurance order by id asc");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>
                                                    <td scope='row'>".$row['id']."</td>
                                                    <td scope='row'>".$row['name']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_insurance`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_insurance`, `".$row['id']."`)'></i></td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>$('#insurance-table').DataTable();</script>
                        </div>
                        <div class="col-md-4"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_insurance") { ?>
        <main role="main">
            <div class="pad col-md-12">
                <h2>Edit Insurance</h2>
                <div class="row">
                    <div class="col-md-4"></div>
                    <div class="col-md-4">
                        <?php
                            if (isset($_POST['update_id'])) {
                                $result = $conn->query("update insurance set 
                                    name = '".$_POST['updateName']."'
                                    where id = '".$_POST['update_id']."'
                                ");
                                if ($result) {
                                    echo "<script>alert('Insurance has been updated'); goBack();</script>";
                                } else {
                                    echo "<script>alert('An Error Occurred');</script>";
                                }
                            }
                        ?>
                        <?php
                            $result = $conn->query("select * from insurance where id = '".$_GET['subvalue']."'");
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $name = $row['name'];
                                }
                            }
                        ?>
                        <form class="border rounded p-2" action="" method="post">
                            <div class="row my-2">
                                <div class="col-md-12">
                                    <label for="updateMessage" class="font-weight-bold">Name</label>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" class="form-control form-control-sm" id="updateName" name="updateName" value="<?php echo $name; ?>" placeholder="Enter New Name" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mx-auto">
                                <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-4"></div>
                </div>
            </div>
        </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "create_insurance") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create Insurance</h2>
                    <div class="row">
                        <div class="col-md-4"></div>
                        <div class="col-md-4">
                            <?php
                                if (isset($_POST['createName'])) {
                                    $result = $conn->query("insert into insurance values(
                                        null,
                                        '".$_POST['createName']."'
                                        )
                                    ");
                                    if ($result) {
                                        echo "<script>alert('Insurance has been created');</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-12">
                                        <label for="createInsurance" class="font-weight-bold">Name</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createName" name="createName" placeholder="Enter New Name" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-4"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        

        <?php if (isset($_GET['subinput']) && ($_GET['subinput'] == "edit_bulk_order" || $_GET['subinput'] == "delete_bulk_order")) { ?>
        <?php
        if ($_GET['subinput'] == "delete_bulk_order") {
            $result = $conn->query("delete from bulk_order where id = '".$_GET['subvalue']."'");
            if ($result) {
                echo "<script>alert('Bulk Order Entry has been deleted');</script>";
            } else {
                echo "<script>alert('An Error Occurred');</script>";
            }
        }
        ?>
        <main role="main">
            <div class="pad col-md-12">
                <h2>Bulk Order Entries</h2>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-dark" onclick="subform('create_bulk_order')">Create Bulk Order Entry <i class="fas fa-plus"></i></button>
                    </div>
                    <div class="col-md-2"></div>
                </div>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                        <table id="bulk-order-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th style='text-align: center;'>ID</th>
                                    <th style='text-align: center;'>Product</th>
                                    <th style='text-align: center;'>Pack Size</th>
                                    <th style='text-align: center;'>Price Per Customer</th>
                                    <th style='text-align: center;'>Per Quantity</th>
                                    <th style='text-align: center;'>Edit</th>
                                    <th style='text-align: center;'>Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $result = $conn->query("select * from bulk_order");
                                    if ($result->num_rows > 0) {
                                        while($row = $result->fetch_assoc()) {
                                            echo "<tr>
                                                <td scope='row' style='text-align: center;'>".$row['id']."</td>
                                                <td scope='row'>".str_replace("\n", "<br />", $row['title'])."</td>
                                                <td scope='row'>".$row['pack_size']."</td>
                                                <td scope='row'>";
                                                $result2 = $conn->query("select * from users where role = 'customer'");
                                                $arr = explode("_", $row['prices']);
                                                if ($result2->num_rows > 0) {
                                                    $i = 0;
                                                    while($row2 = $result2->fetch_assoc()) {
                                                        $ite = explode(":", $arr[$i]);
                                                        echo $ite[1].":&nbsp;".$row2['name']."<br />";
                                                        $i++;
                                                    }
                                                }
                                                echo "</td>
                                                <td scope='row' style='text-align: center;'>".$row['per_quantity']."</td>
                                                <td scope='row' style='text-align: center;'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_bulk_order`, `".$row['id']."`)'></i></td>
                                                <td scope='row' style='text-align: center;'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`delete_bulk_order`, `".$row['id']."`)'></i></td>
                                            </tr>";
                                        }
                                    }
                                ?>
                            </tbody>
                        </table>
                        <script>
                            $('#bulk-order-table').DataTable({
                                "order": [[ 0, "desc" ]]
                            });
                        </script>
                    </div>
                    <div class="col-md-2"></div>
                </div>
            </div>
        </main>
        <?php }
        if (isset($_GET['subinput']) && $_GET['subinput'] == "update_bulk_order") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Edit Bulk Order Entry</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['update_id'])) {
                                    $query = "update bulk_order set
                                        title = '".$_POST['title']."',
                                        pack_size = '".$_POST['packSize']."',
                                        per_quantity = '".$_POST['per_quantity']."',
                                        prices = '".$_POST['prices']."'
                                        where id = '".$_POST['update_id']."'
                                    ";
                                    $result = $conn->query($query);
                                    if ($result) {
                                        echo "<script>alert('Bulk Order has been updated'); goBack();</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <?php
                                $result = $conn->query("select * from bulk_order where id = '".$_GET['subvalue']."'");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        $title = $row['title'];
                                        $pack_size = $row['pack_size'];
                                        $prices = $row['prices'];
                                        $per_quantity = $row['per_quantity'];
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-6">
                                        <label for="updateTitle" class="font-weight-bold">Product</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <textarea rows="5" class="form-control form-control-sm" id="updateTitle" name="title" placeholder="Enter New Product" required><?php echo $title; ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="updatePackSize" class="font-weight-bold">Pack Size</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="updatePackSize" name="packSize" placeholder="Enter New Pack Size" value="<?php echo $pack_size; ?>" required>
                                        </div>
                                        <label for="updatePerQuantity" class="font-weight-bold">Per Quantity</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="updatePerQuantity" name="per_quantity" placeholder="Enter Per Quantity" value="<?php echo $per_quantity; ?>" required>
                                        </div>
                                        <label for="updatePrice" class="font-weight-bold">Prices Per Customer</label>
                                        <table>
                                        <?php
                                            $result = $conn->query("select * from users where role = 'customer'");
                                            $arr = explode("_", $prices);
                                            if ($result->num_rows > 0) {
                                                $i = 0;
                                                while($row = $result->fetch_assoc()) {
                                                    $ite = explode(":", $arr[$i]);
                                                    echo "<tr><td><input type='number' class='form-control form-control-sm prs' id='".$row['id']."' name='price_".$row['id']."' placeholder='Enter New Price' value='".$ite[1]."' required onchange='get_prices()'></td><td>&nbsp;".$row['name']."</td></tr>";
                                                    $i++;
                                                }
                                            }
                                        ?>
                                        </table>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <input type="hidden" id="updatePrices" name="prices" value="<?php echo $prices; ?>" />
                                    <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </div>
                                <script>
                                    function get_prices(){
                                        var prs = document.getElementsByClassName("prs");
                                        res = "";
                                        for(i = 0; i < prs.length; i++){
                                            res += prs[i].id.toString() + ":" + prs[i].value.toString() + "_";
                                        }
                                        document.getElementById("updatePrices").value = res;
                                    }
                                </script>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php }
        if (isset($_GET['subinput']) && $_GET['subinput'] == "create_bulk_order") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Create Bulk Order Entry</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['createTitle'])) {
                                    $result = $conn->query("insert into bulk_order values(
                                        null,
                                        '".$_POST['createTitle']."',
                                        '".$_POST['createPackSize']."',
                                        '".$_POST['createPerQuantity']."',
                                        '".$_POST['createPrices']."'
                                        )
                                    ");
                                    if ($result) {
                                        echo "<script>alert('Bulk Order Entry has been created'); goBack();</script>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script>";
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-6">
                                        <label for="createTitle" class="font-weight-bold">Product</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <textarea rows="5" class="form-control form-control-sm" id="createTitle" name="createTitle" placeholder="Enter New Product" required></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="createPackSize" class="font-weight-bold">Pack Size</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createPackSize" name="createPackSize" placeholder="Enter New Pack Size" required>
                                        </div>
                                        <label for="createPerQuantity" class="font-weight-bold">Per Quantity and Unit</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <input type="text" class="form-control form-control-sm" id="createPerQuantity" name="createPerQuantity" value="Per " required>
                                        </div>
                                        <label for="updatePrice" class="font-weight-bold">Prices Per Customer</label>
                                        <table>
                                        <?php
                                            $result = $conn->query("select * from users where role = 'customer'");
                                            if ($result->num_rows > 0) {
                                                $i = 0;
                                                while($row = $result->fetch_assoc()) {
                                                    echo "<tr><td><input type='number' class='form-control form-control-sm prs' id='".$row['id']."' name='price_".$row['id']."' placeholder='Enter New Price' value='' required onchange='get_prices()'></td><td>&nbsp;".$row['name']."</td></tr>";
                                                }
                                            }
                                        ?>
                                        </table>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <input type="hidden" id="updatePrices" name="createPrices" value="<?php echo $prices; ?>" />
                                    <button type="submit" class="btn btn-sm btn-primary">Create</button>
                                </div>
                                <script>
                                    function get_prices(){
                                        var prs = document.getElementsByClassName("prs");
                                        res = "";
                                        for(i = 0; i < prs.length; i++){
                                            res += prs[i].id.toString() + ":" + prs[i].value.toString() + "_";
                                        }
                                        document.getElementById("updatePrices").value = res;
                                    }
                                </script>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>

        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "del_order") { ?>
        <main role="main">
                <div class="pad col-md-12">
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8" style='text-align: center;'>
                            <b>Are you sure you want to delete the order?</b> <button class="btn btn-sm btn-primary" onclick='subform(`delete_order`, `<?php echo $_GET['subvalue']; ?>`)'>Yes</button> <button class="btn btn-sm btn-primary" onclick='subform(`customer_orders`, `undefined`)'>No</button>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php
        if (!isset($_GET['subinput']) || (isset($_GET['subinput']) && ($_GET['subinput'] == "customer_orders" || $_GET['subinput'] == "delete_order"))) {
            if ($_GET['subinput'] == "delete_order") {
                $result = $conn->query("delete from orders where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Order has been deleted');</script>";
                    $_GET['subinput'] = "customer_orders";
                    $_GET['subvalue'] = "undefined";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
        ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Orders</h2>
                    <div class="row">
                        <div class="col-md-12">
                            <table id="orders-table-2" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Order Date</th>
                                        <th>Mixture Type</th>
                                        <th>Total Quantity</th>
                                        <th>Order Count</th>
                                        <th>Strength</th>
                                        <th>API(s)</th>
                                        <th>Base</th>
                                        <th>Packaging</th>
                                        <th>Comments</th>
                                        <th>Customer</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Contact Name</th>
                                        <th>Compound Name</th>
                                        <th>Final Form</th>
                                        <th>Insurance</th>
                                        <th>Update Order</th>
                                        <th>Delete</th>
                                        <th>Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        if($_GET['subvalue'] != 'undefined'){
                                            $arr = explode("_", $_GET['subvalue']);
                                            if($arr[0] == "orderdate"){
                                                $result = $conn->query("select * from orders where order_date = '".$arr[1]."' and (status is null or status <> 'Completed')");
                                            }
                                            if($arr[0] == "customer"){
                                                $result = $conn->query("select * from orders where customer = '".$arr[1]."' and (status is null or status <> 'Completed')");
                                            }
                                        } else {
                                            $result = $conn->query("select * from orders where (status is null or status <> 'Completed')");
                                        }
                                        $result = $conn->query("select * from orders where (status is null or status <> 'Completed')");
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $api = str_replace("_", "turab", $row['api']);
                                                $api = str_replace(" ", "&nbsp;", $api);
                                                $api = str_replace("-", "&nbsp;", $api);
                                                $api = str_replace("turab", "<br />", $api);
                                                echo "<tr>
                                                    <th scope='row'>".$row['id']."</th>
                                                    <td>".$row['order_date']."</td>
                                                    <td>".$row['order_type']."</td>
                                                    <td>".$row['quantity']."</td>
                                                    <td>".$row['order_count']."</td>
                                                    <td style='text-align: right;'>".str_replace("_", "<br />", $row['strength'])."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['api'] . "'>" . substr($row['api'], 8, strlen($row['api'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$api."</td>";
                                                    }
                                                    echo "
                                                    <td>".$row['base']."</td>
                                                    <td>".$row['packaging']."</td>
                                                    <td>".$row['comments']."</td>
                                                    <td>".$row['customer']."</td>
                                                    <td>".$row['price']."</td>
                                                    <td>".$row['status']."</td>
                                                    <td>".$row['contact_name']."</td>
                                                    <td>".$row['compound_name']."</td>
                                                    <td>".$row['final_form']."</td>
                                                    <td>".$row['insurance']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_order`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`del_order`, `".$row['id']."`)'></i></td>
                                                    <td>";
                                                    if ($row['order_type'] != "prescription" && $row['order_type'] != "bulk_order") {
                                                        echo "<a href='./invoice.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    if ($row['order_type'] == "bulk_order") {
                                                        echo "<a href='./invoice_3.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    echo "</td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>
                                $('#orders-table-2').DataTable({
                                    "order": [[ 0, "desc" ]]
                                });
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php
        if (!isset($_GET['subinput']) || (isset($_GET['subinput']) && ($_GET['subinput'] == "customer_completed_orders" || $_GET['subinput'] == "delete_order"))) {
            if ($_GET['subinput'] == "delete_order") {
                $result = $conn->query("delete from orders where id = '".$_GET['subvalue']."'");
                if ($result) {
                    echo "<script>alert('Order has been deleted');</script>";
                    $_GET['subinput'] = "customer_orders";
                    $_GET['subvalue'] = "undefined";
                } else {
                    echo "<script>alert('An Error Occurred');</script>";
                }
            }
        ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Completed Orders</h2>
                    <div class="row">
                        <div class="col-md-12">
                            <table id="orders-table-2" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Order Date</th>
                                        <th>Mixture Type</th>
                                        <th>Total Quantity</th>
                                        <th>Order Count</th>
                                        <th>Strength</th>
                                        <th>API(s)</th>
                                        <th>Base</th>
                                        <th>Packaging</th>
                                        <th>Comments</th>
                                        <th>Customer</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Contact Name</th>
                                        <th>Compound Name</th>
                                        <th>Final Form</th>
                                        <th>Insurance</th>
                                        <th>Update Order</th>
                                        <th>Delete</th>
                                        <th>Invoice</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        if($_GET['subvalue'] != 'undefined'){
                                            $arr = explode("_", $_GET['subvalue']);
                                            if($arr[0] == "orderdate"){
                                                $result = $conn->query("select * from orders where order_date = '".$arr[1]."' and status = 'Completed'");
                                            }
                                            if($arr[0] == "customer"){
                                                $result = $conn->query("select * from orders where customer = '".$arr[1]."' and status = 'Completed'");
                                            }
                                        } else {
                                            $result = $conn->query("select * from orders where status = 'Completed'");
                                        }
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                $api = str_replace("_", "turab", $row['api']);
                                                $api = str_replace(" ", "&nbsp;", $api);
                                                $api = str_replace("-", "&nbsp;", $api);
                                                $api = str_replace("turab", "<br />", $api);
                                                echo "<tr>
                                                    <th scope='row'>".$row['id']."</th>
                                                    <td>".$row['order_date']."</td>
                                                    <td>".$row['order_type']."</td>
                                                    <td>".$row['quantity']."</td>
                                                    <td>".$row['order_count']."</td>
                                                    <td style='text-align: right;'>".str_replace("_", "<br />", $row['strength'])."</td>";
                                                    if ($row['order_type'] == "prescription") {
                                                        echo "<td><a href='" . $row['api'] . "'>" . substr($row['api'], 8, strlen($row['api'])) . "</a></td>";
                                                    } else {
                                                        echo "<td>".$api."</td>";
                                                    }
                                                    echo "
                                                    <td>".$row['base']."</td>
                                                    <td>".$row['packaging']."</td>
                                                    <td>".$row['comments']."</td>
                                                    <td>".$row['customer']."</td>
                                                    <td>".$row['price']."</td>
                                                    <td>".$row['status']."</td>
                                                    <td>".$row['contact_name']."</td>
                                                    <td>".$row['compound_name']."</td>
                                                    <td>".$row['final_form']."</td>
                                                    <td>".$row['insurance']."</td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-edit' onclick='subform(`update_order`, `".$row['id']."`)'></i></td>
                                                    <td scope='row'><i style='cursor: pointer;' class='fas fa-trash-alt' onclick='subform(`del_order`, `".$row['id']."`)'></i></td>
                                                    <td>";
                                                    if ($row['order_type'] != "prescription" && $row['order_type'] != "bulk_order") {
                                                        echo "<a href='./invoice.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    if ($row['order_type'] == "bulk_order") {
                                                        echo "<a href='./invoice_3.php?order=".$row['id']."' target='_blank'><i class='fas fa-print'></i> print</a>";
                                                    }
                                                    echo "</td>
                                                </tr>";
                                            }
                                        }
                                    ?>
                                </tbody>
                            </table>
                            <script>
                                $('#orders-table-2').DataTable({
                                    "order": [[ 0, "desc" ]]
                                });
                            </script>
                        </div>
                    </div>
                </div>
            </main>
        <?php } ?>
        
        <?php if (isset($_GET['subinput']) && $_GET['subinput'] == "update_order") { ?>
            <main role="main">
                <div class="pad col-md-12">
                    <h2>Edit Order</h2>
                    <div class="row">
                        <div class="col-md-2"></div>
                        <div class="col-md-8">
                            <?php
                                if (isset($_POST['update_id'])) {
                                    $result = $conn->query("update orders set 
                                        status = '".$_POST['updateStatus']."',
                                        admin_comments = '".$_POST['adminComments']."'
                                        where id = '".$_POST['update_id']."'
                                    ");
                                    if ($result) {
                                        echo "<script>alert('Order has been updated');</script> <button class='btn btn-sm btn-primary' type='button' onclick='subform(`customer_orders`, `undefined`)'>Go Back</button>";
                                    } else {
                                        echo "<script>alert('An Error Occurred');</script> <button class='btn btn-sm btn-primary' type='button' onclick='subform(`customer_orders`, `undefined`)'>Go Back</button>";
                                    }
                                }
                            ?>
                            <?php
                                $result = $conn->query("select * from orders where id = '".$_GET['subvalue']."' order by id desc");
                                if ($result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        $status = $row['status'];
                                        $admin_comments = $row['admin_comments'];
                                    }
                                }
                            ?>
                            <form class="border rounded p-2" action="" method="post">
                                <div class="row my-2">
                                    <div class="col-md-4">
                                        <label for="updateStatus" class="font-weight-bold">Status</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <select class="form-control form-control-sm" id="updateStatus" name="updateStatus" required>
                                                <option value="Received" <?php if($status == "Received"){echo "selected";} ?>>Received</option>
                                                <option value="In Process" <?php if($status == "In Process"){echo "selected";} ?>>In Process</option>
                                                <option value="Shipped" <?php if($status == "Shipped"){echo "selected";} ?>>Shipped</option>
                                                <option value="Completed" <?php if($status == "Completed"){echo "selected";} ?>>Completed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <label for="adminComments" class="font-weight-bold">Admin Comments</label>
                                        <div class="input-group input-group-sm mb-2">
                                            <textarea class="form-control form-control-sm" id="adminComments" name="adminComments" rows="4" required><?php echo $admin_comments; ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="mx-auto">
                                    <input type="hidden" name="update_id" value="<?php echo $_GET['subvalue']; ?>" />
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-2"></div>
                    </div>
                </div>
            </main>
        <?php 
            }
        }
        ?>
        <footer class="text-center">
            <span id="copyright"></span>
        </footer>
        <form action="" method="get" id="subform">
            <input type="hidden" name="subinput" id="subinput" value="">
            <input type="hidden" name="subvalue" id="subvalue" value="">
        </form>
                
    </body>
</html>
<?php
mysqli_close($conn);
?>
<script>
    var url = 'https://dev2-wati-integration-service.clare.ai/ShopifyWidget/shopifyWidget.js?70415';
    var s = document.createElement('script');
    s.type = 'text/javascript';
    s.async = true;
    s.src = url;
    var options = {
        "enabled":true,
        "chatButtonSetting":{
            "backgroundColor":"#00e785",
            "ctaText":"Chat with us",
            "borderRadius":"25",
            "marginLeft": "0",
            "marginRight": "20",
            "marginBottom": "20",
            "ctaIconWATI":false,
            "position":"right"
        },
        "brandSetting":{
            "brandName":"Rx Compounding",
            "brandSubTitle":"",
            "brandImg":"https://www.wati.io/wp-content/uploads/2023/04/Wati-logo.svg",
            "welcomeText":"Hi there!\nHow can I help you?",
            "messageText":"Hello, %0A I have a question about {{page_link}}",
            "backgroundColor":"#00e785",
            "ctaText":"Chat with us",
            "borderRadius":"25",
            "autoShow":false,
            "phoneNumber":"16479198710"
        }
    };
    s.onload = function() {
        CreateWhatsappChatWidget(options);
    };
    var x = document.getElementsByTagName('script')[0];
    x.parentNode.insertBefore(s, x);
</script>
