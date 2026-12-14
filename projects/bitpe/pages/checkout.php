<?php
require_once dirname(__DIR__) . '/core.php';
Security::requireAuth();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="msapplication-TileColor" content="#da532c" />
  <meta name="theme-color" content="#ffffff" />
  <link rel="apple-touch-icon" sizes="180x180" href="../images/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="32x32" href="../images/favicon-32x32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="../images/favicon-16x16.png" />
  <link rel="manifest" href="../images/site.webmanifest" />
  <link rel="mask-icon" href="../images/safari-pinned-tab.svg" color="#5bbad5" />
  <title>Transaction</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="../css/optimized.css">
</head>

<body style="background-color : #E59866 ;">
  <?php
  // CryptoAPI is now available from core.php
  if (isset($_POST['submit'])) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
      echo '<script>alert("Invalid request. Please try again.")</script>';
    } else {
      $from = $_SESSION['username'];
      $to = Security::sanitizeInput($_POST['username'] ?? '');
      $amount = CryptoAPI::INRtoBTC((float)($_POST['amount'] ?? 0));

      $stmt = $db->prepare("SELECT username, balance FROM users WHERE username = ?");
      $stmt->bind_param("s", $from);
      $stmt->execute();
      $sql1 = $stmt->get_result()->fetch_assoc();

      $stmt = $db->prepare("SELECT username, balance FROM users WHERE username = ?");
      $stmt->bind_param("s", $to);
      $stmt->execute();
      $sql2 = $stmt->get_result()->fetch_assoc();

      if (!$sql1 || !$sql2) {
        echo "<script>alert('Please enter correct username!')</script>";
      } elseif ($amount <= 0) {
        echo '<script type="text/javascript">alert("Error! The amount must be positive")</script>';
      } elseif ($amount > $sql1['balance']) {
        echo '<script>alert("Bad luck! Insufficient balance")</script>';
      } elseif ($from === $to) {
        echo '<script>alert("Can\'t send to yourself !")</script>';
      } else {
        $conn->begin_transaction();
        try {
          $new_sender_balance = $sql1['balance'] - $amount;
          $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = ?");
          $stmt->bind_param("ds", $new_sender_balance, $from);
          $stmt->execute();

          $new_recipient_balance = $sql2['balance'] + $amount;
          $stmt = $db->prepare("UPDATE users SET balance = ? WHERE username = ?");
          $stmt->bind_param("ds", $new_recipient_balance, $to);
          $stmt->execute();

          $purpose = 'Shopping from BitPe';
          date_default_timezone_set(TIMEZONE);
          $mydate = date('Y-m-d H:i:s');
          $stmt = $db->prepare("INSERT INTO `transaction`(`sender`, `receiver`, `amount`, `purpose`, `datetime`) VALUES (?, ?, ?, ?, ?)");
          $stmt->bind_param("ssdss", $from, $to, $amount, $purpose, $mydate);
          $stmt->execute();
          $conn->commit();
          echo "<script> alert('Payment is successful !');
                window.location='transactions.php';
                </script>";
        } catch (Exception $e) {
          $conn->rollback();
          error_log('Checkout transaction error: ' . $e->getMessage());
          echo '<script>alert("Transaction failed. Please try again.")</script>';
        }
      }
    }
  }
  ?>
  <nav class="navbar navbar-expand-md navbar-light">
    <a class="navbar-brand" href="../index.php" style="color : #C0392B;"><b>BitPe</b></a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar"><span class="navbar-toggler-icon"></span>
    </button>
    <a class="navbar-brand" href="../index.php" style="color:#C0392B;"> Your gateway to bitcoin & beyond! </a>
    <div class="collapse navbar-collapse" id="collapsibleNavbar">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item"><a class="nav-link" href="../index.php" style="color : #C0392B;"><b>Home</b></a></li>
        <li class="nav-item"><a class="nav-link" href="about.php" style="color : #C0392B;"><b>About</b></a></li>
        <li class="nav-item"><a class="nav-link" href="market.php" style="color : #C0392B;"><b>Crypto</b></a></li>
        <li class="nav-item"><a class="nav-link" href="recharge.php" style="color : #C0392B;"><b>Recharge</b></a></li>
        <li class="nav-item"><a class="nav-link" href="transfer.php" style="color : #C0392B;"><b>Transfer</b></a></li>
        <li class="nav-item"><a class="nav-link" href="shop.php" style="color : #C0392B;"><b>Shopping</b></a></li>
        <li class="nav-item"><a class="nav-link" href="transactions.php" style="color : #C0392B;"><b>History</b></a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php" style="color : #C0392B;"><b>Logout</b></a></li>
      </ul>
    </div>
  </nav>

  <div class="container">
    <h2 class="text-center pt-4" style="color : black;">Transaction</h2>
    <?php
    // core.php already provides $conn and CryptoAPI
    $id = (int)($_GET['id'] ?? 0);
    $quantity = (int)($_GET['quantity'] ?? 1);
    if ($id <= 0) { header('Location: shop.php'); exit; }
    $sql = "SELECT * FROM products where id=$id";
    $result = mysqli_query($conn, $sql);
    if (!$result) echo "Error : " . $sql . "<br>" . mysqli_error($conn);
    $rows = mysqli_fetch_assoc($result);
    $buyer = $_SESSION['username'];
    $sql = "SELECT * FROM users where username='$buyer'";
    $result = mysqli_query($conn, $sql);
    if (!$result) echo "Error : " . $sql . "<br>" . mysqli_error($conn);
    $userdata = mysqli_fetch_assoc($result);
    ?>
    <div>
      <table class="table table-striped table-condensed table-bordered">
        <tr style="color : black;">
          <th class="text-center">Id</th>
          <th class="text-center">Product Name</th>
          <th class="text-center">Product Price (In INR)</th>
          <th class="text-center">Product Quantity</th>
          <th class="text-center">Your Balance (In BTC)</th>
        </tr>
        <tr style="color : black;">
          <td class="py-2"><?php echo $rows['id'] ?></td>
          <td class="py-2"><?php echo $rows['prodname'] ?></td>
          <td class="py-2"><?php echo $rows['price'] ?></td>
          <td class="py-2"><?php echo $quantity ?></td>
          <td class="py-2"><?php echo $userdata['balance'] ?></td>
        </tr>
      </table>
    </div>
    <br><br>
    <form method="post" name="tcredit" class="tabletext">
      <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
      <label style="color : black;"><b>Transferring To:</b></label>
      <input type="text" class="form-control" value="admin" name="username" readonly><br>
      <label style="color : black;">
        <b>Amount (In INR):
          <?php
          echo "<small style='color: blue ;' > ( Currently, 1 BTC = " . BTCtoINR(1) . " INR but it changes every second. )</small>";
          ?>
        </b>
      </label>
      <input type="number" class="form-control" value="<?php echo $quantity * $rows['price'] ?>" name="amount" readonly><br>
      <div class="text-center"><button class="btn mt-3" name="submit" type="submit" id="myBtn">Transfer</button></div>
    </form>
  </div>
  <?php include 'partials/footer.php'; ?>
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ho+j7jyWK8fNQe+A12Hb8AhRq26LrZ/JpcUGGOn+Y7RsweNrtN/tE3MoK7ZeZDyx" crossorigin="anonymous"></script>
</body>

</html>