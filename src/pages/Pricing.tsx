import { motion } from "framer-motion";
import { Link } from "react-router-dom";
import Layout from "@/components/Layout";
import { Button } from "@/components/ui/button";
import { CheckCircle2, ArrowRight } from "lucide-react";

const fadeUp = {
  hidden: { opacity: 0, y: 30 },
  visible: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.1, duration: 0.5 } }),
};

const plans = [
  {
    name: "Starter",
    price: "$2",
    period: "/ user / month",
    badge: null,
    features: ["Basic ATS features", "Job posting & candidate tracking", "Limited users", "Email support"],
    best: "Best for startups",
    highlight: false,
  },
  {
    name: "Growth",
    price: "$5–$7",
    period: "/ user / month",
    badge: "Most Popular 🔥",
    features: ["Full ATS features", "Vendor & sub-vendor management", "Interview scheduling", "Pipeline tracking", "Basic analytics"],
    best: "Best for SMBs & agencies",
    highlight: true,
  },
  {
    name: "Pro",
    price: "$10–$15",
    period: "/ user / month",
    badge: null,
    features: ["Advanced analytics", "Automation workflows", "Recruiter performance dashboard", "Multi-client management", "Priority support"],
    best: "Best for scaling teams",
    highlight: false,
  },
  {
    name: "Enterprise",
    price: "$99+",
    period: "/ month",
    badge: null,
    features: ["Unlimited users", "Custom workflows", "API integrations", "Dedicated support", "White-label options"],
    best: "Best for enterprises & large staffing firms",
    highlight: false,
  },
];

const Pricing = () => (
  <Layout>
    <section className="section-padding">
      <div className="container-rikso">
        <motion.div className="text-center mb-16" initial="hidden" animate="visible" variants={fadeUp} custom={0}>
          <h1 className="font-heading text-4xl md:text-5xl font-bold text-foreground mb-4">
            Simple. Scalable. <span className="gradient-text">Startup-Friendly</span> Pricing
          </h1>
          <p className="text-lg text-muted-foreground">Up to 50% more affordable than traditional ATS platforms.</p>
        </motion.div>
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {plans.map((p, i) => (
            <motion.div
              key={p.name}
              className={`rounded-xl p-6 border flex flex-col ${
                p.highlight
                  ? "border-accent bg-card ring-2 ring-accent/30 relative"
                  : "border-border bg-card"
              }`}
              initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i}
            >
              {p.badge && (
                <span className="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-accent text-accent-foreground text-xs font-semibold">
                  {p.badge}
                </span>
              )}
              <h3 className="font-heading text-lg font-bold text-foreground">{p.name}</h3>
              <div className="mt-4 mb-1">
                <span className="text-3xl font-heading font-bold text-foreground">{p.price}</span>
                <span className="text-sm text-muted-foreground ml-1">{p.period}</span>
              </div>
              <p className="text-xs text-accent font-medium mb-6">{p.best}</p>
              <ul className="space-y-3 flex-1">
                {p.features.map((f) => (
                  <li key={f} className="flex items-start gap-2 text-sm text-foreground">
                    <CheckCircle2 className="text-accent shrink-0 mt-0.5" size={16} />
                    {f}
                  </li>
                ))}
              </ul>
              <Button variant={p.highlight ? "cta" : "outline"} className="mt-6 w-full" asChild>
                <Link to="/contact">Get Started <ArrowRight className="ml-1" size={16} /></Link>
              </Button>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  </Layout>
);

export default Pricing;
