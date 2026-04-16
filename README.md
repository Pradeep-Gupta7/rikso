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
- 🎨 **Premium UI/UX**: Built with modern web standards tailored for high-speed use (React + Vite + Tailwind).
- 📈 **Analytics at a Glance**: Clear dashboards displaying pipelines, candidate progress, and bottlenecks.
- 🌍 **Global & Local Workflows**: Specifically designed for scaling teams.

---

## 🛠 Tech Stack

Rikso's frontend application is built utilizing a high-performance stack:

- **Framework**: [React 18] + [Vite]
- **Language**: TypeScript for end-to-end type safety
- **Styling**: [Tailwind CSS]
- **Components**: [shadcn/ui]providing accessible, minimal components like `radix-ui`
- **Animations**: [Framer Motion] for smooth layout transitions and interactions
- **Forms & Validation**: `react-hook-form` and `zod` schema validation
- **Routing**: `react-router-dom`

---

## 📂 Architecture & Structure

```text
src/
├── components/     # High-value reusable components (Layout, UI primitives)
├── hooks/          # Domain-specific React hooks
├── lib/            # Utility and helper functions
├── pages/          # Primary views
│   ├── Index.tsx     # Landing Page & Value Proposition
│   ├── About.tsx     # Product Vision
│   ├── Features.tsx  # Feature Deep-dives
│   ├── Solutions.tsx # Tailored Solutions
│   └── Pricing.tsx   # Subscription structures
├── App.tsx         # Root Router setup
└── index.css       # Core Tailwind injections and system variables
```

---

## ⚙️ How to Setup Locally

1. **Clone the Repository**
   ```bash
   git clone https://github.com/Pradeep-Gupta7/Rikso.git
   cd Rikso
   ```

2. **Install Dependencies**
   Since the project uses a `bun.lock` file, utilizing `bun` is highly recommended:
   ```bash
   bun install
   # Or using npm
   npm install
   ```

3. **Run the Development Server**
   ```bash
   bun dev
   # Or using npm
   npm run dev
   ```

4. **Navigate to the App**
   Open your browser and navigate to `http://localhost:5173`.

---

## 📦 Build for Production

To create an optimized production build:

```bash
bun run build
# Or using npm
npm run build
```

This will run the Vite build and place output artifacts into the `dist` directory.

