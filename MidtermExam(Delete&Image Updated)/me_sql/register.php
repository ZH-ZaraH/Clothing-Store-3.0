<?php
session_start();
require_once '../me_core/medbConfig.php';
require_once '../me_core/meModels.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — BowTique</title>
    <link rel="stylesheet" href="cs_styles.css">
</head>
<body class="auth-page">
    <h1>˚.⋆꒰১ ໒꒱⋆.˚ Register Here ˚.⋆꒰১ ໒꒱⋆.˚</h1>

    <?php if (isset($_SESSION['message'])) { ?>
        <div class="error-banner">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </div>
    <?php unset($_SESSION['message']); } ?>

    <form action="../me_core/meHandleForms.php" method="POST">
        <p>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>
        </p>
        <p>
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" required>
        </p>
        <p>
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" required>
        </p>
        <p>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </p>
        <input type="submit" name="registerUserBtn" value="Register" style="width: 100%;">
        <p class="auth-footer">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </form>
</body>
</html>