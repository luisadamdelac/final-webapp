<?php
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/MenuItem.php';

class ReportController {
    private $orderModel;
    private $paymentModel;
    private $reservationModel;
    private $menuItemModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->paymentModel = new Payment();
        $this->reservationModel = new Reservation();
        $this->menuItemModel = new MenuItem();
    }

    public function getSalesReport($startDate, $endDate, $groupBy = 'day') {
        $salesData = $this->orderModel->getSalesReport($startDate, $endDate);

        if ($groupBy === 'month') {
            $groupedData = [];
            foreach ($salesData as $row) {
                $month = date('Y-m', strtotime($row['date']));
                if (!isset($groupedData[$month])) {
                    $groupedData[$month] = [
                        'period' => $month,
                        'total_orders' => 0,
                        'total_sales' => 0,
                        'avg_order_value' => 0
                    ];
                }
                $groupedData[$month]['total_orders'] += $row['total_orders'];
                $groupedData[$month]['total_sales'] += $row['total_sales'];
            }

            // Calculate averages
            foreach ($groupedData as &$data) {
                $data['avg_order_value'] = $data['total_orders'] > 0 ?
                    $data['total_sales'] / $data['total_orders'] : 0;
            }

            $salesData = array_values($groupedData);
        }

        return [
            'data' => $salesData,
            'summary' => $this->calculateSalesSummary($salesData)
        ];
    }

    public function getReservationReport($startDate, $endDate, $groupBy = 'day') {
        $reservations = $this->reservationModel->getAll();

        $filteredReservations = array_filter($reservations, function($res) use ($startDate, $endDate) {
            return $res['reservation_date'] >= $startDate && $res['reservation_date'] <= $endDate;
        });

        $reportData = [];
        $currentDate = strtotime($startDate);
        $endDateTime = strtotime($endDate);

        while ($currentDate <= $endDateTime) {
            $dateStr = date('Y-m-d', $currentDate);
            $dayReservations = array_filter($filteredReservations, function($res) use ($dateStr) {
                return $res['reservation_date'] === $dateStr;
            });

            $statusCounts = [
                'total' => count($dayReservations),
                'pending' => count(array_filter($dayReservations, fn($r) => $r['status'] === 'pending')),
                'confirmed' => count(array_filter($dayReservations, fn($r) => $r['status'] === 'confirmed')),
                'completed' => count(array_filter($dayReservations, fn($r) => $r['status'] === 'completed')),
                'cancelled' => count(array_filter($dayReservations, fn($r) => $r['status'] === 'cancelled'))
            ];

            $reportData[] = array_merge(['date' => $dateStr], $statusCounts);

            if ($groupBy === 'month') {
                $currentDate = strtotime('+1 month', $currentDate);
            } else {
                $currentDate = strtotime('+1 day', $currentDate);
            }
        }

        return [
            'data' => $reportData,
            'summary' => $this->calculateReservationSummary($reportData)
        ];
    }

    public function getPaymentReport($startDate, $endDate) {
        $paymentSummary = $this->paymentModel->getPaymentSummary($startDate, $endDate);
        $totalPayments = $this->paymentModel->getTotalPayments($startDate, $endDate);

        return [
            'payment_methods' => $paymentSummary,
            'total' => $totalPayments
        ];
    }

    public function getMenuItemReport($startDate, $endDate) {
        // Get all orders in date range
        $orders = $this->orderModel->getAll();
        $filteredOrders = array_filter($orders, function($order) use ($startDate, $endDate) {
            $orderDate = date('Y-m-d', strtotime($order['created_at']));
            return $orderDate >= $startDate && $orderDate <= $endDate && $order['status'] === 'completed';
        });

        $itemStats = [];

        foreach ($filteredOrders as $order) {
            $orderItems = $this->orderModel->getOrderItems($order['order_id']);

            foreach ($orderItems as $item) {
                $itemId = $item['item_id'];
                if (!isset($itemStats[$itemId])) {
                    $menuItem = $this->menuItemModel->getById($itemId);
                    $itemStats[$itemId] = [
                        'item_id' => $itemId,
                        'item_name' => $menuItem['item_name'],
                        'category' => $menuItem['category_name'] ?? 'Unknown',
                        'quantity_sold' => 0,
                        'revenue' => 0
                    ];
                }

                $itemStats[$itemId]['quantity_sold'] += $item['quantity'];
                $itemStats[$itemId]['revenue'] += $item['quantity'] * $item['unit_price'];
            }
        }

        // Sort by revenue descending
        usort($itemStats, function($a, $b) {
            return $b['revenue'] <=> $a['revenue'];
        });

        return array_values($itemStats);
    }

    public function getStaffPerformanceReport($startDate, $endDate) {
        $orders = $this->orderModel->getAll();
        $payments = $this->paymentModel->getAll();

        $filteredOrders = array_filter($orders, function($order) use ($startDate, $endDate) {
            $orderDate = date('Y-m-d', strtotime($order['created_at']));
            return $orderDate >= $startDate && $orderDate <= $endDate;
        });

        $staffStats = [];

        foreach ($filteredOrders as $order) {
            $staffId = $order['staff_id'];
            if (!$staffId) continue;

            if (!isset($staffStats[$staffId])) {
                $staffStats[$staffId] = [
                    'staff_id' => $staffId,
                    'staff_name' => $order['staff_first_name'] . ' ' . $order['staff_last_name'],
                    'orders_processed' => 0,
                    'total_sales' => 0
                ];
            }

            $staffStats[$staffId]['orders_processed']++;
            $staffStats[$staffId]['total_sales'] += $order['total_amount'];
        }

        // Add payment processing stats
        foreach ($payments as $payment) {
            $staffId = $payment['staff_id'];
            if (!$staffId || !isset($staffStats[$staffId])) continue;

            if (!isset($staffStats[$staffId]['payments_processed'])) {
                $staffStats[$staffId]['payments_processed'] = 0;
            }
            $staffStats[$staffId]['payments_processed']++;
        }

        // Sort by total sales descending
        usort($staffStats, function($a, $b) {
            return $b['total_sales'] <=> $a['total_sales'];
        });

        return array_values($staffStats);
    }

    public function getTableUtilizationReport($startDate, $endDate) {
        $reservations = $this->reservationModel->getAll();
        $tables = (new RestaurantTable())->getAll();

        $filteredReservations = array_filter($reservations, function($res) use ($startDate, $endDate) {
            return $res['reservation_date'] >= $startDate && $res['reservation_date'] <= $endDate;
        });

        $tableStats = [];

        foreach ($tables as $table) {
            $tableId = $table['table_id'];
            $tableReservations = array_filter($filteredReservations, function($res) use ($tableId) {
                return $res['table_id'] == $tableId;
            });

            $totalReservations = count($tableReservations);
            $confirmedReservations = count(array_filter($tableReservations, fn($r) => $r['status'] === 'confirmed'));
            $completedReservations = count(array_filter($tableReservations, fn($r) => $r['status'] === 'completed'));

            $utilizationRate = $totalReservations > 0 ? ($completedReservations / $totalReservations) * 100 : 0;

            $tableStats[] = [
                'table_id' => $tableId,
                'table_number' => $table['table_number'],
                'capacity' => $table['capacity'],
                'total_reservations' => $totalReservations,
                'confirmed_reservations' => $confirmedReservations,
                'completed_reservations' => $completedReservations,
                'utilization_rate' => round($utilizationRate, 2)
            ];
        }

        // Sort by utilization rate descending
        usort($tableStats, function($a, $b) {
            return $b['utilization_rate'] <=> $a['utilization_rate'];
        });

        return $tableStats;
    }

    private function calculateSalesSummary($salesData) {
        $totalOrders = array_sum(array_column($salesData, 'total_orders'));
        $totalSales = array_sum(array_column($salesData, 'total_sales'));
        $avgOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        return [
            'total_orders' => $totalOrders,
            'total_sales' => $totalSales,
            'avg_order_value' => round($avgOrderValue, 2),
            'periods_with_sales' => count(array_filter($salesData, fn($d) => $d['total_sales'] > 0))
        ];
    }

    private function calculateReservationSummary($reservationData) {
        $totalReservations = array_sum(array_column($reservationData, 'total'));
        $confirmedReservations = array_sum(array_column($reservationData, 'confirmed'));
        $completedReservations = array_sum(array_column($reservationData, 'completed'));
        $cancelledReservations = array_sum(array_column($reservationData, 'cancelled'));

        $confirmationRate = $totalReservations > 0 ? ($confirmedReservations / $totalReservations) * 100 : 0;
        $completionRate = $totalReservations > 0 ? ($completedReservations / $totalReservations) * 100 : 0;

        return [
            'total_reservations' => $totalReservations,
            'confirmed_reservations' => $confirmedReservations,
            'completed_reservations' => $completedReservations,
            'cancelled_reservations' => $cancelledReservations,
            'confirmation_rate' => round($confirmationRate, 2),
            'completion_rate' => round($completionRate, 2)
        ];
    }
}
?>
