<?php
/**
 * Invoice Model
 */
class Invoice {
    public $id;
    public $companyId;
    public $subscriptionId;
    public $invoiceNumber;
    public $amount;
    public $gstAmount;
    public $totalAmount;
    public $status;
    public $dueDate;
    public $createdAt;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->companyId = $data['company_id'] ?? null;
        $this->subscriptionId = $data['subscription_id'] ?? null;
        $this->invoiceNumber = $data['invoice_number'] ?? '';
        $this->amount = $data['amount'] ?? 0.00;
        $this->gstAmount = $data['gst_amount'] ?? 0.00;
        $this->totalAmount = $data['total_amount'] ?? 0.00;
        $this->status = $data['status'] ?? 'unpaid';
        $this->dueDate = $data['due_date'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'company_id' => $this->companyId,
            'invoice_number' => $this->invoiceNumber,
            'total_amount' => $this->totalAmount,
            'status' => $this->status,
            'due_date' => $this->dueDate
        ];
    }
}
