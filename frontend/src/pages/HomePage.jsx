import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function HomePage() {
  const [data, setData] = useState({ featuredProducts: [] });
  const heroImageUrl = "http://localhost:5000/assets/images/hero-image.png";

  useEffect(() => {
    async function loadHome() {
      try {
        const response = await request("/api/products/home");
        setData(response);
      } catch {
        setData({ featuredProducts: [] });
      }
    }
    loadHome();
  }, []);

  return (
    <>
      <section className="hero-section">
        <div className="container">
          <div className="row align-items-center">
            <div className="col-lg-6">
              <h1>Discover Next-Gen Tech</h1>
              <p>
                Experience the future of technology with our curated collection of premium
                smartphones, smartwatches, and gaming accessories.
              </p>
              <Link to="/shop" className="btn btn-primary">Explore Collection</Link>
            </div>
            <div className="col-lg-6 d-flex justify-content-center">
              <img
                src={heroImageUrl}
                alt="Latest Electronics"
                className="img-fluid"
                onError={(e) => { e.currentTarget.style.display = "none"; }}
              />
            </div>
          </div>
        </div>
      </section>

      <section className="featured-products py-5">
        <div className="container">
          <h2 className="text-center mb-4">Featured Products</h2>
          <p className="text-center text-muted mb-5">Discover our handpicked selection of premium products</p>
          <div className="row">
            {data.featuredProducts.map((product) => (
              <div className="col-md-4 mb-4" key={product.id}>
                <div className="card product-card h-100 shadow-sm">
                  <div className="product-image-container">
                    <img
                      src={toUploadUrl(product.image)}
                      className="card-img-top p-3"
                      alt={product.name}
                      style={{ height: "250px", objectFit: "contain" }}
                    />
                  </div>
                  <div className="card-body d-flex flex-column">
                    <h5 className="card-title text-truncate">{product.name}</h5>
                    <p className="card-text text-muted mb-2">{product.category}</p>
                    <h6 className="card-subtitle mb-3 text-primary">NPR {Number(product.price).toFixed(2)}</h6>
                    <div className="mt-auto d-flex gap-2">
                      <Link to={`/products/${product.id}`} className="btn btn-primary flex-grow-1">
                        Details
                      </Link>
                    </div>
                  </div>
                </div>
              </div>
            ))}
          </div>
          <div className="text-center mt-4">
            <Link to="/shop" className="btn btn-outline-primary btn-lg">View All Products</Link>
          </div>
        </div>
      </section>

      <section className="categories py-5 bg-light">
        <div className="container">
          <h2 className="text-center mb-5">Shop by Category</h2>
          <div className="row">
            <div className="col-md-4 mb-4">
              <div className="card category-card">
                <div className="card-body text-center">
                  <i className="fas fa-mobile-alt fa-3x mb-3"></i>
                  <h3>Smartphones</h3>
                  <p>Latest models from top brands</p>
                  <Link to="/shop?category=Smartphones" className="btn btn-outline-primary">Browse</Link>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-4">
              <div className="card category-card">
                <div className="card-body text-center">
                  <i className="fas fa-clock fa-3x mb-3"></i>
                  <h3>Watches</h3>
                  <p>Smart and luxury timepieces</p>
                  <Link to="/shop?category=Watches" className="btn btn-outline-primary">Browse</Link>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-4">
              <div className="card category-card">
                <div className="card-body text-center">
                  <i className="fas fa-gamepad fa-3x mb-3"></i>
                  <h3>Gaming Accessories</h3>
                  <p>Consoles, controllers and more</p>
                  <Link to="/shop?category=Gaming Accessories" className="btn btn-outline-primary">Browse</Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </>
  );
}

export default HomePage;
