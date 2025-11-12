<?php
session_start();

// 检查用户是否已登录
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit();
}

// 数据库连接配置
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "news_db";

// 创建数据库连接
$mysqli = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($mysqli->connect_error) {
    die("数据库连接失败: " . $mysqli->connect_error);
}

$mysqli->set_charset("utf8mb4");

// 新增：处理消息显示（从session获取）
$successMsg = "";
$errorMessage = "";
if (isset($_SESSION['success_msg'])) {
    $successMsg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
if (isset($_SESSION['error_msg'])) {
    $errorMessage = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// 获取当前用户信息
$userID = $_SESSION['user_id'];
$userQuery = "SELECT * FROM user WHERE userID = ?";
$stmt = $mysqli->prepare($userQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();
$stmt->close();

// 处理表单提交
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $userName = trim($_POST['userName']);
    $sex = $_POST['sex'];
    $userEmail = trim($_POST['userEmail']);
    
    // 验证输入
    $errors = [];
    
    // 验证用户名
    if (empty($userName)) {
        $errors[] = "用户名不能为空";
    } elseif (strlen($userName) > 50) {
        $errors[] = "用户名不能超过50个字符";
    } else {
        // 检查用户名是否已被其他用户使用
        $checkQuery = "SELECT userID FROM user WHERE userName = ? AND userID != ?";
        $checkStmt = $mysqli->prepare($checkQuery);
        $checkStmt->bind_param("si", $userName, $userID);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $errors[] = "该用户名已被其他用户使用";
        }
        $checkStmt->close();
    }
    
    // 验证邮箱
    if (!empty($userEmail) && !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "邮箱格式不正确";
    } elseif (strlen($userEmail) > 100) {
        $errors[] = "邮箱不能超过100个字符";
    }
    
    // 如果没有错误，更新用户信息
    if (empty($errors)) {
        $updateQuery = "UPDATE user SET userName = ?, sex = ?, userEmail = ? WHERE userID = ?";
        $updateStmt = $mysqli->prepare($updateQuery);
        $updateStmt->bind_param("sssi", $userName, $sex, $userEmail, $userID);
        
        if ($updateStmt->execute()) {
            $_SESSION['success_msg'] = "个人资料更新成功！";
            $_SESSION['user_name'] = $userName; // 更新session中的用户名
            
            // 重新获取更新后的用户数据
            $user['userName'] = $userName;
            $user['sex'] = $sex;
            $user['userEmail'] = $userEmail;
        } else {
            $_SESSION['error_msg'] = "更新个人资料时出错: " . $updateStmt->error;
        }
        $updateStmt->close();
        
        // 重定向到当前页面以显示消息
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // 如果有错误，重新获取用户数据以保持表单状态
    if (!empty($errors)) {
        $user['userName'] = $userName;
        $user['sex'] = $sex;
        $user['userEmail'] = $userEmail;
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
    <title>KUN闻</title>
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
            padding: 0;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* 头部样式 */
        header {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pic {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-text {
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo-text1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--danger);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            background: var(--primary-dark);
        }

        .user-info {
            display: none;
        }

        .user-info.active {
            display: block;
        }

        .user-menu .dropdown {
            position: relative;
        }

        .dropdown-content {
            position: absolute;
            right: 0;
            top: 60px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            min-width: 200px;
            z-index: 100;
            display: none;
        }

        .dropdown-content a {
            display: block;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: background 0.2s;
        }

        .dropdown-content a:hover {
            background: var(--primary);
            color: white;
        }

        /* 主内容区域 */
        .main-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
            width: 100%;
        }

        /* 个人资料表单区域 */
        .profile-form {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
            width: 100%;
        }

        .profile-form .form-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .profile-form .form-header i {
            color: var(--primary);
            font-size: 1.5rem;
            margin-right: 10px;
        }

        .profile-form .form-header h2 {
            font-size: 1.8rem;
            color: var(--primary);
        }

        .profile-form .form-group {
            margin-bottom: 20px;
        }

        .profile-form .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .profile-form .form-group input,
        .profile-form .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .profile-form .form-group input:focus,
        .profile-form .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .profile-form .form-actions {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 30px;
        }

        .profile-form .btn {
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

        .profile-form .btn-primary {
            background: var(--primary);
            color: white;
        }

        .profile-form .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .profile-form .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .profile-form .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        /* 消息提示 */
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .error-list {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 20px;
        }

        .error-list ul {
            margin-left: 20px;
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            .user-menu {
                width: 100%;
                justify-content: flex-end;
            }
            
            .container {
                padding: 10px;
            }
            
            .profile-form {
                padding: 20px;
            }
            
            .profile-form .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">
                <img class="pic" src="images\kun.jpg">
                <div class="logo-text">KUN闻</div>
                <div class="logo-text1">从坤流到热榜，玩转新闻第一拍</div>
            </div>
            <div class="user-menu">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['userName'], 0, 1)); ?>
                </div>
                <div class="dropdown">
                    <div class="user-info active">
                        <div class="user-name"><?php echo htmlspecialchars($user['userName']); ?></div>
                    </div>
                    <div class="dropdown-content"> 
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> 退出登录</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- 成功消息提示 -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?>
            </div>
        <?php endif; ?>

        <!-- 错误消息提示 -->
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <!-- 错误列表 -->
        <?php if (!empty($errors)): ?>
            <div class="error-list">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <div class="profile-form">
                <div class="form-header">
                    <i class="fas fa-user-edit"></i>
                    <h2>编辑个人资料</h2>
                </div>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="form-group">
                        <label for="userName">用户名</label>
                        <input type="text" id="userName" name="userName" required
                            value="<?php echo htmlspecialchars($user['userName']); ?>"
                            placeholder="请输入用户名">
                    </div>

                    <div class="form-group">
                        <label for="sex">性别</label>
                        <select id="sex" name="sex">
                            <option value="">请选择性别</option>
                            <option value="男" <?php echo ($user['sex'] == '男') ? 'selected' : ''; ?>>男</option>
                            <option value="女" <?php echo ($user['sex'] == '女') ? 'selected' : ''; ?>>女</option>
                            <option value="其他" <?php echo ($user['sex'] == '其他') ? 'selected' : ''; ?>>其他</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="userEmail">邮箱</label>
                        <input type="email" id="userEmail" name="userEmail"
                            value="<?php echo htmlspecialchars($user['userEmail']); ?>"
                            placeholder="请输入邮箱地址">
                    </div>

                    <div class="form-group">
                        <label>注册时间</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['created_at']); ?>" disabled>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> 保存更改
                        </button>
                        <a href="homepage.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> 返回首页
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // 修复下拉菜单切换
        document.querySelector('.user-avatar').addEventListener('click', function(e) {
            e.stopPropagation(); // 阻止事件冒泡
            const dropdown = document.querySelector('.dropdown-content');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });

        // 点击页面其他地方关闭下拉菜单
        document.addEventListener('click', function(event) {
            const dropdown = document.querySelector('.dropdown-content');
            const userAvatar = document.querySelector('.user-avatar');
            if (!userAvatar.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        // 表单验证
        document.querySelector('form').addEventListener('submit', function (e) {
            const userName = document.getElementById('userName').value.trim();
            const userEmail = document.getElementById('userEmail').value.trim();
            
            if (!userName) {
                e.preventDefault();
                alert('用户名不能为空');
                return false;
            }
            
            if (userName.length > 50) {
                e.preventDefault();
                alert('用户名不能超过50个字符');
                return false;
            }
            
            if (userEmail && !isValidEmail(userEmail)) {
                e.preventDefault();
                alert('请输入有效的邮箱地址');
                return false;
            }
            
            if (userEmail.length > 100) {
                e.preventDefault();
                alert('邮箱不能超过100个字符');
                return false;
            }
        });
        
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // 自动隐藏成功消息
        <?php if (!empty($successMsg)): ?>
        setTimeout(function() {
            const successAlert = document.querySelector('.alert-success');
            if (successAlert) {
                successAlert.style.display = 'none';
            }
        }, 5000); // 5秒后自动隐藏
        <?php endif; ?>
    </script>
</body>

</html>