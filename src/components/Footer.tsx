import { Link } from "react-router-dom";

const Footer = () => (
  <footer className="bg-primary text-primary-foreground">
    <div className="container-rikso section-padding">
      <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
        <div className="col-span-2 md:col-span-1">
          <h3 className="font-heading text-xl font-bold mb-4">Rikso</h3>
          <p className="text-primary-foreground/70 text-sm leading-relaxed">
            ATS + Talent Cloud + Vendor Network Platform. Your Hiring Operating System.
          </p>
        </div>
        <div>
          <h4 className="font-heading font-semibold mb-3 text-sm uppercase tracking-wider text-primary-foreground/50">Product</h4>
          <ul className="space-y-2 text-sm text-primary-foreground/70">
            <li><Link to="/features" className="hover:text-accent transition-colors">Features</Link></li>
            <li><Link to="/pricing" className="hover:text-accent transition-colors">Pricing</Link></li>
            <li><Link to="/solutions" className="hover:text-accent transition-colors">Solutions</Link></li>
          </ul>
        </div>
        <div>
          <h4 className="font-heading font-semibold mb-3 text-sm uppercase tracking-wider text-primary-foreground/50">Company</h4>
          <ul className="space-y-2 text-sm text-primary-foreground/70">
            <li><Link to="/about" className="hover:text-accent transition-colors">About</Link></li>
            <li><Link to="/contact" className="hover:text-accent transition-colors">Contact</Link></li>
          </ul>
        </div>
        <div>
          <h4 className="font-heading font-semibold mb-3 text-sm uppercase tracking-wider text-primary-foreground/50">Legal</h4>
          <ul className="space-y-2 text-sm text-primary-foreground/70">
            <li><a href="#" className="hover:text-accent transition-colors">Privacy Policy</a></li>
            <li><a href="#" className="hover:text-accent transition-colors">Terms & Conditions</a></li>
          </ul>
        </div>
      </div>
      <div className="border-t border-primary-foreground/10 mt-12 pt-8 text-center text-sm text-primary-foreground/50">
        © {new Date().getFullYear()} Rikso. All rights reserved. Part of the DIJIT Ecosystem.
      </div>
    </div>
  </footer>
);

export default Footer;
