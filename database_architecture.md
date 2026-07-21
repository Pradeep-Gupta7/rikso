# Rikso Platform — Database Architecture & Workflows (Phase 3)

This document provides a comprehensive analysis of the database architecture, table relationships, business flows, and optimization choices for the Rikso platform.

---

## 1. System Overview

Rikso is a scalable, multi-tenant Applicant Tracking System (ATS), Vendor Management System (VMS), and CRM. The architecture supports nine unique user roles and separates accounts by multi-tenant organizations (Companies/Consultancies).

### Core User Roles
- **Super Admin**: High-level platform control, settings, website, and global tables.
- **Sales Admin**: CRM lead, pipeline tracking, and subscription settings.
- **Delivery Admin**: Candidate pipeline audits and delivery bottlenecks.
- **Finance Admin**: Subscription, invoicing, and GST metrics tracking.
- **Candidates**: Resumes, profile data, skills, and application pipelines.
- **Recruiters**: Managing placements, scheduled interviews, and agency targets.
- **Employers (Companies)**: Standard ATS organization clients.
- **Vendors**: Recruiting agencies that place candidates on clients' pipelines.

---

## 2. Table Relationships

```text
+---------------------+           +------------------------+
|      users          |           |   subscription_plans   |
+---------------------+           +------------------------+
| id (PK)             |           | id (PK)                |
| role (ENUM)         |           | product_type (ENUM)    |
+----------+----------+           +-----------+------------+
           |                                  |
           | 1:N                              | 1:N
           v                                  v
+----------+----------+           +-----------+------------+
|    subscriptions    |<----------|     subscriptions      |
+---------------------+           +------------------------+
| id (PK)             |           | id (PK)                |
| company_id (FK)     |           | status (ENUM)          |
+----------+----------+           +------------------------+
           |
           | 1:N
           v
+----------+----------+
|      invoices       |
+---------------------+
| id (PK)             |
| status (ENUM)       |
+----------+----------+
           |
           | 1:1
           v
+----------+----------+
|      payments       |
+---------------------+
| id (PK)             |
| status (ENUM)       |
+---------------------+
```

---

## 3. Detailed Entity Dictionary

### Authentication & Authorization
- **`users`**: Central store of accounts. The `role` column uses an ENUM supporting candidates, employers, recruiters, vendors, and admins.
- **`permissions`**: The discrete capabilities within the system (e.g. `create_job`, `approve_invoice`).
- **`user_permissions`**: Pivot table mapping custom individual permission bypasses.
- **`login_history`**: Security audit log tracking IPs, agents, and timestamps.
- **`password_resets` & `email_verifications`**: Transactional flow tracking tokens.

### ATS Pipeline
- **`ats_workflows`**: Represents custom recruitment pipelines (e.g. "Tech Hire Pipeline", "Sales Team Pipeline").
- **`ats_stages`**: Maps individual chronological stages (e.g., "Screening", "Technical Round 1", "Offer Released") to workflows.
- **`job_applications`**: Captures candidate-job mapping and maps the current stage of the candidate.
- **`interviews`**: Captures timeslots, interviewer, telephonic/video/in-person status, rating, and notes.

### Subscriptions & Invoicing
- **`subscription_plans`**: Master table of available starter, professional, and corporate packages.
- **`subscriptions`**: The client-plan instance tracking trial vs active status.
- **`invoices` & `payments`**: Holds base charges, tax calculations (GST), and stripe transactions.

---

## 4. Scalability Optimization Strategies

- **Aggregated Indexing**: Composite indexes are declared on foreign key structures and filtering combinations (e.g. `(role, email)`, `(job_id, status)`).
- **Single Roundtrip Aggregations**: The Super Admin dashboard uses subquery aggregates executing in a single, high-performance database execution.
- **Constraint Cascading**: `ON DELETE CASCADE` is set on transactional detail tables, while configuration tables use `ON DELETE RESTRICT` or `ON DELETE SET NULL` to preserve business audit details.
