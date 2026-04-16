import { motion } from "framer-motion";
import Layout from "@/components/Layout";
import { Target, Eye } from "lucide-react";

const fadeUp = {
  hidden: { opacity: 0, y: 30 },
  visible: (i: number) => ({ opacity: 1, y: 0, transition: { delay: i * 0.1, duration: 0.5 } }),
};

const About = () => (
  <Layout>
    <section className="section-padding">
      <div className="container-rikso max-w-4xl">
        <motion.div initial="hidden" animate="visible" variants={fadeUp} custom={0}>
          <h1 className="font-heading text-4xl md:text-5xl font-bold text-foreground mb-6">
            Who We <span className="gradient-text">Are</span>
          </h1>
          <p className="text-lg text-muted-foreground leading-relaxed mb-8">
            Rikso is a next-generation Applicant Tracking System built under the DIJIT ecosystem to solve fragmented and inefficient hiring processes. We are building a unified hiring infrastructure that connects companies, recruiters, vendors, and talent into one seamless platform.
          </p>
        </motion.div>

        <div className="grid md:grid-cols-2 gap-8 mt-12">
          <motion.div className="bg-card rounded-xl p-8 border border-border" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={0}>
            <div className="w-12 h-12 rounded-lg bg-accent/10 flex items-center justify-center mb-4">
              <Eye className="text-accent" size={24} />
            </div>
            <h3 className="font-heading text-xl font-bold text-foreground mb-3">Our Vision</h3>
            <p className="text-muted-foreground">To become the global hiring operating system powering millions of hires across industries.</p>
          </motion.div>
          <motion.div className="bg-card rounded-xl p-8 border border-border" initial="hidden" whileInView="visible" viewport={{ once: true }} variants={fadeUp} custom={1}>
            <div className="w-12 h-12 rounded-lg bg-accent/10 flex items-center justify-center mb-4">
              <Target className="text-accent" size={24} />
            </div>
            <h3 className="font-heading text-xl font-bold text-foreground mb-3">Our Mission</h3>
            <p className="text-muted-foreground">To simplify and scale hiring using technology, data, and a strong talent network.</p>
          </motion.div>
        </div>
      </div>
    </section>
  </Layout>
);

export default About;
