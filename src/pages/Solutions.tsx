import { motion } from "framer-motion";
import { Link } from "react-router-dom";
import Layout from "@/components/Layout";
import { Button } from "@/components/ui/button";
import { Rocket, Building2, Building, Handshake, Users, ArrowRight } from "lucide-react";

const fadeUp = {
  hidden: { opacity: 0, y: 30 },
  visible: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.1, duration: 0.5 } }),
};

const solutions = [
  { icon: Rocket, title: "For Startups", desc: "Hire faster without building a large HR team." },
  { icon: Building2, title: "For SMBs", desc: "Reduce hiring costs and improve efficiency." },
  { icon: Building, title: "For Enterprises", desc: "Manage large-scale hiring with structured workflows." },
  { icon: Handshake, title: "For Recruitment Agencies", desc: "Manage clients, candidates, and vendors in one platform." },
  { icon: Users, title: "For Staffing Firms", desc: "Scale contract hiring and deployment operations." },
];

const useCases = ["IT Hiring", "Non-IT Hiring", "Bulk Hiring", "Campus Hiring", "Contract Staffing"];

const Solutions = () => (
  <Layout>
    <section className="section-padding">
      <div className="container-rikso">
        <motion.div className="text-center mb-16" initial="hidden" animate="visible" variants={fadeUp} custom={0}>
          <h1 className="font-heading text-4xl md:text-5xl font-bold text-foreground mb-4">
            Solutions for <span className="gradient-text">Every Team</span>
          </h1>
        </motion.div>
        <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-20">
          {solutions.map((s, i) => (
            <motion.div key={s.title} className="bg-card rounded-xl p-8 border border-border hover:border-accent/30 transition-all" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={i % 3}>
              <div className="w-12 h-12 rounded-lg bg-accent/10 flex items-center justify-center mb-4">
                <s.icon className="text-accent" size={24} />
              </div>
              <h3 className="font-heading text-xl font-bold text-foreground mb-2">{s.title}</h3>
              <p className="text-muted-foreground">{s.desc}</p>
            </motion.div>
          ))}
        </div>

        <motion.div className="text-center" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
          <h2 className="font-heading text-2xl md:text-3xl font-bold text-foreground mb-8">Use Cases</h2>
          <div className="flex flex-wrap justify-center gap-3">
            {useCases.map((uc) => (
              <span key={uc} className="px-5 py-2.5 rounded-full bg-accent/10 text-accent font-medium text-sm border border-accent/20">
                {uc}
              </span>
            ))}
          </div>
          <div className="mt-12">
            <Button variant="cta" size="lg" asChild>
              <Link to="/contact">Get Started <ArrowRight className="ml-1" size={18} /></Link>
            </Button>
          </div>
        </motion.div>
      </div>
    </section>
  </Layout>
);

export default Solutions;
