<?php
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/RestaurantTable.php';
require_once __DIR__ . '/../models/User.php';

class DashboardController {
    private $orderModel;
    private $paymentModel;
    private $reservationModel;
    private $tableModel;
    private $userModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->paymentModel = new Payment();
        $this->reservationModel = new Reservation();
        $this->tableModel = new RestaurantTable();
        $this->userModel = new User();
    }

    public function getAdminDashboardData() {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m');

        // Today's stats
        $todayOrders = $this->orderModel->getAll(['date' => $today]);
        $todayPayments = $this->paymentModel->getTotalPayments($today, $today);
        $todayReservations = $this->reservationModel->getAll(['date' => $today]);

        // Monthly stats
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $monthlyPayments = $this->paymentModel->getTotalPayments($monthStart, $monthEnd);

        // Recent activity
        $recentOrders = $this->orderModel->getRecentOrders(5);
        $recentPayments = $this->paymentModel->getRecentPayments(5);
        $upcomingReservations = $this->reservationModel->getUpcomingReservations(5);

        // Table stats
        $tableStats = $this->tableModel->getTableStats();

        return [
            'today' => [
                'orders_count' => count($todayOrders),
                'revenue' => $todayPayments['total_payments'] ?? 0,
                'reservations_count' => count($todayReservations)
            ],
            'monthly' => [
                'revenue' => $monthlyPayments['total_payments'] ?? 0,
                'transactions' => $monthlyPayments['total_transactions'] ?? 0
            ],
            'recent_orders' => $recentOrders,
            'recent_payments' => $recentPayments,
            'upcoming_reservations' => $upcomingReservations,
            'table_stats' => $tableStats
        ];
    }

    public function getStaffDashboardData() {
        $today = date('Y-m-d');

        // Today's orders and reservations
        $todayOrders = $this->orderModel->getAll(['date' => $today]);
        $pendingOrders = array_filter($todayOrders, function($order) {
            return $order['status'] === 'pending';
        });

        $todayReservations = $this->reservationModel->getAll(['date' => $today]);
        $pendingReservations = array_filter($todayReservations, function($reservation) {
            return $reservation['status'] === 'pending';
        });

        // Recent activity
        $recentOrders = $this->orderModel->getRecentOrders(10);

        return [
            'today_orders' => count($todayOrders),
            'pending_orders' => count($pendingOrders),
            'today_reservations' => count($todayReservations),
            'pending_reservations' => count($pendingReservations),
            'recent_orders' => $recentOrders
        ];
    }

    public function getCustomerStats() {
        $customerId = $_SESSION['user_id'];

        // Customer's orders and reservations
        $orders = $this->orderModel->getAll(['customer_id' => $customerId]);
        $reservations = $this->reservationModel->getAll(['customer_id' => $customerId]);

        // Calculate total spent
        $totalSpent = 0;
        foreach ($orders as $order) {
            if ($order['status'] === 'completed') {
                $totalSpent += $order['total_amount'];
            }
        }

        // Recent reservations (last 5)
        $recentReservations = array_slice(array_reverse($reservations), 0, 5);

        // Recent orders (last 5)
        $recentOrders = array_slice(array_reverse($orders), 0, 5);

        return [
            'reservations_count' => count($reservations),
            'orders_count' => count($orders),
            'total_spent' => $totalSpent,
            'recent_reservations' => $recentReservations,
            'recent_orders' => $recentOrders
        ];
    }

    public function getStaffStats() {
        $today = date('Y-m-d');

        // Today's orders
        $todayOrders = $this->orderModel->getAll(['date' => $today]);
        $todayRevenue = 0;
        foreach ($todayOrders as $order) {
            if ($order['status'] === 'completed') {
                $todayRevenue += $order['total_amount'];
            }
        }

        // Pending reservations
        $pendingReservations = $this->reservationModel->getAll(['status' => 'pending']);

        // Active tables (occupied)
        $tableStats = $this->tableModel->getTableStats();
        $activeTables = $tableStats['occupied_tables'] ?? 0;

        // Recent orders
        $recentOrders = $this->orderModel->getRecentOrders(5);

        // Today's reservations
        $todayReservations = $this->reservationModel->getAll(['date' => $today]);

        // Format today's reservations to include customer_name
        $formattedReservations = array_map(function($reservation) {
            return [
                'customer_name' => trim($reservation['first_name'] . ' ' . $reservation['last_name']),
                'reservation_time' => $reservation['reservation_time'],
                'party_size' => $reservation['party_size'],
                'status' => $reservation['status']
            ];
        }, $todayReservations);

        return [
            'today_orders' => count($todayOrders),
            'pending_reservations' => count($pendingReservations),
            'today_revenue' => $todayRevenue,
            'active_tables' => $activeTables,
            'recent_orders' => $recentOrders,
            'today_reservations' => $formattedReservations
        ];
    }

    public function getAdminStats() {
        // Total sales
        $allOrders = $this->orderModel->getAll();
        $totalSales = 0;
        foreach ($allOrders as $order) {
            if ($order['status'] === 'completed') {
                $totalSales += $order['total_amount'];
            }
        }

        // Total users
        $allUsers = $this->userModel->getAll();
        $activeUsers = count(array_filter($allUsers, fn($u) => $u['is_active'] == 1));

        // Active reservations
        $activeReservations = count($this->reservationModel->getAll(['status' => 'confirmed']));

        return [
            'total_sales' => $totalSales,
            'total_orders' => count($allOrders),
            'total_users' => count($allUsers),
            'active_users' => $activeUsers,
            'active_reservations' => $activeReservations
        ];
    }

    public function getSalesChartData($period = 'month') {
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime('-30 days'));

        if ($period === 'week') {
            $startDate = date('Y-m-d', strtotime('-7 days'));
        } elseif ($period === 'year') {
            $startDate = date('Y-m-d', strtotime('-365 days'));
        }

        $salesData = $this->orderModel->getSalesReport($startDate, $endDate);

        return [
            'labels' => array_column($salesData, 'date'),
            'data' => array_column($salesData, 'total_sales'),
            'orders' => array_column($salesData, 'total_orders')
        ];
    }

    public function getReservationChartData($period = 'month') {
        $endDate = date('Y-m-d');
        $startDate = date('Y-m-d', strtotime('-30 days'));

        if ($period === 'week') {
            $startDate = date('Y-m-d', strtotime('-7 days'));
        } elseif ($period === 'year') {
            $startDate = date('Y-m-d', strtotime('-365 days'));
        }

        // Get reservation counts by date
        $reservations = $this->reservationModel->getAll();
        $chartData = [];

        $currentDate = strtotime($startDate);
        $endDateTime = strtotime($endDate);

        while ($currentDate <= $endDateTime) {
            $dateStr = date('Y-m-d', $currentDate);
            $count = count(array_filter($reservations, function($res) use ($dateStr) {
                return $res['reservation_date'] === $dateStr && $res['status'] !== 'cancelled';
            }));

            $chartData[] = [
                'date' => $dateStr,
                'count' => $count
            ];

            $currentDate = strtotime('+1 day', $currentDate);
        }

        return [
            'labels' => array_column($chartData, 'date'),
            'data' => array_column($chartData, 'count')
        ];
    }

    public function getSystemStats() {
        // User counts by role
        $allUsers = $this->userModel->getAll();
        $userStats = [
            'total' => count($allUsers),
            'customers' => count(array_filter($allUsers, fn($u) => $u['role'] === 'customer')),
            'staff' => count(array_filter($allUsers, fn($u) => $u['role'] === 'staff')),
            'admins' => count(array_filter($allUsers, fn($u) => $u['role'] === 'admin'))
        ];

        // Order stats
        $allOrders = $this->orderModel->getAll();
        $orderStats = [
            'total' => count($allOrders),
            'completed' => count(array_filter($allOrders, fn($o) => $o['status'] === 'completed')),
            'pending' => count(array_filter($allOrders, fn($o) => $o['status'] === 'pending')),
            'cancelled' => count(array_filter($allOrders, fn($o) => $o['status'] === 'cancelled'))
        ];

        // Reservation stats
        $allReservations = $this->reservationModel->getAll();
        $reservationStats = [
            'total' => count($allReservations),
            'confirmed' => count(array_filter($allReservations, fn($r) => $r['status'] === 'confirmed')),
            'pending' => count(array_filter($allReservations, fn($r) => $r['status'] === 'pending')),
            'completed' => count(array_filter($allReservations, fn($r) => $r['status'] === 'completed'))
        ];

        return [
            'users' => $userStats,
            'orders' => $orderStats,
            'reservations' => $reservationStats
        ];
    }
}
?>
