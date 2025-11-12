<?php
session_start();

// 数据库配置信息
$servername = "localhost";
$username = "root"; // 数据库用户名
$password = ""; // 数据库密码（WAMP/XAMPP默认为空）
$dbname = "news_db"; // 数据库名称

// 创建数据库连接
$mysqli = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($mysqli->connect_error) {
    die("数据库连接失败: " . $mysqli->connect_error);
}

$mysqli->set_charset("utf8mb4");

// 初始化变量
$error_msg = "";
$success_msg = "";
$input_username = "";
$input_email = "";
$input_password = "";
$input_confirm_password = "";

// 处理注册表单提交
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 获取并清理用户输入
    $input_username = trim($_POST["username"]);
    $input_email = trim($_POST["email"]);
    $input_password = trim($_POST["password"]);
    $input_confirm_password = trim($_POST["confirm_password"]);

    // 基本输入验证
    if (empty($input_username) || empty($input_email) || empty($input_password) || empty($input_confirm_password)) {
        $error_msg = "请输入所有字段";
    } elseif (strlen($input_username) < 3) {
        $error_msg = "用户名至少需要3个字符";
    } elseif (!filter_var($input_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "请输入有效的邮箱地址";
    } elseif (strlen($input_password) < 6) {
        $error_msg = "密码至少需要6个字符";
    } elseif ($input_password !== $input_confirm_password) {
        $error_msg = "密码不匹配，请重新输入";
    } else {
        // 检查用户名和邮箱是否已存在
        $sql = "SELECT userID FROM user WHERE userName = ? OR userEmail = ?";
        $stmt = $mysqli->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("ss", $input_username, $input_email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // 需要检查是用户名还是邮箱已存在
                $sql_check = "SELECT userID FROM user WHERE userName = ?";
                $stmt_check = $mysqli->prepare($sql_check);
                $stmt_check->bind_param("s", $input_username);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                
                if ($result_check->num_rows > 0) {
                    $error_msg = "用户名已存在，请尝试其他用户名";
                } else {
                    $error_msg = "邮箱已被注册，请使用其他邮箱";
                }
                $stmt_check->close();
            } else {
                // 密码安全哈希处理
                $hashed_password = password_hash($input_password, PASSWORD_DEFAULT);

                // 插入新用户
                $insert_sql = "INSERT INTO user (userName, userEmail, userPassword) VALUES (?, ?, ?)";
                $insert_stmt = $mysqli->prepare($insert_sql);

                if ($insert_stmt) {
                    $insert_stmt->bind_param("sss", $input_username, $input_email, $hashed_password);
                    if ($insert_stmt->execute()) {
                        $success_msg = "注册成功！请登录您的账户";
                        // 清空表单字段
                        $input_username = "";
                        $input_email = "";
                        $input_password = "";
                        $input_confirm_password = "";
                        sleep(1);
                        header('Location: login.php');
                        exit; // 确保跳转后不再执行后面的代码
                    } else {
                        $error_msg = "注册失败: " . $insert_stmt->error;
                    }
                    $insert_stmt->close();
                } else {
                    $error_msg = "数据库查询错误: " . $mysqli->error;
                }
            }
            $stmt->close();
        } else {
            $error_msg = "数据库查询错误: " . $mysqli->error;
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
    <title>KUN闻新用户注册</title>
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

        .register-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            padding: 40px;
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .register-header h2 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .register-header p {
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

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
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

        .success-message {
            background-color: #e6f7e6;
            color: #2e7d32;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            border-left: 4px solid #2e7d32;
        }

        .register-button {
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

        .register-button:hover {
            transform: translateY(-2px);
        }

        .register-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .register-footer a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .register-footer a:hover {
            text-decoration: underline;
            color: #4a6fa5;
        }

        .password-hint {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
            text-align: left;
        }
    </style>
</head>

<body>
    <div class="register-container">
        <img class="pic" src="R-C.jpg">
        <div class="register-header">
            <h2>KUN闻系统注册</h2>
            <p>创建您的新账户</p>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="success-message">
                <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="username">用户名:</label>
                <input type="text" id="username" name="username"
                    value="<?php echo htmlspecialchars($input_username); ?>" required autofocus>
                <div class="password-hint">至少3个字符</div>
            </div>

            <div class="form-group">
                <label for="email">邮箱:</label>
                <input type="email" id="email" name="email"
                    value="<?php echo htmlspecialchars($input_email); ?>" required>
                <div class="password-hint">请输入有效的邮箱地址</div>
            </div>

            <div class="form-group">
                <label for="password">密码:</label>
                <input type="password" id="password" name="password" required>
                <div class="password-hint">至少6个字符</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">确认密码:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="register-button">注册</button>
        </form>

        <div class="register-footer">
            <p>已有账号？ <a href="login.php">立即登录</a></p>
        </div>
    </div>
</body>

</html>