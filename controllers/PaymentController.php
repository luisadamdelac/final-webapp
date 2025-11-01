<?php
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../helpers/functions.php';

class PaymentController {
    private $paymentModel;
    private $orderModel;

    public function __construct() {
        $this->paymentModel = new Payment();
        $this->orderModel = new Order();
    }

    public function processPayment($data) {
        // Validate input
        if (empty($data['order_id']) || empty($data['amount']) || empty($data['payment_method'])) {
            return ['success' => false, 'message' => 'Order ID, amount, and payment method are required'];
        }

        // Validate order exists
        $order = $this->orderModel->getById($data['order_id']);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        // Check if order is already completed
        if ($order['status'] === 'completed') {
            return ['success' => false, 'message' => 'Order is already completed'];
        }

        // Validate payment method
        $validMethods = ['cash', 'card', 'gcash', 'maya'];
        if (!in_array($data['payment_method'], $validMethods)) {
            return ['success' => false, 'message' => 'Invalid payment method'];
        }

        // Validate amount
        if ($data['amount'] <= 0) {
            return ['success' => false, 'message' => 'Payment amount must be greater than 0'];
        }

        // Check if payment amount matches order total
        if (abs($data['amount'] - $order['total_amount']) > 0.01) {
            return ['success' => false, 'message' => 'Payment amount does not match order total'];
        }

        // Process payment
        $paymentData = [
            'order_id' => $data['order_id'],
            'staff_id' => $data['staff_id'] ?? null,
            'payment_method' => $data['payment_method'],
            'amount' => $data['amount']
        ];

        $paymentId = $this->paymentModel->create($paymentData);
        if ($paymentId) {
            // Mark order as completed
            $this->orderModel->updateStatus($data['order_id'], 'completed');
            return [
                'success' => true,
                'message' => 'Payment processed successfully',
                'payment_id' => $paymentId
            ];
        }

        return ['success' => false, 'message' => 'Failed to process payment'];
    }

    public function getPayments($filters = []) {
        return $this->paymentModel->getAll($filters);
    }

    public function getPayment($id) {
        return $this->paymentModel->getById($id);
    }

    public function getOrderPayments($orderId) {
        return $this->paymentModel->getByOrderId($orderId);
    }

    public function updatePayment($id, $data) {
        if ($this->paymentModel->update($id, $data)) {
            return ['success' => true, 'message' => 'Payment updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update payment'];
    }

    public function deletePayment($id) {
        // Get payment details first
        $payment = $this->paymentModel->getById($id);
        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        // Delete payment
        if ($this->paymentModel->delete($id)) {
            // Check if order has any remaining payments
            $remainingPayments = $this->paymentModel->getByOrderId($payment['order_id']);
            if (empty($remainingPayments)) {
                // If no payments left, mark order as pending
                $this->orderModel->updateStatus($payment['order_id'], 'pending');
            }
            return ['success' => true, 'message' => 'Payment deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete payment'];
    }

    public function getPaymentSummary($startDate, $endDate) {
        return $this->paymentModel->getPaymentSummary($startDate, $endDate);
    }

    public function getTotalPayments($startDate, $endDate) {
        return $this->paymentModel->getTotalPayments($startDate, $endDate);
    }

    public function getRecentPayments($limit = 10) {
        return $this->paymentModel->getRecentPayments($limit);
    }

    public function refundPayment($paymentId, $refundAmount = null) {
        $payment = $this->paymentModel->getById($paymentId);
        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        $refundAmount = $refundAmount ?? $payment['amount'];

        if ($refundAmount > $payment['amount']) {
            return ['success' => false, 'message' => 'Refund amount cannot exceed payment amount'];
        }

        // Create negative payment for refund
        $refundData = [
            'order_id' => $payment['order_id'],
            'staff_id' => $payment['staff_id'],
            'payment_method' => $payment['payment_method'],
            'amount' => -$refundAmount
        ];

        $refundId = $this->paymentModel->create($refundData);
        if ($refundId) {
            // If full refund, mark order as cancelled
            if ($refundAmount == $payment['amount']) {
                $this->orderModel->updateStatus($payment['order_id'], 'cancelled');
            }
            return [
                'success' => true,
                'message' => 'Refund processed successfully',
                'refund_id' => $refundId
            ];
        }

        return ['success' => false, 'message' => 'Failed to process refund'];
    }
}
?>
