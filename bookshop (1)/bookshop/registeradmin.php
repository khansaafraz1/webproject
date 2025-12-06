<?php
include "connect.php";
session_start();

$error = '';
$success = '';

// Secret key for admin registration
$admin_secret_key = "ADMIN123";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullName = mysqli_real_escape_string($conn, $_POST['fullName']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = $_POST['password'];
    $is_admin = isset($_POST['is_admin']) ? true : false;
    $secret_key = $_POST['secret_key'] ?? '';
    
    // Default role is 'user'
    $role = 'user';
    $admin_table_role = 'user'; // Default for admin table
    
    // If user wants to register as admin and provides correct secret key
    if ($is_admin && $secret_key === $admin_secret_key) {
        $role = 'admin';
        $admin_table_role = 'admin';
    } elseif ($is_admin && $secret_key !== $admin_secret_key) {
        $error = "Invalid admin secret key!";
    }
    
    // Check if email already exists in users table
    $checkEmail = "SELECT id FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $checkEmail);
    
    // Check if username already exists in admin table
    $checkAdminUsername = "SELECT Admin_id FROM admin WHERE Username = '$email'";
    $adminResult = mysqli_query($conn, $checkAdminUsername);
    
    if (mysqli_num_rows($result) > 0) {
        $error = "Email already exists in users!";
    } else if (mysqli_num_rows($adminResult) > 0) {
        $error = "Username already exists in admin system!";
    } else if (empty($error)) {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user into users table
        $insertQuery = "INSERT INTO users (name, email, phone, password, role, created_at) 
                       VALUES ('$fullName', '$email', '$phone', '$hashedPassword', '$role', NOW())";
        
        if (mysqli_query($conn, $insertQuery)) {
            $user_id = mysqli_insert_id($conn);
            $role_text = ($role === 'admin') ? 'admin' : 'user';
            $success = "Registration successful! You are registered as $role_text. You can now login.";
            
            // Also insert into admin table if role is admin
            if ($role === 'admin') {
                $insertAdminQuery = "INSERT INTO admin (Username, Password, Role, Email) 
                                   VALUES ('$email', '$hashedPassword', '$admin_table_role', '$email')";
                
                if (!mysqli_query($conn, $insertAdminQuery)) {
                    $error .= " But failed to add to admin table: " . mysqli_error($conn);
                }
            }
            
            // Store in localStorage for frontend
            $userData = [
                'id' => $user_id,
                'name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'createdAt' => date('Y-m-d H:i:s')
            ];
        } else {
            $error = "Registration failed: " . mysqli_error($conn);
        }
    }
}

// Get categories for sidebar
$subCategoryQuery = "SELECT * FROM categories ORDER BY id ASC";
$subCategoryResult = mysqli_query($conn, $subCategoryQuery);
$categoriesList = [];

if (mysqli_num_rows($subCategoryResult) > 0) {
    while ($row = mysqli_fetch_assoc($subCategoryResult)) {
        $categoryId = $row['id'];
        $countQuery = "SELECT COUNT(*) as book_count FROM books WHERE category_id = $categoryId";
        $countResult = mysqli_query($conn, $countQuery);
        $countRow = mysqli_fetch_assoc($countResult);
        $row['book_count'] = $countRow['book_count'];
        $categoriesList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Book Store</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .registration-container {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .registration-left {
            flex: 1;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
        }

        .registration-left h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .registration-left p {
            font-size: 1.1rem;
            line-height: 1.6;
            opacity: 0.9;
        }

        .features-list {
            margin-top: 30px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .feature-item::before {
            content: '✓';
            margin-right: 10px;
            background: #4CAF50;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .registration-right {
            flex: 1;
            background: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .registration-form {
            max-width: 400px;
            margin: 0 auto;
            width: 100%;
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-header h2 {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .form-header p {
            color: #666;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-input:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .admin-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            margin-bottom: 20px;
        }

        .admin-toggle {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            cursor: pointer;
        }

        .admin-toggle input {
            margin-right: 10px;
        }

        .admin-fields {
            display: none;
            margin-top: 10px;
        }

        .admin-fields.show {
            display: block;
        }

        .error-message {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 5px;
        }

        .success-message {
            color: #27ae60;
            font-size: 0.9rem;
            margin-bottom: 15px;
            text-align: center;
            padding: 10px;
            background: #d4edda;
            border-radius: 5px;
        }

        .submit-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .login-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        /* Dark Mode Styles */
        body.dark-mode .registration-right {
            background: #1a1a2e;
        }

        body.dark-mode .form-header h2 {
            color: #e6e6e6;
        }

        body.dark-mode .form-header p {
            color: #b8b8b8;
        }

        body.dark-mode .form-label {
            color: #e6e6e6;
        }

        body.dark-mode .form-input {
            background: #16213e;
            border-color: #0f3460;
            color: #e6e6e6;
        }

        body.dark-mode .admin-section {
            background: #16213e;
            border-left-color: #3498db;
        }

        @media (max-width: 768px) {
            .registration-container {
                flex-direction: column;
            }
            .registration-left, .registration-right {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <!-- Left Side - Welcome Message -->
        <div class="registration-left">
            <h1>Join Our Book Community</h1>
            <p>Create your account and unlock a world of knowledge. Access thousands of books, personalized recommendations, and exclusive features.</p>
            
            <div class="features-list">
                <div class="feature-item">Access to 10,000+ books</div>
                <div class="feature-item">Personalized recommendations</div>
                <div class="feature-item">Save your reading progress</div>
                <div class="feature-item">Join book clubs and discussions</div>
                <div class="feature-item">Get exclusive deals and offers</div>
            </div>
        </div>

        <!-- Right Side - Registration Form -->
        <div class="registration-right">
            <form class="registration-form" method="POST" action="">
                <div class="form-header">
                    <h2>Create Account</h2>
                    <p>Join us today and start your reading journey</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-message" style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-message">
                        <?php echo $success; ?>
                        <script>
                            setTimeout(() => {
                                window.location.href = 'login.php';
                            }, 2000);
                        </script>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="fullName">Full Name</label>
                    <input type="text" id="fullName" name="fullName" class="form-input" placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-input" placeholder="Enter your phone number">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Create a password" required>
                </div>

                <!-- Admin Registration Section -->
                <div class="admin-section">
                    <div class="admin-toggle" onclick="toggleAdminFields()">
                        <input type="checkbox" id="is_admin" name="is_admin">
                        <label for="is_admin" style="cursor: pointer; font-weight: 600; color: #2c3e50;">
                            Register as Administrator
                        </label>
                    </div>
                    <div class="admin-fields" id="adminFields">
                        <div class="form-group">
                            <label class="form-label" for="secret_key">Admin Secret Key</label>
                            <input type="password" id="secret_key" name="secret_key" class="form-input" placeholder="Enter admin secret key">
                            <small style="color: #666; font-size: 0.8rem;">
                                Only authorized personnel can register as admin
                            </small>
                        </div>
                    </div>
                </div>

                <button type="submit" class="submit-btn">Create Account</button>

                <div class="login-link">
                    Already have an account? <a href="login.php">Sign In</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Initialize theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-mode');
        }

        // Toggle admin fields
        function toggleAdminFields() {
            const adminCheckbox = document.getElementById('is_admin');
            const adminFields = document.getElementById('adminFields');
            
            if (adminCheckbox.checked) {
                adminFields.classList.add('show');
            } else {
                adminFields.classList.remove('show');
                document.getElementById('secret_key').value = '';
            }
        }

        // Show/hide admin fields on page load based on checkbox state
        document.addEventListener('DOMContentLoaded', function() {
            const adminCheckbox = document.getElementById('is_admin');
            const adminFields = document.getElementById('adminFields');
            
            if (adminCheckbox.checked) {
                adminFields.classList.add('show');
            }
        });
    </script>
</body>
</html>