<?php
declare(strict_types=1);

session_start();

// Fallback for servers running PHP older than 8.2 (such as the school's digm
// server), where mysqli_execute_query() doesn't exist yet. It does the same
// job with older mysqli functions: prepare the SQL, bind each value to its ?,
// then run it. On PHP 8.2 and newer the real function exists, so this block
// is skipped.
if (!function_exists('mysqli_execute_query')) {
function mysqli_execute_query(mysqli $mysql, string $query, ?array $params = null): mysqli_result|bool {
// Keep the latest statement alive until the next query, so
// mysqli_affected_rows() and mysqli_insert_id() still report its result
// (closing it would reset them).
static $last_statement = null;
 

$statement = mysqli_prepare($mysql, $query);
$last_statement = $statement;
 

if ($params !== null && $params !== []) {
$types = '';
foreach ($params as $value) {
$types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
}
$values = array_values($params);
mysqli_stmt_bind_param($statement, $types, ...$values);
}
 

mysqli_stmt_execute($statement);
 

// INSERT, UPDATE and DELETE return no rows: report success with true,
// like the real function, without asking for a result.
if (mysqli_stmt_result_metadata($statement) === false) {
return true;
}
 

return mysqli_stmt_get_result($statement);
}
}



require 'config.php';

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
    <title>Document</title>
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

    <article class="functionheader">
        <h1>Add a Recipe</h1>
    </article>


    <section id="add">
        <form action="add_recipe.php" method="post" enctype="multipart/form-data" id="recipedata">
            <div>
                <label for="recipe">Recipe Name</label>
                <input type="text" id="recipe" name="recipe" required/>
            </div>

            <div>
                <label for="description">Recipe Description</label>
                <textarea id="description" name="description" required></textarea>
                <!--<input type="text" id="description" name="description" required/>-->
            </div>

            <div>
                <label for="subtext">Recipe Subtext</label>
                <input type="text" id="subtext" name="subtext" required/>
            </div>
                
            <div>
                <label for="category">Recipe Category</label>
                <select name="category" id="category">
                    <option value="1">Chicken</option>
                    <option value="2">Beef</option>
                    <option value="3">Pork</option>
                    <option value="4">Turkey</option>
                    <option value="5">Seafood</option>
                    <option value="6">Vegetarian</option>
                </select>
            </div>
            
            <div id="servings">
                <label for="servings">Recipe Servings</label>
                <input type="number" id="servings" name="servings" required/>
            </div>

            <div>
                <label for="image">Recipe Image</label>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" required>
            </div>

            <div>
                    <label for="steps">Recipe Steps</label>
                    <button type="button" id="add_button">Add Step</button>
                    <button type="button" id="remove_button">Remove Step</button>
            </div>

            <div id="steps">
                
            </div>

            <div>
                <button type="submit">Submit</button>
            </div>

        </form>

        <div class="output">

            <?php
            $recipe = '';
            $description = '';
            $subtext = '';
            $category = 0;
            $servings = 0;
            $steps = [];
            $upload_folder = __DIR__ . '/assets/images/uploads/';
            $image = '';
            $errors = [];
            $success = false;

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $recipe = trim($_POST['recipe'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    $subtext = trim($_POST['subtext'] ?? '');
                    $category = (int) ($_POST['category'] ?? 0);
                    $servings = (int) ($_POST['servings'] ?? 0);
                    $steps = $_POST['steps'] ?? [];
            
                if ($recipe === '') {
                    $errors[] = 'Recipe name is required.';
                }

                if ($description === '') {
                    $errors[] = 'Recipe description is required.';
                }

                if ($subtext === '') {
                    $errors[] = 'Recipe subtext is required.';
                }

                if ($category <= 0) {
                    $errors[] = 'Recipe category is required.';
                }

                if ($servings <= 0) {
                    $errors[] = 'Recipe servings are required.';
                }

                if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Recipe image is required.';
                }

                if (empty($errors)) {
                    $max_bytes = 2 * 1024 * 1024;
                    if ($_FILES['image']['size'] > $max_bytes) {
                        $errors[] = 'Image must be 2 MB or smaller.';
                        }
                }

                if (empty($errors)) {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);

                    $mime = $finfo->file(
                        $_FILES['image']['tmp_name']
                    );

                    $ext_map = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];

                    if (!isset($ext_map[$mime])) {
                        $errors[] = 'Image type is not allowed.';
                    }
                }

                if (empty($errors)) {
                    $ext = $ext_map[$mime];

                    $safe_name = bin2hex(random_bytes(16)) . '.' . $ext;
                }

                if (empty($errors)) {
                    $target = $upload_folder . $safe_name;

                    if (!move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $target
                    )) {
                        $errors[] = 'Could not save image.';
                    }
                }

                if (empty($errors)) {
                    $image = 'assets/images/uploads/' . $safe_name;

                    $result = mysqli_execute_query(
                        $conn,
                        'INSERT INTO recipes (title, description, subtext, category_id, image, servings)
                        VALUES (?, ?, ?, ?, ?, ?)',
                        [$recipe, $description, $subtext, $category, $image, $servings]
                    );

                    $success = true;
                }
            }

        ?>

        <?php if (!empty($errors)): ?>

            <?php foreach ($errors as $error): ?>
                <p class="errors">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endforeach; ?>

        <?php endif; ?>


        <?php if ($success === true): ?>

            <h3>Recipe Submitted!</h3>

        <?php endif; ?>


        </div>


        

    </section>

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


    <script src="add_recipe.js"></script>
</body>
</html>