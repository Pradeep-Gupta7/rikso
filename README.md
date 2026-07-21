# 🚀 Rikso: Modern Applicant Tracking System

**Rikso** is a modern, AI-ready Applicant Tracking System (ATS) built to streamline hiring workflows for startups, SMBs, and recruitment agencies. It is designed to be highly affordable, lightning-fast, and focused on executing core hiring tasks dynamically from job creation to candidate deployment.

---

## 🎯 What is Rikso?

Traditional ATS platforms are often cluttered, expensive, and not built for the fast-paced reality of actual hiring workflows. Rikso changes this by providing:

- A simple, clean, and highly intuitive interface.
- Complete vendor management support.
- Cost-effective pricing (Starting at just $2 per user/month).
- Higher ROI through faster turnaround times.

---

## ✨ Key Features

- ⚡ **End-to-End Workflow**: Add requirements, track pipelines, assign recruiters, and close positions.
- 👥 **Talent & Vendor Management**: Maintain your databases and connect directly with hiring vendors.
- 🎨 **Premium UI/UX**: Built with Bootstrap 5 for a clean, responsive, modern experience.
- 📈 **Analytics at a Glance**: Clear dashboards displaying pipelines, candidate progress, and bottlenecks.
- 🌍 **Global & Local Workflows**: Specifically designed for scaling teams.

---

## 🛠 Tech Stack

Rikso is built with a simple, performant stack:

- **Frontend**: [Bootstrap 5](https://getbootstrap.com/) + [Bootstrap Icons](https://icons.getbootstrap.com/)
- **Backend**: PHP (server-side rendering & form handling)
- **Fonts**: [Space Grotesk](https://fonts.google.com/specimen/Space+Grotesk) + [Inter](https://fonts.google.com/specimen/Inter)
- **Animations**: Custom CSS + IntersectionObserver JS

---

## 📂 Project Structure

```text
Rikso/
├── assets/
│   ├── css/
│   │   └── rikso.css          # Custom design system & Bootstrap overrides
│   ├── js/
│   │   └── rikso.js           # Scroll animations & form handling
│   └── img/
│       └── favicon1.ico
├── includes/
│   ├── header.php             # Shared <head>, meta tags, navbar
│   └── footer.php             # Shared footer, scripts
├── index.php                  # Landing page
├── about.php                  # About page
├── features.php               # Features page
├── solutions.php              # Solutions page
├── pricing.php                # Pricing page
├── contact.php                # Contact page (with PHP form handling)
├── .gitignore
└── README.md
```

---

## ⚙️ How to Setup Locally

### Prerequisites

- **PHP 7.4+** installed on your machine
- Or use [XAMPP](https://www.apachefriends.org/) / [WAMP](https://www.wampserver.com/) for an all-in-one solution

### Steps

1. **Clone the Repository**
   ```bash
   git clone https://github.com/Pradeep-Gupta7/Rikso.git
   cd Rikso
   ```

2. **Start the PHP Development Server**
   ```bash
   php -S localhost:8000
   ```

3. **Open in Browser**
   Navigate to `http://localhost:8000`

---

## 📄 Pages

| Page | File | Description |
|------|------|-------------|
| Home | `index.php` | Landing page with hero, stats, value propositions, comparison table, testimonials |
| About | `about.php` | Company vision and mission |
| Features | `features.php` | 8 core feature cards |
| Solutions | `solutions.php` | Industry-specific solutions and use cases |
| Pricing | `pricing.php` | 4-tier pricing plans |
| Contact | `contact.php` | Contact form with PHP form handling |

---

## 📦 Deployment

Since this is a PHP project, deploy to any PHP-compatible hosting:

- **Shared Hosting** (e.g., Hostinger, Bluehost)
- **VPS** (e.g., DigitalOcean, AWS EC2)
- **PaaS** (e.g., Railway, Render)

Simply upload all project files to the server's `public_html` or web root directory.
