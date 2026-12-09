<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['user_id'])) {
  header('Location: account.php');
  exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header>
        <div>
            <a href="index.php"><h1>Kellin's Cookbook</h1></a>
        </div>

        <div>
            <h1>IDM 232</h1>
        </div>

        <?php if (isset($_SESSION['user_id'])) { ?>
            <div>
                <a href="edit_recipe.php">Edit Recipes</a>
            </div>
                
        <?php } ?>

        <?php if (isset($_SESSION['user_id'])) { ?>
            <div>
                <a href="account.php">Account</a>
            </div>
                
        <?php } 
        else{?>
            <div>
                <a href="account.php"><h4>Log In</h4></a>
            </div>
        <?php }?>
    </header>


    <div class="admin">
      <p>Logged in as <?php echo htmlspecialchars((string) $_SESSION['email'], ENT_QUOTES, 'UTF-8');?></p>
    </div>

    <div class="lognav">
      <a href="index.php">Go to Cookbook</a>
      <a href="edit_recipe.php">Edit Recipes</a>
      <a href="logout.php">Log out</a>
    </div>

    <footer>
    <article>
        <div>
            <h1>
                <a href="index.php">Kellin's Cookbook</a>
            </h1>
        </div>

    <div>
        <h1>IDM 232</h1>
    </div>
    </article>
    

    <?php if (isset($_SESSION['user_id'])) { ?>
        <div>
            <a href="edit_recipe.php">Edit Recipes</a>
        </div>
                
    <?php } ?>

    <?php if (isset($_SESSION['user_id'])) { ?>
        <div>
            <a href="account.php">Account</a>
        </div>
                
    <?php } else{?>
        <div>
            <a href="account.php"><h4>Log In</h4></a>
        </div>
    <?php }?>
</footer>


</body>
</html>