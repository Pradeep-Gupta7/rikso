<?php
/**
 * Billing Repository
 */

require_once __DIR__ . '/../models/Invoice.php';

class BillingRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findInvoiceById($id) {
        $stmt = $this->db->prepare("SELECT * FROM `invoices` WHERE `id` = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Invoice($row) : null;
    }

    public function getPendingPaymentsTotal() {
        $stmt = $this->db->query("SELECT SUM(`total_amount`) AS total FROM `invoices` WHERE `status` = 'unpaid'");
        $row = $stmt->fetch();
        return $row ? (float)$row['total'] : 0.00;
    }

    public function getRevenueTotal() {
        $stmt = $this->db->query("SELECT SUM(`amount`) AS total FROM `payments` WHERE `status` = 'completed'");
        $row = $stmt->fetch();
        return $row ? (float)$row['total'] : 0.00;
    }

    public function createInvoice(Invoice $invoice) {
        $stmt = $this->db->prepare("
            INSERT INTO `invoices` (`company_id`, `subscription_id`, `invoice_number`, `amount`, `gst_amount`, `total_amount`, `status`, `due_date`)
            VALUES (:company_id, :subscription_id, :invoice_number, :amount, :gst_amount, :total_amount, :status, :due_date)
        ");
        $stmt->execute([
            'company_id' => $invoice->companyId,
            'subscription_id' => $invoice->subscriptionId,
            'invoice_number' => $invoice->invoiceNumber,
            'amount' => $invoice->amount,
            'gst_amount' => $invoice->gstAmount,
            'total_amount' => $invoice->totalAmount,
            'status' => $invoice->status,
            'due_date' => $invoice->dueDate
        ]);
        $invoice->id = $this->db->lastInsertId();
        return $invoice;
    }
}
