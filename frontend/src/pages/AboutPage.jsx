function AboutPage() {
  return (
    <div className="container py-5">
      <div className="row">
        <div className="col-lg-8 mx-auto">
          <h1 className="text-center mb-4">About Shoppix</h1>
          <div className="card shadow-sm mb-4">
            <div className="card-body">
              <h2 className="h4 text-danger mb-3">Who We Are</h2>
              <p>
                Welcome to Shoppix, your premier destination for cutting-edge electronics and tech accessories.
                Founded with a passion for technology and customer satisfaction, we have been serving our
                community with the latest and greatest in tech since 2023.
              </p>
            </div>
          </div>

          <div className="row mb-4">
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-shipping-fast text-danger fa-2x mb-3"></i>
                  <h3 className="h5">Fast Delivery</h3>
                  <p className="small mb-0">Quick and reliable shipping to your doorstep</p>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-headset text-danger fa-2x mb-3"></i>
                  <h3 className="h5">24/7 Support</h3>
                  <p className="small mb-0">Always here to help with your queries</p>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-shield-alt text-danger fa-2x mb-3"></i>
                  <h3 className="h5">Secure Shopping</h3>
                  <p className="small mb-0">Safe and secure payment methods</p>
                </div>
              </div>
            </div>
          </div>

          <div className="card shadow-sm mb-4">
            <div className="card-body">
              <h2 className="h4 text-danger mb-3">Our Mission</h2>
              <p>
                At Shoppix, we strive to provide our customers with the best shopping experience possible.
                We carefully curate our product selection to ensure quality and value, while maintaining
                competitive prices and excellent customer service.
              </p>
            </div>
          </div>

          <div className="card shadow-sm">
            <div className="card-body">
              <h2 className="h4 text-danger mb-3">Why Choose Us</h2>
              <ul className="list-unstyled">
                <li className="mb-2"><i className="fas fa-check text-danger me-2"></i>Wide selection of premium products</li>
                <li className="mb-2"><i className="fas fa-check text-danger me-2"></i>Competitive prices and regular deals</li>
                <li className="mb-2"><i className="fas fa-check text-danger me-2"></i>Genuine products with warranty</li>
                <li className="mb-2"><i className="fas fa-check text-danger me-2"></i>Expert customer support team</li>
                <li><i className="fas fa-check text-danger me-2"></i>Easy returns and refunds</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

export default AboutPage;
