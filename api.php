<?php
include 'db.php';

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Auth Actions
    if (isset($_POST['action']) && $_POST['action'] == 'register') {
        $username = $conn->real_escape_string($_POST['username']);
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];

        // Check if email exists
        $check = $conn->query("SELECT id FROM users WHERE email='$email'");
        if ($check->num_rows > 0) {
            header("Location: index.php?error=exists");
            exit();
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password_hash) VALUES ('$username', '$email', '$password_hash')";
        
        if ($conn->query($sql) === TRUE) {
            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['username'] = $username;
            header("Location: index.php?welcome=1");
            exit();
        } else {
            echo "Error: " . $conn->error;
        }

    } elseif (isset($_POST['action']) && $_POST['action'] == 'login') {
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];

        $result = $conn->query("SELECT id, username, password_hash FROM users WHERE email='$email'");
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                header("Location: index.php");
                exit();
            }
        }
        header("Location: index.php?error=invalid");
        exit();

    } elseif (isset($_POST['action']) && $_POST['action'] == 'logout') {
        session_destroy();
        header("Location: index.php");
        exit();

    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete_account') {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php");
            exit();
        }
        $uid = intval($_SESSION['user_id']);
        
        // Delete transactions
        $conn->query("DELETE FROM transactions WHERE user_id = $uid");
        // Delete user
        $conn->query("DELETE FROM users WHERE id = $uid");
        
        session_destroy();
        header("Location: index.php");
        exit();
    }
    
    // Transaction Actions
    elseif (isset($_POST['action']) && $_POST['action'] == 'add_transaction') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $amount = floatval($_POST['amount']);
        $date = $conn->real_escape_string($_POST['date']);
        $type = $conn->real_escape_string($_POST['type']);

        $sql = "INSERT INTO transactions (user_id, title, amount, transaction_date, type) 
                VALUES ('$user_id', '$title', '$amount', '$date', '$type')";

        if ($conn->query($sql) === TRUE) {
            header("Location: index.php");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'update_settings') {
        $currency = $conn->real_escape_string($_POST['currency']);
        $language = $conn->real_escape_string($_POST['language']);

        $conn->query("UPDATE settings SET setting_value = '$currency' WHERE setting_key = 'currency'");
        $conn->query("UPDATE settings SET setting_value = '$language' WHERE setting_key = 'language'");

        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete_transaction') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        $user_id = intval($_SESSION['user_id']);
        $id = intval($_POST['id']);
        
        $sql = "DELETE FROM transactions WHERE id = $id AND user_id = $user_id";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'add_wishlist_item') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $item_name = $conn->real_escape_string($_POST['item_name']);
        $price = floatval($_POST['price']);
        
        $sql = "INSERT INTO wishlist (user_id, item_name, price) VALUES ('$user_id', '$item_name', '$price')";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete_wishlist_item') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $id = intval($_POST['id']);
        
        $sql = "DELETE FROM wishlist WHERE id = $id AND user_id = $user_id";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'update_wishlist_item') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $id = intval($_POST['id']);
        $item_name = $conn->real_escape_string($_POST['item_name']);
        $price = floatval($_POST['price']);
        
        $sql = "UPDATE wishlist SET item_name = '$item_name', price = '$price' WHERE id = $id AND user_id = $user_id";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    }
    
    // Recurring Payment Actions
    elseif (isset($_POST['action']) && $_POST['action'] == 'add_recurring') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $amount = floatval($_POST['amount']);
        $due_date = $conn->real_escape_string($_POST['due_date']);
        $frequency = $conn->real_escape_string($_POST['frequency']);
        
        $sql = "INSERT INTO recurring_payments (user_id, title, amount, due_date, frequency) 
                VALUES ('$user_id', '$title', '$amount', '$due_date', '$frequency')";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete_recurring') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        $id = intval($_POST['id']);
        
        $sql = "DELETE FROM recurring_payments WHERE id = $id AND user_id = $user_id";
        $conn->query($sql);
        
        header("Location: index.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] == 'batch_delete_wishlist') {
        if (!isset($_SESSION['user_id'])) exit('Auth required');
        
        $user_id = intval($_SESSION['user_id']);
        if (isset($_POST['ids']) && is_array($_POST['ids'])) {
            $ids = array_map('intval', $_POST['ids']);
            $id_list = implode(',', $ids);
            if (!empty($id_list)) {
                $sql = "DELETE FROM wishlist WHERE id IN ($id_list) AND user_id = $user_id";
                $conn->query($sql);
            }
        }
        
        header("Location: index.php");
        exit();
    }
}

?>
