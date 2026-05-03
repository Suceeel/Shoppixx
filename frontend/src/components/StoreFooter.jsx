import { Link } from "react-router-dom";

function StoreFooter() {
  return (
    <footer className="bg-dark text-white pt-5 pb-4">
      <div className="container">
        <div className="row">
          <div className="col-md-3 mb-4">
            <h5>Shoppixx</h5>
            <p>Your one-stop shop for the latest smartphones, watches, and gaming accessories.</p>
          </div>
          <div className="col-md-3 mb-4">
            <h5>Quick Links</h5>
            <ul className="list-unstyled">
              <li><Link to="/">Home</Link></li>
              <li><Link to="/shop">Shop</Link></li>
              <li><Link to="/about">About</Link></li>
              <li><Link to="/contact">Contact</Link></li>
            </ul>
          </div>
          <div className="col-md-3 mb-4">
            <h5>Categories</h5>
            <ul className="list-unstyled">
              <li><Link to="/shop?category=Smartphones">Smartphones</Link></li>
              <li><Link to="/shop?category=Watches">Watches</Link></li>
              <li><Link to="/shop?category=Gaming Accessories">Gaming Accessories</Link></li>
            </ul>
          </div>
          <div className="col-md-3 mb-4">
            <h5>Contact Us</h5>
            <ul className="list-unstyled">
              <li>Mahalaxmi-2, Lalitpur</li>
              <li>+977 9746292113</li>
              <li>shoppixx@gmail.com</li>
            </ul>
          </div>
        </div>
        <hr className="mb-4" />
        <div className="row">
          <div className="col-md-6 text-center text-md-start">
            <p className="mb-0">&copy; {new Date().getFullYear()} Shoppixx. All rights reserved.</p>
          </div>
          <div className="col-md-6 text-center text-md-end">
            <p className="mb-0">
              <Link to="/privacy" className="me-3">Privacy Policy</Link>
              <Link to="/terms">Terms of Service</Link>
            </p>
          </div>
        </div>
      </div>
    </footer>
  );
}

export default StoreFooter;
