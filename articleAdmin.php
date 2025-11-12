<?php
session_start();

// 检查管理员是否已登录
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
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

// 获取当前管理员信息
$adminID = $_SESSION['admin_id'];
$adminQuery = "SELECT adminName FROM admin WHERE adminID = ?";
$stmt = $mysqli->prepare($adminQuery);
$stmt->bind_param("i", $adminID);
$stmt->execute();
$adminResult = $stmt->get_result();
$admin = $adminResult->fetch_assoc();
$stmt->close();

// 获取文章ID
if (!isset($_GET['newsID']) || !is_numeric($_GET['newsID'])) {
    header("Location: admin.php?error=invalid_article_id");
    exit();
}

$newsID = $_GET['newsID'];

// 获取文章详细内容
$articleQuery = "SELECT news.newsTitle, news.newsContent, category.categoryName, news.newsDate, user.userName 
                 FROM news 
                 JOIN category ON news.categoryID = category.categoryID
                 JOIN user ON news.userID = user.userID
                 WHERE news.newsID = ?";
$stmt = $mysqli->prepare($articleQuery);
$stmt->bind_param("i", $newsID);
$stmt->execute();
$articleResult = $stmt->get_result();
$article = $articleResult->fetch_assoc();

if (!$article) {
    die("文章不存在");
}

// 关闭数据库连接
$stmt->close();
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['newsTitle']); ?>--KUN闻详情(管理员)</title>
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
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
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

        .pic {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-text {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo-text1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--danger);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--danger);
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
            background: #c82333;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 50px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            min-width: 180px;
            z-index: 1000;
            overflow: hidden;
        }

        .dropdown-content a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.2s;
            border-bottom: 1px solid #f0f0f0;
        }

        .dropdown-content a:last-child {
            border-bottom: none;
        }

        .dropdown-content a:hover {
            background: var(--primary);
            color: white;
        }

        /* 文章详情样式 */
        .article-detail {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 25px;
        }

        .article-detail .article-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .article-detail .article-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .article-detail .article-meta {
            color: var(--gray);
            font-size: 1.1rem;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .article-detail .article-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .article-detail .article-content {
            font-size: 1.1rem;
            line-height: 1.7;
            color: #444;
            margin-bottom: 30px;
            white-space: pre-wrap;
            padding: 20px 0;
            border-left: 4px solid var(--primary);
            padding-left: 20px;
            background: #f8f9fa;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
        }

        .article-detail .author {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            color: var(--gray);
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .article-detail .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--secondary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .article-detail .author-name {
            font-weight: 600;
        }

        /* 返回按钮 */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .back-button:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .article-detail .article-title {
                font-size: 1.8rem;
            }

            .article-detail .article-meta {
                flex-direction: column;
                gap: 8px;
            }

            header {
                flex-direction: column;
                gap: 15px;
            }
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .article-actions {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--danger);
        }

        .article-actions h3 {
            margin-bottom: 15px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border: none;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .admin-badge {
            background: var(--danger);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
        }

        .article-actions {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--danger);
        }

        .article-actions h3 {
            margin-bottom: 10px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">
                <img class="pic" src="images/kun.jpg" alt="KUN闻logo">
                <div class="logo-text">KUN闻</div>
                <div class="logo-text1">管理员文章查看</div>
            </div>
            <div class="user-menu">
                <div class="user-avatar" id="userAvatar">
                    <?php echo strtoupper(substr($admin['adminName'], 0, 1)); ?>
                </div>
                <div class="user-info active">
                    <div class="user-name">
                        <?php echo htmlspecialchars($admin['adminName']); ?>
                        <span class="admin-badge">管理员</span>
                    </div>
                </div>
                <div class="dropdown-content" id="dropdownMenu">
                    <a href="admin.php"><i class="fas fa-tachometer-alt"></i>管理后台</a>
                    <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i>退出登录</a>
                </div>
            </div>
        </header>

        <div class="article-detail">
            <div class="article-header">
                <h1 class="article-title"><?php echo htmlspecialchars($article['newsTitle']); ?></h1>
                <div class="article-meta">
                    <span><i class="fas fa-folder"></i> <?php echo htmlspecialchars($article['categoryName']); ?></span>
                    <span><i class="fas fa-calendar-alt"></i> <?php
                    $date = new DateTime($article['newsDate']);
                    echo $date->format('Y-m-d H:i');
                    ?></span>
                    <span><i class="fas fa-user"></i> 作者: <?php echo htmlspecialchars($article['userName']); ?></span>
                </div>
            </div>
            <div class="article-content">
                <?php echo nl2br(htmlspecialchars($article['newsContent'])); ?>
            </div>

            <div class="author">
                <div class="author-avatar">
                    <?php echo strtoupper(substr($article['userName'], 0, 1)); ?>
                </div>
                <div>
                    <div class="author-name"><?php echo htmlspecialchars($article['userName']); ?></div>
                    <div>文章作者</div>
                </div>
            </div>

            <!-- 管理员操作区域 -->
            <div class="article-actions">
                <h3><i class="fas fa-cog"></i> 管理员操作</h3>
                <div class="action-buttons">
                    <a href="admin.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> 返回管理后台
                    </a>
                    <form method="POST" action="admin.php" style="display: inline;"
                        onsubmit="return confirm('确定要删除此文章吗？此操作不可撤销。');">
                        <input type="hidden" name="newsID" value="<?php echo $newsID; ?>">
                        <button type="submit" name="delete_article" class="back-button btn-danger">
                            <i class="fas fa-trash-alt"></i> 删除文章
                        </button>
                    </form>
                </div>
            </div>

            <script>
                // 下拉菜单功能
                document.getElementById('userAvatar').addEventListener('click', function (e) {
                    e.stopPropagation();
                    const dropdown = document.getElementById('dropdownMenu');
                    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
                });

                // 点击页面其他地方关闭下拉菜单
                document.addEventListener('click', function (event) {
                    const dropdown = document.getElementById('dropdownMenu');
                    const userAvatar = document.getElementById('userAvatar');
                    if (!userAvatar.contains(event.target) && !dropdown.contains(event.target)) {
                        dropdown.style.display = 'none';
                    }
                });

                // 删除文章确认
                document.querySelector('button[name="delete_article"]').addEventListener('click', function (e) {
                    if (!confirm('确定要删除这篇文章吗？此操作将删除文章及其所有评论，且不可恢复！')) {
                        e.preventDefault();
                    }
                });
            </script>
</body>

</html>