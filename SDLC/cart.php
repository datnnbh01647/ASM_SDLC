<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);
$page_title = "Giỏ hàng";
require_once 'header.php';

$error = '';
$success = '';
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Xử lý xóa item khỏi giỏ hàng
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    removeFromCart($_GET['remove']);
    $success = 'Đã xóa khỏi giỏ hàng';
}

// Xử lý đặt phòng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_rooms'])) {
    if (!isLoggedIn()) {
        redirect('login.php');
    }

    if (empty($_SESSION['cart'])) {
        $error = 'Giỏ hàng trống';
    } else {
        try {
            $pdo->beginTransaction();

           
            foreach ($_SESSION['cart'] as $item) {
                // Lấy thông tin phòng và giá
                $stmt = $pdo->prepare("SELECT r.*, rt.price, h.name as hotel_name 
                                      FROM rooms r 
                                      JOIN room_types rt ON r.room_type_id = rt.id 
                                      JOIN hotels h ON r.hotel_id = h.id 
                                      WHERE r.id = ?");
                $stmt->execute([$item['room_id']]);
                $room = $stmt->fetch();

                if ($room) {
                    // Tính số ngày và tổng tiền
                    $checkin = new DateTime($item['checkin']);
                    $checkout = new DateTime($item['checkout']);
                    $days = $checkout->diff($checkin)->days;
                    $total_amount = $room['price'] * $days;

                    // Trước khi execute insert
                   

                    // Tạo booking
                    $booking_code = uniqid('BK');
                    $stmt = $pdo->prepare("INSERT INTO bookings 
                        (booking_code, user_id, hotel_id, room_id, room_type_id, checkin_date, checkout_date, guests, total_amount, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                    $stmt->execute([
                        $booking_code,
                        $_SESSION['user_id'],
                        $item['hotel_id'],
                        $item['room_id'],
                        $room['room_type_id'],
                        $item['checkin'],
                        $item['checkout'],
                        $item['guests'],
                        $total_amount
                    ]);
                }
            }

            $pdo->commit();
            clearCart();

            $success = 'Đặt phòng thành công! Chúng tôi sẽ liên hệ với bạn sớm nhất.';
            echo "<script>setTimeout(() => window.location.href = 'profile.php', 3000);</script>";
        } catch (Exception $e) {
            $pdo->rollback();
            $error = 'Có lỗi xảy ra khi đặt phòng: ' . $e->getMessage();
            echo '<pre>LỖI: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . '</pre>';
        }
    }
}

// Lấy chi tiết các item trong giỏ hàng
$cart_items = [];
$total_cart = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $index => $item)
        foreach ($_SESSION['cart'] as $index => $item) {
            try {
                $stmt = $pdo->prepare("SELECT r.*, rt.name as room_type, rt.price, rt.description, h.name as hotel_name, h.location 
                                  FROM rooms r 
                                  JOIN room_types rt ON r.room_type_id = rt.id 
                                  JOIN hotels h ON r.hotel_id = h.id 
                                  WHERE r.id = ?");
                $stmt->execute([$item['room_id']]);
                $room = $stmt->fetch();

                if ($room) {
                    // Tính số ngày và tổng tiền
                    $checkin = new DateTime($item['checkin']);
                    $checkout = new DateTime($item['checkout']);
                    $days = $checkout->diff($checkin)->days;
                    $subtotal = $room['price'] * $days;

                    $cart_items[] = [
                        'index' => $index,
                        'room' => $room,
                        'checkin' => $item['checkin'],
                        'checkout' => $item['checkout'],
                        'guests' => $item['guests'],
                        'days' => $days,
                        'subtotal' => $subtotal
                    ];

                    $total_cart += $subtotal;
                }
            } catch (Exception $e) {
                // Skip invalid items
            }
        }
}
?>

<div class="container mt-5 pt-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-shopping-cart me-2"></i>Giỏ hàng</h2>
                <a href="index.php" class="btn btn-outline-primary">
                    <i class="fas fa-plus me-2"></i>Tiếp tục đặt phòng
                </a>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="row">
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-5x text-muted mb-4"></i>
                    <h3>Giỏ hàng trống</h3>
                    <p class="text-muted mb-4">Bạn chưa có phòng nào trong giỏ hàng</p>
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-search me-2"></i>Tìm phòng ngay
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5>Chi tiết đặt phòng (<?php echo count($cart_items); ?> phòng)</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item border rounded p-3 mb-3">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($item['room']['hotel_name']); ?></h6>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($item['room']['location']); ?>
                                        </p>
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <small class="text-muted">Loại phòng:</small><br>
                                                <strong><?php echo htmlspecialchars($item['room']['room_type']); ?></strong>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted">Số khách:</small><br>
                                                <strong><?php echo $item['guests']; ?> người</strong>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-sm-6">
                                                <small class="text-muted">Ngày nhận phòng:</small><br>
                                                <strong><?php echo date('d/m/Y', strtotime($item['checkin'])); ?></strong>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted">Ngày trả phòng:</small><br>
                                                <strong><?php echo date('d/m/Y', strtotime($item['checkout'])); ?></strong>
                                            </div>
                                        </div>
                                        <small class="text-info"><?php echo $item['days']; ?> đêm</small>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="price-info mb-2">
                                            <div><?php echo formatPrice($item['room']['price']); ?>/đêm</div>
                                            <strong class="text-primary"><?php echo formatPrice($item['subtotal']); ?></strong>
                                        </div>
                                        <a href="?remove=<?php echo $item['index']; ?>" class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Bạn có chắc muốn xóa?')">
                                            <i class="fas fa-trash"></i> Xóa
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sticky-top">
                    <div class="card-header">
                        <h5>Tổng kết đơn hàng</h5>
                    </div>
                    <div class="card-body">
                        <div class="summary-row">
                            <span>Số phòng:</span>
                            <strong><?php echo count($cart_items); ?> phòng</strong>
                        </div>
                        <div class="summary-row">
                            <span>Tổng tiền phòng:</span>
                            <strong><?php echo formatPrice($total_cart); ?></strong>
                        </div>
                        <hr>
                        <div class="summary-row total">
                            <span>Tổng thanh toán:</span>
                            <h4 class="text-primary mb-0"><?php echo formatPrice($total_cart); ?></h4>
                        </div>

                        <?php if (isLoggedIn()): ?>
                            <form method="POST" class="mt-3">
                                <button type="submit" name="book_rooms" class="btn btn-primary w-100 btn-lg">
                                    <i class="fas fa-credit-card me-2"></i>Đặt phòng ngay
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="mt-3">
                                <p class="text-muted text-center mb-3">Vui lòng đăng nhập để đặt phòng</p>
                                <a href="login.php" class="btn btn-primary w-100">
                                    <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập
                                </a>
                                <div class="text-center mt-2">
                                    <small>Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>