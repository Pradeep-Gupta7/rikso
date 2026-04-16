import { Link } from "react-router-dom";
import { motion } from "framer-motion";
import { Button } from "@/components/ui/button";
import Layout from "@/components/Layout";
import { Users, Zap, Globe, TrendingDown, ArrowRight, CheckCircle2, Star } from "lucide-react";

const fadeUp = {
  hidden: { opacity: 0, y: 30 },
  visible: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.1, duration: 0.5 } }),
};

const stats = [
  { value: "100K+", label: "Talent Pool" },
  { value: "200+", label: "Hiring Partners" },
  { value: "3X", label: "Faster Hiring" },
  { value: "50%", label: "Cost Reduction" },
];

const highlights = [
  { icon: Users, text: "Built for Startups, SMBs & Agencies" },
  { icon: Zap, text: "End-to-End Hiring Workflow" },
  { icon: Globe, text: "Affordable Global Pricing" },
  { icon: TrendingDown, text: "Faster Hiring Turnaround" },
];

const steps = [
  { step: "01", title: "Create Job", desc: "Add job requirements and assign recruiters." },
  { step: "02", title: "Source Candidates", desc: "Use your database or vendors." },
  { step: "03", title: "Manage Pipeline", desc: "Track candidates across hiring stages." },
  { step: "04", title: "Interview & Select", desc: "Schedule and evaluate candidates." },
  { step: "05", title: "Hire & Deploy", desc: "Close positions faster and efficiently." },
];

const comparisons = [
  { feature: "Pricing", rikso: "Very Affordable", other: "Expensive" },
  { feature: "Ease of Use", rikso: "High", other: "Medium" },
  { feature: "Vendor Management", rikso: "Yes", other: "No" },
  { feature: "Built for Real Hiring", rikso: "Yes", other: "Limited" },
  { feature: "ROI", rikso: "High", other: "Medium" },
];

const Index = () => (
  <Layout>
    {/* Hero */}
    <section className="relative overflow-hidden" style={{ background: "var(--hero-gradient)" }}>
      <div className="absolute inset-0 opacity-10">
        <div className="absolute top-20 left-10 w-72 h-72 bg-accent rounded-full blur-3xl" />
        <div className="absolute bottom-10 right-20 w-96 h-96 bg-accent rounded-full blur-3xl" />
      </div>
      <div className="container-rikso section-padding relative z-10 text-center">
        <motion.div initial="hidden" animate="visible" variants={fadeUp} custom={0}>
          <span className="inline-block px-4 py-1.5 rounded-full bg-accent/20 text-accent text-sm font-medium mb-6">
            Start hiring at just $2 per user
          </span>
        </motion.div>
        <motion.h1
          className="font-heading text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-bold tracking-tight mb-6"
          style={{ color: "hsl(0 0% 100%)" }}
          initial="hidden" animate="visible" variants={fadeUp} custom={1}
        >
          Hire Faster. Scale Smarter.
          <br />
          <span className="gradient-text">Manage Hiring Effortlessly.</span>
        </motion.h1>
        <motion.p
          className="max-w-2xl mx-auto text-lg md:text-xl mb-10 leading-relaxed"
          style={{ color: "hsl(0 0% 100% / 0.7)" }}
          initial="hidden" animate="visible" variants={fadeUp} custom={2}
        >
          Rikso is a modern, AI-ready Applicant Tracking System built for startups, SMBs, and recruitment agencies to streamline hiring, manage vendors, and scale operations.
        </motion.p>
        <motion.div className="flex flex-col sm:flex-row gap-4 justify-center" initial="hidden" animate="visible" variants={fadeUp} custom={3}>
          <Button variant="hero" size="lg" asChild>
            <Link to="/pricing">Start Free Trial <ArrowRight className="ml-1" size={18} /></Link>
          </Button>
          <Button variant="hero-outline" size="lg" asChild>
            <Link to="/contact">Book a Demo</Link>
          </Button>
        </motion.div>
      </div>
    </section>

    {/* Stats */}
    <section className="border-b border-border">
      <div className="container-rikso py-12 px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
          {stats.map((s, i) => (
            <motion.div key={s.label} initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i}>
              <div className="text-3xl md:text-4xl font-heading font-bold gradient-text">{s.value}</div>
              <div className="text-sm text-muted-foreground mt-1">{s.label}</div>
            </motion.div>
          ))}
        </div>
      </div>
    </section>

    {/* Value Proposition */}
    <section className="section-padding" style={{ backgroundColor: "hsl(var(--section-alt))" }}>
      <div className="container-rikso">
        <motion.div className="text-center mb-16" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          <h2 className="font-heading text-3xl md:text-4xl font-bold text-foreground mb-4">
            Everything You Need to Hire — <span className="gradient-text">In One Platform</span>
          </h2>
          <p className="text-muted-foreground max-w-2xl mx-auto text-lg">
            Rikso simplifies your entire recruitment lifecycle — from job creation to candidate deployment.
          </p>
        </motion.div>
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {highlights.map((h, i) => (
            <motion.div
              key={h.text}
              className="bg-card rounded-xl p-6 border border-border hover:border-accent/30 transition-all duration-300"
              style={{ boxShadow: "var(--card-glow)" }}
              initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i}
            >
              <div className="w-12 h-12 rounded-lg bg-accent/10 flex items-center justify-center mb-4">
                <h.icon className="text-accent" size={24} />
              </div>
              <p className="font-heading font-semibold text-foreground">{h.text}</p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>

    {/* Why Rikso */}
    <section className="section-padding">
      <div className="container-rikso">
        <div className="grid md:grid-cols-2 gap-16 items-center">
          <motion.div initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
            <h2 className="font-heading text-3xl md:text-4xl font-bold text-foreground mb-6">
              Why <span className="gradient-text">Rikso</span>?
            </h2>
            <p className="text-muted-foreground mb-6 text-lg">Most ATS platforms are expensive, complex, and not built for real hiring workflows. Rikso is different.</p>
            <ul className="space-y-4">
              {["Simple to use", "Cost-effective", "Built for execution, not just tracking", "Designed for India & global markets"].map((item) => (
                <li key={item} className="flex items-center gap-3">
                  <CheckCircle2 className="text-accent shrink-0" size={20} />
                  <span className="text-foreground font-medium">{item}</span>
                </li>
              ))}
            </ul>
          </motion.div>
          <motion.div
            className="relative"
            initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={1}
          >
            <div className="bg-card rounded-2xl border border-border p-8" style={{ boxShadow: "var(--card-glow)" }}>
              <div className="text-center">
                <div className="text-5xl font-heading font-bold gradient-text mb-2">$2</div>
                <p className="text-muted-foreground">per user / month</p>
                <p className="text-sm text-muted-foreground mt-1">Starting price</p>
                <div className="mt-6 p-4 rounded-lg bg-accent/5 border border-accent/20">
                  <p className="font-heading font-semibold text-foreground text-sm">Up to 50% more affordable than traditional ATS platforms</p>
                </div>
              </div>
            </div>
          </motion.div>
        </div>
      </div>
    </section>

    {/* How It Works */}
    <section className="section-padding" style={{ backgroundColor: "hsl(var(--section-alt))" }}>
      <div className="container-rikso">
        <motion.h2 className="font-heading text-3xl md:text-4xl font-bold text-center text-foreground mb-16" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          How It <span className="gradient-text">Works</span>
        </motion.h2>
        <div className="grid sm:grid-cols-2 lg:grid-cols-5 gap-6">
          {steps.map((s, i) => (
            <motion.div key={s.step} className="text-center" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i}>
              <div className="w-14 h-14 rounded-full bg-accent/10 text-accent font-heading font-bold text-lg flex items-center justify-center mx-auto mb-4">
                {s.step}
              </div>
              <h3 className="font-heading font-semibold text-foreground mb-2">{s.title}</h3>
              <p className="text-sm text-muted-foreground">{s.desc}</p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>

    {/* Comparison Table */}
    <section className="section-padding">
      <div className="container-rikso max-w-3xl">
        <motion.h2 className="font-heading text-3xl md:text-4xl font-bold text-center text-foreground mb-12" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          Rikso vs <span className="gradient-text">Others</span>
        </motion.h2>
        <motion.div className="rounded-xl border border-border overflow-hidden bg-card" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={1}>
          <div className="grid grid-cols-3 bg-primary text-primary-foreground text-sm font-heading font-semibold">
            <div className="p-4">Feature</div>
            <div className="p-4 text-center">Rikso</div>
            <div className="p-4 text-center">Traditional ATS</div>
          </div>
          {comparisons.map((c, i) => (
            <div key={c.feature} className={`grid grid-cols-3 text-sm ${i % 2 === 0 ? "bg-card" : "bg-muted/30"}`}>
              <div className="p-4 font-medium text-foreground">{c.feature}</div>
              <div className="p-4 text-center text-accent font-semibold">{c.rikso}</div>
              <div className="p-4 text-center text-muted-foreground">{c.other}</div>
            </div>
          ))}
        </motion.div>
      </div>
    </section>

    {/* Testimonials */}
    <section className="section-padding" style={{ backgroundColor: "hsl(var(--section-alt))" }}>
      <div className="container-rikso max-w-4xl">
        <motion.h2 className="font-heading text-3xl md:text-4xl font-bold text-center text-foreground mb-12" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          What Our Users <span className="gradient-text">Say</span>
        </motion.h2>
        <div className="grid md:grid-cols-2 gap-6">
          {[
            "Rikso helped us reduce hiring time by 50% and improved our recruiter productivity.",
            "Managing vendors and candidates in one place has completely transformed our hiring process.",
          ].map((t, i) => (
            <motion.div key={i} className="bg-card rounded-xl p-8 border border-border" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i}>
              <div className="flex gap-1 mb-4">
                {[...Array(5)].map((_, j) => <Star key={j} className="text-accent fill-accent" size={16} />)}
              </div>
              <p className="text-foreground italic leading-relaxed">"{t}"</p>
            </motion.div>
          ))}
        </div>
      </div>
    </section>

    {/* CTA */}
    <section className="relative overflow-hidden" style={{ background: "var(--hero-gradient)" }}>
      <div className="container-rikso section-padding text-center relative z-10">
        <motion.h2 className="font-heading text-3xl md:text-4xl font-bold mb-6" style={{ color: "hsl(0 0% 100%)" }} initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          Start Hiring Smarter Today
        </motion.h2>
        <motion.div initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={1}>
          <Button variant="hero" size="lg" asChild>
            <Link to="/pricing">Try Rikso for Free <ArrowRight className="ml-1" size={18} /></Link>
          </Button>
        </motion.div>
      </div>
    </section>
  </Layout>
);

export default Index;
