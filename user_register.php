<?php

require 'components/connect.php';
require_once 'components/user_auth.php';

session_start();
$user_id = $_SESSION['user_id'] ?? '';

if (isset($_POST['submit'])) {
   $name = trim(userInput('name'));
   $email = trim(userInput('email'));
   $password = userInput('pass');

   if (!userNameIsValid($name) || !userEmailIsValid($email)) {
      $message[] = 'Enter a valid name and email address.';
   } elseif (!userNewPasswordIsValid($password)) {
      $message[] = 'Enter a valid password of up to 20 characters.';
   } elseif ($password !== userInput('cpass')) {
      $message[] = 'Confirm password not matched!';
   } else {
      try {
         $insert_user = $conn->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
         $insert_user->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
         $message[] = 'Registered successfully. You can now log in.';
      } catch (PDOException $error) {
         if (!duplicateUserField($error)) {
            throw $error;
         }
         $message[] = 'This email already exists!';
      }
   }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Register</title>
   
   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="css/style.css">

</head>
<body>
   
<?php include 'components/user_header.php'; ?>

<section class="form-container">

   <form action="" method="post">
      <h3>Register Form</h3>
      <input type="text" name="name" required placeholder="Enter your name" maxlength="20"  class="box">
      <input type="email" name="email" required placeholder="Enter your email" maxlength="254"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="password" name="pass" required placeholder="Enter your password" maxlength="20"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="password" name="cpass" required placeholder="Confirm your password" maxlength="20"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="submit" value="register" class="btn" name="submit">
      <p>Already have an account?</p>
      <a href="user_login.php" class="option-btn">Login Now</a>
   </form>

</section>













<?php include 'components/footer.php'; ?>

<script src="js/script.js"></script>

</body>
</html>