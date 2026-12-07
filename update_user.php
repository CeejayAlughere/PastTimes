<?php

require 'components/connect.php';
require_once 'components/user_auth.php';
require_once 'components/google_auth.php';

session_start();
$user_id = $_SESSION['user_id'] ?? '';

$profileQuery = $conn->prepare('SELECT name, email, password, google_subject FROM users WHERE id = ?');
$profileQuery->execute([$user_id]);
$profile = $profileQuery->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
   unset($_SESSION['user_id'], $_SESSION['google_flow']);
   header('Location: user_login.php');
   exit;
}

if (isset($_SESSION['google_message'])) {
   $message[] = $_SESSION['google_message'];
   unset($_SESSION['google_message']);
}

$hasPassword = $profile['password'] !== null;
$googleEnabled = googleConfig() !== null;
if (isset($_POST['submit'])) {
   $name = trim(userInput('name'));
   $email = trim(userInput('email'));
   $oldPassword = userInput('old_pass');
   $newPassword = userInput('new_pass');
   $confirmPassword = userInput('cpass');
   $changingPassword = $oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '';

   if (!validUserFormToken($_POST['csrf'] ?? null)) {
      $message[] = 'Refresh the profile page and try again.';
   } elseif (!userNameIsValid($name) || !userEmailIsValid($email)) {
      $message[] = 'Enter a valid name and email address.';
   } elseif ($changingPassword && (!$hasPassword || !userPasswordMatches($oldPassword, $profile['password']))) {
      $message[] = 'Enter your current PastTimes password to change it.';
   } elseif ($changingPassword && (!userNewPasswordIsValid($newPassword) || $newPassword !== $confirmPassword)) {
      $message[] = 'Enter a valid new password and make sure both entries match.';
   } else {
      try {
         if ($changingPassword) {
            $update = $conn->prepare('UPDATE users SET name = ?, email = ?, password = ? WHERE id = ? AND BINARY password = ?');
            $update->execute([$name, $email, password_hash($newPassword, PASSWORD_DEFAULT), $user_id, $profile['password']]);
            if ($update->rowCount() !== 1) {
               $message[] = 'Your password changed in another request. Refresh the page and try again.';
            }
         } else {
            $update = $conn->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
            $update->execute([$name, $email, $user_id]);
         }

         if (empty($message)) {
            $message[] = $changingPassword ? 'Profile and password updated.' : 'Profile updated.';
         }
      } catch (PDOException $error) {
         if (!duplicateUserField($error)) {
            throw $error;
         }
         $message[] = 'This email is already used by another account.';
      }
      $profileQuery->execute([$user_id]);
      $profile = $profileQuery->fetch(PDO::FETCH_ASSOC) ?: $profile;
   }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Update User</title>
   
   <!-- font awesome cdn link  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

   <!-- custom css file link  -->
   <link rel="stylesheet" href="css/style.css">

</head>
<body>
   
<?php include 'components/user_header.php'; ?>

<section class="form-container">

   <form action="" method="post">
      <h3>Update User Details</h3>
      <input type="hidden" name="csrf" value="<?= userHtml(userFormToken()); ?>">
      <input type="text" name="name" required placeholder="enter your username" maxlength="20"  class="box" value="<?= userHtml($profile['name']); ?>">
      <input type="email" name="email" required placeholder="enter your email" maxlength="254"  class="box" oninput="this.value = this.value.replace(/\s/g, '')" value="<?= userHtml($profile['email']); ?>">
      <?php if ($hasPassword): ?>
      <input type="password" name="old_pass" placeholder="enter your old password" maxlength="20"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="password" name="new_pass" placeholder="enter your new password" maxlength="20"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <input type="password" name="cpass" placeholder="confirm your new password" maxlength="20"  class="box" oninput="this.value = this.value.replace(/\s/g, '')">
      <?php endif; ?>
      <input type="submit" value="update now" class="btn" name="submit">
      <?php if ($profile['google_subject'] !== null): ?>
      <p>Google account linked</p>
      <?php elseif ($googleEnabled): ?>
      <button type="submit" class="option-btn" form="google-link">Link Google account</button>
      <?php endif; ?>
   </form>

   <?php if ($googleEnabled && $profile['google_subject'] === null): ?>
   <form id="google-link" action="google_start.php" method="post" hidden>
      <input type="hidden" name="csrf" value="<?= userHtml(userFormToken()); ?>">
      <input type="hidden" name="mode" value="link">
   </form>
   <?php endif; ?>

</section>













<?php include 'components/footer.php'; ?>

<script src="js/script.js"></script>

</body>
</html>