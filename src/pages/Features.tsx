import { motion } from "framer-motion";
import Layout from "@/components/Layout";
import { Users, Briefcase, Network, Calendar, BarChart3, MessageSquare, Activity, Smartphone } from "lucide-react";

const fadeUp = {
  hidden: { opacity: 0, y: 30 },
  visible: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.1, duration: 0.5 } }),
};

const features = [
  { icon: Users, title: "Candidate Management", items: ["Centralized candidate database", "Resume parsing", "Profile tracking", "Talent pipeline visibility"] },
  { icon: Briefcase, title: "Job & Requirement Management", items: ["Create and manage job roles", "Client-wise requirement tracking", "Custom hiring workflows"] },
  { icon: Network, title: "Vendor & Sub-Vendor Management", items: ["Manage multiple vendors in one place", "Track submissions and performance", "Improve hiring efficiency", "Control hiring pipeline"], usp: true },
  { icon: Calendar, title: "Interview Scheduling", items: ["Automated scheduling", "Candidate coordination", "Status tracking"] },
  { icon: Activity, title: "Recruiter Dashboard", items: ["Track recruiter performance", "Monitor daily activity", "Manage hiring pipelines"] },
  { icon: BarChart3, title: "Analytics & Reports", items: ["Time-to-hire tracking", "Hiring funnel visibility", "Performance insights"] },
  { icon: MessageSquare, title: "Collaboration Tools", items: ["Team communication", "Notes & feedback", "Role-based access"] },
  { icon: Smartphone, title: "Mobile Ready", items: ["Access anywhere", "Fully responsive platform"] },
];

const Features = () => (
  <Layout>
    <section className="section-padding">
      <div className="container-rikso">
        <motion.div className="text-center mb-16" initial="hidden" animate="visible" variants={fadeUp} custom={0}>
          <h1 className="font-heading text-4xl md:text-5xl font-bold text-foreground mb-4">
            Powerful <span className="gradient-text">Features</span>
          </h1>
          <p className="text-lg text-muted-foreground max-w-2xl mx-auto">
            Everything you need to streamline your hiring process from end to end.
          </p>
        </motion.div>
        <div className="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
          {features.map((f, i) => (
            <motion.div
              key={f.title}
              className={`bg-card rounded-xl p-6 border transition-all duration-300 hover:border-accent/30 ${f.usp ? "border-accent/40 ring-1 ring-accent/20" : "border-border"}`}
              initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i % 4}
            >
              {f.usp && <span className="text-xs font-semibold text-accent uppercase tracking-wider">USP</span>}
              <div className="w-10 h-10 rounded-lg bg-accent/10 flex items-center justify-center my-3">
                <f.icon className="text-accent" size={20} />
              </div>
              <h3 className="font-heading font-semibold text-foreground mb-3">{f.title}</h3>
              <ul className="space-y-1.5">
                {f.items.map((item) => (
                  <li key={item} className="text-sm text-muted-foreground">• {item}</li>
                ))}
              </ul>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  </Layout>
);

export default Features;
