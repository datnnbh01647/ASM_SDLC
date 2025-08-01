<?php
$page_title = "Chi tiết khách sạn";
require_once 'header.php';

$hotel_id = $_GET['id'] ?? 0;
$hotel = getHotelById($hotel_id);

if (!$hotel) {
    redirect('index.php');
}

$rooms = getRoomsByHotel($hotel_id);

$error = '';
$success = '';

// Xử lý thêm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $room_id = $_POST['room_id'] ?? 0;
    $checkin = $_POST['checkin'] ?? '';
    $checkout = $_POST['checkout'] ?? '';
    $guests = $_POST['guests'] ?? 1;
    
    if (empty($checkin) || empty($checkout)) {
        $error = 'Vui lòng chọn ngày nhận và trả phòng';
    } elseif (strtotime($checkin) >= strtotime($checkout)) {
        $error = 'Ngày trả phòng phải sau ngày nhận phòng';
    } elseif (strtotime($checkin) < strtotime('today')) {
        $error = 'Ngày nhận phòng không thể là ngày trong quá khứ';
    } else {
        addToCart($hotel_id, $room_id, $checkin, $checkout, $guests);
        $success = 'Đã thêm vào giỏ hàng thành công!';
    }
}
?>

<div class="container mt-5 pt-5">
    <!-- Hotel Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($hotel['name']); ?></li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="mb-2"><?php echo htmlspecialchars($hotel['name']); ?></h1>
            <p class="text-muted mb-3">
                <i class="fas fa-map-marker-alt me-2"></i>
                <?php echo htmlspecialchars($hotel['location']); ?>
            </p>
            <div class="hotel-rating mb-3">
                <?php 
                $rating = round($hotel['avg_rating'] ?? 0, 1);
                for ($i = 1; $i <= 5; $i++): 
                ?>
                    <i class="fas fa-star <?php echo $i <= $rating ? 'text-warning' : 'text-muted'; ?>"></i>
                <?php endfor; ?>
                <span class="ms-2"><?php echo $rating; ?>/5 (<?php echo $hotel['review_count']; ?> đánh giá)</span>
            </div>
        </div>
        <div class="col-md-4 text-md-end">
            <div class="hotel-actions">
                <button class="btn btn-outline-danger me-2">
                    <i class="fas fa-heart"></i> Yêu thích
                </button>
                <button class="btn btn-outline-primary">
                    <i class="fas fa-share"></i> Chia sẻ
                </button>
            </div>
        </div>
    </div>
    
    <!-- Hotel Image -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="hotel-gallery">
                <img src="<?php echo $hotel['image'] ?: 'https://images.pexels.com/photos/164595/pexels-photo-164595.jpeg?auto=compress&cs=tinysrgb&w=800'; ?>" 
                     alt="<?php echo htmlspecialchars($hotel['name']); ?>" 
                     class="img-fluid rounded shadow">
            </div>
        </div>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <a href="cart.php" class="btn btn-sm btn-success ms-3">Xem giỏ hàng</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Hotel Info -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="card-title">Giới thiệu</h4>
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($hotel['description'])); ?></p>
                </div>
            </div>
            
            <!-- Available Rooms -->
            <div class="card">
                <div class="card-header">
                    <h4>Phòng có sẵn</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($rooms)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bed fa-3x text-muted mb-3"></i>
                            <h5>Hiện tại không có phòng nào</h5>
                            <p class="text-muted">Vui lòng quay lại sau</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($rooms as $room): ?>
                            <div class="room-item border rounded p-3 mb-3">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5 class="mb-2"><?php echo htmlspecialchars($room['type_name']); ?></h5>
                                        <p class="text-muted mb-2"><?php echo htmlspecialchars($room['type_description']); ?></p>
                                        <div class="room-features">
                                            <span class="badge bg-light text-dark me-2">
                                                <i class="fas fa-users me-1"></i>Max 2 người
                                            </span>
                                            <span class="badge bg-light text-dark me-2">
                                                <i class="fas fa-wifi me-1"></i>WiFi miễn phí
                                            </span>
                                            <span class="badge bg-light text-dark">
                                                <i class="fas fa-snowflake me-1"></i>Điều hòa
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-center">
                                        <div class="price-info">
                                            <div class="price-amount text-primary h4 mb-0">
                                                <?php echo formatPrice($room['price']); ?>
                                            </div>
                                            <small class="text-muted">/đêm</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <button class="btn btn-primary w-100 book-room-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#bookingModal"
                                                data-room-id="<?php echo $room['id']; ?>"
                                                data-room-name="<?php echo htmlspecialchars($room['type_name']); ?>"
                                                data-room-price="<?php echo $room['price']; ?>">
                                            <i class="fas fa-calendar-plus me-2"></i>Đặt phòng
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Booking Sidebar -->
        <div class="col-lg-4">
            <div class="card sticky-top">
                <div class="card-header">
                    <h5>Thông tin khách sạn</h5>
                </div>
                <div class="card-body">
                    <div class="info-item mb-3">
                        <i class="fas fa-phone text-primary me-2"></i>
                        <strong>Hotline:</strong> 0362935169
                    </div>
                    <div class="info-item mb-3">
                        <i class="fas fa-envelope text-primary me-2"></i>
                        <strong>Email:</strong> datnhu901@hotel.com
                    </div>
                    <div class="info-item mb-3">
                        <i class="fas fa-clock text-primary me-2"></i>
                        <strong>Check-in:</strong> 14:00<br>
                        <strong>Check-out:</strong> 12:00
                    </div>
                    
                    <hr>
                    
                    <h6>Tiện nghi</h6>
                    <div class="amenities">
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-wifi me-1"></i>WiFi miễn phí
                        </span>
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-car me-1"></i>Chỗ đậu xe
                        </span>
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-swimming-pool me-1"></i>Hồ bơi
                        </span>
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-dumbbell me-1"></i>Phòng gym
                        </span>
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-utensils me-1"></i>Nhà hàng
                        </span>
                        <span class="badge bg-light text-dark me-2 mb-2">
                            <i class="fas fa-concierge-bell me-1"></i>Dịch vụ phòng
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Đặt phòng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="room_id" id="modal-room-id">
                    
                    <div class="mb-3">
                        <label class="form-label">Loại phòng</label>
                        <input type="text" class="form-control" id="modal-room-name" readonly>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="checkin" class="form-label">Ngày nhận phòng</label>
                            <input type="date" class="form-control" name="checkin" id="checkin" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="checkout" class="form-label">Ngày trả phòng</label>
                            <input type="date" class="form-control" name="checkout" id="checkout" 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="guests" class="form-label">Số khách</label>
                        <select class="form-select" name="guests" id="guests" required>
                            <option value="1">1 người</option>
                            <option value="2">2 người</option>
                            <option value="3">3 người</option>
                            <option value="4">4 người</option>
                        </select>
                    </div>
                    
                    <div class="pricing-summary">
                        <div class="d-flex justify-content-between">
                            <span>Giá phòng/đêm:</span>
                            <strong id="room-price"></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Số đêm:</span>
                            <strong id="total-nights">-</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <span>Tổng tiền:</span>
                            <h5 class="text-primary mb-0" id="total-amount">-</h5>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="add_to_cart" class="btn btn-primary">
                        <i class="fas fa-cart-plus me-2"></i>Thêm vào giỏ hàng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var bookingModal = document.getElementById('bookingModal');
    if (bookingModal) {
        bookingModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var roomId = button.getAttribute('data-room-id');
            var roomName = button.getAttribute('data-room-name');
            var roomPrice = button.getAttribute('data-room-price');
            document.getElementById('modal-room-id').value = roomId;
            document.getElementById('modal-room-name').value = roomName;
            document.getElementById('room-price').innerText = roomPrice;
        });
    }
});
</script>