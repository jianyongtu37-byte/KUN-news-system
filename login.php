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
$input_username = "";
$login_type = "user"; // 默认登录类型

// 检查cookie自动登录
if (!isset($_SESSION['loggedin']) && !isset($_SESSION['admin_loggedin'])) {
    if (isset($_COOKIE['remember_user'])) {
        $cookie_data = json_decode($_COOKIE['remember_user'], true);
        if ($cookie_data && isset($cookie_data['username']) && isset($cookie_data['type']) && isset($cookie_data['token'])) {
            $username = $cookie_data['username'];
            $type = $cookie_data['type'];
            $token = $cookie_data['token'];
            
            // 验证token
            if ($type === 'user') {
                $sql = "SELECT userID, userName FROM user WHERE userName = ? AND remember_token = ?";
                $stmt = $mysqli->prepare($sql);
                $stmt->bind_param("ss", $username, $token);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    $_SESSION['user_id'] = $row['userID'];
                    $_SESSION['username'] = $row['userName'];
                    $_SESSION['loggedin'] = true;
                    
                    // 更新token有效期
                    setcookie('remember_user', $_COOKIE['remember_user'], time() + 30 * 24 * 60 * 60, '/');
                    
                    header("Location: homepage.php");
                    exit();
                }
            } elseif ($type === 'admin') {
                $sql = "SELECT adminID, adminName FROM admin WHERE adminName = ? AND remember_token = ?";
                $stmt = $mysqli->prepare($sql);
                $stmt->bind_param("ss", $username, $token);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    $_SESSION['admin_id'] = $row['adminID'];
                    $_SESSION['admin_name'] = $row['adminName'];
                    $_SESSION['admin_loggedin'] = true;
                    
                    // 更新token有效期
                    setcookie('remember_user', $_COOKIE['remember_user'], time() + 30 * 24 * 60 * 60, '/');
                    
                    header("Location: admin_dashboard.php");
                    exit();
                }
            }
        }
    }
}

// 处理登录表单提交
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 获取并清理用户输入
    $input_username = trim($_POST["username"]);
    $input_password = trim($_POST["password"]);
    $login_type = $_POST["login_type"];
    $remember_me = isset($_POST["remember_me"]);
    
    // 基本输入验证
    if (empty($input_username) || empty($input_password)) {
        $error_msg = "请输入用户名和密码";
    } else {
        if ($login_type === "user") {
            // 用户登录
            $sql = "SELECT userID, userName, userPassword FROM user WHERE userName = ?";
            $stmt = $mysqli->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("s", $input_username);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    
                    // 验证密码
                    if (password_verify($input_password, $row['userPassword'])) {
                        // 密码正确，创建Session
                        $_SESSION['user_id'] = $row['userID'];
                        $_SESSION['username'] = $row['userName'];
                        $_SESSION['loggedin'] = true;
                        
                        // 处理记住我功能
                        if ($remember_me) {
                            $token = bin2hex(random_bytes(32));
                            $expire_time = time() + 30 * 24 * 60 * 60; // 30天
                            $cookie_data = json_encode([
                                'username' => $input_username,
                                'type' => 'user',
                                'token' => $token
                            ]);
                            
                            setcookie('remember_user', $cookie_data, $expire_time, '/');
                            
                            // 保存token到数据库
                            $update_sql = "UPDATE user SET remember_token = ? WHERE userID = ?";
                            $update_stmt = $mysqli->prepare($update_sql);
                            $update_stmt->bind_param("si", $token, $row['userID']);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                        
                        // 重定向到新闻主页
                        header("Location: homepage.php");
                        exit();
                    } else {
                        $error_msg = "用户名或密码错误";
                    }
                } else {
                    $error_msg = "用户名或密码错误";
                }
                $stmt->close();
            } else {
                $error_msg = "数据库查询错误，请稍后再试";
            }
        } elseif ($login_type === "admin") {
            // 管理员登录
            $sql = "SELECT adminID, adminName, adminPassword FROM admin WHERE adminName = ?";
            $stmt = $mysqli->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("s", $input_username);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $row = $result->fetch_assoc();
                    
                    // 验证密码
                    if (password_verify($input_password, $row['adminPassword'])) {
                        // 密码正确，创建Session
                        $_SESSION['admin_id'] = $row['adminID'];
                        $_SESSION['admin_name'] = $row['adminName'];
                        $_SESSION['admin_loggedin'] = true;
                        
                        // 处理记住我功能
                        if ($remember_me) {
                            $token = bin2hex(random_bytes(32));
                            $expire_time = time() + 30 * 24 * 60 * 60; // 30天
                            $cookie_data = json_encode([
                                'username' => $input_username,
                                'type' => 'admin',
                                'token' => $token
                            ]);
                            
                            setcookie('remember_user', $cookie_data, $expire_time, '/');
                            
                            // 保存token到数据库
                            $update_sql = "UPDATE admin SET remember_token = ? WHERE adminID = ?";
                            $update_stmt = $mysqli->prepare($update_sql);
                            $update_stmt->bind_param("si", $token, $row['adminID']);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                        
                        // 重定向到管理员后台
                        header("Location:admin.php");
                        exit();
                    } else {
                        $error_msg = "管理员用户名或密码错误";
                    }
                } else {
                    $error_msg = "管理员用户名或密码错误";
                }
                $stmt->close();
            } else {
                $error_msg = "数据库查询错误，请稍后再试";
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
    <title>KUN闻牢用户登录</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .pic {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            padding: 40px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h2 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .login-type-selector {
            display: flex;
            margin-bottom: 20px;
            border-radius: 6px;
            overflow: hidden;
            border: 2px solid #e1e1e1;
        }
        
        .login-type-option {
            flex: 1;
            text-align: center;
            padding: 12px;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            font-size: 16px;
        }
        
        .login-type-option.active {
            background: #667eea;
            color: white;
        }
        
        .login-type-option:not(.active):hover {
            background: #e9ecef;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me input {
            margin-right: 8px;
            width: auto;
        }
        
        .remember-me label {
            margin-bottom: 0;
            color: #666;
            font-weight: normal;
        }
        
        .error-message {
            background-color: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            border-left: 4px solid #c33;
        }
        
        .login-button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .login-button:hover {
            transform: translateY(-2px);
        }
        
        .login-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .admin-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 4px;
            margin-top: 15px;
            font-size: 13px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img class="pic" src="images\kun.jpg">
        <div class="login-header">
            <h2>KUN闻系统登录</h2>
            <p>请选择登录类型并输入账号密码</p>
        </div>
        
        <?php if (!empty($error_msg)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <!-- 登录类型选择 -->
            <div class="login-type-selector">
                <button type="button" class="login-type-option <?php echo $login_type === 'user' ? 'active' : ''; ?>" 
                        data-type="user">普通用户</button>
                <button type="button" class="login-type-option <?php echo $login_type === 'admin' ? 'active' : ''; ?>" 
                        data-type="admin">管理员</button>
                <input type="hidden" name="login_type" id="login_type" value="<?php echo $login_type; ?>">
            </div>
            
            <div class="form-group">
                <label for="username"><?php echo $login_type === 'user' ? '用户名:' : '管理员账号:'; ?></label>
                <input type="text" id="username" name="username" 
                       value="<?php echo htmlspecialchars($input_username); ?>" 
                       required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">密码:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="remember-me">
                <input type="checkbox" id="remember_me" name="remember_me" value="1">
                <label for="remember_me">记住我（30天内自动登录）</label>
            </div>
            
            <button type="submit" class="login-button">登录</button>
        </form>
        
        <?php if ($login_type === 'user'): ?>
            <div class="login-footer">
                <a href="register.php">还没有账号？立即注册</a><br>
                <a href="gaimima.php">忘记密码</a>
            </div>
        <?php else: ?>
            <div class="admin-note">
                <i class="fas fa-info-circle"></i> 管理员账号请联系系统管理员获取
            </div>
        <?php endif; ?>
    </div>

    <script>
        // 登录类型切换
        document.querySelectorAll('.login-type-option').forEach(option => {
            option.addEventListener('click', function() {
                // 移除所有active类
                document.querySelectorAll('.login-type-option').forEach(opt => {
                    opt.classList.remove('active');
                });
                
                // 添加active类到当前选项
                this.classList.add('active');
                
                // 更新隐藏字段的值
                document.getElementById('login_type').value = this.getAttribute('data-type');
                
                // 更新标签文字
                const usernameLabel = document.querySelector('label[for="username"]');
                if (this.getAttribute('data-type') === 'user') {
                    usernameLabel.textContent = '用户名:';
                    document.querySelector('.login-footer').style.display = 'block';
                    document.querySelector('.admin-note').style.display = 'none';
                } else {
                    usernameLabel.textContent = '管理员账号:';
                    document.querySelector('.login-footer').style.display = 'none';
                    document.querySelector('.admin-note').style.display = 'block';
                }
            });
        });

        // 页面加载时显示/隐藏相关元素
        document.addEventListener('DOMContentLoaded', function() {
            const loginType = document.getElementById('login_type').value;
            if (loginType === 'admin') {
                document.querySelector('.login-footer').style.display = 'none';
                document.querySelector('.admin-note').style.display = 'block';
            } else {
                document.querySelector('.admin-note').style.display = 'none';
            }
        });
    </script>
</body>
</html>