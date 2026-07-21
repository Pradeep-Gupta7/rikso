<?php
/**
 * Company Model
 */
class Company {
    public $id;
    public $userId;
    public $companyName;
    public $website;
    public $companySize;
    public $industry;
    public $isVerified;
    public $credits;
    public $resume_credits;
    public $job_credits;
    public $unlock_credits;
    public $seats_purchased;
    public $address;
    public $email;
    public $phone;
    public $location;
    public $companyDescription;
    public $recruiterDescription;
    public $logoPath;
    public $gstNo;
    public $gstCertificatePath;
    public $assignedManagerId;
    public $assignedRecruiterId;
    public $status;
    public $paymentType;
    public $payoutRate;
    public $paymentCycle;
    public $createdAt;
    public $updatedAt;

    // Join fields (optional, populated via repository)
    public $managerName;
    public $recruiterName;
    public $activeJobsCount;
    public $closedJobsCount;
    public $onHoldJobsCount;
    public $totalJobsCount;
    public $applicationsCount;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->userId = $data['user_id'] ?? null;
        $this->companyName = $data['company_name'] ?? '';
        $this->website = $data['website'] ?? null;
        $this->companySize = $data['company_size'] ?? null;
        $this->industry = $data['industry'] ?? null;
        $this->isVerified = $data['is_verified'] ?? 0;
        $this->credits = $data['credits'] ?? 0;
        $this->resume_credits = $data['resume_credits'] ?? 0;
        $this->job_credits = $data['job_credits'] ?? 0;
        $this->unlock_credits = $data['unlock_credits'] ?? 0;
        $this->seats_purchased = $data['seats_purchased'] ?? 1;
        $this->address = $data['address'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->location = $data['location'] ?? null;
        $this->companyDescription = $data['company_description'] ?? null;
        $this->recruiterDescription = $data['recruiter_description'] ?? null;
        $this->logoPath = $data['logo_path'] ?? null;
        $this->gstNo = $data['gst_no'] ?? null;
        $this->gstCertificatePath = $data['gst_certificate_path'] ?? null;
        $this->assignedManagerId = $data['assigned_manager_id'] ?? null;
        $this->assignedRecruiterId = $data['assigned_recruiter_id'] ?? null;
        $this->status = $data['status'] ?? 'Inactive';
        $this->paymentType = $data['payment_type'] ?? 'Percentage';
        $this->payoutRate = isset($data['payout_rate']) ? (float)$data['payout_rate'] : 0.00;
        $this->paymentCycle = $data['payment_cycle'] ?? '30 Days';
        $this->createdAt = $data['created_at'] ?? null;
        $this->updatedAt = $data['updated_at'] ?? null;

        // Populate join fields if present
        $this->managerName = $data['manager_name'] ?? null;
        $this->recruiterName = $data['recruiter_name'] ?? null;
        $this->activeJobsCount = isset($data['active_jobs_count']) ? (int)$data['active_jobs_count'] : 0;
        $this->closedJobsCount = isset($data['closed_jobs_count']) ? (int)$data['closed_jobs_count'] : 0;
        $this->onHoldJobsCount = isset($data['on_hold_jobs_count']) ? (int)$data['on_hold_jobs_count'] : 0;
        $this->totalJobsCount = isset($data['total_jobs_count']) ? (int)$data['total_jobs_count'] : 0;
        $this->applicationsCount = isset($data['applications_count']) ? (int)$data['applications_count'] : 0;
    }

    public function toArray() {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'company_name' => $this->companyName,
            'website' => $this->website,
            'company_size' => $this->companySize,
            'industry' => $this->industry,
            'is_verified' => $this->isVerified,
            'credits' => $this->credits,
            'resume_credits' => $this->resume_credits,
            'job_credits' => $this->job_credits,
            'unlock_credits' => $this->unlock_credits,
            'seats_purchased' => $this->seats_purchased,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phone,
            'location' => $this->location,
            'company_description' => $this->companyDescription,
            'recruiter_description' => $this->recruiterDescription,
            'logo_path' => $this->logoPath,
            'gst_no' => $this->gstNo,
            'gst_certificate_path' => $this->gstCertificatePath,
            'assigned_manager_id' => $this->assignedManagerId,
            'assigned_recruiter_id' => $this->assignedRecruiterId,
            'status' => $this->status,
            'payment_type' => $this->paymentType,
            'payout_rate' => $this->payoutRate,
            'payment_cycle' => $this->paymentCycle,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }
}

