<?php

require 'components/connect.php';
require_once 'components/user_auth.php';
require_once 'components/google_auth.php';

session_start();
$user_id = $_SESSION['user_id'] ?? '';
$googleEnabled = !$user_id && googleConfig() !== null;

if (isset($_SESSION['google_message'])) {
   $message[] = $_SESSION['google_message'];
   unset($_SESSION['google_message']);
}

if (isset($_POST['submit']) && !validUserFormToken($_POST['csrf'] ?? null)) {
   $message[] = 'Refresh the login page and try again.';
} elseif (isset($_POST['submit'])) {
   $email = trim(userInput('email'));
   $select_user = $conn->prepare('SELECT id, password FROM users WHERE email = ?');
   $select_user->execute([$email]);
   $row = $select_user->fetch(PDO::FETCH_ASSOC);

   if ($row && userPasswordMatches(userInput('pass'), $row['password'])) {
      signInUser((int) $row['id']);
      header('Location: home.php');
      exit;
   }

   $message[] = 'Incorrect email or password!';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Login</title>
   
   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="css/style.css">

</head>
<body>
   
<?php include 'components/user_header.php'; ?>

<section class="form-container">

   <form action="" method="post">
      <h3>Login</h3>
      <input type="hidden" name="csrf" value="<?= userHtml(userFormToken()); ?>">
      <input type="email" name="email" required placeholder="Enter your email" maxlength="254" class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="password" name="pass" required placeholder="Enter your password" maxlength="20" class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="submit" value="Login" class="btn" name="submit">
      <?php if ($googleEnabled): ?>
      <button type="submit" class="option-btn" form="google-login">Continue with Google</button>
      <?php endif; ?>
      <p>Don't have an account?</p>
      <a href="user_register.php" class="option-btn">Register Now</a>
   </form>

   <?php if ($googleEnabled): ?>
   <form id="google-login" action="google_start.php" method="post" hidden>
      <input type="hidden" name="csrf" value="<?= userHtml(userFormToken()); ?>">
   </form>
   <?php endif; ?>

</section>













<?php include 'components/footer.php'; ?>

<script src="js/script.js"></script>

</body>
</html>