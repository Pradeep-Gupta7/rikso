<?php
$pageTitle  = 'Book a Demo';
$activePage = 'demo';
include 'includes/header.php';
?>

<style>
.demo-hero {
    background: #fdfcff;
    min-height: calc(100vh - 80px);
    padding: 60px 0;
    position: relative;
    overflow: hidden;
}
.demo-hero::before {
    content: '';
    position: absolute;
    top: 0; right: 0; bottom: 0;
    width: 50%;
    background: radial-gradient(circle at center right, rgba(138, 43, 226, 0.08) 0%, rgba(255,255,255,0) 70%);
    z-index: 1;
}

.demo-title {
    font-size: 3.5rem;
    font-weight: 700;
    line-height: 1.1;
    color: #1a1a1a;
    margin-bottom: 1.5rem;
    letter-spacing: -1px;
}
.demo-subtitle {
    font-size: 1.1rem;
    color: #555;
    line-height: 1.6;
    margin-bottom: 2.5rem;
}

.demo-badges {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 2.5rem;
}
.demo-badge-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.25rem;
    background: #fff;
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    box-shadow: 0 4px 6px rgba(0,0,0,0.02);
}
.demo-badge-icon {
    width: 40px; height: 40px;
    border-radius: 8px;
    background: rgba(138, 43, 226, 0.1);
    color: #8a2be2;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 0.75rem;
}
.demo-badge-card h6 {
    margin: 0; font-weight: 600; color: #1a1a1a; font-size: 0.95rem;
}

/* Removed Awards Stats Box CSS */

.demo-form-card {
    background: #fff;
    border-radius: 12px;
    padding: 2.5rem;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08); /* Clean, professional shadow */
    position: relative;
    z-index: 2;
    border: 1px solid #e2e8f0;
}

.demo-form-header { text-align: center; margin-bottom: 2rem; }
.demo-form-header h3 { color: #0f172a; font-weight: 700; font-size: 1.8rem; margin-bottom: 0.5rem; }
.demo-form-header p { color: #64748b; font-size: 0.95rem; }

.demo-field { margin-bottom: 1.25rem; }
.demo-field label { display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 0.4rem; }
.demo-field label span.req { color: #dc3545; }
.demo-field input, .demo-field select {
    width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; transition: border-color 0.3s;
}
.demo-field input:focus, .demo-field select:focus {
    outline: none; border-color: #0d6efd; box-shadow: 0 0 0 3px rgba(13,110,253,0.15);
}

.demo-submit {
    background: #0d6efd; color: #fff; width: 100%; border: none; padding: 1rem; border-radius: 8px; font-weight: 600; font-size: 1rem; cursor: pointer; transition: background 0.3s; margin-top: 1rem;
}
.demo-submit:hover { background: #0b5ed7; }
</style>

<section class="demo-hero">
    <div class="container-rikso position-relative" style="z-index: 2;">
        <div class="row g-5 align-items-center">
            
            <!-- LEFT COLUMN: Content -->
            <div class="col-lg-6">
                <h1 class="demo-title">The High-Performance AI ATS for Enterprise Hiring</h1>
                <p class="demo-subtitle">AI-powered. Scalable. Loved by recruiters and candidates alike. Book a quick demo and see why Rikso is trusted by top enterprises.</p>
                
                <div class="demo-badges">
                    <div class="demo-badge-card">
                        <div class="demo-badge-icon"><i class="bi bi-diagram-3"></i></div>
                        <h6>Tailored to your workflows</h6>
                    </div>
                    <div class="demo-badge-card">
                        <div class="demo-badge-icon"><i class="bi bi-shield-check"></i></div>
                        <h6>Secure & Compliant</h6>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Form -->
            <div class="col-lg-5 offset-lg-1">
                <div class="demo-form-card">
                    <div class="demo-form-header">
                        <h3>Get Started</h3>
                        <p>Takes 30 mins. Just a walkthrough of what matters to your team.</p>
                    </div>

                    <form autocomplete="off">
                        <div class="row">
                            <div class="col-md-6 demo-field">
                                <label>First name</label>
                                <input type="text" placeholder="John" required>
                            </div>
                            <div class="col-md-6 demo-field">
                                <label>Last name</label>
                                <input type="text" placeholder="Doe" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 demo-field">
                                <label>Email <span class="req">*</span></label>
                                <input type="email" placeholder="Business email" required>
                            </div>
                            <div class="col-md-6 demo-field">
                                <label>Phone Number <span class="req">*</span></label>
                                <input type="tel" placeholder="Mobile Number" required>
                            </div>
                        </div>

                        <div class="demo-field">
                            <label>Designation</label>
                            <select required>
                                <option value="" disabled selected>Please Select</option>
                                <option>HR Director / VP</option>
                                <option>Talent Acquisition Head</option>
                                <option>Recruiter</option>
                                <option>Founder / CEO</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 demo-field">
                                <label>Company name</label>
                                <input type="text" placeholder="(ex.) Tech Innovations Inc." required>
                            </div>
                            <div class="col-md-6 demo-field">
                                <label>No of Employees</label>
                                <select required>
                                    <option value="" disabled selected>Please Select</option>
                                    <option>1-50</option>
                                    <option>51-200</option>
                                    <option>201-1000</option>
                                    <option>1000+</option>
                                </select>
                            </div>
                        </div>

                        <div class="demo-field">
                            <label>How did you hear about us?</label>
                            <select required>
                                <option value="" disabled selected>Please Select</option>
                                <option>Google Search</option>
                                <option>LinkedIn</option>
                                <option>Referral</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="demo-field mt-4 d-flex gap-2">
                            <input type="checkbox" style="width: auto; margin-top:0.25rem;" required>
                            <label style="font-weight:400; font-size:0.8rem; color:#64748b;">I have read and accept the <a href="#" style="color:#0d6efd;">terms of use</a> and <a href="#" style="color:#0d6efd;">privacy policy</a>.*</label>
                        </div>

                        <button type="submit" class="demo-submit">Request Demo</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
