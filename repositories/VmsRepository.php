<?php
/**
 * VMS (Vendor Management System) Repository
 */

class VmsRepository {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Fetch VMS Dashboard Aggregated KPI Metrics
     */
    public function getDashboardStats() {
        $sql = "
            SELECT 
                (SELECT COUNT(*) FROM `vendors` WHERE `deleted_at` IS NULL) AS total_vendors,
                (SELECT COUNT(*) FROM `vendors` WHERE `status` = 'Approved' AND `deleted_at` IS NULL) AS approved_vendors,
                (SELECT COUNT(*) FROM `vendors` WHERE `status` = 'Approved' AND `deleted_at` IS NULL) AS active_vendors,
                (SELECT COUNT(*) FROM `vendor_job_assignments`) AS jobs_assigned,
                (SELECT COUNT(*) FROM `vendor_submissions`) AS submissions,
                (SELECT COUNT(*) FROM `vendor_submissions` WHERE `current_stage` = 'Interview Scheduled') AS interviews_generated,
                (SELECT COUNT(*) FROM `vendor_submissions` WHERE `current_stage` = 'Offered') AS offers_generated,
                (SELECT COUNT(*) FROM `vendor_submissions` WHERE `current_stage` = 'Joined') AS placements_made
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch VMS Vendor Performance Metrics for each vendor
     */
    public function getVendorPerformance() {
        $sql = "
            SELECT 
                v.id, 
                v.agency_name, 
                u.full_name AS contact_person, 
                v.status,
                COALESCE((SELECT COUNT(*) FROM vendor_job_assignments ja WHERE ja.vendor_id = v.id), 0) AS jobs_assigned,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id), 0) AS submissions,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Shortlisted'), 0) AS shortlisted,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Interview Scheduled'), 0) AS interviews,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Offered'), 0) AS offers,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Joined'), 0) AS placements,
                COALESCE((SELECT COUNT(*) FROM vendor_submissions s WHERE s.vendor_id = v.id AND s.current_stage = 'Rejected'), 0) AS rejections
            FROM vendors v
            JOIN users u ON v.user_id = u.id
            WHERE v.deleted_at IS NULL
            ORDER BY placements DESC, submissions DESC
        ";
        $stmt = $this->db->query($sql);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Post-process success and rejection rates
        foreach ($results as &$row) {
            $subs = (int)$row['submissions'];
            $row['success_rate'] = $subs > 0 ? round(((int)$row['placements'] / $subs) * 100, 1) : 0.0;
            $row['rejection_rate'] = $subs > 0 ? round(((int)$row['rejections'] / $subs) * 100, 1) : 0.0;
        }
        return $results;
    }

    /**
     * Get Vendors List
     */
    public function getVendorsList() {
        $sql = "
            SELECT v.*, u.full_name AS contact_person, u.email
            FROM vendors v
            JOIN users u ON v.user_id = u.id
            WHERE v.deleted_at IS NULL
            ORDER BY v.id DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get a single vendor profile by ID
     */
    public function getVendorById($id) {
        $sql = "
            SELECT v.*, u.full_name AS contact_person, u.email
            FROM vendors v
            JOIN users u ON v.user_id = u.id
            WHERE v.id = :id AND v.deleted_at IS NULL
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new vendor record
     */
    public function createVendor($agencyName, $contactPerson, $email, $mobile, $address, $gstNumber, $panNumber, $status = 'Pending', $extra = []) {
        // We link/create users row with role='vendor'
        $stmtUser = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmtUser->execute(['email' => $email]);
        $userId = $stmtUser->fetchColumn();

        if (!$userId) {
            $stmtInsertUser = $this->db->prepare("
                INSERT INTO users (full_name, email, password_hash, role) 
                VALUES (:full_name, :email, :password_hash, 'vendor')
            ");
            $stmtInsertUser->execute([
                'full_name' => $contactPerson,
                'email' => $email,
                'password_hash' => password_hash('WelcomeRiksoVms2026!', PASSWORD_BCRYPT)
            ]);
            $userId = $this->db->lastInsertId();
        }

        // Auto-generate vendor code
        $vendorCode = $extra['vendor_code'] ?? null;
        if (!$vendorCode) {
            $stmtMax = $this->db->query("SELECT COALESCE(MAX(id), 0) + 1 FROM vendors");
            $nextId = $stmtMax->fetchColumn();
            $vendorCode = 'VND-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
        }

        $sql = "
            INSERT INTO vendors (
                user_id, vendor_code, agency_name, contact_person, mobile, alternate_phone, address, 
                city, state, country, postal_code, gst_number, cin, pan_number, 
                vendor_category, service_categories, industries, locations_served, 
                team_size, years_of_experience, payment_terms, bank_details, upi, 
                website, status, rating, logo_path
            ) VALUES (
                :user_id, :vendor_code, :agency_name, :contact_person, :mobile, :alternate_phone, :address, 
                :city, :state, :country, :postal_code, :gst_number, :cin, :pan_number, 
                :vendor_category, :service_categories, :industries, :locations_served, 
                :team_size, :years_of_experience, :payment_terms, :bank_details, :upi, 
                :website, :status, 5.00, :logo_path
            )
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'vendor_code' => $vendorCode,
            'agency_name' => $agencyName,
            'contact_person' => $contactPerson,
            'mobile' => $mobile,
            'alternate_phone' => $extra['alternate_phone'] ?? null,
            'address' => $address,
            'city' => $extra['city'] ?? null,
            'state' => $extra['state'] ?? null,
            'country' => $extra['country'] ?? null,
            'postal_code' => $extra['postal_code'] ?? null,
            'gst_number' => $gstNumber,
            'cin' => $extra['cin'] ?? null,
            'pan_number' => $panNumber,
            'vendor_category' => $extra['vendor_category'] ?? null,
            'service_categories' => $extra['service_categories'] ?? null,
            'industries' => $extra['industries'] ?? null,
            'locations_served' => $extra['locations_served'] ?? null,
            'team_size' => !empty($extra['team_size']) ? (int)$extra['team_size'] : null,
            'years_of_experience' => !empty($extra['years_of_experience']) ? (int)$extra['years_of_experience'] : null,
            'payment_terms' => $extra['payment_terms'] ?? null,
            'bank_details' => $extra['bank_details'] ?? null,
            'upi' => $extra['upi'] ?? null,
            'website' => $extra['website'] ?? null,
            'status' => $status,
            'logo_path' => $extra['logo_path'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update vendor details
     */
    public function updateVendor($id, $agencyName, $contactPerson, $mobile, $address, $gstNumber, $panNumber, $status, $rating, $extra = []) {
        // Update user full_name
        $vendor = $this->getVendorById($id);
        if ($vendor) {
            $stmtUser = $this->db->prepare("UPDATE users SET full_name = :full_name WHERE id = :user_id");
            $stmtUser->execute([
                'full_name' => $contactPerson,
                'user_id' => $vendor['user_id']
            ]);
        }

        $sql = "
            UPDATE vendors 
            SET agency_name = :agency_name, 
                contact_person = :contact_person, 
                mobile = :mobile, 
                alternate_phone = :alternate_phone,
                address = :address, 
                city = :city,
                state = :state,
                country = :country,
                postal_code = :postal_code,
                gst_number = :gst_number, 
                cin = :cin,
                pan_number = :pan_number, 
                vendor_category = :vendor_category,
                service_categories = :service_categories,
                industries = :industries,
                locations_served = :locations_served,
                team_size = :team_size,
                years_of_experience = :years_of_experience,
                payment_terms = :payment_terms,
                bank_details = :bank_details,
                upi = :upi,
                website = :website,
                status = :status, 
                rating = :rating,
                logo_path = COALESCE(:logo_path, logo_path)
            WHERE id = :id
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'agency_name' => $agencyName,
            'contact_person' => $contactPerson,
            'mobile' => $mobile,
            'alternate_phone' => $extra['alternate_phone'] ?? null,
            'address' => $address,
            'city' => $extra['city'] ?? null,
            'state' => $extra['state'] ?? null,
            'country' => $extra['country'] ?? null,
            'postal_code' => $extra['postal_code'] ?? null,
            'gst_number' => $gstNumber,
            'cin' => $extra['cin'] ?? null,
            'pan_number' => $panNumber,
            'vendor_category' => $extra['vendor_category'] ?? null,
            'service_categories' => $extra['service_categories'] ?? null,
            'industries' => $extra['industries'] ?? null,
            'locations_served' => $extra['locations_served'] ?? null,
            'team_size' => !empty($extra['team_size']) ? (int)$extra['team_size'] : null,
            'years_of_experience' => !empty($extra['years_of_experience']) ? (int)$extra['years_of_experience'] : null,
            'payment_terms' => $extra['payment_terms'] ?? null,
            'bank_details' => $extra['bank_details'] ?? null,
            'upi' => $extra['upi'] ?? null,
            'website' => $extra['website'] ?? null,
            'status' => $status,
            'rating' => $rating,
            'logo_path' => $extra['logo_path'] ?? null
        ]);
    }

    /**
     * Soft delete vendor
     */
    public function deleteVendor($id) {
        $vendor = $this->getVendorById($id);
        if ($vendor) {
            // Suspend associated user account instead of deleting
            $stmtUser = $this->db->prepare("UPDATE users SET recruiter_status = 'suspended' WHERE id = :user_id");
            $stmtUser->execute(['user_id' => $vendor['user_id']]);
        }
        $sql = "UPDATE vendors SET deleted_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Update vendor status
     */
    public function updateVendorStatus($id, $status) {
        $sql = "UPDATE vendors SET status = :status WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    /**
     * Fetch mapped vendor clients (companies and consultancies)
     */
    public function getClientMappings() {
        $sql = "
            SELECT m.*, v.agency_name, c.company_name, con.name AS consultancy_name
            FROM vendor_client_mapping m
            JOIN vendors v ON m.vendor_id = v.id
            LEFT JOIN companies c ON m.company_id = c.id
            LEFT JOIN consultancies con ON m.consultancy_id = con.id
            WHERE v.deleted_at IS NULL
            ORDER BY m.id DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Map vendor to a company or consultancy
     */
    public function mapClient($vendorId, $companyId, $consultancyId, $status = 'active') {
        $sql = "
            INSERT INTO vendor_client_mapping (vendor_id, company_id, consultancy_id, status)
            VALUES (:vendor_id, :company_id, :consultancy_id, :status)
            ON DUPLICATE KEY UPDATE status = :status
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'vendor_id' => $vendorId,
            'company_id' => !empty($companyId) ? $companyId : null,
            'consultancy_id' => !empty($consultancyId) ? $consultancyId : null,
            'status' => $status
        ]);
    }

    /**
     * Remove client mapping
     */
    public function deleteClientMapping($id) {
        $sql = "DELETE FROM vendor_client_mapping WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get job assignments
     */
    public function getJobAssignments() {
        $sql = "
            SELECT ja.*, v.agency_name, j.job_title, c.company_name AS client_company_name
            FROM vendor_job_assignments ja
            JOIN vendors v ON ja.vendor_id = v.id
            JOIN jobs j ON ja.job_id = j.id
            LEFT JOIN companies c ON ja.company_id = c.id
            WHERE v.deleted_at IS NULL
            ORDER BY ja.id DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Assign job to vendor
     */
    public function assignJob($vendorId, $jobId, $companyId, $priority, $status = 'Open') {
        $sql = "
            INSERT INTO vendor_job_assignments (vendor_id, job_id, company_id, priority, status)
            VALUES (:vendor_id, :job_id, :company_id, :priority, :status)
            ON DUPLICATE KEY UPDATE priority = :priority, status = :status
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'vendor_id' => $vendorId,
            'job_id' => $jobId,
            'company_id' => !empty($companyId) ? $companyId : null,
            'priority' => $priority,
            'status' => $status
        ]);
    }

    /**
     * Remove job assignment
     */
    public function deleteJobAssignment($id) {
        $sql = "DELETE FROM vendor_job_assignments WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Update job assignment status
     */
    public function updateJobAssignmentStatus($id, $status) {
        $sql = "UPDATE vendor_job_assignments SET status = :status WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    /**
     * Get submissions
     */
    public function getSubmissions() {
        $sql = "
            SELECT s.*, v.agency_name, j.job_title
            FROM vendor_submissions s
            JOIN vendors v ON s.vendor_id = v.id
            JOIN jobs j ON s.job_id = j.id
            WHERE v.deleted_at IS NULL
            ORDER BY s.id DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create candidate submission
     */
    public function createSubmission($vendorId, $jobId, $candidateId, $candidateName, $email, $phone, $resumePath, $feedback) {
        $sql = "
            INSERT INTO vendor_submissions (vendor_id, job_id, candidate_id, candidate_name, email, phone, resume_path, current_stage, recruiter_feedback, status)
            VALUES (:vendor_id, :job_id, :candidate_id, :candidate_name, :email, :phone, :resume_path, 'Submitted', :recruiter_feedback, 'applied')
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'vendor_id' => $vendorId,
            'job_id' => $jobId,
            'candidate_id' => !empty($candidateId) ? $candidateId : null,
            'candidate_name' => $candidateName,
            'email' => $email,
            'phone' => $phone,
            'resume_path' => $resumePath,
            'recruiter_feedback' => $feedback
        ]);
    }

    /**
     * Update submission stage
     */
    public function updateSubmissionStage($id, $stage, $feedback) {
        $sql = "UPDATE vendor_submissions SET current_stage = :current_stage, recruiter_feedback = :feedback WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'current_stage' => $stage,
            'feedback' => $feedback
        ]);
    }

    /**
     * Delete submission
     */
    public function deleteSubmission($id) {
        $sql = "DELETE FROM vendor_submissions WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get billing invoices/payments
     */
    public function getPayments() {
        $sql = "
            SELECT p.*, v.agency_name
            FROM vendor_payments p
            JOIN vendors v ON p.vendor_id = v.id
            WHERE v.deleted_at IS NULL
            ORDER BY p.id DESC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create vendor payout invoice
     */
    public function createPayment($invoiceNumber, $vendorId, $amount, $gstAmount, $status, $dueDate) {
        $sql = "
            INSERT INTO vendor_payments (invoice_number, vendor_id, amount, gst_amount, status, due_date)
            VALUES (:invoice_number, :vendor_id, :amount, :gst_amount, :status, :due_date)
        ";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'invoice_number' => $invoiceNumber,
            'vendor_id' => $vendorId,
            'amount' => $amount,
            'gst_amount' => $gstAmount,
            'status' => $status,
            'due_date' => $dueDate
        ]);
    }

    /**
     * Update payment invoice status
     */
    public function updatePaymentStatus($id, $status, $paidAt = null) {
        $sql = "UPDATE vendor_payments SET status = :status, paid_at = :paid_at WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'status' => $status,
            'paid_at' => $paidAt
        ]);
    }

    /* ─── VENDOR DOCUMENTS ─── */
    public function getDocuments($vendorId) {
        $stmt = $this->db->prepare("SELECT * FROM vendor_documents WHERE vendor_id = :vid ORDER BY id DESC");
        $stmt->execute(['vid' => $vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addDocument($vendorId, $uploadedBy, $docType, $filePath, $fileName, $fileSize, $expiryDate = null) {
        $sql = "INSERT INTO vendor_documents (vendor_id, uploaded_by, doc_type, file_path, file_name, file_size, expiry_date)
                VALUES (:vendor_id, :uploaded_by, :doc_type, :file_path, :file_name, :file_size, :expiry_date)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'vendor_id' => $vendorId,
            'uploaded_by' => $uploadedBy,
            'doc_type' => $docType,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'expiry_date' => $expiryDate
        ]);
    }

    public function updateDocumentVerification($docId, $status) {
        $stmt = $this->db->prepare("UPDATE vendor_documents SET verification_status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $docId]);
    }

    public function deleteDocument($docId) {
        $stmt = $this->db->prepare("DELETE FROM vendor_documents WHERE id = :id");
        return $stmt->execute(['id' => $docId]);
    }

    /* ─── VENDOR NOTES ─── */
    public function getNotes($vendorId) {
        $stmt = $this->db->prepare("
            SELECT n.*, u.full_name AS author_name 
            FROM vendor_notes n
            JOIN users u ON n.user_id = u.id
            WHERE n.vendor_id = :vid 
            ORDER BY n.id DESC
        ");
        $stmt->execute(['vid' => $vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addNote($vendorId, $userId, $noteText) {
        $stmt = $this->db->prepare("INSERT INTO vendor_notes (vendor_id, user_id, note_text) VALUES (:vid, :uid, :text)");
        return $stmt->execute(['vid' => $vendorId, 'uid' => $userId, 'text' => $noteText]);
    }

    public function deleteNote($noteId) {
        $stmt = $this->db->prepare("DELETE FROM vendor_notes WHERE id = :id");
        return $stmt->execute(['id' => $noteId]);
    }

    /* ─── VENDOR TIMELINE ─── */
    public function getTimeline($vendorId) {
        $stmt = $this->db->prepare("
            SELECT t.*, u.full_name AS user_name 
            FROM vendor_timeline t
            LEFT JOIN users u ON t.user_id = u.id
            WHERE t.vendor_id = :vid 
            ORDER BY t.id DESC
        ");
        $stmt->execute(['vid' => $vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addTimelineEvent($vendorId, $userId, $eventType, $eventLabel, $eventData = null) {
        $stmt = $this->db->prepare("
            INSERT INTO vendor_timeline (vendor_id, user_id, event_type, event_label, event_data) 
            VALUES (:vid, :uid, :type, :label, :data)
        ");
        return $stmt->execute([
            'vid' => $vendorId,
            'uid' => $userId,
            'type' => $eventType,
            'label' => $eventLabel,
            'data' => $eventData
        ]);
    }

    /* ─── AUDIT LOGGING ─── */
    public function logAudit($userId, $action, $tableName, $recordId, $oldValues = null, $newValues = null) {
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values) 
            VALUES (:uid, :act, :tbl, :rec, :old, :new)
        ");
        return $stmt->execute([
            'uid' => $userId,
            'act' => $action,
            'tbl' => $tableName,
            'rec' => $recordId,
            'old' => $oldValues,
            'new' => $newValues
        ]);
    }

    /**
     * Create notification log helper
     */
    public function createNotification($userId, $title, $message) {
        $sql = "INSERT INTO notifications (user_id, title, message) VALUES (:user_id, :title, :message)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message
        ]);
    }
}

