<?php
session_start();

// 数据库配置信息
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "news_db";

// 创建数据库连接
$mysqli = new mysqli($servername, $username, $password, $dbname);

// 检查数据库连接
if ($mysqli->connect_error) {
    die("数据库连接失败: " . $mysqli->connect_error);
}

$mysqli->set_charset("utf8mb4");

// 初始化变量
$error_msg = "";
$success_msg = "";
$input_username = "";
$input_email = "";
$step = 1; // 1: 验证用户信息，2: 设置新密码

// 处理表单提交
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['verify_user'])) {
        // 第一步：验证用户信息
        $input_username = trim($_POST["username"]);
        $input_email = trim($_POST["email"]);
        
        // 基本输入验证
        if (empty($input_username) || empty($input_email)) {
            $error_msg = "请输入用户名和邮箱";
        } else {
            // 检查用户是否存在
            $sql = "SELECT userID, userName, userEmail FROM user WHERE userName = ? AND userEmail = ?";
            $stmt = $mysqli->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("ss", $input_username, $input_email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    // 用户验证成功，进入第二步
                    $_SESSION['reset_user_id'] = $row['userID'];
                    $_SESSION['reset_user_name'] = $row['userName'];
                    $step = 2;
                } else {
                    $error_msg = "用户名或邮箱不正确，请检查后重试";
                }
                $stmt->close();
            } else {
                $error_msg = "数据库查询错误，请稍后再试";
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        // 第二步：重置密码
        $new_password = trim($_POST["new_password"]);
        $confirm_password = trim($_POST["confirm_password"]);
        
        // 验证密码
        if (empty($new_password) || empty($confirm_password)) {
            $error_msg = "请输入新密码和确认密码";
        } elseif ($new_password !== $confirm_password) {
            $error_msg = "两次输入的密码不一致";
        } elseif (strlen($new_password) < 6) {
            $error_msg = "密码长度至少为6个字符";
        } else {
            // 检查session中是否有用户信息
            if (isset($_SESSION['reset_user_id'])) {
                $user_id = $_SESSION['reset_user_id'];
                
                // 更新密码
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE user SET userPassword = ? WHERE userID = ?";
                $stmt = $mysqli->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("si", $hashed_password, $user_id);
                    
                    if ($stmt->execute()) {
                        $success_msg = "密码重置成功！";
                        // 清除session中的重置信息
                        unset($_SESSION['reset_user_id']);
                        unset($_SESSION['reset_user_name']);
                        // 重置表单
                        $step = 1;
                    } else {
                        $error_msg = "密码重置失败，请稍后再试";
                    }
                    $stmt->close();
                } else {
                    $error_msg = "数据库更新错误，请稍后再试";
                }
            } else {
                $error_msg = "会话已过期，请重新开始密码重置流程";
                $step = 1;
            }
        }
    }
}

// 关闭数据库连接
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KUN闻-忘记密码</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary: #667eea;
            --primary-dark: #5a6fd9;
            --secondary: #764ba2;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --border-radius: 8px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .pic {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: var(--shadow);
        }
        
        .logo-text {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .logo-subtitle {
            font-size: 1.2rem;
            color: var(--gray);
            font-weight: 500;
        }
        
        .password-reset-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 40px;
            margin-bottom: 20px;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-header h2 {
            color: var(--dark);
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: var(--gray);
            font-size: 1rem;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            flex: 1;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        /* 消息提示 */
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            width: 100px;
        }
        
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: 70px;
            width: 60px;
            height: 2px;
            background: #ddd;
        }
        
        .step.active:not(:last-child)::after {
            background: var(--primary);
        }
        
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #ddd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 10px;
            z-index: 1;
        }
        
        .step.active .step-circle {
            background: var(--primary);
        }
        
        .step-text {
            font-size: 0.9rem;
            color: var(--gray);
            text-align: center;
        }
        
        .step.active .step-text {
            color: var(--primary);
            font-weight: 600;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-to-login a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-to-login a:hover {
            text-decoration: underline;
        }
        
        /* 响应式设计 */
        @media (max-width: 576px) {
            .password-reset-container {
                padding: 25px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img class="pic" src="images/kun.jpg" alt="KUN闻">
            <div class="logo-text">KUN闻</div>
            <div class="logo-subtitle">从坤流到热榜，玩转新闻第一拍</div>
        </div>
        
        <div class="password-reset-container">
            <!-- 步骤指示器 -->
            <div class="step-indicator">
                <div class="step <?php echo $step == 1 ? 'active' : ''; ?>">
                    <div class="step-circle">1</div>
                    <div class="step-text">验证身份</div>
                </div>
                <div class="step <?php echo $step == 2 ? 'active' : ''; ?>">
                    <div class="step-circle">2</div>
                    <div class="step-text">设置新密码</div>
                </div>
            </div>
            
            <!-- 消息提示 -->
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
                <!-- 第一步：验证用户信息 -->
                <div class="form-header">
                    <h2>找回密码</h2>
                    <p>请输入您的用户名和注册时使用的邮箱</p>
                </div>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="username">用户名</label>
                        <input type="text" id="username" name="username" 
                               value="<?php echo htmlspecialchars($input_username); ?>" 
                               required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">邮箱地址</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($input_email); ?>" 
                               required>
                    </div>
                    
                    <div class="form-actions">
                        <a href="login.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> 返回登录
                        </a>
                        <button type="submit" name="verify_user" class="btn btn-primary">
                            验证身份 <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <!-- 第二步：设置新密码 -->
                <div class="form-header">
                    <h2>设置新密码</h2>
                    <p>请为账号 <strong><?php echo isset($_SESSION['reset_user_name']) ? htmlspecialchars($_SESSION['reset_user_name']) : ''; ?></strong> 设置新密码</p>
                </div>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="new_password">新密码</label>
                        <input type="password" id="new_password" name="new_password" 
                               required placeholder="至少6个字符">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">确认新密码</label>
                        <input type="password" id="confirm_password" name="confirm_password" 
                               required placeholder="再次输入新密码">
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 密码长度至少为6个字符
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="window.location.href='<?php echo $_SERVER['PHP_SELF']; ?>'" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> 上一步
                        </button>
                        <button type="submit" name="reset_password" class="btn btn-primary">
                            <i class="fas fa-save"></i> 重置密码
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="back-to-login">
            <a href="login.php"><i class="fas fa-arrow-left"></i> 返回登录页面</a>
        </div>
    </div>

    <script>
        // 密码强度检查（可选功能）
        document.addEventListener('DOMContentLoaded', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (newPassword && confirmPassword) {
                confirmPassword.addEventListener('input', function() {
                    if (newPassword.value !== confirmPassword.value) {
                        confirmPassword.style.borderColor = 'var(--danger)';
                    } else {
                        confirmPassword.style.borderColor = 'var(--success)';
                    }
                });
            }
        });
    </script>
</body>
</html>