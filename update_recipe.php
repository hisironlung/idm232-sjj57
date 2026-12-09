<?php 
  declare(strict_types=1);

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



session_start();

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
    <title>Update Recipes</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <header>
        <div>
            <h1>
                <a href="index.php">Kellin's Cookbook</a>
            </h1>
        </div>

        <div>
            <h1>IDM 232</h1>
        </div>

        <?php if (isset($_SESSION['user_id'])) { ?>
            <div>
                <a href="edit_recipe.php">Edit Recipes</a>
            </div>
                
        <?php } ?>

        <div>
            <a href="account.php"><h4>Log In</h4></a>
        </div>
    </header>

    <article class="functionheader">
        <h1>Update a Recipe</h1>
    </article>




<?php
    
$errors = [];
$success = false;
$selected_recipe = null;
$upload_folder = __DIR__ . '/assets/images/uploads/';
$image = '';

if (isset($_POST['update_recipe'])) {
    $recipe_id = (int) ($_POST['recipe_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $subtext = trim($_POST['subtext'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = (int) ($_POST['category'] ?? 0);
    $servings = (int) ($_POST['servings'] ?? 0);

    if ($recipe_id <= 0) {
        $errors[] = 'Invalid recipe.';
    }

    if ($title === '') {
        $errors[] = 'Recipe name is required.';
    }

    if ($subtext === '') {
        $errors[] = 'Recipe subtext is required.';
    }

    if ($description === '') {
        $errors[] = 'Recipe description is required.';
    }

    if ($category < 1 || $category > 6) {
        $errors[] = 'Valid recipe category is required.';
    }

    if ($servings <= 0) {
        $errors[] = 'Recipe servings are required.';
    }

    if ($recipe_id > 0) {
        $result = mysqli_execute_query(
            $conn,
            'SELECT id, title, subtext, description,
                    category_id, servings, image
             FROM recipes
             WHERE id = ?',
            [$recipe_id]
        );

        $selected_recipe = mysqli_fetch_assoc($result);

        if (!$selected_recipe) {
            $errors[] = 'Recipe not found.';
        } else {
            $image = $selected_recipe['image'];
        }
    }

    $new_image = false;

    if (isset($_FILES['image']) &&
        !is_array($_FILES['image']['error']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

        $new_image = true;

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        }

        if (empty($errors)) {
            $max_bytes = 2 * 1024 * 1024;

            if ($_FILES['image']['size'] <= 0 ||
                $_FILES['image']['size'] > $max_bytes) {
                $errors[] = 'Image must be 2 MB or smaller.';
            }
        }

        if (empty($errors)) {
            if (!is_uploaded_file($_FILES['image']['tmp_name'])) {
                $errors[] = 'Invalid uploaded file.';
            } else {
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
        }

        if (empty($errors)) {
            $image_info = @getimagesize(
                $_FILES['image']['tmp_name']
            );

            if ($image_info === false ||
                $image_info['mime'] !== $mime) {
                $errors[] = 'Invalid image file.';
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
            } else {
                $image = 'assets/images/uploads/' . $safe_name;
            }
        }
    }

    if (empty($errors)) {
        try {
            mysqli_execute_query(
                $conn,
                'UPDATE recipes
                 SET title = ?,
                     subtext = ?,
                     description = ?,
                     category_id = ?,
                     servings = ?,
                     image = ?
                 WHERE id = ?',
                [
                    $title,
                    $subtext,
                    $description,
                    $category,
                    $servings,
                    $image,
                    $recipe_id
                ]
            );

            $success = true;

        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $errors[] = 'Could not update recipe.';

            if ($new_image && isset($target) && is_file($target)) {
                unlink($target);
            }
        }
    }

    if ($selected_recipe) {
        $selected_recipe['title'] = $title;
        $selected_recipe['subtext'] = $subtext;
        $selected_recipe['description'] = $description;
        $selected_recipe['category_id'] = $category;
        $selected_recipe['servings'] = $servings;

        if ($success) {
            $selected_recipe['image'] = $image;
        }
    }
}


if (isset($_POST['edit_recipe'])) {
    $recipe_id = (int) ($_POST['recipe_id'] ?? 0);

    if ($recipe_id > 0) {
        $result = mysqli_execute_query(
            $conn,
            'SELECT id, title, subtext, description,
                    category_id, servings, image
             FROM recipes
             WHERE id = ?',
            [$recipe_id]
        );

        $selected_recipe = mysqli_fetch_assoc($result);
    }
}

    $recipes_result = mysqli_execute_query(
        $conn,
        'SELECT id, title FROM recipes ORDER BY title'
    );

    $recipes = mysqli_fetch_all(
        $recipes_result,
        MYSQLI_ASSOC
    );
    ?>


    <section id="update">

        <form action="update_recipe.php" method="post" class="recipemenu">
            <label for="recipe_id">Select Recipe</label>

            <select name="recipe_id" id="recipe_id">

                <option value="">Choose a Recipe</option>

                <?php foreach ($recipes as $recipe): ?>
                    <option value="<?php echo (int) $recipe['id']; ?>">
                        <?php
                        echo htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8');
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="edit_recipe">Edit Recipe</button>

        </form>


        <?php if ($selected_recipe): ?>

        <form action="update_recipe.php" method="post" enctype="multipart/form-data" class="recipemenu">

            <input type="hidden" name="recipe_id" value="<?php echo (int) $selected_recipe['id']; ?>">

            <div>
                <label for="title">Recipe Name</label>

                <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($selected_recipe['title'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div>
                <label for="subtext">Recipe Subtext</label>

                <input type="text" name="subtext" id="subtext" value="<?php echo htmlspecialchars($selected_recipe['subtext'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div>
                <label for="description">Recipe Description</label>

                <textarea type="text" name="description" id="description" required><?php echo htmlspecialchars($selected_recipe['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>


            <div>
                <label for="category">Recipe Category</label>

                <select name="category" id="category">

                    <option
                        value="1"
                        <?php if ($selected_recipe['category_id'] == 1) echo 'selected'; ?>
                    >
                        Chicken
                    </option>

                    <option
                        value="2"
                        <?php if ($selected_recipe['category_id'] == 2) echo 'selected'; ?>
                    >
                        Beef
                    </option>

                    <option
                        value="3"
                        <?php if ($selected_recipe['category_id'] == 3) echo 'selected'; ?>
                    >
                        Pork
                    </option>

                    <option
                        value="4"
                        <?php if ($selected_recipe['category_id'] == 4) echo 'selected'; ?>
                    >
                        Turkey
                    </option>

                    <option
                        value="5"
                        <?php if ($selected_recipe['category_id'] == 5) echo 'selected'; ?>
                    >
                        Seafood
                    </option>

                    <option
                        value="6"
                        <?php if ($selected_recipe['category_id'] == 6) echo 'selected'; ?>
                    >
                        Vegetarian
                    </option>

                </select>
            </div>


            <div>
                <label for="servings">Recipe Servings</label>

                <input type="number" name="servings" id="servings" value="<?php echo (int) $selected_recipe['servings']; ?>" required>
            </div>

    <label for="image">Recipe Image</label>

        <?php if (!empty($selected_recipe['image'])): ?>
            <div>
                <img
                src="<?php echo htmlspecialchars(
                    $selected_recipe['image'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="Current Recipe Image"
                width="200"
            >
            
            
        <?php endif; ?>

            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" name="update_recipe">Update Recipe</button>

        </form>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>

            <?php foreach ($errors as $error): ?>
                <p class="errors">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endforeach; ?>

        <?php endif; ?>

        <?php if ($success === true): ?>

            <h3>Recipe Updated!</h3>

        <?php endif; ?>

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


</body>
</html>