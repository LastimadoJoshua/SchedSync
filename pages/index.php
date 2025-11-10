<?php
session_start();
include 'db_connect.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT u.user_id, u.name, u.email, u.password, r.role_name 
                            FROM users u 
                            JOIN roles r ON u.role_id = r.role_id 
                            WHERE u.email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // Store session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role_name'];

            // Redirect by role
            if ($user['role_name'] === "Admin") {
                header("Location: admindashboard.php");
                exit;
            } elseif ($user['role_name'] === "Student") {
                header("Location: student_dashboard.php");
                exit;
            } elseif ($user['role_name'] === "Instructor") {
                header("Location: instructor_dashboard.php");
                exit;
            } else {
                $message = "Role not recognized.";
            }

        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login</title>
</head>
<body>
  <h2>Login</h2>

  <?php if ($message != ""): ?>
    <p style="color:red;"><?php echo $message; ?></p>
  <?php endif; ?>

  <form method="POST" action="">
    <input type="email" name="email" placeholder="Email" required><br><br>
    <input type="password" name="password" placeholder="Password" required><br><br>
    <button type="submit">Login</button>
  </form>
</body>
</html>
